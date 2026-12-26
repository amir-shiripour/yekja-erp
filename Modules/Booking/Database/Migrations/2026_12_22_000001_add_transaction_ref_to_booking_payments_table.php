<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('booking_payments') && !Schema::hasColumn('booking_payments', 'transaction_ref')) {
            Schema::table('booking_payments', function (Blueprint $table) {
                $table->string('transaction_ref', 191)->nullable()->after('gateway_ref');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('booking_payments') && Schema::hasColumn('booking_payments', 'transaction_ref')) {
            Schema::table('booking_payments', function (Blueprint $table) {
                $table->dropColumn('transaction_ref');
            });
        }
    }
};
