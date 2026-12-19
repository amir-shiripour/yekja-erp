<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Direct workspace sign-up must work on a fresh or existing install.
 *
 * The public sign-up flow is gated by a role that carries no platform
 * permission. This migration creates that system role and turns on automatic
 * sign-up for it, but only when the admin has never saved registration
 * settings before.
 */
return new class extends Migration
{
    private const ROLE_NAME = 'workspace-owner';
    private const ROLE_DISPLAY = 'مالک کسب‌وکار';

    public function up(): void
    {
        if (!Schema::hasTable('roles') || !Schema::hasTable('settings')) {
            return;
        }

        $now = now();

        $roleId = DB::table('roles')
            ->where('name', self::ROLE_NAME)
            ->where('guard_name', 'web')
            ->value('id');

        if (!$roleId) {
            $row = [
                'name' => self::ROLE_NAME,
                'display_name' => self::ROLE_DISPLAY,
                'guard_name' => 'web',
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (Schema::hasColumn('roles', 'tenant_id')) {
                $row['tenant_id'] = null;
            }

            $roleId = DB::table('roles')->insertGetId($row);
        }

        $existing = DB::table('settings')->where('key', 'registration')->value('value');

        if ($existing !== null && trim((string) $existing) !== '') {
            return;
        }

        $row = [
            'key' => 'registration',
            'value' => json_encode([
                (string) $roleId => [
                    'enabled' => '1',
                    'approval' => 'automatic',
                    'approvers' => [],
                ],
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (Schema::hasColumn('settings', 'tenant_id')) {
            $row['tenant_id'] = null;
        }

        DB::table('settings')->updateOrInsert(
            ['key' => 'registration'],
            $row
        );
    }

    public function down(): void
    {
        // Data migration: keep the role and setting so sign-ups stay working.
    }
};
