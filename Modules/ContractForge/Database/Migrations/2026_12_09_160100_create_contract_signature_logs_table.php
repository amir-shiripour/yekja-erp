<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contract_signature_logs')) {
            return;
        }

        Schema::create('contract_signature_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('contract_id')->index();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('event_type', 50)->index();
            $table->string('step_key', 32)->nullable();
            $table->string('status', 20)->default('success');
            $table->string('document_hash', 64)->nullable();
            $table->string('signature_path')->nullable();
            $table->string('signature_hash', 64)->nullable();
            $table->unsignedBigInteger('sms_message_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['contract_id', 'event_type'], 'csl_contract_event_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_signature_logs');
    }
};
