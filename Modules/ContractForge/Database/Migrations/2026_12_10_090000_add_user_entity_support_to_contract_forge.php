<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contracts')) {
            // Duplicate detection index (non unique on purpose: a rule with
            // prevent_duplicate = false is allowed to issue more than once).
            if (! $this->indexExists('contracts', 'contracts_rule_subject_index')) {
                Schema::table('contracts', function (Blueprint $table) {
                    $table->index(
                        ['rule_id', 'contractable_type', 'contractable_id'],
                        'contracts_rule_subject_index'
                    );
                });
            }

            if (! $this->indexExists('contracts', 'contracts_user_status_index')) {
                Schema::table('contracts', function (Blueprint $table) {
                    $table->index(['user_id', 'status'], 'contracts_user_status_index');
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contracts')) {
            if ($this->indexExists('contracts', 'contracts_user_status_index')) {
                Schema::table('contracts', function (Blueprint $table) {
                    $table->dropIndex('contracts_user_status_index');
                });
            }

            if ($this->indexExists('contracts', 'contracts_rule_subject_index')) {
                Schema::table('contracts', function (Blueprint $table) {
                    $table->dropIndex('contracts_rule_subject_index');
                });
            }
        }
    }

    protected function indexExists(string $table, string $index): bool
    {
        try {
            return DB::table('information_schema.statistics')
                ->where('table_schema', DB::getDatabaseName())
                ->where('table_name', $table)
                ->where('index_name', $index)
                ->exists();
        } catch (\Throwable $e) {
            return false;
        }
    }
};
