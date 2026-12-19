<?php

namespace App\Auth;

use App\Tenancy\TenantRoleBoundary;
use Illuminate\Support\Collection;
use Modules\Settings\Entities\Setting;
use Spatie\Permission\Models\Role;

/**
 * The single source of truth for public registration.
 *
 * Both the classic /register form and the mobile sign-up inside the unified
 * login form read this service, so the settings screen has one meaning.
 */
class RegistrationSettings
{
    public function all(): array
    {
        $setting = $this->globalSetting('registration');

        if (!$setting || !$setting->value) {
            return [];
        }

        return json_decode($setting->value, true) ?: [];
    }

    /**
     * Read a platform-wide setting row even inside a tenant request, where
     * TenantScope would hide the global (tenant_id = null) row.
     */
    protected function globalSetting(string $key): ?Setting
    {
        $query = Setting::withoutGlobalScope(\App\Tenancy\Scopes\TenantScope::class)
            ->where('key', $key);

        if (\Illuminate\Support\Facades\Schema::hasColumn('settings', 'tenant_id')) {
            $query->whereNull('tenant_id');
        }

        return $query->first();
    }

    /**
     * Every role that is safe for public sign-up, whether it is enabled or not.
     * The settings screen lists these roles so an admin can turn them on.
     */
    public function publicRoles(): Collection
    {
        $boundary = app(TenantRoleBoundary::class);

        return Role::query()
            ->orderBy('name')
            ->get()
            ->filter(static fn (Role $role) => $boundary->isPublicRegistrationRole($role->name))
            ->values();
    }

    /**
     * Roles an anonymous visitor may actually register as. Platform roles
     * are filtered out even if the settings screen has them enabled.
     */
    public function enabledPublicRoles(): Collection
    {
        $settings = $this->all();
        $enabledIds = collect($settings)
            ->filter(static fn ($value) => isset($value['enabled']) && (string) $value['enabled'] === '1')
            ->keys()
            ->map(static fn ($id) => (int) $id)
            ->all();

        if (empty($enabledIds)) {
            return collect();
        }

        return $this->publicRoles()
            ->filter(static fn (Role $role) => in_array((int) $role->id, $enabledIds, true))
            ->values();
    }

    /**
     * Pick the public role for a sign-up request. A requested role name is
     * honoured only when it is an enabled public role.
     */
    public function resolvePublicRole(string $requested = ''): ?Role
    {
        $roles = $this->enabledPublicRoles();

        if ($roles->isEmpty()) {
            return null;
        }

        if ($requested !== '') {
            $match = $roles->firstWhere('name', $requested);

            if ($match) {
                return $match;
            }
        }

        return $roles->first();
    }

    /**
     * Direct multi-tenant sign-up switch: a new mobile user verifies with OTP,
     * gets a workspace and is its admin. No sign-up role is involved.
     */
    public function directWorkspaceEnabled(): bool
    {
        return (string) ($this->globalSetting('registration_direct_workspace')?->value ?? '0') === '1';
    }

    public function isEnabled(): bool
    {
        return $this->directWorkspaceEnabled() || $this->enabledPublicRoles()->isNotEmpty();
    }

    public function approvalFor(Role|string $role): string
    {
        $roleId = $role instanceof Role ? $role->id : (Role::where('name', $role)->value('id'));
        $settings = $this->all();

        $approval = $settings[$roleId]['approval'] ?? 'manual';

        return $approval === 'automatic' ? 'automatic' : 'manual';
    }
}
