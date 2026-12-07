<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reseller_settings') && !Schema::hasColumn('reseller_settings', 'kyc_max_attempts_per_tier')) {
            Schema::table('reseller_settings', function (Blueprint $table) {
                $table->unsignedSmallInteger('kyc_max_attempts_per_tier')->nullable()->after('kyc_enforcement_enabled');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reseller_settings') && Schema::hasColumn('reseller_settings', 'kyc_max_attempts_per_tier')) {
            Schema::table('reseller_settings', function (Blueprint $table) {
                $table->dropColumn('kyc_max_attempts_per_tier');
            });
        }
    }
};
