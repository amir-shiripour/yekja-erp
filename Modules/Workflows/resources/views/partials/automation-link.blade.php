{{-- Compact shortcut to a module's automation page.

     Modules that do not ship a settings tab with <livewire:workflows.module-panel />
     can include this partial in their own header so their workflows are always
     one click away:

         @include('workflows::partials.automation-link', ['module' => 'tasks'])

     It renders nothing when the user cannot view the module's workflows, when
     the module is disabled for the current tenant, or when the workflows routes
     are not registered. --}}
@php
    $automationModule = $module ?? null;
    $automationUser = auth()->user();
    $automationMeta = $automationModule
        ? \Modules\Workflows\Support\WorkflowModuleRegistry::get($automationModule)
        : null;
    $showAutomationLink = $automationModule !== null
        && $automationMeta !== null
        && \Illuminate\Support\Facades\Route::has('user.workflows.index')
        && \Modules\Workflows\Support\WorkflowModuleRegistry::canView($automationModule, $automationUser);
@endphp

@if($showAutomationLink)
    <a href="{{ route('user.workflows.index', ['module' => $automationModule]) }}"
       title="اتوماسیون و گردش کارهای {{ $automationMeta['label'] }}"
       aria-label="اتوماسیون و گردش کارهای {{ $automationMeta['label'] }}"
       class="inline-flex items-center justify-center gap-1.5 h-9 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 text-xs font-bold hover:border-indigo-300 dark:hover:border-indigo-700 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer shrink-0">
        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
        </svg>
        <span class="hidden sm:inline">اتوماسیون</span>
    </a>
@endif
