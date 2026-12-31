<?php

namespace Tests\Feature\Auth;

use App\Auth\AuthMethod;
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
 * Mobile sign-in rules:
 *  - When both SMS and passwords are enabled, entering a mobile number offers a
 *    choice between a password and an SMS code; the code is only sent after the
 *    visitor picks it.
 *  - When only one method is enabled, that method is used directly.
 *  - Accounts provisioned with a generated password can never sign in with a
 *    password until the owner sets one, so the OTP path always stays available.
 *
 * Runs on an isolated in-memory SQLite database, never on the real one.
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

    private function makeUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'زیرمجموعه تستی',
            'email' => '09223112331@users.local',
            'mobile' => '09223112331',
            'password' => Hash::make('known-password'),
        ], $attributes));
    }

    public function test_auth_method_helper_classifies_mobile_and_settings(): void
    {
        $this->assertTrue(AuthMethod::smsEnabled());
        $this->assertTrue(AuthMethod::passwordEnabled());
        $this->assertTrue(AuthMethod::isMobile('09223112331'));
        $this->assertTrue(AuthMethod::isMobile('+989223112331'));
        $this->assertTrue(AuthMethod::isMobile('۹۲۲۳۱۱۲۳۳۱'));
        $this->assertFalse(AuthMethod::isMobile('admin@example.com'));

        // Mobile + both switches on: the visitor chooses between OTP and password.
        $this->assertSame([AuthMethod::OTP, AuthMethod::PASSWORD], AuthMethod::availableMethods('09223112331'));
        $this->assertTrue(AuthMethod::allowsOtp('09223112331'));
        $this->assertTrue(AuthMethod::allowsPassword('09223112331'));
        $this->assertTrue(AuthMethod::choiceRequired('09223112331'));
        $this->assertFalse(AuthMethod::requiresOtp('09223112331'));

        // Default channel is mobile: an e-mail address is not a valid identifier.
        $this->assertSame(AuthMethod::CHANNEL_MOBILE, AuthMethod::channel());
        $this->assertFalse(AuthMethod::allowsPassword('admin@example.com'));
        $this->assertSame([], AuthMethod::availableMethods('admin@example.com'));

        // E-mail channel: e-mail + password only, no OTP for mobile numbers.
        $this->setSetting('auth_channel', 'email');
        $this->assertTrue(AuthMethod::emailChannel());
        $this->assertSame([AuthMethod::PASSWORD], AuthMethod::availableMethods('admin@example.com'));
        $this->assertFalse(AuthMethod::allowsOtp('09223112331'));
        $this->assertFalse(AuthMethod::allowsPassword('09223112331'));
        $this->assertSame([], AuthMethod::availableMethods('09223112331'));
        $this->setSetting('auth_channel', 'mobile');
        $this->assertFalse(AuthMethod::emailChannel());

        // SMS switched off: password is the only path for mobile too.
        $this->setSetting('auth_sms_enabled', '0');
        $this->assertSame([AuthMethod::PASSWORD], AuthMethod::availableMethods('09223112331'));
        $this->assertFalse(AuthMethod::allowsOtp('09223112331'));
        $this->assertFalse(AuthMethod::requiresOtp('09223112331'));

        // Passwords switched off: mobile can only use OTP.
        $this->setSetting('auth_sms_enabled', '1');
        $this->setSetting('auth_password_enabled', '0');
        $this->assertSame([AuthMethod::OTP], AuthMethod::availableMethods('09223112331'));
        $this->assertTrue(AuthMethod::requiresOtp('09223112331'));
        $this->assertFalse(AuthMethod::choiceRequired('09223112331'));
        $this->assertFalse(AuthMethod::allowsPassword('09223112331'));
    }

    public function test_mobile_with_both_methods_shows_method_choice_without_sending_code(): void
    {
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->assertSet('step', 'method')
            ->assertSet('mode', 'password')
            ->assertSet('identifier', '09223112331')
            ->assertSet('isNew', false)
            ->assertSet('canUsePassword', true)
            ->assertNotSet('step', 'password')
            ->assertNotSet('step', 'code');

        $this->assertSame(0, SmsOtp::query()->count(), 'No SMS is sent before the visitor chooses OTP.');
    }

    public function test_new_mobile_number_without_account_goes_straight_to_otp(): void
    {
        // No user with this number exists: the visitor is signing up, so there
        // is no password to ask for. The code is sent immediately.
        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09224551221')
            ->call('submitIdentifier')
            ->assertSet('step', 'code')
            ->assertSet('mode', 'otp')
            ->assertSet('identifier', '09224551221')
            ->assertSet('canUsePassword', false)
            ->assertNotSet('step', 'method');

        $this->assertSame(1, SmsOtp::query()->where('phone', '09224551221')->count());
    }

    public function test_generated_password_account_goes_straight_to_otp_without_method_choice(): void
    {
        // Provisioned accounts have a generated password nobody knows, so the
        // password option would always fail: go straight to the SMS code.
        $user = $this->makeUser();
        $user->forceFill(['password_generated' => true])->save();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->assertSet('step', 'code')
            ->assertSet('mode', 'otp')
            ->assertSet('canUsePassword', false)
            ->assertNotSet('step', 'method');

        $this->assertSame(1, SmsOtp::query()->where('phone', '09223112331')->count());
    }

    public function test_priority_sms_marks_otp_as_the_recommended_method(): void
    {
        $this->setSetting('auth_priority_method', 'sms');
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->assertSet('step', 'method')
            ->assertSet('mode', 'otp');
    }

    public function test_choosing_otp_from_method_step_sends_code_and_opens_code_step(): void
    {
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->call('chooseMethod', 'otp')
            ->assertSet('step', 'code')
            ->assertSet('mode', 'otp')
            ->assertSet('identifier', '09223112331');

        $this->assertSame(1, SmsOtp::query()->where('phone', '09223112331')->count());
    }

    public function test_choosing_password_from_method_step_opens_password_step_and_keeps_identifier(): void
    {
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->call('chooseMethod', 'password')
            ->assertSet('step', 'password')
            ->assertSet('mode', 'password')
            ->assertSet('identifier', '09223112331')
            ->assertSet('isNew', false);

        $this->assertSame(0, SmsOtp::query()->count());
    }

    public function test_mobile_with_only_otp_enabled_goes_straight_to_code_step(): void
    {
        $this->setSetting('auth_password_enabled', '0');
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->assertSet('step', 'code')
            ->assertSet('mode', 'otp');

        $this->assertSame(1, SmsOtp::query()->where('phone', '09223112331')->count());
    }

    public function test_mobile_with_sms_disabled_keeps_password_step(): void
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

    public function test_use_otp_from_password_step_sends_code_without_returning_to_method_step(): void
    {
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->call('chooseMethod', 'password')
            ->call('useOtp')
            ->assertSet('step', 'code')
            ->assertSet('mode', 'otp')
            ->assertSet('identifier', '09223112331');

        $this->assertSame(1, SmsOtp::query()->where('phone', '09223112331')->count());
    }

    public function test_use_password_from_code_step_returns_to_password_step_for_mobile(): void
    {
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->call('chooseMethod', 'otp')
            ->call('usePassword')
            ->assertSet('step', 'password')
            ->assertSet('mode', 'password')
            ->assertSet('identifier', '09223112331');
    }

    public function test_use_password_from_code_step_is_refused_for_number_without_usable_password(): void
    {
        // New number: no account, no password. The visitor stays on the OTP
        // code step and is told that a code is the way in.
        $component = Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09224551221')
            ->call('submitIdentifier')
            ->assertSet('step', 'code')
            ->call('usePassword')
            ->assertSet('step', 'code')
            ->assertSet('mode', 'otp')
            ->assertSet('canUsePassword', false)
            ->assertSet('identifier', '09224551221');

        $this->assertStringContainsString('رمز عبوری تعیین نشده', (string) $component->get('notice'));
    }

    public function test_use_password_with_mobile_is_refused_when_passwords_are_disabled(): void
    {
        $this->setSetting('auth_password_enabled', '0');
        $this->makeUser();

        // The password switch is off, so usePassword() is a no-op: the visitor
        // stays on the OTP code step with the same number.
        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331')
            ->call('submitIdentifier')
            ->assertSet('step', 'code')
            ->call('usePassword')
            ->assertSet('step', 'code')
            ->assertSet('mode', 'otp')
            ->assertSet('identifier', '09223112331');
    }

    public function test_email_identifier_still_uses_password_step(): void
    {
        $this->setSetting('auth_channel', 'email');
        $this->makeUser();

        Livewire::test(UnifiedAuth::class)
            ->set('identifier', '09223112331@users.local')
            ->call('submitIdentifier')
            ->assertSet('step', 'password')
            ->assertSet('mode', 'password')
            ->assertSet('method', 'email');
    }

    public function test_email_identifier_is_refused_when_passwords_are_disabled(): void
    {
        $this->setSetting('auth_channel', 'email');
        $this->setSetting('auth_password_enabled', '0');

        $component = Livewire::test(UnifiedAuth::class)
            ->set('identifier', 'admin@example.com')
            ->call('submitIdentifier')
            ->assertSet('step', 'identifier')
            ->assertNotSet('step', 'password');

        $this->assertStringContainsString('غیرفعال', (string) $component->get('error'));
    }

    public function test_fortify_accepts_mobile_password_when_password_is_enabled(): void
    {
        $this->makeUser();

        $this->post('/login', [
            'email' => '09223112331',
            'password' => 'known-password',
        ])->assertRedirect();

        $this->assertAuthenticated();
        $this->assertSame('mobile', session('login_method'));
        $this->assertTrue((bool) session('auth_via_mobile'));
    }

    public function test_fortify_rejects_password_for_generated_password_account(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['password_generated' => true])->save();

        $this->post('/login', [
            'email' => '09223112331',
            'password' => 'known-password',
        ])->assertSessionHas('auth.failed_login_email', '09223112331');

        $this->assertGuest();
        $this->assertStringContainsString('اشتباه', (string) session('auth.failed_login_message'));
    }

    public function test_fortify_rejects_mobile_password_when_passwords_are_disabled(): void
    {
        $this->setSetting('auth_password_enabled', '0');
        $this->makeUser();

        $this->post('/login', [
            'email' => '09223112331',
            'password' => 'known-password',
        ])->assertSessionHas('auth.failed_login_email', '09223112331');

        $this->assertGuest();
        $this->assertStringContainsString('غیرفعال', (string) session('auth.failed_login_message'));
    }

    public function test_fortify_still_allows_email_password_authentication(): void
    {
        $this->setSetting('auth_channel', 'email');
        $this->makeUser();

        $this->post('/login', [
            'email' => '09223112331@users.local',
            'password' => 'known-password',
        ])->assertRedirect();

        $this->assertAuthenticated();
        $this->assertSame('email', session('login_method'));
    }

    public function test_failed_password_login_with_mobile_stays_on_password_step_when_password_allowed(): void
    {
        $this->makeUser();
        session()->flash('auth.failed_login_email', '09223112331');
        session()->flash('auth.failed_login_message', 'ایمیل/شماره موبایل یا رمز عبور اشتباه است.');

        Livewire::test(UnifiedAuth::class)
            ->assertSet('step', 'password')
            ->assertSet('mode', 'password')
            ->assertSet('canUsePassword', true)
            ->assertSet('identifier', '09223112331');
    }

    public function test_failed_password_login_with_generated_password_mobile_returns_to_otp(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['password_generated' => true])->save();
        session()->flash('auth.failed_login_email', '09223112331');
        session()->flash('auth.failed_login_message', 'ایمیل/شماره موبایل یا رمز عبور اشتباه است.');

        $component = Livewire::test(UnifiedAuth::class)
            ->assertSet('step', 'identifier')
            ->assertSet('mode', 'otp')
            ->assertSet('canUsePassword', false)
            ->assertSet('identifier', '09223112331');

        $this->assertStringContainsString('کد پیامکی', (string) $component->get('error'));
    }

    public function test_failed_password_login_with_mobile_returns_to_otp_when_password_disabled(): void
    {
        $this->setSetting('auth_password_enabled', '0');
        session()->flash('auth.failed_login_email', '09223112331');
        session()->flash('auth.failed_login_message', 'ایمیل/شماره موبایل یا رمز عبور اشتباه است.');

        Livewire::test(UnifiedAuth::class)
            ->assertSet('step', 'identifier')
            ->assertSet('mode', 'otp')
            ->assertSet('identifier', '09223112331');
    }
}
