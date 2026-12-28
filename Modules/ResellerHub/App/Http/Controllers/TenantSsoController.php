<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\ResellerHub\App\Services\ImpersonationSessionService;
use Modules\ResellerHub\App\Services\ResellerAuditService;
use Throwable;

/**
 * One-time SSO handshake: "login-as" (central, authenticated) issues a
 * single-use, short-lived, browser-bound token; the tenant side consumes it and
 * opens a separate tenant session; "exit" closes that tenant session and sends
 * the browser back to the central panel.
 *
 * The central session of the impersonator is never logged out, re-logged-in or
 * re-issued during the whole round trip. The return link therefore authenticates
 * nobody: it only redirects, and only when the browser still holds the same
 * central session that started the impersonation.
 */
class TenantSsoController extends Controller
{
    /**
     * SSO token lifetime in seconds, from config.
     *
     * The cache entry expires on its own, but we also verify the embedded
     * `created_at` so the window holds even when the configured cache store
     * ignores TTLs.
     */
    protected function ssoTtl(): int
    {
        return max(30, (int)config('resellerhub.sso.token_ttl_seconds', 120));
    }

    /**
     * Handle one-time SSO login to a tenant CRM as its admin.
     */
    public function handle(Request $request): RedirectResponse
    {
        $ssoData = $this->consumeSsoToken($request);

        if ($ssoData instanceof RedirectResponse) {
            return $ssoData;
        }

        $tenantId = (int) $ssoData['tenant_id'];
        $userId = (int) $ssoData['user_id'];

        $tenant = Tenant::find($tenantId);
        if (!$tenant || !$tenant->isActive()) {
            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.tenant_not_found'),
            ]);
        }

        $user = User::where('tenant_id', $tenantId)->find($userId);

        if (!$user || !app(TenantRoleBoundary::class)->hasValidTenantIdentity($user)) {
            Log::warning('[security] Refused SSO login target with invalid tenant identity.', [
                'tenant_id' => $tenantId,
                'user_id' => $userId,
            ]);

            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.admin_not_found'),
            ]);
        }

        // Ensure current tenant context is bound
        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant($tenant);
        app()->instance('currentTenant', $tenant);
        view()->share('currentTenant', $tenant);

        // The tenant session always starts from scratch: whatever was in the
        // tenant-scoped session before (an old impersonation, a stale CSRF
        // token) is discarded, so no previous tenant tab can replay it.
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        // Impersonation sessions MUST be ephemeral (remember = false) so no
        // root-path remember_web_* cookie for the tenant user can outlive it.
        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        $recallerCookie = method_exists(Auth::guard('web'), 'getRecallerName')
            ? Auth::guard('web')->getRecallerName()
            : null;

        /** @var ImpersonationSessionService $impersonation */
        $impersonation = app(ImpersonationSessionService::class);
        $impersonatorId = (int) ($ssoData['impersonator_id'] ?? 0);

        if ($impersonatorId > 0) {
            $impersonation->begin(
                $request,
                $impersonatorId,
                $tenant,
                $user,
                $ssoData['impersonator_fingerprint'] ?? null,
            );

            try {
                app(ResellerAuditService::class)->logImpersonationStart($tenant, $impersonatorId, $request->ip(), $request->userAgent());
            } catch (Throwable $e) {
                Log::warning('[TenantSso] Failed to record audit: ' . $e->getMessage());
            }
        }

        $targetUrl = $tenantManager->getTenantUrl($tenant, 'user/dashboard');
        $response = redirect()->away($targetUrl)->with('success', __('resellerhub::messages.sso.login_success', ['name' => $tenant->name]));

        // Scrub the obsolete host-wide recovery cookie and any legacy
        // remember_web_* cookie: neither may outlive the handshake.
        $response->headers->setCookie(cookie()->forget(ImpersonationSessionService::LEGACY_COOKIE));

        if ($recallerCookie) {
            $response->headers->setCookie(cookie()->forget($recallerCookie));
        }

        return $response;
    }

    /**
     * Exit impersonation and return back to the reseller / super-admin dashboard.
     */
    public function exitImpersonation(Request $request): RedirectResponse
    {
        /** @var ImpersonationSessionService $impersonation */
        $impersonation = app(ImpersonationSessionService::class);

        // Single use: the server-side authorisation for this login is consumed
        // whether or not it is still live, and the audit trail is written.
        $summary = $impersonation->end(null, ImpersonationSessionService::REASON_EXIT);
        $tenantId = $summary['tenant_id'] ?? (int) session(ImpersonationSessionService::TENANT);

        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant(null);
        app()->instance('currentTenant', null);
        view()->share('currentTenant', null);

        $centralBase = $this->resolveCentralBaseUrl($request, $tenantManager);

        $recallerCookie = method_exists(Auth::guard('web'), 'getRecallerName')
            ? Auth::guard('web')->getRecallerName()
            : null;

        // The tenant session is destroyed unconditionally.
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($summary !== null) {
            $response = redirect()->away($centralBase . '/user/reseller/sso-return?token=' . $this->issueReturnToken($summary));
        } else {
            // Nothing verifiable to return to: never log anybody in from here.
            $response = redirect()->away($centralBase . '/login');
        }

        $response->headers->setCookie(cookie()->forget(ImpersonationSessionService::LEGACY_COOKIE));

        if ($recallerCookie) {
            $response->headers->setCookie(cookie()->forget($recallerCookie));
        }

        if ($tenantId > 0) {
            $tenantCookie = \App\Http\Middleware\ResolveTenantPath::tenantCookieName($tenantId);
            $response->headers->setCookie(cookie()->forget($tenantCookie));
        }

        return $response;
    }

    /**
     * Land back on the central panel. This endpoint authenticates nobody: the
     * browser must already hold the impersonator's own, unchanged central
     * session. Otherwise it is asked to sign in (and is returned to the
     * tenants list afterwards).
     */
    public function handleReturn(Request $request): RedirectResponse
    {
        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant(null);
        app()->instance('currentTenant', null);
        view()->share('currentTenant', null);

        /** @var ImpersonationSessionService $impersonation */
        $impersonation = app(ImpersonationSessionService::class);

        $targetPath = Route::has('reseller.tenants.index')
            ? route('reseller.tenants.index')
            : '/user/dashboard';

        $token = (string)$request->query('token');
        if ($token === '') {
            return redirect()->route('login')->withErrors(['email' => __('resellerhub::messages.sso.missing_token')]);
        }

        $returnData = Cache::store('auth_state')->pull('sso_return_' . $token);
        $issuedAt = is_array($returnData) ? (int) ($returnData['created_at'] ?? 0) : 0;

        if (!is_array($returnData) || (int) ($returnData['impersonator_id'] ?? 0) <= 0 || $issuedAt <= 0
            || (now()->timestamp - $issuedAt) > $this->ssoTtl()) {
            return redirect()->route('login')->withErrors(['email' => __('resellerhub::messages.sso.expired_token')]);
        }

        $user = Auth::guard('web')->user();
        $fingerprint = $returnData['impersonator_fingerprint'] ?? null;
        $fingerprintOk = !is_string($fingerprint) || $fingerprint === '' || hash_equals($fingerprint, $impersonation->fingerprint());
        $isPlatformOperator = false;

        if ($user && empty($user->tenant_id)) {
            $boundary = app(TenantRoleBoundary::class);
            $isPlatformOperator = $boundary->isPlatformStaff($user)
                || $boundary->roleNames($user) === [];

            if (!$isPlatformOperator && class_exists(\Modules\ResellerHub\App\Models\Reseller::class)) {
                try {
                    $isPlatformOperator = \Modules\ResellerHub\App\Models\Reseller::where('user_id', $user->id)->exists();
                } catch (Throwable) {
                }
            }
        }

        if ($isPlatformOperator
            && (int) $user->id === (int) $returnData['impersonator_id']
            && $fingerprintOk) {
            // The central session is intact: just go home. No login, no session
            // regeneration, no CSRF rotation — other open tabs keep working.
            return redirect()->to($targetPath)->with('success', __('resellerhub::messages.sso.return_success'));
        }

        $impersonation->forgetSessionState();

        if ($user !== null && !$isPlatformOperator) {
            // A tenant-bound (or otherwise non-operator) session must never be
            // treated as the platform identity that opened an impersonation.
            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.expired_token'),
            ]);
        }

        if ($user === null) {
            // The central session is gone. Nobody is signed in automatically:
            // after a normal sign-in the user lands on the tenants list.
            if ($request->hasSession()) {
                $request->session()->put('url.intended', $targetPath);
            }

            return redirect()->route('login')->with('info', __('resellerhub::messages.sso.central_session_missing'));
        }

        // Somebody else (or a newer login of the same person) is signed in centrally:
        // there is nothing of the original session to restore.
        return redirect()->to($targetPath)->with('info', __('resellerhub::messages.sso.central_session_missing'));
    }

    /**
     * Validate and atomically consume the one-time login token. Fails closed
     * on anything that is not a fresh, single-use, browser-bound token.
     *
     * @return array<string,mixed>|RedirectResponse
     */
    protected function consumeSsoToken(Request $request): array|RedirectResponse
    {
        $expired = fn (): RedirectResponse => redirect()->route('login')->withErrors([
            'email' => __('resellerhub::messages.sso.expired_token'),
        ]);

        $token = (string)$request->query('token');

        if ($token === '') {
            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.missing_token'),
            ]);
        }

        $ssoData = Cache::store('auth_state')->pull('tenant_sso_' . $token);

        if (!is_array($ssoData) || empty($ssoData['tenant_id']) || empty($ssoData['user_id'])) {
            return $expired();
        }

        // Defence in depth: reject a token that is older than the configured TTL even
        // if the cache store handed it back anyway.
        $issuedAt = (int)($ssoData['created_at'] ?? 0);
        if ($issuedAt <= 0 || (now()->timestamp - $issuedAt) > $this->ssoTtl()) {
            return $expired();
        }

        // Security: Validate IP address binding if present in SSO payload
        if (!empty($ssoData['ip_address']) && $ssoData['ip_address'] !== $request->ip()) {
            $isLocal = in_array($request->ip(), ['127.0.0.1', '::1'], true) && in_array($ssoData['ip_address'], ['127.0.0.1', '::1'], true);
            if (!$isLocal) {
                return redirect()->route('login')->withErrors([
                    'email' => __('resellerhub::messages.sso.ip_mismatch'),
                ]);
            }
        }

        if (!$this->userAgentMatches($ssoData, $request)) {
            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.invalid_context'),
            ]);
        }

        return $ssoData;
    }

    /**
     * Issue the single-use, short-lived "welcome back" ticket. It grants no
     * authentication — it only carries the identity and session fingerprint the
     * central panel will compare against the session it already has.
     *
     * @param array{impersonator_id:int, tenant_id:int, impersonator_fingerprint:?string} $summary
     */
    protected function issueReturnToken(array $summary): string
    {
        $token = Str::random(64);

        Cache::store('auth_state')->put('sso_return_' . $token, [
            'impersonator_id' => (int) $summary['impersonator_id'],
            'exited_tenant_id' => (int) $summary['tenant_id'],
            'impersonator_fingerprint' => $summary['impersonator_fingerprint'] ?? null,
            'created_at' => now()->timestamp,
        ], now()->addSeconds($this->ssoTtl()));

        return $token;
    }

    /**
     * Resolve the central host URL without blindly redirecting to a stale APP_URL
     * when the current request is already served from a central host (path-based tenancy).
     */
    protected function resolveCentralBaseUrl(Request $request, TenantManager $tenantManager): string
    {
        $host = $request->getHost();
        $isTenantHost = !empty($tenantManager->extractSubdomain($host));

        if (!$isTenantHost) {
            $cleanHost = preg_replace('/^www\./i', '', $host);
            $isTenantHost = Tenant::where('custom_domain', $host)
                ->orWhere('custom_domain', $cleanHost)
                ->orWhere('custom_domain', 'www.' . $cleanHost)
                ->exists();
        }

        if (!$isTenantHost && $request->getHttpHost()) {
            return rtrim($request->getSchemeAndHttpHost(), '/');
        }

        $appUrl = rtrim((string) config('app.url', ''), '/');
        if (!empty($appUrl) && filter_var($appUrl, FILTER_VALIDATE_URL)) {
            return $appUrl;
        }

        $protocol = $request->isSecure() ? 'https://' : 'http://';
        $centralDomains = $tenantManager->getCentralDomains();
        $targetCentral = $centralDomains[0] ?? $request->getHttpHost();

        return rtrim($protocol . $targetCentral, '/');
    }

    /**
     * Bind an SSO token to the browser that requested it. Fails closed: a
     * payload without a user-agent hash is rejected.
     *
     * @param array<string,mixed> $payload
     */
    protected function userAgentMatches(array $payload, Request $request): bool
    {
        $expected = $payload['user_agent_hash'] ?? null;

        if (!is_string($expected) || $expected === '') {
            return false;
        }

        return hash_equals($expected, md5((string)$request->userAgent()));
    }
}
