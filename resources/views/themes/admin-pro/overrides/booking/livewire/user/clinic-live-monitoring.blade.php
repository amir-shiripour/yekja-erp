@section('title', 'مانیتورینگ زنده')

@php
    $lp = $labelProvider ?? config('booking.labels.provider', 'ارائه‌دهنده');
    $lps = $labelProviders ?? config('booking.labels.providers', 'ارائه‌دهندگان');
    $ls = $labelService ?? config('booking.labels.service', 'سرویس');
    $lss = $labelServices ?? config('booking.labels.services', 'سرویس‌ها');
    $tz = config('booking.timezones.schedule', 'Asia/Tehran');
    $nowUtc = now('UTC');

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $canViewAllProviders = auth()->user()
        ? app(\Modules\Booking\Services\ClinicMonitoringService::class)->canViewAllAppointments(auth()->user())
        : false;
    $canManageQuickStatus = $quickStatusEnabled
        && (auth()->user()?->can('booking.appointments.edit') || auth()->user()?->can('booking.appointments.manage'));

    $providerSelectOptions = [];
    if ($canViewAllProviders) {
        $providerSelectOptions[] = ['value' => '', 'label' => 'همه ' . $lps];
    }
    foreach ($providers as $provItem) {
        $providerSelectOptions[] = ['value' => (string) $provItem->id, 'label' => $provItem->name];
    }

    $serviceSelectOptions = [['value' => '', 'label' => 'همه ' . $lss]];
    foreach ($services as $srvItem) {
        $serviceSelectOptions[] = ['value' => (string) $srvItem->id, 'label' => $srvItem->name];
    }

    $statusSelectOptions = [
        ['value' => '', 'label' => 'همه وضعیت‌ها'],
        ['value' => 'DELAYED', 'label' => 'نوبت‌های دارای تاخیر'],
    ];
    foreach ($statusesList as $statusKey => $meta) {
        $statusSelectOptions[] = ['value' => (string) $statusKey, 'label' => $meta['label'] ?? (string) $statusKey];
    }

    $datePreset = $datePreset ?? 'today';
    $datePresetOptions = [
        ['value' => 'today', 'label' => 'امروز'],
        ['value' => 'tomorrow', 'label' => 'فردا'],
        ['value' => 'week', 'label' => 'این هفته'],
        ['value' => 'month', 'label' => 'این ماه'],
        ['value' => 'custom', 'label' => 'تاریخ دلخواه'],
    ];

    $activeMonitoringFilters = count(array_filter([
        $datePreset !== 'today' ? $datePreset : null,
        $canViewAllProviders ? $selectedProviderId : null,
        $selectedServiceId,
        $selectedStatus,
        trim((string) $searchQuery),
    ], fn ($v) => !empty($v)));

    $boardBadgeCount = empty($selectedProviderId)
        ? (is_countable($providersSummary) ? count($providersSummary) : 0)
        : (($activePatients?->count() ?? 0) + ($lobbyPatients?->count() ?? 0));

    $monitoringTabs = [
        [
            'key' => 'board',
            'label' => 'پایش زنده اتاق‌ها و صف',
            'short' => 'اتاق‌ها و صف',
            'badge' => $faNum($boardBadgeCount),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>',
        ],
        [
            'key' => 'appointments',
            'label' => 'جریان نوبت‌های امروز',
            'short' => 'جریان نوبت‌ها',
            'badge' => $faNum($appointments->count()),
            'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>',
        ],
    ];
@endphp

