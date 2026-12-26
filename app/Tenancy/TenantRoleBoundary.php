<?php

namespace App\Tenancy;

use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class TenantRoleBoundary
{
    /**
     * Absolute role ceiling for any tenant context.
     * Subordinates inside their own workspace are ordinary admins and can never exceed this ceiling.
     */
    public const CEILING_ROLE = 'admin';

    /**
     * Roles that belong to the platform / reseller side only. A user holding
     * any of these roles must NEVER belong to a tenant workspace (`tenant_id`
     * has to stay null). The shared `admin` row is deliberately not listed:
     * it is valid both as a tenant admin (with tenant_id) and a platform admin
     * (without tenant_id).
     */
    public const PLATFORM_ONLY_ROLES = [
        'super-admin',
        'reseller',
        'reseller-owner',
        'reseller-billing',
        'reseller-support',
        'reseller-super-admin',
    ];

    /**
     * Reseller-side roles that may open the reseller panel.
     */
    public const RESELLER_ROLES = [
        'reseller',
        'reseller-owner',
        'reseller-billing',
        'reseller-support',
        'reseller-super-admin',
    ];

    /**
     * Permission prefixes strictly reserved for platform infrastructure / system administration.
     * Any role possessing ANY of these permissions is automatically disqualified from tenant workspaces,
     * regardless of its name.
     */
    protected array $platformPermissionPrefixes = [
        'resellerhub.',
        'roles.',
        'modules.',
        'tenants.',
        'registration-requests.',
        'menu.see.resellerhub',
        'menu.see.roles',
        'menu.see.registration-requests',
    ];

    /**
     * Permissions that only exist for operating the platform itself.
     * A workspace administrator can never hold them, even when the shared
     * system role he was given ("admin") carries them in the database.
     */
    protected array $platformAbilities = [
        'menu.see.resellerhub',
        'menu.see.registration-requests',
        'roles.create',
        'roles.update',
        'roles.delete',
        'roles.assign-permissions',
    ];

    /**
     * Front half of the platform-only permission names (prefix match).
     */
    protected array $platformAbilityPrefixes = [
        'resellerhub.',
        'registration-requests.',
        'modules.',
        'roles.',
        'tenants.',
    ];

    /**
     * Permission prefixes owned by platform (infrastructure) modules.
     *
     * @return array<int, string>
     */
    public function platformModulePrefixes(): array
    {
        return PlatformModuleRegistry::permissionPrefixes();
    }

    /**
     * Does this ability belong to a platform (infrastructure) module?
     */
    public function isPlatformModuleAbility(string $ability): bool
    {
        return PlatformModuleRegistry::isPlatformPermission($ability);
    }

    /**
     * All prefixes that are forbidden inside a tenant workspace.
     *
     * @return array<int, string>
     */
    protected function allPlatformPrefixes(): array
    {
        return array_values(array_unique(array_merge(
            $this->platformPermissionPrefixes,
            $this->platformModulePrefixes()
        )));
    }

    /**
     * Is this ability reserved for the platform operator?
     */
    public function isPlatformAbility(string $ability): bool
    {
        if (in_array($ability, $this->platformAbilities, true)) {
            return true;
        }

        foreach ($this->platformAbilityPrefixes as $prefix) {
            if (str_starts_with($ability, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Is this role reserved for the platform / reseller side?
     */
    public function isPlatformOnlyRole(string $roleName): bool
    {
        return in_array($roleName, self::PLATFORM_ONLY_ROLES, true);
    }

    /**
     * Read a user's role names without assuming the roles relation is loaded
     * or that the role tables are reachable (in-memory test models).
     *
     * @return array<int, string>
     */
    public function roleNames(User $user): array
    {
        try {
            if (!$user->relationLoaded('roles') && method_exists($user, 'loadMissing')) {
                $user->loadMissing('roles');
            }

            $roles = $user->relationLoaded('roles')
                ? $user->roles
                : (method_exists($user, 'roles') ? $user->roles()->get() : collect());

            return collect($roles)
                ->pluck('name')
                ->filter(static fn ($name) => is_string($name) && $name !== '')
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Platform-only roles the user still carries (must be empty for tenant members).
     *
     * @return array<int, string>
     */
    public function platformRolesOn(User $user): array
    {
        return array_values(array_filter(
            $this->roleNames($user),
            fn (string $name) => $this->isPlatformOnlyRole($name)
        ));
    }

    public function hasPlatformOnlyRole(User $user): bool
    {
        return $this->platformRolesOn($user) !== [];
    }

    /**
     * Is this user a platform operator (super-admin / reseller side)?
     * Tenant-bound users are never operators, even with a platform-only role.
     */
    public function isPlatformOperator(User $user): bool
    {
        return empty($user->tenant_id) && $this->hasPlatformOnlyRole($user);
    }

    /**
     * Is this user platform staff that may never be silently bound to a tenant?
     * A null-tenant plain `admin` is a platform administrator.
     */
    public function isPlatformStaff(User $user): bool
    {
        if (!empty($user->tenant_id)) {
            return false;
        }

        return $this->hasPlatformOnlyRole($user) || in_array(self::CEILING_ROLE, $this->roleNames($user), true);
    }

    /**
     * Is this user a reseller-side account usable on the reseller panel?
     */
    public function isResellerAccount(User $user): bool
    {
        if (!empty($user->tenant_id)) {
            return false;
        }

        return array_intersect(self::RESELLER_ROLES, $this->roleNames($user)) !== [];
    }

    /**
     * Does this user satisfy the workspace identity invariant?
     * A tenant member must never carry a platform-only role.
     */
    public function hasValidTenantIdentity(User $user): bool
    {
        return !empty($user->tenant_id) && !$this->hasPlatformOnlyRole($user);
    }

    /**
     * May this account be attached to a tenant workspace?
     *
     * Platform staff (null-tenant super-admin / reseller / platform admin) and
     * any account carrying a platform-only role are permanently platform-side:
     * they never become tenant members. A user already bound to a different
     * workspace cannot be silently moved either.
     */
    public function canBindToTenant(User $user, ?int $tenantId = null): bool
    {
        if ($this->isPlatformStaff($user) || $this->hasPlatformOnlyRole($user)) {
            return false;
        }

        if ($tenantId !== null
            && !empty($user->tenant_id)
            && (int) $user->tenant_id !== (int) $tenantId) {
            return false;
        }

        return true;
    }

    /**
     * Remove every platform-only role from a user while keeping tenant roles.
     * Used before migrating legacy rows and as a last-resort guard before
     * attaching an account to a workspace. Returns true when anything changed.
     */
    public function stripPlatformOnlyRoles(User $user): bool
    {
        $roles = $this->platformRolesOn($user);

        if ($roles === [] || !method_exists($user, 'removeRole')) {
            return false;
        }

        $changed = false;

        foreach ($roles as $roleName) {
            try {
                $user->removeRole($roleName);
                $changed = true;
            } catch (\Throwable) {
                // Fail closed elsewhere: hasPlatformOnlyRole() still denies access.
            }
        }

        if ($changed) {
            try {
                $user->unsetRelation('roles');
            } catch (\Throwable) {
            }
        }

        return $changed;
    }

    /**
     * Role rows that may never be offered or assigned inside a workspace.
     *
     * @return array<int, string>
     */
    public function platformRoleNames(): array
    {
        return self::PLATFORM_ONLY_ROLES;
    }

    /**
     * Get all roles allowed to be assigned within a tenant context.
     *
     * Rules:
     * 1. 'super-admin' is strictly excluded.
     * 2. 'admin' is explicitly allowed as the designated tenant ceiling.
     * 3. Any other system role is allowed ONLY IF it does not possess any platform infrastructure permissions.
     * 4. Any custom tenant role belonging to the given tenantId is allowed.
     *
     * @return Collection<string, string> [name => display_name]
     */
    public function getAllowedRoles(?int $tenantId = null): Collection
    {
        $prefixes = $this->allPlatformPrefixes();

        return Role::whereNotIn('name', self::PLATFORM_ONLY_ROLES)
            ->where(function ($query) use ($prefixes, $tenantId) {
                // System roles: must either be CEILING_ROLE ('admin') OR have NO platform permissions
                $query->where(function ($sys) use ($prefixes) {
                    $sys->whereNull('tenant_id')
                        ->where(function ($q) use ($prefixes) {
                            $q->where('name', self::CEILING_ROLE)
                                ->orWhereDoesntHave('permissions', function ($subQ) use ($prefixes) {
                                    $subQ->where(function ($sub) use ($prefixes) {
                                        foreach ($prefixes as $prefix) {
                                            $sub->orWhere('name', 'like', $prefix . '%');
                                        }
                                    });
                                });
                        });
                });

                // Custom tenant roles: strictly for THIS tenant
                if ($tenantId) {
                    $query->orWhere('tenant_id', $tenantId);
                }
            })
            ->orderBy('name')
            ->pluck('display_name', 'name');
    }

    /**
     * Can an anonymous visitor pick this role on the public registration form?
     *
     * Platform roles are never public: a user who registers himself as
     * "admin" would land in the platform panel. Only roles that carry no
     * platform permission may be offered.
     */
    public function isPublicRegistrationRole(string $roleName): bool
    {
        if ($this->isPlatformOnlyRole($roleName) || $roleName === self::CEILING_ROLE) {
            return false;
        }

        $role = Role::where('name', $roleName)->first();

        if (!$role) {
            return false;
        }

        foreach ($role->permissions()->pluck('name') as $permission) {
            if ($this->isPlatformAbility((string) $permission)) {
                return false;
            }

            foreach ($this->allPlatformPrefixes() as $prefix) {
                if (str_starts_with((string) $permission, $prefix)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Check if a given role name is within the tenant role boundary.
     */
    public function isRoleAllowed(string $roleName, ?int $tenantId = null): bool
    {
        return $this->getAllowedRoles($tenantId)->has($roleName);
    }

    /**
     * Validate an array of role names against the boundary.
     * Returns true if all roles are allowed, false if any role exceeds the ceiling.
     */
    public function areRolesAllowed(array $roleNames, ?int $tenantId = null): bool
    {
        if (empty($roleNames)) {
            return false;
        }

        $allowedKeys = $this->getAllowedRoles($tenantId)->keys()->all();
        $disallowed = array_diff($roleNames, $allowedKeys);

        return empty($disallowed);
    }

    /**
     * Check if a user possesses any role that exceeds the tenant ceiling.
     * For example, super-admin, reseller, or any custom role with platform permissions.
     */
    public function isUserOutsideCeiling(User $user, ?int $tenantId = null): bool
    {
        $userRoles = $this->roleNames($user);

        if (empty($userRoles)) {
            return false;
        }

        $allowedKeys = $this->getAllowedRoles($tenantId ?? $user->tenant_id)->keys()->all();
        $disallowed = array_diff($userRoles, $allowedKeys);

        return !empty($disallowed);
    }

    /**
     * Get all permissions that a tenant admin is permitted to assign to a custom role.
     * Excludes all platform/superadmin infrastructure permissions.
     * Optionally filters based on active modules purchased by the tenant.
     */
    public function getAllowedPermissions(?Tenant $tenant = null): Collection
    {
        $prefixes = $this->allPlatformPrefixes();

        $query = Permission::query();

        // Exclude platform prefixes and platform-module permissions
        foreach ($prefixes as $prefix) {
            $query->where('name', 'not like', $prefix . '%');
        }

        $permissions = $query->orderBy('name')->get();

        if ($tenant) {
            $activeSlugs = array_map('strtolower', $tenant->activeModuleSlugs());

            // Core features always allowed (users, clients, tasks, menus, custom-fields, reminders, client-calls, etc.)
            $corePrefixes = [
                'users.', 'menu.see.users',
                'clients.', 'menu.see.clients',
                'tasks.', 'menu.see.tasks',
                'custom-fields.', 'menu.see.custom-fields',
                'reminders.', 'menu.see.reminders',
                'client-calls.', 'menu.see.client-calls',
                'followups.', 'menu.see.followups',
                'calendar.', 'menu.see.calendar',
                'notifications.', 'menu.see.notifications',
            ];

            $permissions = $permissions->filter(function ($perm) use ($activeSlugs, $corePrefixes) {
                // If it's a core permission, always allow
                foreach ($corePrefixes as $cp) {
                    if (str_starts_with($perm->name, $cp)) {
                        return true;
                    }
                }

                // Check if permission belongs to an active module
                $parts = explode('.', $perm->name, 2);
                $moduleCandidate = strtolower($parts[0]);

                return in_array($moduleCandidate, $activeSlugs, true);
            })->values();
        }

        return $permissions;
    }
}
