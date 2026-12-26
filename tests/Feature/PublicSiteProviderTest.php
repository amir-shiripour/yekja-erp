<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\TenantModule;
use App\Models\User;
use App\Tenancy\PlatformTenantBootstrapper;
use App\Tenancy\PublicSite\PublicSiteContext;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingAvailabilityRule;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingSetting;
use Modules\Clients\Entities\Client;
use Modules\Clients\Entities\ClientForm;
use Modules\Sms\Entities\SmsMessage;
use Modules\Sms\Entities\SmsOtp;
use Modules\Sms\Services\SmsManager;
use Tests\TestCase;

class PublicSiteProviderTest extends TestCase
{
    use DatabaseTransactions;

    protected TenantManager $tenantManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->tenantManager = app(TenantManager::class);
    }

    protected function tearDown(): void
    {
        $this->tenantManager->setTenant(null);
        parent::tearDown();
    }

    private function makeTenant(array $modules = ['booking'], array $features = ['online_booking' => true], ?array $limits = null): Tenant
    {
        $tenant = Tenant::create([
            'name' => 'Public Site Clinic ' . Str::random(4),
            'subdomain' => 'pub-' . strtolower(Str::random(8)),
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        foreach ($modules as $slug) {
            TenantModule::create([
                'tenant_id' => $tenant->id,
                'module_slug' => $slug,
                'is_active' => true,
            ]);
        }

        $settings = ['features' => $features];
        if ($limits !== null) {
            $settings['limits'] = $limits;
        }
        $tenant->settings = $settings;
        $tenant->save();

        return $tenant->fresh();
    }

    private function makeProvider(Tenant $tenant): User
    {
        $this->tenantManager->setTenant($tenant);

        return User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Provider ' . Str::random(4),
            'email' => 'provider-' . Str::random(8) . '@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    private function makeBookingSetting(bool $globalOnline): BookingSetting
    {
        $setting = BookingSetting::current();
        $setting->global_online_booking_enabled = $globalOnline;
        $setting->save();

        return $setting;
    }

    private function makeService(Tenant $tenant, User $provider, array $overrides = []): BookingService
    {
        $service = BookingService::create(array_merge([
            'tenant_id' => $tenant->id,
            'owner_user_id' => $provider->id,
            'name' => 'ویزیت ' . Str::random(4),
            'base_price' => 200000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_INHERIT,
            'payment_mode' => BookingService::PAYMENT_MODE_NONE,
        ], $overrides));

        $service->serviceProviders()->firstOrCreate(
            ['provider_user_id' => $provider->id],
            ['tenant_id' => $tenant->id, 'is_active' => true]
        );

        return $service;
    }

    private function tenantUrl(Tenant $tenant, string $path): string
    {
        return "http://{$tenant->subdomain}.crm-laravel.test/" . ltrim($path, '/');
    }

    private function makeWeeklyAvailability(): void
    {
        for ($weekday = 0; $weekday < 7; $weekday++) {
            BookingAvailabilityRule::create([
                'scope_type' => BookingAvailabilityRule::SCOPE_GLOBAL,
                'scope_id' => 0,
                'weekday' => $weekday,
                'is_closed' => false,
                'work_start_local' => '09:00',
                'work_end_local' => '12:00',
                'slot_duration_minutes' => 30,
                'capacity_per_slot' => 1,
            ]);
        }
    }

    private function fakeSms(): void
    {
        $sms = \Mockery::mock(SmsManager::class);
        $sms->shouldReceive('sendText')->andReturnUsing(fn () => new SmsMessage());
        $sms->shouldReceive('sendPattern')->andReturnUsing(fn () => new SmsMessage());
        $this->instance(SmsManager::class, $sms);
    }

    private function sendBookingOtpAndReadCode(Tenant $tenant, string $phone): string
    {
        $response = $this->postJson($this->tenantUrl($tenant, '/booking/send-otp'), ['phone' => $phone], ['Accept' => 'application/json']);
        $response->assertOk();
        $response->assertJsonPath('success', true);

        $otp = SmsOtp::query()
            ->where('phone', $phone)
            ->where('context', 'booking_client')
            ->latest()
            ->first();
        $this->assertNotNull($otp);

        return (string) $otp->code;
    }

    private function nextEarliestSlot(Tenant $tenant, BookingService $service): array
    {
        $response = $this->getJson($this->tenantUrl($tenant, "/booking/service/{$service->id}/earliest?limit=1"));
        $response->assertOk();
        $slot = $response->json('data.0');
        $this->assertNotEmpty($slot);

        return $slot;
    }

    private function verifyGuestPhone(Tenant $tenant, string $phone): void
    {
        $code = $this->sendBookingOtpAndReadCode($tenant, $phone);

        $verify = $this->postJson($this->tenantUrl($tenant, '/booking/verify-otp'), [
            'phone' => $phone,
            'code' => $code,
        ], ['Accept' => 'application/json']);
        $verify->assertOk();
        $verify->assertJsonPath('success', true);
    }

    public function test_booking_status_covers_module_feature_global_quota_empty_and_active(): void
    {
        $noModule = $this->makeTenant([], []);
        $this->tenantManager->setTenant($noModule);
        $this->assertSame(PublicSiteContext::MODULE_OFF, app(PublicSiteContext::class)->bookingStatus());

        $featureOff = $this->makeTenant(['booking'], ['online_booking' => false]);
        $this->tenantManager->setTenant($featureOff);
        $this->assertSame(PublicSiteContext::FEATURE_OFF, app(PublicSiteContext::class)->bookingStatus());

        $globalOff = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($globalOff);
        $this->makeBookingSetting(false);
        $this->assertSame(PublicSiteContext::GLOBAL_OFF, app(PublicSiteContext::class)->bookingStatus());

        $quotaFull = $this->makeTenant(['booking'], ['online_booking' => true], ['appointments' => 0]);
        $this->tenantManager->setTenant($quotaFull);
        $this->makeBookingSetting(true);
        $this->assertSame(PublicSiteContext::QUOTA_FULL, app(PublicSiteContext::class)->bookingStatus());

        $empty = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($empty);
        $this->makeBookingSetting(true);
        $this->assertSame(PublicSiteContext::EMPTY, app(PublicSiteContext::class)->bookingStatus());

        $active = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($active);
        $this->makeBookingSetting(true);
        $provider = $this->makeProvider($active);
        $this->makeService($active, $provider);
        $this->assertSame(PublicSiteContext::ACTIVE, app(PublicSiteContext::class)->bookingStatus());
    }

    public function test_suspended_tenant_has_module_off_status(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $tenant->update(['status' => Tenant::STATUS_SUSPENDED]);
        $this->tenantManager->setTenant($tenant->fresh());

        $this->assertSame(PublicSiteContext::MODULE_OFF, app(PublicSiteContext::class)->bookingStatus());
    }

    public function test_market_section_contract_depends_on_market_module(): void
    {
        $withoutMarket = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($withoutMarket);
        $section = app(PublicSiteContext::class)->marketSection();

        $this->assertSame('market', $section['key']);
        $this->assertSame(PublicSiteContext::MODULE_OFF, $section['status']);
        $this->assertFalse($section['enabled']);
        $this->assertNull($section['url']);

        $withMarket = $this->makeTenant(['booking', 'market'], ['online_booking' => true]);
        $this->tenantManager->setTenant($withMarket);
        $marketSection = app(PublicSiteContext::class)->marketSection();

        $this->assertSame(PublicSiteContext::ACTIVE, $marketSection['status']);
        $this->assertTrue($marketSection['enabled']);
        $this->assertNotNull($marketSection['url']);
    }

    public function test_provider_page_is_reachable_even_without_booking_module(): void
    {
        $tenant = $this->makeTenant([], []);
        $provider = $this->makeProvider($tenant);

        $response = $this->get($this->tenantUrl($tenant, "/booking/provider/{$provider->id}"));

        $response->assertOk();
        $response->assertSee($provider->name);
    }

    public function test_provider_page_returns_404_for_provider_of_another_tenant(): void
    {
        $tenantA = $this->makeTenant(['booking'], ['online_booking' => true]);
        $providerA = $this->makeProvider($tenantA);

        $tenantB = $this->makeTenant(['booking'], ['online_booking' => true]);

        // A new request resolves the tenant from the host again.
        $this->tenantManager->setTenant(null);

        $response = $this->get($this->tenantUrl($tenantB, "/booking/provider/{$providerA->id}"));

        $response->assertNotFound();
    }

    public function test_provider_page_lists_services_when_booking_is_active(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);

        $response = $this->get($this->tenantUrl($tenant, "/booking/provider/{$provider->id}"));

        $response->assertOk();
        $response->assertSee($service->name);
        $response->assertSee('انتخاب و رزرو');
    }

    public function test_service_page_hides_provider_step_for_single_provider(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);

        $response = $this->get($this->tenantUrl($tenant, "/booking/service/{$service->id}"));

        $response->assertOk();
        $response->assertSee('type="hidden" name="provider_user_id" id="provider_user_id"', false);
        $response->assertDontSee('انتخاب ارائه‌دهنده');
    }

    public function test_service_page_keeps_provider_step_for_multiple_providers(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $providerA = $this->makeProvider($tenant);
        $providerB = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $providerA);

        $service->serviceProviders()->firstOrCreate(
            ['provider_user_id' => $providerB->id],
            ['tenant_id' => $tenant->id, 'is_active' => true]
        );

        $response = $this->get($this->tenantUrl($tenant, "/booking/service/{$service->id}"));

        $response->assertOk();
        $response->assertSee('انتخاب ارائه‌دهنده');
        $response->assertDontSee('type="hidden" name="provider_user_id" id="provider_user_id"', false);
    }

    public function test_provider_page_service_link_passes_provider_query_and_locks_it_on_service_page(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $providerA = $this->makeProvider($tenant);
        $providerB = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $providerA);

        $service->serviceProviders()->firstOrCreate(
            ['provider_user_id' => $providerB->id],
            ['tenant_id' => $tenant->id, 'is_active' => true]
        );

        $providerResponse = $this->get($this->tenantUrl($tenant, "/booking/provider/{$providerA->id}"));
        $providerResponse->assertOk();
        $providerResponse->assertSee('provider=' . $providerA->id, false);

        // Visiting the service page from that provider locks the provider and
        // hides the provider-selection step.
        $serviceResponse = $this->get($this->tenantUrl($tenant, "/booking/service/{$service->id}?provider={$providerA->id}"));
        $serviceResponse->assertOk();
        $serviceResponse->assertSee('type="hidden" name="provider_user_id" id="provider_user_id" value="' . $providerA->id . '"', false);
        $serviceResponse->assertDontSee('انتخاب ارائه‌دهنده');

        // A provider that does not offer this service is ignored.
        $invalidResponse = $this->get($this->tenantUrl($tenant, "/booking/service/{$service->id}?provider=999999"));
        $invalidResponse->assertOk();
        $invalidResponse->assertSee('انتخاب ارائه‌دهنده');
        $invalidResponse->assertDontSee('type="hidden" name="provider_user_id" id="provider_user_id"', false);
    }

    public function test_booking_otp_verification_handles_new_and_existing_phones(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $provider = $this->makeProvider($tenant);
        $this->makeService($tenant, $provider);

        $postJson = fn (string $path, array $data) => $this->postJson($this->tenantUrl($tenant, $path), $data, ['Accept' => 'application/json']);

        // Invalid mobile numbers are rejected before any OTP work.
        $postJson('/booking/send-otp', ['phone' => '12345'])->assertStatus(422);

        // New phone: OTP verification stores a verified-phone session flag only.
        $code = '12345';
        \Modules\Sms\Entities\SmsOtp::create([
            'phone' => '09120000001',
            'code' => $code,
            'context' => 'booking_client',
            'client_id' => null,
            'expires_at' => now()->addMinutes(5),
        ]);

        $newResponse = $postJson('/booking/verify-otp', ['phone' => '09120000001', 'code' => $code]);
        $newResponse->assertOk();
        $newResponse->assertJsonPath('success', true);
        $newResponse->assertJsonPath('registered', false);
        $newResponse->assertSessionHas('booking_verified_phone', '09120000001');

        // Wrong code does not pass.
        $postJson('/booking/verify-otp', ['phone' => '09120000002', 'code' => '00000'])->assertStatus(422);

        // Existing client is logged in after OTP verification.
        $client = \Modules\Clients\Entities\Client::create([
            'tenant_id' => $tenant->id,
            'username' => '09120000003',
            'full_name' => 'مراجع تست',
            'phone' => '09120000003',
        ]);
        \Modules\Sms\Entities\SmsOtp::create([
            'phone' => '09120000003',
            'code' => '54321',
            'context' => 'booking_client',
            'client_id' => $client->id,
            'expires_at' => now()->addMinutes(5),
        ]);

        $existingResponse = $postJson('/booking/verify-otp', ['phone' => '09120000003', 'code' => '54321']);
        $existingResponse->assertOk();
        $existingResponse->assertJsonPath('registered', true);
        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_doctor_profile_decodes_double_encoded_json_and_visibility_defaults_true(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $provider = $this->makeProvider($tenant);

        $profile = \Modules\Booking\App\Models\DoctorProfile::create([
            'tenant_id' => $tenant->id,
            'user_id' => $provider->id,
            'insurances' => json_encode(json_encode([['name' => 'تامین اجتماعی'], ['name' => 'بیمه ایران']], JSON_UNESCAPED_UNICODE), JSON_UNESCAPED_UNICODE),
            'visibility' => json_encode(json_encode(['insurances' => true], JSON_UNESCAPED_UNICODE), JSON_UNESCAPED_UNICODE),
            'stats' => json_encode(json_encode(['rating' => 4.9, 'reviews_count' => 128], JSON_UNESCAPED_UNICODE), JSON_UNESCAPED_UNICODE),
        ]);

        $fresh = $profile->fresh();
        $this->assertCount(2, $fresh->insurances);
        $this->assertSame('تامین اجتماعی', $fresh->insurances[0]['name']);
        $this->assertTrue($fresh->isVisible('insurances'));
        $this->assertTrue($fresh->isVisible('about_me'));
        $this->assertEquals(4.9, $fresh->stats['rating']);
        $this->assertSame(128, $fresh->stats['reviews_count']);
    }

    public function test_service_page_keeps_provider_step_when_single_provider_has_online_booking_off(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);

        $service->serviceProviders()
            ->where('provider_user_id', $provider->id)
            ->update(['override_online_booking_mode' => BookingService::ONLINE_MODE_FORCE_OFF]);

        $response = $this->get($this->tenantUrl($tenant, "/booking/service/{$service->id}"));

        $response->assertOk();
        $response->assertSee('انتخاب ارائه‌دهنده');
        $response->assertDontSee('type="hidden" name="provider_user_id" id="provider_user_id"', false);
    }

    public function test_slots_endpoint_returns_empty_when_online_booking_is_forced_off(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);

        $service->serviceProviders()
            ->where('provider_user_id', $provider->id)
            ->update(['override_online_booking_mode' => BookingService::ONLINE_MODE_FORCE_OFF]);

        $response = $this->getJson($this->tenantUrl(
            $tenant,
            "/booking/service/{$service->id}/slots?provider_user_id={$provider->id}&date_local=" . now()->addDay()->toDateString()
        ));

        $response->assertOk();
        $response->assertJsonPath('data', []);
    }

    public function test_earliest_endpoint_returns_next_available_slots(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);

        for ($weekday = 0; $weekday < 7; $weekday++) {
            BookingAvailabilityRule::create([
                'scope_type' => BookingAvailabilityRule::SCOPE_GLOBAL,
                'scope_id' => 0,
                'weekday' => $weekday,
                'is_closed' => false,
                'work_start_local' => '09:00',
                'work_end_local' => '12:00',
                'slot_duration_minutes' => 30,
                'capacity_per_slot' => 1,
            ]);
        }

        $response = $this->getJson($this->tenantUrl($tenant, "/booking/service/{$service->id}/earliest"));

        $response->assertOk();
        $response->assertJsonCount(3, 'data');
        $response->assertJsonPath('provider_user_id', $provider->id);

        $first = $response->json('data.0');
        $this->assertNotEmpty($first['start_at_utc']);
        $this->assertNotEmpty($first['local_date']);
    }

    public function test_calendar_endpoint_returns_days_for_the_whole_month(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);

        for ($weekday = 0; $weekday < 7; $weekday++) {
            BookingAvailabilityRule::create([
                'scope_type' => BookingAvailabilityRule::SCOPE_GLOBAL,
                'scope_id' => 0,
                'weekday' => $weekday,
                'is_closed' => false,
                'work_start_local' => '09:00',
                'work_end_local' => '12:00',
                'slot_duration_minutes' => 30,
                'capacity_per_slot' => 1,
            ]);
        }

        $month = now('Asia/Tehran')->startOfMonth()->addMonth();
        $response = $this->getJson($this->tenantUrl(
            $tenant,
            "/booking/service/{$service->id}/calendar?provider_user_id={$provider->id}&year={$month->year}&month={$month->month}"
        ));

        $response->assertOk();
        $days = $response->json('data');
        $this->assertCount($month->daysInMonth, $days);
        foreach ($days as $day) {
            $this->assertTrue($day['has_available_slots']);
            $this->assertFalse($day['is_closed']);
        }
    }

    public function test_earliest_endpoint_returns_empty_when_booking_is_inactive(): void
    {
        $tenant = $this->makeTenant([], []);
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);

        $response = $this->getJson($this->tenantUrl($tenant, "/booking/service/{$service->id}/earliest"));

        $response->assertOk();
        $response->assertJsonPath('data', []);
    }

    public function test_every_tenant_keeps_tenant_landing_as_its_web_theme(): void
    {
        $tenant = Tenant::create([
            'name' => 'Theme Tenant ' . Str::random(4),
            'subdomain' => 'theme-' . strtolower(Str::random(8)),
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $fresh = $tenant->fresh();
        $this->assertSame(
            PlatformTenantBootstrapper::TENANT_WEB_THEME,
            $fresh->settings['appearance']['web_theme_key'] ?? null
        );

        // An older snapshot pointing at the central theme must be reclaimed.
        $settings = $fresh->settings;
        $settings['appearance']['web_theme_key'] = 'default';
        $fresh->settings = $settings;
        $fresh->save();

        app(PlatformTenantBootstrapper::class)->bootstrapAppearance($fresh);

        $this->assertSame(
            PlatformTenantBootstrapper::TENANT_WEB_THEME,
            $fresh->fresh()->settings['appearance']['web_theme_key']
        );
    }

    public function test_tenant_home_always_renders_the_tenant_landing_theme(): void
    {
        $tenant = $this->makeTenant();

        $response = $this->get($this->tenantUrl($tenant, '/'));

        $response->assertOk();
        $response->assertSee('tenant-landing-title', false);
        $response->assertSee('id="hero"', false);
        $response->assertDontSee('hero-wrap', false);
    }

    public function test_guest_booking_creates_new_client_from_otp_and_custom_fields(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $this->fakeSms();
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);
        $this->makeWeeklyAvailability();

        ClientForm::create([
            'tenant_id' => $tenant->id,
            'name' => 'فرم تست مهمان',
            'key' => 'guest_test_' . Str::random(6),
            'is_active' => true,
            'schema' => [
                'fields' => [
                    [
                        'id' => 'favorite_color',
                        'type' => 'text',
                        'label' => 'رنگ مورد علاقه',
                        'required' => true,
                        'show_in_registration' => true,
                    ],
                ],
            ],
        ]);

        $phone = '09121110001';
        $code = $this->sendBookingOtpAndReadCode($tenant, $phone);

        $verify = $this->postJson($this->tenantUrl($tenant, '/booking/verify-otp'), [
            'phone' => $phone,
            'code' => $code,
        ], ['Accept' => 'application/json']);
        $verify->assertOk();
        $verify->assertJsonPath('success', true);
        $verify->assertJsonPath('registered', false);
        $verify->assertSessionHas('booking_verified_phone', $phone);

        $slot = $this->nextEarliestSlot($tenant, $service);
        $basePayload = [
            'provider_user_id' => $provider->id,
            'date_local' => $slot['local_date'],
            'start_at_utc' => $slot['start_at_utc'],
            'end_at_utc' => $slot['end_at_utc'],
            'phone' => $phone,
            'full_name' => 'مهمان تستی',
        ];
        $verifiedSession = ['booking_verified_phone' => $phone, 'booking_verified_at' => now()->timestamp];
        $bookUrl = $this->tenantUrl($tenant, "/booking/service/{$service->id}/book");

        // A required custom client field must be validated from client_data[...].
        $this->withSession($verifiedSession)
            ->post($bookUrl, $basePayload)
            ->assertSessionHasErrors('client_data.favorite_color');

        $this->assertNull(
            Client::withoutGlobalScopes()->where('phone', $phone)->first(),
            'No client account may be created when guest validation fails.'
        );

        // With valid input the guest account is created, signed in and booked.
        $response = $this->withSession($verifiedSession)->post($bookUrl, $basePayload + [
            'client_data' => ['favorite_color' => 'آبی'],
        ]);

        $this->assertStringContainsString('/booking/result/', (string) $response->headers->get('Location'));

        $client = Client::withoutGlobalScopes()->where('phone', $phone)->first();
        $this->assertNotNull($client);
        $this->assertSame('مهمان تستی', $client->full_name);
        $this->assertSame('آبی', $client->meta['favorite_color'] ?? null);

        $appointment = Appointment::query()->where('client_id', $client->id)->first();
        $this->assertNotNull($appointment);
        $this->assertSame((int) $service->id, (int) $appointment->service_id);
        $this->assertAuthenticatedAs($client, 'client');
        $this->assertNull(session('booking_verified_phone'));
    }

    public function test_guest_booking_logs_in_existing_client_and_books(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $this->fakeSms();
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);
        $this->makeWeeklyAvailability();

        $phone = '09121110002';
        $client = Client::create([
            'tenant_id' => $tenant->id,
            'username' => $phone,
            'full_name' => 'مشتری قبلی',
            'phone' => $phone,
        ]);

        $code = $this->sendBookingOtpAndReadCode($tenant, $phone);
        $verify = $this->postJson($this->tenantUrl($tenant, '/booking/verify-otp'), [
            'phone' => $phone,
            'code' => $code,
        ], ['Accept' => 'application/json']);
        $verify->assertOk();
        $verify->assertJsonPath('registered', true);
        $this->assertAuthenticatedAs($client, 'client');

        $slot = $this->nextEarliestSlot($tenant, $service);
        $response = $this->post($this->tenantUrl($tenant, "/booking/service/{$service->id}/book"), [
            'provider_user_id' => $provider->id,
            'date_local' => $slot['local_date'],
            'start_at_utc' => $slot['start_at_utc'],
            'end_at_utc' => $slot['end_at_utc'],
            'phone' => $phone,
        ]);

        $this->assertStringContainsString('/booking/result/', (string) $response->headers->get('Location'));
        $this->assertSame(1, Client::withoutGlobalScopes()->where('phone', $phone)->count());

        $appointment = Appointment::query()->where('client_id', $client->id)->first();
        $this->assertNotNull($appointment);
        $this->assertSame((int) $service->id, (int) $appointment->service_id);
    }

    public function test_expired_verified_phone_requires_a_new_otp_before_booking(): void
    {
        $tenant = $this->makeTenant(['booking'], ['online_booking' => true]);
        $this->tenantManager->setTenant($tenant);
        $this->makeBookingSetting(true);
        $this->fakeSms();
        $provider = $this->makeProvider($tenant);
        $service = $this->makeService($tenant, $provider);
        $this->makeWeeklyAvailability();

        $phone = '09121110003';
        $this->verifyGuestPhone($tenant, $phone);

        $slot = $this->nextEarliestSlot($tenant, $service);

        $response = $this->withSession([
            'booking_verified_phone' => $phone,
            'booking_verified_at' => now()->subMinutes(16)->timestamp,
        ])->post($this->tenantUrl($tenant, "/booking/service/{$service->id}/book"), [
            'provider_user_id' => $provider->id,
            'date_local' => $slot['local_date'],
            'start_at_utc' => $slot['start_at_utc'],
            'end_at_utc' => $slot['end_at_utc'],
            'phone' => $phone,
            'full_name' => 'مهمان منقضی',
        ]);

        $response->assertSessionHasErrors('otp_code');
        $response->assertSessionMissing('booking_verified_phone');
        $this->assertNull(Client::withoutGlobalScopes()->where('phone', $phone)->first());

        // A fresh verification within the TTL is still accepted.
        $fresh = $this->withSession([
            'booking_verified_phone' => $phone,
            'booking_verified_at' => now()->subMinutes(5)->timestamp,
        ])->post($this->tenantUrl($tenant, "/booking/service/{$service->id}/book"), [
            'provider_user_id' => $provider->id,
            'date_local' => $slot['local_date'],
            'start_at_utc' => $slot['start_at_utc'],
            'end_at_utc' => $slot['end_at_utc'],
            'phone' => $phone,
            'full_name' => 'مهمان تازه',
        ]);

        $this->assertStringContainsString('/booking/result/', (string) $fresh->headers->get('Location'));
        $this->assertNotNull(Client::withoutGlobalScopes()->where('phone', $phone)->first());
    }
}
