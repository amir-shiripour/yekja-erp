@php use Modules\Booking\Entities\Appointment; @endphp
@extends('layouts.user')

@php
    $clientLabel = config('clients.labels.singular', 'مشتری');
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $statusLabels = [
        Appointment::STATUS_CONFIRMED => 'تایید شده',
        Appointment::STATUS_IN_PROGRESS => 'در حال انجام',
        Appointment::STATUS_PENDING => 'در انتظار تایید',
        Appointment::STATUS_PENDING_PAYMENT => 'در انتظار پرداخت',
        Appointment::STATUS_DONE => 'انجام شده',
        Appointment::STATUS_CANCELED_BY_CLIENT => "لغو ($clientLabel)",
        Appointment::STATUS_CANCELED_BY_ADMIN => 'لغو (ادمین)',
        Appointment::STATUS_NO_SHOW => 'عدم حضور',
        Appointment::STATUS_RESCHEDULED => 'جابجا شده',
        Appointment::STATUS_DRAFT => 'پیش‌نویس',
    ];

    $statusBadgeMap = [
        Appointment::STATUS_DRAFT => ['label' => 'پیش‌نویس', 'variant' => 'secondary'],
        Appointment::STATUS_PENDING => ['label' => 'در انتظار تایید', 'variant' => 'amber'],
        Appointment::STATUS_PENDING_PAYMENT => ['label' => 'در انتظار پرداخت', 'variant' => 'amber'],
        Appointment::STATUS_CONFIRMED => ['label' => 'تایید شده', 'variant' => 'emerald'],
        Appointment::STATUS_IN_PROGRESS => ['label' => 'در حال انجام', 'variant' => 'indigo'],
        Appointment::STATUS_CANCELED_BY_ADMIN => ['label' => 'لغو شده (ادمین)', 'variant' => 'rose'],
        Appointment::STATUS_CANCELED_BY_CLIENT => ['label' => "لغو شده ($clientLabel)", 'variant' => 'rose'],
        Appointment::STATUS_NO_SHOW => ['label' => 'عدم حضور', 'variant' => 'secondary'],
        Appointment::STATUS_DONE => ['label' => 'انجام شده', 'variant' => 'sky'],
        Appointment::STATUS_RESCHEDULED => ['label' => 'جابجا شده', 'variant' => 'purple'],
    ];

    $statusFilterOptions = collect([['value' => '', 'label' => 'همه وضعیت‌ها']])
        ->merge(collect($statusLabels)->map(fn ($lbl, $val) => ['value' => (string) $val, 'label' => $lbl]))
        ->values()
        ->all();

    $serviceFilterOptions = collect([['value' => '', 'label' => "همه {$servicesLabel}"]])
        ->merge(collect($services ?? [])->map(fn ($s) => ['value' => (string) $s->id, 'label' => $s->name]))
        ->values()
        ->all();

    $providerFilterOptions = collect([['value' => '', 'label' => "همه {$providersLabel}"]])
        ->merge(collect($providers ?? [])->map(fn ($p) => ['value' => (string) $p->id, 'label' => $p->name]))
        ->values()
        ->all();

    $sortFilterOptions = [
        ['value' => 'created_desc', 'label' => 'جدیدترین زمان ثبت'],
        ['value' => 'newest', 'label' => 'جدیدترین زمان نوبت'],
        ['value' => 'oldest', 'label' => 'قدیمی‌ترین زمان نوبت'],
        ['value' => 'custom', 'label' => 'بازه زمانی دلخواه'],
    ];

    $hasProviders = !empty($providers) && count($providers) > 0;
    $effectiveSort = request()->filled('sort')
        ? (string) request('sort')
        : ((request()->filled('date_from') || request()->filled('date_to')) ? 'custom' : 'created_desc');

    $activeFiltersCount = count(array_filter(
        request()->only(['q', 'status', 'service_id', 'provider_user_id', 'date_from', 'date_to']),
        fn ($v) => !empty($v)
    ));
    if ($effectiveSort !== 'created_desc' && $effectiveSort !== 'custom') {
        $activeFiltersCount++;
    }

    $pendingCount = ($statusCounts[Appointment::STATUS_PENDING] ?? 0)
        + ($statusCounts[Appointment::STATUS_PENDING_PAYMENT] ?? 0);

    $tz = config('booking.timezones.display_default', 'Asia/Tehran');
