<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\ResellerHub\App\Http\Controllers\TenantSsoController;
use Modules\ResellerHub\App\Services\ImpersonationSessionService;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * End-to-end HTTP view of the impersonation handshake (login token -> tenant
 * session -> banner -> exit), complementing ImpersonationSessionTest.
 *
 * This suite was previously `tests/Feature/TenantExitImpersonationTest` and
 * asserted a host-wide "impersonator_token" recovery cookie. That cookie is
 * what leaked the banner into the reseller's own panel, so the contract is
 * deliberately the opposite now: no cookie, server-side state only.
 */
class TenantImpersonationHandshakeTest extends TestCase
{
    use UsesIsolatedDatabase;

    private Tenant $tenant;
    private User $impersonator;
    private User $target;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootIsolatedDatabase();
        $this->createPermissionTables();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password')->nullable();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->string('name')->nullable();
            $table->string('subdomain')->unique();
            $table->string('custom_domain')->nullable();
            $table->string('status')->default('active');
            $table->dateTime('plan_expires_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        $this->tenant = new Tenant();
        $this->tenant->forceFill([
            'name' => 'Handshake Clinic',
            'subdomain' => 'hs-' . Str::lower(Str::random(6)),
            'status' => 'active',
        ]);
        $this->tenant->save();

        $this->impersonator = User::forceCreate(['name' => 'Reseller Owner', 'email' => 'owner@example.test', 'password' => 'secret']);
        $this->target = User::forceCreate(['name' => 'Tenant Admin', 'email' => 'admin@example.test', 'password' => 'secret', 'tenant_id' => $this->tenant->id]);
    }

    protected function tearDown(): void
    {
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    /** @return array<int, string> */
    private function cookieNames(mixed $response): array
    {
        return array_map(
            static fn (Cookie $cookie): string => $cookie->getName(),
            $response instanceof \Symfony\Component\HttpFoundation\Response ? $response->headers->getCookies() : [],
        );
    }

    /** Simulate the central side of "login-as": a one-time login token is issued. */
    private function issueLoginToken(?string $fingerprint = 'central-fingerprint', string $userAgent = 'Symfony'): string
    {
        $token = Str::random(64);

        Cache::store('auth_state')->put('tenant_sso_' . $token, [
            'tenant_id' => (int) $this->tenant->id,
            'user_id' => (int) $this->target->id,
            'impersonator_id' => (int) $this->impersonator->id,
            'impersonator_fingerprint' => $fingerprint,
            'ip_address' => '127.0.0.1',
            'user_agent_hash' => md5($userAgent),
            'created_at' => now()->timestamp,
        ], now()->addSeconds(120));

        return $token;
    }

    public function test_login_token_opens_a_tenant_session_with_server_side_state_and_no_cookie(): void
    {
        $token = $this->issueLoginToken();

        $response = $this->get('/user/reseller/sso-login?token=' . $token);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(Auth::guard('web')->check(), 'The tenant admin is signed in');
        $this->assertSame((int) $this->target->id, (int) Auth::id());
        $this->assertTrue(app(ImpersonationSessionService::class)->isImpersonating(), 'The session is a managed impersonation');
        $this->assertNotContains(ImpersonationSessionService::LEGACY_COOKIE, $this->cookieNames($response));
        $this->assertNull(Cache::store('auth_state')->get('tenant_sso_' . $token), 'The login token is single use');
    }

    /**
     * Regression: TenantLoginHandoff (used by the post-payment enter bridge and
     * PostAuthRedirector) must write the ticket to the same auth_state store
     * the sso-login endpoint consumes. Writing to the default cache store made
     * every handoff bounce the buyer back to the workspace login page.
     */
    public function test_login_handoff_issued_ticket_is_consumable_by_sso_endpoint(): void
    {
        $url = app(\App\Auth\TenantLoginHandoff::class)->url($this->target, $this->tenant);

        $this->assertNotNull($url, 'Handoff URL must be issued for a valid tenant member');
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $token = (string) ($query['token'] ?? '');
        $this->assertSame(64, strlen($token));

        $response = $this->get('/user/reseller/sso-login?token=' . $token);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertTrue(Auth::guard('web')->check(), 'The workspace member must be signed in without a password');
        $this->assertSame((int) $this->target->id, (int) Auth::id());
        $this->assertNull(Cache::store('auth_state')->get('tenant_sso_' . $token), 'The login token is single use');
    }

    public function test_login_token_from_another_browser_or_replayed_is_rejected(): void
    {
        $token = $this->issueLoginToken('fp', 'Symfony');

        $response = $this->withServerVariables(['HTTP_USER_AGENT' => 'Another Browser'])->get('/user/reseller/sso-login?token=' . $token);
        $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));
        $this->assertFalse(Auth::guard('web')->check());

