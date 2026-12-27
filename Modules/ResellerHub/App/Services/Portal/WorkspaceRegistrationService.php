<?php

namespace Modules\ResellerHub\App\Services\Portal;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Modules\ResellerHub\App\Enums\InvoiceStatus;
use Modules\ResellerHub\App\Enums\InvoiceType;
use Modules\ResellerHub\App\Helpers\ResellerHelper;
use Modules\ResellerHub\App\Jobs\ProvisionTenantJob;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerPackage;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;
use Modules\ResellerHub\App\Services\ResellerBillingService;
use Throwable;

/**
 * Creates the workspace of a newly registered user.
 *
 * This is the only place that turns a fresh account into a tenant. It runs
 * after the account is authenticated, never inside the login form itself.
 * When the install has no ResellerHub (single tenant CRM) the caller must not
 * call this service at all.
 */
class WorkspaceRegistrationService
{
    /**
     * @return string|null Absolute URL to continue the journey, or null when
     *                     no workspace was created.
     */
    public function register(User $user, ?string $package = null, ?string $period = null): ?string
    {
        $boundary = app(TenantRoleBoundary::class);

        if (!$this->isAvailable()
            || !empty($user->tenant_id)
            || $boundary->isPlatformStaff($user)
            || $boundary->hasPlatformOnlyRole($user)
            || !$boundary->canBindToTenant($user, null)) {
            return null;
        }

        $package = $this->sanitizePackage($package);
        $period = $this->sanitizePeriod($period);

        // 1. The buyer picked a package on the pricing page: finish in checkout
        //    so the money and the tenant are created by the same flow.
        if ($package) {
            $targetPackage = is_numeric($package)
                ? ResellerPackage::where('is_active', true)->find((int) $package)
                : ResellerPackage::where('is_active', true)->where('slug', $package)->first();

            if ($targetPackage && Route::has('portal.checkout.index')) {
                return route('portal.checkout.index', array_filter([
                    'package' => $targetPackage->id,
                    'period' => $period,
                ]));
            }
        }

        $reseller = Reseller::first();
        $targetPackage = $reseller ? ResellerSetting::getDefaultRegistrationPackage($reseller->id) : null;

        try {
            $months = 12;
            if ($period) {
                $months = ResellerPackage::resolveMonthFromPeriodKey($period);
            }

            $subdomain = ResellerHelper::generateTenantSubdomain($reseller?->id, $user->mobile, $user->name);

            $tenant = DB::transaction(function () use ($user, $reseller, $targetPackage, $months, $subdomain, $period, $boundary) {
                $subAccount = ResellerSubAccount::firstOrCreate(
                    [
                        'reseller_id' => $reseller?->id,
                        'mobile' => $user->mobile,
                    ],
                    [
                        'name' => $user->name ?: $user->mobile,
                        'email' => $user->email,
                        'user_id' => $user->id,
                        'company_name' => $user->name ?: $user->mobile,
                        'status' => ResellerSubAccount::STATUS_ACTIVE,
                        'limits' => $targetPackage?->limits ?? null,
                        'settings' => [
                            'source' => 'portal_direct_registration',
                            'source_label' => 'ثبت‌نام مستقیم و آنی از پرتال',
                            'package_id' => $targetPackage?->id,
                            'package_name' => $targetPackage?->name ?? 'بدون پکیج اولیه',
                            'billing_period' => $period ?: 'yearly_price',
                            'acquired_at' => now()->toIso8601String(),
                        ],
                    ]
                );

                $branding = [
                    'is_custom' => false,
                    'brand_title' => $reseller?->brand_title ?: ($user->name ?: $subdomain),
                    'brand_primary_color' => $reseller ? ResellerSetting::get($reseller->id, 'brand_primary_color', '#4f46e5') : '#4f46e5',
                    'brand_logo' => $reseller?->brand_logo,
                    'brand_favicon' => $reseller?->brand_favicon,
                    'brand_footer_text' => $reseller?->brand_footer_text,
                    'support_phone' => $reseller?->support_phone,
                    'support_email' => $reseller?->support_email,
                ];

                $hasDefaultPackage = $targetPackage !== null;

                $tenant = Tenant::create([
                    'reseller_id' => $reseller?->id,
                    'package_id' => $targetPackage?->id,
                    'sub_account_id' => $subAccount->id,
                    'name' => $user->name ?: $user->mobile,
                    'subdomain' => $subdomain,
                    'custom_domain' => null,
                    'status' => Tenant::STATUS_ACTIVE,
                    'plan_expires_at' => $hasDefaultPackage ? now()->addMonths($months) : null,
                    'branding' => $branding,
                    'settings' => [
                        'source' => 'online_direct_registration',
                    ],
                ]);

                if (!$subAccount->tenant_id) {
                    $subAccount->update(['tenant_id' => $tenant->id]);
                }

                if (!$boundary->canBindToTenant($user, (int) $tenant->id)) {
                    throw new \RuntimeException('Platform staff account cannot be bound to a workspace.');
                }

                if (!$user->tenant_id) {
                    $user->update(['tenant_id' => $tenant->id]);
                }

                $boundary->stripPlatformOnlyRoles($user);

                if (method_exists($user, 'assignRole')) {
                    try {
                        $user->assignRole('admin');
                    } catch (Throwable) {
                    }
                }

                try {
                    app(OnboardingStateService::class)->markCompleted($tenant->id, 'complete_profile', [
                        'source' => 'online_registration',
                        'user_id' => $user->id,
                    ]);
                } catch (Throwable) {
                }

                // A configured default package is granted, not sold: a paid invoice
                // with amount zero keeps the billing history honest.
                if ($reseller && $targetPackage) {
                    $billingService = app(ResellerBillingService::class);
                    $isFree = $targetPackage->isFree();

                    $invoice = $billingService->createInvoice($reseller, [
                        'tenant_id' => $tenant->id,
                        'package_id' => $targetPackage->id,
                        'type' => InvoiceType::OFFICIAL->value,
                        'status' => InvoiceStatus::PAID->value,
                        'paid_at' => now(),
                        'paid_amount' => 0,
                        'payment_method' => 'default_registration_grant',
                        'client_name' => $user->name ?: $user->mobile,
                        'client_mobile' => $user->mobile,
                        'client_email' => $user->email ?? '',
                        'meta' => [
                            'source' => 'portal_direct_registration',
                            'source_label' => 'ثبت‌نام مستقیم با پکیج پیش‌فرض',
                            'package_id' => $targetPackage->id,
                            'package_name' => $targetPackage->name,
                            'billing_period' => $period ?: 'yearly_price',
                            'subdomain' => $subdomain,
                        ],
                        'items' => [[
                            'item_type' => 'package',
                            'item_id' => 'package_' . $targetPackage->id,
                            'title' => "پکیج {$targetPackage->name}" . ($isFree ? ' (پلن رایگان)' : ' (پکیج پیش‌فرض ثبت‌نام)'),
                            'description' => 'راه‌اندازی و تخصیص مستقیم سامانه به عنوان پکیج پیش‌فرض',
                            'duration_months' => $months,
                            'quantity' => 1,
                            'unit_price' => 0,
                            'discount_amount' => 0,
                            'tax_rate' => 0,
                        ]],
                    ], $user);

                    $billingService->convertInvoiceToOrder($invoice);
                }

                return $tenant;
            }, 3);

            ProvisionTenantJob::dispatch($tenant->id);

            return Route::has('portal.onboarding.loading')
                ? route('portal.onboarding.loading', ['tenant' => $tenant->id])
                : null;
        } catch (Throwable $e) {
            Log::error('[signup] Workspace provisioning failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'trace' => $e->getTraceAsString(),
            ]);

            return null;
        }
    }

    public function isAvailable(): bool
    {
        return class_exists(ResellerPackage::class)
            && class_exists(\Nwidart\Modules\Facades\Module::class)
            && \Nwidart\Modules\Facades\Module::isEnabled('ResellerHub');
    }

    protected function sanitizePackage(?string $package): ?string
    {
        if ($package === null || $package === '') {
            return null;
        }

        return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $package) ? $package : null;
    }

    protected function sanitizePeriod(?string $period): ?string
    {
        $allowed = ['monthly_price', 'yearly_price', 'one_time_price', 'free', 'monthly', 'yearly'];

        return in_array((string) $period, $allowed, true) ? (string) $period : null;
    }
}
