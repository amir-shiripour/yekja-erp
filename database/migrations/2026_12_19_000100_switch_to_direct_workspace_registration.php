<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Direct multi-tenant sign-up is a simple on/off setting.
 *
 * A new mobile user verifies the phone with OTP, the workspace is created and
 * the user gets the "admin" role inside that workspace. No extra sign-up role
 * is needed, so the temporary "workspace-owner" role is removed here.
 */
return new class extends Migration
{
    private const LEGACY_ROLE = 'workspace-owner';

    public function up(): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $now = now();

        $row = [
            'key' => 'registration_direct_workspace',
            'value' => '1',
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (Schema::hasColumn('settings', 'tenant_id')) {
            $row['tenant_id'] = null;
        }

        $exists = DB::table('settings')->where('key', 'registration_direct_workspace');
        if (Schema::hasColumn('settings', 'tenant_id')) {
            $exists->whereNull('tenant_id');
        }

        if (!$exists->exists()) {
            DB::table('settings')->insert($row);
        }

        $this->removeLegacyRole();
    }

    protected function removeLegacyRole(): void
    {
        if (!Schema::hasTable('roles')) {
            return;
        }

        $roleIds = DB::table('roles')
            ->where('name', self::LEGACY_ROLE)
            ->pluck('id')
            ->all();

        if (empty($roleIds)) {
            return;
        }

        foreach (['model_has_roles' => 'role_id', 'role_has_permissions' => 'role_id'] as $table => $column) {
            if (Schema::hasTable($table)) {
                DB::table($table)->whereIn($column, $roleIds)->delete();
            }
        }

        DB::table('roles')->whereIn('id', $roleIds)->delete();

        // Drop the legacy role row from the registration setting.
        $settingQuery = DB::table('settings')->where('key', 'registration');
        if (Schema::hasColumn('settings', 'tenant_id')) {
            $settingQuery->whereNull('tenant_id');
        }

        $setting = $settingQuery->first();

        if ($setting && $setting->value) {
            $decoded = json_decode($setting->value, true);

            if (is_array($decoded)) {
                foreach ($roleIds as $roleId) {
                    unset($decoded[(string) $roleId], $decoded[$roleId]);
                }

                DB::table('settings')
                    ->where('id', $setting->id)
                    ->update(['value' => json_encode($decoded, JSON_UNESCAPED_UNICODE)]);
            }
        }
    }

    public function down(): void
    {
        // Data migration: the setting stays so sign-ups keep working.
    }
};
