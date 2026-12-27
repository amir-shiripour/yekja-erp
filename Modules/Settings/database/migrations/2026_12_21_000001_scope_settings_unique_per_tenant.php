<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('settings'));
        $hasGlobalUnique = $indexes->contains(fn ($index) => ($index['name'] ?? '') === 'settings_key_unique');
        $hasTenantUnique = $indexes->contains(fn ($index) => ($index['name'] ?? '') === 'settings_tenant_key_unique');

        if ($hasGlobalUnique) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropUnique('settings_key_unique');
            });
        }

        if (!$hasTenantUnique) {
            Schema::table('settings', function (Blueprint $table) {
                $table->unique(['tenant_id', 'key'], 'settings_tenant_key_unique');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('settings')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('settings'));
        $hasGlobalUnique = $indexes->contains(fn ($index) => ($index['name'] ?? '') === 'settings_key_unique');
        $hasTenantUnique = $indexes->contains(fn ($index) => ($index['name'] ?? '') === 'settings_tenant_key_unique');

        if ($hasTenantUnique) {
            Schema::table('settings', function (Blueprint $table) {
                $table->dropUnique('settings_tenant_key_unique');
            });
        }

        if (!$hasGlobalUnique) {
            Schema::table('settings', function (Blueprint $table) {
                $table->unique('key', 'settings_key_unique');
            });
        }
    }
};
