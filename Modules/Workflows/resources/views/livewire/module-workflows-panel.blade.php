{{-- Dynamic automation tab for a single module.
     Visual language, card grid and confirmation modal mirror the shipped
     admin-pro ResellerHub automation tab exactly; all content is dynamic. --}}
@php
    $user = auth()->user();
    $canCreate = $user && ($user->can('workflows.manage') || $user->can('workflows.create'));
    $canEdit = $user && ($user->can('workflows.manage') || $user->can('workflows.edit'));
    $activeCount = $workflows->where('is_active', true)->count();
    $totalCount = $workflows->count();
    $defaultKeySet = array_flip($defaultKeys);
    $hasDefaults = !empty($defaultKeys);
    $moduleLabel = $meta['label'] ?? 'عمومی';

    $modalItems = $resetAllPending
        ? $workflows->filter(fn ($wf): bool => isset($defaultKeySet[$wf->key]))->values()
        : $workflows->where('id', $pendingResetId)->values();
    if ($modalItems->isEmpty() && ! $resetAllPending) {
        $modalItems = collect([$workflows->firstWhere('id', $pendingResetId)])->filter();
    }
    $modalTitle = $resetAllPending
        ? 'تایید نصب و بازنشانی گردش کارهای ' . $moduleLabel
        : 'تایید بازنشانی گردش کار';
    $pendingDeactivateWorkflow = $pendingDeactivateId
        ? $workflows->firstWhere('id', $pendingDeactivateId)
        : null;
    $pendingDeactivateTrigger = $pendingDeactivateWorkflow?->triggers->first();
    $pendingDeactivateTriggerLabel = $pendingDeactivateTrigger
        ? \Modules\Workflows\Support\WorkflowTriggerFormatter::label($pendingDeactivateTrigger)
        : 'بدون تریگر';
@endphp

