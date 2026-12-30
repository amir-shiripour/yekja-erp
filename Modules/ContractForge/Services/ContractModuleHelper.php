<?php

namespace Modules\ContractForge\Services;

use App\Models\Module as ModuleModel;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\ContractForge\App\Models\ContractRule;
use Modules\ContractForge\App\Models\ContractTemplate;
use Nwidart\Modules\Facades\Module;

class ContractModuleHelper
{
    /**
     * Check if a module is both installed and active in the system.
     */
    public static function isModuleActive(string $name): bool
    {
        if (! class_exists(Module::class) || ! Module::has($name) || ! Module::isEnabled($name)) {
            return false;
        }

        if (class_exists(ModuleModel::class)) {
            return ModuleModel::where('name', $name)
                ->where('active', true)
                ->where('installed', true)
                ->exists();
        }

        return true;
    }

    /**
     * Get available contractable entity types based on currently active modules.
     */
    public static function getAvailableEntityTypes(?User $user = null): array
    {
        $types = [];

        if (self::isModuleActive('Booking') && class_exists(\Modules\Booking\App\Models\TreatmentPlan::class)) {
            $types['treatment_plan'] = 'طرح درمان (نوبت‌دهی)';
        }

        if (self::isModuleActive('FieldService') && class_exists(\Modules\FieldService\App\Models\Technician::class)) {
            $types['field_service_technician'] = 'تکنسین فنی (خدمات در محل)';
        }

        // Users are core CRM records (always available): contracts can be issued
        // per user or per role, independent of any optional module.
        if (class_exists(\App\Models\User::class)) {
            $types['user'] = 'کاربر سیستم (بر اساس کاربر یا نقش)';
        }

        // Sub-accounts are a reseller concept: only a reseller (or platform
        // admin) may design/issue contracts for them.
        if (self::isPlatformAdmin($user) || self::ownResellerId($user) !== null) {
            $types['sub_account'] = 'زیرمجموعه نمایندگی';
        }

        return $types;
    }

    /**
     * Map a stored polymorphic class name to the entity-type key used by rules,
     * conditions and workflow filters (e.g. App\Models\User => "user").
     *
     * Kept as an explicit whitelist so an unknown/legacy class can never leak an
     * arbitrary string into filters or tokens.
     */
    public static function entityTypeKeyForModel(?string $modelClass): ?string
    {
        $map = [
            \App\Models\User::class                                      => 'user',
            \Modules\ResellerHub\App\Models\ResellerSubAccount::class   => 'sub_account',
            'Modules\\Booking\\App\\Models\\TreatmentPlan'               => 'treatment_plan',
            'Modules\\Booking\\Entities\\TreatmentPlan'                  => 'treatment_plan',
            'Modules\\FieldService\\App\\Models\\Technician'             => 'field_service_technician',
            'Modules\\FieldService\\Entities\\Technician'                => 'field_service_technician',
            'Modules\\FieldService\\Models\\Technician'                  => 'field_service_technician',
        ];

        $key = $map[(string) $modelClass] ?? null;

        return $key;
    }

    /**
     * Get human-readable label for a contractable entity type.
     */
    public static function getEntityTypeLabel(?string $entityType): string
    {
        $types = self::getAvailableEntityTypes();
        if ($entityType && isset($types[$entityType])) {
            return $types[$entityType];
        }

        return match ($entityType) {
            'treatment_plan'           => 'طرح درمان',
            'field_service_technician' => 'تکنسین فنی',
            'user'                     => 'کاربر سیستم',
            'sub_account'              => 'زیرمجموعه نمایندگی',
            'technician_onboarding'    => 'تکنسین فنی',
            default                    => 'قرارداد',
        };
    }

    /**
     * Entity types offered in the *rules* UI: available types plus any historic
     * type that already exists on a stored rule (so old rules stay editable).
     */
    public static function getRuleEntityTypes(?User $user = null): array
    {
        $types = self::getAvailableEntityTypes($user);

        try {
            $legacy = \Modules\ContractForge\App\Models\ContractRule::query()
                ->whereNotIn('entity_type', array_keys($types))
                ->distinct()
                ->pluck('entity_type')
                ->all();

            foreach ($legacy as $entityType) {
                if (! is_string($entityType) || $entityType === '') {
                    continue;
                }

                // Historic technician rules are hidden while the module is absent.
                if ($entityType === 'technician_onboarding' && ! self::isModuleActive('FieldService')) {
                    continue;
                }

                // Sub-account rules are reseller-only: never surface them to a
                // plain tenant user just because a rule row still exists.
                if ($entityType === 'sub_account'
                    && ! self::isPlatformAdmin($user)
                    && self::ownResellerId($user) === null) {
                    continue;
                }

                $types[$entityType] = self::getEntityTypeLabel($entityType) . ' (نسخه قدیمی)';
            }
        } catch (\Throwable $e) {
            // table not migrated yet
        }

        return $types;
    }

