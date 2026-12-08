<?php

namespace Modules\ResellerHub\App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Modules\ResellerHub\App\Services\ResellerAuditService;
use Throwable;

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
        $token = (string)$request->query('token');

        if (empty($token)) {
            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.missing_token'),
            ]);
        }

        // Pull the SSO payload (one-time usage only)
        $ssoData = Cache::pull('tenant_sso_' . $token);

        if (!$ssoData || empty($ssoData['tenant_id']) || empty($ssoData['user_id'])) {
            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.expired_token'),
            ]);
        }

        // Defence in depth: reject a token that is older than the configured TTL even
        // if the cache store handed it back anyway.
        $issuedAt = (int)($ssoData['created_at'] ?? 0);
        if ($issuedAt <= 0 || (now()->timestamp - $issuedAt) > $this->ssoTtl()) {
            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.expired_token'),
            ]);
        }

        $tenantId = (int)$ssoData['tenant_id'];
        $userId = (int)$ssoData['user_id'];
        $impersonatorId = $ssoData['impersonator_id'] ?? null;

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

        $tenant = Tenant::find($tenantId);
        if (!$tenant || !$tenant->isActive()) {
            return redirect()->route('login')->withErrors([
                'email' => __('resellerhub::messages.sso.tenant_not_found'),
            ]);
        }

        $user = User::where('tenant_id', $tenantId)->find($userId);

        if (!$user) {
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

        if (Auth::check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        // Enterprise security: Impersonation sessions MUST be ephemeral (remember = false)
        // so no root-path remember_web_* cookie for the tenant user can hijack central sessions.
        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        $recallerCookie = method_exists(Auth::guard('web'), 'getRecallerName')
            ? Auth::guard('web')->getRecallerName()
            : null;

        if ($impersonatorId) {
            $lifetimeMinutes = max(15, (int) config('session.lifetime', 120));
            $jti = Str::random(32);

            Cache::put('impersonation_jti_' . $jti, [
                'impersonator_id' => (int)$impersonatorId,
                'tenant_id' => (int)$tenantId,
            ], now()->addMinutes($lifetimeMinutes));

            session([
                'impersonated_by' => $impersonatorId,
                'impersonated_tenant_id' => $tenantId,
                'impersonated_jti' => $jti,
                'impersonated_at' => now()->timestamp,
            ]);
            try {
                app(ResellerAuditService::class)->logImpersonationStart($tenant, (int)$impersonatorId, $request->ip(), $request->userAgent());
            } catch (Throwable $e) {
                Log::warning('[TenantSso] Failed to record audit: ' . $e->getMessage());
            }
        }

        $targetUrl = app(TenantManager::class)->getTenantUrl($tenant, 'user/dashboard');
        $response = redirect()->away($targetUrl)->with('success', __('resellerhub::messages.sso.login_success', ['name' => $tenant->name]));

        // Scrub any legacy root-path remember_web_* cookie so it can never hijack central sessions
        if ($recallerCookie) {
            $response->withCookie(cookie()->forget($recallerCookie));
        }

        if ($impersonatorId) {
            $response->withCookie(cookie(
                'impersonator_token',
                encrypt([
                    'v' => 2,
                    'jti' => $jti,
                    'impersonator_id' => (int)$impersonatorId,
                    'tenant_id' => (int)$tenantId,
                    'ip_address' => $request->ip(),
                    'user_agent_hash' => md5((string)$request->userAgent()),
                    'created_at' => now()->timestamp,
                ]),
                $lifetimeMinutes,
                '/',
                null,
                $request->isSecure(),
                true,
                false,
                'lax'
            ));
        }

        return $response;
    }

    /**
     * Exit impersonation and return back to the reseller / super-admin dashboard.
     */
    public function exitImpersonation(Request $request): RedirectResponse
    {
        $impersonatorId = session('impersonated_by');
        $tenantId = session('impersonated_tenant_id');
        $sessionJti = session('impersonated_jti');

        if (is_string($sessionJti) && $sessionJti !== '') {
            // Atomically consume server-side JTI so the recovery cookie can never be replayed after exit
            Cache::forget('impersonation_jti_' . $sessionJti);
        }

        // Resilience (Fail-Closed v2): Fallback to encrypted cookie ONLY if it is a v2 payload
        // with an active, unrevoked server-side JTI, fresh TTL, and matching IP + User-Agent.
        // Any legacy/unbound/replayed cookie is rejected and scrubbed cleanly.
        if (!$impersonatorId && $request->hasCookie('impersonator_token')) {
            try {
                $payload = decrypt((string)$request->cookie('impersonator_token'));
                if (
                    is_array($payload)
                    && (int) ($payload['v'] ?? 0) === 2
                    && !empty($payload['impersonator_id'])
                    && !empty($payload['jti']) && is_string($payload['jti'])
                    && !empty($payload['ip_address']) && is_string($payload['ip_address'])
                    && !empty($payload['user_agent_hash']) && is_string($payload['user_agent_hash'])
                ) {
                    $maxAgeSeconds = max(900, (int) config('session.lifetime', 120) * 60);
                    $createdAt = (int) ($payload['created_at'] ?? 0);
                    $isFresh = $createdAt > 0 && (now()->timestamp - $createdAt) <= $maxAgeSeconds;

                    $ipOk = $payload['ip_address'] === $request->ip()
                        || (in_array($request->ip(), ['127.0.0.1', '::1'], true)
                            && in_array($payload['ip_address'], ['127.0.0.1', '::1'], true));

                    $uaOk = $this->userAgentMatches($payload, $request);

                    if ($isFresh && $ipOk && $uaOk) {
                        $jtiRecord = Cache::pull('impersonation_jti_' . $payload['jti']);
                        if (
                            is_array($jtiRecord)
                            && (int) ($jtiRecord['impersonator_id'] ?? 0) === (int) $payload['impersonator_id']
                        ) {
                            $impersonatorId = (int) $payload['impersonator_id'];
                            $tenantId = $tenantId ?: ($payload['tenant_id'] ?? ($jtiRecord['tenant_id'] ?? null));
                        }
                    }
                }
            } catch (Throwable $e) {
                Log::debug('[TenantSso] Impersonator cookie decrypt failed: ' . $e->getMessage());
            }
        }

        if ($impersonatorId && $tenantId) {
            $t = Tenant::find($tenantId);
            if ($t) {
                try {
                    app(ResellerAuditService::class)->logImpersonationEnd($t, (int)$impersonatorId);
                } catch (Throwable $e) {
                    Log::warning('[TenantSso] Failed to record exit audit: ' . $e->getMessage());
                }
            }
        }

        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant(null);
        app()->instance('currentTenant', null);
        view()->share('currentTenant', null);

        // Resolve central base URL: preserve current central host (path-based tenancy)
        // and only fall back to configured central domain when exiting a tenant subdomain/custom domain.
        $centralBase = $this->resolveCentralBaseUrl($request, $tenantManager);

        $recallerCookie = method_exists(Auth::guard('web'), 'getRecallerName')
            ? Auth::guard('web')->getRecallerName()
            : null;

        Auth::guard('web')->logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        if ($impersonatorId) {
            $returnToken = Str::random(64);
            Cache::put('sso_return_' . $returnToken, [
                'user_id' => (int)$impersonatorId,
                'exited_tenant_id' => $tenantId ? (int)$tenantId : null,
                'ip_address' => $request->ip(),
                'user_agent_hash' => md5((string)$request->userAgent()),
                'created_at' => now()->timestamp,
            ], now()->addSeconds($this->ssoTtl()));

            $response = redirect()->away($centralBase . '/user/reseller/sso-return?token=' . $returnToken);
        } else {
            $response = redirect()->away($centralBase . '/login')
                ->with('info', __('resellerhub::messages.sso.session_expired_exit') ?: 'نشست شما منقضی شده بود و با موفقیت خارج شدید. لطفاً مجدداً وارد حساب خود شوید.');
        }

        $response->withCookie(cookie()->forget('impersonator_token'));
        if ($recallerCookie) {
            $response->withCookie(cookie()->forget($recallerCookie));
        }
        if ($tenantId) {
            $tenantCookie = 'crm_sess_' . substr(md5('tenant_' . $tenantId), 0, 10);
            $response->withCookie(cookie()->forget($tenantCookie));
        }

        return $response;
    }

    public function handleReturn(Request $request): RedirectResponse
    {
        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant(null);
        app()->instance('currentTenant', null);
        view()->share('currentTenant', null);

        $token = (string)$request->query('token');
        if (empty($token)) {
            return redirect()->route('login')->withErrors(['email' => __('resellerhub::messages.sso.missing_token')]);
        }

        $returnData = Cache::pull('sso_return_' . $token);
        if (!$returnData) {
            return redirect()->route('login')->withErrors(['email' => __('resellerhub::messages.sso.expired_token')]);
        }

        $userId = is_array($returnData) ? ($returnData['user_id'] ?? null) : $returnData;
        if (is_array($returnData) && !empty($returnData['ip_address']) && $returnData['ip_address'] !== $request->ip()) {
            $isLocal = in_array($request->ip(), ['127.0.0.1', '::1'], true) && in_array($returnData['ip_address'], ['127.0.0.1', '::1'], true);
            if (!$isLocal) {
                return redirect()->route('login')->withErrors(['email' => __('resellerhub::messages.sso.ip_mismatch')]);
            }
        }

        if (!is_array($returnData) || !$this->userAgentMatches($returnData, $request)) {
            return redirect()->route('login')->withErrors(['email' => __('resellerhub::messages.sso.invalid_context')]);
        }

        $issuedAt = (int)($returnData['created_at'] ?? 0);
        if ($issuedAt <= 0 || (now()->timestamp - $issuedAt) > $this->ssoTtl()) {
            return redirect()->route('login')->withErrors(['email' => __('resellerhub::messages.sso.expired_token')]);
        }

        $user = User::find($userId);
        if (!$user) {
            return redirect()->route('login');
        }

        $alreadySameUser = Auth::guard('web')->check()
            && (int) Auth::guard('web')->id() === (int) $user->id;

        if (!$alreadySameUser) {
            Auth::guard('web')->login($user, false);
        }

        if ($request->hasSession()) {
            $request->session()->forget(['impersonated_by', 'impersonated_tenant_id', 'impersonated_at', 'tenant_id']);
            if (!$alreadySameUser) {
                $request->session()->regenerate();
            }
            $request->session()->regenerateToken();
            $request->session()->save();
        }

        $isPrivileged = method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin'));
        $targetPath = ($isPrivileged && Route::has('reseller.dashboard')) ? route('reseller.dashboard') : '/user/dashboard';

        $response = redirect($targetPath)->with('success', __('resellerhub::messages.sso.return_success'));
        $response->withCookie(cookie()->forget('impersonator_token'));
        if (!empty($returnData['exited_tenant_id'])) {
            $tenantCookie = 'crm_sess_' . substr(md5('tenant_' . (int)$returnData['exited_tenant_id']), 0, 10);
            $response->withCookie(cookie()->forget($tenantCookie));
        }

        return $response;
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
