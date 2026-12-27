<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clients')) {
            return;
        }

        $indexNames = collect(Schema::getIndexes('clients'))->pluck('name');
        if ($indexNames->contains('clients_tenant_phone_unique')) {
            return;
        }

        Schema::table('clients', function (Blueprint $table) {
            $table->unique(['tenant_id', 'phone'], 'clients_tenant_phone_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('clients')) {
            return;
        }

        $indexNames = collect(Schema::getIndexes('clients'))->pluck('name');
        if (! $indexNames->contains('clients_tenant_phone_unique')) {
            return;
        }

        Schema::table('clients', function (Blueprint $table) {
            $table->dropUnique('clients_tenant_phone_unique');
        });
    }
};
