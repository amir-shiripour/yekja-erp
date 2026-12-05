@php use Carbon\Carbon;use Modules\Booking\Entities\BookingSetting;use Morilog\Jalali\Jalalian; @endphp
@extends('layouts.user')

@php
    $bookingSettings = BookingSetting::current();
    $numberingSystem = $bookingSettings->cure_tooth_numbering_system ?? 'universal';
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');
    $displayTz = config('booking.timezones.display_default', 'Asia/Tehran');

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $palmerMap = [
        1 => ['num' => 7, 'pos' => 'UR'], 2 => ['num' => 6, 'pos' => 'UR'], 3 => ['num' => 5, 'pos' => 'UR'], 4 => ['num' => 4, 'pos' => 'UR'],
        5 => ['num' => 3, 'pos' => 'UR'], 6 => ['num' => 2, 'pos' => 'UR'], 7 => ['num' => 1, 'pos' => 'UR'],
        8 => ['num' => 1, 'pos' => 'UL'], 9 => ['num' => 2, 'pos' => 'UL'], 10 => ['num' => 3, 'pos' => 'UL'], 11 => ['num' => 4, 'pos' => 'UL'],
        12 => ['num' => 5, 'pos' => 'UL'], 13 => ['num' => 6, 'pos' => 'UL'], 14 => ['num' => 7, 'pos' => 'UL'],
        15 => ['num' => 7, 'pos' => 'LR'], 16 => ['num' => 6, 'pos' => 'LR'], 17 => ['num' => 5, 'pos' => 'LR'], 18 => ['num' => 4, 'pos' => 'LR'],
        19 => ['num' => 3, 'pos' => 'LR'], 20 => ['num' => 2, 'pos' => 'LR'], 21 => ['num' => 1, 'pos' => 'LR'],
        22 => ['num' => 1, 'pos' => 'LL'], 23 => ['num' => 2, 'pos' => 'LL'], 24 => ['num' => 3, 'pos' => 'LL'], 25 => ['num' => 4, 'pos' => 'LL'],
        26 => ['num' => 5, 'pos' => 'LL'], 27 => ['num' => 6, 'pos' => 'LL'], 28 => ['num' => 7, 'pos' => 'LL'],
    ];

    $fdiMap = [
        1 => ['num' => 17, 'pos' => 'UR'], 2 => ['num' => 16, 'pos' => 'UR'], 3 => ['num' => 15, 'pos' => 'UR'], 4 => ['num' => 14, 'pos' => 'UR'],
        5 => ['num' => 13, 'pos' => 'UR'], 6 => ['num' => 12, 'pos' => 'UR'], 7 => ['num' => 11, 'pos' => 'UR'],
        8 => ['num' => 21, 'pos' => 'UL'], 9 => ['num' => 22, 'pos' => 'UL'], 10 => ['num' => 23, 'pos' => 'UL'], 11 => ['num' => 24, 'pos' => 'UL'],
        12 => ['num' => 25, 'pos' => 'UL'], 13 => ['num' => 26, 'pos' => 'UL'], 14 => ['num' => 27, 'pos' => 'UL'],
        15 => ['num' => 47, 'pos' => 'LR'], 16 => ['num' => 46, 'pos' => 'LR'], 17 => ['num' => 45, 'pos' => 'LR'], 18 => ['num' => 44, 'pos' => 'LR'],
        19 => ['num' => 43, 'pos' => 'LR'], 20 => ['num' => 42, 'pos' => 'LR'], 21 => ['num' => 41, 'pos' => 'LR'],
        22 => ['num' => 31, 'pos' => 'LL'], 23 => ['num' => 32, 'pos' => 'LL'], 24 => ['num' => 33, 'pos' => 'LL'], 25 => ['num' => 34, 'pos' => 'LL'],
        26 => ['num' => 35, 'pos' => 'LL'], 27 => ['num' => 36, 'pos' => 'LL'], 28 => ['num' => 37, 'pos' => 'LL'],
    ];

    $toothMap = $numberingSystem === 'fdi' ? $fdiMap : $palmerMap;

    if (!function_exists('getCureQuadrantClasses')) {
        function getCureQuadrantClasses($pos)
        {
            return match ($pos) {
                'UR' => 'border-l-4 border-b-4 border-cyan-600 dark:border-cyan-600',
                'UL' => 'border-r-4 border-b-4 border-cyan-600 dark:border-cyan-600',
                'LR' => 'border-l-4 border-t-4 border-cyan-600 dark:border-cyan-600',
                'LL' => 'border-r-4 border-t-4 border-cyan-600 dark:border-cyan-600',
                default => '',
            };
        }
    }

    $statementStatuses = \Modules\Booking\Entities\BookingStatement::getStatuses();
    $statusSelectOptions = collect($statementStatuses)
        ->map(fn ($label, $key) => ['value' => (string) $key, 'label' => $label])
        ->values()
        ->all();

    $statementBadgeVariant = function (?string $status): string {
        return match ($status) {
            'approved' => 'emerald',
            'completed' => 'indigo',
            'draft' => 'amber',
            default => 'neutral',
        };
    };

    $appointmentStatusMap = [
        'CONFIRMED' => ['label' => 'تایید شده', 'variant' => 'emerald'],
        'DRAFT' => ['label' => 'پیش‌نویس', 'variant' => 'neutral'],
        'PENDING_PAYMENT' => ['label' => 'در انتظار پرداخت', 'variant' => 'amber'],
        'CANCELED_BY_CLIENT' => ['label' => 'لغو توسط بیمار', 'variant' => 'rose'],
        'CANCELED_BY_ADMIN' => ['label' => 'لغو توسط ادمین', 'variant' => 'rose'],
        'NO_SHOW' => ['label' => 'عدم حضور', 'variant' => 'neutral'],
        'DONE' => ['label' => 'انجام شده', 'variant' => 'sky'],
    ];

    $searchVal = (string) ($q ?? request('q', ''));
    $selectedProviderObj = !empty($selectedProviderId) ? \App\Models\User::find($selectedProviderId) : null;
    $statusVal = (string) ($selectedStatus ?? request('status', ''));

    $providerOptions = collect([
        ['value' => '', 'label' => 'همه ' . $providersLabel],
    ])->merge(
        collect($providers ?? [])->map(fn ($p) => [
            'value' => (string) $p->id,
            'label' => $p->name . (!empty($p->mobile) ? ' (' . $faNum($p->mobile) . ')' : ''),
        ])
    )->values()->all();

    $todayJalali = Jalalian::now()->format('Y/m/d');
    $weekStartJalali = Jalalian::now()->subDays(6)->format('Y/m/d');
    $monthStartJalali = Jalalian::now()->format('Y/m/01');

    $dateRangeFilterOptions = [
        ['value' => 'today', 'label' => 'امروز'],
        ['value' => 'week', 'label' => '۷ روز گذشته'],
        ['value' => 'month', 'label' => 'ماه جاری'],
        ['value' => 'custom', 'label' => 'بازه زمانی دلخواه'],
    ];

    $effectiveDateRange = match (true) {
        $startDateLocal === $todayJalali && $endDateLocal === $todayJalali => 'today',
        $startDateLocal === $weekStartJalali && $endDateLocal === $todayJalali => 'week',
        $startDateLocal === $monthStartJalali && $endDateLocal === $todayJalali => 'month',
        default => 'custom',
    };

    $statusFilterOptions = collect([
        ['value' => '', 'label' => 'همه وضعیت‌ها'],
    ])->merge(
        collect($statementStatuses)->map(fn ($label, $key) => [
            'value' => (string) $key,
            'label' => $label,
        ])
    )->values()->all();

    $todayJalali = Jalalian::now()->format('Y/m/d');
    $weekStartJalali = Jalalian::now()->subDays(6)->format('Y/m/d');
    $monthStartJalali = Jalalian::now()->format('Y/m/01');

    $dateRangeFilterOptions = [
        ['value' => 'today', 'label' => 'امروز'],
        ['value' => 'week', 'label' => '۷ روز گذشته'],
        ['value' => 'month', 'label' => 'ماه جاری'],
        ['value' => 'custom', 'label' => 'بازه زمانی دلخواه'],
    ];

    $effectiveDateRange = match (true) {
        $startDateLocal === $todayJalali && $endDateLocal === $todayJalali => 'today',
        $startDateLocal === $weekStartJalali && $endDateLocal === $todayJalali => 'week',
        $startDateLocal === $monthStartJalali && $endDateLocal === $todayJalali => 'month',
        default => 'custom',
    };

    $hasActiveFilters = ($searchVal !== '')
        || request()->filled('provider_id')
        || ($statusVal !== '')
        || request()->filled('start_date')
        || request()->filled('end_date')
        || request()->filled('per_page')
        || !empty($selectedUsers);
    $activeFiltersCount = ($searchVal !== '' ? 1 : 0)
        + (!empty($selectedProviderId) ? 1 : 0)
        + ($statusVal !== '' ? 1 : 0)
        + (request()->filled('start_date') ? 1 : 0)
        + (request()->filled('end_date') ? 1 : 0)
        + (!empty($selectedUsers) ? 1 : 0);

    $statementsCollection = isset($statements)
        ? (method_exists($statements, 'getCollection') ? $statements->getCollection() : $statements)
        : collect();
    $statementsTotal = isset($statements) && method_exists($statements, 'total')
        ? $statements->total()
        : $statementsCollection->count();
    $approvedOrCompletedCount = $statementsCollection
        ->whereIn('status', ['approved', 'completed'])
        ->count();

    $appointmentsCount = $appointments !== null ? $appointments->flatten(1)->count() : 0;

    $firstTimeDisplay = null;
    $lastTimeDisplay = null;
    if (!empty($firstAppointmentTime) && !empty($lastAppointmentTime)) {
        $firstTimeDisplay = $firstAppointmentTime instanceof \Carbon\CarbonInterface
            ? $firstAppointmentTime->copy()->timezone($displayTz)->format('H:i')
            : Carbon::parse($firstAppointmentTime)->timezone($displayTz)->format('H:i');
        $lastTimeDisplay = $lastAppointmentTime instanceof \Carbon\CarbonInterface
            ? $lastAppointmentTime->copy()->timezone($displayTz)->format('H:i')
            : Carbon::parse($lastAppointmentTime)->timezone($displayTz)->format('H:i');
    }

    $rolesInit = [];
    foreach ($statementRoles as $role) {
        $preselected = $selectedUsers[$role->id] ?? null;
        $rolesInit[] = [
            'id' => (string) $role->id,
            'name' => $preselected?->name ?? '',
            'userId' => $preselected?->id ? (string) $preselected->id : '',
        ];
    }
