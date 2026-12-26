<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Http\Controllers\Web\OnlineBookingController;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Modules\Settings\Services\TenantSettingsService;
use Tests\TestCase;

class KycRuntimePaymentGateTest extends TestCase
{
    use DatabaseTransactions;

    protected TenantManager $tenantManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantManager = app(TenantManager::class);
        app(TenantSettingsService::class)->flush();
        KycGateService::flushCache();
        ResellerSetting::clearRuntimeCache();
    }

    protected function tearDown(): void
    {
        $this->tenantManager->setTenant(null);
        app(TenantSettingsService::class)->flush();
        KycGateService::flushCache();
        ResellerSetting::clearRuntimeCache();
        parent::tearDown();
    }

    public function test_booking_payment_context_filters_methods_by_tenant_kyc_tier(): void
    {
        $settings = app(TenantSettingsService::class);
        $settings->setGlobal('active_payment_methods', json_encode(['online', 'transfer', 'pos', 'cod', 'installment']));
        $settings->setGlobal('zibal_status', 'active');
        $settings->setGlobal('bank_transfer_status', 'active');
        $settings->setGlobal('bank_transfer_accounts', json_encode([[
            'id' => 'acc_kyc_test',
            'bank_name' => 'Test Bank',
            'owner_name' => 'Test Owner',
            'card_number' => '6037000000000000',
            'is_active' => true,
        ]], JSON_UNESCAPED_UNICODE));
        $settings->setGlobal('pos_status', 'active');
        $settings->setGlobal('cod_status', 'active');
        $settings->setGlobal('installment_status', 'active');

        // A direct (non-reseller) tenant still follows the enum default tiers,
        // which is enough to exercise the runtime filter deterministically.
        $tenant = Tenant::create([
            'name' => 'KYC Runtime Clinic ' . uniqid(),
            'subdomain' => 'kyc-runtime-' . uniqid(),
            'status' => Tenant::STATUS_ACTIVE,
            'kyc_level' => 0,
        ]);

        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'KYC Admin',
            'email' => 'kyc-runtime-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->tenantManager->setTenant($tenant);

        $service = BookingService::create([
            'owner_user_id' => $admin->id,
            'name' => 'KYC Payment Service ' . uniqid(),
            'base_price' => 250000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_FORCE_ON,
            'payment_mode' => BookingService::PAYMENT_MODE_REQUIRED,
            'payment_amount_type' => BookingService::PAYMENT_AMOUNT_FULL,
        ]);

        $controller = app(OnlineBookingController::class);

        // Tier 0: no payment method may be offered or submitted.
        $context = $controller->resolvePaymentContext($service->fresh('serviceProviders'));
        $this->assertSame([], $context['availablePaymentMethods']);

        // Tier 1: card-to-card + offline methods allowed, online gateway & installment locked.
        $tenant->forceFill(['kyc_level' => 1])->save();
        $this->tenantManager->setTenant($tenant->fresh());

        $context = $controller->resolvePaymentContext($service->fresh('serviceProviders'));
        $tier1Methods = array_keys($context['availablePaymentMethods']);
        sort($tier1Methods);
        $this->assertSame(['cod', 'pos', 'transfer'], $tier1Methods);

        // Tier 2: every configured method becomes available again.
        $tenant->forceFill(['kyc_level' => 2])->save();
        $this->tenantManager->setTenant($tenant->fresh());

        $context = $controller->resolvePaymentContext($service->fresh('serviceProviders'));
        $this->assertSame(
            ['online', 'pos', 'transfer', 'cod', 'installment'],
            array_values(array_intersect(
                ['online', 'pos', 'transfer', 'cod', 'installment'],
                array_keys($context['availablePaymentMethods'])
            ))
        );
    }
}
