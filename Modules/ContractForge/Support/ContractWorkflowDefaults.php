<?php

declare(strict_types=1);

namespace Modules\ContractForge\Support;

use Modules\Workflows\Entities\WorkflowAction;
use Modules\Workflows\Entities\WorkflowTrigger;
use Modules\Workflows\Support\WorkflowDefaultsProvider;

/**
 * Default workflows owned by ContractForge.
 *
 * ContractForge decides *what* to issue and *for whom* (rules + conditions);
 * the Workflows module decides *when* (cron / event) and *how to notify* (SMS).
 */
class ContractWorkflowDefaults implements WorkflowDefaultsProvider
{
    /**
     * Workflows that were seeded before and are no longer part of the defaults.
     *
     * @var array<int, string>
     */
    public const OBSOLETE_KEYS = [
        'contractforge_contract_signed_audit',
    ];

    public static function definitions(): array
    {
        return [
            [
                'key' => 'contractforge_user_contracts_daily',
                'name' => 'ارزیابی روزانه قوانین قرارداد کاربران',
                'description' => 'هر شب قوانین «کاربر سیستم» را روی همه کاربران اجرا می‌کند و برای واجدین شرایط قرارداد صادر می‌کند.',
                'triggers' => [
                    ['type' => WorkflowTrigger::TYPE_CONTRACT_SCHEDULE, 'config' => ['cron' => '0 3 * * *']],
                ],
                'stages' => [
                    [
                        'name' => 'ارزیابی و صدور',
                        'description' => null,
                        'sort_order' => 10,
                        'is_initial' => true,
                        'is_final' => true,
                        'actions' => [
                            ['action_type' => 'ISSUE_CONTRACT', 'sort_order' => 10, 'config' => ['event' => 'scheduled']],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'contractforge_contract_issued_sms',
                'name' => 'پیامک صدور قرارداد',
                'description' => 'پس از صدور قرارداد، شماره قرارداد و لینک مشاهده آن با پیامک برای طرف قرارداد ارسال می‌شود.',
                'triggers' => [
                    ['type' => WorkflowTrigger::TYPE_EVENT, 'config' => ['event_key' => 'contract_issued']],
                ],
                'stages' => [
                    [
                        'name' => 'ارسال پیامک صدور',
                        'description' => null,
                        'sort_order' => 10,
                        'is_initial' => true,
                        'is_final' => true,
                        'actions' => [
                            [
                                'action_type' => WorkflowAction::TYPE_SEND_SMS,
                                'sort_order' => 10,
                                'config' => [
                                    'target' => 'CONTRACT_PARTY',
                                    'message' => 'قرارداد {contract_number} برای {contract_party} صادر شد. مشاهده قرارداد: {contract_url}',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'key' => 'contractforge_contract_cancelled_sms',
                'name' => 'پیامک لغو قرارداد',
                'description' => 'پس از لغو قرارداد، پیامک اطلاع‌رسانی لغو برای طرف قرارداد ارسال می‌شود.',
                'triggers' => [
                    ['type' => WorkflowTrigger::TYPE_EVENT, 'config' => ['event_key' => 'contract_cancelled']],
                ],
                'stages' => [
                    [
                        'name' => 'ارسال پیامک لغو',
                        'description' => null,
                        'sort_order' => 10,
                        'is_initial' => true,
                        'is_final' => true,
                        'actions' => [
                            [
                                'action_type' => WorkflowAction::TYPE_SEND_SMS,
                                'sort_order' => 10,
                                'config' => [
                                    'target' => 'CONTRACT_PARTY',
                                    'message' => 'قرارداد {contract_number} لغو شد. در صورت نیاز به اطلاعات بیشتر با پشتیبانی تماس بگیرید.',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
