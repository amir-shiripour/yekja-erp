<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenants') && Schema::hasColumn('tenants', 'kyc_level')) {
            // Backfill all pre-existing tenants currently at level 0 to level 1 so existing businesses are not downgraded.
            DB::table('tenants')
                ->where('kyc_level', 0)
                ->update([
                    'kyc_level' => 1,
                    'kyc_verified_at' => DB::raw('COALESCE(kyc_verified_at, created_at, NOW())'),
                ]);
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive.
    }
};
