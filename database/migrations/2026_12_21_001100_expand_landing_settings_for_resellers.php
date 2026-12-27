<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Structural landing settings: hero, section copy, comparison, steps,
     * final CTA, sticky CTA, SEO and contact meta for reseller subdomains.
     */
    public function up(): void
    {
        if (!Schema::hasTable('reseller_settings')) {
            return;
        }

        Schema::table('reseller_settings', function (Blueprint $table) {
            $stringColumns = [
                'landing_container_width' => 20,
                'landing_hero_layout' => 20,
                'landing_hero_cta_label' => 80,
                'landing_hero_login_label' => 80,
                'landing_hero_visual_title' => 150,
                'landing_comparison_before_title' => 120,
                'landing_comparison_after_title' => 120,
                'landing_cta_primary_label' => 80,
                'landing_cta_secondary_label' => 80,
                'landing_cta_tone' => 20,
                'landing_sticky_cta_label' => 120,
                'landing_meta_description' => 500,
                'landing_og_title' => 255,
                'landing_og_description' => 500,
                'landing_contact_hours' => 120,
            ];

            foreach ($stringColumns as $column => $length) {
                if (!Schema::hasColumn('reseller_settings', $column)) {
                    $table->string($column, $length)->nullable();
                }
            }

            foreach (['landing_hero_trust_badges', 'landing_hero_visual_items', 'landing_section_intros', 'landing_comparison_rows', 'landing_steps'] as $column) {
                if (!Schema::hasColumn('reseller_settings', $column)) {
                    $table->json($column)->nullable();
                }
            }

            $booleanColumns = [
                'landing_hero_visual_enabled',
                'landing_show_comparison',
                'landing_show_steps',
                'landing_show_cta',
                'landing_show_sticky_cta',
            ];

            foreach ($booleanColumns as $column) {
                if (!Schema::hasColumn('reseller_settings', $column)) {
                    $table->boolean($column)->default(true);
                }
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
                'landing_container_width',
                'landing_hero_layout',
                'landing_hero_cta_label',
                'landing_hero_login_label',
                'landing_hero_trust_badges',
                'landing_hero_visual_enabled',
                'landing_hero_visual_title',
                'landing_hero_visual_items',
                'landing_section_intros',
                'landing_show_comparison',
                'landing_comparison_before_title',
                'landing_comparison_after_title',
                'landing_comparison_rows',
                'landing_show_steps',
                'landing_steps',
                'landing_show_cta',
                'landing_cta_primary_label',
                'landing_cta_secondary_label',
                'landing_cta_tone',
                'landing_show_sticky_cta',
                'landing_sticky_cta_label',
                'landing_meta_description',
                'landing_og_title',
                'landing_og_description',
                'landing_contact_hours',
            ];

            foreach ($columns as $column) {
                if (Schema::hasColumn('reseller_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
