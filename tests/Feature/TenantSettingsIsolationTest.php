<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Http\Controllers\Web\OnlineBookingController;
use Modules\Settings\Services\TenantSettingsService;
use Tests\TestCase;

class TenantSettingsIsolationTest extends TestCase
{
    use DatabaseTransactions;

    protected TenantManager $tenantManager;
    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected User $adminA;
    protected User $adminB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantManager = app(TenantManager::class);
        app(TenantSettingsService::class)->flush();

        $this->tenantA = Tenant::create([
            'name' => 'Settings Clinic A',
            'subdomain' => 'settings-a-' . uniqid(),
            'status' => Tenant::STATUS_ACTIVE,
            // Verified tenant: runtime KYC filtering must not hide payment methods in this isolation test.
            'kyc_level' => 3,
            'kyc_verified_at' => now(),
        ]);

        $this->adminA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Admin A',
            'email' => 'settings-a-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);

        $this->tenantB = Tenant::create([
            'name' => 'Settings Clinic B',
            'subdomain' => 'settings-b-' . uniqid(),
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $this->adminB = User::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Admin B',
            'email' => 'settings-b-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    public function test_tenant_context_falls_back_to_global_settings_and_allows_overrides(): void
    {
        $service = app(TenantSettingsService::class);

        // Platform defaults are global (tenant_id = null).
        $service->setGlobal('payment_test_key', 'global-value');

        $this->tenantManager->setTenant($this->tenantA);
        $this->assertSame('global-value', $service->get('payment_test_key'));

        // A tenant write creates an override and never mutates the global row.
        $service->set('payment_test_key', 'tenant-a-value');
        $this->assertSame('tenant-a-value', $service->get('payment_test_key'));
        $this->assertSame('global-value', $service->getForTenant(null, 'payment_test_key'));

        // Another tenant still sees the platform default.
        $this->tenantManager->setTenant($this->tenantB);
        $this->assertSame('global-value', $service->get('payment_test_key'));
    }

    public function test_set_global_from_tenant_context_never_hijacks_the_platform_row(): void
    {
        $service = app(TenantSettingsService::class);
        $existingKey = 'platform_probe_' . uniqid();
        $freshKey = 'platform_fresh_' . uniqid();

        $service->setGlobal($existingKey, 'platform-value');

        $this->tenantManager->setTenant($this->tenantA);
        $service->flush();

        // Updating an existing platform row from a tenant context must keep it global.
        $updated = $service->setGlobal($existingKey, 'updated-platform-value');
        $this->assertNull($updated->tenant_id);
        $this->assertSame('updated-platform-value', $service->getForTenant(null, $existingKey));
        $this->assertSame('updated-platform-value', $service->getForTenant($this->tenantB->id, $existingKey));
        $this->assertDatabaseMissing('settings', ['tenant_id' => $this->tenantA->id, 'key' => $existingKey]);

        // Creating a new platform row from a tenant context must also stay global.
        $created = $service->setGlobal($freshKey, 'fresh-platform-value');
        $this->assertNull($created->tenant_id);
        $this->assertSame('fresh-platform-value', $service->getForTenant(null, $freshKey));
        $this->assertSame('fresh-platform-value', $service->getForTenant($this->tenantB->id, $freshKey));
        $this->assertDatabaseMissing('settings', ['tenant_id' => $this->tenantA->id, 'key' => $freshKey]);

        // Tenant-scoped overrides still work and never leak to other tenants.
        $service->setForTenant($this->tenantA->id, $existingKey, 'tenant-a-value');
        $this->assertSame('tenant-a-value', $service->getForTenant($this->tenantA->id, $existingKey));
        $this->assertSame('updated-platform-value', $service->getForTenant($this->tenantB->id, $existingKey));
        $this->assertSame('updated-platform-value', $service->getForTenant(null, $existingKey));
    }

    public function test_same_setting_key_can_be_stored_per_tenant(): void
    {
        $service = app(TenantSettingsService::class);

        $service->setForTenant($this->tenantA->id, 'active_payment_methods_test', ['online']);
        $service->setForTenant($this->tenantB->id, 'active_payment_methods_test', ['transfer']);

        $this->assertSame('["online"]', $service->getForTenant($this->tenantA->id, 'active_payment_methods_test'));
        $this->assertSame('["transfer"]', $service->getForTenant($this->tenantB->id, 'active_payment_methods_test'));
    }

    public function test_booking_payment_context_sees_global_payment_settings_inside_tenant(): void
    {
        $service = app(TenantSettingsService::class);
        $service->setGlobal('active_payment_methods', json_encode(['online', 'transfer']));
        $service->setGlobal('zibal_status', 'active');
        $service->setGlobal('bank_transfer_status', 'active');
        $service->setGlobal('bank_transfer_accounts', json_encode([[
            'id' => 'acc_test',
            'bank_name' => 'Test Bank',
            'owner_name' => 'Test Owner',
            'card_number' => '6037000000000000',
            'is_active' => true,
        ]], JSON_UNESCAPED_UNICODE));

        $this->tenantManager->setTenant($this->tenantA);

        $bookingService = BookingService::create([
            'owner_user_id' => $this->adminA->id,
            'name' => 'Payment Context Service ' . uniqid(),
            'base_price' => 250000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_FORCE_ON,
            'payment_mode' => BookingService::PAYMENT_MODE_REQUIRED,
            'payment_amount_type' => BookingService::PAYMENT_AMOUNT_FULL,
        ]);

        $context = app(OnlineBookingController::class)->resolvePaymentContext($bookingService->fresh('serviceProviders'));

        $this->assertArrayHasKey('online', $context['availablePaymentMethods']);
        $this->assertArrayHasKey('transfer', $context['availablePaymentMethods']);
        $this->assertTrue($context['requiresPayment']);
        $this->assertCount(1, $context['bankAccounts']);
    }

    public function test_same_slug_is_allowed_for_different_tenants_but_not_within_one_tenant(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $firstA = BookingService::create([
            'owner_user_id' => $this->adminA->id,
            'name' => 'Shared Slug Service',
            'base_price' => 100000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_INHERIT,
            'payment_mode' => BookingService::PAYMENT_MODE_NONE,
        ]);
        $secondA = BookingService::create([
            'owner_user_id' => $this->adminA->id,
            'name' => 'Shared Slug Service',
            'base_price' => 100000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_INHERIT,
            'payment_mode' => BookingService::PAYMENT_MODE_NONE,
        ]);

        $this->assertSame('shared-slug-service', $firstA->slug);
        $this->assertSame('shared-slug-service-1', $secondA->slug);

        $this->tenantManager->setTenant($this->tenantB);
        $firstB = BookingService::create([
            'owner_user_id' => $this->adminB->id,
            'name' => 'Shared Slug Service',
            'base_price' => 100000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_INHERIT,
            'payment_mode' => BookingService::PAYMENT_MODE_NONE,
        ]);

        $this->assertSame('shared-slug-service', $firstB->slug);
        $this->assertNotSame($firstA->tenant_id, $firstB->tenant_id);
    }
}
