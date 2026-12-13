<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Contract templates need a product purpose (KYC vs general) and an optional
 * reseller owner so a reseller can keep its own templates without exposing
 * them to other resellers.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contract_templates')) {
            if (! Schema::hasColumn('contract_templates', 'purpose')) {
                Schema::table('contract_templates', function (Blueprint $table): void {
                    $table->string('purpose', 30)->default('general')->index();
                });
            }

            if (! Schema::hasColumn('contract_templates', 'reseller_id')) {
                Schema::table('contract_templates', function (Blueprint $table): void {
                    $table->unsignedBigInteger('reseller_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contract_templates')) {
            if (Schema::hasColumn('contract_templates', 'reseller_id')) {
                Schema::table('contract_templates', function (Blueprint $table): void {
                    $table->dropColumn('reseller_id');
                });
            }

            if (Schema::hasColumn('contract_templates', 'purpose')) {
                Schema::table('contract_templates', function (Blueprint $table): void {
                    $table->dropColumn('purpose');
                });
            }
        }
    }
};
