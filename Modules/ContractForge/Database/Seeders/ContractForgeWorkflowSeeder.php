<?php

namespace Modules\ContractForge\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\ContractForge\Support\ContractWorkflowDefaults;
use Modules\Workflows\Entities\Workflow;
use Modules\Workflows\Entities\WorkflowAction;
use Modules\Workflows\Entities\WorkflowStage;

/**
 * Default contract workflows.
 *
 * ContractForge decides *what* to issue and *for whom* (rules + conditions),
 * the Workflows module decides *when* (cron / event) and *how to notify* (SMS).
 *
 * Definitions live in Modules\ContractForge\Support\ContractWorkflowDefaults so
 * the seeder, the Workflows module reset action and the module panel share a
 * single source of truth.
 */
class ContractForgeWorkflowSeeder extends Seeder
{
    /**
     * Workflows that were seeded before and are no longer part of the defaults.
     *
     * @var array<int, string>
     */
    protected const OBSOLETE_KEYS = ContractWorkflowDefaults::OBSOLETE_KEYS;

    public function run(): void
    {
        if (! class_exists(Workflow::class) || ! Schema::hasTable('workflows')) {
            return;
        }

        $this->pruneObsolete();

        foreach (ContractWorkflowDefaults::definitions() as $definition) {
            $this->seedWorkflow($definition);
        }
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
                'description' => $definition['description'] ?? null,
                'module'      => \Modules\Workflows\Support\WorkflowModuleRegistry::CONTRACT_FORGE,
                'is_active'   => true,
            ]
        );

        if (($workflow->module ?: null) !== \Modules\Workflows\Support\WorkflowModuleRegistry::CONTRACT_FORGE) {
            $workflow->module = \Modules\Workflows\Support\WorkflowModuleRegistry::CONTRACT_FORGE;
            $workflow->save();
        }

        $stageDefinition = $definition['stages'][0] ?? null;
        if (! is_array($stageDefinition)) {
            return;
        }

        $stage = WorkflowStage::firstOrCreate(
            ['workflow_id' => $workflow->id, 'name' => $stageDefinition['name']],
            [
                'description' => $stageDefinition['description'] ?? null,
                'sort_order'  => (int) ($stageDefinition['sort_order'] ?? 10),
                'is_initial'  => (bool) ($stageDefinition['is_initial'] ?? true),
                'is_final'    => (bool) ($stageDefinition['is_final'] ?? true),
            ]
        );

        foreach (($stageDefinition['actions'] ?? []) as $index => $action) {
            WorkflowAction::updateOrCreate(
                ['stage_id' => $stage->id, 'action_type' => $action['action_type']],
                [
                    'config' => $action['config'] ?? [],
                    'sort_order' => (int) ($action['sort_order'] ?? (10 + $index)),
                ]
            );
        }

        $triggerDefinition = $definition['triggers'][0] ?? null;
        if (! is_array($triggerDefinition)) {
            return;
        }

        // Default workflows own exactly one trigger; keep its type in sync with
        // the definition (e.g. SCHEDULE -> CONTRACT_SCHEDULE) without duplicating it.
        $trigger = $workflow->triggers()->where('type', $triggerDefinition['type'])->first();

        if (! $trigger && $workflow->triggers()->count() === 1) {
            $trigger = $workflow->triggers()->first();
        }

        if ($trigger) {
            $trigger->update([
                'type'   => $triggerDefinition['type'],
                'config' => $triggerDefinition['config'] ?? [],
            ]);
        } else {
            $workflow->triggers()->create([
                'type'   => $triggerDefinition['type'],
                'config' => $triggerDefinition['config'] ?? [],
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
