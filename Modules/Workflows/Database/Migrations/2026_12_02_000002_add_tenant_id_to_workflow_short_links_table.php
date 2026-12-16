<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // For servers that already had workflow_short_links before tenant_id existed.
    public function up(): void
    {
        if (! Schema::hasTable('workflow_short_links') || Schema::hasColumn('workflow_short_links', 'tenant_id')) {
            return;
        }

        Schema::table('workflow_short_links', function (Blueprint $table) {
            $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
        });
    }

    // No-op on purpose: dropping tenant_id here would also wipe it on servers where the create migration added it.
    public function down(): void
    {
    }
};
