@extends('layouts.user')

@php
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');
    $displayTz = config('booking.timezones.display_default', auth()->user()->timezone ?? config('app.timezone', 'Asia/Tehran'));

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $periodVal = $period ?? '30d';
    $periodText = $periodLabel ?? '۳۰ روز اخیر';
    $doneCount = (int) ($done ?? 0);
    $confirmedAndDone = (int) ($confirmed ?? 0) + $doneCount;
    $canceledAndNoShow = (int) ($canceled ?? 0) + (int) ($noShow ?? 0);
    $revenueAmount = (int) round((float) ($revenue ?? 0));
    $apptGrowth = $appointmentsGrowthPercent ?? null;
    $revGrowth = $revenueGrowthPercent ?? null;

    $revSeries = $revenueChartData ?? [];
    $hrLabels = $hourlyLabels ?? [];
    $hrSeries = $hourlyData ?? [];
    $pendingList = $pendingAppointments ?? collect();
    $providersTopList = $topProviders ?? collect();

    $activeServicesCnt = (int) ($activeServicesCount ?? 0);
    $categoriesCnt = (int) ($categoriesCount ?? 0);
    $statementsCnt = (int) ($statementsCount ?? 0);
    $draftStatementsCnt = (int) ($draftStatementsCount ?? 0);

    $todayJalaliText = class_exists(\Morilog\Jalali\Jalalian::class)
        ? $faNum(\Morilog\Jalali\Jalalian::now()->format('Y/m/d'))
        : $faNum(now($displayTz)->format('Y/m/d'));

    $completionRate = $total > 0 ? round(($confirmedAndDone / $total) * 100, 1) : 0;
    $cancelRate = $total > 0 ? round(($canceled / $total) * 100, 1) : 0;
    $noShowRate = $total > 0 ? round(($noShow / $total) * 100, 1) : 0;
    $avgRevenuePerAppt = $confirmedAndDone > 0 ? (int) round($revenueAmount / $confirmedAndDone) : 0;

    $peakDayCount = 0;
    $peakDayLabel = '—';
    $chartDataValues = array_values($chartData ?? []);
    $chartLabelValues = array_values($chartLabels ?? []);
    foreach ($chartDataValues as $cIdx => $cVal) {
        if ((int) $cVal >= $peakDayCount && (int) $cVal > 0) {
            $peakDayCount = (int) $cVal;
            $peakDayLabel = $chartLabelValues[$cIdx] ?? '—';
        }
    }
    $daysCountInChart = max(1, count($chartDataValues));
    $avgDailyAppointments = round($total / $daysCountInChart, 1);

    $statusBadgeMap = [
        'CONFIRMED' => ['label' => 'تایید شده', 'variant' => 'emerald'],
        'DONE' => ['label' => 'انجام شده', 'variant' => 'sky'],
        'IN_PROGRESS' => ['label' => 'در حال انجام', 'variant' => 'indigo'],
        'PENDING' => ['label' => 'در انتظار تایید', 'variant' => 'amber'],
        'PENDING_PAYMENT' => ['label' => 'در انتظار پرداخت', 'variant' => 'amber'],
        'DRAFT' => ['label' => 'پیش‌نویس', 'variant' => 'neutral'],
        'RESCHEDULED' => ['label' => 'زمان‌بندی مجدد', 'variant' => 'sky'],
        'CANCELED' => ['label' => 'لغو شده', 'variant' => 'rose'],
        'CANCELLED' => ['label' => 'لغو شده', 'variant' => 'rose'],
        'CANCELED_BY_CLIENT' => ['label' => 'لغو توسط بیمار', 'variant' => 'rose'],
        'CANCELED_BY_ADMIN' => ['label' => 'لغو توسط ادمین', 'variant' => 'rose'],
        'NO_SHOW' => ['label' => 'عدم حضور', 'variant' => 'neutral'],
    ];

    $operationsItems = [];

    if (auth()->user()?->can('booking.monitoring.access')) {
        $operationsItems[] = [
            'variant' => 'rose',
            'href' => route('user.booking.monitoring.index'),
            'label' => 'مانیتورینگ زنده',
            'description' => 'پایش لحظه‌ای اتاق‌ها، صف پذیرش و جریان نوبت‌ها',
            'badge' => $todaysAppointmentsCount > 0 ? ($faNum($todaysAppointmentsCount) . ' امروز') : 'زنده',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
        ];
    }

    if (auth()->user()?->can('booking.appointments.view')) {
        $operationsItems[] = [
            'variant' => 'emerald',
            'href' => route('user.booking.appointments.index'),
            'label' => 'لیست نوبت‌ها',
            'description' => 'مدیریت کامل، فیلتر، ویرایش و وضعیت تمامی نوبت‌ها',
            'badge' => $faNum($total) . ' مورد',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
        ];
        $operationsItems[] = [
            'variant' => 'sky',
            'href' => route('user.booking.schedule.index'),
            'label' => 'تقویم و برنامه روزانه',
            'description' => 'مشاهده نمای تقویمی و زمان‌بندی پذیرش مراجعین',
            'badge' => null,
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        ];
    }

    $operationsItems[] = [
        'variant' => 'amber',
        'href' => route('user.booking.statement.index'),
        'label' => 'صورت وضعیت‌ها',
        'description' => 'گزارش تجمیعی، ثبت و خروجی PDF کارکرد ' . $providersLabel,
        'badge' => $draftStatementsCnt > 0 ? ($faNum($draftStatementsCnt) . ' پیش‌نویس') : ($statementsCnt > 0 ? $faNum($statementsCnt) : null),
        'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
    ];

    $managementItems = [];

    if (auth()->user()?->can('booking.services.view')) {
        $managementItems[] = [
            'variant' => 'purple',
            'href' => route('user.booking.services.index'),
            'label' => 'مدیریت ' . $servicesLabel,
            'description' => 'تعریف خدمات، تعرفه‌ها، زمان‌بندی و قیمت‌گذاری ویژه',
            'badge' => $faNum($activeServicesCnt) . ' فعال',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>',
        ];
    }

    if (auth()->user()?->can('booking.categories.view')) {
        $managementItems[] = [
            'variant' => 'emerald',
            'href' => route('user.booking.categories.index'),
            'label' => 'دسته‌بندی‌ها',
            'description' => 'گروه‌بندی و اولویت نمایش ' . $servicesLabel,
            'badge' => $faNum($categoriesCnt) . ' دسته',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
        ];
    }

    if (auth()->user()?->can('booking.availability.manage')) {
        $managementItems[] = [
            'variant' => 'sky',
            'href' => route('user.booking.providers.index'),
            'label' => 'برنامه ' . $providersLabel,
            'description' => 'تنظیم شیفت‌های کاری، ساعات استراحت و تعطیلات ' . $providersLabel,
            'badge' => null,
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        ];
    }

    if (auth()->user()?->can('booking.forms.view')) {
        $managementItems[] = [
            'variant' => 'indigo',
            'href' => route('user.booking.forms.index'),
            'label' => 'فرم‌های اختصاصی',
            'description' => 'ساخت و ویرایش فرم‌های پذیرش، پرونده و چارت دندانی',
            'badge' => null,
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        ];
    }

    if (auth()->user()?->can('booking.settings.manage')) {
        $managementItems[] = [
            'variant' => 'slate',
            'href' => route('user.booking.settings.edit'),
            'label' => 'تنظیمات نوبت‌دهی',
            'description' => 'پیکربندی قوانین رزرو آنلاین، پیامک و تعطیلات عمومی',
            'badge' => null,
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/></svg>',
        ];
    }

    $quickAccessGroups = array_values(array_filter([
        !empty($operationsItems) ? ['title' => 'عملیات و پذیرش', 'items' => $operationsItems] : null,
        !empty($managementItems) ? ['title' => 'مدیریت و پیکربندی', 'items' => $managementItems] : null,
    ]));

    $pieColors = ['#10b981', '#0ea5e9', '#f59e0b', '#f43f5e', '#64748b'];
