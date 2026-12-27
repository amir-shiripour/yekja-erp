<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Models\Tenant;
use App\Models\TenantModule;
use Illuminate\Support\Facades\Log;
use Modules\ContentForge\Entities\ContentSetting;
use Modules\Settings\Entities\Setting;
use Throwable;

/**
 * Ensures every tenant starts with the platform defaults:
 *  - active platform (infrastructure) modules with no expiry
 *  - the active CRM / portal / website theme snapshot
 */
final class PlatformTenantBootstrapper
{
    /** Platform-owned public website theme for every tenant. */
    public const TENANT_WEB_THEME = 'tenant-landing';

    public const DEFAULT_APPEARANCE = [
        'crm_theme_key' => 'admin-pro',
        'portal_theme_key' => 'client-portal',
        'web_theme_key' => self::TENANT_WEB_THEME,
        'crm_enable_overrides' => 'true',
    ];

    public function bootstrap(Tenant $tenant): void
    {
        // Long-running workers (queue / octane) keep static caches between jobs;
        // always resolve the platform registry fresh before snapshotting it.
        PlatformModuleRegistry::clearCache();
        TenantModuleActivator::flushTenantCache((int) $tenant->id);

        $this->bootstrapAppearance($tenant);
        $this->ensurePlatformModules($tenant);
    }

    public function bootstrapAppearance(Tenant $tenant): void
    {
        $settings = is_array($tenant->settings) ? $tenant->settings : [];
        $appearance = is_array($settings['appearance'] ?? null) ? $settings['appearance'] : [];
        $defaults = array_merge(self::DEFAULT_APPEARANCE, $this->currentPlatformThemes());

        foreach ($defaults as $key => $value) {
            if (empty($appearance[$key])) {
                $appearance[$key] = $value;
            }
        }

        // The public website theme is platform policy, not a per-tenant choice.
        // Re-assert it even when an older snapshot contains "default" or a
        // central theme key, so existing tenants never drift back to them.
        $appearance['web_theme_key'] = self::TENANT_WEB_THEME;

        if ($appearance !== ($settings['appearance'] ?? null)) {
            $settings['appearance'] = $appearance;
            $tenant->settings = $settings;
            try {
                $tenant->saveQuietly();
            } catch (Throwable $e) {
                // Never block tenant creation on a settings write, but keep a trace.
                $this->logWarning('Failed to persist tenant appearance: ' . $e->getMessage(), $tenant);
            }
        }
    }

    /**
     * Read the platform's currently active themes so a new tenant starts
     * with the same themes the operator has selected in system settings.
     *
     * Values are read straight from the database (not from the forever cache
     * used by ContentSetting::getValue) so a stale file/redis cache copied to
     * another server can never hand new tenants an outdated theme.
     */
    private function currentPlatformThemes(): array
    {
        $themes = [];

        // One query per settings table (instead of one per key). Values are read
        // straight from the DB — not the forever cache used by
        // ContentSetting::getValue — so a stale cache copied to another server
        // can never hand new tenants an outdated theme.
        try {
            $content = ContentSetting::query()
                ->whereIn('key', ['crm.theme_key', 'crm.enable_overrides'])
                ->pluck('value', 'key');

            $crmTheme = $content['crm.theme_key'] ?? null;
            if (!is_string($crmTheme) || $crmTheme === '') {
                $crmTheme = ContentSetting::getValue('crm.theme_key');
            }
            if (is_string($crmTheme) && $crmTheme !== '' && strtolower($crmTheme) !== 'default') {
                $themes['crm_theme_key'] = strtolower($crmTheme);
            }

            $crmOverrides = $content['crm.enable_overrides'] ?? null;
            if (is_string($crmOverrides) && $crmOverrides !== '') {
                $themes['crm_enable_overrides'] = in_array($crmOverrides, ['false', '0'], true) ? 'false' : 'true';
            }
        } catch (Throwable $e) {
            $this->logWarning('Failed to read platform content theme settings: ' . $e->getMessage());
        }

        try {
            $settings = Setting::query()
                ->whereIn('key', ['app_theme', 'client_portal_theme_key'])
                ->pluck('value', 'key');

            $webTheme = $settings['app_theme'] ?? null;
            if (is_string($webTheme) && $webTheme !== '' && strtolower($webTheme) !== 'default') {
                $themes['web_theme_key'] = strtolower($webTheme);
            }

            $portalTheme = $settings['client_portal_theme_key'] ?? null;
            if (is_string($portalTheme) && $portalTheme !== '' && strtolower($portalTheme) !== 'default') {
                $themes['portal_theme_key'] = strtolower($portalTheme);
            }
        } catch (Throwable $e) {
            $this->logWarning('Failed to read platform appearance settings: ' . $e->getMessage());
        }

        return $themes;
    }

    public function ensurePlatformModules(Tenant $tenant): void
    {
        $slugs = PlatformModuleRegistry::all();

        if ($slugs !== []) {
            try {
                // Single upsert for all platform modules (unique: tenant_id + module_slug)
                // instead of 2 queries per slug.
                $now = now();
                $rows = [];
                foreach ($slugs as $slug) {
                    $rows[] = [
                        'tenant_id' => $tenant->id,
                        'module_slug' => $slug,
                        'is_active' => true,
                        'expires_at' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                TenantModule::upsert($rows, ['tenant_id', 'module_slug'], ['is_active', 'expires_at', 'updated_at']);
            } catch (Throwable $e) {
                // Table may not be ready during early installation.
                $this->logWarning('Failed to activate platform modules: ' . $e->getMessage(), $tenant);
            }
        }

        TenantModuleActivator::flushTenantCache((int) $tenant->id);
    }

    private function logWarning(string $message, ?Tenant $tenant = null): void
    {
        try {
            Log::warning('[PlatformTenantBootstrapper] ' . $message, array_filter([
                'tenant_id' => $tenant?->id,
                'tenant_subdomain' => $tenant?->subdomain,
            ]));
        } catch (Throwable) {
        }
    }
}
