<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Text columns stay nullable: the default copy lives in the views, like the other portal_* texts.
    private array $columns = [
        'portal_value_enabled',
        'portal_value_title',
        'portal_value_text',
        'portal_value_items',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('reseller_settings')) {
            return;
        }

        Schema::table('reseller_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('reseller_settings', 'portal_value_enabled')) {
                $table->boolean('portal_value_enabled')->default(true);
            }
            if (!Schema::hasColumn('reseller_settings', 'portal_value_title')) {
                $table->string('portal_value_title', 255)->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'portal_value_text')) {
                $table->text('portal_value_text')->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'portal_value_items')) {
                $table->json('portal_value_items')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('reseller_settings')) {
            return;
        }

        Schema::table('reseller_settings', function (Blueprint $table) {
            foreach ($this->columns as $column) {
                if (Schema::hasColumn('reseller_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
