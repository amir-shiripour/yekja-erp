<?php

declare(strict_types=1);

namespace Modules\Services\App\Support;

use Modules\Workflows\Support\WorkflowDefaultsProvider;

/**
 * Default workflows owned by the Services module (invoices, payments, orders).
 */
class ServiceWorkflowDefaults implements WorkflowDefaultsProvider
{
    public static function definitions(): array
    {
        return [
            [
                'key' => 'system_cancel_invoice_order',
                'name' => 'لغو سفارش و فاکتور با لغو فاکتور',
                'description' => null,
                'triggers' => [
                    ['type' => 'EVENT', 'config' => ['event_key' => ['invoice_cancelled']]],
                ],
                'stages' => [
                    [
                        'name' => 'عملیات لغو',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 10, 'config' => ['entity_type' => 'invoice', 'status_name' => 'لغو شده', 'status_type' => 'payment']],
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 20, 'config' => ['entity_type' => 'payment', 'status_name' => 'لغو شده', 'status_type' => 'payment']],
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 30, 'config' => ['entity_type' => 'order', 'status_name' => 'لغو شده', 'status_type' => 'order']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'system_overdue_invoice_daily',
                'name' => 'معوقه شدن فاکتور و غیرفعال شدن سفارش',
                'description' => null,
                'triggers' => [
                    [
                        'type' => 'INVOICE_REMINDER',
                        'config' => [
                            'offset_days' => 1,
                            'run_at_time' => '08:00',
                            'payment_statuses' => ['در انتظار پرداخت'],
                        ],
                    ],
                ],
                'stages' => [
                    [
                        'name' => 'معوقه شدن',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 10, 'config' => ['entity_type' => 'invoice', 'status_name' => 'معوقه', 'status_type' => 'payment']],
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 20, 'config' => ['entity_type' => 'order', 'status_name' => 'غیر فعال', 'status_type' => 'order']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'system_invoice_paid',
                'name' => 'تکمیل پرداخت فاکتور و فعال‌سازی سفارش',
                'description' => null,
                'triggers' => [
                    ['type' => 'EVENT', 'config' => ['event_key' => ['invoice_paid'], 'payment_statuses' => ['پرداخت شده']]],
                ],
                'stages' => [
                    [
                        'name' => 'تکمیل پرداخت',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 10, 'config' => ['entity_type' => 'order', 'status_name' => 'فعال', 'status_type' => 'order']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'system_invoice_unpaid',
                'name' => 'لغو پرداخت فاکتور و تعلیق سفارش',
                'description' => null,
                'triggers' => [
                    ['type' => 'EVENT', 'config' => ['event_key' => ['invoice_unpaid'], 'payment_statuses' => ['در انتظار پرداخت', 'معوقه']]],
                ],
                'stages' => [
                    [
                        'name' => 'تعلیق سفارش',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 10, 'config' => ['entity_type' => 'order', 'status_name' => 'در انتظار', 'status_type' => 'order']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'system_invoice_created',
                'name' => 'ثبت فاکتور و انتظار سفارش',
                'description' => null,
                'triggers' => [
                    ['type' => 'EVENT', 'config' => ['event_key' => ['invoice_created'], 'payment_statuses' => ['در انتظار پرداخت']]],
                ],
                'stages' => [
                    [
                        'name' => 'در انتظار پرداخت',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 10, 'config' => ['entity_type' => 'order', 'status_name' => 'در انتظار', 'status_type' => 'order']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'system_overdue_7days_cancel_order',
                'name' => 'لغو سفارش به دلیل عدم پرداخت طولانی (۷ روز)',
                'description' => null,
                'triggers' => [
                    [
                        'type' => 'INVOICE_REMINDER',
                        'config' => [
                            'offset_days' => 7,
                            'run_at_time' => '08:00',
                            'payment_statuses' => ['معوقه'],
                        ],
                    ],
                ],
                'stages' => [
                    [
                        'name' => 'لغو خودکار',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 10, 'config' => ['entity_type' => 'order', 'status_name' => 'لغو شده', 'status_type' => 'order']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'system_invoice_unpaid_revert_overdue',
                'name' => 'بازگشت وضعیت فاکتور به معوقه در صورت لغو پرداخت',
                'description' => null,
                'triggers' => [
                    ['type' => 'EVENT', 'config' => ['event_key' => ['invoice_unpaid'], 'payment_statuses' => ['معوقه']]],
                ],
                'stages' => [
                    [
                        'name' => 'بازگشت وضعیت معوقه',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 10, 'config' => ['entity_type' => 'invoice', 'status_name' => 'معوقه', 'status_type' => 'payment']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'system_invoice_unpaid_revert_pending',
                'name' => 'بازگشت وضعیت فاکتور به در انتظار پرداخت در صورت لغو پرداخت',
                'description' => null,
                'triggers' => [
                    ['type' => 'EVENT', 'config' => ['event_key' => ['invoice_unpaid'], 'payment_statuses' => ['در انتظار پرداخت']]],
                ],
                'stages' => [
                    [
                        'name' => 'بازگشت وضعیت در انتظار',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CHANGE_SERVICE_STATUS', 'sort_order' => 10, 'config' => ['entity_type' => 'invoice', 'status_name' => 'در انتظار پرداخت', 'status_type' => 'payment']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'system_order_renewal_auto_invoice',
                'name' => 'ساخت خودکار فاکتور با فرارسیدن تاریخ تمدید سفارش',
                'description' => null,
                'triggers' => [
                    [
                        'type' => 'ORDER_RENEWAL_REMINDER',
                        'config' => [
                            'offset_days' => 0,
                            'run_at_time' => '08:00',
                            'order_statuses' => ['فعال'],
                        ],
                    ],
                ],
                'stages' => [
                    [
                        'name' => 'ساخت فاکتور تمدید',
                        'description' => null,
                        'sort_order' => 1,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            ['action_type' => 'CREATE_INVOICE', 'sort_order' => 10, 'config' => []],
                        ],
                    ],
                ],
            ],
        ];
    }
}
