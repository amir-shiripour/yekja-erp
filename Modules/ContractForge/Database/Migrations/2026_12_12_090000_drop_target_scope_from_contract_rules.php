<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Target scope was replaced by rule conditions (role_names / user fields),
 * so the dedicated column is no longer needed.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contract_rules') && Schema::hasColumn('contract_rules', 'target_scope')) {
            Schema::table('contract_rules', function (Blueprint $table) {
                $table->dropColumn('target_scope');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contract_rules') && ! Schema::hasColumn('contract_rules', 'target_scope')) {
            Schema::table('contract_rules', function (Blueprint $table) {
                $table->json('target_scope')->nullable()->after('conditions');
            });
        }
    }
};
