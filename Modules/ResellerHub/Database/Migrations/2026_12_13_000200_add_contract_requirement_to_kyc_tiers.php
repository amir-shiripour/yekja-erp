<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A KYC stage may require the tenant to sign a ContractForge contract before
 * the stage can be approved. No FK is used so ResellerHub keeps working when
 * ContractForge is disabled.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reseller_kyc_tiers') && ! Schema::hasColumn('reseller_kyc_tiers', 'required_contract_template_id')) {
            Schema::table('reseller_kyc_tiers', function (Blueprint $table): void {
                $table->unsignedBigInteger('required_contract_template_id')->nullable()->after('requires_manual_review');
            });
        }

        if (Schema::hasTable('reseller_kyc_submissions') && ! Schema::hasColumn('reseller_kyc_submissions', 'contract_id')) {
            Schema::table('reseller_kyc_submissions', function (Blueprint $table): void {
                $table->unsignedBigInteger('contract_id')->nullable()->after('tier');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('reseller_kyc_submissions') && Schema::hasColumn('reseller_kyc_submissions', 'contract_id')) {
            Schema::table('reseller_kyc_submissions', function (Blueprint $table): void {
                $table->dropColumn('contract_id');
            });
        }

        if (Schema::hasTable('reseller_kyc_tiers') && Schema::hasColumn('reseller_kyc_tiers', 'required_contract_template_id')) {
            Schema::table('reseller_kyc_tiers', function (Blueprint $table): void {
                $table->dropColumn('required_contract_template_id');
            });
        }
    }
};
