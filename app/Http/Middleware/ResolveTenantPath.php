<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use ReflectionClass;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantPath
{
    /**
     * Original central session cookie name captured before any tenant override.
     */
    protected static ?string $centralSessionCookie = null;

    /**
     * Name of the browser-wide central session cookie (before any tenant
     * override). Used to clear a stale central sign-in on workspace logout.
     */
    public static function centralCookieName(): string
    {
        return (string) (self::$centralSessionCookie ?? config('session.cookie', 'laravel_session'));
    }

    /**
     * Session cookie name for one workspace (tenant).
     */
    public static function tenantCookieName(int $tenantId): string
    {
        return 'crm_sess_' . substr(md5('tenant_' . $tenantId), 0, 10);
    }

    /**
     * Handle an incoming request before routing.
     * Rewrites baseUrl and pathInfo if the first URL segment matches a registered tenant.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (self::$centralSessionCookie === null) {
            self::$centralSessionCookie = (string) config('session.cookie', 'laravel_session');
        }

        // Reset to central session cookie by default (prevents bleed across requests in workers/tests)
        $this->applySessionCookie(self::$centralSessionCookie);

        // ۱. اگر برنامه هنوز نصب نشده یا مسیر مربوط به فرآیند نصب است
        if ($request->is('install') || $request->is('install/*') || !File::exists(storage_path('app/installed.flag'))) {
            return $next($request);
        }

        try {
            if (!Schema::hasTable('tenants')) {
                return $next($request);
            }
        } catch (\Throwable $e) {
            return $next($request);
        }

        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);

        $rawPath = trim($request->getPathInfo(), '/');
        if (empty($rawPath)) {
            return $next($request);
        }

        $segments = explode('/', $rawPath);
        $firstSegment = strtolower(trim($segments[0]));

        if (empty($firstSegment) || $tenantManager->isReservedSubdomain($firstSegment)) {
            if ($firstSegment === 'livewire') {
                $referer = $request->header('referer');
                $refererSlug = null;
                if ($referer) {
                    $refererPath = parse_url($referer, PHP_URL_PATH);
                    $refererSlug = $tenantManager->extractTenantFromPath($refererPath ?? '');
                }

                // Fallback: In Livewire 3, inspect snapshot memo path if Referer was stripped by browser policy
                if (!$refererSlug && $request->isMethod('POST')) {
                    try {
                        $payload = $request->json('components.0.snapshot');
                        if ($payload && is_string($payload)) {
                            $decoded = json_decode($payload, true);
                            $originPath = $decoded['memo']['path'] ?? null;
                            if ($originPath) {
                                $refererSlug = $tenantManager->extractTenantFromPath($originPath);
                            }
                        }
                    } catch (\Throwable $e) {
                    }
                }

                // Fallback 2: Explicit X-Tenant-Slug header injected by Livewire request hook
                if (!$refererSlug) {
                    $headerSlug = strtolower(trim((string) $request->header('X-Tenant-Slug', '')));
                    if ($headerSlug !== '' && !$tenantManager->isReservedSubdomain($headerSlug)) {
                        $refererSlug = $headerSlug;
                    }
                }

                if ($refererSlug) {
                    try {
                        $refererTenant = Tenant::where('subdomain', $refererSlug)->first();
                        // SEC-04: Never bind inactive/suspended/expired tenant context via Livewire fallback header/referer
                        if ($refererTenant && $refererTenant->isActive()) {
                            $tenantManager->setTenant($refererTenant);
                            app()->instance('currentTenant', $refererTenant);
                            view()->share('currentTenant', $refererTenant);
                            $this->configureTenantSession($refererTenant);

                            // Preserve tenant slug prefix in route() / redirect()->route() inside Livewire actions
                            if ($tenantManager->extractSubdomain($request->getHost()) !== $refererTenant->subdomain
                                && empty($refererTenant->custom_domain)) {
                                $ref = new ReflectionClass($request);
                                $baseUrlProp = $ref->getProperty('baseUrl');
                                $baseUrlProp->setAccessible(true);
                                $baseUrlProp->setValue($request, '/' . $refererTenant->subdomain);

                                $urlRef = new ReflectionClass(app('url'));
                                if ($urlRef->hasProperty('assetRoot')) {
                                    $assetRootProp = $urlRef->getProperty('assetRoot');
                                    $assetRootProp->setAccessible(true);
                                    $assetRootProp->setValue(app('url'), $request->getSchemeAndHttpHost());
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        // ignore DB error
                    }
                }
            } else {
                // Pre-session resolution for subdomain/custom-domain tenants so StartSession uses crm_sess_<md5>
                try {
                    $host = $request->getHost();
                    $subdomain = $tenantManager->extractSubdomain($host);
                    $hostTenant = null;
                    if (!empty($subdomain)) {
                        $hostTenant = Tenant::where('subdomain', $subdomain)->first();
                    } else {
                        $cleanHost = preg_replace('/^www\./i', '', $host);
                        $hostTenant = Tenant::where('custom_domain', $host)
                            ->orWhere('custom_domain', $cleanHost)
                            ->orWhere('custom_domain', 'www.' . $cleanHost)
                            ->first();
                    }
                    if ($hostTenant) {
                        $tenantManager->setTenant($hostTenant);
                        app()->instance('currentTenant', $hostTenant);
                        view()->share('currentTenant', $hostTenant);
                        $this->configureTenantSession($hostTenant);
                    }
                } catch (\Throwable $e) {
                    // ignore DB error
                }
            }
            return $next($request);
        }

        try {
            $tenant = Tenant::where('subdomain', $firstSegment)->first();
        } catch (\Throwable $e) {
            $tenant = null;
        }

        if (!$tenant) {
            return $next($request);
        }

        $tenantManager->setTenant($tenant);
        app()->instance('currentTenant', $tenant);
        view()->share('currentTenant', $tenant);
        $this->configureTenantSession($tenant);

        $remainingSegments = array_slice($segments, 1);
        $nextSegment = strtolower(trim($remainingSegments[0] ?? ''));

        if ($nextSegment === 'admin' || in_array($nextSegment, ['get-started', 'portal'], true)) {
            $centralPath = '/' . implode('/', $remainingSegments);
            $query = $request->getQueryString();
            $statusCode = ($request->isMethod('GET') || $request->isMethod('HEAD')) ? 302 : 307;
            return redirect()->away($request->getSchemeAndHttpHost() . $centralPath . ($query ? ('?' . $query) : ''), $statusCode);
        }
        if ($nextSegment === 'reseller' && !in_array($remainingSegments[1] ?? '', ['sso-login', 'exit-impersonation'], true)) {
            $centralPath = '/' . implode('/', $remainingSegments);
            $query = $request->getQueryString();
            return redirect()->away($request->getSchemeAndHttpHost() . $centralPath . ($query ? ('?' . $query) : ''));
        }

        $remainingPath = '/' . implode('/', $remainingSegments);

        if (empty($remainingSegments) || $remainingPath === '') {
            $remainingPath = '/';
        }

        $ref = new ReflectionClass($request);

        $baseUrlProp = $ref->getProperty('baseUrl');
        $baseUrlProp->setAccessible(true);
        $baseUrlProp->setValue($request, '/' . $firstSegment);

        $pathInfoProp = $ref->getProperty('pathInfo');
        $pathInfoProp->setAccessible(true);
        $pathInfoProp->setValue($request, $remainingPath);

        $urlRef = new ReflectionClass(app('url'));
        if ($urlRef->hasProperty('assetRoot')) {
            $assetRootProp = $urlRef->getProperty('assetRoot');
            $assetRootProp->setAccessible(true);
            $assetRootProp->setValue(app('url'), $request->getSchemeAndHttpHost());
        }

        return $next($request);
    }

    /**
     * Scope the session cookie name to the tenant to isolate sessions across browser tabs.
     */
    protected function configureTenantSession(Tenant $tenant): void
    {
        $tenantCookie = self::tenantCookieName((int) $tenant->id);
        $this->applySessionCookie($tenantCookie);
    }

    /**
     * Update session.cookie config and update the existing Store name in-place
     * (never swapping the Store instance out from under AuthGuard) so StartSession
     * is guaranteed to read/write the intended tenant or central cookie name.
     */
    protected function applySessionCookie(string $cookieName): void
    {
        config(['session.cookie' => $cookieName]);

        if (app()->resolved('session')) {
            $store = app('session')->driver();
            if (is_object($store) && method_exists($store, 'setName')) {
                $store->setName($cookieName);
            }
        }

        if (app()->resolved('session.store')) {
            $store = app('session.store');
            if (is_object($store) && method_exists($store, 'setName')) {
                $store->setName($cookieName);
            }
        }
    }
}