        // The same token presented by the browser it was issued to is still rejected once consumed.
        $replay = $this->get('/user/reseller/sso-login?token=' . $token);
        $this->assertStringContainsString('/login', (string) $replay->headers->get('Location'), 'A consumed token must not be replayable');
        $this->assertFalse(Auth::guard('web')->check());
    }

    public function test_banner_is_driven_by_validated_state_and_never_by_a_cookie(): void
    {
        // The stale cookie of the previous design, present on the reseller's own panel.
        $this->actingAs($this->impersonator);
        $this->app['request']->cookies->set(ImpersonationSessionService::LEGACY_COOKIE, encrypt(['v' => 2, 'impersonator_id' => $this->impersonator->id]));

        $resellerPanel = (string) view('components.ui.menu-notch', ['impersonating' => false])->render();
        $this->assertStringNotContainsString('exit-impersonation', $resellerPanel);
        $this->assertStringNotContainsString('در حال مدیریت', $resellerPanel);

        $tenantPanel = (string) view('components.ui.menu-notch', ['impersonating' => true])->render();
        $this->assertStringContainsString('exit-impersonation', $tenantPanel);
        $this->assertStringContainsString('بازگشت به نمایندگی', $tenantPanel);
    }

    public function test_views_never_read_impersonation_from_a_cookie_or_raw_session_keys_again(): void
    {
        $views = [
            resource_path('views/user/partials/topbar.blade.php'),
            resource_path('views/components/ui/menu-notch.blade.php'),
        ];

        foreach ($views as $path) {
            $this->assertFileExists($path);
            $source = (string) file_get_contents($path);
            $this->assertStringNotContainsString('impersonator_token', $source, "{$path} must not trust a host-wide cookie");
            $this->assertStringNotContainsString("session('impersonated_by')", $source, "{$path} must use the validated flag published by the guard middleware");
            $this->assertStringContainsString('$impersonating', $source);
        }
    }

    public function test_full_round_trip_login_then_exit(): void
    {
        $token = $this->issueLoginToken('central-fingerprint');
        $this->get('/user/reseller/sso-login?token=' . $token)->assertRedirect();

        $response = $this->post('/user/reseller/exit-impersonation');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertMatchesRegularExpression('#/user/reseller/sso-return\?token=[A-Za-z0-9]{64}$#', (string) $response->headers->get('Location'));
        $this->assertFalse(Auth::guard('web')->check());
    }

    private function begin(): void
    {
        $this->actingAs($this->target);
        $request = Request::create('/' . $this->tenant->subdomain . '/user/dashboard');
        app(ImpersonationSessionService::class)->begin(
            $request,
            (int) $this->impersonator->id,
            $this->tenant,
            $this->target,
            'central-fingerprint',
        );
    }

    public function test_exit_route_is_post_only(): void
    {
        $this->assertSame(['POST'], Route::getRoutes()->getByName('tenant.exit-impersonation')->methods());
        $this->assertSame(['POST'], Route::getRoutes()->getByName('reseller.tenants.login-as')->methods());
    }
}
