<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('custom_user_fields') && !Schema::hasColumn('custom_user_fields', 'reseller_id')) {
            Schema::table('custom_user_fields', function (Blueprint $table) {
                $table->unsignedBigInteger('reseller_id')->nullable()->index()->after('entity_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('custom_user_fields') && Schema::hasColumn('custom_user_fields', 'reseller_id')) {
            Schema::table('custom_user_fields', function (Blueprint $table) {
                $table->dropIndex(['reseller_id']);
                $table->dropColumn('reseller_id');
            });
        }
    }
};
