<?php

namespace App\Auth;

use App\Models\Tenant;
use App\Models\User;
use App\Support\MobileNumber;
use App\Tenancy\Scopes\TenantUserScope;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * The one place that decides where a signed-in user goes.
 *
 * Order:
 *  1. A checkout the user started before login (session, not URL).
 *  2. Platform staff -> admin panel.
 *  3. Reseller -> reseller panel.
 *  4. Workspace member -> their own workspace dashboard.
 *  5. Anyone else -> the intended same-host page, else the user dashboard.
 *
 * A non platform user is never sent to /admin, whatever URL they asked for.
 */
class PostAuthRedirector
{
    public function for(User $user, ?Request $request = null): string
    {
        $checkout = $this->checkoutUrl();

        if ($checkout) {
            return $checkout;
        }

        $boundary = app(TenantRoleBoundary::class);

        // A tenant-bound account must never carry a platform-only role. If a
        // corrupted legacy row still does, fail closed instead of granting
        // either the platform panel or the workspace.
        if (!empty($user->tenant_id) && $boundary->hasPlatformOnlyRole($user)) {
            Log::warning('[security] rejected tenant-bound platform role identity during login', [
                'user_id' => $user->id,
                'tenant_id' => $user->tenant_id,
                'roles' => $boundary->platformRolesOn($user),
            ]);

            $this->endCentralSession();

            return $this->centralUrl('/login');
        }

        // Platform-side identities live outside every workspace.
        if (empty($user->tenant_id)) {
            $roles = $boundary->roleNames($user);

            if (in_array('super-admin', $roles, true) || in_array(TenantRoleBoundary::CEILING_ROLE, $roles, true)) {
                return $this->centralUrl($this->safeIntended($request, '/admin') ?: $this->adminHome());
            }

            if ($boundary->isResellerAccount($user)) {
                $path = $this->safeIntended($request, '/reseller', '/user/reseller')
                    ?: (Route::has('reseller.dashboard') ? '/user/reseller/dashboard' : '/user/dashboard');

                return $this->centralUrl($path);
            }

            if ($boundary->isPlatformStaff($user)) {
                return $this->centralUrl($this->adminHome());
            }
        }

        if ($boundary->hasValidTenantIdentity($user)) {
            $tenant = Tenant::find($user->tenant_id);

            if ($tenant && $tenant->isActive()) {
                return $this->workspaceUrl($user, $tenant);
            }
        }

        $subAccountTenant = $this->subAccountTenantUrl($user);
        if ($subAccountTenant) {
            return $subAccountTenant;
        }

        $intended = $this->safeIntended($request, '/user');

        return $intended ?: url('/user/dashboard');
    }

    /**
     * Forget the checkout intent once it was used.
     */
    protected function pullCheckoutIntent(): ?array
    {
        $intent = session('auth.checkout_intent');

        if (!is_array($intent) || empty($intent['package'])) {
            return null;
        }

        session()->forget('auth.checkout_intent');

        return $intent;
    }

    protected function checkoutUrl(): ?string
    {
        $intent = $this->pullCheckoutIntent();

        if (!$intent || !Route::has('portal.checkout.index')) {
            return null;
        }

        return route('portal.checkout.index', array_filter([
            'package' => $intent['package'] ?? null,
            'period' => $intent['period'] ?? null,
        ]));
    }

    protected function adminHome(): string
    {
        return Route::has('admin.dashboard') ? '/admin/dashboard' : '/admin';
    }

    protected function centralUrl(string $path): string
    {
        $base = request()?->getSchemeAndHttpHost() ?: (config('app.url') ?: url('/'));

        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }

    /**
     * Only allow a same-site path under the expected prefixes. This stops an
     * open redirect and stops a workspace user from asking for /admin.
     */
    protected function safeIntended(?Request $request, string ...$prefixes): ?string
    {
        $intended = session('url.intended');

        if (!$intended || !is_string($intended)) {
            return null;
        }

        $path = parse_url($intended, PHP_URL_PATH);

        if (!$path || str_starts_with($path, '//') || str_contains($path, '..')) {
            return null;
        }

        $host = parse_url($intended, PHP_URL_HOST);
        if ($host && $request && $host !== $request->getHost()) {
            return null;
        }

        foreach ($prefixes as $prefix) {
            $prefix = '/' . trim($prefix, '/');
            if ($path === $prefix || str_starts_with($path, $prefix . '/')) {
                session()->forget('url.intended');

                return $path;
            }
        }

        return null;
    }

    /**
     * The workspace runs in its own session. A central login needs a handoff
     * ticket first, otherwise the workspace asks for the password again.
     */
    protected function workspaceUrl(User $user, Tenant $tenant): string
    {
        $handoff = app(TenantLoginHandoff::class);

        if ($handoff->isNeeded()) {
            $url = $handoff->url($user, $tenant);

            if ($url) {
                $this->endCentralSession();

                return $url;
            }
        }

        return app(TenantManager::class)->getTenantUrl($tenant, 'user/dashboard');
    }

    /**
     * The workspace session now owns the sign-in. End the central one, so the
     * logout button in the workspace really logs this browser out.
     */
    protected function endCentralSession(): void
    {
        if (!Auth::guard('web')->check()) {
            return;
        }

        Auth::guard('web')->logout();

        if (request()->hasSession()) {
            request()->session()->invalidate();
            request()->session()->regenerateToken();
        }
    }

    protected function hasRole(User $user, string $role): bool
    {
        return method_exists($user, 'hasRole') && $user->hasRole($role);
    }

    protected function subAccountTenantUrl(User $user): ?string
    {
        // Only an unbound, non-platform account may be matched to a buyer
        // sub-account. A platform member or a member of another workspace
        // must never be carried into a different tenant by mobile number.
        if (!empty($user->tenant_id)) {
            return null;
        }

        $boundary = app(TenantRoleBoundary::class);
        if ($boundary->isPlatformStaff($user) || $boundary->hasPlatformOnlyRole($user)) {
            return null;
        }

        $class = \Modules\ResellerHub\App\Models\ResellerSubAccount::class;

        if (!class_exists($class)) {
            return null;
        }

        try {
            $mobileVariants = MobileNumber::storageVariants($user->mobile);

            $subAccount = $class::query()
                ->where(function ($query) use ($user, $mobileVariants) {
                    $query->where('user_id', $user->id);

                    if (!empty($mobileVariants)) {
                        $query->orWhereIn('mobile', $mobileVariants);
                    }
                })
                ->first();

            if (!$subAccount || empty($subAccount->tenant_id)) {
                return null;
            }

            $tenant = Tenant::find($subAccount->tenant_id);

            if ($tenant && $tenant->isActive()) {
                return $this->workspaceUrl($user, $tenant);
            }
        } catch (\Throwable $e) {
            return null;
        }

        return null;
    }

    public static function findUserByMobile(string $mobile, ?int $tenantId = null): ?User
    {
        $variants = MobileNumber::storageVariants($mobile);

        if (empty($variants)) {
            return null;
        }

        return User::withoutGlobalScope(TenantUserScope::class)
            ->whereIn('mobile', $variants)
            ->when($tenantId !== null && $tenantId > 0, fn ($query) => $query->where('tenant_id', $tenantId))
            ->first();
    }
}
