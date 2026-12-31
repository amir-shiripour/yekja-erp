@extends('layouts.user')

@php
    /** @noinspection SqlResolve */
    use App\Models\Tenant;
    use App\Support\WidgetRegistry;
    use App\Models\WidgetSetting;
    use App\Models\UserDashboardSetting;
    use App\Tenancy\Scopes\TenantScope;
    use App\Tenancy\TenantManager;
    use Modules\ResellerHub\App\Services\Onboarding\OnboardingStateService;
    use Modules\ResellerHub\App\Models\ResellerSetting;

    $title = 'داشبورد';
    $allWidgets = WidgetRegistry::all();
    $userWidgetsKeys = [];
    $userLayout = [];

    if(auth()->check()) {
        $user = auth()->user();

        $roleIds = method_exists($user, 'roles')
            ? $user->roles()->pluck('id')
            : collect();

        if ($roleIds->isNotEmpty()) {
            // rows without a tenant are meant for every sub-account, so the automatic tenant filter would hide them
            $userWidgetsKeys = WidgetSetting::withoutGlobalScope(TenantScope::class)
                ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $user->tenant_id))
                ->whereIn('role_id', $roleIds)
                ->where('is_active', true)
                ->pluck('widget_key')
                ->unique()
                ->toArray();
        }

        $dashboardSetting = UserDashboardSetting::where('user_id', $user->id)->first();
        if ($dashboardSetting && !empty($dashboardSetting->layout)) {
            $userLayout = $dashboardSetting->layout;
        }
    }

    $authorizedWidgets = [];
    foreach($allWidgets as $key => $widget) {
        $enabledForRole = in_array($widget['key'], $userWidgetsKeys, true);
        $hasPermission = true;
        if (!empty($widget['permission']) && auth()->check()) {
            $hasPermission = auth()->user()->can($widget['permission']);
        }

        if ($enabledForRole && $hasPermission) {
            $authorizedWidgets[$key] = $widget;
        }
    }

    $sortedWidgets = [];
    $hiddenWidgets = [];
    $renderList = [];

    if (!empty($userLayout)) {
        foreach ($userLayout as $item) {
            if (isset($authorizedWidgets[$item['key']])) {
                $widget = $authorizedWidgets[$item['key']];
                $widget['visible'] = $item['visible'] ?? true;
                $widget['colSpan'] = $item['colSpan'] ?? 1;
                $widget['rowSpan'] = $item['rowSpan'] ?? 1;

                $renderList[] = $widget;

                if (!$widget['visible']) {
                    $hiddenWidgets[$item['key']] = $widget;
                }

                unset($authorizedWidgets[$item['key']]);
            }
        }
    }

    foreach ($authorizedWidgets as $widget) {
        $widget['visible'] = true;

        if ($widget['key'] === 'today_reminders') {
             $widget['colSpan'] = 2;
        } else {
             $widget['colSpan'] = 1;
        }
        $widget['rowSpan'] = 1;

        $renderList[] = $widget;
    }

    $tenantForDashboard = app()->bound(TenantManager::class) ? app(TenantManager::class)->getTenant() : null;
    if (!$tenantForDashboard && auth()->check()) {
        $tenantForDashboard = auth()->user()->tenant;
        if (!$tenantForDashboard && auth()->user()->tenant_id) {
            $tenantForDashboard = Tenant::find(auth()->user()->tenant_id);
        }
    }

    $isOnboardingActive = false;
    $shouldRenderTourWidget = false;
    if ($tenantForDashboard && !empty($tenantForDashboard->reseller_id) && class_exists(OnboardingStateService::class)) {
        try {
            $stateService = app(OnboardingStateService::class);
            $onboardingProgress = $stateService->getTenantProgress($tenantForDashboard);
            $tourConfig = ResellerSetting::getOnboardingTourConfig($tenantForDashboard->reseller_id);
            $isDismissedOrPostponed = $stateService->isTourDismissedOrPostponed($tenantForDashboard);
            $isTourCompleted = $tenantForDashboard->isOnboardingCompleted();

            $isOnboardingActive = ($tourConfig['enabled'] ?? true)
                && !($onboardingProgress['is_finished'] ?? false)
                && !empty($onboardingProgress['total'])
                && !$isTourCompleted
                && !$isDismissedOrPostponed;

            $shouldRenderTourWidget = ($tourConfig['enabled'] ?? true)
                && !$isTourCompleted
                && !$isDismissedOrPostponed;
        } catch (\Throwable $e) {
            $isOnboardingActive = false;
            $shouldRenderTourWidget = false;
        }
    }
