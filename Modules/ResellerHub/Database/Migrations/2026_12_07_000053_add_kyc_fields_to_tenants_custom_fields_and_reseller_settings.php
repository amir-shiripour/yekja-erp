<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                if (!Schema::hasColumn('tenants', 'kyc_level')) {
                    $table->unsignedTinyInteger('kyc_level')->default(0)->index()->after('status');
                }
                if (!Schema::hasColumn('tenants', 'kyc_verified_at')) {
                    $table->timestamp('kyc_verified_at')->nullable()->after('kyc_level');
                }
            });
        }

        if (Schema::hasTable('custom_user_fields')) {
            Schema::table('custom_user_fields', function (Blueprint $table) {
                if (!Schema::hasColumn('custom_user_fields', 'kyc_tier')) {
                    $table->unsignedTinyInteger('kyc_tier')->nullable()->index()->after('entity_type');
                }
            });
        }

        if (Schema::hasTable('reseller_settings')) {
            Schema::table('reseller_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('reseller_settings', 'kyc_enforcement_enabled')) {
                    $table->boolean('kyc_enforcement_enabled')->default(true);
                }
                if (!Schema::hasColumn('reseller_settings', 'kyc_capability_matrix')) {
                    $table->json('kyc_capability_matrix')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tenants')) {
            Schema::table('tenants', function (Blueprint $table) {
                if (Schema::hasColumn('tenants', 'kyc_verified_at')) {
                    $table->dropColumn('kyc_verified_at');
                }
                if (Schema::hasColumn('tenants', 'kyc_level')) {
                    $table->dropIndex(['kyc_level']);
                    $table->dropColumn('kyc_level');
                }
            });
        }

        if (Schema::hasTable('custom_user_fields')) {
            Schema::table('custom_user_fields', function (Blueprint $table) {
                if (Schema::hasColumn('custom_user_fields', 'kyc_tier')) {
                    $table->dropIndex(['kyc_tier']);
                    $table->dropColumn('kyc_tier');
                }
            });
        }

        if (Schema::hasTable('reseller_settings')) {
            Schema::table('reseller_settings', function (Blueprint $table) {
                if (Schema::hasColumn('reseller_settings', 'kyc_capability_matrix')) {
                    $table->dropColumn('kyc_capability_matrix');
                }
                if (Schema::hasColumn('reseller_settings', 'kyc_enforcement_enabled')) {
                    $table->dropColumn('kyc_enforcement_enabled');
                }
            });
        }
    }
};
