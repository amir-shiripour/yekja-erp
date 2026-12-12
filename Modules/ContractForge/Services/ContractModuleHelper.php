<?php

namespace Modules\ContractForge\Services;

use App\Models\Module as ModuleModel;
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
    public static function getAvailableEntityTypes(): array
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
            'technician_onboarding'    => 'تکنسین فنی',
            default                    => 'قرارداد',
        };
    }

    /**
     * Entity types offered in the *rules* UI: available types plus any historic
     * type that already exists on a stored rule (so old rules stay editable).
     */
    public static function getRuleEntityTypes(): array
    {
        $types = self::getAvailableEntityTypes();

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
    public static function eventsByEntityType(): array
    {
        $events = [];

        foreach (array_keys(self::getRuleEntityTypes()) as $entityType) {
            $events[$entityType] = match ($entityType) {
                'user' => [
                    'created'   => 'هنگام ایجاد کاربر',
                    'scheduled' => 'ارزیابی زمان‌بندی‌شده (توسط گردش کار)',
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
}
