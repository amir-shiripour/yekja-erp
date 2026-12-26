<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data repair for the workspace/platform identity boundary.
 *
 * Legacy portal flows could bind a platform operator (super-admin / reseller)
 * to a tenant workspace and give them tenant roles such as "admin". The
 * runtime authorization layer now fails closed on such rows; this migration
 * repairs existing data while preserving every workspace, invoice, order and
 * tenant module.
 *
 * Rules:
 *  - A tenant-bound super-admin is a platform operator that was corrupted:
 *    move it back to the platform side (tenant_id = null), keep its
 *    platform-only roles, and remove tenant-scoped non-platform roles.
 *  - Any other tenant-bound account carrying a platform-only role keeps its
 *    workspace membership, but the platform-only roles are detached.
 *  - Sub-account links (reseller_sub_accounts.user_id) and invoice buyer ids
 *    (meta.buyer_user_id) that point at platform staff are detached.
 *
 * Safe and idempotent to run more than once.
 */
return new class extends Migration
{
    private const PLATFORM_ONLY_ROLES = [
        'super-admin',
        'reseller',
        'reseller-owner',
        'reseller-billing',
        'reseller-support',
        'reseller-super-admin',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('users')
            || !Schema::hasTable('roles')
            || !Schema::hasTable('model_has_roles')) {
            return;
        }

        $userMorphTypes = array_values(array_unique(array_filter([
            User::class,
            (new User())->getMorphClass(),
        ])));

        $roles = DB::table('roles')->get(['id', 'name']);
        $roleNamesById = [];
        $platformRoleIds = [];

        foreach ($roles as $role) {
            $roleNamesById[(int) $role->id] = (string) $role->name;

            if (in_array((string) $role->name, self::PLATFORM_ONLY_ROLES, true)) {
                $platformRoleIds[] = (int) $role->id;
            }
        }

        if ($platformRoleIds === []) {
            return;
        }

        $assignments = DB::table('model_has_roles')
            ->whereIn('model_type', $userMorphTypes)
            ->get(['role_id', 'model_id']);

        $rolesByUserId = [];
        $assignmentRowsByUserId = [];

        foreach ($assignments as $assignment) {
            $userId = (int) $assignment->model_id;
            $roleId = (int) $assignment->role_id;

            if ($userId <= 0) {
                continue;
            }

            $rolesByUserId[$userId][] = $roleNamesById[$roleId] ?? null;
            $assignmentRowsByUserId[$userId][] = $roleId;
        }

        $tenantBoundUsers = DB::table('users')
            ->whereNotNull('tenant_id')
            ->get(['id', 'tenant_id']);

        foreach ($tenantBoundUsers as $user) {
            $userId = (int) $user->id;
            $userRoleNames = array_values(array_filter($rolesByUserId[$userId] ?? []));
            $platformRolesOnUser = array_values(array_intersect($userRoleNames, self::PLATFORM_ONLY_ROLES));

            if ($platformRolesOnUser === []) {
                continue;
            }

            if (in_array('super-admin', $userRoleNames, true)) {
                // Corrupted platform super-admin: return it to the platform
                // side and drop tenant-scoped roles such as "admin".
                DB::table('users')->where('id', $userId)->update([
                    'tenant_id' => null,
                    'updated_at' => now(),
                ]);

                $roleIdsToDetach = array_values(array_filter(
                    $assignmentRowsByUserId[$userId] ?? [],
                    static fn (int $roleId): bool => !in_array($roleId, $platformRoleIds, true)
                ));

                if ($roleIdsToDetach !== []) {
                    DB::table('model_has_roles')
                        ->whereIn('model_type', $userMorphTypes)
                        ->where('model_id', $userId)
                        ->whereIn('role_id', $roleIdsToDetach)
                        ->delete();
                }
            } else {
                // A tenant member must not carry a platform-only role.
                DB::table('model_has_roles')
                    ->whereIn('model_type', $userMorphTypes)
                    ->where('model_id', $userId)
                    ->whereIn('role_id', $platformRoleIds)
                    ->delete();
            }
        }

        // Platform staff after repair: unbound accounts with a platform-only
        // role, plus every reseller owner account.
        $platformStaffIds = DB::table('users')
            ->join('model_has_roles', function ($join) use ($userMorphTypes): void {
                $join->on('model_has_roles.model_id', '=', 'users.id')
                    ->whereIn('model_has_roles.model_type', $userMorphTypes);
            })
            ->whereNull('users.tenant_id')
            ->whereIn('model_has_roles.role_id', $platformRoleIds)
            ->pluck('users.id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        if (Schema::hasTable('resellers') && Schema::hasColumn('resellers', 'user_id')) {
            $resellerUserIds = DB::table('resellers')
                ->whereNotNull('user_id')
                ->pluck('user_id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $platformStaffIds = array_merge($platformStaffIds, $resellerUserIds);
        }

        $platformStaffIds = array_values(array_unique(array_filter($platformStaffIds)));

        if ($platformStaffIds === []) {
            $this->forgetPermissionCache();

            return;
        }

        // Detach sub-account account links that pointed at platform staff.
        foreach (['reseller_sub_accounts', 'sub_accounts'] as $subAccountTable) {
            if (Schema::hasTable($subAccountTable) && Schema::hasColumn($subAccountTable, 'user_id')) {
                $updates = ['user_id' => null];

                if (Schema::hasColumn($subAccountTable, 'updated_at')) {
                    $updates['updated_at'] = now();
                }

                DB::table($subAccountTable)
                    ->whereIn('user_id', $platformStaffIds)
                    ->update($updates);
            }
        }

        // Clear buyer_user_id in invoice metadata where it points at a
        // platform staff account. The invoice, order and workspace stay.
        if (Schema::hasTable('reseller_invoices') && Schema::hasColumn('reseller_invoices', 'meta')) {
            DB::table('reseller_invoices')
                ->select(['id', 'meta'])
                ->orderBy('id')
                ->chunkById(100, function ($invoices) use ($platformStaffIds): void {
                    foreach ($invoices as $invoice) {
                        $meta = is_string($invoice->meta)
                            ? json_decode($invoice->meta, true)
                            : [];

                        if (!is_array($meta) || !isset($meta['buyer_user_id'])) {
                            continue;
                        }

                        if (!in_array((int) $meta['buyer_user_id'], $platformStaffIds, true)) {
                            continue;
                        }

                        unset($meta['buyer_user_id']);

                        DB::table('reseller_invoices')
                            ->where('id', $invoice->id)
                            ->update(['meta' => json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
                    }
                });
        }

        $this->forgetPermissionCache();
    }

    public function down(): void
    {
        // Data repair is intentionally irreversible: never re-corrupt accounts.
    }

    private function forgetPermissionCache(): void
    {
        try {
            if (class_exists(\Spatie\Permission\PermissionRegistrar::class)) {
                app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
            }
        } catch (\Throwable) {
            // Cache flush is best-effort; the migration itself is authoritative.
        }
    }
};
