@php
    use Modules\Workflows\Entities\WorkflowAction;use Modules\Workflows\Support\WorkflowTriggerFormatter;$user = auth()->user();
    $canEdit = $user && ($user->can('workflows.manage') || $user->can('workflows.edit'));

    $totalCount = (int) ($stats['total'] ?? 0);
    $activeCount = (int) ($stats['active'] ?? 0);
    $inactiveCount = (int) ($stats['inactive'] ?? 0);

    $defaultKeySet = array_flip($defaultKeys);
    $hasDefaults = ! empty($defaultKeys);
    $moduleLabel = $meta['label'] ?? 'عمومی';

    $faNum = static fn ($value): string => str_replace(
        ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'],
        ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'],
        (string) $value
    );

    $actionLabels = [
        WorkflowAction::TYPE_CREATE_TASK => 'ایجاد وظیفه',
        WorkflowAction::TYPE_CREATE_FOLLOWUP => 'ایجاد پیگیری',
        WorkflowAction::TYPE_CREATE_REMINDER => 'ایجاد یادآور',
        WorkflowAction::TYPE_SEND_NOTIFICATION => 'نوتیفیکیشن سیستمی',
        WorkflowAction::TYPE_SEND_SMS => 'ارسال پیامک',
        WorkflowAction::TYPE_CHANGE_SERVICE_STATUS => 'تغییر وضعیت سرویس',
        WorkflowAction::TYPE_CREATE_INVOICE => 'ساخت فاکتور',
        WorkflowAction::TYPE_CHANGE_RESELLER_STATUS => 'تغییر وضعیت نمایندگی',
        WorkflowAction::TYPE_CREATE_RESELLER_INVOICE => 'ساخت فاکتور نمایندگی',
        'ISSUE_CONTRACT' => 'صدور قرارداد',
    ];

    $statusOptions = [
        ['value' => '', 'label' => 'همه وضعیتها'],
        ['value' => 'active', 'label' => 'فعال'],
        ['value' => 'inactive', 'label' => 'غیرفعال'],
    ];
    $sortOptions = [
        ['value' => 'default', 'label' => 'پیشفرض (فعالها نخست)'],
        ['value' => 'name_asc', 'label' => 'نام (الف تا ی)'],
        ['value' => 'name_desc', 'label' => 'نام (ی تا الف)'],
        ['value' => 'newest', 'label' => 'جدیدترینها'],
        ['value' => 'oldest', 'label' => 'قدیمیترینها'],
    ];
    $activeFiltersCount = ($search !== '' ? 1 : 0)
        + ($statusFilter !== '' ? 1 : 0)
        + ($sortFilter !== 'default' ? 1 : 0);

    $modalItems = $resetAllPending
        ? $modalWorkflows->filter(fn ($wf): bool => isset($defaultKeySet[$wf->key]))->values()
        : $modalWorkflows->where('id', $pendingResetId)->values();
    if ($modalItems->isEmpty() && ! $resetAllPending) {
        $modalItems = collect([$modalWorkflows->firstWhere('id', $pendingResetId)])->filter();
    }
    $modalTitle = $resetAllPending
        ? 'تایید نصب و بازنشانی گردش کارهای ' . $moduleLabel
        : 'تایید بازنشانی گردش کار';
    $pendingDeactivateWorkflow = $pendingDeactivateId
        ? $modalWorkflows->firstWhere('id', $pendingDeactivateId)
        : null;
    $pendingDeactivateTrigger = $pendingDeactivateWorkflow?->triggers->first();
    $pendingDeactivateTriggerLabel = $pendingDeactivateTrigger
        ? WorkflowTriggerFormatter::label($pendingDeactivateTrigger)
        : 'بدون تریگر';
@endphp

