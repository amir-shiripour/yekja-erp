<?php

namespace Tests\Feature\Auth;

use App\Auth\OtpService;
use App\Auth\PostAuthRedirector;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Modules\Sms\Entities\SmsOtp;
use Tests\TestCase;

/**
 * Covers the security rules of the single sign in / sign up pipeline.
 * Runs on its own in-memory SQLite database, never on the real one.
 */
class UnifiedAuthFlowTest extends TestCase
{
    private const CONNECTION = 'auth_flow_sqlite';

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

        Schema::connection(self::CONNECTION)->create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('mobile')->nullable();
            $table->string('password');
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subdomain')->unique();
            $table->string('custom_domain')->nullable();
            $table->string('status')->default(Tenant::STATUS_ACTIVE);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection(self::CONNECTION)->create('sms_otps', function (Blueprint $table) {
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

        // Dedicated auth_state cache store (SSO/handoff tickets) uses the
        // default connection, so its table must exist in this isolated DB.
        Schema::connection(self::CONNECTION)->create('auth_state_cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
            $table->index('expiration');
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

    public function test_code_is_hashed_and_can_be_used_once(): void
    {
        $service = app(OtpService::class);

        $sent = $service->send('09121234567');
        $this->assertTrue($sent['ok']);

        $record = SmsOtp::query()->latest('id')->first();
        $this->assertNotNull($record);
        $this->assertNotSame($sent['dev_hint'], $record->code, 'OTP must not be stored in plain text');
        $this->assertTrue(Hash::check((string) $sent['dev_hint'], $record->code));

        $this->assertTrue($service->verify('09121234567', (string) $sent['dev_hint'])['ok']);
        $this->assertFalse($service->verify('09121234567', (string) $sent['dev_hint'])['ok'], 'A used code must fail');
    }

    public function test_wrong_code_counts_attempts_and_locks_after_five_tries(): void
    {
        $service = app(OtpService::class);

        $sent = $service->send('09121234567');
        $this->assertTrue($sent['ok']);

        for ($i = 1; $i <= OtpService::MAX_ATTEMPTS; $i++) {
            $this->assertFalse($service->verify('09121234567', '000000')['ok']);
        }

        // The correct code is refused after the attempt limit.
        $this->assertFalse($service->verify('09121234567', (string) $sent['dev_hint'])['ok']);
    }

    public function test_resend_is_throttled(): void
    {
        $service = app(OtpService::class);

        $this->assertTrue($service->send('09121234567')['ok']);

        $second = $service->send('09121234567');
        $this->assertFalse($second['ok']);
        $this->assertGreaterThan(0, $second['retry_after']);
        $this->assertSame(1, SmsOtp::query()->count());
    }

    public function test_expired_code_is_refused(): void
    {
        $service = app(OtpService::class);

        $sent = $service->send('09121234567');
        SmsOtp::query()->latest('id')->first()->update(['expires_at' => now()->subMinute()]);

        $this->assertFalse($service->verify('09121234567', (string) $sent['dev_hint'])['ok']);
    }

    public function test_platform_roles_are_never_public_registration_roles(): void
    {
        $boundary = app(TenantRoleBoundary::class);

        $this->assertFalse($boundary->isPublicRegistrationRole('super-admin'));
        $this->assertFalse($boundary->isPublicRegistrationRole('admin'));
    }

    public function test_workspace_member_is_never_sent_to_admin_panel(): void
    {
        $tenant = Tenant::create([
            'name' => 'Workspace',
            'subdomain' => 'flow-test',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $user = new User([
            'tenant_id' => $tenant->id,
            'name' => 'Workspace Admin',
            'email' => 'workspace-admin@example.com',
        ]);
        $user->id = 99;
        // Roles stay in memory: this test needs no roles tables.
        $user->setRelation('roles', collect());

        session()->put('url.intended', 'http://localhost/admin/users');

        $url = app(PostAuthRedirector::class)->for($user);

        $this->assertStringNotContainsString('/admin', $url);
        $this->assertStringContainsString('flow-test/user/', $url);
        // The workspace session needs a one-time handoff, not a second login.
        $this->assertStringContainsString('sso-login?token=', $url);
    }
}