<div dir="rtl" class="workflows-module-panel"
     x-data="{ confirmResetModalOpen: @entangle('resetModalOpen'), confirmDeactivateModalOpen: @entangle('deactivateModalOpen') }">
    @if(! $canView)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800 dark:border-amber-800/50 dark:bg-amber-950/30 dark:text-amber-300">
            شما مجوز مشاهده گردش کارهای این ماژول را ندارید.
        </div>
    @else
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs transition-all duration-200 p-4 sm:p-6 md:p-8 space-y-5 sm:space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-gray-100 dark:border-gray-700/60">
                <div class="flex items-center gap-3">
                    <span class="p-2.5 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/70 dark:border-indigo-800/50 rounded-xl shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                            اتوماسیون و گردش کارهای {{ $moduleLabel }}
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            مدیریت @fa($totalCount) گردش کار ماژول {{ $moduleLabel }}، شامل @fa($activeCount) گردش کار فعال
                        </p>
                    </div>
                </div>

                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0 w-full sm:w-auto">
                    @if(Route::has('user.workflows.index'))
                        <a href="{{ route('user.workflows.index', ['module' => $module]) }}"
                           target="_blank"
                           class="inline-flex items-center justify-center gap-1.5 h-10 px-3.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-gray-700/70 dark:hover:bg-gray-700 text-slate-700 dark:text-gray-200 border border-slate-200/80 dark:border-gray-600 text-xs font-bold transition-colors cursor-pointer whitespace-nowrap">
                            <span>مدیریت پیشرفته در گردش کارها</span>
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                            </svg>
                        </a>
                    @endif

                    @if($canReset && $hasDefaults)
                        <button type="button"
                                wire:click="requestResetAll"
                                wire:loading.attr="disabled"
                                class="inline-flex items-center justify-center gap-2 h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-xs transition-colors text-xs font-bold cursor-pointer group whitespace-nowrap disabled:opacity-50">
                            <svg class="w-4 h-4 group-hover:rotate-180 transition-transform duration-500 shrink-0" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                            </svg>
                            <span>نصب یا بازنشانی @fa(count($defaultKeys)) گردش کار</span>
                        </button>
                    @endif
                </div>
            </div>

            @if($statusMessage)
                <div class="rounded-xl px-4 py-3 text-xs font-bold flex items-start gap-2 border
                    {{ $statusType === 'error'
                        ? 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/30 dark:text-rose-300 dark:border-rose-800/50'
                        : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-300 dark:border-emerald-800/50' }}">
                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        @if($statusType === 'error')
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        @else
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        @endif
                    </svg>
                    <span>{{ $statusMessage }}</span>
                </div>
            @endif

            {{-- Dynamic workflow cards: one collapsed accordion per workflow, with
                 the same ⋮ actions menu pattern as the admin-pro packages list. --}}
            @if($workflows->isEmpty())
                <div class="p-10 text-center space-y-3">
                    <p class="text-sm font-bold text-gray-900 dark:text-white">هنوز گردش کاری برای {{ $moduleLabel }} ثبت نشده است.</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">از دکمه «نصب یا بازنشانی» می‌توانید گردش کارهای پیش‌فرض ماژول را نصب کنید.</p>
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-5">
                    @foreach($workflows as $workflow)
                        @php
                            $isDefault = isset($defaultKeySet[$workflow->key]);
                            $hasActiveInstances = ($workflow->active_instances_count ?? 0) > 0;
                            $resetDisabled = ! $canReset || ! $isDefault || $hasActiveInstances;
                            $resetTitle = ! $canReset
                                ? 'شما مجوز بازنشانی گردش کار را ندارید.'
                                : (! $isDefault
                                    ? 'برای این گردش کار تعریف پیش‌فرضی وجود ندارد.'
                                    : ($hasActiveInstances
                                        ? 'این گردش کار نمونه فعال دارد و قابل بازنشانی نیست.'
                                        : 'بازنشانی به پیش‌فرض'));
                            $trigger = $workflow->triggers->first();
                            $triggerLabel = $trigger
                                ? \Modules\Workflows\Support\WorkflowTriggerFormatter::label($trigger)
                                : 'بدون تریگر';
                            $stagesCount = (int) ($workflow->stages_count ?? 0);
                            $activeRuns = (int) ($workflow->active_instances_count ?? 0);
                            $hasEditAction = $canEdit && Route::has('user.workflows.edit');
                            $hasMenu = $canToggle || $canReset || $hasEditAction;
                        @endphp

                        <x-ui.accordion-card
                            wire:key="workflow-card-{{ $workflow->id }}"
                            :variant="$workflow->is_active ? 'emerald' : 'neutral'"
                            :subtitle="$triggerLabel"
                            :wrap-title="true"
                            bodyClass="p-4 sm:p-5 space-y-3.5"
                            class="h-fit">

                            <x-slot:icon>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                </svg>
                            </x-slot:icon>

                            <x-slot:heading>
                                <span title="{{ $workflow->name }}">{{ $workflow->name }}</span>
                            </x-slot:heading>

                            <x-slot:badge>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <x-ui.badge :variant="$workflow->is_active ? 'success' : 'neutral'" :dot="$workflow->is_active">
                                        {{ $workflow->is_active ? 'فعال' : 'غیرفعال' }}
                                    </x-ui.badge>
                                    @if($isDefault)
                                        <x-ui.badge variant="sky">پیش‌فرض</x-ui.badge>
                                    @endif
                                </div>
                            </x-slot:badge>

                            @if($hasMenu)
                                <x-slot:actions>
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
                                        <x-ui.action-button x-on:click.stop="toggle($el)" title="سایر اقدامات" aria-label="سایر اقدامات" aria-haspopup="menu" x-bind:aria-expanded="open">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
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
                                                        <a href="{{ route('user.workflows.edit', $workflow) }}" target="_blank" role="menuitem"
                                                           @click="open = false"
                                                           class="flex items-center gap-2 px-3.5 py-2 text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors">
                                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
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
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="requestDeactivate"
                                                                    class="w-full flex items-center gap-2 px-3.5 py-2 text-start text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60 transition-colors cursor-pointer disabled:opacity-50">
                                                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                                </svg>
                                                                <span>غیرفعال‌سازی</span>
                                                            </button>
                                                        @else
                                                            <button type="button" role="menuitem"
                                                                    @click="open = false"
                                                                    wire:click="toggle({{ $workflow->id }})"
                                                                    wire:loading.attr="disabled"
                                                                    wire:target="toggle"
                                                                    class="w-full flex items-center gap-2 px-3.5 py-2 text-start text-emerald-700 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-colors cursor-pointer disabled:opacity-50">
                                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                                </svg>
                                                                <span>فعال‌سازی مجدد</span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                @endif

                                                @if($canReset)
                                                    <div class="py-1">
                                                        <button type="button" role="menuitem"
                                                                @click="open = false"
                                                                wire:click="requestReset({{ $workflow->id }})"
                                                                wire:loading.attr="disabled"
                                                                wire:target="requestReset"
                                                                @disabled($resetDisabled)
                                                                title="{{ $resetTitle }}"
                                                                class="w-full flex items-center gap-2 px-3.5 py-2 text-start text-amber-700 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/40 transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed">
                                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                            </svg>
                                                            <span>بازنشانی به پیش‌فرض</span>
                                                        </button>
                                                    </div>
                                                @endif
                                            </div>
                                    </div>
                                </x-slot:actions>
                            @endif

                            @if($workflow->description)
                                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed line-clamp-2">
                                    {{ $workflow->description }}
                                </p>
                            @endif

                            {{-- Only the three decision-making values stay inside the card. --}}
                            <div class="rounded-xl border border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 p-3">
                                <div class="flex items-start gap-2">
                                    <span class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-[10px] text-gray-400 font-bold">تریگر شروع</div>
                                        <div class="text-xs font-bold text-gray-700 dark:text-gray-200 leading-relaxed break-words">{{ $triggerLabel }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40">
                                    <span class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                                        </svg>
                                    </span>
                                    <div class="leading-tight">
                                        <div class="text-sm font-black text-gray-900 dark:text-white">@fa($stagesCount)</div>
                                        <div class="text-[11px] text-gray-400 font-bold">مرحله</div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40">
                                    <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 {{ $hasActiveInstances ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400' : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400' }}">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                    </span>
                                    <div class="leading-tight">
                                        <div class="text-sm font-black {{ $hasActiveInstances ? 'text-amber-600 dark:text-amber-400' : 'text-gray-900 dark:text-white' }}">@fa($activeRuns)</div>
                                        <div class="text-[11px] text-gray-400 font-bold">در حال اجرا</div>
                                    </div>
                                </div>
                            </div>

                            @if($hasActiveInstances)
                                <div class="flex items-start gap-2 rounded-xl bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200/70 dark:border-amber-800/50 p-2.5 text-[11px] text-amber-900 dark:text-amber-200 leading-relaxed">
                                    <svg class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    <span>این گردش کار اجرای در جریان دارد؛ تا پایان آن‌ها امکان بازنشانی وجود ندارد.</span>
                                </div>
                            @endif
                        </x-ui.accordion-card>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Confirmation modal: exact admin-pro ResellerHub design (x-ui.modal). --}}
        <x-ui.modal show="confirmResetModalOpen"
                    close="confirmResetModalOpen = false; $wire.cancelReset()"
                    max-width="max-w-lg"
                    panel-class="text-right"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="workflow-reset-modal-title">
            <div class="flex flex-col items-center gap-4">
                <div class="shrink-0 flex items-center justify-center h-12 w-12 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400">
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
                                آیا از اجرای عملیات نصب و بازنشانی <strong>@fa(count($defaultKeys)) گردش کار استاندارد {{ $moduleLabel }}</strong> اطمینان دارید؟
                            </p>
                            <p class="text-gray-600 dark:text-gray-300">
                                با تایید این مرحله، تمامی گردش کارهای زیر ثبت و مجدداً با سیستم مرکزی همگامسازی خواهند شد. گردش کارهای دارای نمونه فعال بازنشانی نخواهند شد:
                            </p>
                        @else
                            <p>
                                آیا از بازنشانی <strong>{{ $modalItems->first()?->name ?? 'این گردش کار' }}</strong> به حالت پیشفرض {{ $moduleLabel }} اطمینان دارید؟
                            </p>
                            <p class="text-gray-600 dark:text-gray-300">
                                با تایید این مرحله، مراحل، اکشنها و تریگرهای گردش کار به حالت پیشفرض بازگشته و گردش کار فعال میشود.
                            </p>
                        @endif
                        <ul class="list-none space-y-1 text-gray-600 dark:text-gray-300 ps-1 font-medium flex flex-col items-center [&>li]:flex [&>li]:items-center [&>li]:gap-1">
                            @forelse($modalItems as $item)
                                <li wire:key="workflow-reset-item-{{ $item->id }}">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 16" fill="currentColor" class="size-4 shrink-0 text-emerald-500">
                                        <path fill-rule="evenodd" d="M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z" clip-rule="evenodd" />
                                    </svg>
                                    {{ $item->name }}
                                </li>
                            @empty
                                <li>
                                    {{ $resetAllPending
                                        ? 'گردش کارهای پیش‌فرض این ماژول هنوز ایجاد نشده‌اند و با تایید نصب خواهند شد.'
                                        : 'هیچ گردش کار قابل بازنشانی یافت نشد.' }}
                                </li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-center items-stretch sm:items-center gap-2 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button"
                        @click="confirmResetModalOpen = false"
                        wire:click="cancelReset"
                        wire:loading.attr="disabled"
                        wire:target="confirmReset"
                        class="h-10 inline-flex justify-center items-center px-4 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/60 dark:hover:bg-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 transition-colors cursor-pointer disabled:opacity-50">
                    انصراف
                </button>
                <button type="button"
                        wire:click="confirmReset"
                        wire:loading.attr="disabled"
                        wire:target="confirmReset"
                        @disabled(! $resetAllPending && $modalItems->isEmpty())
                        title="{{ ! $resetAllPending && $modalItems->isEmpty() ? 'موردی برای بازنشانی وجود ندارد.' : '' }}"
                        class="h-10 inline-flex justify-center items-center gap-2 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-xs font-black text-white shadow-xs transition-colors cursor-pointer disabled:opacity-50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                    <span>{{ $resetAllPending ? 'بله، نصب و بازنشانی کن' : 'بله، بازنشانی کن' }}</span>
                </button>
            </div>
        </x-ui.modal>

        {{-- Deactivate confirmation modal: admin-pro ResellerHub package
             status-modal design (x-ui.modal), adapted for workflows. --}}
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
                        <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </span>
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white" id="workflow-deactivate-modal-title">
                            تأیید غیرفعال‌سازی گردش کار
                        </h3>
                    </div>
                    <button type="button"
                            @click="confirmDeactivateModalOpen = false"
                            wire:click="cancelDeactivate"
                            aria-label="بستن"
                            class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Target workflow preview --}}
                <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-900/40 text-start">
                    <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">
                        «{{ $pendingDeactivateWorkflow?->name ?? 'این گردش کار' }}»
                    </div>
                    <div class="flex items-center gap-2 flex-wrap mt-1.5 text-xs text-gray-400">
                        <span class="inline-flex items-center gap-1 min-w-0">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                            <span class="truncate">{{ $pendingDeactivateTriggerLabel }}</span>
                        </span>
                        <span class="font-semibold text-gray-600 dark:text-gray-300">
                            @fa((int) ($pendingDeactivateWorkflow?->stages_count ?? 0)) مرحله
                        </span>
                        @if(($pendingDeactivateWorkflow?->active_instances_count ?? 0) > 0)
                            <span class="font-semibold text-amber-600 dark:text-amber-400">
                                @fa((int) $pendingDeactivateWorkflow->active_instances_count) در حال اجرا
                            </span>
                        @endif
                    </div>
                </div>

                {{-- Explanatory notice --}}
                <div class="p-3.5 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 text-xs text-amber-900 dark:text-amber-200 text-start leading-relaxed space-y-1.5">
                    <div class="font-bold flex items-center gap-1.5">
                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>نحوه عملکرد پس از غیرفعال‌سازی:</span>
                    </div>
                    <p>
                        این گردش کار برای رویدادها و تریگرهای جدید اجرا نخواهد شد؛ اما
                        <strong>مراحل، تریگرها و تنظیمات آن حذف نمی‌شوند</strong> و می‌توانید هر زمان آن را دوباره فعال کنید.
                    </p>
                </div>

                {{-- Footer --}}
                <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                    <button type="button"
                            @click="confirmDeactivateModalOpen = false"
                            wire:click="cancelDeactivate"
                            wire:loading.attr="disabled"
                            wire:target="confirmDeactivate"
                            class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer disabled:opacity-50">
                        انصراف
                    </button>
                    <button type="button"
                            wire:click="confirmDeactivate"
                            wire:loading.attr="disabled"
                            wire:target="confirmDeactivate"
                            @disabled($pendingDeactivateId === null)
                            title="{{ $pendingDeactivateId === null ? 'گردش کاری برای غیرفعال کردن انتخاب نشده است.' : '' }}"
                            class="w-full sm:w-auto h-11 px-6 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2 disabled:opacity-50">
                        <svg wire:loading wire:target="confirmDeactivate" class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        <svg wire:loading.remove wire:target="confirmDeactivate" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>بله، غیرفعال شود</span>
                    </button>
                </div>
            </div>
        </x-ui.modal>
    @endif
</div>
