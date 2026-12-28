<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A dedicated cache table for security-sensitive ephemeral state (impersonation
 * tickets, SSO login/return tokens).
 *
 * The default application cache is flushed by `cache:clear` / Cache::flush()
 * during theme activation, settings edits and similar operations. Storing
 * impersonation state there made a theme change instantly invalidate the
 * server-side impersonation record, kicking the operator out to /login.
 * Keeping auth state in its own store/table isolates it from such flushes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('auth_state_cache')) {
            return;
        }

        Schema::create('auth_state_cache', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration');
            $table->index('expiration');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auth_state_cache');
    }
};
