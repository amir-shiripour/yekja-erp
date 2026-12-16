<?php

declare(strict_types=1);

namespace Modules\Workflows\Services;

use Illuminate\Support\Facades\DB;
use Modules\Workflows\Entities\Workflow;
use Modules\Workflows\Entities\WorkflowInstance;
use Modules\Workflows\Exceptions\WorkflowDefinitionException;
use Modules\Workflows\Support\WorkflowModuleRegistry;

/**
 * Persists module-provided default workflow definitions.
 *
 * All queries run through the Workflow model, so the active tenant global
 * scope (TenantScope) and the tenant_id creating/saving guards apply
 * automatically: a module sync or reset can never read or touch another
 * tenant's workflows.
 */
class WorkflowDefinitionManager
{
    /**
     * @return array<string, array<string, mixed>> Keyed by workflow key.
     */
    public function definitionsFor(string $module): array
    {
        $keyed = [];

        foreach (WorkflowModuleRegistry::defaultDefinitions($module) as $definition) {
            $key = isset($definition['key']) ? (string) $definition['key'] : '';
            if ($key === '') {
                continue;
            }
            $definition['module'] = $module;
            $keyed[$key] = $definition;
        }

        return $keyed;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function definitionFor(string $module, string $key): ?array
    {
        return $this->definitionsFor($module)[$key] ?? null;
    }

    public function hasDefinition(string $module, string $key): bool
    {
        return $this->definitionFor($module, $key) !== null;
    }

    /**
     * @return array<int, string>
     */
    public function defaultKeys(string $module): array
    {
        return array_keys($this->definitionsFor($module));
    }

    public function hasActiveInstances(Workflow $workflow): bool
    {
        return $workflow->instances()
            ->where('status', WorkflowInstance::STATUS_ACTIVE)
            ->exists();
    }

    /**
     * Create or refresh every default workflow of a module.
     *
     * Used by the module seed commands (behaviour-compatible with the legacy
     * seeders: definitions are replaced and workflows are activated) and by the
     * "reset all" action of the module panel (with $skipActiveInstances = true
     * so in-flight instances are never broken).
     *
     * @return array{created: int, updated: int, skipped: int}
     */
    public function syncModule(string $module, ?int $actorId = null, bool $skipActiveInstances = false): array
    {
        $result = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        foreach ($this->definitionsFor($module) as $key => $definition) {
            $outcome = DB::transaction(function () use ($module, $key, $definition, $actorId, $skipActiveInstances): string {
                // Lock the existing row inside the transaction so a concurrent
                // reset cannot race with an instance becoming active.
                $workflow = Workflow::query()->where('key', $key)->lockForUpdate()->first();

                if ($workflow !== null) {
                    if ($skipActiveInstances && $this->hasActiveInstances($workflow)) {
                        return 'skipped';
                    }

                    if ($workflow->module !== $module) {
                        $workflow->module = $module;
                    }

                    $this->applyDefinition($workflow, $definition, true, $actorId);

                    return 'updated';
                }

                $workflow = new Workflow();
                $workflow->key = $key;
                $workflow->name = (string) ($definition['name'] ?? $key);
                $workflow->description = $definition['description'] ?? null;
                $workflow->module = $module;
                $workflow->created_by = $actorId ?? 1;
                $workflow->is_active = true;
                $workflow->save();

                $this->applyDefinition($workflow, $definition, true, $actorId);

                return 'created';
            });

            $result[$outcome]++;
        }

        return $result;
    }

    /**
     * Reset a single workflow to its module default definition.
     *
     * @throws WorkflowDefinitionException when no default exists or active
     *                                     instances would be disrupted.
     */
    public function resetWorkflow(Workflow $workflow): Workflow
    {
        $module = $workflow->module ?: WorkflowModuleRegistry::GENERAL;
        $definition = $this->definitionFor($module, $workflow->key);

        if ($definition === null) {
            throw new WorkflowDefinitionException('برای این گردش کار تعریف پیش‌فرضی ثبت نشده است و امکان بازنشانی وجود ندارد.');
        }

        DB::transaction(function () use ($workflow, $definition): void {
            // Re-check under a row lock inside the transaction so an instance
            // that starts concurrently cannot be broken by the reset.
            $locked = Workflow::query()->whereKey($workflow->getKey())->lockForUpdate()->first();

            if ($locked === null) {
                throw new WorkflowDefinitionException('گردش کار مورد نظر یافت نشد.');
            }

            if ($this->hasActiveInstances($locked)) {
                throw new WorkflowDefinitionException('این گردش کار دارای نمونه‌های فعال است؛ تا پایان یا لغو آن‌ها امکان بازنشانی وجود ندارد.');
            }

            $this->applyDefinition($locked, $definition, true, null);
        });

        return $workflow->refresh();
    }

    public function toggle(Workflow $workflow): Workflow
    {
        $workflow->forceFill(['is_active' => ! $workflow->is_active])->save();

        return $workflow->refresh();
    }

    /**
     * Replace the definition (triggers, stages/actions, graph nodes/edges) of
     * a workflow with the provided default definition.
     *
     * @param array<string, mixed> $definition
     */
    protected function applyDefinition(Workflow $workflow, array $definition, bool $activate, ?int $actorId): void
    {
        $workflow->fill([
            'name' => $definition['name'] ?? $workflow->name,
            'description' => $definition['description'] ?? null,
            'is_active' => $activate ? true : (bool) $workflow->is_active,
        ]);

        if ($actorId !== null && empty($workflow->created_by)) {
            $workflow->created_by = $actorId;
        }

        $workflow->save();

        // Triggers
        $workflow->triggers()->delete();
        foreach ((array) ($definition['triggers'] ?? []) as $trigger) {
            $type = $trigger['type'] ?? null;
            if (! is_string($type) || $type === '') {
                continue;
            }
            $workflow->triggers()->create([
                'type' => $type,
                'config' => (array) ($trigger['config'] ?? []),
            ]);
        }

        // Stages & actions (actions are deleted explicitly for clarity and
        // to remain portable across databases without ON DELETE CASCADE).
        foreach ($workflow->stages()->with('actions')->get() as $stage) {
            $stage->actions()->delete();
        }
        $workflow->stages()->delete();

        foreach ((array) ($definition['stages'] ?? []) as $stageDefinition) {
            $stage = $workflow->stages()->create([
                'name' => (string) ($stageDefinition['name'] ?? 'مرحله'),
                'description' => $stageDefinition['description'] ?? null,
                'sort_order' => (int) ($stageDefinition['sort_order'] ?? 0),
                'is_initial' => (bool) ($stageDefinition['is_initial'] ?? false),
                'is_final' => (bool) ($stageDefinition['is_final'] ?? false),
            ]);

            foreach ((array) ($stageDefinition['actions'] ?? []) as $actionDefinition) {
                $stage->actions()->create([
                    'action_type' => (string) ($actionDefinition['action_type'] ?? ''),
                    'sort_order' => (int) ($actionDefinition['sort_order'] ?? 0),
                    'config' => (array) ($actionDefinition['config'] ?? []),
                ]);
            }
        }

        // Graph nodes & edges
        $workflow->edges()->delete();
        $workflow->nodes()->delete();

        foreach ((array) ($definition['nodes'] ?? []) as $nodeDefinition) {
            $workflow->nodes()->create([
                'name' => (string) ($nodeDefinition['name'] ?? 'گره'),
                'type' => (string) ($nodeDefinition['type'] ?? 'ACTION'),
                'config' => (array) ($nodeDefinition['config'] ?? []),
            ]);
        }
    }
}
