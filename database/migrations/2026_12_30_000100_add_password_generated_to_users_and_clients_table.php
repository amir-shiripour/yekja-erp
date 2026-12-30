<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'password_generated')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('password_generated')->default(false)->after('password');
            });
        }

        if (! Schema::hasColumn('clients', 'password_generated')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->boolean('password_generated')->default(false)->after('password');
            });
        }

        // Mobile OTP sign-up creates the account with a placeholder e-mail and a
        // random password the user never saw, so they must be allowed to set
        // their own password without knowing the generated one.
        DB::table('users')
            ->where('email', 'like', '%@users.local')
            ->update(['password_generated' => true]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'password_generated')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('password_generated');
            });
        }

        if (Schema::hasColumn('clients', 'password_generated')) {
            Schema::table('clients', function (Blueprint $table) {
                $table->dropColumn('password_generated');
            });
        }
    }
};
