<?php

namespace Modules\ContractForge\Services;

use App\Models\User;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\Contracts\ContractableEntity;
use Modules\ContractForge\Services\Subjects\UserContractSubject;

/**
 * Resolves any model instance (or stored contract) to a ContractableEntity.
 *
 * This keeps the polymorphic contract records pointing at the *real* model
 * class (so App\Models\User contracts show up in that user's profile), while
 * tokens / titles / client ids are produced by dedicated adapters.
 */
class ContractSubjectResolver
{
    /**
     * Historic contractable_type values that no longer exist as classes.
     *
     * @var array<string, string>
     */
    protected const LEGACY_TYPES = [
        'Modules\\Booking\\Entities\\TreatmentPlan'   => 'Modules\\Booking\\App\\Models\\TreatmentPlan',
        'Modules\\FieldService\\Entities\\Technician' => 'Modules\\FieldService\\App\\Models\\Technician',
        'Modules\\FieldService\\Models\\Technician'   => 'Modules\\FieldService\\App\\Models\\Technician',
    ];

    public static function resolve(object $entity): ?ContractableEntity
    {
        if ($entity instanceof ContractableEntity) {
            return $entity;
        }

        if ($entity instanceof User) {
            return new UserContractSubject($entity);
        }

        return null;
    }

    public static function supports(object $entity): bool
    {
        return self::resolve($entity) !== null;
    }

    /**
     * Resolve the contractable model of a stored contract, tolerating historic
     * class names that were renamed or moved between modules.
     */
    public static function forContract(Contract $contract): ?object
    {
        $type = (string) $contract->contractable_type;
        $id = (int) $contract->contractable_id;

        if ($id <= 0 || $type === '') {
            return null;
        }

        if (class_exists($type)) {
            try {
                $entity = $type::query()->find($id);
                if ($entity) {
                    return $entity;
                }
            } catch (\Throwable $e) {
                // fall through to legacy mapping
            }
        }

        $legacy = self::LEGACY_TYPES[$type] ?? null;

        if ($legacy && class_exists($legacy)) {
            try {
                return $legacy::query()->find($id);
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    public static function forContractSafe(Contract $contract): ?object
    {
        try {
            return self::forContract($contract);
        } catch (\Throwable $e) {
            return null;
        }
    }
}
