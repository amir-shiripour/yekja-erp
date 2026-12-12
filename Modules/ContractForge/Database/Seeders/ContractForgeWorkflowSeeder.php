<?php

namespace Modules\ContractForge\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\Workflows\Entities\Workflow;
use Modules\Workflows\Entities\WorkflowAction;
use Modules\Workflows\Entities\WorkflowStage;
use Modules\Workflows\Entities\WorkflowTrigger;

/**
 * Default contract workflows.
 *
 * ContractForge decides *what* to issue and *for whom* (rules + conditions),
 * the Workflows module decides *when* (cron / event) and *how to notify* (SMS).
 *
 * Adding a new default workflow is a single entry in definitions().
 */
class ContractForgeWorkflowSeeder extends Seeder
{
    /**
     * Workflows that were seeded before and are no longer part of the defaults.
     *
     * @var array<int, string>
     */
    protected const OBSOLETE_KEYS = [
        'contractforge_contract_signed_audit',
    ];

    public function run(): void
    {
        if (! class_exists(Workflow::class) || ! Schema::hasTable('workflows')) {
            return;
        }

        $this->pruneObsolete();

        foreach ($this->definitions() as $definition) {
            $this->seedWorkflow($definition);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function definitions(): array
    {
        return [
            [
                'key'         => 'contractforge_user_contracts_daily',
                'name'        => 'ارزیابی روزانه قوانین قرارداد کاربران',
                'description' => 'هر شب قوانین «کاربر سیستم» را روی همه کاربران اجرا می‌کند و برای واجدین شرایط قرارداد صادر می‌کند.',
                'trigger'     => ['type' => WorkflowTrigger::TYPE_CONTRACT_SCHEDULE, 'config' => ['cron' => '0 3 * * *']],
                'stage'       => 'ارزیابی و صدور',
                'actions'     => [
                    ['type' => 'ISSUE_CONTRACT', 'config' => ['event' => 'scheduled']],
                ],
            ],
            [
                'key'         => 'contractforge_contract_issued_sms',
                'name'        => 'پیامک صدور قرارداد',
                'description' => 'پس از صدور قرارداد، شماره قرارداد و لینک مشاهده آن با پیامک برای طرف قرارداد ارسال می‌شود.',
                'trigger'     => ['type' => WorkflowTrigger::TYPE_EVENT, 'config' => ['event_key' => 'contract_issued']],
                'stage'       => 'ارسال پیامک صدور',
                'actions'     => [
                    [
                        'type'   => WorkflowAction::TYPE_SEND_SMS,
                        'config' => [
                            'target'  => 'CONTRACT_PARTY',
                            'message' => 'قرارداد {contract_number} برای {contract_party} صادر شد. مشاهده قرارداد: {contract_url}',
                        ],
                    ],
                ],
            ],
            [
                'key'         => 'contractforge_contract_cancelled_sms',
                'name'        => 'پیامک لغو قرارداد',
                'description' => 'پس از لغو قرارداد، پیامک اطلاع‌رسانی لغو برای طرف قرارداد ارسال می‌شود.',
                'trigger'     => ['type' => WorkflowTrigger::TYPE_EVENT, 'config' => ['event_key' => 'contract_cancelled']],
                'stage'       => 'ارسال پیامک لغو',
                'actions'     => [
                    [
                        'type'   => WorkflowAction::TYPE_SEND_SMS,
                        'config' => [
                            'target'  => 'CONTRACT_PARTY',
                            'message' => 'قرارداد {contract_number} لغو شد. در صورت نیاز به اطلاعات بیشتر با پشتیبانی تماس بگیرید.',
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $definition
     */
    protected function seedWorkflow(array $definition): void
    {
        $workflow = Workflow::firstOrCreate(
            ['key' => $definition['key']],
            [
                'name'        => $definition['name'],
                'description' => $definition['description'],
                'is_active'   => true,
            ]
        );

        $stage = WorkflowStage::firstOrCreate(
            ['workflow_id' => $workflow->id, 'name' => $definition['stage']],
            [
                'description' => null,
                'sort_order'  => 10,
                'is_initial'  => true,
                'is_final'    => true,
            ]
        );

        foreach ($definition['actions'] as $index => $action) {
            WorkflowAction::updateOrCreate(
                ['stage_id' => $stage->id, 'action_type' => $action['type']],
                ['config' => $action['config'], 'sort_order' => 10 + $index]
            );
        }

        // Default workflows own exactly one trigger; keep its type in sync with
        // the definition (e.g. SCHEDULE -> CONTRACT_SCHEDULE) without duplicating it.
        $trigger = $workflow->triggers()->where('type', $definition['trigger']['type'])->first();

        if (! $trigger && $workflow->triggers()->count() === 1) {
            $trigger = $workflow->triggers()->first();
        }

        if ($trigger) {
            $trigger->update([
                'type'   => $definition['trigger']['type'],
                'config' => $definition['trigger']['config'],
            ]);
        } else {
            $workflow->triggers()->create([
                'type'   => $definition['trigger']['type'],
                'config' => $definition['trigger']['config'],
            ]);
        }
    }

    /**
     * Remove default workflows that are no longer shipped.
     */
    protected function pruneObsolete(): void
    {
        foreach (self::OBSOLETE_KEYS as $key) {
            $workflow = Workflow::query()->where('key', $key)->first();

            if (! $workflow) {
                continue;
            }

            // Keep user data: only delete when nothing has ever run.
            if ($workflow->instances()->exists()) {
                $workflow->update(['is_active' => false]);

                continue;
            }

            $workflow->triggers()->delete();

            foreach ($workflow->stages()->with('actions')->get() as $stage) {
                $stage->actions()->delete();
                $stage->delete();
            }

            $workflow->delete();
        }
    }
}
