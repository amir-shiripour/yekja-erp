<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reseller_settings')) {
            return;
        }

        Schema::table('reseller_settings', function (Blueprint $table) {
            if (!Schema::hasColumn('reseller_settings', 'landing_primary_color')) {
                $table->string('landing_primary_color', 20)->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_hero_badge')) {
                $table->string('landing_hero_badge', 150)->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_hero_title')) {
                $table->string('landing_hero_title', 255)->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_hero_subtitle')) {
                $table->text('landing_hero_subtitle')->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_about_title')) {
                $table->string('landing_about_title', 255)->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_about_text')) {
                $table->text('landing_about_text')->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_features')) {
                $table->json('landing_features')->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_stats')) {
                $table->json('landing_stats')->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_faq_items')) {
                $table->json('landing_faq_items')->nullable();
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_show_booking')) {
                $table->boolean('landing_show_booking')->default(true);
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_show_features')) {
                $table->boolean('landing_show_features')->default(true);
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_show_about')) {
                $table->boolean('landing_show_about')->default(true);
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_show_stats')) {
                $table->boolean('landing_show_stats')->default(true);
            }
            if (!Schema::hasColumn('reseller_settings', 'landing_show_faq')) {
                $table->boolean('landing_show_faq')->default(true);
            }
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('reseller_settings')) {
            return;
        }

        Schema::table('reseller_settings', function (Blueprint $table) {
            $columns = [
                'landing_primary_color',
                'landing_hero_badge',
                'landing_hero_title',
                'landing_hero_subtitle',
                'landing_about_title',
                'landing_about_text',
                'landing_features',
                'landing_stats',
                'landing_faq_items',
                'landing_show_booking',
                'landing_show_features',
                'landing_show_about',
                'landing_show_stats',
                'landing_show_faq',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('reseller_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
