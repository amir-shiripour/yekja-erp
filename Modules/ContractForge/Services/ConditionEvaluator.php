<?php

namespace Modules\ContractForge\Services;

use Illuminate\Support\Facades\Log;
use Modules\ContractForge\Contracts\ContractConditionSource;

class ConditionEvaluator
{
    /**
     * Evaluate conditions against an entity.
     *
     * Conditions are evaluated "fail closed": unknown operators, unknown fields
     * and unresolvable values all evaluate to false instead of leaking truthy
     * results or touching arbitrary model methods.
     */
    public static function evaluate(?array $conditions, $entity): bool
    {
        if (empty($conditions)) {
            return true;
        }

        $operator = strtoupper((string) ($conditions['operator'] ?? 'AND')) === 'OR' ? 'OR' : 'AND';
        $rules = $conditions['rules'] ?? [];

        if (! is_array($rules) || $rules === []) {
            return true;
        }

        // Accept a single rule stored without the surrounding list.
        if (isset($rules['field']) || isset($rules['op'])) {
            $rules = [$rules];
        }

        $results = [];

        foreach ($rules as $rule) {
            if (! is_array($rule)) {
                continue;
            }

            if (isset($rule['operator']) || isset($rule['rules'])) {
                $results[] = self::evaluate($rule, $entity);
            } else {
                $results[] = self::evaluateSingleRule($rule, $entity);
            }
        }

        // No evaluable rule at all (corrupted configuration) must fail closed
        // instead of silently matching every entity.
        if ($results === []) {
            self::warn('condition set has no evaluable rule');

            return false;
        }

        if ($operator === 'OR') {
            return in_array(true, $results, true);
        }

        return ! in_array(false, $results, true);
    }

    /**
     * Evaluate a single condition rule.
     */
    protected static function evaluateSingleRule(array $rule, $entity): bool
    {
        $field = isset($rule['field']) ? trim((string) $rule['field']) : '';
        $op = isset($rule['op']) ? (string) $rule['op'] : 'equals';
        $targetValue = $rule['value'] ?? null;

        if ($field === '') {
            return false;
        }

        if (! in_array($op, ConditionFieldRegistry::OPERATORS, true)) {
            self::warn('unknown operator', $field);

            return false;
        }

        if (is_array($entity)) {
            $actualValue = $entity[$field] ?? null;

            return self::compare($actualValue, $op, $targetValue, $field);
        }

        if (! is_object($entity)) {
            return false;
        }

        $subject = ContractSubjectResolver::resolve($entity);

        if (! $subject) {
            self::warn('entity is not contractable', $field);

            return false;
        }

        $entityType = $subject->getContractEntityType();

        if (! ConditionFieldRegistry::isAllowed($entityType, $field)) {
            self::warn('field not allowed for ' . $entityType, $field);

            return false;
        }

        $actualValue = self::readValue($subject, $entity, $field);

        // Normalize installment/payment option comparison if target contains standard prefixes
        if ($field === 'installment_option_title' && is_string($targetValue)) {
            $prefixes = ['اقساطی - ', 'کارتخوان - ', 'کارت به کارت - '];
            foreach ($prefixes as $prefix) {
                if (str_starts_with($targetValue, $prefix)) {
                    $cleanTarget = mb_substr($targetValue, mb_strlen($prefix));
                    if ((string) $actualValue === $cleanTarget) {
                        $actualValue = $targetValue;
                        break;
                    }
                }
            }
        }

        return self::compare($actualValue, $op, $targetValue, $field);
    }

    /**
     * Read a whitelisted value from the subject (preferred) or the model.
     */
    protected static function readValue(object $subject, object $entity, string $field)
    {
        if ($subject instanceof ContractConditionSource) {
            $attributes = $subject->getConditionAttributes();

            return array_key_exists($field, $attributes) ? $attributes[$field] : null;
        }

        if (isset($entity->{$field})) {
            return $entity->{$field};
        }

        if (method_exists($entity, $field)) {
            return $entity->{$field}();
        }

        if (method_exists($entity, 'getContractTokens')) {
            $tokens = $entity->getContractTokens();

            if (array_key_exists($field, $tokens)) {
                return $tokens[$field];
            }
        }

        return null;
    }

    /**
     * Type-aware comparison.
     */
    protected static function compare($actualValue, string $op, $targetValue, string $field = ''): bool
    {
        if ($op === 'is_null') {
            return $actualValue === null || $actualValue === '' || $actualValue === [];
        }

        if ($op === 'is_not_null') {
            return ! ($actualValue === null || $actualValue === '' || $actualValue === []);
        }

        if ($op === 'equals') {
            return self::equals($actualValue, $targetValue);
        }

        if ($op === 'not_equals') {
            return ! self::equals($actualValue, $targetValue);
        }

        if ($op === 'in' || $op === 'not_in') {
            $matched = self::inList($actualValue, $targetValue);

            return $op === 'in' ? $matched : ! $matched;
        }

        if ($op === 'contains') {
            if (is_array($actualValue)) {
                return in_array((string) $targetValue, array_map('strval', $actualValue), true);
            }

            return str_contains((string) $actualValue, (string) $targetValue);
        }

        // Numeric comparisons only; anything non numeric fails closed.
        if (is_array($actualValue) || ! is_numeric($actualValue) || ! is_numeric($targetValue)) {
            return false;
        }

        $left = (float) $actualValue;
        $right = (float) $targetValue;

        return match ($op) {
            'gt'  => $left > $right,
            'gte' => $left >= $right,
            'lt'  => $left < $right,
            'lte' => $left <= $right,
            default => false,
        };
    }

    protected static function equals($actualValue, $targetValue): bool
    {
        if (is_array($actualValue)) {
            $needle = (string) $targetValue;

            foreach ($actualValue as $item) {
                if ((string) $item === $needle) {
                    return true;
                }
            }

            return false;
        }

        if (is_bool($actualValue)) {
            return self::toBool($targetValue) === $actualValue;
        }

        if (is_numeric($actualValue) && is_numeric($targetValue)) {
            return (float) $actualValue === (float) $targetValue;
        }

        return (string) $actualValue === (string) $targetValue;
    }

    protected static function inList($actualValue, $targetValue): bool
    {
        $list = is_array($targetValue)
            ? $targetValue
            : array_map('trim', explode(',', (string) $targetValue));

        $list = array_values(array_filter(array_map('strval', $list), static fn ($v) => $v !== ''));

        if ($list === []) {
            return false;
        }

        if (is_array($actualValue)) {
            return array_intersect(array_map('strval', $actualValue), $list) !== [];
        }

        return in_array((string) $actualValue, $list, true);
    }

    protected static function toBool($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
    }

    protected static function warn(string $reason, string $field = ''): void
    {
        try {
            Log::warning('[ContractForge] Condition rejected: ' . $reason, ['field' => $field]);
        } catch (\Throwable $e) {
            // logging must never break evaluation
        }
    }
}
