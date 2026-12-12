<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clear package references that point to packages which no longer exist
     * (or belong to another reseller).
     *
     * The settings form always re-submits the featured package ID. A stale ID
     * made every settings save fail the "exists" validation rule.
     */
    public function up(): void
    {
        if (!Schema::hasTable('reseller_settings') || !Schema::hasTable('reseller_packages')) {
            return;
        }

        $columns = [
            'default_package_id',
            'portal_featured_package_id',
        ];

        foreach ($columns as $column) {
            if (!Schema::hasColumn('reseller_settings', $column)) {
                continue;
            }

            DB::table('reseller_settings')
                ->whereNotNull($column)
                ->whereNotExists(function ($query) use ($column) {
                    $query->select(DB::raw(1))
                        ->from('reseller_packages')
                        ->whereColumn('reseller_packages.id', 'reseller_settings.' . $column)
                        ->whereColumn('reseller_packages.reseller_id', 'reseller_settings.reseller_id');
                })
                ->update([$column => null]);
        }
    }

    public function down(): void
    {
        // Data cleanup only; nothing to restore.
    }
};
