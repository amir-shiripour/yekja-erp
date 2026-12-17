<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Tenancy\PlatformModuleRegistry;
use App\Tenancy\PlatformOperatorContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the panel routes of a platform (infrastructure) module.
 *
 * Inside a tenant workspace only a super-admin or reseller impersonating that
 * tenant (login-as) may open these pages. Everyone else gets a 403.
 */
class EnsurePlatformModuleOperator
{
    public function handle(Request $request, Closure $next, string $moduleSlug): Response
    {
        if (!PlatformModuleRegistry::isPlatform($moduleSlug)) {
            return $next($request);
        }

        $tenant = app(PlatformOperatorContext::class)->currentTenant();

        if ($tenant && !app(PlatformOperatorContext::class)->isImpersonatingOperator()) {
            abort(403);
        }

        return $next($request);
    }
}
