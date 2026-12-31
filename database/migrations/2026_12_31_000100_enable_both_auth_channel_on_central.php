<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Settings\Services\TenantSettingsService;

/**
 * Enable both first-step identifiers (mobile + e-mail) on the central system.
 *
 * The platform default for every tenant stays `mobile` (tenant_id = NULL or no
 * row); only the central system receives a central-only override
 * (tenant_id = CENTRAL_TENANT_ID = 0) so tenants never inherit e-mail sign-in.
 *
 * E-mail sign-in always uses a password, so `auth_password_enabled` is forced
 * on for the central system as well (mirrors SettingsController::update()).
 */
return new class extends Migration
{
    private const CENTRAL_TENANT_ID = 0;

    public function up(): void
    {
        if (!Schema::hasTable('settings') || !Schema::hasColumn('settings', 'tenant_id')) {
            return;
        }

        $now = now();

        DB::table('settings')->updateOrInsert(
            ['tenant_id' => self::CENTRAL_TENANT_ID, 'key' => 'auth_channel'],
            ['value' => 'both', 'updated_at' => $now]
        );

        DB::table('settings')->updateOrInsert(
            ['tenant_id' => self::CENTRAL_TENANT_ID, 'key' => 'auth_password_enabled'],
            ['value' => '1', 'updated_at' => $now]
        );

        $this->flushSettingsCache();
    }

    public function down(): void
    {
        if (!Schema::hasTable('settings') || !Schema::hasColumn('settings', 'tenant_id')) {
            return;
        }

        DB::table('settings')
            ->where('tenant_id', self::CENTRAL_TENANT_ID)
            ->whereIn('key', ['auth_channel', 'auth_password_enabled'])
            ->delete();

        $this->flushSettingsCache();
    }

    private function flushSettingsCache(): void
    {
        if (app()->bound(TenantSettingsService::class)) {
            app(TenantSettingsService::class)->flush();
        }
    }
};
