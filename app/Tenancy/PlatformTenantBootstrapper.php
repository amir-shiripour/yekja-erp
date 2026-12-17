<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Models\Tenant;
use App\Models\TenantModule;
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
    public const DEFAULT_APPEARANCE = [
        'crm_theme_key' => 'admin-pro',
        'portal_theme_key' => 'client-portal',
        'web_theme_key' => 'yekja-website',
    ];

    public function bootstrap(Tenant $tenant): void
    {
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

        if ($appearance !== ($settings['appearance'] ?? null)) {
            $settings['appearance'] = $appearance;
            $tenant->settings = $settings;
            try {
                $tenant->saveQuietly();
            } catch (Throwable) {
                // Never block tenant creation on a settings write.
            }
        }
    }

    /**
     * Read the platform's currently active themes so a new tenant starts
     * with the same themes the operator has selected in system settings.
     */
    private function currentPlatformThemes(): array
    {
        $themes = [];

        try {
            $crmTheme = ContentSetting::getValue('crm.theme_key');
            if (is_string($crmTheme) && $crmTheme !== '' && strtolower($crmTheme) !== 'default') {
                $themes['crm_theme_key'] = strtolower($crmTheme);
            }
        } catch (Throwable) {
        }

        try {
            $webTheme = Setting::where('key', 'app_theme')->value('value');
            if (is_string($webTheme) && $webTheme !== '' && strtolower($webTheme) !== 'default') {
                $themes['web_theme_key'] = strtolower($webTheme);
            }
        } catch (Throwable) {
        }

        try {
            $portalTheme = Setting::where('key', 'client_portal_theme_key')->value('value');
            if (is_string($portalTheme) && $portalTheme !== '' && strtolower($portalTheme) !== 'default') {
                $themes['portal_theme_key'] = strtolower($portalTheme);
            }
        } catch (Throwable) {
        }

        return $themes;
    }

    public function ensurePlatformModules(Tenant $tenant): void
    {
        foreach (PlatformModuleRegistry::all() as $slug) {
            try {
                TenantModule::updateOrCreate(
                    [
                        'tenant_id' => $tenant->id,
                        'module_slug' => $slug,
                    ],
                    [
                        'is_active' => true,
                        'expires_at' => null,
                    ]
                );
            } catch (Throwable) {
                // Table may not be ready during early installation.
            }
        }

        TenantModuleActivator::flushTenantCache((int) $tenant->id);
    }
}
