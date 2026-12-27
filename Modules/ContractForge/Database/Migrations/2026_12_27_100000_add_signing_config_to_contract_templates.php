<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contract_templates') && !Schema::hasColumn('contract_templates', 'signing_config')) {
            Schema::table('contract_templates', function (Blueprint $table): void {
                $table->json('signing_config')->nullable()->after('css_style');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('contract_templates') && Schema::hasColumn('contract_templates', 'signing_config')) {
            Schema::table('contract_templates', function (Blueprint $table): void {
                $table->dropColumn('signing_config');
            });
        }
    }
};
