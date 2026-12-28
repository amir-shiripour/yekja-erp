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

    /**
     * The validated platform user behind the current impersonation, or null.
     *
     * A valid operator is an unbound platform account (tenant_id must be null)
     * whose login-as session is live for the tenant currently being served.
     */
    public function impersonator(): ?User
    {
        $impersonation = $this->activePlatformImpersonation();

        return $impersonation['impersonator'] ?? null;
    }

    public function isImpersonatingOperator(): bool
    {
        try {
            $impersonator = $this->impersonator();
            if ($impersonator === null) {
                return false;
            }

            if (app(TenantRoleBoundary::class)->isPlatformStaff($impersonator)) {
                return true;
            }

            if (class_exists(Reseller::class)
                && Reseller::where('user_id', $impersonator->id)->exists()) {
                return true;
            }

            return false;
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * A platform super-admin impersonating a tenant.
     *
     * Reseller-only impersonators are deliberately NOT enough: the super-admin
     * settings route belongs to the platform owner. The impersonator must be an
     * unbound platform account carrying the real `super-admin` role.
     */
    public function isImpersonatingSuperAdmin(): bool
    {
        try {
            $impersonator = $this->impersonator();
            if ($impersonator === null) {
                return false;
            }

            return in_array(
                'super-admin',
                app(TenantRoleBoundary::class)->roleNames($impersonator),
                true
            );
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * @return array{impersonator: User, record: array<string, mixed>}|null
     */
    private function activePlatformImpersonation(): ?array
    {
        try {
            if (!auth()->check() || !class_exists(ImpersonationSessionService::class)) {
                return null;
            }

            $record = app(ImpersonationSessionService::class)->active();
            if (!is_array($record)) {
                return null;
            }

            $impersonatorId = (int) ($record['impersonator_id'] ?? 0);
            if ($impersonatorId <= 0) {
                return null;
            }

            /** @var User|null $impersonator */
            $impersonator = User::withoutGlobalScopes()->find($impersonatorId);

            // Only an unbound platform account can operate as an operator inside
            // a tenant. A corrupted tenant-bound account that still carries
            // super-admin/reseller is never trusted.
            if ($impersonator === null || !empty($impersonator->tenant_id)) {
                return null;
            }

            // The impersonation must belong to the tenant currently being served.
            $tenant = $this->currentTenant();
            if ($tenant !== null && (int) $tenant->id !== (int) ($record['tenant_id'] ?? 0)) {
                return null;
            }

            return ['impersonator' => $impersonator, 'record' => $record];
        } catch (Throwable) {
            return null;
        }
    }
}
