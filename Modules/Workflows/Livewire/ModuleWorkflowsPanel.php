<?php

declare(strict_types=1);

namespace Modules\Workflows\Livewire;

use Livewire\Component;
use Modules\Workflows\Entities\Workflow;
use Modules\Workflows\Exceptions\WorkflowDefinitionException;
use Modules\Workflows\Services\WorkflowDefinitionManager;
use Modules\Workflows\Support\WorkflowModuleRegistry;

/**
 * Dynamic workflow list for a single module.
 *
 * Embedded inside module settings pages (Booking, Services, ResellerHub,
 * ContractForge, Sales, Clients) and in the dedicated module workflow page.
 * It only ever exposes workflows belonging to the given module and the
 * current tenant (via the Workflow model's TenantScope).
 */
class ModuleWorkflowsPanel extends Component
{
    public string $module = WorkflowModuleRegistry::GENERAL;

    public ?string $statusMessage = null;

    public string $statusType = 'success';

    public ?int $pendingResetId = null;

    public bool $resetAllPending = false;

    public bool $resetModalOpen = false;

    public ?int $pendingDeactivateId = null;

    public bool $deactivateModalOpen = false;

    /**
     * Open the confirmation modal for a single workflow reset.
     */
    public function requestReset(int $workflowId): void
    {
        abort_unless(WorkflowModuleRegistry::canReset($this->module, auth()->user()), 403);

        $workflow = $this->findWorkflow($workflowId);
        $manager = app(WorkflowDefinitionManager::class);

        if (! $manager->hasDefinition($this->module, $workflow->key)) {
            $this->statusType = 'error';
            $this->statusMessage = 'برای این گردش کار تعریف پیش‌فرضی ثبت نشده است و امکان بازنشانی وجود ندارد.';

            return;
        }

        if ($manager->hasActiveInstances($workflow)) {
            $this->statusType = 'error';
            $this->statusMessage = 'این گردش کار نمونه فعال دارد و قابل بازنشانی نیست.';

            return;
        }

        $this->pendingResetId = $workflow->id;
        $this->resetAllPending = false;
        $this->resetModalOpen = true;
    }

    /**
     * Open the confirmation modal for resetting every default of the module.
     */
    public function requestResetAll(): void
    {
        abort_unless(WorkflowModuleRegistry::canReset($this->module, auth()->user()), 403);

        if (app(WorkflowDefinitionManager::class)->defaultKeys($this->module) === []) {
            $this->statusType = 'error';
            $this->statusMessage = 'برای این ماژول گردش کار پیش‌فرضی ثبت نشده است.';

            return;
        }

        $this->resetAllPending = true;
        $this->pendingResetId = null;
        $this->resetModalOpen = true;
    }

    public function cancelReset(): void
    {
        $this->pendingResetId = null;
        $this->resetAllPending = false;
        $this->resetModalOpen = false;
    }

    public function confirmReset(): void
    {
        $resetAll = $this->resetAllPending;
        $workflowId = $this->pendingResetId;

        // Always close the modal and clear every pending flag before running
        // the action, so a second click or stale state cannot re-submit it.
        $this->cancelReset();

        if ($resetAll) {
            $this->resetAllDefaults();

            return;
        }

        if ($workflowId !== null) {
            $this->resetWorkflow($workflowId);
        }
    }

    public function mount(?string $module = null): void
    {
        // When no explicit module is given, detect it from the current route /
        // URL (e.g. a settings page of a module), keeping the component fully
        // dynamic for any module without hardcoding its slug.
        $module = $module ?: WorkflowModuleRegistry::detectFromRequest();

        abort_unless($module !== null && WorkflowModuleRegistry::exists($module), 404);
        abort_unless(WorkflowModuleRegistry::isAvailable($module), 403);

        $this->module = $module;
    }

    /**
     * Open the confirmation modal before deactivating an active workflow.
     */
    public function requestDeactivate(int $workflowId): void
    {
        abort_unless(WorkflowModuleRegistry::canToggle($this->module, auth()->user()), 403);

        $workflow = $this->findWorkflow($workflowId);

        if (! $workflow->is_active) {
            return;
        }

        $this->pendingDeactivateId = $workflow->id;
        $this->deactivateModalOpen = true;
    }

    public function cancelDeactivate(): void
    {
        $this->pendingDeactivateId = null;
        $this->deactivateModalOpen = false;
    }

    public function confirmDeactivate(): void
    {
        $workflowId = $this->pendingDeactivateId;

        // Close the modal and clear the pending id before applying so a second
        // click or stale state cannot re-submit the deactivation.
        $this->cancelDeactivate();

        if ($workflowId !== null) {
            $this->toggle($workflowId);
        }
    }

    public function toggle(int $workflowId): void
    {
        abort_unless(WorkflowModuleRegistry::canToggle($this->module, auth()->user()), 403);

        $workflow = $this->findWorkflow($workflowId);
        $updated = app(WorkflowDefinitionManager::class)->toggle($workflow);

        $this->statusType = 'success';
        $this->statusMessage = $updated->is_active
            ? "گردش کار «{$updated->name}» فعال شد."
            : "گردش کار «{$updated->name}» غیرفعال شد.";
    }

    public function resetWorkflow(int $workflowId): void
    {
        abort_unless(WorkflowModuleRegistry::canReset($this->module, auth()->user()), 403);

        $workflow = $this->findWorkflow($workflowId);

        try {
            $updated = app(WorkflowDefinitionManager::class)->resetWorkflow($workflow);
            $this->statusType = 'success';
            $this->statusMessage = "گردش کار «{$updated->name}» به حالت پیش‌فرض بازنشانی شد.";
        } catch (WorkflowDefinitionException $e) {
            $this->statusType = 'error';
            $this->statusMessage = $e->getMessage();
        }
    }

    public function resetAllDefaults(): void
    {
        abort_unless(WorkflowModuleRegistry::canReset($this->module, auth()->user()), 403);

        $result = app(WorkflowDefinitionManager::class)->syncModule($this->module, auth()->id(), true);

        $message = "بازنشانی پیش‌فرض‌های این ماژول انجام شد ({$result['created']} ایجاد، {$result['updated']} بازنشانی).";
        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} مورد به دلیل داشتن نمونه فعال بازنشانی نشد.";
        }

        $this->statusType = 'success';
        $this->statusMessage = $message;
    }

    protected function findWorkflow(int $workflowId): Workflow
    {
        // TenantScope restricts this query to the active tenant; the module
        // constraint prevents touching workflows of another category.
        return Workflow::query()
            ->where('module', $this->module)
            ->findOrFail($workflowId);
    }

    public function render()
    {
        $user = auth()->user();
        $canView = WorkflowModuleRegistry::canView($this->module, $user);

        $workflows = collect();
        if ($canView) {
            $workflows = Workflow::query()
                ->where('module', $this->module)
                ->with(['triggers'])
                ->withCount(['stages', 'triggers', 'activeInstances'])
                ->orderByDesc('is_active')
                ->orderBy('name')
                ->get();
        }

        return view('workflows::livewire.module-workflows-panel', [
            'module' => $this->module,
            'meta' => WorkflowModuleRegistry::get($this->module) ?? [],
            'workflows' => $workflows,
            'canView' => $canView,
            'canToggle' => WorkflowModuleRegistry::canToggle($this->module, $user),
            'canReset' => WorkflowModuleRegistry::canReset($this->module, $user),
            'defaultKeys' => app(WorkflowDefinitionManager::class)->defaultKeys($this->module),
            'settingsUrl' => WorkflowModuleRegistry::settingsUrl($this->module),
        ]);
    }
}
