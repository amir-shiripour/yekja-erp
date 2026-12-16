<?php

declare(strict_types=1);

namespace Modules\Sales\App\Support;

use Modules\Workflows\Entities\WorkflowAction;
use Modules\Workflows\Support\WorkflowDefaultsProvider;

/**
 * Default workflows owned by the Sales module.
 */
class SalesWorkflowDefaults implements WorkflowDefaultsProvider
{
    public static function definitions(): array
    {
        return [
            [
                'key' => 'sales_workflow',
                'name' => 'گردش کار فروش',
                'description' => 'از شناسایی نیاز مشتری تا بستن معامله.',
                'triggers' => [],
                'stages' => [
                    [
                        'name' => 'شناسایی نیاز مشتری',
                        'description' => 'بررسی و ارزیابی نیازهای مشتری.',
                        'sort_order' => 10,
                        'is_initial' => true,
                        'is_final' => false,
                        'actions' => [
                            [
                                'action_type' => WorkflowAction::TYPE_CREATE_TASK,
                                'sort_order' => 10,
                                'config' => [
                                    'title' => 'ارزیابی نیازهای مشتری',
                                    'task_type' => 'GENERAL',
                                    'status' => 'TODO',
                                    'priority' => 'MEDIUM',
                                    'offset_days' => 0,
                                ],
                            ],
                            [
                                'action_type' => WorkflowAction::TYPE_CREATE_REMINDER,
                                'sort_order' => 20,
                                'config' => [
                                    'offset_minutes' => -24 * 60,
                                    'channel' => 'IN_APP',
                                    'message' => 'یادآوری برای ارزیابی نیازهای مشتری',
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'ارسال پیشنهاد',
                        'description' => 'ارسال پروپوزال و پیگیری برای دریافت بازخورد.',
                        'sort_order' => 20,
                        'is_initial' => false,
                        'is_final' => false,
                        'actions' => [
                            [
                                'action_type' => WorkflowAction::TYPE_CREATE_TASK,
                                'sort_order' => 10,
                                'config' => [
                                    'title' => 'ارسال پیشنهاد به مشتری',
                                    'task_type' => 'GENERAL',
                                    'status' => 'TODO',
                                    'priority' => 'HIGH',
                                    'offset_days' => 0,
                                ],
                            ],
                            [
                                'action_type' => WorkflowAction::TYPE_CREATE_FOLLOWUP,
                                'sort_order' => 20,
                                'config' => [
                                    'title' => 'پیگیری پیشنهاد ارسال شده',
                                    'status' => 'TODO',
                                    'priority' => 'HIGH',
                                    'offset_days' => 3,
                                ],
                            ],
                            [
                                'action_type' => WorkflowAction::TYPE_CREATE_REMINDER,
                                'sort_order' => 30,
                                'config' => [
                                    'offset_minutes' => 2 * 24 * 60,
                                    'channel' => 'EMAIL',
                                    'message' => 'یادآوری برای پیگیری پیشنهاد ارسال‌شده.',
                                ],
                            ],
                        ],
                    ],
                    [
                        'name' => 'بستن قرارداد',
                        'description' => 'نهایی کردن توافق با مشتری و عقد قرارداد.',
                        'sort_order' => 30,
                        'is_initial' => false,
                        'is_final' => true,
                        'actions' => [
                            [
                                'action_type' => WorkflowAction::TYPE_CREATE_TASK,
                                'sort_order' => 10,
                                'config' => [
                                    'title' => 'نهایی کردن قرارداد',
                                    'task_type' => 'GENERAL',
                                    'status' => 'TODO',
                                    'priority' => 'HIGH',
                                    'offset_days' => 0,
                                ],
                            ],
                            [
                                'action_type' => WorkflowAction::TYPE_CREATE_REMINDER,
                                'sort_order' => 20,
                                'config' => [
                                    'offset_minutes' => -24 * 60,
                                    'channel' => 'IN_APP',
                                    'message' => 'یادآوری برای نهایی کردن قرارداد.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
