<?php

use Illuminate\Support\Facades\Schema;

if (!function_exists('get_setting')) {
    function get_setting($key, $default = null)
    {
        try {
            if (!Schema::hasTable('settings')) {
                return $default;
            }
            // Single source of truth: tenant override first, then global fallback.
            return app(\Modules\Settings\Services\TenantSettingsService::class)->get($key, $default);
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