    /**
     * Trigger events per entity type (label map).
     *
     * @return array<string, array<string, string>>
     */
    public static function eventsByEntityType(?User $user = null): array
    {
        $events = [];

        foreach (array_keys(self::getRuleEntityTypes($user)) as $entityType) {
            $events[$entityType] = match ($entityType) {
                'user' => [
                    'created'   => 'هنگام ایجاد کاربر جدید',
                    'scheduled' => 'ارزیابی زمان‌بندی‌شده (توسط گردش کار)',
                ],
                'sub_account' => [
                    'created'        => 'هنگام ایجاد زیرمجموعه',
                    'status_changed' => 'هنگام تغییر وضعیت زیرمجموعه',
                ],
                default => [
                    'created'        => 'هنگام ایجاد موجودیت',
                    'status_changed' => 'هنگام تغییر وضعیت موجودیت',
                ],
            };
        }

        return $events;
    }

    /**
     * Entity types whose contracts are generated for the entity's own owner
     * (the contract is shown inside that person's profile).
     */
    public static function isSelfIssuedEntity(string $entityType): bool
    {
        return $entityType === 'user';
    }

    /**
     * Reseller owning the current user (resellers.user_id), if any.
     */
    public static function currentResellerId(?User $user = null): ?int
    {
        $user ??= auth()->user();

        if (! $user) {
            return null;
        }

        if (method_exists($user, 'reseller') && ($resellerId = $user->reseller?->id)) {
            return (int) $resellerId;
        }

        // A tenant user inherits the reseller of its own tenant, so templates
        // owned by that reseller remain usable inside the tenant.
        if ($user->tenant_id !== null) {
            $tenantResellerId = Tenant::query()->withoutGlobalScopes()
                ->whereKey($user->tenant_id)
                ->value('reseller_id');

            return $tenantResellerId !== null ? (int) $tenantResellerId : null;
        }

        return null;
    }

    /**
     * Reseller identity owned *directly* by this user (resellers.user_id).
     *
     * Unlike currentResellerId() this never inherits the reseller of the user's
     * tenant. Sub-account ownership must use this strict variant: a tenant user
     * whose tenant belongs to a reseller is NOT that reseller.
     */
    public static function ownResellerId(?User $user = null): ?int
    {
        $user ??= auth()->user();

        if (! $user || ! method_exists($user, 'reseller')) {
            return null;
        }

        try {
            $resellerId = $user->reseller?->id;
        } catch (\Throwable $e) {
            return null;
        }

        return $resellerId !== null ? (int) $resellerId : null;
    }

    public static function isPlatformAdmin(?User $user = null): bool
    {
        $user ??= auth()->user();

        if ($user === null || ! method_exists($user, 'hasRole')) {
            return false;
        }

        if ($user->hasRole('super-admin')) {
            return true;
        }

        // The `admin` role also exists inside each tenant. Only an admin without
        // a tenant is a platform admin; a tenant admin must never see other
        // tenants' contracts, templates, users or sub-accounts.
        return $user->hasRole('admin') && $user->tenant_id === null;
    }

    /**
     * Templates visible to a user: global + own reseller + own tenant.
     * Never exposes another reseller's or another tenant's templates.
     */
    public static function templateQueryForUser(?User $user = null, ?string $purpose = null): Builder
    {
        $user ??= auth()->user();
        $tenantId = $user?->tenant_id !== null
            ? (int) $user->tenant_id
            : app(\App\Tenancy\TenantManager::class)->getTenantId();
        $resellerId = self::currentResellerId($user);

        // Tenant context without an authenticated user still inherits the
        // tenant's reseller for template visibility.
        if ($resellerId === null && $tenantId !== null) {
            $tenantResellerId = Tenant::query()->withoutGlobalScopes()
                ->whereKey($tenantId)
                ->value('reseller_id');
            $resellerId = $tenantResellerId !== null ? (int) $tenantResellerId : null;
        }

        $query = ContractTemplate::withoutGlobalScopes();

        if ($purpose !== null) {
            $query->where('purpose', $purpose);
        }

        if (self::isPlatformAdmin($user)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($tenantId, $resellerId): void {
            $q->where(function (Builder $global): void {
                $global->whereNull('tenant_id')->whereNull('reseller_id');
            });

            if ($resellerId !== null) {
                $q->orWhere('reseller_id', $resellerId);
            }

            if ($tenantId !== null) {
                $q->orWhere('tenant_id', $tenantId);
            }
        });
    }

