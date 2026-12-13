<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * KYC mutations now require `resellerhub.manage`. Older installations often
 * have roles that were created before this separation and only carry `view`.
 * Grant manage to the roles that are meant to be reviewers, without touching
 * deliberately view-only roles (support / billing).
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            $guard = config('auth.defaults.guard', 'web');
            Permission::firstOrCreate(['name' => 'resellerhub.manage', 'guard_name' => $guard]);

            foreach (['super-admin', 'admin', 'reseller', 'reseller-owner'] as $name) {
                $role = Role::where('name', $name)->where('guard_name', $guard)->first()
                    ?? Role::where('name', $name)->first();

                if ($role) {
                    $role->givePermissionTo('resellerhub.manage');
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
            Log::warning('[ResellerHub] manage permission upgrade skipped: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Deliberately not revoked: an operator may have relied on the upgrade.
    }
};
