<?php

declare(strict_types=1);

use App\Tenancy\TenancyModelRegistry;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables that must have tenant_id + index.
     *
     * @var array<int, string>
     */
    protected array $explicitTables = [
        'appointments',
        'booking_service_providers',
        'booking_availability_rules',
        'booking_availability_exceptions',
        'booking_services',
        'booking_categories',
        'booking_audit_logs',
        'booking_settings',
        'booking_payments',
        'booking_day_locks',
        'booking_slot_locks',
        'sms_settings',
        'settings',
        'clients',
        'client_statuses',
        'workflows',
    ];

    /**
     * Global unique constraints to convert into composite (tenant_id, ...) unique indexes.
     *
     * @var array<string, array{old: string, columns: array<int, string>, new: string}>
     */
    protected array $compositeUniques = [
        'booking_availability_rules' => [
            'old' => 'booking_availability_rules_scope_unique',
            'columns' => ['tenant_id', 'scope_type', 'scope_id', 'weekday'],
            'new' => 'booking_availability_rules_tenant_scope_unique',
        ],
        'booking_availability_exceptions' => [
            'old' => 'booking_availability_exceptions_scope_unique',
            'columns' => ['tenant_id', 'scope_type', 'scope_id', 'local_date'],
            'new' => 'booking_availability_exceptions_tenant_scope_unique',
        ],
        'booking_settings' => [
            'old' => 'booking_settings_key_unique',
            'columns' => ['tenant_id', 'key'],
            'new' => 'booking_settings_tenant_key_unique',
        ],
        'booking_services' => [
            'old' => 'booking_services_slug_unique',
            'columns' => ['tenant_id', 'slug'],
            'new' => 'booking_services_tenant_slug_unique',
        ],
        'booking_categories' => [
            'old' => 'booking_categories_slug_unique',
            'columns' => ['tenant_id', 'slug'],
            'new' => 'booking_categories_tenant_slug_unique',
        ],
        'booking_day_locks' => [
            'old' => 'booking_day_lock_unique',
            'columns' => ['tenant_id', 'service_id', 'provider_user_id', 'local_date'],
            'new' => 'booking_day_lock_tenant_unique',
        ],
        'booking_slot_locks' => [
            'old' => 'booking_slot_lock_unique',
            'columns' => ['tenant_id', 'service_id', 'provider_user_id', 'start_at_utc', 'end_at_utc'],
            'new' => 'booking_slot_lock_tenant_unique',
        ],
        'clients' => [
            'old' => 'clients_username_unique',
            'columns' => ['tenant_id', 'username'],
            'new' => 'clients_tenant_username_unique',
        ],
        'client_statuses' => [
            'old' => 'client_statuses_key_unique',
            'columns' => ['tenant_id', 'key'],
            'new' => 'client_statuses_tenant_key_unique',
        ],
        'workflows' => [
            'old' => 'workflows_key_unique',
            'columns' => ['tenant_id', 'key'],
            'new' => 'workflows_tenant_key_unique',
        ],
    ];

    public function up(): void
    {
        // Part A: Ensure tenant_id + index exists on all registered & explicit tenant tables
        $tables = $this->explicitTables;
        if (class_exists(TenancyModelRegistry::class)) {
            foreach (TenancyModelRegistry::defaultModels() as $modelClass) {
                try {
                    if (class_exists($modelClass) && is_subclass_of($modelClass, \Illuminate\Database\Eloquent\Model::class)) {
                        $tables[] = (new $modelClass())->getTable();
                    }
                } catch (Throwable) {
                }
            }
        }
        $tables = array_values(array_unique(array_filter($tables)));

        foreach ($tables as $tableName) {
            if (!Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) use ($tableName) {
                $col = $table->unsignedBigInteger('tenant_id')->nullable();
                if (Schema::hasColumn($tableName, 'id')) {
                    $col->after('id');
                }
                $col->index();
            });
        }

        // Part B: Convert colliding global UNIQUE indexes to composite (tenant_id, ...) unique indexes
        foreach ($this->compositeUniques as $tableName => $spec) {
            if (!Schema::hasTable($tableName) || !Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            $allColumnsExist = true;
            foreach ($spec['columns'] as $col) {
                if (!Schema::hasColumn($tableName, $col)) {
                    $allColumnsExist = false;
                    break;
                }
            }
            if (!$allColumnsExist) {
                continue;
            }

            if ($this->indexExists($tableName, $spec['old'])) {
                try {
                    Schema::table($tableName, function (Blueprint $table) use ($spec) {
                        $table->dropUnique($spec['old']);
                    });
                } catch (Throwable) {
                }
            }

            if (!$this->indexExists($tableName, $spec['new'])) {
                try {
                    Schema::table($tableName, function (Blueprint $table) use ($spec) {
                        $table->unique($spec['columns'], $spec['new']);
                    });
                } catch (Throwable) {
                }
            }
        }

        // Part C: Ensure admin role has notifications.view permission
        try {
            if (Schema::hasTable('roles') && Schema::hasTable('permissions') && Schema::hasTable('role_has_permissions')) {
                $permissionModel = config('permission.models.permission', \Spatie\Permission\Models\Permission::class);
                $roleModel = config('permission.models.role', \Spatie\Permission\Models\Role::class);

                $perm = $permissionModel::where('name', 'notifications.view')->first();
                if ($perm) {
                    $adminRoles = $roleModel::where('name', 'admin')->get();
                    foreach ($adminRoles as $adminRole) {
                        if (!$adminRole->hasPermissionTo($perm)) {
                            $adminRole->givePermissionTo($perm);
                        }
                    }
                    app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
                }
            }
        } catch (Throwable) {
        }
    }

    public function down(): void
    {
        // Intentionally non-destructive: keeps tenant_id columns and composite unique indexes safe
    }

    protected function indexExists(string $tableName, string $indexName): bool
    {
        try {
            $driver = DB::getDriverName();
            if ($driver === 'sqlite') {
                $rows = DB::select("PRAGMA index_list('{$tableName}')");
                foreach ($rows as $row) {
                    if (($row->name ?? null) === $indexName) {
                        return true;
                    }
                }
                return false;
            }

            $rows = DB::select("SHOW INDEX FROM `{$tableName}` WHERE Key_name = ?", [$indexName]);
            return !empty($rows);
        } catch (Throwable) {
            return false;
        }
    }
};
