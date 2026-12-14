<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The original ContractForge create migration predates multi-tenancy.
 * Tenant ownership is now mandatory for contracts, rules and templates, so
 * make the upgrade path explicit instead of relying on manual SQL.
 */
return new class extends Migration
{
    /** @var array<string, string> */
    private array $indexes = [
        'contract_templates' => 'cf_templates_tenant_id_index',
        'contract_rules' => 'cf_rules_tenant_id_index',
        'contracts' => 'cf_contracts_tenant_id_index',
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $index) {
            if (! Schema::hasTable($table) || Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                $blueprint->unsignedBigInteger('tenant_id')->nullable()->index($index);
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $index) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'tenant_id')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                $blueprint->dropIndex($index);
                $blueprint->dropColumn('tenant_id');
            });
        }
    }
};
