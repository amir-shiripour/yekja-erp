<?php

namespace Tests\Feature\Auth;

use App\Auth\AuthMethod;
use App\Livewire\Auth\UnifiedAuth;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Settings\Http\Controllers\SettingsController;
use Modules\Sms\Entities\SmsOtp;
use Tests\TestCase;

/**
 * First-step identifier channel (`auth_channel`):
 *  - default is mobile for every tenant;
 *  - mobile channel rejects e-mail addresses and keeps the existing OTP/password flow;
 *  - e-mail channel accepts only e-mail + password: no OTP and no method choice;
 *  - a tenant override beats the global default.
 *
 * Runs on an isolated in-memory SQLite database, never on the real one.
 */
class AuthChannelTest extends TestCase
{
    private const CONNECTION = 'auth_channel_sqlite';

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

        Schema::connection(self::CONNECTION)->create('settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
        });
        $this->setSetting('auth_sms_enabled', '1');
        $this->setSetting('auth_password_enabled', '1');
        $this->setSetting('auth_priority_method', 'password');
        $this->setSetting('registration', '[]');
        $this->setSetting('registration_direct_workspace', '0');

        Schema::connection(self::CONNECTION)->create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('subdomain')->unique();
            $table->string('custom_domain')->nullable();
            $table->string('status')->default(Tenant::STATUS_ACTIVE);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection(self::CONNECTION)->create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('mobile')->nullable();
            $table->string('password');
            $table->boolean('password_generated')->default(false);
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('sms_otps', function (Blueprint $table): void {
            $table->id();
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
    }

    protected function tearDown(): void
    {
        app(TenantManager::class)->setTenant(null);
        DB::purge(self::CONNECTION);

        if ($this->originalConnection !== null) {
            DB::setDefaultConnection($this->originalConnection);
            config(['database.default' => $this->originalConnection]);
        }

        parent::tearDown();
    }

    private function setSetting(string $key, string $value, ?int $tenantId = null): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => $key, 'tenant_id' => $tenantId],
            ['value' => $value]
        );
        app(\Modules\Settings\Services\TenantSettingsService::class)->flush();
    }

    private function makeUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'کاربر تستی',
            'email' => 'admin@example.com',
            'mobile' => '09120000001',
            'password' => Hash::make('known-password'),
        ], $attributes));
    }

    public function test_default_channel_is_mobile_and_email_is_rejected(): void
    {
        $this->assertSame(AuthMethod::CHANNEL_MOBILE, AuthMethod::channel());
        $this->assertFalse(AuthMethod::emailChannel());
        $this->assertTrue(AuthMethod::allowsOtp('09120000001'));
        $this->assertTrue(AuthMethod::allowsPassword('09120000001'));
        $this->assertFalse(AuthMethod::allowsPassword('admin@example.com'));

        $component = Livewire::test(UnifiedAuth::class)
            ->set('identifier', 'admin@example.com')
            ->call('submitIdentifier')
            ->assertSet('step', 'identifier')
            ->assertSet('method', 'mobile');

        $this->assertStringContainsString('ایمیل', (string) $component->get('error'));
        $this->assertSame(0, SmsOtp::query()->count());

        // Mobile numbers still follow the existing flow (method choice here).
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09120000001')
            ->call('submitIdentifier')
            ->assertSet('step', 'method')
            ->assertSet('method', 'mobile');
    }

    public function test_email_channel_accepts_only_email_and_password(): void
    {
        $this->setSetting('auth_channel', 'email');
        $this->makeUser();

        $this->assertTrue(AuthMethod::emailChannel());
        $this->assertFalse(AuthMethod::allowsOtp('09120000001'));
        $this->assertFalse(AuthMethod::allowsPassword('09120000001'));
        $this->assertTrue(AuthMethod::allowsPassword('admin@example.com'));

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', 'ADMIN@example.com')
            ->call('submitIdentifier')
            ->assertSet('step', 'password')
            ->assertSet('mode', 'password')
            ->assertSet('method', 'email')
            ->assertSet('identifier', 'admin@example.com')
            ->assertSet('isNew', false)
            ->assertSet('canUsePassword', true);

        $this->assertSame(0, SmsOtp::query()->count());

        // A mobile number is not a valid first-step identifier in this channel.
        $mobileComponent = Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09120000001')
            ->call('submitIdentifier')
            ->assertSet('step', 'identifier')
            ->assertNotSet('step', 'password')
            ->assertNotSet('step', 'method');

        $this->assertStringContainsString('ایمیل', (string) $mobileComponent->get('error'));
    }

    public function test_email_channel_blocks_every_otp_action_even_when_called_directly(): void
    {
        $this->setSetting('auth_channel', 'email');

        $component = Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09120000001')
            ->call('chooseMethod', 'otp');
        $this->assertStringContainsString('ایمیل', (string) $component->get('error'));

        $component = Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09120000001')
            ->call('verifyCode')
            ->assertSet('step', 'identifier');
        $this->assertStringContainsString('غیرفعال', (string) $component->get('error'));

        $component = Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09120000001')
            ->call('resend');
        $this->assertStringContainsString('امکان‌پذیر نیست', (string) $component->get('error'));

        // A tampered smsAvailable flag must not open the OTP path.
        $component = Livewire::test(UnifiedAuth::class)
            ->set('smsAvailable', true)
            ->set('identifier', '09120000001')
            ->call('useOtp')
            ->assertSet('step', 'identifier');

        $component = Livewire::test(UnifiedAuth::class)
            ->set('name', 'کاربر جدید')
            ->set('terms', true)
            ->call('completeSignup');
        $this->assertStringContainsString('غیرفعال', (string) $component->get('error'));

        $this->assertSame(0, SmsOtp::query()->count());
    }

    public function test_email_channel_rejects_new_email_when_no_public_role_is_enabled(): void
    {
        $this->setSetting('auth_channel', 'email');

        $component = Livewire::test(UnifiedAuth::class)
            ->set('identifier', 'new-user@example.com')
            ->call('submitIdentifier')
            ->assertSet('step', 'identifier')
            ->assertNotSet('step', 'password');

        $this->assertStringContainsString('ثبت‌نام', (string) $component->get('error'));
    }

    public function test_tenant_channel_override_beats_the_global_default(): void
    {
        $this->makeUser();
        $this->setSetting('auth_channel', 'email', 744);

        $manager = app(TenantManager::class);
        $tenant = new Tenant();
        $tenant->id = 744;
        $manager->setTenant($tenant);

        $this->assertTrue(AuthMethod::emailChannel());
        $this->assertTrue(AuthMethod::allowsPassword('admin@example.com'));
        $this->assertFalse(AuthMethod::allowsOtp('09120000001'));

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', 'admin@example.com')
            ->call('submitIdentifier')
            ->assertSet('step', 'password')
            ->assertSet('method', 'email');

        // Outside the tenant the global default (mobile) applies again.
        $manager->setTenant(null);
        app(\Modules\Settings\Services\TenantSettingsService::class)->flush();

        $this->assertFalse(AuthMethod::emailChannel());
        $this->assertTrue(AuthMethod::allowsOtp('09120000001'));
        $this->assertFalse(AuthMethod::allowsPassword('admin@example.com'));
    }

    public function test_fortify_password_login_respects_the_channel(): void
    {
        $this->makeUser();

        // Default mobile channel: an e-mail + password post is refused.
        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'known-password',
        ])->assertSessionHas('auth.failed_login_email', 'admin@example.com');
        $this->assertGuest();

        // E-mail channel: e-mail + password signs in; mobile + password does not.
        $this->setSetting('auth_channel', 'email');

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'known-password',
        ])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame('email', session('login_method'));

        auth()->logout();

        $this->post('/login', [
            'email' => '09120000001',
            'password' => 'known-password',
        ])->assertSessionHas('auth.failed_login_email', '09120000001');
        $this->assertGuest();
    }

    public function test_both_channel_accepts_email_and_mobile_with_their_own_flows(): void
    {
        $this->setSetting('auth_channel', 'both');
        $this->makeUser();

        $this->assertSame(AuthMethod::CHANNEL_BOTH, AuthMethod::channel());
        $this->assertTrue(AuthMethod::allowsEmailLogin());
        $this->assertTrue(AuthMethod::allowsMobileLogin());
        $this->assertFalse(AuthMethod::emailChannel());
        $this->assertFalse(AuthMethod::mobileChannel());
        $this->assertTrue(AuthMethod::allowsOtp('09120000001'));
        $this->assertTrue(AuthMethod::allowsPassword('09120000001'));
        $this->assertTrue(AuthMethod::allowsPassword('admin@example.com'));

        // E-mail opens the password step directly (no OTP for e-mail).
        Livewire::test(UnifiedAuth::class)
            ->set('identifier', 'admin@example.com')
            ->call('submitIdentifier')
            ->assertSet('step', 'password')
            ->assertSet('mode', 'password')
            ->assertSet('method', '')
            ->assertSet('canUsePassword', true);

        // Mobile keeps the existing password/OTP method choice.
        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09120000001')
            ->call('submitIdentifier')
            ->assertSet('step', 'method')
            ->assertSet('method', '');

        $this->assertSame(0, SmsOtp::query()->count());
    }

    public function test_fortify_accepts_both_identifiers_in_both_channel(): void
    {
        $this->setSetting('auth_channel', 'both');
        $this->makeUser();

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'known-password',
        ])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame('email', session('login_method'));

        auth()->logout();

        $this->post('/login', [
            'email' => '09120000001',
            'password' => 'known-password',
        ])->assertRedirect();
        $this->assertAuthenticated();
        $this->assertSame('mobile', session('login_method'));
    }

    public function test_central_channel_override_does_not_leak_to_tenants(): void
    {
        $this->makeUser();

        // Platform default for every tenant is mobile; the central system has its
        // own override (tenant_id = 0) set to "both".
        $this->setSetting('auth_channel', 'mobile');
        $this->setSetting('auth_channel', 'both', \Modules\Settings\Services\TenantSettingsService::CENTRAL_TENANT_ID);

        $this->assertSame(AuthMethod::CHANNEL_BOTH, AuthMethod::channel());
        $this->assertTrue(AuthMethod::allowsPassword('admin@example.com'));
        $this->assertTrue(AuthMethod::allowsPassword('09120000001'));

        $manager = app(TenantManager::class);
        $tenant = new Tenant();
        $tenant->id = 744;
        $manager->setTenant($tenant);
        app(\Modules\Settings\Services\TenantSettingsService::class)->flush();

        // Tenants never inherit the central-only override: they stay mobile-only.
        $this->assertSame(AuthMethod::CHANNEL_MOBILE, AuthMethod::channel());
        $this->assertFalse(AuthMethod::allowsPassword('admin@example.com'));
        $this->assertTrue(AuthMethod::allowsPassword('09120000001'));

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', 'admin@example.com')
            ->call('submitIdentifier')
            ->assertSet('step', 'identifier')
            ->assertSet('method', 'mobile');

        // A tenant-level override still beats the platform default.
        $this->setSetting('auth_channel', 'email', 744);

        $this->assertSame(AuthMethod::CHANNEL_EMAIL, AuthMethod::channel());

        $manager->setTenant(null);
        app(\Modules\Settings\Services\TenantSettingsService::class)->flush();
    }

    public function test_settings_controller_saves_channel_and_forces_password_for_email_mode(): void
    {
        $centralId = \Modules\Settings\Services\TenantSettingsService::CENTRAL_TENANT_ID;

        $request = Request::create('/settings', 'POST', [
            'active_tab' => 'registration',
            'auth_channel' => 'email',
            'auth_sms_enabled' => '1',
            'registration_direct_workspace' => '0',
        ]);
        $request->setLaravelSession(app('session.store'));
        $this->app->instance('request', $request);

        app(SettingsController::class)->update($request);

        // Saved as a central-only override so tenants keep the platform default.
        $this->assertSame('email', DB::table('settings')->where('key', 'auth_channel')->where('tenant_id', $centralId)->value('value'));
        $this->assertNull(DB::table('settings')->where('key', 'auth_channel')->whereNull('tenant_id')->value('value'));
        $this->assertSame('1', DB::table('settings')->where('key', 'auth_password_enabled')->whereNull('tenant_id')->value('value'));

        // "both" is accepted too and also forces the password switch on.
        app(\Modules\Settings\Services\TenantSettingsService::class)->flush();
        $request = Request::create('/settings', 'POST', [
            'active_tab' => 'registration',
            'auth_channel' => 'both',
            'auth_sms_enabled' => '1',
            'registration_direct_workspace' => '0',
        ]);
        $request->setLaravelSession(app('session.store'));
        $this->app->instance('request', $request);

        app(SettingsController::class)->update($request);

        $this->assertSame('both', DB::table('settings')->where('key', 'auth_channel')->where('tenant_id', $centralId)->value('value'));
        $this->assertSame('1', DB::table('settings')->where('key', 'auth_password_enabled')->whereNull('tenant_id')->value('value'));

        // Unknown channel values fall back to mobile.
        app(\Modules\Settings\Services\TenantSettingsService::class)->flush();
        $request = Request::create('/settings', 'POST', [
            'active_tab' => 'registration',
            'auth_channel' => 'fax',
            'auth_sms_enabled' => '1',
            'auth_password_enabled' => '1',
            'registration_direct_workspace' => '0',
        ]);
        $request->setLaravelSession(app('session.store'));
        $this->app->instance('request', $request);

        app(SettingsController::class)->update($request);

        $this->assertSame('mobile', DB::table('settings')->where('key', 'auth_channel')->where('tenant_id', $centralId)->value('value'));
    }

    public function test_settings_view_renders_channel_safely_when_setting_is_absent(): void
    {
        // Regression: a fresh server with no `auth_channel` row used to throw
        // "Undefined array key auth_channel" in the settings blade (500 on /settings).
        $view = file_get_contents(base_path('Modules/Settings/resources/views/index.blade.php'));
        $this->assertIsString($view);

        // The blade must not read $settings['auth_channel'] without a ?? fallback.
        $this->assertDoesNotMatchRegularExpression('/\$settings\[\'auth_channel\'\](?!\s*\?\?)/', $view);
        // It defines a normalized $authChannel once, then reuses it.
        $this->assertStringContainsString('$authChannel = $settings[\'auth_channel\'] ?? \'mobile\';', $view);
        $this->assertStringContainsString("channel: '{{ \$authChannel }}'", $view);

        // Simulate the compiled @php normalization with auth_channel missing.
        $settings = ['auth_sms_enabled' => '1'];
        $authChannel = $settings['auth_channel'] ?? 'mobile';
        if (!in_array($authChannel, ['mobile', 'email', 'both'], true)) {
            $authChannel = 'mobile';
        }
        $this->assertSame('mobile', $authChannel);
    }
}
