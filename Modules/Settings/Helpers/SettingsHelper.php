<?php

use Illuminate\Support\Facades\Schema;

if (!function_exists('get_setting')) {
    function get_setting($key, $default = null)
    {
        try {
            if (!Schema::hasTable('settings')) {
                return $default;
            }
            // Settings are stored globally (tenant_id = null). Inside a tenant
            // request TenantScope hides those rows, so bypass it and prefer a
            // tenant-specific value when one exists, then fall back to global.
            $query = \Modules\Settings\Entities\Setting::withoutGlobalScope(\App\Tenancy\Scopes\TenantScope::class)
                ->where('key', $key);

            $tenantId = app(\App\Tenancy\TenantManager::class)->getTenantId();
            $setting = null;

            if ($tenantId !== null) {
                $setting = (clone $query)->where('tenant_id', $tenantId)->first();
            }

            if (!$setting) {
                $setting = $query->whereNull('tenant_id')->first();
            }

            return $setting ? $setting->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }
}

if (!function_exists('is_panel_indexing_blocked')) {
    function is_panel_indexing_blocked(): bool
    {
        try {
            $val = get_setting('prevent_panel_indexing', false);
            return filter_var($val, FILTER_VALIDATE_BOOLEAN) || $val === '1' || $val === 1;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (!function_exists('is_public_indexing_blocked')) {
    function is_public_indexing_blocked(): bool
    {
        try {
            $val = get_setting('prevent_public_indexing', false);
            return filter_var($val, FILTER_VALIDATE_BOOLEAN) || $val === '1' || $val === 1;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
