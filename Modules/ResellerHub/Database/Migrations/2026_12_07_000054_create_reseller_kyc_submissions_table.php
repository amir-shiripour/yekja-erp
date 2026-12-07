<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reseller_kyc_submissions')) {
            return;
        }

        Schema::create('reseller_kyc_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('reseller_id')->nullable()->constrained('resellers')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('tier');
            $table->string('status', 20)->default('pending');
            $table->json('payload')->nullable();
            $table->json('documents')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['tenant_id', 'tier', 'status'], 'rkc_tenant_tier_status_idx');
            $table->index(['reseller_id', 'status', 'created_at'], 'rkc_reseller_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_kyc_submissions');
    }
};
