<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * KYC stages can require a ContractForge contract. Tenant admins must be able
 * to view and sign that contract, and resellers must be able to manage the
 * KYC contract templates. Older installations created the ContractForge
 * permissions after the admin/reseller roles were seeded, so those roles were
 * missing the permissions and the KYC contract flow returned 403.
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            $guard = config('auth.defaults.guard', 'web');

            $permissions = ['contractforge.view', 'contractforge.manage'];
            foreach ($permissions as $permission) {
                Permission::firstOrCreate(['name' => $permission, 'guard_name' => $guard]);
            }

            foreach (['super-admin', 'admin', 'reseller', 'reseller-owner'] as $name) {
                $role = Role::where('name', $name)->where('guard_name', $guard)->first()
                    ?? Role::where('name', $name)->first();

                if ($role) {
                    $role->givePermissionTo($permissions);
                }
            }

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        } catch (\Throwable $e) {
            Log::warning('[ResellerHub] contractforge permission upgrade skipped: ' . $e->getMessage());
        }
    }

    public function down(): void
    {
        // Deliberately not revoked: KYC contract flow depends on these permissions.
    }
};
