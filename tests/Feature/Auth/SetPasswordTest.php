<?php

namespace Tests\Feature\Auth;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use App\Auth\SignupService;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Accounts provisioned with a generated password (OTP sign-up, workspace
 * provisioning) may set their own password without knowing the generated one;
 * every other account still has to confirm the current password.
 *
 * Runs on an isolated in-memory SQLite database, never on the real one.
 */
class SetPasswordTest extends TestCase
{
    private const CONNECTION = 'set_password_sqlite';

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

    private function makeUser(bool $generated): User
    {
        $user = User::create([
            'name' => 'کاربر تست',
            'email' => 'user@example.com',
            'mobile' => '09121234567',
            'password' => Hash::make('generated-or-known-password'),
        ]);

        if ($generated) {
            $user->forceFill(['password_generated' => true])->save();
        }

        return $user->fresh();
    }

    private function updatePassword(User $user, array $input): void
    {
        app(UpdateUserPassword::class)->update($user, $input);
    }

    private function updatePasswordError(User $user, array $input): ?string
    {
        try {
            $this->updatePassword($user, $input);
        } catch (ValidationException $e) {
            return (string) collect($e->errors())->flatten()->first();
        }

        return null;
    }

    public function test_user_with_generated_password_sets_password_without_current_password(): void
    {
        $user = $this->makeUser(generated: true);
        $this->actingAs($user);

        $this->updatePassword($user, [
            'password' => 'my-new-password-123',
            'password_confirmation' => 'my-new-password-123',
        ]);

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('my-new-password-123', $fresh->password));
        $this->assertFalse($fresh->password_generated);
    }

    public function test_user_with_known_password_must_confirm_current_password(): void
    {
        $user = $this->makeUser(generated: false);
        $this->actingAs($user);

        $missing = $this->updatePasswordError($user, [
            'password' => 'my-new-password-123',
            'password_confirmation' => 'my-new-password-123',
        ]);
        $this->assertNotNull($missing, 'Current password must be required for a known password.');

        $wrong = $this->updatePasswordError($user, [
            'current_password' => 'not-the-password',
            'password' => 'my-new-password-123',
            'password_confirmation' => 'my-new-password-123',
        ]);
        $this->assertNotNull($wrong, 'A wrong current password must be rejected.');
        $this->assertTrue(Hash::check('generated-or-known-password', $user->fresh()->password));

        $this->updatePassword($user, [
            'current_password' => 'generated-or-known-password',
            'password' => 'my-new-password-123',
            'password_confirmation' => 'my-new-password-123',
        ]);

        $this->assertTrue(Hash::check('my-new-password-123', $user->fresh()->password));
        $this->assertFalse($user->fresh()->password_generated);
    }

    public function test_mismatched_password_confirmation_is_rejected(): void
    {
        $user = $this->makeUser(generated: true);
        $this->actingAs($user);

        $error = $this->updatePasswordError($user, [
            'password' => 'my-new-password-123',
            'password_confirmation' => 'different-password',
        ]);

        $this->assertNotNull($error);
        $this->assertTrue($user->fresh()->password_generated);
    }

    public function test_reset_password_clears_generated_flag(): void
    {
        $user = $this->makeUser(generated: true);

        app(ResetUserPassword::class)->reset($user, [
            'password' => 'reset-password-123',
            'password_confirmation' => 'reset-password-123',
        ]);

        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('reset-password-123', $fresh->password));
        $this->assertFalse($fresh->password_generated);
    }

    public function test_mobile_signup_marks_generated_password_and_email_signup_does_not(): void
    {
        $signup = app(SignupService::class);

        $mobileUser = $signup->createMobileAccount('کاربر موبایلی', '09121234567');
        $this->assertTrue($mobileUser->fresh()->password_generated);
        $this->assertStringEndsWith('@users.local', $mobileUser->email);

        $emailUser = $signup->createAccount([
            'name' => 'کاربر ایمیلی',
            'email' => 'email-user@example.com',
            'password' => Hash::make('chosen-password-123'),
        ]);
        $this->assertFalse($emailUser->fresh()->password_generated);
    }
}