@endphp

@section('title', 'صورت وضعیت نوبت‌ها')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8"
         x-data="statementFilter()"
         @keydown.escape.window="closeAllModals()">

        @includeIf('partials.jalali-date-picker')
        <style>
            .jdp-container {
                z-index: 99999 !important;
            }
        </style>

        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-3 sm:space-y-4">

            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            صورت وضعیت
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-ui.filter-trigger target="booking-statement-filter" :active-count="$activeFiltersCount"/>

                    @if($appointments !== null && !$appointments->isEmpty())
                        @can('booking.statement.create')
                            <button type="button"
                                    @click="openSaveModal()"
                                    title="ثبت صورت وضعیت"
                                    aria-label="ثبت صورت وضعیت"
                                    class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-md shadow-indigo-500/20 transition-all cursor-pointer whitespace-nowrap">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                                </svg>
                                <span class="hidden sm:inline">ثبت صورت وضعیت</span>
                            </button>
                        @endcan

                        <button type="button"
                                @click="openPrintModal()"
                                title="چاپ PDF"
                                aria-label="چاپ PDF"
                                class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-xs font-bold shadow-2xs transition-colors cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                            </svg>
                            <span class="hidden sm:inline">چاپ PDF</span>
                        </button>
                    @endif

                    <a href="{{ route('user.booking.dashboard') }}"
                       title="بازگشت به نوبت‌دهی"
                       aria-label="بازگشت به نوبت‌دهی"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت به نوبت‌دهی</span>
                    </a>
                </div>
            </div>
        </header>

        @if(session('success'))
            <div
                class="flex items-center gap-3 rounded-2xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-200 px-4 py-3.5 shadow-2xs text-xs sm:text-sm font-bold">
                <span
                    class="w-7 h-7 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div
                class="flex items-center gap-3 rounded-2xl border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-200 px-4 py-3.5 shadow-2xs text-xs sm:text-sm font-bold">
                <span
                    class="w-7 h-7 rounded-xl bg-rose-100 dark:bg-rose-900/60 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                    </svg>
                </span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        @includeIf('partials.jalali-date-picker')

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل صورت وضعیت‌ها" :value="$faNum($statementsTotal)" unit="مورد" variant="indigo">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="تأیید و تکمیل‌شده (صفحه فعلی)" :value="$faNum($approvedOrCompletedCount)" unit="مورد"
                           variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="نوبت‌های گزارش فعلی" :value="$faNum($appointmentsCount)" unit="نوبت" variant="sky">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card
                label="بازه ساعت گزارش"
                :value="$firstTimeDisplay && $lastTimeDisplay ? ($faNum($firstTimeDisplay) . ' - ' . $faNum($lastTimeDisplay)) : '—'"
                :subtitle="$selectedProviderObj?->name ?? 'همه'"
                variant="amber">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        <form x-ref="statementFilterForm" action="{{ route('user.booking.statement.index') }}" method="GET">
            @if(request()->filled('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif
            <input type="hidden" name="start_date" :value="startDate">
            <input type="hidden" name="end_date" :value="endDate">

            <x-ui.filter-bar id="booking-statement-filter"
                             title="فیلتر گزارش صورت وضعیت"
                             grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
                <div class="sm:col-span-2 lg:col-span-4 min-w-0 relative">
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="q"
                           value="{{ $searchVal }}"
                           placeholder="جستجو در نام {{ $providerLabel }}، یادداشت یا شناسه..."
                           class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all outline-hidden">
                </div>

                <div class="lg:col-span-2 min-w-0"
                     @change="if (typeof $event.detail === 'string') selectedIds['provider'] = $event.detail">
                    <x-ui.select
                        name="provider_id"
                        :options="$providerOptions"
                        :value="(string) ($selectedProviderId ?? '')"
                        :placeholder="'همه ' . $providersLabel"
                        :searchPlaceholder="'جستجو...'"
                        :searchable="true"
                        :clearable="false"
                    />
                </div>

                <div class="lg:col-span-2 min-w-0">
                    <x-ui.select
                        name="status"
                        :options="$statusFilterOptions"
                        :value="$statusVal"
                        placeholder="همه وضعیت‌ها"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                <div class="sm:col-span-1 lg:col-span-2 flex items-center gap-1.5 min-w-0">
                    <div class="flex-1 min-w-0">
                        <x-ui.select
                            name="date_range"
                            :options="$dateRangeFilterOptions"
                            :value="$effectiveDateRange"
                            placeholder="بازه زمانی"
                            :searchable="false"
                            :clearable="false"
                            @change="handleDateRangeChange($event.detail)"
                        />
                    </div>
                    <button type="button"
                            x-show="dateRangeMode === 'custom'"
                            x-cloak
                            @click="openDateModal()"
                            title="انتخاب بازه زمانی دلخواه"
                            class="w-[42px] h-[42px] rounded-xl border border-indigo-200 dark:border-indigo-800/60 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-300 hover:bg-indigo-100 flex items-center justify-center shrink-0 cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </button>
                </div>

                <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-1.5 min-w-0">
                    <button type="submit"
                            class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/20 transition-all cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                        <span>نمایش گزارش</span>
                    </button>

                    @if($hasActiveFilters)
                        <a href="{{ route('user.booking.statement.index') }}"
                           title="پاکسازی فیلترها"
                           aria-label="پاکسازی فیلترها"
                           class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        <div x-show="showDateModal"
             x-cloak
             style="z-index: 9999;"
             class="fixed inset-0 overflow-y-auto bg-gray-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
             @click.self="showDateModal = false"
             @keydown.escape.window="showDateModal = false">
            <div
                class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl max-w-md w-full p-5 sm:p-6 shadow-2xl border border-gray-100 dark:border-gray-700 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">انتخاب بازه زمانی دلخواه</h3>
                    <button type="button" @click="showDateModal = false"
                            class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 flex items-center justify-center cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">از تاریخ</label>
                        <input type="text"
                               x-ref="dateFromInput"
                               x-model="startDate"
                               data-jdp
                               data-jdp-only-date
                               placeholder="1405/01/01"
                               class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3 text-sm font-medium text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all dir-ltr text-center">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">تا تاریخ</label>
                        <input type="text"
                               x-ref="dateToInput"
                               x-model="endDate"
                               data-jdp
                               data-jdp-only-date
                               placeholder="1405/12/29"
                               class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3 text-sm font-medium text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all dir-ltr text-center">
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="showDateModal = false"
                            class="px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">
                        انصراف
                    </button>
                    <button type="button" @click="applyCustomDates()"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs cursor-pointer">
                        اعمال بازه زمانی
                    </button>
                </div>
            </div>
        </div>

        @if($appointments !== null)
            @if($appointments->isEmpty())
                <div
                    class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-6 shadow-xs">
                    <x-ui.empty-state
                        title="هیچ نوبتی در این بازه زمانی یافت نشد"
                        :description="'برای ' . $providerLabel . ' و بازه زمانی انتخاب‌شده نوبتی ثبت نشده است.'"
                    />
                </div>
            @else
                <div class="space-y-4">
                    @if($firstTimeDisplay && $lastTimeDisplay)
                        <div
                            class="bg-indigo-50/80 dark:bg-indigo-950/30 border border-indigo-200/80 dark:border-indigo-800/50 rounded-2xl p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span
                                    class="w-10 h-10 rounded-xl bg-indigo-100 dark:bg-indigo-900/60 text-indigo-600 dark:text-indigo-300 flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </span>
                                <div>
                                    <div class="text-xs sm:text-sm font-black text-indigo-950 dark:text-indigo-100">بازه
                                        زمانی نوبت‌های گزارش
                                    </div>
                                    <div class="text-xs text-indigo-700 dark:text-indigo-300 mt-0.5">
                                        از ساعت <span
                                            class="font-bold tabular-nums">{{ $faNum($firstTimeDisplay) }}</span>
                                        تا ساعت <span
                                            class="font-bold tabular-nums">{{ $faNum($lastTimeDisplay) }}</span>
                                        @if($selectedProviderObj)
                                            <span class="mx-1 text-indigo-400">•</span>
                                            <span class="font-bold">{{ $selectedProviderObj->name }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <x-ui.badge variant="indigo" size="md">{{ $faNum($appointmentsCount) }} نوبت
                                در {{ $faNum($appointments->count()) }} دسته‌بندی
                            </x-ui.badge>
                        </div>
                    @endif

                    @foreach($appointments as $categoryName => $categoryAppointments)
                        <div
                            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                            <div
                                class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">{{ $categoryName }}</h3>
                                </div>
                                <x-ui.badge variant="indigo" size="xs">{{ $faNum($categoryAppointments->count()) }}
                                    نوبت
                                </x-ui.badge>
                            </div>

                            <div class="hidden md:block overflow-x-auto">
                                <table class="min-w-full whitespace-nowrap text-sm text-right">
                                    <thead
                                        class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                                    <tr>
                                        <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ساعت
                                            شروع
                                        </th>
                                        <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">نام
                                            بیمار
                                        </th>
                                        <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">شماره
                                            پرونده
                                        </th>
                                        <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">نوع
                                            درمان
                                        </th>
                                        <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">شرح
                                            درمان
                                        </th>
                                        <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">
                                            وضعیت
                                        </th>
                                        <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">
                                            یادداشت
                                        </th>
                                        <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">
                                            عملیات
                                        </th>
                                    </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                    @foreach($categoryAppointments as $appointment)
                                        @php
                                            $statusMeta = $appointmentStatusMap[$appointment->status] ?? ['label' => $appointment->status, 'variant' => 'neutral'];
                                            $startLocal = $appointment->start_at_utc ? $appointment->start_at_utc->copy()->timezone($displayTz)->format('H:i') : '-';
                                        @endphp
                                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/25 transition-colors">
                                            <td class="px-4 py-3.5 text-xs font-bold text-gray-700 dark:text-gray-200 tabular-nums">
                                                {{ $faNum($startLocal) }}
                                            </td>
                                            <td class="px-4 py-3.5 font-bold text-gray-900 dark:text-gray-100">
                                                @if($appointment->client)
                                                    <a href="{{ route('clients.show', $appointment->client->id) }}"
                                                       target="_blank"
                                                       class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
                                                        {{ $appointment->client->full_name }}
                                                    </a>
                                                @else
                                                    <span class="text-gray-400">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5 text-xs text-gray-600 dark:text-gray-300 tabular-nums">
                                                {{ $appointment->client?->case_number ? $faNum($appointment->client->case_number) : '—' }}
                                            </td>
                                            <td class="px-4 py-3.5 text-xs font-medium text-gray-800 dark:text-gray-200">
                                                @if($appointment->unit_count)
                                                    <x-ui.badge variant="indigo" size="xs"
                                                                class="ml-1">{{ $faNum($appointment->unit_count) }} واحد
                                                    </x-ui.badge>
                                                @endif
                                                <span>{{ $appointment->service?->name ?? '—' }}</span>
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-normal min-w-[220px]">
                                                @if(!empty($appointment->processed_form_response))
                                                    <div
                                                        class="text-xs text-gray-500 dark:text-gray-400 flex flex-wrap gap-2 items-center">
                                                        @foreach($appointment->processed_form_response as $item)
                                                            @if(!empty($item['value']))
                                                                @php
                                                                    $isToothNumber = (
                                                                        (!empty($item['type']) && strtolower($item['type']) === 'tooth_number') ||
                                                                        str_contains($item['key'] ?? '', 'tooth') ||
                                                                        ($item['label'] ?? '') === 'شماره دندان'
                                                                    );
                                                                @endphp
                                                                @if($isToothNumber)
                                                                    @php
                                                                        if (is_array($item['value'])) {
                                                                            $rawTeeth = $item['value'];
                                                                        } else {
                                                                            $rawTeeth = array_filter(array_map('trim', explode(',', (string) $item['value'])), fn ($v) => $v !== '');
                                                                        }

                                                                        $groupedTeeth = ['UR' => [], 'UL' => [], 'LR' => [], 'LL' => []];
                                                                        foreach ($rawTeeth as $tooth) {
                                                                            $toothId = is_array($tooth) ? ($tooth['number'] ?? array_values($tooth)[0]) : $tooth;
                                                                            $toothInfo = $toothMap[$toothId] ?? ['num' => $toothId, 'pos' => 'UR'];
                                                                            $groupedTeeth[$toothInfo['pos']][] = ['num' => $toothInfo['num']];
                                                                        }

                                                                        usort($groupedTeeth['UR'], fn ($a, $b) => (int) $b['num'] <=> (int) $a['num']);
                                                                        usort($groupedTeeth['LR'], fn ($a, $b) => (int) $b['num'] <=> (int) $a['num']);
                                                                        usort($groupedTeeth['UL'], fn ($a, $b) => (int) $a['num'] <=> (int) $b['num']);
                                                                        usort($groupedTeeth['LL'], fn ($a, $b) => (int) $a['num'] <=> (int) $b['num']);
                                                                    @endphp
                                                                    <div
                                                                        class="flex items-center gap-2 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/40 px-2.5 py-1.5 rounded-xl">
                                                                        @if(!empty($item['icon']))
                                                                            <span
                                                                                class="text-gray-500 dark:text-gray-400 w-5 h-5 flex items-center justify-center shrink-0"
                                                                                title="{{ $item['label'] }}">{!! $item['icon'] !!}</span>
                                                                        @else
                                                                            <span
                                                                                class="font-bold text-gray-500 dark:text-gray-400 text-[11px] select-none">{{ $item['label'] }}:</span>
                                                                        @endif

                                                                        <div
                                                                            class="inline-grid grid-cols-2 select-none shrink-0 align-middle">
                                                                            <div
                                                                                class="border-l-2 border-b-2 border-slate-300 dark:border-slate-500 pb-0.5 pl-2 flex items-center justify-end gap-1 min-w-[28px] min-h-[22px]">
                                                                                @foreach($groupedTeeth['UR'] as $toothData)
                                                                                    <span
                                                                                        class="inline-flex items-center justify-center min-w-[14px] text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $toothData['num'] }}</span>
                                                                                @endforeach
                                                                            </div>
                                                                            <div
                                                                                class="border-b-2 border-slate-300 dark:border-slate-500 pb-0.5 pr-2 flex items-center justify-start gap-1 min-w-[28px] min-h-[22px]">
                                                                                @foreach($groupedTeeth['UL'] as $toothData)
                                                                                    <span
                                                                                        class="inline-flex items-center justify-center min-w-[14px] text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $toothData['num'] }}</span>
                                                                                @endforeach
                                                                            </div>
                                                                            <div
                                                                                class="border-l-2 border-slate-300 dark:border-slate-500 pt-0.5 pl-2 flex items-center justify-end gap-1 min-w-[28px] min-h-[22px]">
                                                                                @foreach($groupedTeeth['LR'] as $toothData)
                                                                                    <span
                                                                                        class="inline-flex items-center justify-center min-w-[14px] text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $toothData['num'] }}</span>
                                                                                @endforeach
                                                                            </div>
                                                                            <div
                                                                                class="pt-0.5 pr-2 flex items-center justify-start gap-1 min-w-[28px] min-h-[22px]">
                                                                                @foreach($groupedTeeth['LL'] as $toothData)
                                                                                    <span
                                                                                        class="inline-flex items-center justify-center min-w-[14px] text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $toothData['num'] }}</span>
                                                                                @endforeach
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @else
                                                                    <div
                                                                        class="inline-flex items-center gap-1.5 bg-gray-100 dark:bg-gray-700/70 text-gray-700 dark:text-gray-200 px-2.5 py-1 rounded-lg">
                                                                        @if(!empty($item['icon']))
                                                                            <span
                                                                                class="text-gray-500 dark:text-gray-400 w-4 h-4 flex items-center justify-center shrink-0"
                                                                                title="{{ $item['label'] }}">{!! $item['icon'] !!}</span>
                                                                        @else
                                                                            <span class="font-bold">{{ $item['label'] }}:</span>
                                                                        @endif
                                                                        <span>{{ is_array($item['value']) ? implode(' / ', $item['value']) : str_replace(',', ' / ', $item['value']) }}</span>
                                                                    </div>
                                                                @endif
                                                            @endif
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-gray-400">—</span>
                                                @endif
                                            </td>
                                            <td class="px-4 py-3.5">
                                                <x-ui.badge :variant="$statusMeta['variant']" size="xs"
                                                            :dot="true">{{ $statusMeta['label'] }}</x-ui.badge>
                                            </td>
                                            <td class="px-4 py-3.5 text-xs text-gray-600 dark:text-gray-300 max-w-[200px] truncate"
                                                title="{{ $appointment->notes }}">
                                                {{ $appointment->notes ?? '—' }}
                                            </td>
                                            <td class="px-4 py-3.5 text-left">
                                                <div class="flex items-center gap-1.5 justify-end">
                                                    <x-ui.action-button
                                                        :href="route('user.booking.appointments.edit', $appointment->id)"
                                                        variant="indigo" size="sm" title="ویرایش نوبت">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                             stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                        </svg>
                                                    </x-ui.action-button>

                                                    <form
                                                        action="{{ route('user.booking.appointments.destroy', $appointment->id) }}"
                                                        method="POST" class="inline-flex">
                                                        @csrf
                                                        @method('DELETE')
                                                        <x-ui.delete-button size="sm" title="حذف نوبت"/>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/50">
                                @foreach($categoryAppointments as $appointment)
                                    @php
                                        $statusMeta = $appointmentStatusMap[$appointment->status] ?? ['label' => $appointment->status, 'variant' => 'neutral'];
                                        $startLocal = $appointment->start_at_utc ? $appointment->start_at_utc->copy()->timezone($displayTz)->format('H:i') : '-';
                                    @endphp
                                    <div class="p-4 space-y-3">
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        class="text-xs font-black text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/50 px-2 py-0.5 rounded-lg tabular-nums">
                                                        {{ $faNum($startLocal) }}
                                                    </span>
                                                    @if($appointment->client)
                                                        <a href="{{ route('clients.show', $appointment->client->id) }}"
                                                           target="_blank"
                                                           class="text-sm font-black text-gray-900 dark:text-white truncate">
                                                            {{ $appointment->client->full_name }}
                                                        </a>
                                                    @else
                                                        <span class="text-sm font-bold text-gray-400">—</span>
                                                    @endif
                                                </div>
                                                <div
                                                    class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                                    <span>پرونده: <span
                                                            class="tabular-nums">{{ $appointment->client?->case_number ? $faNum($appointment->client->case_number) : '—' }}</span></span>
                                                    <span>•</span>
                                                    <span class="font-bold text-gray-700 dark:text-gray-300">
                                                        @if($appointment->unit_count)
                                                            <span class="text-indigo-600 dark:text-indigo-400">({{ $faNum($appointment->unit_count) }} واحد)</span>
                                                        @endif
                                                        {{ $appointment->service?->name ?? '—' }}
                                                    </span>
                                                </div>
                                            </div>
                                            <x-ui.badge :variant="$statusMeta['variant']" size="xs"
                                                        :dot="true">{{ $statusMeta['label'] }}</x-ui.badge>
                                        </div>

                                        @if(!empty($appointment->processed_form_response))
                                            <div
                                                class="text-xs text-gray-500 dark:text-gray-400 flex flex-wrap gap-2 items-center">
                                                @foreach($appointment->processed_form_response as $item)
                                                    @if(!empty($item['value']))
                                                        @php
                                                            $isToothNumber = (
                                                                (!empty($item['type']) && strtolower($item['type']) === 'tooth_number') ||
                                                                str_contains($item['key'] ?? '', 'tooth') ||
                                                                ($item['label'] ?? '') === 'شماره دندان'
                                                            );
                                                        @endphp
                                                        @if($isToothNumber)
                                                            @php
                                                                if (is_array($item['value'])) {
                                                                    $rawTeeth = $item['value'];
                                                                } else {
                                                                    $rawTeeth = array_filter(array_map('trim', explode(',', (string) $item['value'])), fn ($v) => $v !== '');
                                                                }
                                                                $groupedTeeth = ['UR' => [], 'UL' => [], 'LR' => [], 'LL' => []];
                                                                foreach ($rawTeeth as $tooth) {
                                                                    $toothId = is_array($tooth) ? ($tooth['number'] ?? array_values($tooth)[0]) : $tooth;
                                                                    $toothInfo = $toothMap[$toothId] ?? ['num' => $toothId, 'pos' => 'UR'];
                                                                    $groupedTeeth[$toothInfo['pos']][] = ['num' => $toothInfo['num']];
                                                                }
                                                                usort($groupedTeeth['UR'], fn ($a, $b) => (int) $b['num'] <=> (int) $a['num']);
                                                                usort($groupedTeeth['LR'], fn ($a, $b) => (int) $b['num'] <=> (int) $a['num']);
                                                                usort($groupedTeeth['UL'], fn ($a, $b) => (int) $a['num'] <=> (int) $b['num']);
                                                                usort($groupedTeeth['LL'], fn ($a, $b) => (int) $a['num'] <=> (int) $b['num']);
                                                            @endphp
                                                            <div
                                                                class="flex items-center gap-2 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/40 px-2.5 py-1.5 rounded-xl">
                                                                <span class="font-bold text-gray-500 text-[11px]">{{ $item['label'] }}:</span>
                                                                <div
                                                                    class="inline-grid grid-cols-2 select-none shrink-0 align-middle">
                                                                    <div
                                                                        class="border-l-2 border-b-2 border-slate-300 dark:border-slate-500 pb-0.5 pl-2 flex items-center justify-end gap-1 min-w-[24px] min-h-[20px]">
                                                                        @foreach($groupedTeeth['UR'] as $toothData)
                                                                            <span
                                                                                class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $toothData['num'] }}</span>
                                                                        @endforeach
                                                                    </div>
                                                                    <div
                                                                        class="border-b-2 border-slate-300 dark:border-slate-500 pb-0.5 pr-2 flex items-center justify-start gap-1 min-w-[24px] min-h-[20px]">
                                                                        @foreach($groupedTeeth['UL'] as $toothData)
                                                                            <span
                                                                                class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $toothData['num'] }}</span>
                                                                        @endforeach
                                                                    </div>
                                                                    <div
                                                                        class="border-l-2 border-slate-300 dark:border-slate-500 pt-0.5 pl-2 flex items-center justify-end gap-1 min-w-[24px] min-h-[20px]">
                                                                        @foreach($groupedTeeth['LR'] as $toothData)
                                                                            <span
                                                                                class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $toothData['num'] }}</span>
                                                                        @endforeach
                                                                    </div>
                                                                    <div
                                                                        class="pt-0.5 pr-2 flex items-center justify-start gap-1 min-w-[24px] min-h-[20px]">
                                                                        @foreach($groupedTeeth['LL'] as $toothData)
                                                                            <span
                                                                                class="text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $toothData['num'] }}</span>
                                                                        @endforeach
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @else
                                                            <div
                                                                class="inline-flex items-center gap-1 bg-gray-100 dark:bg-gray-700/70 text-gray-700 dark:text-gray-200 px-2 py-1 rounded-lg">
                                                                <span class="font-bold">{{ $item['label'] }}:</span>
                                                                <span>{{ is_array($item['value']) ? implode(' / ', $item['value']) : str_replace(',', ' / ', $item['value']) }}</span>
                                                            </div>
                                                        @endif
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif

                                        @if(!empty($appointment->notes))
                                            <p class="text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-900/40 rounded-xl px-3 py-2">
                                                {{ $appointment->notes }}
                                            </p>
                                        @endif

                                        <div class="flex items-center justify-end gap-1.5 pt-1">
                                            <x-ui.action-button
                                                :href="route('user.booking.appointments.edit', $appointment->id)"
                                                variant="indigo" size="sm" title="ویرایش نوبت">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>

                                            <form
                                                action="{{ route('user.booking.appointments.destroy', $appointment->id) }}"
                                                method="POST" class="inline-flex">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.delete-button size="sm" title="حذف نوبت"/>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        @endif

        @if(isset($statements))
            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                <div
                    class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">صورت وضعیت‌های
                            ثبت‌شده</h2>
                    </div>
                    <x-ui.badge variant="indigo" size="xs">{{ $faNum($statementsTotal) }} صورت وضعیت</x-ui.badge>
                </div>

                @if($statements->isEmpty())
                    <div class="p-8">
                        <x-ui.empty-state
                            title="هنوز صورت وضعیتی ثبت نشده است"
                            :description="'از نوار فیلتر بالا ' . $providerLabel . ' و بازه زمانی را انتخاب کنید تا گزارش نوبت‌ها نمایش داده شود و بتوانید آن را ثبت کنید.'"
                        />
                    </div>
                @else
                    <div class="hidden md:block overflow-x-auto">
                        <table class="min-w-full whitespace-nowrap text-sm text-right">
                            <thead
                                class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                            <tr>
                                <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">شناسه</th>
                                <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">{{ $providerLabel }}</th>
                                <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">بازه زمانی
                                </th>
                                <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ساعت
                                    نوبت‌ها
                                </th>
                                <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">وضعیت</th>
                                <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ثبت‌کننده
                                </th>
                                <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">تاریخ ثبت
                                </th>
                                <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">
                                    عملیات
                                </th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                            @foreach($statements as $statement)
                                @php
                                    $sJalali = Jalalian::fromCarbon(Carbon::parse($statement->start_date))->format('Y/m/d');
                                    $eJalali = Jalalian::fromCarbon(Carbon::parse($statement->end_date))->format('Y/m/d');
                                    $viewParams = [
                                        'provider_id' => $statement->provider_id,
                                        'start_date' => $sJalali,
                                        'end_date' => $eJalali,
                                    ];
                                    if ($statement->roles_data) {
                                        foreach ($statement->roles_data as $rId => $uId) {
                                            $viewParams['role_' . $rId] = $uId;
                                        }
                                    }
                                    $timeSlotText = ($statement->live_first_time && $statement->live_last_time)
                                        ? $faNum($statement->live_first_time . ' - ' . $statement->live_last_time)
                                        : (($statement->first_appointment_time && $statement->last_appointment_time)
                                            ? $faNum(substr((string) $statement->first_appointment_time, 0, 5) . ' - ' . substr((string) $statement->last_appointment_time, 0, 5))
                                            : '—');
                                    $statusLabel = $statementStatuses[$statement->status] ?? $statement->status;
                                    $statusVariant = $statementBadgeVariant($statement->status);
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/25 transition-colors">
                                    <td class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 tabular-nums">
                                        #{{ $faNum($statement->id) }}
                                    </td>
                                    <td class="px-4 py-3.5 font-bold text-gray-900 dark:text-white">
                                        {{ $statement->provider->name ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-gray-700 dark:text-gray-200 tabular-nums">
                                        @if($statement->start_date == $statement->end_date)
                                            {{ $faNum($sJalali) }}
                                        @else
                                            {{ $faNum($sJalali) }} تا {{ $faNum($eJalali) }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-gray-700 dark:text-gray-200 tabular-nums">
                                        {{ $timeSlotText }}
                                    </td>
                                    <td class="px-4 py-3.5">
                                        <x-ui.badge :variant="$statusVariant" size="xs"
                                                    :dot="true">{{ $statusLabel }}</x-ui.badge>
                                    </td>
                                    <td class="px-4 py-3.5 text-xs font-medium text-gray-700 dark:text-gray-300">
                                        {{ $statement->user->name ?? '—' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-xs text-gray-500 dark:text-gray-400 tabular-nums">
                                        {{ $statement->created_at ? $faNum(Jalalian::fromCarbon($statement->created_at)->format('Y/m/d H:i')) : '—' }}
                                    </td>
                                    <td class="px-4 py-3.5 text-left">
                                        <div class="flex items-center gap-1.5 justify-end">
                                            <x-ui.action-button
                                                :href="route('user.booking.statement.index', $viewParams)" variant="sky"
                                                size="sm" title="نمایش جزئیات">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </x-ui.action-button>

                                            @if($statement->status !== 'draft')
                                                <x-ui.action-button
                                                    :href="route('user.booking.statement.print', ['statement_id' => $statement->id])"
                                                    target="_blank" variant="emerald" size="sm" title="چاپ PDF">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                         stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                                    </svg>
                                                </x-ui.action-button>
                                            @endif

                                            @can('booking.statement.edit')
                                                <x-ui.action-button type="button"
                                                                    @click="openStatusModal('{{ $statement->id }}', '{{ $statement->status }}', '{{ route('user.booking.statement.update-status', $statement->id) }}')"
                                                                    variant="amber"
                                                                    size="sm"
                                                                    title="تغییر وضعیت">
                                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                         stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                                    </svg>
                                                </x-ui.action-button>
                                            @endcan

                                            @can('booking.statement.delete')
                                                <form
                                                    action="{{ route('user.booking.statement.destroy', $statement->id) }}"
                                                    method="POST" class="inline-flex">
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.delete-button size="sm" title="حذف صورت وضعیت"/>
                                                </form>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/50">
                        @foreach($statements as $statement)
                            @php
                                $sJalali = Jalalian::fromCarbon(Carbon::parse($statement->start_date))->format('Y/m/d');
                                $eJalali = Jalalian::fromCarbon(Carbon::parse($statement->end_date))->format('Y/m/d');
                                $viewParams = [
                                    'provider_id' => $statement->provider_id,
                                    'start_date' => $sJalali,
                                    'end_date' => $eJalali,
                                ];
                                if ($statement->roles_data) {
                                    foreach ($statement->roles_data as $rId => $uId) {
                                        $viewParams['role_' . $rId] = $uId;
                                    }
                                }
                                $timeSlotText = ($statement->live_first_time && $statement->live_last_time)
                                    ? $faNum($statement->live_first_time . ' - ' . $statement->live_last_time)
                                    : (($statement->first_appointment_time && $statement->last_appointment_time)
                                        ? $faNum(substr((string) $statement->first_appointment_time, 0, 5) . ' - ' . substr((string) $statement->last_appointment_time, 0, 5))
                                        : '—');
                                $statusLabel = $statementStatuses[$statement->status] ?? $statement->status;
                                $statusVariant = $statementBadgeVariant($statement->status);
                            @endphp
                            <div class="p-4 space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span
                                                class="text-xs font-black text-indigo-600 dark:text-indigo-400 tabular-nums">#{{ $faNum($statement->id) }}</span>
                                            <span
                                                class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $statement->provider->name ?? '—' }}</span>
                                        </div>
                                        <div
                                            class="mt-1 flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                            <span class="tabular-nums">
                                                @if($statement->start_date == $statement->end_date)
                                                    {{ $faNum($sJalali) }}
                                                @else
                                                    {{ $faNum($sJalali) }} تا {{ $faNum($eJalali) }}
                                                @endif
                                            </span>
                                            <span>•</span>
                                            <span class="tabular-nums">{{ $timeSlotText }}</span>
                                        </div>
                                    </div>
                                    <x-ui.badge :variant="$statusVariant" size="xs"
                                                :dot="true">{{ $statusLabel }}</x-ui.badge>
                                </div>

                                <div
                                    class="flex items-center justify-between gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                                    <span>ثبت‌کننده: <span
                                            class="font-bold text-gray-700 dark:text-gray-300">{{ $statement->user->name ?? '—' }}</span></span>
                                    <span
                                        class="tabular-nums">{{ $statement->created_at ? $faNum(Jalalian::fromCarbon($statement->created_at)->format('Y/m/d H:i')) : '—' }}</span>
                                </div>

                                <div class="flex items-center justify-end gap-1.5 pt-1">
                                    <x-ui.action-button :href="route('user.booking.statement.index', $viewParams)"
                                                        variant="sky" size="sm" title="نمایش جزئیات">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </x-ui.action-button>

                                    @if($statement->status !== 'draft')
                                        <x-ui.action-button
                                            :href="route('user.booking.statement.print', ['statement_id' => $statement->id])"
                                            target="_blank" variant="emerald" size="sm" title="چاپ PDF">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                 stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                            </svg>
                                        </x-ui.action-button>
                                    @endif

                                    @can('booking.statement.edit')
                                        <x-ui.action-button type="button"
                                                            @click="openStatusModal('{{ $statement->id }}', '{{ $statement->status }}', '{{ route('user.booking.statement.update-status', $statement->id) }}')"
                                                            variant="amber"
                                                            size="sm"
                                                            title="تغییر وضعیت">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                 stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                        </x-ui.action-button>
                                    @endcan

                                    @can('booking.statement.delete')
                                        <form action="{{ route('user.booking.statement.destroy', $statement->id) }}"
                                              method="POST" class="inline-flex">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.delete-button size="sm" title="حذف صورت وضعیت"/>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <x-ui.pagination
                        :paginator="$statements"
                        item-label="صورت وضعیت"
                        storage-key="booking_statements_per_page"
                        :compact-when-single-page="true"
                    />
                @endif
            </div>
        @endif

        <div x-show="isPrintModalOpen"
             x-cloak
             class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4"
             role="dialog"
             aria-modal="true"
             aria-labelledby="print-modal-title">
            <div x-show="isPrintModalOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-gray-950/60 backdrop-blur-[2px]"
                 @click="isPrintModalOpen = false"></div>

            <div x-show="isPrintModalOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                 class="relative z-10 w-full sm:max-w-lg max-h-[90dvh] flex flex-col rounded-t-3xl sm:rounded-2xl bg-white dark:bg-gray-800 border-t sm:border border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden text-right">

                <div class="pt-3 pb-3.5 px-5 border-b border-gray-100 dark:border-gray-700/60 shrink-0">
                    <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                </svg>
                            </span>
                            <div>
                                <h3 id="print-modal-title"
                                    class="text-sm sm:text-base font-black text-gray-900 dark:text-white">دریافت خروجی
                                    PDF</h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">انتخاب امضاکنندگان و نقش‌های
                                    نمایش‌داده‌شده در گزارش چاپی</p>
                            </div>
                        </div>
                        <button type="button" @click="isPrintModalOpen = false" aria-label="بستن"
                                class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 flex items-center justify-center cursor-pointer transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-5 overflow-y-auto flex-1 space-y-4">
                    <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        لطفاً برای نقش‌های زیر کاربر مورد نظر را انتخاب کنید تا در خروجی PDF نمایش داده شود.
                    </p>

                    <form id="printForm" action="{{ route('user.booking.statement.print') }}" method="GET"
                          target="_blank" class="space-y-4 pb-6">
                        <input type="hidden" name="provider_id" :value="selectedIds['provider']">
                        <input type="hidden" name="start_date" value="{{ $startDateLocal }}">
                        <input type="hidden" name="end_date" value="{{ $endDateLocal }}">

                        @forelse($statementRoles as $role)
                            <div class="relative" @click.outside="closeResults('{{ $role->id }}')">
                                <label for="modal_role_{{ $role->id }}"
                                       class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                    {{ $role->display_name ?? $role->name }}
                                </label>
                                <div class="relative">
                                    <span
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                        </svg>
                                    </span>
                                    <input type="text"
                                           id="modal_role_{{ $role->id }}"
                                           class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 pr-10 pl-9 text-xs sm:text-sm font-medium text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"
                                           placeholder="جستجوی نام یا موبایل..."
                                           x-model="searches['{{ $role->id }}']"
                                           @input.debounce.300ms="fetchUsers('{{ $role->id }}')"
                                           @focus="showResults['{{ $role->id }}'] = true"
                                           autocomplete="off">

                                    <input type="hidden" name="role_{{ $role->id }}"
                                           :value="selectedIds['{{ $role->id }}']">

                                    <button type="button"
                                            x-show="selectedIds['{{ $role->id }}']"
                                            x-cloak
                                            @click="clearSelection('{{ $role->id }}')"
                                            class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 hover:text-rose-500 cursor-pointer">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>

                                <div
                                    x-show="showResults['{{ $role->id }}'] && (users['{{ $role->id }}'].length > 0 || loading['{{ $role->id }}'])"
                                    x-cloak
                                    x-transition.opacity
                                    class="absolute z-50 mt-1.5 w-full bg-white dark:bg-gray-800 shadow-xl max-h-44 rounded-2xl py-1.5 text-xs sm:text-sm overflow-auto border border-gray-200 dark:border-gray-700">
                                    <template x-if="loading['{{ $role->id }}']">
                                        <div class="py-2.5 px-4 text-gray-500 dark:text-gray-400 text-center">در حال
                                            جستجو...
                                        </div>
                                    </template>
                                    <template x-for="user in users['{{ $role->id }}']" :key="user.id">
                                        <div @click="selectUser('{{ $role->id }}', user)"
                                             class="cursor-pointer py-2 px-3.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 text-gray-900 dark:text-gray-100 flex items-center justify-between gap-2">
                                            <span class="font-bold truncate" x-text="user.name"></span>
                                            <span class="text-[11px] tabular-nums text-gray-400 shrink-0"
                                                  x-text="user.mobile"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        @empty
                            <div
                                class="rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 p-3.5 text-xs text-gray-500 dark:text-gray-400">
                                نقش اضافه‌ای برای امضای صورت وضعیت تنظیم نشده است. می‌توانید مستقیم فایل PDF را دریافت
                                کنید.
                            </div>
                        @endforelse
                    </form>
                </div>

                <div
                    class="px-5 py-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:pb-4 bg-gray-50/80 dark:bg-gray-900/40 border-t border-gray-100 dark:border-gray-700/60 flex flex-row-reverse items-center gap-2.5 shrink-0">
                    <button type="button" @click="submitPrint()"
                            class="flex-1 sm:flex-none h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/20 transition-all cursor-pointer">
                        دریافت PDF
                    </button>
                    <button type="button" @click="isPrintModalOpen = false"
                            class="flex-1 sm:flex-none h-10 px-4 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold transition-colors cursor-pointer">
                        انصراف
                    </button>
                </div>
            </div>
        </div>

        <div x-show="isSaveModalOpen"
             x-cloak
             class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4"
             role="dialog"
             aria-modal="true"
             aria-labelledby="save-modal-title">
            <div x-show="isSaveModalOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-gray-950/60 backdrop-blur-[2px]"
                 @click="isSaveModalOpen = false"></div>

            <div x-show="isSaveModalOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                 class="relative z-10 w-full sm:max-w-lg max-h-[90dvh] flex flex-col rounded-t-3xl sm:rounded-2xl bg-white dark:bg-gray-800 border-t sm:border border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden text-right">

                <div class="pt-3 pb-3.5 px-5 border-b border-gray-100 dark:border-gray-700/60 shrink-0">
                    <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"/>
                                </svg>
                            </span>
                            <div>
                                <h3 id="save-modal-title"
                                    class="text-sm sm:text-base font-black text-gray-900 dark:text-white">ثبت صورت
                                    وضعیت</h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">ذخیره گزارش فعلی در فهرست صورت
                                    وضعیت‌ها</p>
                            </div>
                        </div>
                        <button type="button" @click="isSaveModalOpen = false" aria-label="بستن"
                                class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 flex items-center justify-center cursor-pointer transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-5 overflow-y-auto flex-1">
                    <form id="saveForm" action="{{ route('user.booking.statement.store') }}" method="POST"
                          class="space-y-4 pb-6">
                        @csrf
                        <input type="hidden" name="provider_id" :value="selectedIds['provider']">
                        <input type="hidden" name="start_date" value="{{ $startDateLocal }}">
                        <input type="hidden" name="end_date" value="{{ $endDateLocal }}">

                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">وضعیت صورت
                                وضعیت</label>
                            <x-ui.select
                                name="status"
                                :options="$statusSelectOptions"
                                value="draft"
                                :searchable="false"
                                :clearable="false"
                            />
                        </div>

                        <div>
                            <label for="save_notes"
                                   class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">یادداشت
                                (اختیاری)</label>
                            <textarea name="notes"
                                      id="save_notes"
                                      rows="3"
                                      placeholder="توضیحات یا یادداشت مرتبط با این صورت وضعیت..."
                                      class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all resize-y"></textarea>
                        </div>

                        @if(count($statementRoles) > 0)
                            <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60 space-y-3">
                                <p class="text-xs font-black text-gray-700 dark:text-gray-300">نقش‌های مجاز در صورت
                                    وضعیت:</p>

                                @foreach($statementRoles as $role)
                                    <div class="relative" @click.outside="closeResults('save_{{ $role->id }}')">
                                        <label for="save_role_{{ $role->id }}"
                                               class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                            {{ $role->display_name ?? $role->name }}
                                        </label>
                                        <div class="relative">
                                            <span
                                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                                </svg>
                                            </span>
                                            <input type="text"
                                                   id="save_role_{{ $role->id }}"
                                                   class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 pr-10 pl-9 text-xs sm:text-sm font-medium text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"
                                                   placeholder="جستجوی نام یا موبایل..."
                                                   x-model="searches['save_{{ $role->id }}']"
                                                   @input.debounce.300ms="fetchUsers('{{ $role->id }}', 'save_')"
                                                   @focus="showResults['save_{{ $role->id }}'] = true"
                                                   autocomplete="off">

                                            <input type="hidden" name="role_{{ $role->id }}"
                                                   :value="selectedIds['save_{{ $role->id }}']">

                                            <button type="button"
                                                    x-show="selectedIds['save_{{ $role->id }}']"
                                                    x-cloak
                                                    @click="clearSelection('save_{{ $role->id }}')"
                                                    class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 hover:text-rose-500 cursor-pointer">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                        </div>

                                        <div
                                            x-show="showResults['save_{{ $role->id }}'] && (users['save_{{ $role->id }}'].length > 0 || loading['save_{{ $role->id }}'])"
                                            x-cloak
                                            x-transition.opacity
                                            class="absolute z-50 mt-1.5 w-full bg-white dark:bg-gray-800 shadow-xl max-h-44 rounded-2xl py-1.5 text-xs sm:text-sm overflow-auto border border-gray-200 dark:border-gray-700">
                                            <template x-if="loading['save_{{ $role->id }}']">
                                                <div class="py-2.5 px-4 text-gray-500 dark:text-gray-400 text-center">در
                                                    حال جستجو...
                                                </div>
                                            </template>
                                            <template x-for="user in users['save_{{ $role->id }}']" :key="user.id">
                                                <div @click="selectUser('save_{{ $role->id }}', user)"
                                                     class="cursor-pointer py-2 px-3.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 text-gray-900 dark:text-gray-100 flex items-center justify-between gap-2">
                                                    <span class="font-bold truncate" x-text="user.name"></span>
                                                    <span class="text-[11px] tabular-nums text-gray-400 shrink-0"
                                                          x-text="user.mobile"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </form>
                </div>

                <div
                    class="px-5 py-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:pb-4 bg-gray-50/80 dark:bg-gray-900/40 border-t border-gray-100 dark:border-gray-700/60 flex flex-row-reverse items-center gap-2.5 shrink-0">
                    <button type="button" @click="submitSave()"
                            class="flex-1 sm:flex-none h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/20 transition-all cursor-pointer">
                        ثبت صورت وضعیت
                    </button>
                    <button type="button" @click="isSaveModalOpen = false"
                            class="flex-1 sm:flex-none h-10 px-4 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold transition-colors cursor-pointer">
                        انصراف
                    </button>
                </div>
            </div>
        </div>

        <div x-show="isStatusModalOpen"
             x-cloak
             class="fixed inset-0 z-[90] flex items-end sm:items-center justify-center p-0 sm:p-4"
             role="dialog"
             aria-modal="true"
             aria-labelledby="status-modal-title">
            <div x-show="isStatusModalOpen"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-gray-950/60 backdrop-blur-[2px]"
                 @click="isStatusModalOpen = false"></div>

            <div x-show="isStatusModalOpen"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-4 sm:scale-95"
                 class="relative z-10 w-full sm:max-w-md max-h-[90dvh] flex flex-col rounded-t-3xl sm:rounded-2xl bg-white dark:bg-gray-800 border-t sm:border border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden text-right">

                <div class="pt-3 pb-3.5 px-5 border-b border-gray-100 dark:border-gray-700/60 shrink-0">
                    <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                            </span>
                            <div>
                                <h3 id="status-modal-title"
                                    class="text-sm sm:text-base font-black text-gray-900 dark:text-white">تغییر وضعیت
                                    صورت وضعیت</h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">وضعیت جدید را انتخاب و ذخیره
                                    کنید</p>
                            </div>
                        </div>
                        <button type="button" @click="isStatusModalOpen = false" aria-label="بستن"
                                class="w-8 h-8 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 flex items-center justify-center cursor-pointer transition-colors">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="p-5 overflow-y-auto flex-1">
                    <form id="statusForm" :action="editingStatementAction" method="POST" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="status" :value="editingStatementStatus">

                        <div role="radiogroup" aria-label="انتخاب وضعیت" class="space-y-2.5">
                            @foreach($statementStatuses as $key => $label)
                                <button type="button"
                                        role="radio"
                                        :aria-checked="editingStatementStatus === @js($key) ? 'true' : 'false'"
                                        @click="editingStatementStatus = @js($key)"
                                        :class="editingStatementStatus === @js($key)
                                            ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/40 ring-2 ring-indigo-500/20'
                                            : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/60 hover:border-gray-300 dark:hover:border-gray-600'"
                                        class="w-full flex items-center justify-between gap-3 px-4 py-3 rounded-xl border transition-all cursor-pointer text-right">
                                    <div class="flex items-center gap-2.5">
                                        <span
                                            :class="editingStatementStatus === @js($key) ? 'border-indigo-600 bg-indigo-600' : 'border-gray-300 dark:border-gray-600'"
                                            class="w-4 h-4 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors">
                                            <span x-show="editingStatementStatus === @js($key)"
                                                  class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                        </span>
                                        <span
                                            class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">{{ $label }}</span>
                                    </div>
                                    <x-ui.badge :variant="$statementBadgeVariant($key)"
                                                size="xs">{{ $label }}</x-ui.badge>
                                </button>
                            @endforeach
                        </div>
                    </form>
                </div>

                <div
                    class="px-5 py-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:pb-4 bg-gray-50/80 dark:bg-gray-900/40 border-t border-gray-100 dark:border-gray-700/60 flex flex-row-reverse items-center gap-2.5 shrink-0">
                    <button type="button" @click="submitStatus()"
                            class="flex-1 sm:flex-none h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/20 transition-all cursor-pointer">
                        ذخیره وضعیت
                    </button>
                    <button type="button" @click="isStatusModalOpen = false"
                            class="flex-1 sm:flex-none h-10 px-4 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold transition-colors cursor-pointer">
                        انصراف
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            const startJdp = () => {
                if (window.jalaliDatepicker) {
                    window.jalaliDatepicker.startWatch({zIndex: 1000});
                }
            };
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', startJdp);
            } else {
                startJdp();
            }
        })();

        function statementFilter() {
            const initialRoles = @js($rolesInit);
            const selectedProviderId = @js($selectedProviderId ? (string) $selectedProviderId : '');
            const searchUsersUrl = @js(route('user.booking.statement.search-users'));

            return {
                searches: {},
                selectedIds: {},
                users: {},
                showResults: {},
                loading: {},
                isPrintModalOpen: false,
                isSaveModalOpen: false,
                isStatusModalOpen: false,
                showDateModal: false,
                dateRangeMode: @js($effectiveDateRange),
                startDate: @js((string) $startDateLocal),
                endDate: @js((string) $endDateLocal),
                datePresets: {
                    today: { start: @js($todayJalali), end: @js($todayJalali) },
                    week: { start: @js($weekStartJalali), end: @js($todayJalali) },
                    month: { start: @js($monthStartJalali), end: @js($todayJalali) },
                },
                editingStatementId: null,
                editingStatementStatus: '',
                editingStatementAction: '',

                init() {
                    this.selectedIds['provider'] = selectedProviderId;

                    initialRoles.forEach((role) => {
                        this.searches[role.id] = role.name || '';
                        this.selectedIds[role.id] = role.userId || '';
                        this.users[role.id] = [];
                        this.showResults[role.id] = false;
                        this.loading[role.id] = false;

                        const saveKey = 'save_' + role.id;
                        this.searches[saveKey] = role.name || '';
                        this.selectedIds[saveKey] = role.userId || '';
                        this.users[saveKey] = [];
                        this.showResults[saveKey] = false;
                        this.loading[saveKey] = false;
                    });
                },

                async fetchUsers(roleId, prefix = '') {
                    const key = prefix + roleId;
                    const q = (this.searches[key] || '').trim();
                    if (!q) {
                        this.users[key] = [];
                        return;
                    }

                    this.loading[key] = true;
                    try {
                        const response = await fetch(`${searchUsersUrl}?q=${encodeURIComponent(q)}&role_id=${encodeURIComponent(roleId)}`);
                        const data = await response.json();
                        this.users[key] = data.data || [];
                        this.showResults[key] = true;
                    } catch (error) {
                        console.error('Error fetching users:', error);
                    } finally {
                        this.loading[key] = false;
                    }
                },

                selectUser(key, user) {
                    this.selectedIds[key] = String(user.id);
                    this.searches[key] = user.name;
                    this.showResults[key] = false;
                },

                clearSelection(key) {
                    this.selectedIds[key] = '';
                    this.searches[key] = '';
                    this.users[key] = [];
                },

                closeResults(key) {
                    this.showResults[key] = false;
                },

                closeAllModals() {
                    this.isPrintModalOpen = false;
                    this.isSaveModalOpen = false;
                    this.isStatusModalOpen = false;
                    this.showDateModal = false;
                },

                handleDateRangeChange(mode) {
                    this.dateRangeMode = mode;
                    if (mode === 'custom') {
                        this.openDateModal();
                        return;
                    }
                    const preset = this.datePresets[mode];
                    if (preset) {
                        this.startDate = preset.start;
                        this.endDate = preset.end;
                    }
                },

                openDateModal() {
                    this.showDateModal = true;
                    this.$nextTick(() => {
                        if (window.jalaliDatepicker) {
                            window.jalaliDatepicker.startWatch();
                        }
                    });
                },

                applyCustomDates() {
                    this.startDate = this.$refs.dateFromInput ? this.$refs.dateFromInput.value : this.startDate;
                    this.endDate = this.$refs.dateToInput ? this.$refs.dateToInput.value : this.endDate;
                    this.showDateModal = false;
                    this.$nextTick(() => this.$refs.statementFilterForm?.submit());
                },

                openPrintModal() {
                    this.isPrintModalOpen = true;
                },

                openSaveModal() {
                    this.isSaveModalOpen = true;
                },

                openStatusModal(id, status, action) {
                    this.editingStatementId = id;
                    this.editingStatementStatus = status;
                    this.editingStatementAction = action;
                    this.isStatusModalOpen = true;
                },

                submitPrint() {
                    document.getElementById('printForm')?.submit();
                    this.isPrintModalOpen = false;
                },

                submitSave() {
                    document.getElementById('saveForm')?.submit();
                    this.isSaveModalOpen = false;
                },

                submitStatus() {
                    document.getElementById('statusForm')?.submit();
                    this.isStatusModalOpen = false;
                },
            };
        }
    </script>
@endsection
