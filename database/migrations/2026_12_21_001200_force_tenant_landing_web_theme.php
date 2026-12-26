<?php

use App\Models\Tenant;
use App\Tenancy\PlatformTenantBootstrapper;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The public tenant website theme is platform-owned. Normalize every
     * existing tenant snapshot so old "default"/central theme values cannot
     * keep overriding the landing theme after a platform update.
     */
    public function up(): void
    {
        if (!Schema::hasTable('tenants')) {
            return;
        }

        Tenant::query()->whereNotNull('settings')->chunkById(100, function ($tenants) {
            foreach ($tenants as $tenant) {
                $settings = is_array($tenant->settings) ? $tenant->settings : [];
                $appearance = is_array($settings['appearance'] ?? null) ? $settings['appearance'] : [];

                if (($appearance['web_theme_key'] ?? null) === PlatformTenantBootstrapper::TENANT_WEB_THEME) {
                    continue;
                }

                $appearance['web_theme_key'] = PlatformTenantBootstrapper::TENANT_WEB_THEME;
                $settings['appearance'] = $appearance;
                $tenant->settings = $settings;
                $tenant->saveQuietly();
            }
        });
    }

    public function down(): void
    {
        // Intentionally irreversible: web_theme_key is platform policy, and the
        // previous per-tenant values are not retained by this migration.
    }
};
