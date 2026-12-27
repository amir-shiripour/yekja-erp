<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Booking\App\Livewire\User\ClientWeeklySchedule;
use Modules\Booking\App\Livewire\Widgets\DailyAppointmentsWidget;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingCategory;
use Modules\Booking\Entities\BookingClientSchedule;
use Modules\Booking\Entities\BookingPayment;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingSetting;
use Modules\Clients\Entities\Client;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BookingUpgradeMultiTenancyTest extends TestCase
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

        $adminRole = Role::firstOrCreate(
            ['name' => 'admin', 'guard_name' => 'web'],
            ['display_name' => 'مدیر سیستم']
        );

        foreach (['clients.view', 'clients.view.all', 'clients.edit', 'booking.manage', 'booking.appointments.view', 'booking.appointments.manage'] as $permName) {
            $perm = Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
            if (!$adminRole->hasPermissionTo($perm)) {
                $adminRole->givePermissionTo($perm);
            }
        }
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();

        $this->tenantA = Tenant::create([
            'name' => 'Booking Clinic A',
            'subdomain' => 'bk-a-' . uniqid(),
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $this->adminA = User::create([
            'tenant_id' => $this->tenantA->id,
            'name' => 'Admin A',
            'email' => 'bk-admin-a-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->adminA->assignRole($adminRole);

        $this->tenantB = Tenant::create([
            'name' => 'Booking Clinic B',
            'subdomain' => 'bk-b-' . uniqid(),
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $this->adminB = User::create([
            'tenant_id' => $this->tenantB->id,
            'name' => 'Admin B',
            'email' => 'bk-admin-b-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->adminB->assignRole($adminRole);
    }

    public function test_upgraded_booking_schema_columns_exist(): void
    {
        $this->assertTrue(Schema::hasTable('booking_client_schedules'));
        $this->assertTrue(Schema::hasColumn('booking_client_schedules', 'tenant_id'));
        $this->assertTrue(Schema::hasColumn('booking_settings', 'client_schedule_enabled'));
        $this->assertTrue(Schema::hasColumn('booking_settings', 'cure_dental_chart_enabled'));
        $this->assertTrue(Schema::hasColumn('booking_services', 'base_price_mode'));
        $this->assertTrue(Schema::hasColumn('booking_services', 'requires_tooth_selection'));
        $this->assertTrue(Schema::hasColumn('appointments', 'payment_pending_since'));
        $this->assertTrue(Schema::hasColumn('booking_laboratory_stages', 'parent_stage_id'));
        $this->assertTrue(Schema::hasColumn('booking_laboratory_stages', 'is_skipped'));
        $this->assertTrue(Schema::hasColumn('booking_laboratory_orders', 'variant_key'));
    }

    public function test_booking_client_schedule_is_tenant_isolated_and_livewire_authorized(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $this->actingAs($this->adminA);

        $clientA = Client::create([
            'username' => 'sched_a_' . uniqid(),
            'full_name' => 'بیمار برنامه الف',
            'phone' => '09123000001',
        ]);

        Livewire::test(ClientWeeklySchedule::class, ['clientId' => $clientA->id])
            ->call('applyPreset', 'evening_only')
            ->call('save')
            ->assertDispatched('notify', function ($name, $params) {
                $payload = $params[0] ?? [];
                if (($payload['type'] ?? null) !== 'success') {
                    throw new \RuntimeException('Unexpected notify payload: ' . json_encode($payload, JSON_UNESCAPED_UNICODE));
                }
                return true;
            });

        $scheduleA = BookingClientSchedule::where('client_id', $clientA->id)->first();
        $this->assertNotNull($scheduleA);
        $this->assertEquals($this->tenantA->id, $scheduleA->tenant_id);
        $this->assertEquals('evening', $scheduleA->preferred_shift);
        $this->assertEquals($scheduleA->id, $clientA->fresh()->weeklySchedule?->id);

        // Switch to Tenant B: schedule from Tenant A must NOT be visible and mounting Tenant A client must 403
        $this->tenantManager->setTenant($this->tenantB);
        $this->actingAs($this->adminB);

        $this->assertEquals(0, BookingClientSchedule::count());

        Livewire::test(ClientWeeklySchedule::class, ['clientId' => $clientA->id])
            ->assertForbidden();
    }

    public function test_booking_service_and_category_unique_slugs_across_tenants_with_new_columns(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $this->actingAs($this->adminA);

        $catA = BookingCategory::create(['name' => 'Implant', 'status' => BookingCategory::STATUS_ACTIVE]);
        $srvA = BookingService::create([
            'owner_user_id' => $this->adminA->id,
            'name' => 'VIP Checkup',
            'base_price' => 500000,
            'base_price_mode' => 'fixed',
            'requires_tooth_selection' => false,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_INHERIT,
            'payment_mode' => BookingService::PAYMENT_MODE_NONE,
        ]);

        $this->assertEquals($this->tenantA->id, $srvA->tenant_id);
        $this->assertEquals('fixed', $srvA->base_price_mode);
        $this->assertFalse($srvA->requires_tooth_selection);

        // Now create identical names under Tenant B — slugs are unique per tenant, so both tenants keep the same slug
        $this->tenantManager->setTenant($this->tenantB);
        $this->actingAs($this->adminB);

        $catB = BookingCategory::create(['name' => 'Implant', 'status' => BookingCategory::STATUS_ACTIVE]);
        $srvB = BookingService::create([
            'owner_user_id' => $this->adminB->id,
            'name' => 'VIP Checkup',
            'base_price' => 700000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_INHERIT,
            'payment_mode' => BookingService::PAYMENT_MODE_NONE,
        ]);

        $this->assertEquals($catA->slug, $catB->slug);
        $this->assertEquals($srvA->slug, $srvB->slug);
        $this->assertEquals($this->tenantA->id, $catA->tenant_id);
        $this->assertEquals($this->tenantB->id, $catB->tenant_id);
        $this->assertEquals($this->tenantB->id, $srvB->tenant_id);
        $this->assertDatabaseHas('booking_service_providers', [
            'service_id' => $srvB->id,
            'provider_user_id' => $this->adminB->id,
            'tenant_id' => $this->tenantB->id,
        ]);
    }

    public function test_online_booking_verify_payment_blocks_external_open_redirect(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $this->actingAs($this->adminA);

        $client = Client::create([
            'username' => 'pay_c_' . uniqid(),
            'full_name' => 'بیمار تست پرداخت',
            'phone' => '09124000002',
        ]);

        $service = BookingService::create([
            'owner_user_id' => $this->adminA->id,
            'name' => 'Payment Test Service',
            'base_price' => 100000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_INHERIT,
            'payment_mode' => BookingService::PAYMENT_MODE_NONE,
        ]);

        $appt = Appointment::create([
            'service_id' => $service->id,
            'provider_user_id' => $this->adminA->id,
            'client_id' => $client->id,
            'status' => Appointment::STATUS_PENDING_PAYMENT,
            'created_by_type' => Appointment::CREATED_BY_OPERATOR,
            'start_at_utc' => Carbon::now('UTC')->addDay(),
            'end_at_utc' => Carbon::now('UTC')->addDay()->addMinutes(30),
            'payment_pending_since' => now(),
        ]);

        $payment = BookingPayment::create([
            'appointment_id' => $appt->id,
            'client_id' => $client->id,
            'type' => 'zarinpal',
            'amount' => 100000,
            'currency_unit' => 'IRR',
            'status' => BookingPayment::STATUS_PENDING,
            'gateway_ref' => 'TEST_REF_' . uniqid(),
        ]);

        $response = $this->withSession(['client_payment_return_url' => 'https://evil.example.com/phish'])
            ->get(route('booking.payment.verify', ['gateway' => 'zarinpal', 'payment' => $payment->id]));

        $response->assertRedirect();
        $this->assertStringNotContainsString('evil.example.com', (string) $response->headers->get('Location'));
    }

    public function test_booking_setting_and_daily_widget_render_under_tenant(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $this->actingAs($this->adminA);

        $setting = BookingSetting::current();
        $this->assertEquals($this->tenantA->id, $setting->tenant_id);
        $this->assertNotEmpty($setting->allowed_roles);

        Livewire::test(DailyAppointmentsWidget::class)
            ->assertStatus(200);
    }
}
