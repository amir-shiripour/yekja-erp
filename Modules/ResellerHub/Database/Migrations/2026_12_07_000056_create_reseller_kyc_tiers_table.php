<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reseller_kyc_tiers')) {
            return;
        }

        Schema::create('reseller_kyc_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reseller_id')->nullable()->constrained('resellers')->cascadeOnDelete();
            $table->unsignedTinyInteger('level');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('color', 20)->default('indigo');
            $table->boolean('requires_manual_review')->default(true);
            $table->json('unlocked_capabilities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['reseller_id', 'level'], 'rkyc_tiers_reseller_level_unique');
            $table->index(['reseller_id', 'is_active', 'level'], 'rkyc_tiers_active_level_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_kyc_tiers');
    }
};