<div dir="rtl"
     class="workflows-module-panel max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
     x-data="{
         confirmResetModalOpen: @entangle('resetModalOpen'),
         confirmDeactivateModalOpen: @entangle('deactivateModalOpen'),
         page: @entangle('page'),
         perPage: @entangle('perPage'),
         statusFilter: @entangle('statusFilter'),
         sortFilter: @entangle('sortFilter')
     }">

    @if(! $canView)
        <x-ui.alert variant="warning" title="عدم دسترسی">
            شما مجوز مشاهده گردش کارهای این ماژول را ندارید.
        </x-ui.alert>
    @else
        {{-- Page header --}}
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all space-y-3 sm:space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                                اتوماسیون و گردش کارهای {{ $moduleLabel }}
                            </h1>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <x-ui.filter-trigger target="workflows-filter" :active-count="$activeFiltersCount"/>

                    @if($canReset && $hasDefaults)
                        <x-ui.action-button
                            wire:click="requestResetAll"
                            wire:loading.attr="disabled"
                            variant="indigo"
                            size="md"
                            :responsive="true"
                            :label="'نصب یا بازنشانی ' . $faNum(count($defaultKeys)) . ' گردش کار'"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                        </x-ui.action-button>
                    @endif
                </div>
            </div>
        </header>

        @if($statusMessage)
            <x-ui.alert
                :variant="$statusType === 'error' ? 'error' : 'success'"
                :title="$statusType === 'error' ? 'خطا در عملیات' : 'عملیات موفق'"
                :dismissible="true"
                wire:key="workflow-status-{{ $statusType }}"
            >
                {{ $statusMessage }}
            </x-ui.alert>
        @endif

        {{-- KPI cards --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <x-ui.kpi-card label="کل گردش کارها" :value="$faNum($totalCount)" unit="گردش کار"
                           :subtitle="$faNum($activeCount) . ' فعال و ' . $faNum($inactiveCount) . ' غیرفعال'">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="فعال" :value="$faNum($activeCount)" variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="غیرفعال" :value="$faNum($inactiveCount)" variant="amber">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="پیشفرضهای ماژول" :value="$faNum(count($defaultKeys))" variant="sky">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Filter bar --}}
        <form wire:submit.prevent="$refresh">
            <x-ui.filter-bar id="workflows-filter" title="فیلتر و جستجوی گردش کارها"
                             grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end"
                             :show-apply-button="true">
                <div class="relative lg:col-span-4">
                    <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           wire:model.live.debounce.300ms="search"
                           placeholder="جستجو در نام، کلید یا توضیحات..."
                           class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                </div>

                <div class="lg:col-span-3">
                    <x-ui.select x-model="statusFilter" name="status" :options="$statusOptions" :value="$statusFilter"
                                 placeholder="همه وضعیتها" :searchable="false" :clearable="false"/>
                </div>

                <div class="lg:col-span-3">
                    <x-ui.select x-model="sortFilter" name="sort" :options="$sortOptions" :value="$sortFilter"
                                 placeholder="ترتیب نمایش" :searchable="false" :clearable="false"/>
                </div>

                <div class="flex items-center gap-1.5 lg:col-span-2 justify-end">
                    <button type="submit"
                            class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>اعمال فیلتر</span>
                    </button>
                    @if($activeFiltersCount > 0)
                        <button type="button" wire:click="resetFilters" title="پاکسازی فیلترها"
                                class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors shrink-0 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- List --}}
        @php
            $listTip = 'هر کارت یک گردش کار ماژول را نشان می‌دهد؛ برای دیدن مراحل، اقدام‌ها و آمار اجرا روی کارت یا فلش باز شدن آن بزنید.';
        @endphp
        <section class="space-y-4" aria-labelledby="workflows-list-title">
            <div class="flex flex-wrap items-center justify-between gap-2.5 px-0.5">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                    <h2 id="workflows-list-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        لیست گردش کارها</h2>
                    <x-ui.info-tip title="لیست گردش کارها" :text="$listTip" label="راهنمای لیست گردش کارها"/>
                </div>
                <x-ui.badge variant="indigo" size="md">{{ $faNum($workflows->total()) }} مورد</x-ui.badge>
            </div>

            @if($workflows->isEmpty())
                <div class="p-4 sm:p-6">
                    <x-ui.empty-state
                        :title="$activeFiltersCount > 0 ? 'گردش کار با این فیلترها یافت نشد' : 'هنوز گردش کاری ثبت نشده است'"
                        :description="$activeFiltersCount > 0 ? 'عبارت جستجو یا فیلترها را تغییر دهید.' : 'از دکمه نصب یا بازنشانی در بالای صفحه می‌توانید گردش کارهای پیش‌فرض ماژول را نصب کنید.'"
                    >
                        <x-slot:icon>
                            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.empty-state>
                </div>
            @else
                <div class="grid grid-cols-1 lg:grid-cols-2 items-start gap-4 sm:gap-5">
                    @foreach($workflows as $workflow)
                        @php
                            $isDefault = isset($defaultKeySet[$workflow->key]);
                            $activeRuns = (int) ($workflow->active_instances_count ?? 0);
                            $totalRuns = (int) ($workflow->instances_count ?? 0);
                            $hasActiveInstances = $activeRuns > 0;
                            $resetDisabled = ! $canReset || ! $isDefault || $hasActiveInstances;
                            $hasEditAction = $canEdit && Route::has('user.workflows.edit');
                            $hasMenu = $canToggle || $canReset || $hasEditAction;
                            $resetTitle = ! $canReset
                                ? 'شما مجوز بازنشانی گردش کار را ندارید.'
                                : (! $isDefault
                                    ? 'برای این گردش کار تعریف پیش‌فرضی وجود ندارد.'
                                    : ($hasActiveInstances
                                        ? 'این گردش کار نمونه فعال دارد و قابل بازنشانی نیست.'
                                        : 'بازنشانی به پیش‌فرض'));

                            $stages = $workflow->stages ?? collect();
                            $stagesCount = (int) ($workflow->stages_count ?? $stages->count());
                            $actionsCount = (int) $stages->sum(fn ($stage) => $stage->actions->count());
                            $actionLabelsUsed = $stages
                                ->flatMap(fn ($stage) => $stage->actions->map(fn ($action) => $actionLabels[$action->action_type] ?? $action->action_type))
                                ->filter()
                                ->unique()
                                ->values();
                            $actionsTip = $actionsCount > 0
                                ? 'اقدام‌های ثبت‌شده در مراحل این گردش کار: ' . $actionLabelsUsed->implode('، ')
                                : 'برای مراحل این گردش کار هنوز اقدامی ثبت نشده است.';
                            $workflowTip = $workflow->description ?: 'توضیحی برای این گردش کار ثبت نشده است.';
                            $createdFa = $workflow->created_at
                                ? $faNum(\Morilog\Jalali\Jalalian::fromDateTime($workflow->created_at)->format('Y/m/d'))
                                : '—';
                        @endphp

                        <x-ui.accordion-card
                            :title="$workflow->name"
                            :wrap-title="true"
                            variant="indigo"
                            class="flex flex-col"
                            header-class="px-4 sm:px-5 py-4"
                            body-class="px-4 sm:px-5 py-4 sm:py-5"
                            wire:key="workflow-card-{{ $workflow->id }}"
                        >
                            <x-slot:icon>
                                <span
                                    class="flex items-center justify-center w-10 h-10 rounded-xl border shrink-0 shadow-2xs {{ $workflow->is_active ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border-indigo-100 dark:border-indigo-800/50' : 'bg-gray-50 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400 border-gray-200/80 dark:border-gray-700/60' }}">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                </span>
                            </x-slot:icon>

                            <x-slot:badge>
                                <x-ui.badge :variant="$workflow->is_active ? 'emerald' : 'neutral'"
                                            :dot="$workflow->is_active">
                                    {{ $workflow->is_active ? 'فعال' : 'غیرفعال' }}
                                </x-ui.badge>
                            </x-slot:badge>

                            <x-slot:actions>
                                <x-ui.info-tip :title="$workflow->name" :text="$workflowTip" label="توضیحات گردش کار"/>

                                @if($hasMenu)
                                    <div class="relative inline-flex items-center shrink-0"
                                         wire:key="workflow-actions-{{ $workflow->id }}"
                                         x-data="{
                                             open: false,
                                             coords: { top: 0, left: 0 },
                                             toggle(el) {
                                                 if (this.open) { this.open = false; return; }
                                                 const rect = el.getBoundingClientRect();
                                                 const menuWidth = 224;
                                                 const menuHeight = 176;
                                                 const margin = 6;
                                                 const spaceBelow = window.innerHeight - rect.bottom;
                                                 let top = (spaceBelow >= menuHeight + margin || spaceBelow >= rect.top)
                                                     ? (rect.bottom + margin)
                                                     : (rect.top - menuHeight - margin);
                                                 let left = rect.left;
                                                 if (left + menuWidth > window.innerWidth - 12) { left = window.innerWidth - menuWidth - 12; }
                                                 if (left < 12) { left = 12; }
                                                 this.coords = { top: Math.round(top), left: Math.round(left) };
                                                 this.open = true;
                                             }
                                         }">
                                        <x-ui.action-button x-on:click.stop="toggle($el)" title="سایر اقدامات"
                                                            aria-label="سایر اقدامات" aria-haspopup="menu"
                                                            x-bind:aria-expanded="open">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                 viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      stroke-width="2"
                                                      d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"/>
                                            </svg>
                                        </x-ui.action-button>

                                        <div x-show="open"
                                             role="menu"
                                             @click.outside="open = false"
                                             @scroll.window.capture="open = false"
                                             @resize.window="open = false"
                                             @keydown.escape.window="open = false"
                                             x-transition:enter="transition ease-out duration-100"
                                             x-transition:enter-start="transform opacity-0 scale-95"
                                             x-transition:enter-end="transform opacity-100 scale-100"
                                             x-transition:leave="transition ease-in duration-75"
                                             x-transition:leave-start="transform opacity-100 scale-100"
                                             x-transition:leave-end="transform opacity-0 scale-95"
                                             :style="'top: ' + coords.top + 'px; left: ' + coords.left + 'px;'"
                                             style="display: none;"
                                             dir="rtl"
                                             class="fixed w-56 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/90 dark:border-gray-700/80 shadow-2xl py-1.5 z-[99999] text-xs font-bold divide-y divide-gray-100 dark:divide-gray-700/60">
                                            @if($hasEditAction)
                                                <div class="py-1">
                                                    <a href="{{ route('user.workflows.edit', $workflow) }}"
                                                       target="_blank" role="menuitem"
                                                       @click="open = false"
                                                       class="flex items-center gap-2 px-3.5 py-2 text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors">
                                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor"
                                                             viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  stroke-width="2"
                                                                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                                        </svg>
                                                        <span>ویرایش گردش کار</span>
                                                    </a>
                                                </div>
                                            @endif

                                            @if($canToggle)
                                                <div class="py-1">
                                                    @if($workflow->is_active)
                                                        <button type="button" role="menuitem"
                                                                @click="open = false"
                                                                wire:click="requestDeactivate({{ $workflow->id }})"
                                                                class="w-full flex items-center gap-2 px-3.5 py-2 text-start text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60 transition-colors cursor-pointer">
                                                            <svg class="w-4 h-4 text-gray-400 shrink-0"
                                                                 fill="none" stroke="currentColor"
                                                                 viewBox="0 0 24 24">
                                                                <path stroke-linecap="round"
                                                                      stroke-linejoin="round" stroke-width="2"
                                                                      d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                            </svg>
                                                            <span>غیرفعال‌سازی</span>
                                                        </button>
                                                    @else
                                                        <button type="button" role="menuitem"
                                                                @click="open = false"
                                                                wire:click="toggle({{ $workflow->id }})"
                                                                class="w-full flex items-center gap-2 px-3.5 py-2 text-start text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors cursor-pointer">
                                                            <svg class="w-4 h-4 shrink-0" fill="none"
                                                                 stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round"
                                                                      stroke-linejoin="round" stroke-width="2"
                                                                      d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                                                <path stroke-linecap="round"
                                                                      stroke-linejoin="round" stroke-width="2"
                                                                      d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                            </svg>
                                                            <span>فعال‌سازی مجدد</span>
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif

                                            @if($canReset)
                                                <div class="py-1">
                                                    <button type="button" role="menuitem" @click="open = false"
                                                            wire:click="requestReset({{ $workflow->id }})"
                                                            @disabled($resetDisabled)
                                                            title="{{ $resetTitle }}"
                                                            class="w-full flex items-center gap-2 px-3.5 py-2 text-start text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                                        <svg class="w-4 h-4 shrink-0" fill="none"
                                                             stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  stroke-width="2"
                                                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                        </svg>
                                                        <span>بازنشانی به پیش‌فرض</span>
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </x-slot:actions>

                            <div class="space-y-3.5">
                                {{-- Stats --}}
                                <div class="grid grid-cols-2 gap-2">
                                    <div
                                        class="flex items-center gap-2 rounded-xl border border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 px-2.5 py-2"
                                        title="تعداد مراحل این گردش کار">
                                        <span
                                            class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0 leading-tight">
                                            <div
                                                class="text-sm font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum($stagesCount) }}</div>
                                            <div
                                                class="text-[10px] font-bold text-gray-400 dark:text-gray-500 truncate">
                                                مراحل
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        class="flex items-center gap-2 rounded-xl border border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 px-2.5 py-2"
                                        title="{{ $actionsTip }}">
                                        <span
                                            class="w-7 h-7 rounded-lg bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0 leading-tight">
                                            <div
                                                class="text-sm font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum($actionsCount) }}</div>
                                            <div
                                                class="text-[10px] font-bold text-gray-400 dark:text-gray-500 truncate">
                                                اقدام‌ها
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        class="flex items-center gap-2 rounded-xl border px-2.5 py-2 {{ $hasActiveInstances ? 'border-amber-200/80 dark:border-amber-800/60 bg-amber-50/60 dark:bg-amber-950/20' : 'border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40' }}"
                                        title="تعداد نمونه‌های در حال اجرا؛ تا پایان آن‌ها امکان بازنشانی وجود ندارد">
                                        <span
                                            class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $hasActiveInstances ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400' : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400' }}">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0 leading-tight">
                                            <div
                                                class="text-sm font-black tabular-nums {{ $hasActiveInstances ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">{{ $faNum($activeRuns) }}</div>
                                            <div
                                                class="text-[10px] font-bold text-gray-400 dark:text-gray-500 truncate">
                                                در حال اجرا
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        class="flex items-center gap-2 rounded-xl border border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 px-2.5 py-2"
                                        title="تعداد کل نمونه‌های اجراشده این گردش کار (فعال، تکمیل‌شده و لغوشده)">
                                        <span
                                            class="w-7 h-7 rounded-lg bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center shrink-0">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </span>
                                        <div class="min-w-0 leading-tight">
                                            <div
                                                class="text-sm font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum($totalRuns) }}</div>
                                            <div
                                                class="text-[10px] font-bold text-gray-400 dark:text-gray-500 truncate">
                                                کل اجراها
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Stages and actions --}}
                                @if($stages->isNotEmpty())
                                    <div class="space-y-1.5">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500">مراحل و اقدام‌ها</span>
                                            <x-ui.info-tip title="مراحل و اقدام‌ها" :text="$actionsTip"
                                                           label="توضیحات مراحل و اقدام‌ها"/>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach($stages->take(2) as $stage)
                                                <span wire:key="workflow-stage-{{ $workflow->id }}-{{ $stage->id }}"
                                                      class="inline-flex max-w-full flex-wrap items-center gap-1.5 rounded-lg border border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 px-2 py-1 text-[10px] font-bold text-gray-600 dark:text-gray-300">
                                                    <svg class="w-3 h-3 text-gray-400 shrink-0" fill="none"
                                                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                                                         aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                                                    </svg>
                                                    <span class="max-w-40 truncate">{{ $stage->name }}</span>
                                                    @foreach($stage->actions as $action)
                                                        <x-ui.badge variant="indigo"
                                                                    size="sm">{{ $actionLabels[$action->action_type] ?? $action->action_type }}</x-ui.badge>
                                                    @endforeach
                                                </span>
                                            @endforeach
                                            @if($stages->count() > 2)
                                                <x-ui.badge variant="neutral" size="sm">
                                                    +{{ $faNum($stages->count() - 2) }} مرحله
                                                </x-ui.badge>
                                            @endif
                                        </div>
                                    </div>
                                @endif

                                @if($hasActiveInstances)
                                    <div
                                        class="flex items-start gap-2 rounded-xl border border-amber-200/70 dark:border-amber-800/50 bg-amber-50/70 dark:bg-amber-950/20 p-2.5 text-[11px] leading-relaxed text-amber-900 dark:text-amber-200">
                                        <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400"
                                             fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>این گردش کار اجرای در جریان دارد؛ تا پایان آن‌ها امکان بازنشانی وجود ندارد.</span>
                                    </div>
                                @endif

                                <div
                                    class="flex flex-wrap items-center gap-1.5 pt-3 border-t border-gray-100 dark:border-gray-700/50 text-[10px] text-gray-400 dark:text-gray-500 tabular-nums">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                         stroke="currentColor" stroke-width="2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>شناسه #{{ $faNum($workflow->id) }}</span>
                                    <span class="text-gray-300 dark:text-gray-600">•</span>
                                    <span>ایجاد: {{ $createdFa }}</span>
                                </div>
                            </div>
                        </x-ui.accordion-card>
                    @endforeach
                </div>

                <div
                    class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                    <x-ui.pagination
                        :alpine="true"
                        :total-expr="$workflows->total()"
                        :total-pages-expr="$workflows->lastPage()"
                        page-var="page"
                        per-page-var="perPage"
                        :alpine-per-page-options="[10, 15, 25, 50]"
                        storage-key="module_workflows_per_page"
                        :compact-when-single-page="true"
                    />
                </div>
            @endif
        </section>

        {{-- Confirmation modal: exact admin-pro ResellerHub design (x-ui.modal). --}}
        <x-ui.modal show="confirmResetModalOpen"
                    close="confirmResetModalOpen = false; $wire.cancelReset()"
                    max-width="max-w-lg"
                    panel-class="text-right"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="workflow-reset-modal-title">
            <div class="flex flex-col items-center gap-4">
                <div
                    class="shrink-0 flex items-center justify-center h-12 w-12 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div class="flex-1 text-center min-w-0">
                    <h3 class="text-base font-black text-gray-900 dark:text-white" id="workflow-reset-modal-title">
                        {{ $modalTitle }}
                    </h3>
                    <div class="mt-2.5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed space-y-2">
                        @if($resetAllPending)
                            <p>
                                آیا از اجرای عملیات نصب و بازنشانی <strong>{{ $faNum(count($defaultKeys)) }} گردش کار
                                    استاندارد {{ $moduleLabel }}</strong> اطمینان دارید؟
                            </p>
                            <p class="text-gray-600 dark:text-gray-300">
                                با تایید این مرحله، تمامی گردش کارهای زیر ثبت و مجدداً با سیستم مرکزی همگامسازی خواهند
                                شد. گردش کارهای دارای نمونه فعال بازنشانی نخواهند شد:
                            </p>
                        @else
                            <p>
                                آیا از بازنشانی <strong>{{ $modalItems->first()?->name ?? 'این گردش کار' }}</strong> به
                                حالت پیشفرض {{ $moduleLabel }} اطمینان دارید؟
                            </p>
                            <p class="text-gray-600 dark:text-gray-300">
                                با تایید این مرحله، مراحل، اکشنها و تریگرهای گردش کار به حالت پیشفرض بازگشته و گردش کار
                                فعال میشود.
                            </p>
                        @endif
                        <ul class="list-none space-y-1 text-gray-600 dark:text-gray-300 ps-1 font-medium flex flex-col items-center [&>li]:flex [&>li]:items-center [&>li]:gap-1">
                            @forelse($modalItems as $item)
                                <li wire:key="workflow-reset-item-{{ $item->id }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor"
                                         class="size-4 shrink-0 text-emerald-500">
                                        <path fill-rule="evenodd"
                                              d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z"
                                              clip-rule="evenodd"/>
                                    </svg>
                                    {{ $item->name }}
                                </li>
                            @empty
                                <li>
                                    {{ $resetAllPending
                                        ? 'گردش کارهای پیشفرض این ماژول هنوز ایجاد نشدهاند و با تایید نصب خواهند شد.'
                                        : 'هیچ گردش کار قابل بازنشانی یافت نشد.' }}
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>

            <div
                class="flex flex-col-reverse sm:flex-row sm:justify-center items-stretch sm:items-center gap-2 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button"
                        @click="confirmResetModalOpen = false"
                        wire:click="cancelReset"
                        class="h-10 inline-flex justify-center items-center px-4 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/60 dark:hover:bg-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 transition-colors cursor-pointer">
                    انصراف
                </button>
                <button type="button"
                        wire:click="confirmReset"
                        wire:loading.attr="disabled"
                        @disabled(! $resetAllPending && $modalItems->isEmpty())
                        class="h-10 inline-flex justify-center items-center gap-2 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-black text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ $resetAllPending ? 'بله، نصب و بازنشانی کن' : 'بله، بازنشانی کن' }}</span>
                </button>
            </div>
        </x-ui.modal>

        {{-- Deactivate confirmation modal --}}
        <x-ui.modal show="confirmDeactivateModalOpen"
                    close="confirmDeactivateModalOpen = false; $wire.cancelDeactivate()"
                    max-width="max-w-md"
                    panel-class="text-right"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="workflow-deactivate-modal-title"
                    @keydown.escape.window="confirmDeactivateModalOpen = false; $wire.cancelDeactivate()"
                    dir="rtl">
            <div class="space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span
                            class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                            id="workflow-deactivate-modal-title">
                            تأیید غیرفعالسازی گردش کار
                        </h3>
                    </div>
                    <button type="button"
                            @click="confirmDeactivateModalOpen = false"
                            wire:click="cancelDeactivate"
                            aria-label="بستن"
                            class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-900/40 text-start">
                    <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">
                        «{{ $pendingDeactivateWorkflow?->name ?? 'این گردش کار' }}»
                    </div>
                    <div class="flex items-center gap-2 flex-wrap mt-1.5 text-xs text-gray-400">
                        <span class="inline-flex items-center gap-1 min-w-0">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span class="truncate">{{ $pendingDeactivateTriggerLabel }}</span>
                        </span>
                        <span class="font-semibold text-gray-600 dark:text-gray-300">
                            {{ $faNum((int) ($pendingDeactivateWorkflow?->stages_count ?? 0)) }} مرحله
                        </span>
                    </div>
                </div>

                <div
                    class="p-3.5 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 text-xs text-amber-900 dark:text-amber-200 text-start leading-relaxed space-y-1.5">
                    <div class="font-bold flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none"
                             stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>نحوه عملکرد پس از غیرفعالسازی:</span>
                    </div>
                    <p>
                        این گردش کار برای رویدادها و تریگرهای جدید اجرا نخواهد شد؛ اما
                        <strong>مراحل، تریگرها و تنظیمات آن حذف نمیشوند</strong> و میتوانید هر زمان آن را دوباره فعال
                        کنید.
                    </p>
                </div>

                <div
                    class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                    <button type="button"
                            @click="confirmDeactivateModalOpen = false"
                            wire:click="cancelDeactivate"
                            class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                        انصراف
                    </button>
                    <button type="button"
                            wire:click="confirmDeactivate"
                            wire:loading.attr="disabled"
                            @disabled($pendingDeactivateId === null)
                            class="w-full sm:w-auto h-11 px-6 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2 disabled:opacity-50">
                        <svg wire:loading wire:target="confirmDeactivate" class="w-4 h-4 animate-spin shrink-0"
                             fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <svg wire:loading.remove wire:target="confirmDeactivate" class="w-4 h-4 shrink-0" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>بله، غیرفعال شود</span>
                    </button>
                </div>
            </div>
        </x-ui.modal>
    @endif
</div>
