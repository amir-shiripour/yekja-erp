<?php

declare(strict_types=1);

namespace Modules\Workflows\Support;

use Modules\Workflows\Entities\WorkflowTrigger;

/**
 * Human readable labels for workflow triggers (used by the module panel and
 * the workflows index).
 */
class WorkflowTriggerFormatter
{
    /**
     * @var array<string, string>
     */
    protected static array $labels = [
        WorkflowTrigger::TYPE_EVENT => 'رویداد',
        WorkflowTrigger::TYPE_SCHEDULE => 'زمان‌بندی',
        WorkflowTrigger::TYPE_CONTRACT_SCHEDULE => 'زمان‌بندی قرارداد',
        WorkflowTrigger::TYPE_APPOINTMENT_STATUS => 'تغییر وضعیت نوبت',
        WorkflowTrigger::TYPE_APPOINTMENT_REMINDER => 'یادآوری نوبت',
        WorkflowTrigger::TYPE_CLIENT_STATUS => 'تغییر وضعیت کلاینت',
        WorkflowTrigger::TYPE_INVOICE_REMINDER => 'یادآوری فاکتور',
        WorkflowTrigger::TYPE_ORDER_RENEWAL_REMINDER => 'یادآوری تمدید سفارش',
        WorkflowTrigger::TYPE_BOOKING_PAYMENT_REMINDER => 'یادآوری پرداخت نوبت',
        WorkflowTrigger::TYPE_RESELLER_ORDER_RENEWAL_REMINDER => 'یادآوری تمدید سفارش نمایندگی',
        WorkflowTrigger::TYPE_RESELLER_INVOICE_REMINDER => 'یادآوری فاکتور نمایندگی',
    ];

    public static function label(WorkflowTrigger $trigger): string
    {
        $type = (string) $trigger->type;
        $base = static::$labels[$type] ?? $type;

        if ($type === WorkflowTrigger::TYPE_EVENT) {
            $eventKeys = static::eventKeys($trigger->config);
            if ($eventKeys !== []) {
                return $base . ': ' . implode('، ', $eventKeys);
            }
        }

        return $base;
    }

    /**
     * @param mixed $config
     * @return array<int, string>
     */
    protected static function eventKeys(mixed $config): array
    {
        if (is_string($config)) {
            $config = json_decode($config, true);
        }

        if (! is_array($config) || ! array_key_exists('event_key', $config)) {
            return [];
        }

        $raw = $config['event_key'];
        $keys = is_array($raw) ? $raw : [$raw];

        return array_values(array_filter(array_map(
            static fn ($value): ?string => is_scalar($value) && (string) $value !== '' ? (string) $value : null,
            $keys
        )));
    }
}
