<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Modules\Workflows\Support\WorkflowModuleRegistry;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $guard = config('auth.defaults.guard', 'web');
        $permissions = [];

        foreach (WorkflowModuleRegistry::pagePermissions() as $name) {
            $permissions[] = Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => $guard,
            ]);
        }

        if (Schema::hasTable('roles')) {
            foreach (['super-admin', 'admin'] as $roleName) {
                $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => $guard]);
                $role->givePermissionTo(collect($permissions)->pluck('name')->all());
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $guard = config('auth.defaults.guard', 'web');

        foreach (WorkflowModuleRegistry::pagePermissions() as $name) {
            $permission = Permission::where('name', $name)->where('guard_name', $guard)->first();
            if ($permission) {
                $permission->roles()->detach();
                $permission->delete();
            }
        }

        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
