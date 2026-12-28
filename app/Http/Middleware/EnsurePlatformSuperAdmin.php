<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Tenancy\PlatformOperatorContext;
use App\Tenancy\TenantRoleBoundary;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards platform super-admin routes (the Settings module).
 *
 * Access is granted to:
 *  - a genuine platform super-admin (unbound account holding `super-admin`), or
 *  - a platform super-admin who entered the current tenant through a validated
 *    login-as session.
 *
 * A reseller-only impersonator is NOT enough: the super-admin settings route
 * belongs to the platform owner. A tenant-bound account that still carries a
 * legacy `super-admin` role is always denied (fail closed).
 */
final class EnsurePlatformSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = Auth::guard('web')->user();

        // No session yet: the route's own `auth` middleware redirects to login.
        if (!$user) {
            return $next($request);
        }

        $boundary = app(TenantRoleBoundary::class);

        $isDirectSuperAdmin = empty($user->tenant_id)
            && in_array('super-admin', $boundary->roleNames($user), true);

        if ($isDirectSuperAdmin) {
            return $next($request);
        }

        if (app(PlatformOperatorContext::class)->isImpersonatingSuperAdmin()) {
            return $next($request);
        }

        Log::warning('[security] blocked platform super-admin route', [
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'roles' => $boundary->roleNames($user),
            'path' => $request->path(),
            'ip' => $request->ip(),
        ]);

        abort(403, 'دسترسی به تنظیمات سوپرادمین فقط برای سوپرادمین پلتفرم مجاز است.');
    }
}