    /**
     * Auto rules that apply in the current tenant context.
     *
     * ContractRule is registered in TenancyModelRegistry, so its default
     * TenantScope hides global platform rules (tenant_id = null) as soon as a
     * tenant context is active. Auto issuance must use global rules plus the
     * current tenant's own rules; without a tenant context only global rules
     * apply.
     */
    public static function autoRuleQueryForCurrentContext(): Builder
    {
        $query = ContractRule::withoutGlobalScopes();
        $tenantId = app(\App\Tenancy\TenantManager::class)->getTenantId();

        if ($tenantId) {
            return $query->where(function (Builder $q) use ($tenantId): void {
                $q->whereNull('tenant_id')->orWhere('tenant_id', (int) $tenantId);
            });
        }

        return $query->whereNull('tenant_id');
    }

    /**
     * Whether a template may be used by an automatic rule in the current
     * context (global, tenant's reseller, or the current tenant).
     */
    public static function templateAllowedForAutoIssuance(ContractTemplate $template): bool
    {
        $tenantId = app(\App\Tenancy\TenantManager::class)->getTenantId();

        if (! $tenantId) {
            // Central/reseller context: platform and reseller templates keep
            // tenant_id = null; another tenant's template must stay hidden.
            return $template->tenant_id === null;
        }

        $tenant = Tenant::query()->withoutGlobalScopes()->find($tenantId);

        if (! $tenant) {
            return $template->tenant_id === null || (int) $template->tenant_id === (int) $tenantId;
        }

        return self::templateAccessibleToTenant($template, $tenant);
    }

    public static function canUseTemplate(ContractTemplate $template, ?User $user = null): bool
    {
        $user ??= auth()->user();

        if (! $user) {
            return false;
        }

        if (self::isPlatformAdmin($user)) {
            return true;
        }

        $tenantId = $user->tenant_id !== null ? (int) $user->tenant_id : null;
        $resellerId = self::currentResellerId($user);

        if ($template->tenant_id === null && $template->reseller_id === null) {
            return true;
        }

        if ($resellerId !== null && (int) $template->reseller_id === $resellerId) {
            return true;
        }

        return $tenantId !== null && (int) $template->tenant_id === $tenantId;
    }

    /**
     * A template is usable for a tenant when it is global, owned by the tenant's
     * reseller, or owned by that exact tenant.
     */
    public static function templateAccessibleToTenant(ContractTemplate $template, Tenant $tenant): bool
    {
        if ($template->tenant_id === null && $template->reseller_id === null) {
            return true;
        }

        if ($template->reseller_id !== null && (int) $template->reseller_id === (int) $tenant->reseller_id) {
            return true;
        }

        return $template->tenant_id !== null && (int) $template->tenant_id === (int) $tenant->id;
    }

    /**
     * Contracts visible to a user: own, own tenant, or (for a reseller) all
     * contracts of its sub-tenants. Never another reseller's tenants.
     */
    public static function contractQueryForUser(?User $user = null): Builder
    {
        $user ??= auth()->user();
        $query = \Modules\ContractForge\App\Models\Contract::withoutGlobalScopes();

        if (! $user) {
            return $query->whereRaw('1 = 0');
        }

        if (self::isPlatformAdmin($user)) {
            return $query;
        }

        $tenantId = $user->tenant_id !== null ? (int) $user->tenant_id : null;
        $resellerId = self::currentResellerId($user);
        $ownResellerId = self::ownResellerId($user);
        $linkedSubAccountIds = self::subAccountIdsForUser((int) $user->id);

        return $query->where(function (Builder $q) use ($user, $tenantId, $resellerId, $ownResellerId, $linkedSubAccountIds): void {
            $q->where('user_id', (int) $user->id);

            // Contracts issued for a sub-account must be visible inside that
            // sub-account's own workspace user, even when the contract was
            // issued before the tenant/user link existed (tenant_id = null).
            if ($linkedSubAccountIds !== []) {
                $q->orWhere(function (Builder $sub) use ($linkedSubAccountIds): void {
                    $sub->where('contractable_type', \Modules\ResellerHub\App\Models\ResellerSubAccount::class)
                        ->whereIn('contractable_id', $linkedSubAccountIds);
                });
            }

            if ($tenantId !== null) {
                $q->orWhere('tenant_id', $tenantId);
            }

            if ($resellerId !== null) {
                $tenantIds = Tenant::query()->withoutGlobalScopes()
                    ->where('reseller_id', $resellerId)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if ($tenantIds !== []) {
                    $q->orWhereIn('tenant_id', $tenantIds);
                }
            }

            // Sub-account contracts belong to the reseller that owns the
            // sub-account — even when the sub-account has no tenant yet. Only
            // the reseller account itself qualifies (never a tenant user that
            // merely inherits the reseller through its tenant).
            if ($ownResellerId !== null) {
                $subAccountIds = self::subAccountIdsForReseller($ownResellerId);

                if ($subAccountIds !== []) {
                    $q->orWhere(function (Builder $sub) use ($subAccountIds): void {
                        $sub->where('contractable_type', \Modules\ResellerHub\App\Models\ResellerSubAccount::class)
                            ->whereIn('contractable_id', $subAccountIds);
                    });
                }
            }
        });
    }

