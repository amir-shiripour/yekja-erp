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
        $setting = Setting::where('key', 'registration')->first();

        if (!$setting || !$setting->value) {
            return [];
        }

        return json_decode($setting->value, true) ?: [];
    }

    /**
     * Roles an anonymous visitor may actually register as. Platform roles
     * are filtered out even if the settings screen has them enabled.
     */
    public function enabledPublicRoles(): Collection
    {
        $settings = $this->all();
        $enabledIds = collect($settings)
            ->filter(static fn ($value) => isset($value['enabled']) && $value['enabled'] == '1')
            ->keys();

        if ($enabledIds->isEmpty()) {
            return collect();
        }

        $boundary = app(TenantRoleBoundary::class);

        return Role::whereIn('id', $enabledIds)->get()
            ->filter(static fn (Role $role) => $boundary->isPublicRegistrationRole($role->name))
            ->values();
    }

    public function isEnabled(): bool
    {
        return $this->enabledPublicRoles()->isNotEmpty();
    }

    public function approvalFor(Role|string $role): string
    {
        $roleId = $role instanceof Role ? $role->id : (Role::where('name', $role)->value('id'));
        $settings = $this->all();

        $approval = $settings[$roleId]['approval'] ?? 'manual';

        return $approval === 'automatic' ? 'automatic' : 'manual';
    }
}
