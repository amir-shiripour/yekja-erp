<?php

namespace App\Auth;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Carries a finished central sign-in into the workspace session.
 *
 * Each workspace has its own session cookie, so a central session cannot open
 * a workspace dashboard. After a normal login the user gets a single-use,
 * short-lived ticket. The tenant side consumes it and opens the workspace
 * session, so nobody has to type the password twice.
 *
 * The ticket is bound to the browser (user agent and IP) and dies after 60
 * seconds. It is not an impersonation: no impersonator id is set.
 */
class TenantLoginHandoff
{
    public const TTL_SECONDS = 60;

    public function url(User $user, Tenant $tenant): ?string
    {
        // The handoff ticket must live in the same store the tenant side
        // consumes it from (auth_state), never the default cache: a
        // file/redis default would make every ticket invisible and bounce
        // the buyer back to the workspace login page.
        if ((config('cache.stores.auth_state.driver') ?? 'database') === 'array'
            && !app()->runningUnitTests()) {
            return null;
        }

        if (!Route::has('tenant.sso-login') || empty($user->id)) {
            return null;
        }

        // The handoff is only for a valid member of this exact workspace.
        // Platform staff and accounts bound to another workspace are refused
        // before a ticket is ever minted.
        $boundary = app(TenantRoleBoundary::class);
        if (!$boundary->hasValidTenantIdentity($user)
            || (int) $user->tenant_id !== (int) $tenant->id) {
            return null;
        }

        $token = Str::random(64);

        Cache::store('auth_state')->put('tenant_sso_' . $token, [
            'tenant_id' => (int) $tenant->id,
            'user_id' => (int) $user->id,
            'created_at' => now()->timestamp,
            'user_agent_hash' => md5((string) request()->userAgent()),
            'ip_address' => request()->ip(),
        ], now()->addSeconds(self::TTL_SECONDS));

        $base = app(TenantManager::class)->getTenantUrl($tenant, 'user/reseller/sso-login');

        return $base . '?token=' . $token;
    }

    /**
     * The handoff only helps when the current request is not already inside the
     * workspace. On a workspace login the session is already the right one.
     */
    public function isNeeded(): bool
    {
        return !app(TenantManager::class)->hasTenant();
    }
}