    /**
     * Ids of the sub-accounts linked to a workspace user (sub-account owner).
     *
     * @return array<int, int>
     */
    public static function subAccountIdsForUser(int $userId): array
    {
        if ($userId <= 0
            || ! class_exists(\Modules\ResellerHub\App\Models\ResellerSubAccount::class)) {
            return [];
        }

        try {
            return \Modules\ResellerHub\App\Models\ResellerSubAccount::query()
                ->withoutGlobalScopes()
                ->where('user_id', $userId)
                ->pluck('id')
                ->map(static fn ($id) => (int) $id)
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ids of the sub-accounts owned by a reseller (never another reseller's).
     *
     * @return array<int, int>
     */
    public static function subAccountIdsForReseller(int $resellerId): array
    {
        if ($resellerId <= 0
            || ! self::isModuleActive('ResellerHub')
            || ! class_exists(\Modules\ResellerHub\App\Models\ResellerSubAccount::class)) {
            return [];
        }

        try {
            return \Modules\ResellerHub\App\Models\ResellerSubAccount::query()
                ->withoutGlobalScopes()
                ->where('reseller_id', $resellerId)
                ->pluck('id')
                ->map(static fn ($id) => (int) $id)
                ->all();
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Resolve a contract entity with explicit tenant/reseller authorization.
     * Returns null (never throws) so callers can show a safe error.
     */
    public static function resolveEntityForUser(string $type, int $id, ?User $user = null): ?Model
    {
        $user ??= auth()->user();

        if (! $user) {
            return null;
        }

        $modelClass = match ($type) {
            'user' => User::class,
            'treatment_plan' => self::isModuleActive('Booking') && class_exists(\Modules\Booking\App\Models\TreatmentPlan::class)
                ? \Modules\Booking\App\Models\TreatmentPlan::class
                : null,
            'field_service_technician' => self::isModuleActive('FieldService') && class_exists(\Modules\FieldService\App\Models\Technician::class)
                ? \Modules\FieldService\App\Models\Technician::class
                : null,
            'sub_account' => self::isModuleActive('ResellerHub') && class_exists(\Modules\ResellerHub\App\Models\ResellerSubAccount::class)
                ? \Modules\ResellerHub\App\Models\ResellerSubAccount::class
                : null,
            default => null,
        };

        if (! $modelClass) {
            return null;
        }

        /** @var Model|null $entity */
        $entity = $modelClass::query()->withoutGlobalScopes()->find($id);

        if (! $entity) {
            return null;
        }

        if (self::isPlatformAdmin($user)) {
            return $entity;
        }

        // Sub-accounts are owned by exactly one reseller. The check is strict on
        // purpose: no tenant fallback, no "same company name" heuristics. A
        // reseller can only ever issue a contract for its own sub-accounts.
        if ($type === 'sub_account') {
            // Strictly the reseller that owns this user account, never a
            // reseller inherited from the user's tenant.
            $resellerId = self::ownResellerId($user);

            if ($resellerId === null) {
                return null;
            }

            return (int) ($entity->reseller_id ?? 0) === $resellerId ? $entity : null;
        }

        $entityTenantId = isset($entity->tenant_id) ? (int) $entity->tenant_id : null;

        if ($type === 'user' && (int) $entity->id === (int) $user->id) {
            return $entity;
        }

        if ($entityTenantId === null) {
            return null;
        }

        if ($user->tenant_id !== null && (int) $user->tenant_id === $entityTenantId) {
            return $entity;
        }

        $resellerId = self::currentResellerId($user);
        if ($resellerId !== null) {
            $tenant = Tenant::query()->withoutGlobalScopes()->find($entityTenantId);

            if ($tenant && (int) $tenant->reseller_id === $resellerId) {
                return $entity;
            }
        }

        return null;
    }
}