<div
     x-data="{
         activeTab: sessionStorage.getItem('booking_monitoring_tab') || 'board',
         _pollTimer: null,
         setTab(t) {
             this.activeTab = t;
             try { sessionStorage.setItem('booking_monitoring_tab', t); } catch (e) {}
         },
         init() {
             if (window.Echo) return;
             this._pollTimer = setInterval(() => {
                 if (!document.hidden) $wire.refreshMonitoring();
             }, {{ max(5, (int) $pollInterval) * 1000 }});
         },
         destroy() { if (this._pollTimer) clearInterval(this._pollTimer); }
     }"
     class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">

    {{-- هشدارهای اعلان و تغییر وضعیت --}}
    @if ($toastSuccess)
        <div x-data="{ show: true }"
             x-show="show"
             x-init="setTimeout(() => { show = false; $wire.set('toastSuccess', null); }, 6000)">
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true"
                        x-on:click.capture="if ($event.target.closest('[aria-label]')) $wire.set('toastSuccess', null)">
                {{ $toastSuccess }}
            </x-ui.alert>
        </div>
    @endif

    @if ($toastError)
        <div x-data="{ show: true }"
             x-show="show"
             x-init="setTimeout(() => { show = false; $wire.set('toastError', null); }, 7000)">
            <x-ui.alert variant="danger" title="بروز خطا" :dismissible="true"
                        x-on:click.capture="if ($event.target.closest('[aria-label]')) $wire.set('toastError', null)">
                {{ $toastError }}
            </x-ui.alert>
        </div>
    @endif

    {{-- هدر استاندارد admin-pro --}}
    <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-3 sm:space-y-4">

        <div class="flex items-center justify-between gap-2.5 sm:gap-6">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <rect x="2" y="3" width="20" height="14" rx="2" />
                        <line x1="8" y1="21" x2="16" y2="21" stroke-linecap="round" />
                        <line x1="12" y1="17" x2="12" y2="21" stroke-linecap="round" />
                        <path d="M7 10l3 3l2 -4l3 3" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <div class="min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            مانیتورینگ زنده
                        </h1>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                <x-ui.filter-trigger target="booking-monitoring-filter" :active-count="$activeMonitoringFilters" />

                <button wire:click="refreshMonitoring"
                        wire:target="refreshMonitoring"
                        wire:loading.attr="disabled"
                        type="button"
                        title="به‌روزرسانی داده‌ها"
                        aria-label="به‌روزرسانی داده‌ها"
                        class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200/80 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-xs font-bold shadow-2xs transition-all active:scale-95 cursor-pointer disabled:opacity-60 whitespace-nowrap">
                    <svg wire:loading.class="animate-spin" wire:target="refreshMonitoring" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span class="hidden sm:inline" wire:loading.remove wire:target="refreshMonitoring">به‌روزرسانی</span>
                    <span class="hidden sm:inline" wire:loading wire:target="refreshMonitoring">در حال بروزرسانی...</span>
                </button>

                @canany(['booking.appointments.create', 'booking.appointments.manage'])
                    <a href="{{ route('user.booking.appointments.create') }}"
                       title="ثبت نوبت جدید"
                       aria-label="ثبت نوبت جدید"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span class="hidden sm:inline">ثبت نوبت جدید</span>
                    </a>
                @endcanany

                <a href="{{ route('user.booking.appointments.index') }}"
                   title="لیست نوبت‌ها"
                   aria-label="لیست نوبت‌ها"
                   class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                    </svg>
                    <span class="hidden lg:inline">لیست نوبت‌ها</span>
                </a>

                <a href="{{ route('user.booking.schedule.index') }}"
                   title="برنامه زمانی"
                   aria-label="برنامه زمانی"
                   class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3 sm:py-2.5 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800/60 text-sky-700 dark:text-sky-300 hover:bg-sky-100 dark:hover:bg-sky-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span class="hidden lg:inline">برنامه زمانی</span>
                </a>
            </div>
        </div>
    </header>

    {{-- نوار فیلترها مشابه سایر صفحات admin-pro --}}
    <x-ui.filter-bar id="booking-monitoring-filter"
                     title="فیلترهای مانیتورینگ زنده"
                     grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
        @php
            $isCustomDatePreset = ($datePreset ?? 'today') === 'custom';
            $searchColSpan = $isCustomDatePreset
                ? ($canViewAllProviders ? 'sm:col-span-2 lg:col-span-2' : 'sm:col-span-2 lg:col-span-3')
                : ($canViewAllProviders ? 'sm:col-span-2 lg:col-span-4' : 'sm:col-span-2 lg:col-span-5');
        @endphp

        {{-- جستجوی سریع مراجع --}}
        <div class="{{ $searchColSpan }} relative">
            <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 pointer-events-none">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </span>
            <input type="text"
                   wire:model.live.debounce.300ms="searchQuery"
                   placeholder="جستجوی نام، تلفن، کدملی یا پرونده..."
                   class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 ps-10 {{ !empty($searchQuery) ? 'pe-8' : 'pe-3.5' }} py-2.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all outline-hidden">
            @if(!empty($searchQuery))
                <button wire:click="$set('searchQuery', '')"
                        type="button"
                        title="پاکسازی جستجو"
                        aria-label="پاکسازی جستجو"
                        class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-gray-400 hover:text-rose-500 cursor-pointer">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>

        {{-- فیلتر بازه زمانی --}}
        <div class="sm:col-span-1 lg:col-span-2"
             wire:key="mon-preset-box"
             @date_preset-changed.stop="if (typeof $event.detail === 'string' && $event.detail !== '' && $wire.datePreset !== $event.detail) { $wire.set('datePreset', $event.detail); }">
            <x-ui.select
                name="date_preset"
                :options="$datePresetOptions"
                :value="$datePreset ?? 'today'"
                dynamic-value="$wire.datePreset || 'today'"
                placeholder="بازه زمانی"
                :searchable="false"
                :clearable="false"
            />
        </div>

        {{-- انتخابگر تاریخ دلخواه (فقط وقتی کاربر «تاریخ دلخواه» را انتخاب کند) --}}
        @if($isCustomDatePreset)
            <div class="sm:col-span-1 lg:col-span-2 relative"
                 wire:key="mon-custom-date"
                 x-init="$nextTick(() => { if (window.jalaliDatepicker && typeof window.jalaliDatepicker.startWatch === 'function') { window.jalaliDatepicker.startWatch({ selector: '[data-jdp-only-date]', minDate: 'attr' }); } })">
                <input type="text"
                       wire:model.live="selectedDateJalali"
                       data-jdp
                       data-jdp-only-date
                       autocomplete="off"
                       placeholder="تاریخ دلخواه (1405/06/14)"
                       x-on:jdp:change="$el.dispatchEvent(new Event('input', { bubbles: true }))"
                       class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 ps-3.5 pe-9 py-2.5 text-xs font-bold text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all dir-ltr text-right cursor-pointer">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </span>
            </div>
        @endif

        {{-- فیلتر ارائه‌دهنده --}}
        @if($canViewAllProviders)
            <div class="sm:col-span-1 lg:col-span-2"
                 wire:key="mon-provider-box"
                 @selected_provider_id-changed.stop="if (typeof $event.detail === 'string') { const next = $event.detail !== '' ? Number($event.detail) : null; if ($wire.selectedProviderId !== next) $wire.set('selectedProviderId', next); }">
                <x-ui.select
                    name="selected_provider_id"
                    :options="$providerSelectOptions"
                    :value="$selectedProviderId ? (string) $selectedProviderId : ''"
                    dynamic-value="$wire.selectedProviderId ? String($wire.selectedProviderId) : ''"
                    :placeholder="'همه ' . $lps"
                    :searchPlaceholder="'جستجوی ' . $lp . '...'"
                    :clearable="true"
                />
            </div>
        @endif

        {{-- فیلتر سرویس --}}
        <div class="sm:col-span-1 lg:col-span-2"
             wire:key="mon-service-box"
             @selected_service_id-changed.stop="if (typeof $event.detail === 'string') { const next = $event.detail !== '' ? Number($event.detail) : null; if ($wire.selectedServiceId !== next) $wire.set('selectedServiceId', next); }">
            <x-ui.select
                name="selected_service_id"
                :options="$serviceSelectOptions"
                :value="$selectedServiceId ? (string) $selectedServiceId : ''"
                dynamic-value="$wire.selectedServiceId ? String($wire.selectedServiceId) : ''"
                :placeholder="'همه ' . $lss"
                :searchPlaceholder="'جستجوی ' . $ls . '...'"
                :clearable="true"
            />
        </div>

        {{-- فیلتر وضعیت + دکمه پاکسازی فیلترها مشابه سایر صفحات --}}
        <div class="flex items-center gap-1.5 {{ $canViewAllProviders ? 'sm:col-span-1 lg:col-span-2' : 'sm:col-span-1 lg:col-span-3' }}">
            <div class="flex-1 min-w-0"
                 wire:key="mon-status-box"
                 @selected_status-changed.stop="if (typeof $event.detail === 'string' && $wire.selectedStatus !== $event.detail) { $wire.set('selectedStatus', $event.detail); }">
                <x-ui.select
                    name="selected_status"
                    :options="$statusSelectOptions"
                    :value="(string) $selectedStatus"
                    dynamic-value="$wire.selectedStatus ?? ''"
                    placeholder="همه وضعیت‌ها"
                    :searchable="false"
                    :clearable="true"
                />
            </div>

            @if($activeMonitoringFilters > 0)
                <button wire:click="resetFilters"
                        type="button"
                        class="inline-flex items-center justify-center p-2.5 rounded-xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 text-xs font-bold hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors cursor-pointer shrink-0"
                        title="پاکسازی فیلترها"
                        aria-label="پاکسازی فیلترها">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>
    </x-ui.filter-bar>

    {{-- ۴ کارت خلاصه آماری با کامپوننت <x-ui.kpi-card> --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <x-ui.kpi-card
            label="کل نوبت‌های روز"
            :value="$faNum($statusCounts['total'])"
            unit="نوبت"
            :subtitle="'تاییدشده: ' . $faNum($statusCounts['confirmed']) . ' • در انتظار: ' . $faNum($statusCounts['waiting'])"
            variant="indigo"
            role="button"
            wire:click="$set('selectedStatus', '')"
            class="cursor-pointer select-none outline-none focus:outline-none focus-visible:outline-none {{ empty($selectedStatus) ? 'ring-2 ring-indigo-500/30' : '' }}">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card
            label="حاضر و در حال انجام"
            :value="$faNum($statusCounts['attended'] + ($statusCounts['in_progress'] ?? 0))"
            unit="نفر"
            :subtitle="'حاضر در لابی: ' . $faNum($statusCounts['attended']) . ' • در اتاق: ' . $faNum($statusCounts['in_progress'] ?? 0)"
            variant="emerald"
            role="button"
            wire:click="$set('selectedStatus', '{{ $selectedStatus === 'IN_PROGRESS' ? '' : 'IN_PROGRESS' }}')"
            class="cursor-pointer select-none outline-none focus:outline-none focus-visible:outline-none {{ $selectedStatus === 'IN_PROGRESS' ? 'ring-2 ring-emerald-500/30' : '' }}">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card
            label="دارای تاخیر"
            :value="$faNum($statusCounts['delayed'])"
            unit="نوبت"
            :subtitle="$statusCounts['delayed'] > 0 ? 'نیازمند پیگیری فوری' : 'بدون تاخیر در صف'"
            variant="amber"
            role="button"
            wire:click="$set('selectedStatus', '{{ $selectedStatus === 'DELAYED' ? '' : 'DELAYED' }}')"
            class="cursor-pointer select-none outline-none focus:outline-none focus-visible:outline-none {{ $selectedStatus === 'DELAYED' ? 'ring-2 ring-amber-500/30' : '' }}">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>

        <x-ui.kpi-card
            label="انجام شده"
            :value="$faNum($statusCounts['done'])"
            unit="نوبت"
            :subtitle="'عدم حضور: ' . $faNum($statusCounts['noshow']) . ' • لغو: ' . $faNum($statusCounts['cancelled'])"
            variant="sky"
            role="button"
            wire:click="$set('selectedStatus', '{{ $selectedStatus === 'DONE' ? '' : 'DONE' }}')"
            class="cursor-pointer select-none outline-none focus:outline-none focus-visible:outline-none {{ $selectedStatus === 'DONE' ? 'ring-2 ring-sky-500/30' : '' }}">
            <x-slot:icon>
                <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>
        </x-ui.kpi-card>
    </div>

    {{-- کانتینر دوتبه با <x-ui.responsive-tabs> --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs">
        <x-ui.responsive-tabs
            :tabs="$monitoringTabs"
            active-var="activeTab"
            select-fn="setTab"
            :primary-count="2"
        />

        {{-- تب ۱: پایش زنده اتاق‌ها و صف --}}
        <div x-show="activeTab === 'board'" class="p-4 sm:p-6 space-y-6">
            {{-- مراجعین حاضر در سالن انتظار (Waiting Lobby Queue) --}}
            @if($lobbyPatients && $lobbyPatients->isNotEmpty())
                <section class="bg-teal-50/70 dark:bg-teal-950/25 border border-teal-200/80 dark:border-teal-800/60 p-4 sm:p-5 rounded-2xl space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-block w-2.5 h-2.5 rounded-full bg-teal-500 shrink-0"></span>
                            <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                                مراجعین حاضر در سالن انتظار ({{ $faNum($lobbyPatients->count()) }} نفر)
                            </h2>
                        </div>
                        <span class="text-xs font-bold text-teal-700 dark:text-teal-300">
                            ورود ثبت شده و منتظر فراخوانی
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                        @foreach($lobbyPatients as $lobbyApt)
                            @php
                                $waitLobbyMins = $lobbyApt->entry_at_utc ? (int) $nowUtc->diffInMinutes($lobbyApt->entry_at_utc) : 0;
                            @endphp
                            <div class="bg-white dark:bg-gray-800 p-4 rounded-xl border border-teal-100 dark:border-teal-900/50 shadow-2xs flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-10 h-10 rounded-xl bg-teal-50 dark:bg-teal-900/40 text-teal-700 dark:text-teal-300 border border-teal-100 dark:border-teal-800/60 flex items-center justify-center font-black text-xs shrink-0">
                                        {{ mb_substr($lobbyApt->client?->full_name ?? 'م', 0, 1) }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white truncate">
                                            {{ $lobbyApt->client?->full_name ?? 'مراجع بدون نام' }}
                                            @if($lobbyApt->client?->case_number)
                                                <span class="text-[10px] text-gray-400 font-normal">#{{ $lobbyApt->client->case_number }}</span>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                            <span>{{ $lp }}: <strong>{{ $lobbyApt->provider?->name ?? '—' }}</strong></span>
                                            <span class="mx-1">•</span>
                                            <span>{{ $lobbyApt->service?->name ?? '—' }}</span>
                                        </div>
                                        <div class="text-[10px] text-teal-600 dark:text-teal-400 mt-1 font-bold tabular-nums flex items-center gap-2 flex-wrap">
                                            <span>نوبت: {{ $lobbyApt->start_at_utc ? $faNum($lobbyApt->start_at_utc->timezone($tz)->format('H:i')) : '—' }}</span>
                                            <span>•</span>
                                            <span>ورود: {{ $lobbyApt->entry_at_utc ? $faNum($lobbyApt->entry_at_utc->timezone($tz)->format('H:i')) : '—' }} ({{ $faNum($waitLobbyMins) }} د)</span>
                                        </div>
                                    </div>
                                </div>

                                @if($quickStatusEnabled)
                                    <div class="flex flex-col gap-1.5 shrink-0">
                                        <button wire:click="startVisit({{ $lobbyApt->id }})"
                                                type="button"
                                                title="فراخوانی و شروع خدمت"
                                                class="px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-teal-600 hover:bg-teal-700 transition flex items-center gap-1 shadow-2xs cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                            </svg>
                                            <span>شروع</span>
                                        </button>
                                        <button wire:click="finishVisit({{ $lobbyApt->id }})"
                                                type="button"
                                                class="px-2 py-1 rounded-lg text-[10px] font-bold text-sky-600 dark:text-sky-400 hover:bg-sky-50 dark:hover:bg-sky-900/30 transition text-center cursor-pointer">
                                            ثبت اتمام
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- تابلوی پایش اتاق‌ها و ارائه‌دهندگان --}}
            @if(empty($selectedProviderId) && $providersSummary)
                <section class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                            <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                                تابلوی پایش اتاق‌ها و {{ $lps }}
                            </h2>
                        </div>
                        <span class="text-xs text-gray-500 dark:text-gray-400">
                            پایش هوشمند جریان خدمت، تاخیرها و مراجعین هم‌زمان هر اتاق
                        </span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
                        @foreach($providersSummary as $pSummary)
                            @php
                                $p = $pSummary['provider'];
                                $pActives = $pSummary['active_patients'] ?? collect();
                                $pNexts = $pSummary['next_patients'] ?? collect();
                                $pNext = $pSummary['next_patient'];
                                $pTotal = $pSummary['total'];
                                $pDone = $pSummary['done'];
                            @endphp
                            <div class="bg-white dark:bg-gray-800 rounded-2xl border {{ $pActives->isNotEmpty() ? 'border-emerald-200 dark:border-emerald-800/70' : 'border-gray-200/80 dark:border-gray-700/60' }} p-5 flex flex-col justify-between transition hover:shadow-xs">
                                <div class="space-y-3.5">
                                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="w-10 h-10 rounded-xl {{ $pActives->isNotEmpty() ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200/70 dark:border-emerald-800/60' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700' }} flex items-center justify-center font-black text-sm shrink-0">
                                                {{ mb_substr($p->name, 0, 1) }}
                                            </span>
                                            <div class="min-w-0">
                                                <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $p->name }}</h3>
                                                <div class="flex items-center gap-1.5 text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">
                                                    <span>کل: <strong>{{ $faNum($pTotal) }}</strong></span>
                                                    <span>•</span>
                                                    <span>انجام‌شده: <strong>{{ $faNum($pDone) }}</strong></span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="shrink-0">
                                            @if($pActives->count() > 1)
                                                <x-ui.badge variant="emerald" :dot="true" size="xs">
                                                    {{ $faNum($pActives->count()) }} مراجع هم‌زمان
                                                </x-ui.badge>
                                            @elseif($pActives->count() === 1)
                                                <x-ui.badge variant="emerald" :dot="true" size="xs">
                                                    در حال ارائه خدمت
                                                </x-ui.badge>
                                            @elseif($pTotal > 0)
                                                <x-ui.badge variant="indigo" size="xs">اتاق آماده</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="neutral" size="xs">بدون نوبت</x-ui.badge>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- مراجعین فعلی در اتاق --}}
                                    <div class="bg-gray-50/80 dark:bg-gray-900/40 p-3.5 rounded-xl space-y-2">
                                        <span class="text-[11px] font-bold text-gray-600 dark:text-gray-300 block">
                                            {{ $pActives->count() > 1 ? 'مراجعین هم‌زمان در اتاق (' . $faNum($pActives->count()) . ' نفر):' : 'مراجع فعلی در اتاق:' }}
                                        </span>

                                        @if($pActives->isNotEmpty())
                                            <div class="space-y-2">
                                                @foreach($pActives as $pActItem)
                                                    @php
                                                        $actElapsed = $pActItem->entry_at_utc ? (int) $nowUtc->diffInMinutes($pActItem->entry_at_utc) : 0;
                                                        $actSlotDuration = $pActItem->start_at_utc && $pActItem->end_at_utc ? (int) $pActItem->start_at_utc->diffInMinutes($pActItem->end_at_utc) : 30;
                                                        $actIsOverrun = $actElapsed > $actSlotDuration;
                                                    @endphp
                                                    <div class="p-2.5 rounded-xl bg-white dark:bg-gray-800 border {{ $actIsOverrun ? 'border-amber-300 dark:border-amber-800/80' : 'border-gray-100 dark:border-gray-700/70' }} flex items-center justify-between gap-2">
                                                        <div class="min-w-0">
                                                            <div class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 truncate">
                                                                <span class="truncate">{{ $pActItem->client?->full_name ?? 'مراجع بدون نام' }}</span>
                                                                @if($pActItem->client?->case_number)
                                                                    <span class="text-[10px] text-gray-400 shrink-0">#{{ $pActItem->client->case_number }}</span>
                                                                @endif
                                                            </div>
                                                            <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 flex flex-wrap items-center gap-1.5 tabular-nums">
                                                                <span>{{ $pActItem->service?->name ?? '—' }}</span>
                                                                <span>•</span>
                                                                <span class="text-indigo-600 dark:text-indigo-400 font-bold">{{ $pActItem->start_at_utc ? $faNum($pActItem->start_at_utc->timezone($tz)->format('H:i')) : '—' }}</span>
                                                                @if($pActItem->entry_at_utc)
                                                                    <span>•</span>
                                                                    <span class="{{ $actIsOverrun ? 'text-amber-600 dark:text-amber-400 font-bold' : 'text-emerald-600 dark:text-emerald-400' }}">
                                                                        {{ $faNum($actElapsed) }} د
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        @if($quickStatusEnabled)
                                                            <button wire:click="finishVisit({{ $pActItem->id }})"
                                                                    type="button"
                                                                    title="اتمام نوبت این مراجع"
                                                                    class="px-2.5 py-1 text-[11px] font-bold text-white bg-sky-600 hover:bg-sky-700 rounded-lg shadow-2xs transition cursor-pointer shrink-0">
                                                                اتمام
                                                            </button>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="text-xs text-gray-400 dark:text-gray-500 py-1">
                                                در حال حاضر مراجعی در این اتاق حضور ندارد.
                                            </p>
                                        @endif
                                    </div>

                                    {{-- نوبت بعدی در صف --}}
                                    <div class="bg-gray-50/80 dark:bg-gray-900/40 p-3.5 rounded-xl space-y-2">
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="font-bold text-gray-600 dark:text-gray-300">نوبت بعدی در صف:</span>
                                            @if($pNext)
                                                <span class="text-indigo-600 dark:text-indigo-400 font-bold tabular-nums">
                                                    {{ $pNext->start_at_utc ? $faNum($pNext->start_at_utc->timezone($tz)->format('H:i')) : '—' }}
                                                </span>
                                            @endif
                                        </div>

                                        @if($pNext)
                                            @php
                                                $pNextDeclaredDelay = 0;
                                                if (preg_match('/\[اعلام تاخیر مراجع: \+(\d+) دقیقه\]/', (string) $pNext->notes, $pdm)) {
                                                    $pNextDeclaredDelay = (int) $pdm[1];
                                                }
                                                $pNextEstArrival = $pNextDeclaredDelay > 0 && $pNext->start_at_utc ? $pNext->start_at_utc->copy()->addMinutes($pNextDeclaredDelay)->timezone($tz)->format('H:i') : null;
                                                $pNextIsLate = empty($pNext->entry_at_utc) && $pNext->start_at_utc && $pNext->start_at_utc < $nowUtc;
                                                $pNextLateMins = $pNextIsLate ? (int) $nowUtc->diffInMinutes($pNext->start_at_utc) : 0;
                                            @endphp
                                            <div class="flex items-center justify-between gap-2">
                                                <div class="min-w-0">
                                                    <div class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                                        <span class="truncate">{{ $pNext->client?->full_name ?? 'مراجع بدون نام' }}</span>
                                                        @if($pNext->entry_at_utc)
                                                            <x-ui.badge variant="emerald" size="xs">حاضر در لابی</x-ui.badge>
                                                        @elseif($pNextDeclaredDelay > 0)
                                                            <x-ui.badge variant="amber" size="xs">تاخیر +{{ $faNum($pNextDeclaredDelay) }}د (~{{ $faNum($pNextEstArrival) }})</x-ui.badge>
                                                        @elseif($pNextIsLate)
                                                            <x-ui.badge variant="amber" size="xs">تاخیر +{{ $faNum($pNextLateMins) }}د</x-ui.badge>
                                                        @endif
                                                    </div>
                                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                                        <span>{{ $ls }}: {{ $pNext->service?->name ?? '—' }}</span>
                                                        @if($pNexts->count() > 1)
                                                            <span class="text-indigo-500 font-bold mr-1">(+{{ $faNum($pNexts->count() - 1) }} دیگر)</span>
                                                        @endif
                                                    </div>
                                                </div>

                                                @if($quickStatusEnabled)
                                                    <div class="flex items-center gap-1 shrink-0" x-data="{ openDelayMenu: false }">
                                                        <button wire:click="startVisit({{ $pNext->id }})"
                                                                type="button"
                                                                class="px-2.5 py-1 text-[11px] font-bold text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-900/30 hover:bg-teal-100 rounded-lg transition cursor-pointer">
                                                            فراخوانی
                                                        </button>
                                                        <div class="relative">
                                                            <button @click="openDelayMenu = !openDelayMenu"
                                                                    type="button"
                                                                    title="ثبت یا ویرایش اعلام تاخیر"
                                                                    class="p-1.5 rounded-lg text-amber-700 bg-amber-50 hover:bg-amber-100 dark:bg-amber-900/30 dark:text-amber-300 text-[10px] font-bold border border-amber-200 dark:border-amber-800 flex items-center gap-0.5 cursor-pointer">
                                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>
                                                                <span>{{ $pNextDeclaredDelay > 0 ? '+' . $faNum($pNextDeclaredDelay) . 'د' : 'تاخیر' }}</span>
                                                            </button>
                                                            <div x-show="openDelayMenu"
                                                                 @click.outside="openDelayMenu = false"
                                                                 x-cloak
                                                                 class="absolute left-0 top-full mt-1 w-36 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-200 dark:border-gray-700 p-1.5 z-30 text-[11px] space-y-1">
                                                                <div class="text-[10px] font-bold text-gray-400 px-2 py-0.5">اعلام تاخیر:</div>
                                                                <button wire:click="recordClientDelay({{ $pNext->id }}, 15); openDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-900/30 text-amber-800 dark:text-amber-300 cursor-pointer">+۱۵ دقیقه</button>
                                                                <button wire:click="recordClientDelay({{ $pNext->id }}, 30); openDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-900/30 text-amber-800 dark:text-amber-300 cursor-pointer">+۳۰ دقیقه</button>
                                                                <button wire:click="recordClientDelay({{ $pNext->id }}, 45); openDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-900/30 text-amber-800 dark:text-amber-300 cursor-pointer">+۴۵ دقیقه</button>
                                                                <button wire:click="recordClientDelay({{ $pNext->id }}, 60); openDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-900/30 text-amber-800 dark:text-amber-300 cursor-pointer">+۱ ساعت</button>
                                                                @if($pNextDeclaredDelay > 0)
                                                                    <button wire:click="clearClientDelay({{ $pNext->id }}); openDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-900/30 text-rose-600 font-bold border-t border-gray-100 dark:border-gray-700 mt-1 pt-1 cursor-pointer">حذف تاخیر</button>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <p class="text-xs text-gray-400 dark:text-gray-500 py-1">نوبت بعدی در صف ثبت نشده است.</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-4 pt-3 border-t border-gray-200/60 dark:border-gray-700/60">
                                    <button wire:click="selectProvider({{ $p->id }})"
                                            type="button"
                                            class="w-full py-2 px-3 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 hover:bg-indigo-50 hover:text-indigo-600 hover:border-indigo-200 dark:hover:bg-indigo-950/50 dark:hover:text-indigo-300 text-xs font-bold text-gray-700 dark:text-gray-200 transition flex items-center justify-center gap-1.5 cursor-pointer">
                                        <span>مدیریت و مشاهده صف {{ $p->name }}</span>
                                        <svg class="w-3.5 h-3.5 rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @else
                {{-- نمای متمرکز برای یک ارائه‌دهنده خاص --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- مراجعین فعلی --}}
                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-emerald-200/80 dark:border-emerald-800/60 p-5 sm:p-6 flex flex-col justify-between">

                        <div>
                            <div class="flex items-center justify-between pb-4 border-b border-gray-200/60 dark:border-gray-700/60">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                                        مراجع فعلی (در حال دریافت خدمت)
                                    </h2>
                                </div>
                                @if($activePatients && $activePatients->count() > 1)
                                    <x-ui.badge variant="emerald" size="xs">{{ $faNum($activePatients->count()) }} مراجع هم‌زمان</x-ui.badge>
                                @elseif($activePatient)
                                    <x-ui.badge variant="emerald" size="xs">در حال ارائه خدمت</x-ui.badge>
                                @endif
                            </div>

                            @if($activePatients && $activePatients->isNotEmpty())
                                <div class="mt-5 space-y-4">
                                    @foreach($activePatients as $activeItem)
                                        @php
                                            $itemElapsed = $activeItem->entry_at_utc ? (int) $nowUtc->diffInMinutes($activeItem->entry_at_utc) : 0;
                                            $itemSlotDur = $activeItem->start_at_utc && $activeItem->end_at_utc ? (int) $activeItem->start_at_utc->diffInMinutes($activeItem->end_at_utc) : 30;
                                            $itemOverrun = $itemElapsed > $itemSlotDur;
                                            $lateCheckin = $activeItem->entry_at_utc && $activeItem->start_at_utc && $activeItem->entry_at_utc > $activeItem->start_at_utc ? (int) $activeItem->entry_at_utc->diffInMinutes($activeItem->start_at_utc) : 0;
                                        @endphp
                                        <div class="{{ $activePatients->count() > 1 ? 'p-4 rounded-xl border border-gray-200/70 dark:border-gray-700 bg-white dark:bg-gray-800' : '' }} space-y-3">
                                            <div class="flex items-center justify-between gap-3">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-100 dark:border-emerald-800/50 flex items-center justify-center font-black text-base shrink-0">
                                                        {{ mb_substr($activeItem->client?->full_name ?? 'م', 0, 1) }}
                                                    </span>
                                                    <div class="min-w-0">
                                                        <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">
                                                            {{ $activeItem->client?->full_name ?? 'مراجع بدون نام' }}
                                                        </h3>
                                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 dir-ltr text-right tabular-nums">
                                                            {{ $activeItem->client?->phone ?? '—' }}
                                                        </p>
                                                    </div>
                                                </div>

                                                <div class="flex flex-col items-end gap-1 shrink-0">
                                                    @if($activeItem->client?->case_number)
                                                        <x-ui.badge variant="neutral" size="xs">#{{ $activeItem->client->case_number }}</x-ui.badge>
                                                    @endif
                                                    @if($activeItem->entry_at_utc)
                                                        <x-ui.badge :variant="$itemOverrun ? 'amber' : 'emerald'" size="xs">
                                                            مدت حضور: {{ $faNum($itemElapsed) }} دقیقه
                                                        </x-ui.badge>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                                <div class="bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                                    <span class="text-gray-400 block mb-0.5 text-[10px]">ساعت نوبت</span>
                                                    <span class="font-black text-indigo-600 dark:text-indigo-400 tabular-nums">
                                                        {{ $activeItem->start_at_utc ? $faNum($activeItem->start_at_utc->timezone($tz)->format('H:i')) : '—' }}
                                                    </span>
                                                </div>

                                                <div class="bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                                    <span class="text-gray-400 block mb-0.5 text-[10px]">ساعت ثبت ورود</span>
                                                    @if($activeItem->entry_at_utc)
                                                        <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                                                            {{ $faNum($activeItem->entry_at_utc->timezone($tz)->format('H:i')) }}
                                                            @if($lateCheckin > 5)
                                                                <span class="text-[10px] text-amber-500">({{ $faNum($lateCheckin) }}د)</span>
                                                            @endif
                                                        </span>
                                                    @else
                                                        <span class="font-bold text-amber-500 text-[11px]">ثبت نشده</span>
                                                    @endif
                                                </div>

                                                <div class="bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                                    <span class="text-gray-400 block mb-0.5 text-[10px]">{{ $ls }}</span>
                                                    <span class="font-bold text-gray-800 dark:text-gray-200 truncate block">{{ $activeItem->service?->name ?? '—' }}</span>
                                                </div>

                                                <div class="bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                                    <span class="text-gray-400 block mb-0.5 text-[10px]">{{ $lp }}</span>
                                                    <span class="font-bold text-gray-800 dark:text-gray-200 truncate block">{{ $activeItem->provider?->name ?? '—' }}</span>
                                                </div>
                                            </div>

                                            @if($activeItem->notes)
                                                <div class="bg-amber-50/60 dark:bg-amber-900/20 p-2.5 rounded-xl border border-amber-100 dark:border-amber-800/40 text-[11px] text-amber-800 dark:text-amber-200">
                                                    <span class="font-bold">یادداشت نوبت:</span>
                                                    <span>{{ $activeItem->notes }}</span>
                                                </div>
                                            @endif

                                            @if($canManageQuickStatus && $activePatients->count() > 1)
                                                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-gray-200/60 dark:border-gray-700/60">
                                                    <button wire:click="finishVisit({{ $activeItem->id }})"
                                                            type="button"
                                                            class="flex-1 min-w-[100px] px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-sky-600 hover:bg-sky-700 transition flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                        <span>اتمام خدمت این مراجع</span>
                                                    </button>
                                                    <button wire:click="changeStatus({{ $activeItem->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW }}')"
                                                            type="button"
                                                            class="px-2.5 py-1.5 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 transition cursor-pointer">
                                                        عدم حضور
                                                    </button>
                                                    <button wire:click="changeStatus({{ $activeItem->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN }}')"
                                                            type="button"
                                                            class="px-2.5 py-1.5 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/30 transition cursor-pointer">
                                                        لغو
                                                    </button>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="py-10">
                                    <x-ui.empty-state
                                        title="در حال حاضر مراجعی در اتاق حضور ندارد"
                                        description="با ثبت ورود یا فراخوانی نوبت بعدی، خدمت را آغاز کنید."
                                    />
                                </div>
                            @endif
                        </div>

                        @if($activePatients && $activePatients->count() === 1 && $canManageQuickStatus)
                            @php $singleActive = $activePatients->first(); @endphp
                            <div class="mt-6 pt-4 border-t border-gray-200/60 dark:border-gray-700/60 flex flex-wrap gap-2">
                                <button wire:click="finishVisit({{ $singleActive->id }})"
                                        type="button"
                                        class="flex-1 min-w-[120px] px-3 py-2 rounded-xl text-xs font-bold text-white bg-sky-600 hover:bg-sky-700 transition flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <span>اتمام خدمت</span>
                                </button>
                                @if(empty($singleActive->entry_at_utc))
                                    <button wire:click="checkIn({{ $singleActive->id }})"
                                            type="button"
                                            class="px-3 py-2 rounded-xl text-xs font-bold text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-900/30 hover:bg-teal-100 transition cursor-pointer">
                                        ثبت ورود
                                    </button>
                                @endif
                                <button wire:click="changeStatus({{ $singleActive->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW }}')"
                                        type="button"
                                        class="px-3 py-2 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 transition cursor-pointer">
                                    عدم حضور
                                </button>
                                <button wire:click="changeStatus({{ $singleActive->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN }}')"
                                        type="button"
                                        class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/30 transition cursor-pointer">
                                    لغو نوبت
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- نفر بعدی در صف --}}
                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-indigo-200/80 dark:border-indigo-800/60 p-5 sm:p-6 flex flex-col justify-between">

                        <div>
                            <div class="flex items-center justify-between pb-4 border-b border-gray-200/60 dark:border-gray-700/60">
                                <div class="flex items-center gap-2">
                                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">نوبت بعدی در صف</h2>
                                </div>
                                @if($nextInQueue)
                                    @php
                                        $nextDeclaredDelay = 0;
                                        if (preg_match('/\[اعلام تاخیر مراجع: \+(\d+) دقیقه\]/', (string) $nextInQueue->notes, $ndm)) {
                                            $nextDeclaredDelay = (int) $ndm[1];
                                        }
                                        $nextEstArrival = $nextDeclaredDelay > 0 && $nextInQueue->start_at_utc ? $nextInQueue->start_at_utc->copy()->addMinutes($nextDeclaredDelay)->timezone($tz)->format('H:i') : null;
                                        $nextIsDelayed = empty($nextInQueue->entry_at_utc) && $nextInQueue->start_at_utc && $nextInQueue->start_at_utc < $nowUtc;
                                        $nextDelayMins = $nextIsDelayed ? (int) $nowUtc->diffInMinutes($nextInQueue->start_at_utc) : 0;
                                    @endphp
                                    @if($nextDeclaredDelay > 0)
                                        <x-ui.badge variant="amber" size="xs">اعلام تاخیر: +{{ $faNum($nextDeclaredDelay) }} دقیقه (~{{ $faNum($nextEstArrival) }})</x-ui.badge>
                                    @elseif($nextIsDelayed)
                                        <x-ui.badge variant="amber" size="xs">تاخیر (+{{ $faNum($nextDelayMins) }} دقیقه)</x-ui.badge>
                                    @elseif($nextInQueueGroup && $nextInQueueGroup->count() > 1)
                                        <x-ui.badge variant="indigo" size="xs">{{ $faNum($nextInQueueGroup->count()) }} مراجع هم‌زمان</x-ui.badge>
                                    @elseif($nextInQueue->entry_at_utc)
                                        <x-ui.badge variant="emerald" size="xs">حاضر در لابی کلینیک</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="indigo" size="xs">زمان‌بندی‌شده</x-ui.badge>
                                    @endif
                                @endif
                            </div>

                            @if($nextInQueue)
                                @php
                                    $isNextLate = empty($nextInQueue->entry_at_utc) && $nextInQueue->start_at_utc && $nextInQueue->start_at_utc < $nowUtc;
                                    $lateMinutes = $isNextLate ? (int) $nowUtc->diffInMinutes($nextInQueue->start_at_utc) : 0;
                                @endphp
                                <div class="mt-5 space-y-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="w-11 h-11 rounded-xl {{ ($nextDeclaredDelay > 0 || $isNextLate) ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60' : 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50' }} flex items-center justify-center font-black text-base shrink-0">
                                                {{ mb_substr($nextInQueue->client?->full_name ?? 'م', 0, 1) }}
                                            </span>
                                            <div class="min-w-0">
                                                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2 flex-wrap">
                                                    <span>{{ $nextInQueue->client?->full_name ?? 'مراجع بدون نام' }}</span>
                                                    @if($nextDeclaredDelay > 0)
                                                        <x-ui.badge variant="amber" size="xs">+{{ $faNum($nextDeclaredDelay) }}د (~{{ $faNum($nextEstArrival) }})</x-ui.badge>
                                                    @elseif($isNextLate)
                                                        <x-ui.badge variant="amber" size="xs">{{ $faNum($lateMinutes) }} د تاخیر</x-ui.badge>
                                                    @endif
                                                </h3>
                                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 dir-ltr text-right tabular-nums">
                                                    {{ $nextInQueue->client?->phone ?? '—' }}
                                                </p>
                                            </div>
                                        </div>

                                        @if($nextInQueue->client?->case_number)
                                            <x-ui.badge variant="neutral" size="xs">#{{ $nextInQueue->client->case_number }}</x-ui.badge>
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-xs">
                                        <div class="bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                            <span class="text-gray-400 block mb-0.5 text-[10px]">ساعت نوبت</span>
                                            <span class="font-black text-indigo-600 dark:text-indigo-400 tabular-nums">
                                                {{ $nextInQueue->start_at_utc ? $faNum($nextInQueue->start_at_utc->timezone($tz)->format('H:i')) : '—' }}
                                            </span>
                                        </div>

                                        <div class="bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                            <span class="text-gray-400 block mb-0.5 text-[10px]">وضعیت حضور</span>
                                            @if($nextInQueue->entry_at_utc)
                                                <span class="font-bold text-teal-600 dark:text-teal-400 text-[11px]">حاضر در لابی</span>
                                            @elseif($nextDeclaredDelay > 0)
                                                <span class="font-bold text-amber-600 dark:text-amber-400 text-[11px] tabular-nums">ورود: {{ $faNum($nextEstArrival) }}</span>
                                            @elseif($isNextLate)
                                                <span class="font-bold text-amber-600 dark:text-amber-400 text-[11px]">تاخیر در حضور</span>
                                            @else
                                                <span class="font-bold text-gray-500 text-[11px]">در انتظار مراجعه</span>
                                            @endif
                                        </div>

                                        <div class="bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                            <span class="text-gray-400 block mb-0.5 text-[10px]">{{ $ls }}</span>
                                            <span class="font-bold text-gray-800 dark:text-gray-200 truncate block">{{ $nextInQueue->service?->name ?? '—' }}</span>
                                        </div>

                                        <div class="bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-gray-100 dark:border-gray-700/60">
                                            <span class="text-gray-400 block mb-0.5 text-[10px]">{{ $lp }}</span>
                                            <span class="font-bold text-gray-800 dark:text-gray-200 truncate block">{{ $nextInQueue->provider?->name ?? '—' }}</span>
                                        </div>
                                    </div>

                                    @if(empty($nextInQueue->entry_at_utc) && $canManageQuickStatus)
                                        <div class="bg-amber-50/70 dark:bg-amber-950/30 p-3.5 rounded-xl border border-amber-200/80 dark:border-amber-800/60 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2.5">
                                            <div>
                                                <span class="text-xs font-bold text-amber-900 dark:text-amber-200 block">
                                                    @if($nextDeclaredDelay > 0)
                                                        اعلام تاخیر مراجع: +{{ $faNum($nextDeclaredDelay) }} دقیقه (تخمین: {{ $faNum($nextEstArrival) }})
                                                    @elseif($isNextLate)
                                                        مراجع هنوز حضور نیافته است ({{ $faNum($lateMinutes) }} دقیقه گذشته)
                                                    @else
                                                        ثبت تاخیر پیش از موعد
                                                    @endif
                                                </span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                                @foreach([15 => '+۱۵د', 30 => '+۳۰د', 45 => '+۴۵د', 60 => '+۶۰د'] as $mins => $btnLabel)
                                                    <button wire:click="recordClientDelay({{ $nextInQueue->id }}, {{ $mins }})"
                                                            type="button"
                                                            class="px-2.5 py-1 text-[11px] font-bold {{ $nextDeclaredDelay === $mins ? 'bg-amber-500 text-white' : 'text-amber-800 dark:text-amber-200 bg-white dark:bg-gray-800 hover:bg-amber-100 border border-amber-300 dark:border-amber-700' }} rounded-lg shadow-2xs transition cursor-pointer">
                                                        {{ $btnLabel }}
                                                    </button>
                                                @endforeach
                                                @if($nextDeclaredDelay > 0)
                                                    <button wire:click="clearClientDelay({{ $nextInQueue->id }})"
                                                            type="button"
                                                            class="px-2.5 py-1 text-[11px] font-bold text-rose-600 bg-white dark:bg-gray-800 hover:bg-rose-50 border border-rose-200 rounded-lg shadow-2xs transition cursor-pointer">
                                                        حذف تاخیر
                                                    </button>
                                                @endif
                                                <button wire:click="markNoShow({{ $nextInQueue->id }})"
                                                        type="button"
                                                        class="px-2.5 py-1 text-[11px] font-bold text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-900/30 hover:bg-rose-100 rounded-lg transition cursor-pointer">
                                                    عدم حضور
                                                </button>
                                            </div>
                                        </div>
                                    @endif

                                    @if($nextInQueueGroup && $nextInQueueGroup->count() > 1)
                                        <div class="bg-indigo-50/70 dark:bg-indigo-950/30 p-3.5 rounded-xl border border-indigo-100 dark:border-indigo-800/40 space-y-2">
                                            <span class="text-xs font-bold text-indigo-900 dark:text-indigo-200 block">
                                                سایر نوبت‌های هم‌زمان ({{ $faNum($nextInQueueGroup->count() - 1) }} مراجع دیگر):
                                            </span>
                                            <div class="space-y-1.5">
                                                @foreach($nextInQueueGroup->skip(1) as $concurrentNext)
                                                    <div class="flex items-center justify-between text-xs bg-white dark:bg-gray-800 p-2.5 rounded-xl border border-indigo-100 dark:border-indigo-800/60">
                                                        <div>
                                                            <span class="font-bold text-gray-800 dark:text-gray-200">{{ $concurrentNext->client?->full_name ?? 'مراجع' }}</span>
                                                            <span class="text-gray-400 text-[11px]">({{ $concurrentNext->service?->name }})</span>
                                                            @if($concurrentNext->entry_at_utc)
                                                                <x-ui.badge variant="emerald" size="xs">حاضر در لابی</x-ui.badge>
                                                            @endif
                                                        </div>
                                                        @if($canManageQuickStatus)
                                                            <button wire:click="startVisit({{ $concurrentNext->id }})"
                                                                    type="button"
                                                                    class="px-2.5 py-1 text-[10px] font-bold text-teal-700 bg-teal-50 dark:bg-teal-900/40 hover:bg-teal-100 rounded-lg cursor-pointer">
                                                                فراخوانی هم‌زمان
                                                            </button>
                                                        @endif
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    @if($nextInQueue->notes)
                                        <div class="bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700/60 text-xs text-gray-600 dark:text-gray-300">
                                            <span class="font-bold block mb-0.5">یادداشت نوبت:</span>
                                            <span>{{ $nextInQueue->notes }}</span>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="py-10">
                                    <x-ui.empty-state
                                        title="نوبت بعدی در صف انتظار ثبت نشده است"
                                        description="تمام نوبت‌های برنامه‌ریزی‌شده ارائه خدمت شده‌اند یا نوبتی وجود ندارد."
                                    />
                                </div>
                            @endif
                        </div>

                        @if($nextInQueue && $canManageQuickStatus)
                            <div class="mt-6 pt-4 border-t border-gray-200/60 dark:border-gray-700/60 flex flex-wrap gap-2">
                                @if(empty($nextInQueue->entry_at_utc))
                                    <button wire:click="checkIn({{ $nextInQueue->id }})"
                                            type="button"
                                            class="flex-1 min-w-[120px] px-3 py-2 rounded-xl text-xs font-bold text-white bg-teal-600 hover:bg-teal-700 transition flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                                        </svg>
                                        <span>ثبت ورود به لابی</span>
                                    </button>
                                @endif
                                <button wire:click="startVisit({{ $nextInQueue->id }})"
                                        type="button"
                                        class="flex-1 min-w-[120px] px-3 py-2 rounded-xl text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 transition flex items-center justify-center gap-1 shadow-2xs cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                    <span>فراخوانی و شروع</span>
                                </button>
                                <button wire:click="changeStatus({{ $nextInQueue->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW }}')"
                                        type="button"
                                        class="px-3 py-2 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 transition cursor-pointer">
                                    عدم حضور
                                </button>
                                <button wire:click="changeStatus({{ $nextInQueue->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN }}')"
                                        type="button"
                                        class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-900/30 transition cursor-pointer">
                                    لغو
                                </button>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- تب ۲: جریان نوبت‌های امروز + فیلتر وضعیت + <x-ui.pagination> --}}
        <section x-show="activeTab === 'appointments'"
                 x-cloak
                 x-data="{
                     currentPage: 1,
                     perPage: 15,
                     totalItems: {{ $appointments->count() }},
                     get totalPages() {
                         return Math.max(1, Math.ceil(this.totalItems / Math.max(1, this.perPage)));
                     },
                     inPage(idx) {
                         const start = (this.currentPage - 1) * this.perPage;
                         return idx >= start && idx < start + this.perPage;
                     },
                     clampPage() {
                         if (this.currentPage > this.totalPages) this.currentPage = this.totalPages;
                         if (this.currentPage < 1) this.currentPage = 1;
                     }
                 }"
                 x-init="clampPage()">

            <div class="hidden"
                 wire:key="mon-count-{{ $appointments->count() }}"
                 x-init="totalItems = {{ $appointments->count() }}; clampPage()"></div>

            <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-gray-700/60 space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 flex-wrap">
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">جریان نوبت‌های امروز</h2>
                        <x-ui.badge variant="indigo" size="xs">{{ $faNum($appointments->count()) }} نوبت</x-ui.badge>
                        @if(!empty($searchQuery))
                            <span class="text-xs text-gray-400">(فیلتر شده با: «{{ $searchQuery }}»)</span>
                        @endif
                    </div>
                    @if(!$quickStatusEnabled)
                        <x-ui.badge variant="amber" size="xs">تغییر وضعیت سریع در تنظیمات غیرفعال است</x-ui.badge>
                    @endif
                </div>

                {{-- فیلتر سریع وضعیت‌ها --}}
                <div class="flex items-center gap-1.5 flex-wrap">
                    @php
                        $quickStatusPills = [
                            ['key' => '', 'label' => 'همه (' . $faNum($statusCounts['total']) . ')'],
                            ['key' => 'DELAYED', 'label' => 'تاخیر (' . $faNum($statusCounts['delayed']) . ')'],
                            ['key' => 'PENDING', 'label' => 'در انتظار (' . $faNum($statusCounts['waiting']) . ')'],
                            ['key' => 'CONFIRMED', 'label' => 'تاییدشده (' . $faNum($statusCounts['confirmed']) . ')'],
                            ['key' => 'IN_PROGRESS', 'label' => 'در حال انجام (' . $faNum($statusCounts['in_progress'] ?? 0) . ')'],
                            ['key' => 'DONE', 'label' => 'انجام‌شده (' . $faNum($statusCounts['done']) . ')'],
                            ['key' => 'NO_SHOW', 'label' => 'عدم حضور (' . $faNum($statusCounts['noshow']) . ')'],
                            ['key' => 'CANCELED_BY_ADMIN', 'label' => 'لغو (' . $faNum($statusCounts['cancelled']) . ')'],
                        ];
                    @endphp
                    @foreach($quickStatusPills as $pill)
                        @php
                            $isPillActive = $pill['key'] === 'CANCELED_BY_ADMIN'
                                ? in_array($selectedStatus, ['CANCELED_BY_ADMIN', 'CANCELED_BY_CLIENT'])
                                : ($selectedStatus === $pill['key']);
                        @endphp
                        <button type="button"
                                wire:key="status-pill-{{ $pill['key'] ?: 'all' }}"
                                wire:click="$set('selectedStatus', '{{ $pill['key'] }}')"
                                wire:loading.attr="disabled"
                                wire:target="selectedStatus,resetFilters"
                                class="px-2.5 py-1 rounded-xl text-[11px] font-bold border transition-colors cursor-pointer disabled:opacity-60 whitespace-nowrap {{ $isPillActive ? 'bg-indigo-600 text-white border-indigo-600 shadow-2xs' : 'bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-indigo-300' }}">
                            {{ $pill['label'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            @if($appointments->isEmpty())
                <div class="p-6">
                    <x-ui.empty-state
                        title="نوبتی یافت نشد"
                        description="با فیلترهای انتخابی هیچ نوبتی برای این تاریخ ثبت نشده است."
                    />
                </div>
            @else
                {{-- جدول دسکتاپ --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full whitespace-nowrap text-right text-xs">
                        <thead class="bg-gray-50/80 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400 font-bold border-b border-gray-100 dark:border-gray-700/60">
                            <tr>
                                <th class="py-3.5 px-4">#</th>
                                <th class="py-3.5 px-4">ساعت نوبت</th>
                                <th class="py-3.5 px-4">نام مراجع</th>
                                <th class="py-3.5 px-4">{{ $ls }}</th>
                                <th class="py-3.5 px-4">{{ $lp }}</th>
                                <th class="py-3.5 px-4">وضعیت</th>
                                <th class="py-3.5 px-4">ساعت ورود / خروج</th>
                                <th class="py-3.5 px-4 text-left">عملیات سریع</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                            @foreach($appointments as $index => $apt)
                                @php
                                    $statusVariantMap = [
                                        'PENDING' => 'amber',
                                        'CONFIRMED' => 'emerald',
                                        'IN_PROGRESS' => 'sky',
                                        'DONE' => 'indigo',
                                        'NO_SHOW' => 'neutral',
                                        'CANCELED_BY_ADMIN' => 'rose',
                                        'CANCELED_BY_CLIENT' => 'rose',
                                    ];
                                    $statusVariant = $statusVariantMap[$apt->status] ?? 'neutral';
                                    $statusLabelText = $statusesList[$apt->status]['label'] ?? $apt->status_label;
                                    $aptDeclaredDelay = 0;
                                    if (preg_match('/\[اعلام تاخیر مراجع: \+(\d+) دقیقه\]/', (string) $apt->notes, $adm)) {
                                        $aptDeclaredDelay = (int) $adm[1];
                                    }
                                    $aptEstArrival = $aptDeclaredDelay > 0 && $apt->start_at_utc ? $apt->start_at_utc->copy()->addMinutes($aptDeclaredDelay)->timezone($tz)->format('H:i') : null;
                                    $rowIsLate = empty($apt->entry_at_utc) && $apt->start_at_utc && $apt->start_at_utc < $nowUtc && !in_array($apt->status, ['DONE', 'CANCELED_BY_ADMIN', 'CANCELED_BY_CLIENT', 'NO_SHOW']);
                                    $rowLateMins = $rowIsLate ? (int) $nowUtc->diffInMinutes($apt->start_at_utc) : 0;
                                    $rowLateCheckin = $apt->entry_at_utc && $apt->start_at_utc && $apt->entry_at_utc > $apt->start_at_utc ? (int) $apt->entry_at_utc->diffInMinutes($apt->start_at_utc) : 0;
                                    $isRowActive = !in_array($apt->status, ['DONE', 'CANCELED_BY_ADMIN', 'CANCELED_BY_CLIENT', 'NO_SHOW']);
                                @endphp
                                <tr x-show="inPage({{ $index }})"
                                    class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition {{ ($aptDeclaredDelay > 0 || $rowIsLate) ? 'bg-amber-50/40 dark:bg-amber-950/20' : '' }}">
                                    <td class="py-3.5 px-4 font-bold text-gray-400 tabular-nums">{{ $faNum($index + 1) }}</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-black text-gray-900 dark:text-white tabular-nums">
                                            {{ $apt->start_at_utc ? $faNum($apt->start_at_utc->timezone($tz)->format('H:i')) : '—' }}
                                        </div>
                                        @if($aptDeclaredDelay > 0)
                                            <span class="mt-0.5 inline-block">
                                                <x-ui.badge variant="amber" size="xs">تاخیر +{{ $faNum($aptDeclaredDelay) }}د ({{ $faNum($aptEstArrival) }})</x-ui.badge>
                                            </span>
                                        @elseif($rowIsLate)
                                            <span class="mt-0.5 inline-block">
                                                <x-ui.badge variant="amber" size="xs">تاخیر +{{ $faNum($rowLateMins) }}د</x-ui.badge>
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-1.5 font-bold text-gray-900 dark:text-white">
                                            <span>{{ $apt->client?->full_name ?? '—' }}</span>
                                            @if($apt->client?->case_number)
                                                <x-ui.badge variant="neutral" size="xs">#{{ $apt->client->case_number }}</x-ui.badge>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-gray-400 dir-ltr text-right tabular-nums">{{ $apt->client?->phone ?? '' }}</div>
                                        @if(str_contains((string) $apt->notes, 'اعلام تاخیر'))
                                            <span class="text-[10px] text-amber-600 dark:text-amber-400 font-medium block mt-0.5">
                                                {{ Str::limit($apt->notes, 40) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-bold text-gray-800 dark:text-gray-200">
                                        {{ $apt->service?->name ?? '—' }}
                                    </td>
                                    <td class="py-3.5 px-4 text-gray-600 dark:text-gray-300">
                                        {{ $apt->provider?->name ?? '—' }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <x-ui.badge :variant="$statusVariant" :dot="true" size="xs">{{ $statusLabelText }}</x-ui.badge>
                                    </td>
                                    <td class="py-3.5 px-4 text-[11px] text-gray-500 dark:text-gray-400 tabular-nums">
                                        @if($apt->entry_at_utc)
                                            <div class="text-teal-600 dark:text-teal-400 font-bold">
                                                ورود: {{ $faNum($apt->entry_at_utc->timezone($tz)->format('H:i')) }}
                                                @if($rowLateCheckin > 5)
                                                    <span class="text-amber-500 font-normal">({{ $faNum($rowLateCheckin) }}د)</span>
                                                @endif
                                            </div>
                                        @endif
                                        @if($apt->exit_at_utc)
                                            <div>خروج: {{ $faNum($apt->exit_at_utc->timezone($tz)->format('H:i')) }}</div>
                                        @endif
                                        @if(!$apt->entry_at_utc && !$apt->exit_at_utc)
                                            <span class="text-gray-400">ثبت نشده</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-left">
                                        @if($canManageQuickStatus)
                                            <div class="inline-flex items-center gap-1.5 justify-end">
                                                @if(empty($apt->entry_at_utc) && $isRowActive)
                                                    <x-ui.action-button wire:click="checkIn({{ $apt->id }})" variant="emerald" title="ثبت ورود مراجع به لابی">
                                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                                                        </svg>
                                                    </x-ui.action-button>
                                                @endif

                                                @if($isRowActive && empty($apt->entry_at_utc))
                                                    <div class="relative inline-block" x-data="{ tableDelayMenu: false }">
                                                        <x-ui.action-button @click="tableDelayMenu = !tableDelayMenu" variant="amber" title="ثبت / ویرایش اعلام تاخیر مراجع">
                                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                            </svg>
                                                        </x-ui.action-button>
                                                        <div x-show="tableDelayMenu"
                                                             @click.outside="tableDelayMenu = false"
                                                             x-cloak
                                                             class="absolute left-0 top-full mt-1 w-36 bg-white dark:bg-gray-800 rounded-xl shadow-xl border border-gray-200 dark:border-gray-700 p-1.5 z-40 text-[11px] space-y-1 text-right">
                                                            <div class="text-[10px] font-bold text-gray-400 px-2 py-0.5">اعلام تاخیر مراجع:</div>
                                                            <button wire:click="recordClientDelay({{ $apt->id }}, 15); tableDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-900/30 text-amber-800 dark:text-amber-300 cursor-pointer {{ $aptDeclaredDelay === 15 ? 'font-bold bg-amber-50' : '' }}">+۱۵ دقیقه</button>
                                                            <button wire:click="recordClientDelay({{ $apt->id }}, 30); tableDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-900/30 text-amber-800 dark:text-amber-300 cursor-pointer {{ $aptDeclaredDelay === 30 ? 'font-bold bg-amber-50' : '' }}">+۳۰ دقیقه</button>
                                                            <button wire:click="recordClientDelay({{ $apt->id }}, 45); tableDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-900/30 text-amber-800 dark:text-amber-300 cursor-pointer {{ $aptDeclaredDelay === 45 ? 'font-bold bg-amber-50' : '' }}">+۴۵ دقیقه</button>
                                                            <button wire:click="recordClientDelay({{ $apt->id }}, 60); tableDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-amber-50 dark:hover:bg-amber-900/30 text-amber-800 dark:text-amber-300 cursor-pointer {{ $aptDeclaredDelay === 60 ? 'font-bold bg-amber-50' : '' }}">+۱ ساعت</button>
                                                            @if($aptDeclaredDelay > 0)
                                                                <button wire:click="clearClientDelay({{ $apt->id }}); tableDelayMenu = false;" type="button" class="w-full text-right px-2 py-1 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-900/30 text-rose-600 font-bold border-t border-gray-100 dark:border-gray-700 mt-1 pt-1 cursor-pointer">حذف اعلام تاخیر</button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                @endif

                                                @if($isRowActive)
                                                    <x-ui.action-button wire:click="startVisit({{ $apt->id }})" variant="indigo" title="شروع خدمت / فراخوانی">
                                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                                        </svg>
                                                    </x-ui.action-button>
                                                @endif

                                                @if($apt->status !== \Modules\Booking\Entities\Appointment::STATUS_DONE)
                                                    <x-ui.action-button wire:click="finishVisit({{ $apt->id }})" variant="sky" title="علامت‌گذاری انجام شده">
                                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                        </svg>
                                                    </x-ui.action-button>
                                                @endif

                                                @if($isRowActive)
                                                    <x-ui.action-button wire:click="changeStatus({{ $apt->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_NO_SHOW }}')" variant="neutral" title="علامت‌گذاری عدم حضور">
                                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                                                        </svg>
                                                    </x-ui.action-button>

                                                    <x-ui.action-button wire:click="changeStatus({{ $apt->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN }}')" variant="rose" title="لغو نوبت">
                                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                                        </svg>
                                                    </x-ui.action-button>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-[11px] text-gray-400">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- کارت‌های موبایل --}}
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($appointments as $index => $apt)
                        @php
                            $statusVariantMap = [
                                'PENDING' => 'amber',
                                'CONFIRMED' => 'emerald',
                                'IN_PROGRESS' => 'sky',
                                'DONE' => 'indigo',
                                'NO_SHOW' => 'neutral',
                                'CANCELED_BY_ADMIN' => 'rose',
                                'CANCELED_BY_CLIENT' => 'rose',
                            ];
                            $statusVariant = $statusVariantMap[$apt->status] ?? 'neutral';
                            $statusLabelText = $statusesList[$apt->status]['label'] ?? $apt->status_label;
                            $isRowActive = !in_array($apt->status, ['DONE', 'CANCELED_BY_ADMIN', 'CANCELED_BY_CLIENT', 'NO_SHOW']);
                        @endphp
                        <div x-show="inPage({{ $index }})" class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-xs font-black text-indigo-600 dark:text-indigo-400 tabular-nums">
                                            {{ $apt->start_at_utc ? $faNum($apt->start_at_utc->timezone($tz)->format('H:i')) : '—' }}
                                        </span>
                                        <span class="text-sm font-black text-gray-900 dark:text-white truncate">
                                            {{ $apt->client?->full_name ?? '—' }}
                                        </span>
                                    </div>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                        {{ $apt->service?->name ?? '—' }} • {{ $apt->provider?->name ?? '—' }}
                                    </p>
                                </div>
                                <x-ui.badge :variant="$statusVariant" :dot="true" size="xs">{{ $statusLabelText }}</x-ui.badge>
                            </div>

                            @if($canManageQuickStatus)
                                <div class="pt-2 border-t border-gray-100 dark:border-gray-700/50 flex items-center justify-end gap-1.5 flex-wrap">
                                    @if(empty($apt->entry_at_utc) && $isRowActive)
                                        <x-ui.action-button wire:click="checkIn({{ $apt->id }})" variant="emerald" title="ثبت ورود">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14"/></svg>
                                        </x-ui.action-button>
                                    @endif
                                    @if($isRowActive)
                                        <x-ui.action-button wire:click="startVisit({{ $apt->id }})" variant="indigo" title="شروع خدمت">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                        </x-ui.action-button>
                                    @endif
                                    @if($apt->status !== \Modules\Booking\Entities\Appointment::STATUS_DONE)
                                        <x-ui.action-button wire:click="finishVisit({{ $apt->id }})" variant="sky" title="انجام شد">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        </x-ui.action-button>
                                    @endif
                                    @if($isRowActive)
                                        <x-ui.action-button wire:click="changeStatus({{ $apt->id }}, '{{ \Modules\Booking\Entities\Appointment::STATUS_CANCELED_BY_ADMIN }}')" variant="rose" title="لغو">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        </x-ui.action-button>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <x-ui.pagination
                    :alpine="true"
                    item-label="نوبت"
                    total-expr="totalItems"
                    page-var="currentPage"
                    per-page-var="perPage"
                    total-pages-expr="totalPages"
                    :alpine-per-page-options="[10, 15, 25, 50, 100]"
                    storage-key="booking_monitoring_per_page"
                    :compact-when-single-page="true"
                />
            @endif
        </section>
    </div>
</div>

@script
<script>
    (function () {
        function registerLivewireExpirationHandler() {
            if (window.Livewire && window.Livewire.hook) {
                window.Livewire.hook('request', ({ uri, options, payload, respond, succeed, fail }) => {
                    fail(({ status, preventDefault }) => {
                        if (status === 419) {
                            if (typeof preventDefault === 'function') {
                                preventDefault();
                            }
                            fetch('{{ route("user.booking.csrf-token") }}', {
                                headers: { 'X-Requested-With': 'XMLHttpRequest' }
                            })
                            .then(res => res.json())
                            .then(data => {
                                if (data && data.token) {
                                    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.token);
                                    if (window.axios) {
                                        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = data.token;
                                    }
                                    if (window.Livewire) {
                                        window.Livewire.dispatch('$refresh');
                                    }
                                }
                            })
                            .catch(() => {});
                        }
                    });
                });
            }
        }

        if (window.Livewire) {
            registerLivewireExpirationHandler();
        } else {
            document.addEventListener('livewire:init', registerLivewireExpirationHandler);
        }

        function initJalaliPicker() {
            if (window.jalaliDatepicker && typeof window.jalaliDatepicker.startWatch === 'function') {
                window.jalaliDatepicker.startWatch({
                    selector: '[data-jdp-only-date]',
                    minDate: 'attr',
                });
            }
        }
        initJalaliPicker();
        document.addEventListener('livewire:navigated', initJalaliPicker);

        const keepAliveTimer = setInterval(() => {
            fetch('{{ route("user.booking.csrf-token") }}', {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(res => res.json())
            .then(data => {
                if (data && data.token) {
                    document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', data.token);
                    if (window.axios) {
                        window.axios.defaults.headers.common['X-CSRF-TOKEN'] = data.token;
                    }
                }
            })
            .catch(() => {});
        }, 60000);

        document.addEventListener('livewire:navigating', () => {
            clearInterval(keepAliveTimer);
        }, { once: true });
    })();
</script>
@endscript
