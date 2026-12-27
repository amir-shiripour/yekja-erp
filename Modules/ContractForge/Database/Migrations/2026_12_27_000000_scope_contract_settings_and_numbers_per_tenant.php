<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ContractForge was created before multi-tenancy. The tenancy migrations added
 * `tenant_id` to contract_settings/contracts and registered TenantScope on the
 * models, but left the original global UNIQUE indexes in place:
 *
 *  - `contract_settings.key` was globally unique, so the second tenant could
 *    never create a setting key already owned by another tenant (e.g.
 *    `number_counter`), which broke contract issuance during KYC submission.
 *  - `contracts.contract_number` was globally unique while numbering settings
 *    (format + counter) are stored per tenant, so two tenants generating the
 *    same number on the same day would collide.
 *
 * Both unique constraints are now scoped to the owning tenant, matching the
 * convention used by other tenant settings tables (booking_settings, etc.).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contract_settings') && Schema::hasColumn('contract_settings', 'tenant_id')) {
            if ($this->indexExists('contract_settings', 'contract_settings_key_unique')) {
                Schema::table('contract_settings', function (Blueprint $table): void {
                    $table->dropUnique('contract_settings_key_unique');
                });
            }

            if (!$this->indexExists('contract_settings', 'contract_settings_tenant_key_unique')) {
                Schema::table('contract_settings', function (Blueprint $table): void {
                    $table->unique(['tenant_id', 'key'], 'contract_settings_tenant_key_unique');
                });
            }
        }

        if (Schema::hasTable('contracts') && Schema::hasColumn('contracts', 'tenant_id')) {
            if ($this->indexExists('contracts', 'contracts_contract_number_unique')) {
                Schema::table('contracts', function (Blueprint $table): void {
                    $table->dropUnique('contracts_contract_number_unique');
                });
            }

            if (!$this->indexExists('contracts', 'contracts_tenant_contract_number_unique')) {
                Schema::table('contracts', function (Blueprint $table): void {
                    $table->unique(['tenant_id', 'contract_number'], 'contracts_tenant_contract_number_unique');
                });
            }

            // Keep contract_number searchable without forcing a tenant_id prefix.
            if (!$this->indexExists('contracts', 'contracts_contract_number_index')) {
                Schema::table('contracts', function (Blueprint $table): void {
                    $table->index('contract_number', 'contracts_contract_number_index');
                });
            }
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: restoring the global unique indexes
        // would fail as soon as two tenants share a setting key / number.
    }

    protected function indexExists(string $tableName, string $indexName): bool
    {
        try {
            if (DB::getDriverName() === 'sqlite') {
                foreach (DB::select("PRAGMA index_list('{$tableName}')") as $row) {
                    if (($row->name ?? null) === $indexName) {
                        return true;
                    }
                }

                return false;
            }

            return !empty(DB::select("SHOW INDEX FROM `{$tableName}` WHERE Key_name = ?", [$indexName]));
        } catch (\Throwable) {
            return false;
        }
    }
};