@endphp

@section('title', 'نوبت‌ها')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8" dir="rtl">

        @includeIf('partials.jalali-date-picker')

        <header class="space-y-2.5 sm:space-y-3">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            مدیریت نوبت‌ها
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                    <x-ui.filter-trigger target="booking-appointments-filter" :active-count="$activeFiltersCount"/>

                    <a href="{{ route('user.booking.schedule.index') }}"
                       title="برنامه زمانی"
                       aria-label="برنامه زمانی"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="hidden sm:inline">برنامه زمانی</span>
                    </a>

                    <a href="{{ route('user.booking.appointments.create') }}"
                       title="ثبت نوبت جدید"
                       aria-label="ثبت نوبت جدید"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">ثبت نوبت جدید</span>
                    </a>
                </div>
            </div>
        </header>

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                        :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="danger" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل نوبت‌ها" :value="$faNum(number_format($totalCount))" unit="نوبت" variant="indigo">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="تایید شده"
                           :value="$faNum(number_format($statusCounts[Appointment::STATUS_CONFIRMED] ?? 0))" unit="نوبت"
                           variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="در انتظار" :value="$faNum(number_format($pendingCount))" unit="نوبت" variant="amber">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="انجام شده"
                           :value="$faNum(number_format($statusCounts[Appointment::STATUS_DONE] ?? 0))" unit="نوبت"
                           variant="sky">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        <style>
            .jdp-container {
                z-index: 99999 !important;
            }
        </style>
        <div x-data="{
            sortMode: @js($effectiveSort),
            dateFrom: @js((string) request('date_from', '')),
            dateTo: @js((string) request('date_to', '')),
            showDateModal: false,
            openDateModal() {
                this.showDateModal = true;
                this.$nextTick(() => {
                    if (window.jalaliDatepicker) {
                        window.jalaliDatepicker.startWatch();
                    }
                });
            },
            applyCustomDates() {
                this.dateFrom = this.$refs.dateFromInput ? this.$refs.dateFromInput.value : this.dateFrom;
                this.dateTo = this.$refs.dateToInput ? this.$refs.dateToInput.value : this.dateTo;
                this.showDateModal = false;
                this.$nextTick(() => this.$refs.filterForm.submit());
            }
        }">
            <form x-ref="filterForm" method="GET" action="{{ route('user.booking.appointments.index') }}">
                <input type="hidden" name="date_from" :value="sortMode === 'custom' ? dateFrom : ''">
                <input type="hidden" name="date_to" :value="sortMode === 'custom' ? dateTo : ''">

                <x-ui.filter-bar id="booking-appointments-filter"
                                 title="فیلتر و جستجوی نوبت‌ها"
                                 grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
                    <div class="{{ $hasProviders ? 'sm:col-span-2 lg:col-span-3' : 'sm:col-span-2 lg:col-span-4' }}">
                        <div class="relative">
                            <span
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <input type="text"
                                   name="q"
                                   value="{{ request('q') }}"
                                   placeholder="نام، موبایل، کد ملی..."
                                   class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                        </div>
                    </div>

                    <div class="sm:col-span-1 lg:col-span-2">
                        <x-ui.select
                            name="status"
                            :options="$statusFilterOptions"
                            :value="(string) request('status', '')"
                            placeholder="همه وضعیت‌ها"
                            :searchable="false"
                            :clearable="false"
                        />
                    </div>

                    <div class="sm:col-span-1 lg:col-span-2">
                        <x-ui.select
                            name="service_id"
                            :options="$serviceFilterOptions"
                            :value="(string) request('service_id', '')"
                            placeholder="همه {{ $servicesLabel }}"
                            searchPlaceholder="جستجوی {{ $serviceLabel }}..."
                            :searchable="true"
                            :clearable="false"
                        />
                    </div>

                    @if($hasProviders)
                        <div class="sm:col-span-1 lg:col-span-2">
                            <x-ui.select
                                name="provider_user_id"
                                :options="$providerFilterOptions"
                                :value="(string) request('provider_user_id', '')"
                                placeholder="همه {{ $providersLabel }}"
                                searchPlaceholder="جستجوی {{ $providerLabel }}..."
                                :searchable="true"
                                :clearable="false"
                            />
                        </div>
                    @endif

                    <div class="sm:col-span-1 lg:col-span-2 flex items-center gap-1.5">
                        <div class="flex-1 min-w-0">
                            <x-ui.select
                                name="sort"
                                :options="$sortFilterOptions"
                                :value="$effectiveSort"
                                placeholder="زمان نوبت"
                                :searchable="false"
                                :clearable="false"
                                @change="sortMode = $event.detail; if ($event.detail === 'custom') { openDateModal(); }"
                            />
                        </div>
                        <button type="button"
                                x-show="sortMode === 'custom'"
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

                    <div
                        class="{{ $hasProviders ? 'sm:col-span-2 lg:col-span-1' : 'sm:col-span-2 lg:col-span-2' }} flex items-center gap-1.5">
                        <button type="submit"
                                title="اعمال فیلتر"
                                class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            <span class="lg:hidden">اعمال فیلتر</span>
                            @if(!$hasProviders)
                                <span class="hidden lg:inline">فیلتر</span>
                            @endif
                        </button>

                        @if($activeFiltersCount > 0 || request()->hasAny(['q', 'status', 'service_id', 'provider_user_id', 'date_from', 'date_to', 'sort']))
                            <a href="{{ route('user.booking.appointments.index') }}"
                               title="پاک کردن فیلترها"
                               aria-label="پاک کردن فیلترها"
                               class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors cursor-pointer shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M6 18L18 6M6 6l12 12"/>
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
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">انتخاب بازه زمانی
                            دلخواه</h3>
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
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">از
                                تاریخ</label>
                            <input type="text"
                                   x-ref="dateFromInput"
                                   x-model="dateFrom"
                                   data-jdp
                                   data-jdp-only-date
                                   placeholder="1405/01/01"
                                   class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3 text-sm font-medium text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all dir-ltr text-center">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">تا
                                تاریخ</label>
                            <input type="text"
                                   x-ref="dateToInput"
                                   x-model="dateTo"
                                   data-jdp
                                   data-jdp-only-date
                                   placeholder="1405/12/29"
                                   class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3 text-sm font-medium text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all dir-ltr text-center">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                        <button type="button" @click="dateFrom = ''; dateTo = ''; showDateModal = false"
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
        </div>

        @if($appointments->count() > 0)
            <div
                class="hidden md:block bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full whitespace-nowrap text-sm text-right">
                        <thead
                            class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                        <tr>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 w-14">#</th>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">{{ $clientLabel }}</th>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-center">تاریخ
                                ایجاد
                            </th>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">{{ $serviceLabel }}
                                / {{ $providerLabel }}</th>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">تاریخ و ساعت
                                نوبت
                            </th>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">مدت</th>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-center">
                                وضعیت
                            </th>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-center">
                                ایجادکننده
                            </th>
                            <th class="px-4 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">
                                عملیات
                            </th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @foreach($appointments as $a)
                            @php
                                $startLocal = $a->start_at_utc ? $a->start_at_utc->copy()->timezone($tz) : null;
                                $endLocal = $a->end_at_utc ? $a->end_at_utc->copy()->timezone($tz) : null;
                                $dateJalali = $startLocal ? \Morilog\Jalali\Jalalian::fromDateTime($startLocal)->format('Y/m/d') : '—';
                                $startTime = $startLocal ? $startLocal->format('H:i') : '';
                                $endTime = $endLocal ? $endLocal->format('H:i') : '';
                                $durationMinutes = ($startLocal && $endLocal) ? $startLocal->diffInMinutes($endLocal) : null;

                                $createdTz = $a->created_at ? $a->created_at->copy()->timezone($tz) : null;
                                $createdJalali = $createdTz ? \Morilog\Jalali\Jalalian::fromDateTime($createdTz)->format('Y/m/d') : '—';
                                $createdTime = $createdTz ? $createdTz->format('H:i') : '';

                                $statusKey = strtoupper((string) $a->status);
                                $statusMeta = $statusBadgeMap[$statusKey] ?? ['label' => $a->status, 'variant' => 'secondary'];
                            @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                <td class="px-4 py-3.5 text-xs font-bold text-gray-400 dark:text-gray-500 tabular-nums">
                                    {{ $faNum($a->id) }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-col">
                                        <span
                                            class="font-bold text-gray-900 dark:text-white">{{ optional($a->client)->full_name ?: '—' }}</span>
                                        @if(optional($a->client)->phone)
                                            <span
                                                class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums dir-ltr text-right">{{ $faNum(optional($a->client)->phone) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="flex flex-col items-center">
                                        <span
                                            class="text-xs font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $faNum($createdJalali) }}</span>
                                        @if($createdTime)
                                            <span class="text-[11px] text-gray-400 mt-0.5 tabular-nums"
                                                  dir="ltr">{{ $faNum($createdTime) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-col">
                                        <span
                                            class="font-bold text-gray-800 dark:text-gray-200 text-xs sm:text-sm">{{ optional($a->service)->name ?: '—' }}</span>
                                        <span
                                            class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ optional($a->provider)->name ?: '—' }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-col">
                                        <span
                                            class="font-bold text-gray-900 dark:text-white tabular-nums text-xs sm:text-sm">{{ $faNum($dateJalali) }}</span>
                                        @if($startTime)
                                            <span
                                                class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums dir-ltr text-right">{{ $faNum($startTime) }} - {{ $faNum($endTime) }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-ui.badge variant="secondary"
                                                size="xs">{{ $durationMinutes !== null ? ($faNum($durationMinutes) . ' دقیقه') : '—' }}</x-ui.badge>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    <div class="flex flex-col items-center gap-1">
                                        <x-ui.badge :variant="$statusMeta['variant']"
                                                    :dot="true">{{ $statusMeta['label'] }}</x-ui.badge>
                                        @if($a->cancel_reason)
                                            <span
                                                class="text-[10px] text-rose-600 dark:text-rose-400 font-medium line-clamp-1 max-w-[140px]"
                                                title="{{ $a->cancel_reason }}">
                                                    {{ $a->cancel_reason }}
                                                </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-center">
                                    @if($a->creator)
                                        <span
                                            class="text-xs font-bold text-gray-800 dark:text-gray-200">{{ $a->creator->name }}</span>
                                    @elseif($a->created_by_type === Appointment::CREATED_BY_CLIENT_ONLINE)
                                        <x-ui.badge variant="emerald" size="xs">رزرو آنلاین</x-ui.badge>
                                    @else
                                        <span class="text-xs text-gray-400">سیستم</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-left">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($a->client_id)
                                            <x-ui.action-button
                                                :href="route('user.booking.appointments.create', ['client_id' => $a->client_id])"
                                                variant="emerald" title="ثبت نوبت بعدی">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M12 4v16m8-8H4"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endif

                                        <x-ui.action-button :href="route('user.booking.appointments.show', $a)"
                                                            variant="sky" title="مشاهده نوبت">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </x-ui.action-button>

                                        @can('booking.appointments.edit')
                                            @if($a->isAutoCanceledPendingPayment())
                                                <form method="POST"
                                                      action="{{ route('user.booking.appointments.restore-pending-payment', $a) }}"
                                                      class="inline-flex"
                                                      onsubmit="return confirm('آیا از بازگردانی این نوبت به حالت «در انتظار پرداخت» اطمینان دارید؟');">
                                                    @csrf
                                                    <button type="submit"
                                                            title="بازگردانی به در انتظار پرداخت"
                                                            class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 hover:bg-amber-100 border border-amber-200/80 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/50 flex items-center justify-center transition-colors cursor-pointer">
                                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                             stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  d="M9 15L3 9m0 0l6-6M3 9h12a6 6 0 010 12h-3"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            @endif

                                            <x-ui.action-button :href="route('user.booking.appointments.edit', $a)"
                                                                variant="indigo" title="ویرایش نوبت">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <x-ui.pagination :paginator="$appointments" item-label="نوبت"/>
            </div>

            <div class="md:hidden space-y-3">
                @foreach($appointments as $a)
                    @php
                        $startLocal = $a->start_at_utc ? $a->start_at_utc->copy()->timezone($tz) : null;
                        $endLocal = $a->end_at_utc ? $a->end_at_utc->copy()->timezone($tz) : null;
                        $dateJalali = $startLocal ? \Morilog\Jalali\Jalalian::fromDateTime($startLocal)->format('Y/m/d') : '—';
                        $startTime = $startLocal ? $startLocal->format('H:i') : '';
                        $endTime = $endLocal ? $endLocal->format('H:i') : '';
                        $durationMinutes = ($startLocal && $endLocal) ? $startLocal->diffInMinutes($endLocal) : null;
                        $statusKey = strtoupper((string) $a->status);
                        $statusMeta = $statusBadgeMap[$statusKey] ?? ['label' => $a->status, 'variant' => 'secondary'];
                    @endphp
                    <div
                        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ optional($a->client)->full_name ?: '—' }}</h3>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">
                                        #{{ $faNum($a->id) }}
                                        @if(optional($a->client)->phone)
                                            · {{ $faNum(optional($a->client)->phone) }}
                                        @endif
                                    </p>
                                </div>
                                <x-ui.badge :variant="$statusMeta['variant']" :dot="true"
                                            size="xs">{{ $statusMeta['label'] }}</x-ui.badge>
                            </div>

                            <div
                                class="grid grid-cols-2 gap-2 text-xs pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                <div>
                                    <span class="text-[10px] text-gray-400 block">{{ $serviceLabel }}</span>
                                    <span
                                        class="font-bold text-gray-800 dark:text-gray-200">{{ optional($a->service)->name ?: '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] text-gray-400 block">{{ $providerLabel }}</span>
                                    <span
                                        class="font-bold text-gray-800 dark:text-gray-200">{{ optional($a->provider)->name ?: '—' }}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] text-gray-400 block">تاریخ و ساعت</span>
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $faNum($dateJalali) }} · {{ $faNum($startTime) }}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] text-gray-400 block">مدت</span>
                                    <span
                                        class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $durationMinutes !== null ? ($faNum($durationMinutes) . ' دقیقه') : '—' }}</span>
                                </div>
                            </div>
                        </div>

                        <div
                            class="flex items-center justify-end gap-2 px-4 py-2.5 border-t border-gray-100 dark:border-gray-700/50 bg-gray-50/50 dark:bg-gray-900/20">
                            <div class="flex items-center gap-1.5">
                                @if($a->client_id)
                                    <x-ui.action-button
                                        :href="route('user.booking.appointments.create', ['client_id' => $a->client_id])"
                                        variant="emerald" title="نوبت بعدی">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </x-ui.action-button>
                                @endif
                                <x-ui.action-button :href="route('user.booking.appointments.show', $a)" variant="sky"
                                                    title="مشاهده">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </x-ui.action-button>
                                @can('booking.appointments.edit')
                                    <x-ui.action-button :href="route('user.booking.appointments.edit', $a)"
                                                        variant="indigo" title="ویرایش">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </x-ui.action-button>
                                @endcan
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="md:hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                <x-ui.pagination :paginator="$appointments" item-label="نوبت"/>
            </div>
        @else
            <x-ui.empty-state
                :title="$activeFiltersCount > 0 ? 'نوبتی با این فیلترها یافت نشد' : 'هیچ نوبتی ثبت نشده است'"
                :description="$activeFiltersCount > 0 ? 'فیلترهای جستجو را تغییر دهید یا پاک کنید.' : 'برای شروع، اولین نوبت را ثبت کنید.'"
                :action-label="$activeFiltersCount > 0 ? 'پاک کردن فیلترها' : 'ثبت نوبت جدید'"
                :action-url="$activeFiltersCount > 0 ? route('user.booking.appointments.index') : route('user.booking.appointments.create')"
            />
        @endif

    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (window.jalaliDatepicker) {
                window.jalaliDatepicker.startWatch();
            }
        });
    </script>
@endsection
