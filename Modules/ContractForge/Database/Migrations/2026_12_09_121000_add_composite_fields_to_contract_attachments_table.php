<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('contract_attachments')) {
            return;
        }

        Schema::table('contract_attachments', function (Blueprint $table) {
            if (!Schema::hasColumn('contract_attachments', 'items')) {
                $table->json('items')->nullable()->after('content');
            }
            if (!Schema::hasColumn('contract_attachments', 'layout')) {
                $table->string('layout', 20)->default('stack')->after('align'); // stack | grid_2 | grid_3
            }
            if (!Schema::hasColumn('contract_attachments', 'display_mode')) {
                $table->string('display_mode', 20)->default('inline')->after('layout'); // inline | compact | new_page
            }
            if (!Schema::hasColumn('contract_attachments', 'show_box')) {
                $table->boolean('show_box')->default(false)->after('display_mode');
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('contract_attachments')) {
            return;
        }

        Schema::table('contract_attachments', function (Blueprint $table) {
            $cols = array_filter(['items', 'layout', 'display_mode', 'show_box'], fn ($c) => Schema::hasColumn('contract_attachments', $c));
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
