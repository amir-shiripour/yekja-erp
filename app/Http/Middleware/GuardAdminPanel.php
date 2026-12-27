<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantRoleBoundary;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * The /admin panel is the platform control room: modules, installs, roles,
 * every tenant, every invoice. It belongs to the platform owner only.
 *
 * This guard runs on every web request and covers the whole `admin` path,
 * including routes registered by modules with their own prefixes
 * (`admin/clients`, `admin/bookings`, ...). A tenant workspace can never reach
 * it, whatever role the workspace gave its own administrator.
 *
 * Rules:
 *  - Guest: let the `auth` middleware send them to the login page.
 *  - Impersonated session: never allowed inside the panel.
 *  - Tenant context (tenant subdomain / custom domain): the panel is central only.
 *  - Tenant member (user.tenant_id set): sent back to their own workspace,
 *    whatever role their own workspace gave them.
 *  - Anyone else who is not platform staff (super-admin / admin): 403.
 */
class GuardAdminPanel
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$this->isAdminPath($request)) {
            return $next($request);
        }

        /** @var User|null $user */
        $user = Auth::guard('web')->user();

        // No session yet: the route's own `auth` middleware handles the login redirect.
        if (!$user) {
            return $next($request);
        }

        // Impersonation is a read-only look at a tenant. It must never act as
        // a platform administrator.
        if ($this->isImpersonating($request)) {
            return $this->deny($request, $user, 'impersonated session');
        }

        // Platform staff = users who belong to no workspace and hold a real
        // platform role (super-admin, reseller side or a null-tenant platform
        // admin). Inside the panel their own permission checks decide each
        // screen. A tenant-bound account is never platform staff, even when a
        // corrupted legacy row still carries super-admin.
        $boundary = app(TenantRoleBoundary::class);
        $isPlatformStaff = empty($user->tenant_id) && $boundary->isPlatformStaff($user);

        if (!$isPlatformStaff) {
            // A tenant-bound account with a platform-only role is corrupt:
            // fail closed rather than rewarding it with platform or workspace
            // access until the identity is repaired.
            if (!empty($user->tenant_id) && $boundary->hasPlatformOnlyRole($user)) {
                return $this->deny($request, $user, 'tenant-bound platform role');
            }

            // A tenant member: keep them inside their own workspace instead of
            // showing an error page for a panel that is not theirs.
            if (!empty($user->tenant_id)) {
                $this->logAttempt($request, $user, 'tenant member');

                return $this->sendToWorkspace($user);
            }

            return $this->deny($request, $user, 'not platform staff');
        }

        // Platform staff may only use the panel on the central domain. Opening
        // /admin on a tenant host would mix two sessions and two databases.
        $tenantManager = app(TenantManager::class);
        if ($tenantManager->hasTenant()) {
            $this->logAttempt($request, $user, 'admin panel on tenant host');
            abort(404);
        }

        return $next($request);
    }

    protected function isAdminPath(Request $request): bool
    {
        return $request->is('admin') || $request->is('admin/*');
    }

    protected function isImpersonating(Request $request): bool
    {
        if (!$request->hasSession()) {
            return false;
        }

        if (class_exists(\Modules\ResellerHub\App\Services\ImpersonationSessionService::class)) {
            return app(\Modules\ResellerHub\App\Services\ImpersonationSessionService::class)->isImpersonating();
        }

        return $request->session()->has('resellerhub_impersonator_id');
    }

    protected function sendToWorkspace(User $user): Response
    {
        $tenant = Tenant::find($user->tenant_id);

        if (!$tenant) {
            abort(403, 'دسترسی به پنل مدیریت سامانه فقط برای مدیر کل مجاز است.');
        }

        $target = app(TenantManager::class)->getTenantUrl($tenant, 'user/dashboard');

        return redirect()->away($target)->with('error', 'پنل /admin مخصوص مدیر کل سامانه است. شما به پنل سازمان خود منتقل شدید.');
    }

    protected function deny(Request $request, User $user, string $reason): Response
    {
        $this->logAttempt($request, $user, $reason);

        abort(403, 'دسترسی به پنل مدیریت سامانه فقط برای مدیر کل مجاز است.');
    }

    protected function logAttempt(Request $request, User $user, string $reason): void
    {
        Log::warning('[security] blocked /admin access', [
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'roles' => method_exists($user, 'getRoleNames') ? $user->getRoleNames()->all() : [],
            'path' => $request->path(),
            'ip' => $request->ip(),
            'reason' => $reason,
        ]);
    }
}
