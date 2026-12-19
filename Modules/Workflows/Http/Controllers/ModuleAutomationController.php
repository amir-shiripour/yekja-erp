<?php

declare(strict_types=1);

namespace Modules\Workflows\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Routing\Controller;
use Modules\Workflows\Support\WorkflowModuleRegistry;

/**
 * Shared controller for the module-owned automation list pages.
 *
 * Every module keeps its own route, controller and view, but the access
 * checks and view resolution live here so the behaviour stays identical for
 * all modules. The actual list/actions are rendered by the existing
 * Livewire component, so workflow logic is never duplicated.
 */
abstract class ModuleAutomationController extends Controller
{
    abstract protected function module(): string;

    final public function __invoke(): View
    {
        $module = $this->module();
        $meta = WorkflowModuleRegistry::get($module);

        abort_if($meta === null, 404, 'ماژول مورد نظر یافت نشد.');
        abort_unless(WorkflowModuleRegistry::isAvailable($module), 403);
        abort_unless(WorkflowModuleRegistry::canView($module, auth()->user()), 403);

        $view = $meta['automation_view'] ?? null;
        abort_unless(is_string($view) && view()->exists($view), 404, 'صفحه اتوماسیون این ماژول تعریف نشده است.');

        return view($view, [
            'module' => $module,
            'meta' => $meta,
            'settingsUrl' => WorkflowModuleRegistry::settingsUrl($module),
        ]);
    }
}
