<?php

namespace Tests\Feature\Clients;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Clients\App\Http\Controllers\Portal\ClientAuthController;
use Modules\Clients\App\Services\PortalAuthMethod;
use Modules\Clients\Entities\Client;
use Modules\Clients\Entities\ClientSetting;
use Tests\TestCase;

/**
 * Client portal sign-in rules:
 *  - auth.mode (password | otp | both) is enforced on every endpoint, not only
 *    in the form markup.
 *  - In "both" mode a client can sign in with a phone number and a password.
 *  - A client created by OTP sign-up (generated password) sets their own
 *    password in the profile without knowing the generated one.
 *
 * Runs on an isolated in-memory SQLite database, never on the real one.
 */
class ClientPortalAuthTest extends TestCase
{
    private const CONNECTION = 'client_portal_auth_sqlite';

    private ?string $originalConnection = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = config('database.default');

        config([
            'database.connections.' . self::CONNECTION => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
            'database.default' => self::CONNECTION,
        ]);
        DB::purge(self::CONNECTION);
        DB::setDefaultConnection(self::CONNECTION);

        Schema::connection(self::CONNECTION)->create('clients', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('username')->nullable();
            $table->string('full_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('national_code')->nullable();
            $table->string('case_number')->nullable();
            $table->text('notes')->nullable();
            $table->string('password')->nullable();
            $table->boolean('password_generated')->default(false);
            $table->unsignedBigInteger('status_id')->nullable();
            $table->json('meta')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->rememberToken();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('client_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('client_forms', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name');
            $table->string('key');
            $table->boolean('is_active')->default(true);
            $table->json('schema')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('client_statuses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('key')->nullable();
            $table->string('label')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('sms_gateway_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('driver')->nullable();
            $table->text('config')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('sms_otps', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('phone');
            $table->string('code');
            $table->string('context')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('sms_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('to');
            $table->string('from')->nullable();
            $table->text('message')->nullable();
            $table->string('type')->nullable();
            $table->string('channel')->nullable();
            $table->string('status')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->text('error')->nullable();
            $table->string('driver')->nullable();
            $table->string('template_key')->nullable();
            $table->json('params')->nullable();
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        DB::purge(self::CONNECTION);

        if ($this->originalConnection !== null) {
            DB::setDefaultConnection($this->originalConnection);
            config(['database.default' => $this->originalConnection]);
        }

        parent::tearDown();
    }

    private function makeClient(array $attributes = [], bool $generated = false): Client
    {
        $client = Client::create(array_merge([
            'username' => 'portal-client',
            'full_name' => 'مشتری تست',
            'phone' => '09121234567',
            'password' => Hash::make('client-pass-123'),
        ], $attributes));

        if ($generated) {
            $client->forceFill(['password_generated' => true])->save();
        }

        return $client->fresh();
    }

    public function test_default_portal_mode_is_both_when_sms_module_is_available(): void
    {
        $view = app(ClientAuthController::class)->showLoginForm(app(\Modules\Clients\App\Services\ClientFormService::class));

        $this->assertSame('both', $view->getData()['mode']);
        $this->assertTrue($view->getData()['smsAvailable']);
    }

    public function test_check_username_returns_account_aware_methods_in_both_mode(): void
    {
        ClientSetting::setValue('auth.mode', 'both');
        ClientSetting::setValue('auth.default', 'otp');
        $this->makeClient(['username' => '09121234567', 'phone' => '09121234567']);

        $known = $this->postJson(route('client.login.check-username'), ['username' => '09121234567'])
            ->assertOk()->assertJson(['success' => true, 'exists' => true, 'can_use_password' => true]);
        $this->assertSame(['otp', 'password'], $known->json('methods'));
        $this->assertSame('otp', $known->json('default_method'));

        $generated = $this->makeClient(['username' => '09129990001', 'phone' => '09129990001'], generated: true);
        $gen = $this->postJson(route('client.login.check-username'), ['username' => '09129990001'])
            ->assertOk()->assertJson(['success' => true, 'exists' => true, 'can_use_password' => false]);
        $this->assertSame(['otp'], $gen->json('methods'));

        ClientSetting::setValue('auth.register_enabled', '1');
        $new = $this->postJson(route('client.login.check-username'), ['username' => '09128887777'])
            ->assertOk()->assertJson(['success' => true, 'exists' => false]);
        $this->assertSame(['otp'], $new->json('methods'));
    }

    public function test_check_username_respects_otp_only_and_password_only_settings(): void
    {
        $this->makeClient(['username' => '09121234567', 'phone' => '09121234567']);

        ClientSetting::setValue('auth.mode', 'otp');
        $otpOnly = $this->postJson(route('client.login.check-username'), ['username' => '09121234567'])
            ->assertOk()->assertJson(['exists' => true, 'can_use_password' => false]);
        $this->assertSame(['otp'], $otpOnly->json('methods'));

        ClientSetting::setValue('auth.mode', 'password');
        $passOnly = $this->postJson(route('client.login.check-username'), ['username' => '09121234567'])
            ->assertOk()->assertJson(['exists' => true, 'can_use_password' => true]);
        $this->assertSame(['password'], $passOnly->json('methods'));
        $this->assertSame('password', $passOnly->json('default_method'));
    }

    public function test_portal_auth_method_service_is_single_source_of_truth(): void
    {
        ClientSetting::setValue('auth.mode', 'both');
        ClientSetting::setValue('auth.default', 'password');
        $this->assertSame('both', PortalAuthMethod::mode());
        $this->assertSame(['otp', 'password'], PortalAuthMethod::enabledMethods());
        $this->assertSame('password', PortalAuthMethod::defaultMethod());

        ClientSetting::setValue('auth.mode', 'otp');
        $this->assertSame(['otp'], PortalAuthMethod::enabledMethods());
        $this->assertTrue(PortalAuthMethod::allowsOtp());
        $this->assertFalse(PortalAuthMethod::allowsPassword());
    }

    public function test_tenant_specific_settings_do_not_leak_into_central_portal(): void
    {
        DB::table('client_settings')->insert([
            ['tenant_id' => 744, 'key' => 'auth.default', 'value' => 'otp', 'created_at' => now(), 'updated_at' => now()],
            ['tenant_id' => 744, 'key' => 'auth.mode', 'value' => 'otp', 'created_at' => now(), 'updated_at' => now()],
        ]);
        ClientSetting::forgetKeys();

        // Central context (no active tenant) must ignore tenant rows.
        $this->assertSame('password', ClientSetting::getValue('auth.default', 'password'));
        $this->assertSame('both', ClientSetting::getValue('auth.mode', 'both'));

        // Writing a central setting must not overwrite the tenant row.
        ClientSetting::setValue('auth.default', 'password');
        $this->assertDatabaseHas('client_settings', ['tenant_id' => 744, 'key' => 'auth.default', 'value' => 'otp']);
        $this->assertDatabaseHas('client_settings', ['tenant_id' => null, 'key' => 'auth.default', 'value' => 'password']);

        // The owning tenant still reads its own override.
        $tenant = new \App\Models\Tenant();
        $tenant->id = 744;
        $manager = app(\App\Tenancy\TenantManager::class);
        $manager->setTenant($tenant);

        try {
            $this->assertSame('otp', ClientSetting::getValue('auth.default', 'password'));
            $this->assertSame('otp', ClientSetting::getValue('auth.mode', 'both'));
        } finally {
            $manager->setTenant(null);
            ClientSetting::forgetKeys();
        }
    }

    public function test_password_only_mode_blocks_otp_endpoints(): void
    {
        ClientSetting::setValue('auth.mode', 'password');

        $this->postJson(route('client.otp.send'), ['username' => '09121234567'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->postJson(route('client.otp.verify'), ['username' => '09121234567', 'code' => '12345'])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame(0, \Modules\Sms\Entities\SmsOtp::query()->count());
    }

    public function test_otp_only_mode_rejects_password_login(): void
    {
        ClientSetting::setValue('auth.mode', 'otp');
        $client = $this->makeClient();

        $this->post(route('client.login.submit'), [
            'username' => $client->username,
            'password' => 'client-pass-123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest('client');
    }

    public function test_both_mode_allows_phone_and_password_login(): void
    {
        ClientSetting::setValue('auth.mode', 'both');
        $client = $this->makeClient(['username' => '09121234567', 'phone' => '09121234567']);

        $this->post(route('client.login.submit'), [
            'username' => '09121234567',
            'password' => 'client-pass-123',
        ])->assertRedirect(route('client.dashboard'));

        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_both_mode_rejects_wrong_password(): void
    {
        ClientSetting::setValue('auth.mode', 'both');
        $this->makeClient(['username' => '09121234567', 'phone' => '09121234567']);

        $this->post(route('client.login.submit'), [
            'username' => '09121234567',
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest('client');
    }

    public function test_client_with_generated_password_sets_password_without_current_password(): void
    {
        $client = $this->makeClient([], generated: true);
        $this->actingAs($client, 'client');

        $this->put(route('client.profile.update'), [
            'full_name' => 'مشتری تست',
            'phone' => '09121234567',
            'password' => 'new-client-pass-123',
            'password_confirmation' => 'new-client-pass-123',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('client.profile.show'));

        $fresh = $client->fresh();
        $this->assertTrue(Hash::check('new-client-pass-123', $fresh->password));
        $this->assertFalse($fresh->password_generated);
    }

    public function test_client_with_known_password_must_confirm_current_password(): void
    {
        $client = $this->makeClient();
        $this->actingAs($client, 'client');

        $this->put(route('client.profile.update'), [
            'full_name' => 'مشتری تست',
            'phone' => '09121234567',
            'password' => 'new-client-pass-123',
            'password_confirmation' => 'new-client-pass-123',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('client-pass-123', $client->fresh()->password));

        $this->put(route('client.profile.update'), [
            'full_name' => 'مشتری تست',
            'phone' => '09121234567',
            'current_password' => 'wrong-current',
            'password' => 'new-client-pass-123',
            'password_confirmation' => 'new-client-pass-123',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('client.profile.update'), [
            'full_name' => 'مشتری تست',
            'phone' => '09121234567',
            'current_password' => 'client-pass-123',
            'password' => 'new-client-pass-123',
            'password_confirmation' => 'new-client-pass-123',
        ])->assertSessionHasNoErrors()
            ->assertRedirect(route('client.profile.show'));

        $fresh = $client->fresh();
        $this->assertTrue(Hash::check('new-client-pass-123', $fresh->password));
        $this->assertFalse($fresh->password_generated);
    }

    public function test_otp_registration_creates_client_with_generated_password_flag(): void
    {
        ClientSetting::setValue('auth.mode', 'both');
        ClientSetting::setValue('auth.register_enabled', '1');

        $this->post(route('client.register.submit'), [
            'via_otp' => '1',
            'username' => '09129998877',
            'phone' => '09129998877',
            'full_name' => 'مشتری ثبت‌نامی',
        ])->assertRedirect(route('client.dashboard'));

        $client = Client::query()->where('phone', '09129998877')->first();
        $this->assertNotNull($client);
        $this->assertTrue($client->password_generated);
        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_new_phone_otp_signup_collects_name_and_creates_generated_password_account(): void
    {
        ClientSetting::setValue('auth.mode', 'both');
        $phone = '09127776655';

        // check-username reports a new number can sign up via OTP by default.
        $this->postJson(route('client.login.check-username'), ['username' => $phone])
            ->assertOk()
            ->assertJson(['success' => true, 'exists' => false, 'register_enabled' => true, 'methods' => ['otp']]);

        // Send OTP to the unregistered number.
        $this->postJson(route('client.otp.send'), ['username' => $phone])
            ->assertOk()
            ->assertJson(['success' => true]);

        $otp = \Modules\Sms\Entities\SmsOtp::query()->where('phone', $phone)->latest()->first();
        $this->assertNotNull($otp);

        // Verifying the code opens the profile step, not a login.
        $this->postJson(route('client.otp.verify'), ['username' => $phone, 'code' => $otp->code])
            ->assertOk()
            ->assertJson(['success' => true, 'signup_step' => 'profile']);

        // Sign-up cannot proceed without a verified OTP session.
        $this->flushSession();
        $this->postJson(route('client.otp.register'), ['first_name' => 'علی', 'last_name' => 'محمدی'])
            ->assertStatus(422);

        // Re-send and verify to establish the session marker for the completion check.
        \Modules\Sms\Entities\SmsOtp::query()->where('phone', $phone)->delete();
        $this->postJson(route('client.otp.send'), ['username' => $phone])->assertOk();
        $otp = \Modules\Sms\Entities\SmsOtp::query()->where('phone', $phone)->latest()->first();
        $this->postJson(route('client.otp.verify'), ['username' => $phone, 'code' => $otp->code])
            ->assertOk()
            ->assertJson(['signup_step' => 'profile']);

        $this->postJson(route('client.otp.register'), ['first_name' => 'علی', 'last_name' => 'محمدی'])
            ->assertOk()
            ->assertJson(['success' => true, 'redirect' => route('client.dashboard')]);

        $client = Client::query()->where('phone', $phone)->first();
        $this->assertNotNull($client);
        $this->assertSame('علی محمدی', $client->full_name);
        $this->assertTrue($client->password_generated);
        $this->assertAuthenticatedAs($client, 'client');
    }

    public function test_otp_signup_is_blocked_when_tenant_disables_registration(): void
    {
        ClientSetting::setValue('auth.mode', 'both');
        ClientSetting::setValue('auth.register_enabled', '0');
        $phone = '09126665544';

        $this->postJson(route('client.login.check-username'), ['username' => $phone])
            ->assertOk()
            ->assertJson(['exists' => false, 'register_enabled' => false, 'methods' => []]);

        $this->postJson(route('client.otp.send'), ['username' => $phone])
            ->assertStatus(422);
    }

    public function test_local_signup_otp_returns_random_dev_code_without_sms_gateway(): void
    {
        ClientSetting::setValue('auth.mode', 'both');
        ClientSetting::setValue('auth.otp_length', 5);
        $phone = '09125554433';

        $response = $this->postJson(route('client.otp.send'), ['username' => $phone])
            ->assertOk()
            ->assertJson(['success' => true]);

        $devHint = $response->json('dev_hint');
        $this->assertMatchesRegularExpression('/^\d{5}$/', (string) $devHint);

        $otp = \Modules\Sms\Entities\SmsOtp::query()->where('phone', $phone)->latest()->first();
        $this->assertNotNull($otp);
        $this->assertSame($devHint, $otp->code);
        // Local environment skips the real SMS gateway, so no outgoing message is logged.
        $this->assertSame(0, DB::table('sms_messages')->count());

        // The displayed local code is the one actually accepted by verification.
        $this->postJson(route('client.otp.verify'), ['username' => $phone, 'code' => $devHint])
            ->assertOk()
            ->assertJson(['success' => true, 'signup_step' => 'profile']);
    }

    private function setTenant(?int $tenantId): void
    {
        $manager = app(\App\Tenancy\TenantManager::class);

        if ($tenantId === null) {
            $manager->setTenant(null);
            return;
        }

        $tenant = new \App\Models\Tenant();
        $tenant->id = $tenantId;
        $manager->setTenant($tenant);
    }

    private function insertActiveForm(?int $tenantId, array $fields): void
    {
        DB::table('client_forms')->insert([
            'tenant_id' => $tenantId,
            'name' => 'فرم ثبت‌نام تست',
            'key' => 'reg_test_' . uniqid(),
            'is_active' => true,
            'schema' => json_encode(['fields' => $fields], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function verifyOtpForNewPhone(string $phone): void
    {
        $send = $this->postJson(route('client.otp.send'), ['username' => $phone])->assertOk();
        $code = $send->json('dev_hint');
        $this->assertNotEmpty($code);

        $this->postJson(route('client.otp.verify'), ['username' => $phone, 'code' => $code])
            ->assertOk()
            ->assertJson(['success' => true, 'signup_step' => 'profile']);
    }

    public function test_otp_signup_collects_current_tenant_custom_fields_and_national_code(): void
    {
        $this->setTenant(744);
        ClientSetting::setValue('auth.mode', 'both');
        $this->insertActiveForm(744, [
            [
                'id' => 'national_code', 'type' => 'text', 'label' => 'کد ملی',
                'required' => true, 'show_in_registration' => true, 'is_system' => true,
            ],
            [
                'id' => 'job_title', 'type' => 'text', 'label' => 'عنوان شغلی',
                'required' => true, 'show_in_registration' => true,
            ],
            [
                'id' => 'favorite_color', 'type' => 'select', 'label' => 'رنگ مورد علاقه',
                'options_json' => "آبی\nقرمز", 'required' => false, 'show_in_registration' => true,
            ],
        ]);

        $phone = '09127770001';
        $this->verifyOtpForNewPhone($phone);

        $this->postJson(route('client.otp.register'), [
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            // Persian digits must be normalized before saving.
            'national_code' => '۰۰۱۲۳۴۵۶۷۸',
            'job_title' => 'مدیر',
            'favorite_color' => 'آبی',
        ])->assertOk()->assertJson(['success' => true, 'redirect' => route('client.dashboard')]);

        $client = Client::withoutGlobalScopes()->where('phone', $phone)->first();
        $this->assertNotNull($client);
        $this->assertSame(744, (int) $client->tenant_id);
        $this->assertSame('0012345678', $client->national_code);
        $this->assertSame('مدیر', $client->meta['job_title'] ?? null);
        $this->assertSame('آبی', $client->meta['favorite_color'] ?? null);
        $this->assertTrue($client->password_generated);
    }

    public function test_otp_signup_validates_required_and_option_custom_fields(): void
    {
        $this->setTenant(744);
        ClientSetting::setValue('auth.mode', 'both');
        $this->insertActiveForm(744, [
            [
                'id' => 'national_code', 'type' => 'text', 'label' => 'کد ملی',
                'required' => true, 'show_in_registration' => true, 'is_system' => true,
            ],
            [
                'id' => 'job_title', 'type' => 'text', 'label' => 'عنوان شغلی',
                'required' => true, 'show_in_registration' => true,
            ],
            [
                'id' => 'favorite_color', 'type' => 'select', 'label' => 'رنگ مورد علاقه',
                'options_json' => "آبی\nقرمز", 'required' => false, 'show_in_registration' => true,
            ],
        ]);

        $phone = '09127770002';
        $this->verifyOtpForNewPhone($phone);

        // Missing required tenant fields must be rejected.
        $this->postJson(route('client.otp.register'), [
            'first_name' => 'علی',
            'last_name' => 'محمدی',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['national_code', 'job_title']);

        // A select value outside the tenant's options must be rejected.
        $this->postJson(route('client.otp.register'), [
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            'national_code' => '0012345679',
            'job_title' => 'مدیر',
            'favorite_color' => 'سبز',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['favorite_color']);

        $this->assertNull(Client::withoutGlobalScopes()->where('phone', $phone)->first());
    }

    public function test_otp_signup_reads_custom_fields_only_from_the_current_tenant(): void
    {
        ClientSetting::setValue('auth.mode', 'both');

        // Another tenant has a required field that must never leak into this one.
        $this->insertActiveForm(999, [
            [
                'id' => 'other_tenant_field', 'type' => 'text', 'label' => 'فیلد مستاجر دیگر',
                'required' => true, 'show_in_registration' => true,
            ],
        ]);

        $this->setTenant(744);
        ClientSetting::setValue('auth.mode', 'both');
        $this->insertActiveForm(744, [
            [
                'id' => 'tenant_a_field', 'type' => 'text', 'label' => 'فیلد مستاجر الف',
                'required' => true, 'show_in_registration' => true,
            ],
        ]);

        $phone = '09127770003';
        $this->verifyOtpForNewPhone($phone);

        // Only tenant 744's field is required; tenant 999's field is unknown here.
        $this->postJson(route('client.otp.register'), [
            'first_name' => 'علی',
            'last_name' => 'محمدی',
        ])->assertStatus(422)->assertJsonValidationErrors(['tenant_a_field']);

        $this->postJson(route('client.otp.register'), [
            'first_name' => 'علی',
            'last_name' => 'محمدی',
            'tenant_a_field' => 'مقدار الف',
            'other_tenant_field' => 'نباید ذخیره شود',
        ])->assertOk();

        $client = Client::withoutGlobalScopes()->where('phone', $phone)->first();
        $this->assertNotNull($client);
        $this->assertSame('مقدار الف', $client->meta['tenant_a_field'] ?? null);
        $this->assertArrayNotHasKey('other_tenant_field', $client->meta ?? []);
    }

    public function test_classic_registration_uses_shared_tenant_registration_fields(): void
    {
        $this->setTenant(744);
        ClientSetting::setValue('auth.mode', 'both');
        ClientSetting::setValue('username_strategy', 'mobile');
        $this->insertActiveForm(744, [
            [
                'id' => 'national_code', 'type' => 'text', 'label' => 'کد ملی',
                'required' => true, 'show_in_registration' => true, 'is_system' => true,
            ],
            [
                'id' => 'job_title', 'type' => 'text', 'label' => 'عنوان شغلی',
                'required' => true, 'show_in_registration' => true,
            ],
        ]);

        $phone = '09127770004';

        $this->post(route('client.register.submit'), [
            'username' => $phone,
            'via_otp' => '1',
            'phone' => $phone,
            'full_name' => 'علی محمدی',
        ])->assertSessionHasErrors(['national_code', 'job_title']);

        $this->post(route('client.register.submit'), [
            'username' => $phone,
            'via_otp' => '1',
            'phone' => $phone,
            'full_name' => 'علی محمدی',
            'national_code' => '0012345680',
            'job_title' => 'کارشناس',
        ])->assertRedirect(route('client.dashboard'));

        $client = Client::withoutGlobalScopes()->where('phone', $phone)->first();
        $this->assertNotNull($client);
        $this->assertSame('0012345680', $client->national_code);
        $this->assertSame('کارشناس', $client->meta['job_title'] ?? null);
        $this->assertTrue($client->password_generated);
    }
}
