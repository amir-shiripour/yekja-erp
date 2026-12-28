<?php

namespace Tests\Feature\Auth;

use App\Auth\AuthMethod;
use App\Auth\OtpService;
use App\Livewire\Auth\UnifiedAuth;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Sms\Entities\SmsOtp;
use Tests\TestCase;

/**
 * A mobile number is an OTP identity, never a password identity.
 *
 * Workspace / sub-account admins are provisioned with a random password they
 * were never shown, so any code path that routes their phone number to the
 * password form strands them at login. These tests guard every entry point of
 * that invariant on an isolated in-memory SQLite database.
 */
class MobileOtpLoginTest extends TestCase
{
    private const CONNECTION = 'mobile_otp_sqlite';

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

        Schema::connection(self::CONNECTION)->create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('mobile')->nullable();
            $table->string('password');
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
        DB::purge(self::CONNECTION);

        if ($this->originalConnection !== null) {
            DB::setDefaultConnection($this->originalConnection);
            config(['database.default' => $this->originalConnection]);
        }

        parent::tearDown();
    }

    private function setSetting(string $key, string $value): void
    {
        DB::table('settings')->updateOrInsert(
            ['key' => $key, 'tenant_id' => null],
            ['value' => $value]
        );
        app(\Modules\Settings\Services\TenantSettingsService::class)->flush();
    }

    private function makeUser(): User
    {
        return User::create([
            'name' => 'زیرمجموعه تستی',
            'email' => '09223112331@users.local',
            'mobile' => '09223112331',
            'password' => Hash::make('hidden-random-password'),
        ]);
    }

    public function test_auth_method_helper_classifies_mobile_and_settings(): void
    {
        $this->assertTrue(AuthMethod::smsEnabled());
        $this->assertTrue(AuthMethod::passwordEnabled());
        $this->assertTrue(AuthMethod::isMobile('09223112331'));
        $this->assertTrue(AuthMethod::isMobile('+989223112331'));
        $this->assertTrue(AuthMethod::isMobile('۹۲۲۳۱۱۲۳۳۱'));
        $this->assertFalse(AuthMethod::isMobile('admin@example.com'));
        $this->assertTrue(AuthMethod::requiresOtp('09223112331'));
        $this->assertFalse(AuthMethod::requiresOtp('admin@example.com'));

        $this->setSetting('auth_sms_enabled', '0');
        $this->assertFalse(AuthMethod::smsEnabled());
        $this->assertFalse(AuthMethod::requiresOtp('09223112331'));
    }

    public function test_mobile_identifier_always_sends_otp_and_never_shows_password_step(): void
    {
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->assertSet('step', 'code')
            ->assertSet('mode', 'otp')
            ->assertSet('identifier', '09223112331')
            ->assertNotSet('step', 'password');

        $this->assertSame(1, SmsOtp::query()->where('phone', '09223112331')->count());
    }

    public function test_email_identifier_still_uses_password_step(): void
    {
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331@users.local')
            ->call('submitIdentifier')
            ->assertSet('step', 'password')
            ->assertSet('mode', 'password');
    }

    public function test_failed_password_login_with_mobile_does_not_trap_on_password_step(): void
    {
        session()->flash('auth.failed_login_email', '09223112331');
        session()->flash('auth.failed_login_message', 'ایمیل یا رمز عبور اشتباه است.');

        Livewire::test(UnifiedAuth::class)
            ->assertSet('step', 'identifier')
            ->assertSet('mode', 'otp')
            ->assertSet('identifier', '09223112331')
            ->assertNotSet('step', 'password');
    }

    public function test_use_password_with_mobile_identifier_does_not_bind_phone_to_password_form(): void
    {
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('usePassword')
            ->assertSet('step', 'identifier')
            ->assertSet('mode', 'otp')
            ->assertSet('identifier', '');
    }

    public function test_fortify_rejects_password_authentication_for_mobile_when_sms_enabled(): void
    {
        $this->makeUser();

        $this->post('/login', [
            'email' => '09223112331',
            'password' => 'hidden-random-password',
        ])->assertSessionHas('auth.failed_login_email', '09223112331');

        $this->assertGuest();
        $this->assertStringContainsString('کد پیامکی', (string) session('auth.failed_login_message'));
    }

    public function test_fortify_still_allows_email_password_authentication(): void
    {
        $this->makeUser();

        $this->post('/login', [
            'email' => '09223112331@users.local',
            'password' => 'hidden-random-password',
        ])->assertRedirect();

        $this->assertAuthenticated();
    }

    public function test_sms_disabled_keeps_legacy_mobile_password_fallback(): void
    {
        $this->setSetting('auth_sms_enabled', '0');
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->assertSet('step', 'password')
            ->assertSet('mode', 'password');

        $this->assertSame(0, SmsOtp::query()->count());
    }
}