@endphp

@section('content')
    <div x-data="dashboardManager(@js($renderList), @js($hiddenWidgets))" class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8">

        {{-- Header Card --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all space-y-3 sm:space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2.5 sm:gap-6">
                @if($isOnboardingActive)
                    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                        <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h1 class="text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight break-words">
                                راه‌اندازی سامانه CRM
                            </h1>
                        </div>
                    </div>
                @else
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                            <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                                پیشخوان و داشبورد
                            </h1>
                            <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                نمای کلی وضعیت سیستم و ویجت‌های کاربردی
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="toggleEditMode()"
                        class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all active:scale-95 whitespace-nowrap shrink-0 cursor-pointer"
                        :class="editMode
                            ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/25 hover:bg-indigo-700'
                            : 'bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-200 border border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700'"
                    >
                        <svg x-show="!editMode" class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                        <svg x-show="editMode" x-cloak class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span class="hidden sm:inline" x-text="editMode ? 'ذخیره چیدمان' : 'شخصی‌سازی داشبورد'"></span>
                        <span class="sm:hidden" x-text="editMode ? 'ذخیره' : 'شخصی‌سازی'"></span>
                    </button>
                @endif
            </div>
        </header>

        @includeIf('resellerhub::partials.unpaid-order-banner')

        @if($shouldRenderTourWidget)
            @livewire('resellerhub.onboarding-widget')
            @include('resellerhub::partials.prevent-double-submit')
        @elseif(!empty($isTourCompleted) && ($tourConfig['enabled'] ?? true))
            @includeIf('resellerhub::livewire.dashboard.steps.finish', ['tenant' => $tenantForDashboard])
        @endif

        @if(!$isOnboardingActive)
            {{-- Hidden Widgets Tray (Edit Mode) --}}
            <div x-show="editMode && Object.keys(hiddenWidgets).length > 0"
                 x-cloak
                 x-transition
                 class="bg-indigo-50/70 dark:bg-indigo-950/20 border-2 border-dashed border-indigo-200 dark:border-indigo-800/60 rounded-2xl p-4 sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-3.5">
                    <div class="flex items-center gap-2">
                        <span class="flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-100 text-indigo-600 dark:bg-indigo-900/50 dark:text-indigo-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                            </svg>
                        </span>
                        <h3 class="text-xs sm:text-sm font-black text-indigo-950 dark:text-indigo-100">ویجت‌های مخفی شده</h3>
                    </div>
                    <span class="text-[11px] font-medium text-indigo-600 dark:text-indigo-400">برای افزودن به داشبورد کلیک کنید</span>
                </div>

                <div class="flex flex-wrap gap-2.5">
                    <template x-for="(widget, key) in hiddenWidgets" :key="key">
                        <button
                            type="button"
                            @click="showWidget(key)"
                            class="group inline-flex items-center gap-2 px-3.5 py-2 bg-white dark:bg-gray-900 rounded-xl border border-indigo-100 dark:border-gray-700 shadow-2xs hover:border-indigo-500 dark:hover:border-indigo-500 transition-all cursor-pointer"
                        >
                            <svg class="w-4 h-4 text-gray-400 group-hover:text-indigo-500 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            <span class="text-xs font-bold text-gray-700 dark:text-gray-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors"
                                  x-text="widget.label || widget.key"></span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- Widgets Grid --}}
            <div
                x-ref="grid"
                class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6 grid-flow-row-dense items-start"
            >
                @foreach($renderList as $widget)
                    @php
                        $colClass = '';
                        if ($widget['colSpan'] == 2) $colClass = 'md:col-span-2 lg:col-span-2';
                        elseif ($widget['colSpan'] == 3) $colClass = 'md:col-span-2 lg:col-span-3';
                        else $colClass = 'col-span-1';

                        $rowClass = '';
                        if ($widget['rowSpan'] == 2) $rowClass = 'row-span-2';
                        else $rowClass = 'row-span-1';
                    @endphp
                    <div
                        class="widget-card group relative flex flex-col bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs transition-all duration-300 hover:shadow-md {{ !$widget['visible'] ? 'hidden' : '' }} {{ $colClass }} {{ $rowClass }}"
                        :class="{'ring-2 ring-indigo-500 ring-offset-4 ring-offset-gray-50 dark:ring-offset-gray-950 cursor-move scale-[0.98] opacity-90 hover:opacity-100 hover:scale-100': editMode}"
                        data-key="{{ $widget['key'] }}"
                        data-colspan="{{ $widget['colSpan'] }}"
                        data-rowspan="{{ $widget['rowSpan'] }}"
                        id="widget-{{ $widget['key'] }}"
                    >
                        <div x-show="editMode"
                             x-cloak
                             class="absolute inset-0 z-10 bg-white/10 dark:bg-black/10 backdrop-blur-[1px] rounded-2xl cursor-move flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                            <div class="bg-white dark:bg-gray-800 px-3 py-1.5 rounded-xl shadow-lg border border-gray-200/80 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 flex items-center gap-2">
                                <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                                </svg>
                                <span>جابجایی</span>
                            </div>
                        </div>

                        <div x-show="editMode"
                             x-cloak
                             class="relative z-20 px-4 py-3 border-b border-gray-100 dark:border-gray-800 flex items-center justify-between gap-2 bg-gray-50/90 dark:bg-gray-800/80 rounded-t-2xl backdrop-blur-sm">
                            <div class="flex items-center gap-2 text-gray-700 dark:text-gray-200 min-w-0">
                                <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                                <span class="text-xs font-bold truncate">{{ $widget['label'] ?? $widget['key'] }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 shrink-0">
                                <div class="flex items-center bg-white dark:bg-gray-900 rounded-lg p-0.5 border border-gray-200 dark:border-gray-700">
                                    <button type="button" @click="changeSize('{{ $widget['key'] }}', 1, 1)"
                                            class="px-2 py-1 text-[10px] font-bold rounded-md hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300 transition-colors cursor-pointer"
                                            title="کوچک (1x1)">1x1
                                    </button>
                                    <button type="button" @click="changeSize('{{ $widget['key'] }}', 2, 1)"
                                            class="px-2 py-1 text-[10px] font-bold rounded-md hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300 transition-colors cursor-pointer"
                                            title="عریض (2x1)">2x1
                                    </button>
                                    <button type="button" @click="changeSize('{{ $widget['key'] }}', 1, 2)"
                                            class="px-2 py-1 text-[10px] font-bold rounded-md hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300 transition-colors cursor-pointer"
                                            title="بلند (1x2)">1x2
                                    </button>
                                    <button type="button" @click="changeSize('{{ $widget['key'] }}', 2, 2)"
                                            class="px-2 py-1 text-[10px] font-bold rounded-md hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300 transition-colors hidden md:block cursor-pointer"
                                            title="بزرگ (2x2)">2x2
                                    </button>
                                    <button type="button" @click="changeSize('{{ $widget['key'] }}', 3, 1)"
                                            class="px-2 py-1 text-[10px] font-bold rounded-md hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-600 dark:text-gray-300 transition-colors hidden lg:block cursor-pointer"
                                            title="تمام عرض (3x1)">3x1
                                    </button>
                                </div>

                                <button type="button" @click="hideWidget('{{ $widget['key'] }}')"
                                        class="text-gray-400 hover:text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 p-1.5 rounded-lg transition-all cursor-pointer"
                                        title="مخفی کردن">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="p-4 sm:p-5 flex-1">
                            @include($widget['view'])
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Empty State --}}
            <div x-show="!editMode && document.querySelectorAll('.widget-card:not(.hidden)').length === 0"
                 x-cloak
                 class="p-10 rounded-2xl border-2 border-dashed border-gray-200 dark:border-gray-800 bg-white/60 dark:bg-gray-900/40 text-center">
                <x-ui.empty-state
                    title="داشبورد شما خالی است"
                    description="هیچ ویجتی برای نمایش وجود ندارد. برای افزودن ویجت‌ها روی دکمه شخصی‌سازی کلیک کنید."
                >
                    <button type="button" @click="toggleEditMode()"
                            class="mt-4 inline-flex items-center gap-2 px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-xs sm:text-sm font-bold hover:bg-indigo-700 transition-all shadow-xs shadow-indigo-600/20 active:scale-95 cursor-pointer">
                        <span>شخصی‌سازی داشبورد</span>
                    </button>
                </x-ui.empty-state>
            </div>
        @endif

    </div>

    <script>
        function dashboardManager(allWidgets, initialHidden) {
            return {
                editMode: false,
                widgetsMap: allWidgets.reduce((acc, w) => {
                    acc[w.key] = w;
                    return acc;
                }, {}),
                hiddenWidgets: initialHidden,
                sortable: null,

                init() {
                    if (this.$refs.grid && typeof Sortable !== 'undefined') {
                        this.sortable = new Sortable(this.$refs.grid, {
                            animation: 200,
                            disabled: true,
                            ghostClass: 'opacity-40',
                            dragClass: 'cursor-grabbing',
                            onEnd: () => {
                            }
                        });
                    }
                },

                toggleEditMode() {
                    this.editMode = !this.editMode;

                    if (this.sortable) {
                        this.sortable.option("disabled", !this.editMode);
                    }

                    if (!this.editMode) {
                        this.saveLayout();
                    }
                },

                hideWidget(key) {
                    const el = document.getElementById('widget-' + key);
                    if (el) {
                        el.classList.add('scale-90', 'opacity-0');
                        setTimeout(() => {
                            el.classList.add('hidden');
                            el.classList.remove('scale-90', 'opacity-0');

                            if (this.widgetsMap[key]) {
                                this.hiddenWidgets[key] = this.widgetsMap[key];
                            }
                        }, 200);
                    }
                },

                showWidget(key) {
                    const el = document.getElementById('widget-' + key);
                    if (el) {
                        el.classList.remove('hidden');
                        delete this.hiddenWidgets[key];

                        el.scrollIntoView({behavior: 'smooth', block: 'center'});
                        el.classList.add('ring-4', 'ring-emerald-500', 'scale-105');
                        setTimeout(() => el.classList.remove('ring-4', 'ring-emerald-500', 'scale-105'), 600);
                    }
                },

                changeSize(key, cols, rows) {
                    const el = document.getElementById('widget-' + key);
                    if (el) {
                        el.classList.remove('col-span-1', 'md:col-span-2', 'lg:col-span-2', 'lg:col-span-3', 'row-span-1', 'row-span-2');

                        if (cols === 2) {
                            el.classList.add('md:col-span-2', 'lg:col-span-2');
                        } else if (cols === 3) {
                            el.classList.add('md:col-span-2', 'lg:col-span-3');
                        } else {
                            el.classList.add('col-span-1');
                        }

                        if (rows === 2) {
                            el.classList.add('row-span-2');
                        } else {
                            el.classList.add('row-span-1');
                        }

                        el.setAttribute('data-colspan', cols);
                        el.setAttribute('data-rowspan', rows);

                        setTimeout(() => {
                        }, 50);
                    }
                },

                saveLayout() {
                    const grid = this.$refs.grid;
                    const items = Array.from(grid.children);
                    const layout = items.map(item => {
                        const key = item.getAttribute('data-key');
                        const isHidden = item.classList.contains('hidden');
                        const colSpan = parseInt(item.getAttribute('data-colspan') || 1);
                        const rowSpan = parseInt(item.getAttribute('data-rowspan') || 1);
                        return {
                            key: key,
                            visible: !isHidden,
                            colSpan: colSpan,
                            rowSpan: rowSpan
                        };
                    });

                    fetch('{{ route("user.dashboard.update-layout") }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({layout: layout})
                    })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                window.dispatchEvent(new CustomEvent('notify', {
                                    detail: {type: 'success', text: 'چیدمان داشبورد با موفقیت ذخیره شد'}
                                }));
                            }
                        })
                        .catch(error => {
                            console.error('Error:', error);
                            window.dispatchEvent(new CustomEvent('notify', {
                                detail: {type: 'error', text: 'خطا در ذخیره چیدمان'}
                            }));
                        });
                }
            }
        }
    </script>
@endsection
