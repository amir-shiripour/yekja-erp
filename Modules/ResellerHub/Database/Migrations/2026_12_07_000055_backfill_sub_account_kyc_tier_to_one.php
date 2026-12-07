<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('custom_user_fields') && Schema::hasColumn('custom_user_fields', 'kyc_tier')) {
            DB::table('custom_user_fields')
                ->where('entity_type', 'sub_account')
                ->whereNull('kyc_tier')
                ->update(['kyc_tier' => 1]);
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: do not reset assigned tiers back to null.
    }
};
