<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Modules\ResellerHub\App\Http\Middleware\GuardImpersonationSession;
use Modules\ResellerHub\App\Services\ImpersonationSessionService;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contract of the reseller "login-as" (impersonation) round trip.
 *
 *  - state lives in the tenant session + a server-side record only (no cookie),
 *  - the banner is driven by validated state, never by a browser cookie,
 *  - an expired/revoked record logs the tenant login out (fail closed),
 *  - "back to my account" never authenticates anyone and never disturbs the
 *    impersonator's own central session.
 */
class ImpersonationSessionTest extends TestCase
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

        $this->tenant = new Tenant();
        $this->tenant->forceFill([
            'name' => 'Impersonated Clinic',
            'subdomain' => 'imp-' . Str::lower(Str::random(6)),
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

    // ------------------------------------------------------------------ helpers

    private function service(): ImpersonationSessionService
    {
        return app(ImpersonationSessionService::class);
    }

    /** Simulate the tenant side of "login-as": the session is the impersonated tenant login. */
    private function beginImpersonation(?string $fingerprint = 'central-fingerprint'): string
    {
        $this->actingAs($this->target);

        return $this->service()->begin(
            Request::create('/' . $this->tenant->subdomain . '/user/dashboard'),
            (int) $this->impersonator->id,
            $this->tenant,
            $this->target,
            $fingerprint,
        );
    }

    private function runGuard(Request $request): Response
    {
        $request->setLaravelSession(session());

        return (new GuardImpersonationSession())->handle($request, fn () => response('ok'));
    }

    /** @return array<int, string> */
    private function responseCookieNames(Response $response): array
    {
        return array_map(static fn (Cookie $cookie): string => $cookie->getName(), $response->headers->getCookies());
    }

    private function storeTicket(?string $fingerprint, ?int $impersonatorId = null, ?int $issuedAt = null): string
    {
        $token = 'ticket_' . Str::random(16);

        Cache::store('auth_state')->put('sso_return_' . $token, [
            'impersonator_id' => $impersonatorId ?? (int) $this->impersonator->id,
            'exited_tenant_id' => (int) $this->tenant->id,
            'impersonator_fingerprint' => $fingerprint,
            'created_at' => $issuedAt ?? now()->timestamp,
        ], now()->addSeconds(120));

        return $token;
    }

    // ------------------------------------------------------------------ state

    public function test_impersonation_state_lives_in_the_tenant_session_and_on_the_server_only(): void
    {
        $jti = $this->beginImpersonation();

        $this->assertSame($jti, session(ImpersonationSessionService::JTI));
        $this->assertSame((int) $this->impersonator->id, (int) session(ImpersonationSessionService::BY));
        $this->assertIsArray(Cache::store('auth_state')->get('impersonation_jti_' . $jti));
        $this->assertTrue($this->service()->isImpersonating());
    }

    public function test_impersonation_cannot_outlive_the_session_lifetime(): void
    {
        config(['session.lifetime' => 120, 'resellerhub.sso.impersonation_max_seconds' => 0]);
        $this->assertSame(7200, $this->service()->maxLifetimeSeconds());

        config(['resellerhub.sso.impersonation_max_seconds' => 900]);
        $this->assertSame(900, $this->service()->maxLifetimeSeconds(), 'A configured value may shorten but never extend.');

        config(['resellerhub.sso.impersonation_max_seconds' => 999999]);
        $this->assertSame(7200, $this->service()->maxLifetimeSeconds());
    }

    public function test_only_the_impersonated_tenant_login_counts_as_impersonating(): void
    {
        $this->beginImpersonation();

        // The reseller's own panel identity is never "impersonating".
        $this->actingAs($this->impersonator);

        $this->assertFalse($this->service()->isImpersonating());
    }

    // ------------------------------------------------------------------ guard

    public function test_legacy_host_cookie_is_purged_and_never_shows_the_banner_on_the_resellers_own_panel(): void
    {
        $this->actingAs($this->impersonator);

        // A stale cookie left by the previous design, presented on the reseller's own panel.
        $request = Request::create('/user/reseller/tenants', 'GET', cookies: [
            ImpersonationSessionService::LEGACY_COOKIE => encrypt(['v' => 2, 'impersonator_id' => $this->impersonator->id]),
        ]);

        $response = $this->runGuard($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse(view()->shared('impersonating'));
        $this->assertContains(ImpersonationSessionService::LEGACY_COOKIE, $this->responseCookieNames($response));
        $this->assertArrayNotHasKey(ImpersonationSessionService::JTI, session()->all());
    }

    public function test_guard_publishes_the_banner_flag_only_for_a_live_impersonation(): void
    {
        $this->actingAs($this->target);

        $response = $this->runGuard(Request::create('/' . $this->tenant->subdomain . '/user/dashboard', 'GET'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse(view()->shared('impersonating'));

        $this->beginImpersonation();

        $response = $this->runGuard(Request::create('/' . $this->tenant->subdomain . '/user/dashboard', 'GET'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue(view()->shared('impersonating'));
    }

    public function test_guard_logs_the_tenant_login_out_when_the_impersonation_record_expired(): void
    {
        $jti = $this->beginImpersonation();
        Cache::store('auth_state')->forget('impersonation_jti_' . $jti);

        $response = $this->runGuard(Request::create('/' . $this->tenant->subdomain . '/user/dashboard', 'GET'));

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));
        $this->assertFalse(Auth::guard('web')->check());
        $this->assertArrayNotHasKey(ImpersonationSessionService::JTI, session()->all());
    }

    public function test_guard_never_touches_an_unrelated_login_that_only_carries_stale_markers(): void
    {
        $this->actingAs($this->impersonator)->withSession([
            ImpersonationSessionService::BY => $this->impersonator->id,
            ImpersonationSessionService::TENANT => $this->tenant->id,
            ImpersonationSessionService::JTI => 'stale-jti',
        ]);

        $response = $this->runGuard(Request::create('/user/reseller/tenants', 'GET'));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertSame((int) $this->impersonator->id, (int) Auth::id());
        $this->assertArrayNotHasKey(ImpersonationSessionService::JTI, session()->all());
    }

    // ------------------------------------------------------------------ exit / return

    public function test_exit_destroys_the_tenant_login_and_issues_a_bound_return_ticket(): void
    {
        $jti = $this->beginImpersonation('central-fp');

        $response = $this->post('/user/reseller/exit-impersonation');

        $location = (string) $response->headers->get('Location');
        $this->assertSame(302, $response->getStatusCode());
        $this->assertMatchesRegularExpression('#/user/reseller/sso-return\?token=[A-Za-z0-9]{64}$#', $location);
        $this->assertFalse(Auth::guard('web')->check(), 'The tenant login must be destroyed on exit');
        $this->assertNull(Cache::store('auth_state')->get('impersonation_jti_' . $jti), 'The record is single use');

        $ticket = Cache::store('auth_state')->get('sso_return_' . Str::after($location, 'token='));
        $this->assertIsArray($ticket);
        $this->assertSame((int) $this->impersonator->id, (int) $ticket['impersonator_id']);
        $this->assertSame((int) $this->tenant->id, (int) $ticket['exited_tenant_id']);
        $this->assertSame('central-fp', $ticket['impersonator_fingerprint']);
    }

    public function test_exit_without_any_impersonation_state_just_sends_the_browser_to_login(): void
    {
        $this->actingAs($this->target);

        $response = $this->post('/user/reseller/exit-impersonation');

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));
        $this->assertFalse(Auth::guard('web')->check());
    }

    public function test_exit_is_never_a_get_route(): void
    {
        $this->beginImpersonation();

        $this->get('/user/reseller/exit-impersonation')->assertStatus(405);
        $this->assertTrue(Auth::guard('web')->check(), 'A GET must not end the session');
    }

    public function test_return_sends_the_impersonator_home_when_their_central_session_is_still_alive(): void
    {
        // The reseller's own central session, exactly as it was before "login-as".
        $this->actingAs($this->impersonator);
        $sessionId = session()->getId();
        $token = $this->storeTicket($this->service()->fingerprint());

        // A real browser presents the central session cookie on the return request.
        $response = $this->withCookie(config('session.cookie'), $sessionId)
            ->get('/user/reseller/sso-return?token=' . $token);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringNotContainsString('/login', (string) $response->headers->get('Location'));
        $this->assertStringNotContainsString('sso-return', (string) $response->headers->get('Location'));
        $this->assertTrue(Auth::guard('web')->check());
        $this->assertSame((int) $this->impersonator->id, (int) Auth::id());
        $this->assertNull(Cache::store('auth_state')->get('sso_return_' . $token), 'The ticket is single use');
    }

    public function test_return_never_rewrites_the_central_session_or_its_csrf_token(): void
    {
        $this->actingAs($this->impersonator);
        $sessionId = session()->getId();
        session()->put('_token', 'the-token-rendered-into-the-resellers-open-tabs');
        $token = $this->storeTicket($this->service()->fingerprint());

        $request = Request::create('/user/reseller/sso-return?token=' . $token);
        $request->setLaravelSession(session());

        $response = app(\Modules\ResellerHub\App\Http\Controllers\TenantSsoController::class)->handleReturn($request);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame($sessionId, session()->getId(), 'The central session id must not change');
        $this->assertSame('the-token-rendered-into-the-resellers-open-tabs', session()->token(), 'The central CSRF token must not rotate: open tabs keep working');
    }

    public function test_return_never_signs_anybody_in_when_the_central_session_is_missing(): void
    {
        $token = $this->storeTicket('central-fp');

        // The central session expired while the reseller was inside the tenant.
        $response = $this->get('/user/reseller/sso-return?token=' . $token);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));
        $this->assertFalse(Auth::guard('web')->check(), 'A return link must never log anybody in');
    }

    public function test_return_rejects_a_ticket_that_belongs_to_another_user_or_another_session(): void
    {
        // Another person is signed in centrally: they must not be told "welcome back" as the impersonator.
        $this->actingAs($this->target);
        $token = $this->storeTicket('whatever');

        $response = $this->get('/user/reseller/sso-return?token=' . $token);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringNotContainsString('sso-return', (string) $response->headers->get('Location'));
        $this->assertSame((int) $this->target->id, (int) Auth::id());
    }

    public function test_return_rejects_an_expired_or_replayed_ticket(): void
    {
        $this->actingAs($this->impersonator);
        $service = $this->service();

        $stale = $this->storeTicket($service->fingerprint(), null, now()->timestamp - 600);
        $response = $this->get('/user/reseller/sso-return?token=' . $stale);
        $this->assertStringContainsString('/login', (string) $response->headers->get('Location'));

        $live = $this->storeTicket($service->fingerprint());
        $this->get('/user/reseller/sso-return?token=' . $live)->assertRedirect();
        $replay = $this->get('/user/reseller/sso-return?token=' . $live);
        $this->assertStringContainsString('/login', (string) $replay->headers->get('Location'), 'A consumed ticket must be rejected');
    }
}
