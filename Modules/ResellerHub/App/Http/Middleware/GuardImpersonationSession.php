<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\ResellerHub\App\Services\ImpersonationSessionService as Impersonation;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every web request, after the session and tenant context are known.
 *
 *  - Publishes the *validated* impersonation flag to all views
 *    (`$impersonating`), so no blade has to read session keys or cookies.
 *  - Fail-closed: a tenant login whose impersonation record expired or was
 *    revoked is logged out instead of continuing as a normal login.
 *  - Purges the obsolete host-wide `impersonator_token` cookie wherever it is
 *    still found (it used to make the reseller's own panel show the banner).
 */
class GuardImpersonationSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $service = app(Impersonation::class);
        $response = null;

        if ($this->carriesImpersonationState($request) && !$this->isHandshakeRoute($request)) {
            $response = $this->enforce($request, $service);
        }

        // Share BEFORE the controller runs: Blade views are rendered inside
        // $next($request), so sharing afterwards would be too late.
        $isImpersonating = $service->isImpersonating();
        $request->attributes->set('impersonating', $isImpersonating);
        view()->share('impersonating', $isImpersonating);

        $response ??= $next($request);

        if ($request->hasCookie(Impersonation::LEGACY_COOKIE) && !$this->alreadyForgetsLegacyCookie($response)) {
            $response->headers->setCookie(cookie()->forget(Impersonation::LEGACY_COOKIE));
        }

        return $response;
    }

    protected function carriesImpersonationState(Request $request): bool
    {
        if (!$request->hasSession()) {
            return false;
        }

        return $request->session()->has(Impersonation::BY) || $request->session()->has(Impersonation::JTI);
    }

    /**
     * The SSO controller owns its own state transitions (it replaces the whole
     * tenant session on entry and consumes the record on exit).
     */
    protected function isHandshakeRoute(Request $request): bool
    {
        return $request->is('*/sso-login')
            || $request->is('sso-login')
            || $request->is('*/sso-return')
            || $request->is('sso-return')
            || $request->is('*/exit-impersonation')
            || $request->is('exit-impersonation');
    }

    protected function enforce(Request $request, Impersonation $service): ?Response
    {
        if ($service->active() !== null) {
            return null;
        }

        $user = Auth::guard('web')->user();
        $claimedTenantId = (int) $request->session()->get(Impersonation::TENANT);

        if ($user === null || $claimedTenantId <= 0 || (int) $user->tenant_id !== $claimedTenantId) {
            // Not the impersonated identity (leftover markers in an unrelated
            // session): drop the markers, never touch a real login.
            $service->forgetSessionState();

            return null;
        }

        // The user is still logged in as the tenant account, but the
        // server-side authorisation for that login is gone. Fail closed.
        $service->end(null, Impersonation::REASON_EXPIRED);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('error', __('resellerhub::messages.sso.impersonation_expired'));
    }

    protected function alreadyForgetsLegacyCookie(Response $response): bool
    {
        foreach ($response->headers->getCookies() as $cookie) {
            /** @var Cookie $cookie */
            if ($cookie->getName() === Impersonation::LEGACY_COOKIE) {
                return true;
            }
        }

        return false;
    }
}
