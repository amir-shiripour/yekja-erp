<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        // Backfill tenant_id for contracts created before tenancy scoping.
        // Owner of the contract is the best available signal.
        try {
            DB::statement("
                UPDATE contracts c
                INNER JOIN users u ON u.id = c.user_id
                SET c.tenant_id = u.tenant_id
                WHERE c.tenant_id IS NULL
                  AND u.tenant_id IS NOT NULL
            ");
        } catch (\Throwable $e) {
            Log::warning('[ContractForge] contracts tenant backfill failed: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Backfill is not reversible without a historical snapshot.
    }
};
