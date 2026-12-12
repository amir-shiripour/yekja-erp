<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('contract_signature_otps')) {
            return;
        }

        Schema::create('contract_signature_otps', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->unsignedBigInteger('contract_id')->index();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('phone', 20)->index();
            $table->string('code_hash', 64);
            $table->string('document_hash', 64);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->unsignedTinyInteger('max_attempts')->default(5);
            $table->unsignedBigInteger('sms_message_id')->nullable()->index();
            $table->timestamp('expires_at');
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('invalidated_at')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();

            $table->index(['contract_id', 'user_id', 'verified_at'], 'cso_contract_user_verified_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contract_signature_otps');
    }
};
