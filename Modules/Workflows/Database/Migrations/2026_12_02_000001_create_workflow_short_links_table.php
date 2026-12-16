<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('workflow_short_links')) {
            return;
        }

        Schema::create('workflow_short_links', function (Blueprint $table) {
            $table->id();
            // Note: MySQL does not support column positioning (AFTER) inside
            // CREATE TABLE; the column is simply appended in the definition.
            $table->unsignedBigInteger('tenant_id')->nullable()->index();
            $table->string('code', 16)->unique();
            $table->text('target_url');
            $table->string('target_hash', 64)->index();
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenants')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_short_links');
    }
};
