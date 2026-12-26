<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Models\Tenant;
use App\Models\User;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Services\ImpersonationSessionService;
use Throwable;

/**
 * Identifies a platform operator acting inside a tenant workspace.
 *
 * Only a super-admin or reseller who entered the tenant through a valid,
 * server-side impersonation session (login-as / SSO) counts as an operator.
 * Tenant users are never treated as operators.
 */
final class PlatformOperatorContext
{
    /**
     * Resolve the tenant workspace of the current request, if any.
     */
    public function currentTenant(): ?Tenant
    {
        try {
            $tenantManager = app(TenantManager::class);
            if ($tenantManager->hasTenant()) {
                return $tenantManager->getTenant();
            }
        } catch (Throwable) {
        }

        if (auth()->check() && !empty(auth()->user()->tenant_id)) {
            return auth()->user()->tenant;
        }

        return null;
    }

    /**
     * Aborts with 403 when the current request runs inside a tenant workspace
     * and the user is not an impersonating platform operator.
     */
    public function ensureTenantOperator(): void
    {
        if ($this->currentTenant() && !$this->isImpersonatingOperator()) {
            abort(403);
        }
    }

    public function isImpersonatingOperator(): bool
    {
        try {
            if (!auth()->check()) {
                return false;
            }

            if (!class_exists(ImpersonationSessionService::class)) {
                return false;
            }

            $impersonation = app(ImpersonationSessionService::class)->active();
            if (!is_array($impersonation)) {
                return false;
            }

            $impersonatorId = (int)($impersonation['impersonator_id'] ?? 0);
            if ($impersonatorId <= 0) {
                return false;
            }

            /** @var User|null $impersonator */
            $impersonator = User::withoutGlobalScopes()->find($impersonatorId);

            if ($impersonator === null) {
                return false;
            }

            // Only an unbound platform staff account can operate as an
            // operator inside a tenant. A corrupted tenant-bound account that
            // still carries super-admin/reseller is never trusted.
            if (empty($impersonator->tenant_id)
                && app(TenantRoleBoundary::class)->isPlatformStaff($impersonator)) {
                return true;
            }

            try {
                if (empty($impersonator->tenant_id)
                    && class_exists(Reseller::class)
                    && Reseller::where('user_id', $impersonator->id)->exists()) {
                    return true;
                }
            } catch (Throwable) {
            }

            return false;
        } catch (Throwable) {
            return false;
        }
    }
}
