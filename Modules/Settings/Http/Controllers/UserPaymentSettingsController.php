<?php

namespace Modules\Settings\Http\Controllers;

use App\Tenancy\TenantManager;
use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Modules\Settings\Entities\Setting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Nwidart\Modules\Facades\Module as NModule;

class UserPaymentSettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function edit()
    {
        // Require permission
        abort_unless(auth()->user()->can('settings.payment.manage'), 403, 'دسترسی غیرمجاز');

        // Global platform defaults overlaid by this tenant's own overrides.
        $settings = app(\Modules\Settings\Services\TenantSettingsService::class)->all();

        $jsonKeys = [
            'installment_types',
            'pos_devices',
            'bank_transfer_accounts',
            'active_payment_methods',
            'installment_due_days'
        ];

        foreach ($jsonKeys as $key) {
            if (isset($settings[$key]) && is_string($settings[$key])) {
                $decoded = json_decode($settings[$key], true);
                $settings[$key] = is_array($decoded) ? $decoded : [];
            }
        }

        if (!isset($settings['installment_due_days']) || !is_array($settings['installment_due_days'])) {
            $settings['installment_due_days'] = [];
        }

        $isAccountingActive = NModule::has('Accounting') && NModule::isEnabled('Accounting');

        $tenantManager = app(TenantManager::class);
        $tenantId = $tenantManager->getTenantId();

        $banks = collect([]);
        if ($isAccountingActive && Schema::hasTable('accounting_fund_accounts')) {
            $banksQuery = DB::table('accounting_fund_accounts')->where('type', 'bank');
            if (Schema::hasColumn('accounting_fund_accounts', 'tenant_id')) {
                $tenantManager->hasTenant()
                    ? $banksQuery->where('tenant_id', $tenantId)
                    : $banksQuery->whereNull('tenant_id');
            }
            $banks = $banksQuery->select('id', 'name')->get();
        }

        if (isset($settings['bank_transfer_accounts']) && is_array($settings['bank_transfer_accounts'])) {
            $banksMap = $banks->pluck('name', 'id')->all();
            foreach ($settings['bank_transfer_accounts'] as &$acc) {
                if (is_array($acc)) {
                    if (!empty($acc['bank_id']) && isset($banksMap[$acc['bank_id']])) {
                        $acc['bank_name'] = $banksMap[$acc['bank_id']];
                    }
                    $owner = $acc['owner_name'] ?? (!empty($acc['name']) && $acc['name'] !== ($acc['bank_name'] ?? '') ? $acc['name'] : '');
                    $acc['owner_name'] = $owner;
                    $acc['name'] = $owner;
                    if (!isset($acc['is_active'])) {
                        $acc['is_active'] = true;
                    }
                }
            }
            unset($acc);
        }

        $availableServices = [];
        if (Schema::hasTable('booking_services') && Schema::hasColumn('booking_services', 'custom_prices')) {
            $servicesQuery = DB::table('booking_services')->whereNotNull('custom_prices');
            if (Schema::hasColumn('booking_services', 'tenant_id')) {
                $tenantManager->hasTenant()
                    ? $servicesQuery->where('tenant_id', $tenantId)
                    : $servicesQuery->whereNull('tenant_id');
            }
            $servicesWithPrices = $servicesQuery->select('id', 'name', 'custom_prices')->get();

            foreach ($servicesWithPrices as $service) {
                $cp = is_string($service->custom_prices)
                    ? json_decode($service->custom_prices, true)
                    : $service->custom_prices;

                if (!isset($cp['tabs']) || !is_array($cp['tabs'])) continue;

                $tabs = [];
                foreach ($cp['tabs'] as $tab) {
                    $sections = [];
                    if (isset($tab['sections']) && is_array($tab['sections'])) {
                        foreach ($tab['sections'] as $section) {
                            $brands = [];
                            if (isset($section['brands']) && is_array($section['brands'])) {
                                foreach ($section['brands'] as $brand) {
                                    if (!empty($brand['name'])) {
                                        $brands[] = [
                                            'name' => $brand['name'],
                                            'price' => $brand['price'] ?? 0,
                                            'is_installment' => $brand['is_installment'] ?? false,
                                        ];
                                    }
                                }
                            }
                            $sections[] = [
                                'title' => $section['title'] ?? '',
                                'type' => $section['type'] ?? '',
                                'brands' => $brands,
                            ];
                        }
                    }
                    $tabs[] = [
                        'title' => $tab['title'] ?? 'بدون عنوان',
                        'sections' => $sections,
                    ];
                }

                $availableServices[] = [
                    'id' => $service->id,
                    'name' => $service->name,
                    'tabs' => $tabs,
                ];
            }
        }

        $cardClass = 'bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm transition-all duration-200 hover:shadow-md';
        $headerClass = 'px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center gap-3 bg-gray-50/50 dark:bg-gray-900/30 rounded-t-2xl';
        $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2';
        $inputClass = 'w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 dark:focus:bg-gray-800';

        return view('settings::user.settings.payment', compact(
            'settings',
            'banks',
            'isAccountingActive',
            'availableServices',
            'cardClass',
            'headerClass',
            'labelClass',
            'inputClass'
        ));
    }

    public function update(Request $request)
    {
        abort_unless(auth()->user()->can('settings.payment.manage'), 403, 'دسترسی غیرمجاز');

        $data = $request->except('_token');

        $nullableArrayKeys = [
            'installment_types',
            'pos_devices',
            'bank_transfer_accounts',
            'active_payment_methods',
            'installment_due_days'
        ];

        // Resolve tenant KYC gate once for both defaulting and persistence.
        $kycGate = null;
        $kycTenant = null;
        if (class_exists(TenantManager::class) && class_exists(KycGateService::class)) {
            $tenantManager = app(TenantManager::class);
            if ($tenantManager->hasTenant() && !$tenantManager->isBypassed()) {
                $kycTenant = $tenantManager->getTenant();
                $kycGate = app(KycGateService::class);
            }
        }
        $lockedKycKeys = $kycGate ? $kycGate->lockedPaymentSettingKeys($kycTenant) : [];

        foreach ($nullableArrayKeys as $key) {
            if (!$request->has($key)) {
                if (in_array($key, $lockedKycKeys, true)) {
                    // Locked feature: never write an empty tenant override that
                    // would shadow inherited settings after a KYC upgrade.
                    unset($data[$key]);
                    continue;
                }

                if ($key === 'active_payment_methods' && $kycGate) {
                    // When every method is KYC-locked the form renders no
                    // checkboxes at all; preserve the inherited selection.
                    $hasAnyAllowed = false;
                    foreach (['online', 'pos', 'transfer', 'cod', 'installment'] as $method) {
                        if ($kycGate->canUsePaymentMethod($kycTenant, $method)) {
                            $hasAnyAllowed = true;
                            break;
                        }
                    }
                    if (!$hasAnyAllowed) {
                        unset($data[$key]);
                        continue;
                    }
                }

                $data[$key] = [];
            }
        }

        // Enforce tenant KYC capability gates before persisting any payment configuration
        if ($kycGate) {
            $kycGate->assertPaymentSettingsAllowed($kycTenant, $data);

            // Strip any locked-feature keys (even if the guard above did not
            // inspect them, e.g. a bare status flag without an active method).
            foreach ($lockedKycKeys as $lockedKey) {
                unset($data[$lockedKey]);
            }
        }

        foreach ($data as $key => $value) {
            if ($key === 'installment_rounding_mode' && is_string($value)) {
                $value = strtolower(trim($value));
                if (!in_array($value, ['none', 'up', 'down'], true)) {
                    $value = 'none';
                }
            }
            if ($key === 'installment_min_cheque_amount' && is_string($value)) {
                $value = str_replace(',', '', trim($value));
            }
            if (in_array($key, ['pos_devices', 'bank_transfer_accounts']) && is_array($value)) {
                $value = array_values($value);

                if ($key === 'bank_transfer_accounts') {
                    $isAccountingActive = NModule::has('Accounting') && NModule::isEnabled('Accounting');
                    $banksMap = [];
                    if ($isAccountingActive && Schema::hasTable('accounting_fund_accounts')) {
                        $tenantManager = app(TenantManager::class);
                        $banksQuery = DB::table('accounting_fund_accounts')->where('type', 'bank');
                        if (Schema::hasColumn('accounting_fund_accounts', 'tenant_id')) {
                            $tenantManager->hasTenant()
                                ? $banksQuery->where('tenant_id', $tenantManager->getTenantId())
                                : $banksQuery->whereNull('tenant_id');
                        }
                        $banksMap = $banksQuery->pluck('name', 'id')->all();
                    }
                    foreach ($value as &$accItem) {
                        if (is_array($accItem)) {
                            if (!empty($accItem['bank_id']) && isset($banksMap[$accItem['bank_id']])) {
                                $accItem['bank_name'] = $banksMap[$accItem['bank_id']];
                            }
                            $owner = $accItem['owner_name'] ?? ($accItem['name'] ?? '');
                            $accItem['owner_name'] = $owner;
                            $accItem['name'] = $owner;
                            if (isset($accItem['is_active'])) {
                                $accItem['is_active'] = (bool) $accItem['is_active'];
                            } else {
                                $accItem['is_active'] = true;
                            }
                        }
                    }
                    unset($accItem);
                }
            }

            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            // Inside a tenant request this writes a tenant-scoped override and
            // never overwrites the platform default row.
            app(\Modules\Settings\Services\TenantSettingsService::class)->set($key, $value);
        }

        return back()->with('success', 'تنظیمات مالی و پرداخت با موفقیت بروزرسانی شد.');
    }
}
