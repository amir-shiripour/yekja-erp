<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\ContractForge\Database\Seeders\ContractForgeWorkflowSeeder;

/**
 * Existing installations installed ContractForge before default workflows were
 * introduced. Seed them on upgrade too; the seeder is idempotent (updateOrCreate)
 * and skips itself when the Workflows module is not installed.
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
                return;
            }

            foreach (['workflows', 'workflow_stages', 'workflow_actions', 'workflow_triggers'] as $table) {
                if (! Schema::hasTable($table)) {
                    return;
                }
            }

            (new ContractForgeWorkflowSeeder())->run();
        } catch (\Throwable $e) {
            // Never block an upgrade on an optional integration.
            Log::warning('[ContractForge] default workflow seeding skipped: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Defaults are data, not schema; removing them here would delete
        // workflows an admin may have edited since installation.
    }
};