@endphp

@section('title', 'داشبورد نوبت‌دهی')

@section('content')
    <div x-data="bookingDashboard()"
         class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">

        {{-- هدر مدیریتی مشابه داشبورد نمایندگی فروش --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-4">

            <div class="space-y-3">
                <div class="flex items-center justify-between gap-3 sm:gap-6">
                    <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                        <span class="flex items-center justify-center w-10 h-10 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <h1 class="text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                                داشبورد جامع نوبت‌دهی
                            </h1>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <x-ui.quick-access label="دسترسی سریع" :groups="$quickAccessGroups" />

                        <a href="{{ route('user.booking.appointments.create') }}"
                           title="ثبت نوبت جدید"
                           aria-label="ثبت نوبت جدید"
                           class="inline-flex items-center justify-center gap-2 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/20 transition-all active:scale-95 whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">ثبت نوبت جدید</span>
                        </a>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-gray-50 dark:bg-gray-700/40 border border-gray-200/60 dark:border-gray-700/60 text-xs font-bold text-gray-600 dark:text-gray-300 tabular-nums">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            امروز: {{ $todayJalaliText }}
                        </span>

                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-indigo-50/70 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-800/50 text-xs font-bold text-indigo-700 dark:text-indigo-300">
                            <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            دوره تحلیلی: {{ $periodText }}
                        </span>
                </div>
            </div>
        </header>

        <section class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل نوبت‌ها" :value="$faNum(number_format($total))" unit="نوبت" variant="indigo">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </x-slot:icon>
                @if($apptGrowth !== null)
                    <x-slot:extra>
                        <x-ui.badge :variant="$apptGrowth >= 0 ? 'emerald' : 'rose'" size="xs">
                            {{ $apptGrowth >= 0 ? '↑' : '↓' }} {{ $faNum(abs($apptGrowth)) }}٪ نسبت به دوره قبل
                        </x-ui.badge>
                    </x-slot:extra>
                @endif
            </x-ui.kpi-card>

            <x-ui.kpi-card label="نوبت‌های امروز" :value="$faNum(number_format($todaysAppointmentsCount))" unit="نوبت" subtitle="پذیرش روز جاری" variant="sky">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="تأیید و انجام‌شده" :value="$faNum(number_format($confirmedAndDone))" unit="نوبت" :subtitle="'نرخ تحقق: ' . $faNum($completionRate) . '٪'" variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="در انتظار پیگیری" :value="$faNum(number_format($pending))" unit="نوبت" subtitle="تأیید یا پرداخت" variant="amber">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="لغو و عدم حضور" :value="$faNum(number_format($canceledAndNoShow))" unit="نوبت" :subtitle="'لغو: ' . $faNum($canceled) . ' • عدم حضور: ' . $faNum($noShow)" variant="rose">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="درآمد قطعی" :value="$faNum(number_format($revenueAmount))" unit="تومان" variant="purple">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
                @if($revGrowth !== null)
                    <x-slot:extra>
                        <x-ui.badge :variant="$revGrowth >= 0 ? 'emerald' : 'rose'" size="xs">
                            {{ $revGrowth >= 0 ? '↑' : '↓' }} {{ $faNum(abs($revGrowth)) }}٪
                        </x-ui.badge>
                    </x-slot:extra>
                @endif
            </x-ui.kpi-card>
        </section>

        <div class="space-y-5">
            <div role="tablist"
                 aria-label="بخش‌های داشبورد نوبت‌دهی"
                 class="grid grid-cols-1 sm:grid-cols-3 gap-2 p-1.5 bg-gray-100 dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/60 rounded-2xl shadow-xs">
                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'operations' ? 'true' : 'false'"
                        @click="setTab('operations')"
                        :class="activeTab === 'operations' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/40 dark:hover:bg-gray-700/30'"
                        class="px-3.5 py-2.5 sm:py-3 rounded-xl transition-all duration-200 flex items-center justify-between gap-2.5 text-start cursor-pointer group">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                              :class="activeTab === 'operations' ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-500/20' : 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 border border-gray-200/60 dark:border-gray-700/60'">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-black tracking-tight truncate">مرکز عملیات و دسترسی سریع</div>
                            <div class="text-[11px] text-gray-400 dark:text-gray-400 font-medium truncate hidden md:block">
                                ابزارها، نوبت‌های پیش‌رو و پیگیری فوری
                            </div>
                        </div>
                    </div>
                    <x-ui.badge variant="indigo" size="xs">{{ $faNum($upcomingAppointments->count() + $pendingList->count()) }} نوبت</x-ui.badge>
                </button>

                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'analytics' ? 'true' : 'false'"
                        @click="setTab('analytics')"
                        :class="activeTab === 'analytics' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/40 dark:hover:bg-gray-700/30'"
                        class="px-3.5 py-2.5 sm:py-3 rounded-xl transition-all duration-200 flex items-center justify-between gap-2.5 text-start cursor-pointer group">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                              :class="activeTab === 'analytics' ? 'bg-emerald-600 text-white shadow-xs shadow-emerald-500/20' : 'bg-white dark:bg-gray-800 text-emerald-600 dark:text-emerald-400 border border-gray-200/60 dark:border-gray-700/60'">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-black tracking-tight truncate">نمودارها و تحلیل عملکرد</div>
                            <div class="text-[11px] text-gray-400 dark:text-gray-400 font-medium truncate hidden md:block">
                                روند نوبت‌دهی، درآمد، ساعات پیک و وضعیت‌ها
                            </div>
                        </div>
                    </div>
                    <x-ui.badge variant="emerald" size="xs">{{ $periodText }}</x-ui.badge>
                </button>

                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'intelligence' ? 'true' : 'false'"
                        @click="setTab('intelligence')"
                        :class="activeTab === 'intelligence' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/40 dark:hover:bg-gray-700/30'"
                        class="px-3.5 py-2.5 sm:py-3 rounded-xl transition-all duration-200 flex items-center justify-between gap-2.5 text-start cursor-pointer group">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                              :class="activeTab === 'intelligence' ? 'bg-amber-500 text-white shadow-xs shadow-amber-500/20' : 'bg-white dark:bg-gray-800 text-amber-600 dark:text-amber-400 border border-gray-200/60 dark:border-gray-700/60'">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-black tracking-tight truncate">شاخص‌های سلامت و {{ $providersLabel }}</div>
                            <div class="text-[11px] text-gray-400 dark:text-gray-400 font-medium truncate hidden md:block">
                                نرخ تحقق، عملکرد تیم و صورت وضعیت‌ها
                            </div>
                        </div>
                    </div>
                    <x-ui.badge variant="amber" size="xs">{{ $faNum($completionRate) }}٪ تحقق</x-ui.badge>
                </button>
            </div>

            <div x-show="activeTab === 'operations'" x-transition.opacity class="space-y-6">
                <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">نوبت‌های پیش‌رو</h2>
                            </div>
                            <a href="{{ route('user.booking.appointments.index') }}"
                               class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline whitespace-nowrap">
                                مشاهده همه ←
                            </a>
                        </div>

                        @if($upcomingAppointments->isEmpty())
                            <div class="p-6">
                                <x-ui.empty-state
                                    title="نوبت پیش‌رویی ثبت نشده است"
                                    description="می‌توانید همین حالا یک نوبت جدید ثبت کنید یا لیست نوبت‌های گذشته را ببینید."
                                    action-label="ثبت نوبت جدید"
                                    :action-url="route('user.booking.appointments.create')"
                                />
                            </div>
                        @else
                            <div class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                @foreach($upcomingAppointments as $app)
                                    @php
                                        $startLocal = $app->start_at_utc ? $app->start_at_utc->copy()->setTimezone($displayTz) : null;
                                        $startJalali = $startLocal
                                            ? (class_exists(\Morilog\Jalali\Jalalian::class)
                                                ? $faNum(\Morilog\Jalali\Jalalian::fromDateTime($startLocal)->format('Y/m/d H:i'))
                                                : $faNum($startLocal->format('Y-m-d H:i')))
                                            : '—';
                                        $stMeta = $statusBadgeMap[strtoupper((string) $app->status)] ?? ['label' => $app->status, 'variant' => 'neutral'];
                                    @endphp
                                    <div class="p-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50/70 dark:hover:bg-gray-700/20 transition-colors">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="w-10 h-10 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center font-black text-sm shrink-0">
                                                {{ mb_substr($app->client?->full_name ?? 'م', 0, 1) }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    @if($app->client)
                                                        <a href="{{ route('clients.show', $app->client->id) }}" class="text-sm font-black text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate">
                                                            {{ $app->client->full_name }}
                                                        </a>
                                                    @else
                                                        <span class="text-sm font-black text-gray-500">مراجع بدون نام</span>
                                                    @endif
                                                    @if($app->client?->phone)
                                                        <span class="text-[11px] text-gray-400 tabular-nums">{{ $faNum($app->client->phone) }}</span>
                                                    @endif
                                                </div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                                    {{ $app->service?->name ?? 'سرویس نامشخص' }}
                                                    @if($app->provider)
                                                        <span class="mx-1 text-gray-300 dark:text-gray-600">•</span>
                                                        <span>{{ $app->provider->name }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0">
                                            <div class="text-right sm:text-left">
                                                <div class="text-xs font-black text-gray-900 dark:text-white tabular-nums">{{ $startJalali }}</div>
                                                <div class="mt-1">
                                                    <x-ui.badge :variant="$stMeta['variant']" size="xs" :dot="true">{{ $stMeta['label'] }}</x-ui.badge>
                                                </div>
                                            </div>
                                            <x-ui.action-button :href="route('user.booking.appointments.edit', $app->id)" variant="indigo" size="sm" title="ویرایش و جزئیات نوبت">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700/40 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">نیازمند پیگیری فوری</h2>
                            </div>
                            <x-ui.badge variant="amber" size="xs">{{ $faNum($pendingList->count()) }} مورد</x-ui.badge>
                        </div>

                        @if($pendingList->isEmpty())
                            <div class="p-6 text-center space-y-2">
                                <span class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                                <div class="text-xs font-black text-gray-800 dark:text-gray-100">همه نوبت‌ها پیگیری شده‌اند</div>
                                <p class="text-[11px] text-gray-400">در حال حاضر نوبت بلاتکلیفی وجود ندارد.</p>
                            </div>
                        @else
                            <div class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                @foreach($pendingList as $pApp)
                                    @php
                                        $pStart = $pApp->start_at_utc ? $pApp->start_at_utc->copy()->setTimezone($displayTz) : null;
                                        $pTimeText = $pStart
                                            ? (class_exists(\Morilog\Jalali\Jalalian::class)
                                                ? $faNum(\Morilog\Jalali\Jalalian::fromDateTime($pStart)->format('m/d H:i'))
                                                : $faNum($pStart->format('m/d H:i')))
                                            : '—';
                                        $pMeta = $statusBadgeMap[strtoupper((string) $pApp->status)] ?? ['label' => $pApp->status, 'variant' => 'amber'];
                                    @endphp
                                    <div class="p-4 flex items-center justify-between gap-2.5">
                                        <div class="min-w-0">
                                            <div class="text-xs font-black text-gray-900 dark:text-white truncate">
                                                {{ $pApp->client?->full_name ?? 'مراجع بدون نام' }}
                                            </div>
                                            <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5">
                                                {{ $pApp->service?->name ?? '—' }} • <span class="tabular-nums">{{ $pTimeText }}</span>
                                            </div>
                                            <div class="mt-1.5">
                                                <x-ui.badge :variant="$pMeta['variant']" size="xs">{{ $pMeta['label'] }}</x-ui.badge>
                                            </div>
                                        </div>
                                        <x-ui.action-button :href="route('user.booking.appointments.edit', $pApp->id)" variant="amber" size="sm" title="بررسی و تایید نوبت">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </x-ui.action-button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </section>
            </div>

            <div x-show="activeTab === 'analytics'" x-cloak x-transition.opacity class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 shadow-xs">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                        <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">بازه زمانی تحلیل نمودارها</span>
                    </div>

                    <div class="inline-flex items-center p-1 bg-gray-100 dark:bg-gray-900/60 rounded-xl border border-gray-200/60 dark:border-gray-700/60 text-xs font-bold">
                        @foreach(['7d' => '۷ روز اخیر', '30d' => '۳۰ روز اخیر', '90d' => '۳ ماه اخیر'] as $pKey => $pLbl)
                            <a href="{{ route('user.booking.dashboard', ['period' => $pKey]) }}#analytics"
                               class="px-3 py-1.5 rounded-lg transition-all {{ $periodVal === $pKey ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-2xs font-black' : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white' }}">
                                {{ $pLbl }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-stretch">
                    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden flex flex-col justify-between">
                        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">روند روزانه نوبت‌دهی و درآمد وصولی</h3>
                                    <p class="text-[11px] text-gray-400 mt-0.5">تحلیل هم‌زمان حجم پذیرش و درآمد تاییدشده در {{ $periodText }}</p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 text-xs font-bold">
                                <button type="button"
                                        @click="toggleTrendSeries(0)"
                                        :class="showAppts ? 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border-indigo-200 dark:border-indigo-800/60' : 'bg-gray-50 dark:bg-gray-800 text-gray-400 border-gray-200 dark:border-gray-700 opacity-60'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border transition-all cursor-pointer select-none">
                                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                                    <span>نوبت‌ها</span>
                                </button>

                                <button type="button"
                                        @click="toggleTrendSeries(1)"
                                        :class="showRevenue ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/60' : 'bg-gray-50 dark:bg-gray-800 text-gray-400 border-gray-200 dark:border-gray-700 opacity-60'"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl border transition-all cursor-pointer select-none">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                    <span>درآمد (تومان)</span>
                                </button>
                            </div>
                        </div>

                        <div class="p-4 sm:p-6 flex-1">
                            <div class="relative h-72 w-full">
                                <canvas id="appointmentsTrendChart" aria-label="نمودار روند نوبت‌دهی و درآمد" role="img"></canvas>
                            </div>
                        </div>

                        <div class="px-5 sm:px-6 py-4 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/30 grid grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
                            <div class="rounded-xl bg-white dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700/50 p-3">
                                <div class="text-[11px] text-gray-400 font-bold">مجموع پذیرش</div>
                                <div class="font-black text-sm text-gray-900 dark:text-white mt-0.5 tabular-nums">{{ $faNum(number_format($total)) }} نوبت</div>
                            </div>
                            <div class="rounded-xl bg-white dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700/50 p-3">
                                <div class="text-[11px] text-gray-400 font-bold">میانگین روزانه</div>
                                <div class="font-black text-sm text-indigo-600 dark:text-indigo-400 mt-0.5 tabular-nums">{{ $faNum($avgDailyAppointments) }} نوبت / روز</div>
                            </div>
                            <div class="rounded-xl bg-white dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700/50 p-3">
                                <div class="text-[11px] text-gray-400 font-bold">پرترافیک‌ترین روز</div>
                                <div class="font-black text-sm text-amber-600 dark:text-amber-400 mt-0.5 tabular-nums">
                                    @if($peakDayCount > 0)
                                        {{ $faNum($peakDayLabel) }} ({{ $faNum($peakDayCount) }} نوبت)
                                    @else
                                        —
                                    @endif
                                </div>
                            </div>
                            <div class="rounded-xl bg-white dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700/50 p-3">
                                <div class="text-[11px] text-gray-400 font-bold">درآمد قطعی دوره</div>
                                <div class="font-black text-sm text-emerald-600 dark:text-emerald-400 mt-0.5 tabular-nums">{{ $faNum(number_format($revenueAmount)) }} تومان</div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden flex flex-col justify-between">
                        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40">
                            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">توزیع وضعیت نوبت‌ها</h3>
                            <p class="text-[11px] text-gray-400 mt-0.5">نسبت تفکیکی وضعیت‌ها در دوره انتخابی</p>
                        </div>

                        <div class="p-5 sm:p-6 flex-1 flex flex-col items-center justify-center">
                            @if(array_sum($statusDistribution) > 0)
                                <div class="relative h-52 w-full flex items-center justify-center">
                                    <canvas id="statusDoughnutChart" aria-label="نمودار توزیع وضعیت نوبت‌ها" role="img"></canvas>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center">
                                        <span class="text-2xl font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum(number_format(array_sum($statusDistribution))) }}</span>
                                        <span class="text-[11px] font-bold text-gray-400">مجموع</span>
                                    </div>
                                </div>

                                <div class="mt-5 w-full space-y-2">
                                    @php $idx = 0; $sumStatuses = max(1, array_sum($statusDistribution)); @endphp
                                    @foreach($statusDistribution as $label => $cnt)
                                        @php $dotColor = $pieColors[$idx % count($pieColors)]; $idx++; @endphp
                                        <div class="flex items-center justify-between text-xs">
                                            <div class="flex items-center gap-2">
                                                <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $dotColor }}"></span>
                                                <span class="font-bold text-gray-700 dark:text-gray-300">{{ $label }}</span>
                                            </div>
                                            <span class="font-black text-gray-900 dark:text-white tabular-nums">
                                                {{ $faNum($cnt) }} ({{ $faNum(round(($cnt / $sumStatuses) * 100)) }}٪)
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <x-ui.empty-state title="دیتایی برای نمایش نیست" description="در این بازه زمانی نوبتی ثبت نشده است." />
                            @endif
                        </div>
                    </div>
                </section>

                <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40">
                            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">ساعات پیک و تراکم پذیرش</h3>
                            <p class="text-[11px] text-gray-400 mt-0.5">پراکندگی زمانی نوبت‌ها از ساعت ۰۸ تا ۲۱</p>
                        </div>
                        <div class="p-5 sm:p-6">
                            <div class="relative h-64 w-full">
                                <canvas id="hourlyPeakChart" aria-label="نمودار ساعات پیک پذیرش" role="img"></canvas>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden flex flex-col justify-between">
                        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-8 h-8 rounded-xl bg-purple-50 dark:bg-purple-950/50 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                    </svg>
                                </span>
                                <div>
                                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">{{ $servicesLabel }} پرطرفدار</h3>
                                    <p class="text-[11px] text-gray-400 mt-0.5">رتبه‌بندی پرتقاضاترین {{ $servicesLabel }} در {{ $periodText }}</p>
                                </div>
                            </div>
                            <a href="{{ route('user.booking.services.index') }}"
                               class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-xs font-bold transition-colors whitespace-nowrap">
                                <span>مدیریت</span>
                                <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                                </svg>
                            </a>
                        </div>

                        <div class="p-5 sm:p-6 flex-1">
                            @if($topServices->isEmpty())
                                <x-ui.empty-state title="سرویسی استفاده نشده است" description="پس از ثبت نوبت روی {{ $servicesLabel }}، آمار اینجا نمایش داده می‌شود." />
                            @else
                                @php
                                    $maxSvc = max(1, (int) ($topServices->first()->appointments_count ?? 1));
                                    $sumTopSvc = max(1, (int) $topServices->sum(fn ($s) => (int) $s->appointments_count));
                                    $rankStyles = [
                                        0 => ['badge' => 'bg-amber-100 text-amber-700 border-amber-200 dark:bg-amber-950/60 dark:text-amber-300 dark:border-amber-800/60', 'progress' => 'indigo'],
                                        1 => ['badge' => 'bg-indigo-100 text-indigo-700 border-indigo-200 dark:bg-indigo-950/60 dark:text-indigo-300 dark:border-indigo-800/60', 'progress' => 'sky'],
                                        2 => ['badge' => 'bg-emerald-100 text-emerald-700 border-emerald-200 dark:bg-emerald-950/60 dark:text-emerald-300 dark:border-emerald-800/60', 'progress' => 'emerald'],
                                        3 => ['badge' => 'bg-sky-100 text-sky-700 border-sky-200 dark:bg-sky-950/60 dark:text-sky-300 dark:border-sky-800/60', 'progress' => 'amber'],
                                        4 => ['badge' => 'bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600', 'progress' => 'rose'],
                                    ];
                                @endphp
                                <div class="space-y-3">
                                    @foreach($topServices as $sIdx => $ts)
                                        @php
                                            $cnt = (int) ($ts->appointments_count ?? 0);
                                            $sharePct = $sumTopSvc > 0 ? round(($cnt / $sumTopSvc) * 100) : 0;
                                            $rStyle = $rankStyles[$sIdx] ?? $rankStyles[4];
                                        @endphp
                                        <div class="p-3.5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 space-y-2.5 hover:border-indigo-200 dark:hover:border-indigo-800/60 transition-colors">
                                            <div class="flex items-center justify-between gap-2.5">
                                                <div class="flex items-center gap-2.5 min-w-0">
                                                    <span class="w-7 h-7 rounded-xl border text-xs font-black flex items-center justify-center shrink-0 tabular-nums {{ $rStyle['badge'] }}">
                                                        {{ $faNum($sIdx + 1) }}
                                                    </span>
                                                    <div class="min-w-0">
                                                        <a href="{{ route('user.booking.services.edit', $ts) }}"
                                                           class="text-xs sm:text-sm font-black text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate block transition-colors">
                                                            {{ $ts->name }}
                                                        </a>
                                                        @if($ts->relationLoaded('category') && $ts->category)
                                                            <span class="text-[11px] text-gray-400 dark:text-gray-500 truncate block">
                                                                {{ $ts->category->name }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-1.5 shrink-0">
                                                    <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500 tabular-nums">
                                                        ({{ $faNum($sharePct) }}٪)
                                                    </span>
                                                    <x-ui.badge variant="indigo" size="xs">{{ $faNum($cnt) }} نوبت</x-ui.badge>
                                                </div>
                                            </div>

                                            <x-ui.progress
                                                :value="$cnt"
                                                :max="$maxSvc"
                                                :color="$rStyle['progress']"
                                                size="sm"
                                                :show-percent="false"
                                            />
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            </div>

            <div x-show="activeTab === 'intelligence'" x-cloak x-transition.opacity class="space-y-6">
                <section class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <x-ui.kpi-card label="نرخ تحقق نوبت‌ها" :value="$faNum($completionRate) . '٪'" subtitle="تأیید و انجام‌شده از کل" variant="emerald">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="نرخ لغو نوبت‌ها" :value="$faNum($cancelRate) . '٪'" :subtitle="$faNum($canceled) . ' نوبت لغوشده'" variant="rose">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="نرخ عدم حضور (No-Show)" :value="$faNum($noShowRate) . '٪'" :subtitle="$faNum($noShow) . ' مورد عدم مراجعه'" variant="amber">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>

                    <x-ui.kpi-card label="میانگین درآمد هر نوبت موفق" :value="$faNum(number_format($avgRevenuePerAppt))" unit="تومان" variant="indigo">
                        <x-slot:icon>
                            <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.kpi-card>
                </section>

                <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                    <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">عملکرد {{ $providersLabel }} برتر ({{ $periodText }})</h3>
                            </div>
                            <x-ui.badge variant="indigo" size="xs">{{ $faNum($providersTopList->count()) }} {{ $providerLabel }}</x-ui.badge>
                        </div>

                        @if($providersTopList->isEmpty())
                            <div class="p-6">
                                <x-ui.empty-state title="آماری ثبت نشده است" description="در بازه زمانی انتخاب‌شده نوبتی به {{ $providersLabel }} اختصاص نیافته است." />
                            </div>
                        @else
                            <div class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                @foreach($providersTopList as $prov)
                                    @php $provRate = $prov['total'] > 0 ? round(($prov['completed'] / $prov['total']) * 100) : 0; @endphp
                                    <div class="p-4 sm:px-6 flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-xs flex items-center justify-center shrink-0">
                                                {{ mb_substr($prov['name'], 0, 1) }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="text-xs sm:text-sm font-black text-gray-900 dark:text-white truncate">{{ $prov['name'] }}</div>
                                                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                                    {{ $faNum($prov['completed']) }} نوبت موفق از {{ $faNum($prov['total']) }} نوبت
                                                </div>
                                            </div>
                                        </div>
                                        <x-ui.badge variant="emerald" size="xs">{{ $faNum($provRate) }}٪ تحقق</x-ui.badge>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-5 sm:p-6 shadow-xs space-y-4">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">وضعیت صورت وضعیت‌ها</h3>
                                <p class="text-[11px] text-gray-400">گزارش‌های تجمیعی و خروجی PDF</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 p-3">
                                <div class="text-[11px] text-gray-500">کل صورت وضعیت‌ها</div>
                                <div class="text-lg font-black text-gray-900 dark:text-white mt-1 tabular-nums">{{ $faNum($statementsCnt) }}</div>
                            </div>
                            <div class="rounded-xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-100 dark:border-amber-800/40 p-3">
                                <div class="text-[11px] text-amber-700 dark:text-amber-300">پیش‌نویس‌ها</div>
                                <div class="text-lg font-black text-amber-700 dark:text-amber-300 mt-1 tabular-nums">{{ $faNum($draftStatementsCnt) }}</div>
                            </div>
                        </div>

                        <a href="{{ route('user.booking.statement.index') }}"
                           class="w-full h-10 inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/20 transition-all">
                            <span>مدیریت صورت وضعیت‌ها</span>
                            <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                            </svg>
                        </a>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function bookingDashboard() {
            const validTabs = ['operations', 'analytics', 'intelligence'];
            const initialHash = window.location.hash ? window.location.hash.substring(1) : '';
            const initialTab = validTabs.includes(initialHash) ? initialHash : 'operations';

            const labels = @js($chartLabels);
            const apptSeries = @js($chartData);
            const revSeries = @js($revSeries);
            const pieLabels = @js(array_keys($statusDistribution));
            const pieSeries = @js(array_values($statusDistribution));
            const piePalette = @js($pieColors);
            const hrLabels = @js($hrLabels);
            const hrSeries = @js($hrSeries);

            const toFa = (v) => String(v).replace(/[0-9]/g, (d) => ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'][d]);

            return {
                activeTab: initialTab,
                chartsInitialized: false,
                showAppts: true,
                showRevenue: true,

                init() {
                    this.$nextTick(() => {
                        this.initCharts();
                    });

                    window.addEventListener('hashchange', () => {
                        const h = window.location.hash ? window.location.hash.substring(1) : '';
                        if (validTabs.includes(h)) {
                            this.setTab(h, false);
                        }
                    });
                },

                toggleTrendSeries(datasetIndex) {
                    const chart = window.bookingTrendChartInstance;
                    if (!chart) return;
                    const visible = chart.isDatasetVisible(datasetIndex);
                    chart.setDatasetVisibility(datasetIndex, !visible);
                    chart.update();
                    if (datasetIndex === 0) this.showAppts = !visible;
                    if (datasetIndex === 1) this.showRevenue = !visible;
                },

                setTab(tab, updateHash = true) {
                    if (!validTabs.includes(tab)) return;
                    this.activeTab = tab;

                    if (updateHash && history.replaceState) {
                        history.replaceState(null, '', '#' + tab);
                    }

                    if (tab === 'analytics') {
                        this.$nextTick(() => {
                            setTimeout(() => {
                                if (!this.chartsInitialized) {
                                    this.initCharts();
                                } else {
                                    ['bookingTrendChartInstance', 'bookingStatusChartInstance', 'bookingHourlyChartInstance'].forEach((k) => {
                                        if (window[k]) {
                                            window[k].resize();
                                            window[k].reset();
                                            window[k].update();
                                        }
                                    });
                                }
                            }, 60);
                        });
                    }
                },

                initCharts() {
                    if (typeof Chart === 'undefined') return;
                    const isDark = document.documentElement.classList.contains('dark');
                    const gridColor = isDark ? 'rgba(255,255,255,0.06)' : '#f1f5f9';
                    const tickColor = isDark ? '#94a3b8' : '#64748b';
                    const fontSpec = { family: 'IRANYekanX, sans-serif', size: 11 };

                    const formatCompactMoney = (val) => {
                        const n = Number(val || 0);
                        if (n >= 1000000) return toFa((n / 1000000).toFixed(1).replace(/\.0$/, '')) + ' م';
                        if (n >= 1000) return toFa(Math.round(n / 1000)) + ' هز';
                        return toFa(n);
                    };

                    const crosshairPlugin = {
                        id: 'bookingCrosshairGuide',
                        beforeDatasetsDraw(chart) {
                            if (!chart.tooltip || !chart.tooltip._active || !chart.tooltip._active.length) return;
                            const ctx = chart.ctx;
                            const activePoint = chart.tooltip._active[0];
                            const x = activePoint.element.x;
                            const topY = chart.scales.y.top;
                            const bottomY = chart.scales.y.bottom;

                            ctx.save();
                            ctx.beginPath();
                            ctx.setLineDash([4, 4]);
                            ctx.lineWidth = 1.25;
                            ctx.strokeStyle = isDark ? 'rgba(129, 140, 248, 0.45)' : 'rgba(79, 70, 229, 0.3)';
                            ctx.moveTo(x, topY);
                            ctx.lineTo(x, bottomY);
                            ctx.stroke();
                            ctx.restore();
                        }
                    };

                    const ctxTrend = document.getElementById('appointmentsTrendChart');
                    if (ctxTrend) {
                        const trendCtx = ctxTrend.getContext('2d');
                        const indigoAreaGradient = trendCtx.createLinearGradient(0, 0, 0, 290);
                        indigoAreaGradient.addColorStop(0, isDark ? 'rgba(99, 102, 241, 0.34)' : 'rgba(79, 70, 229, 0.24)');
                        indigoAreaGradient.addColorStop(0.65, isDark ? 'rgba(99, 102, 241, 0.08)' : 'rgba(79, 70, 229, 0.05)');
                        indigoAreaGradient.addColorStop(1, 'rgba(79, 70, 229, 0.0)');

                        const emeraldBarGradient = trendCtx.createLinearGradient(0, 0, 0, 290);
                        emeraldBarGradient.addColorStop(0, isDark ? 'rgba(16, 185, 129, 0.72)' : 'rgba(16, 185, 129, 0.58)');
                        emeraldBarGradient.addColorStop(1, isDark ? 'rgba(16, 185, 129, 0.14)' : 'rgba(16, 185, 129, 0.1)');

                        window.bookingTrendChartInstance?.destroy();
                        window.bookingTrendChartInstance = new Chart(ctxTrend, {
                            plugins: [crosshairPlugin],
                            data: {
                                labels: labels.map(toFa),
                                datasets: [
                                    {
                                        type: 'line',
                                        label: 'تعداد نوبت‌ها',
                                        data: apptSeries,
                                        yAxisID: 'y',
                                        order: 1,
                                        borderColor: isDark ? '#818cf8' : '#4f46e5',
                                        backgroundColor: indigoAreaGradient,
                                        borderWidth: 2.75,
                                        tension: 0.4,
                                        fill: true,
                                        pointRadius: labels.length <= 14 ? 4 : 2.5,
                                        pointBackgroundColor: isDark ? '#1e293b' : '#ffffff',
                                        pointBorderColor: isDark ? '#818cf8' : '#4f46e5',
                                        pointBorderWidth: 2,
                                        pointHoverRadius: 7,
                                        pointHoverBackgroundColor: '#4f46e5',
                                        pointHoverBorderColor: '#ffffff',
                                        pointHoverBorderWidth: 3,
                                    },
                                    {
                                        type: 'bar',
                                        label: 'درآمد وصولی (تومان)',
                                        data: revSeries,
                                        yAxisID: 'y1',
                                        order: 2,
                                        backgroundColor: emeraldBarGradient,
                                        hoverBackgroundColor: '#10b981',
                                        borderColor: 'rgba(16, 185, 129, 0.8)',
                                        borderWidth: { top: 1.5, left: 0, right: 0, bottom: 0 },
                                        borderRadius: { topLeft: 8, topRight: 8, bottomLeft: 2, bottomRight: 2 },
                                        maxBarThickness: 22,
                                        barPercentage: 0.68,
                                    }
                                ]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                animation: {
                                    duration: 1050,
                                    easing: 'easeOutQuart',
                                    delay: (ctx) => ctx.type === 'data' && ctx.mode === 'default' ? ctx.dataIndex * 22 : 0,
                                },
                                transitions: {
                                    active: {
                                        animation: { duration: 220 }
                                    }
                                },
                                interaction: { mode: 'index', intersect: false },
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        rtl: true,
                                        backgroundColor: 'rgba(15, 23, 42, 0.94)',
                                        titleColor: '#f8fafc',
                                        bodyColor: '#e2e8f0',
                                        footerColor: '#34d399',
                                        borderColor: 'rgba(148, 163, 184, 0.2)',
                                        borderWidth: 1,
                                        padding: 12,
                                        cornerRadius: 14,
                                        displayColors: true,
                                        boxPadding: 5,
                                        titleMarginBottom: 8,
                                        titleFont: { family: 'IRANYekanX, sans-serif', size: 12, weight: 'bold' },
                                        bodyFont: fontSpec,
                                        footerFont: { family: 'IRANYekanX, sans-serif', size: 11, weight: 'bold' },
                                        callbacks: {
                                            title: (items) => items.length ? `تاریخ ${items[0].label}` : '',
                                            label: (ctx) => {
                                                const val = Number(ctx.raw || 0);
                                                if (ctx.datasetIndex === 0) {
                                                    return ` نوبت‌های ثبت‌شده: ${toFa(val.toLocaleString())} نوبت`;
                                                }
                                                return ` درآمد وصولی: ${toFa(val.toLocaleString())} تومان`;
                                            },
                                            footer: (items) => {
                                                if (items.length < 2) return '';
                                                const appts = Number(items[0].raw || 0);
                                                const rev = Number(items[1].raw || 0);
                                                if (appts > 0 && rev > 0) {
                                                    const avg = Math.round(rev / appts);
                                                    return `میانگین هر نوبت: ${toFa(avg.toLocaleString())} تومان`;
                                                }
                                                return '';
                                            }
                                        }
                                    }
                                },
                                scales: {
                                    x: {
                                        ticks: { font: fontSpec, color: tickColor, maxTicksLimit: 12, padding: 6 },
                                        grid: { display: false }
                                    },
                                    y: {
                                        position: 'right',
                                        beginAtZero: true,
                                        suggestedMax: Math.max(3, ...apptSeries) + 1,
                                        ticks: { stepSize: 1, font: fontSpec, color: tickColor, padding: 8, callback: (v) => toFa(v) },
                                        grid: { color: gridColor, drawTicks: false },
                                        border: { display: false, dash: [4, 4] }
                                    },
                                    y1: {
                                        position: 'left',
                                        beginAtZero: true,
                                        ticks: { font: fontSpec, color: tickColor, padding: 8, callback: formatCompactMoney },
                                        grid: { display: false },
                                        border: { display: false }
                                    }
                                }
                            }
                        });
                    }

                    const ctxPie = document.getElementById('statusDoughnutChart');
                    if (ctxPie && pieSeries.length > 0) {
                        window.bookingStatusChartInstance?.destroy();
                        window.bookingStatusChartInstance = new Chart(ctxPie, {
                            type: 'doughnut',
                            data: {
                                labels: pieLabels,
                                datasets: [{
                                    data: pieSeries,
                                    backgroundColor: piePalette,
                                    borderWidth: 0,
                                    hoverOffset: 4,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '70%',
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        rtl: true,
                                        titleFont: fontSpec,
                                        bodyFont: fontSpec,
                                        callbacks: {
                                            label: (ctx) => `${ctx.label}: ${toFa(ctx.raw || 0)} نوبت`
                                        }
                                    }
                                }
                            }
                        });
                    }

                    const ctxHour = document.getElementById('hourlyPeakChart');
                    if (ctxHour) {
                        window.bookingHourlyChartInstance?.destroy();
                        window.bookingHourlyChartInstance = new Chart(ctxHour, {
                            type: 'bar',
                            data: {
                                labels: hrLabels.map(toFa),
                                datasets: [{
                                    label: 'تعداد پذیرش',
                                    data: hrSeries,
                                    backgroundColor: 'rgba(14, 165, 233, 0.75)',
                                    borderRadius: 8,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: {
                                    legend: { display: false },
                                    tooltip: {
                                        rtl: true,
                                        titleFont: fontSpec,
                                        bodyFont: fontSpec,
                                        callbacks: {
                                            label: (ctx) => `${toFa(ctx.raw || 0)} نوبت`
                                        }
                                    }
                                },
                                scales: {
                                    x: { ticks: { font: fontSpec, color: tickColor }, grid: { display: false } },
                                    y: { beginAtZero: true, ticks: { stepSize: 1, font: fontSpec, color: tickColor, callback: (v) => toFa(v) }, grid: { color: gridColor } }
                                }
                            }
                        });
                    }

                    this.chartsInitialized = true;
                }
            };
        }
    </script>
@endpush
