@extends('layouts.user')

@php
    use Modules\Booking\Entities\BookingSetting;use Morilog\Jalali\Jalalian;

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $currencyMap = ['IRR' => 'ریال', 'IRT' => 'تومان', 'rial' => 'ریال', 'toman' => 'تومان'];
    $defaultCurrencyUnit = $settings->currency_unit ?? 'IRT';
    $defaultCurrencyLabel = $currencyMap[$defaultCurrencyUnit] ?? ($defaultCurrencyUnit === 'IRR' ? 'ریال' : 'تومان');


    $numberingSystem = $settings->cure_tooth_numbering_system ?? 'universal';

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
        function getCureQuadrantClasses($pos) {
            return match ($pos) {
                'UR' => 'border-l-4 border-b-4 border-cyan-600 dark:border-cyan-600',
                'UL' => 'border-r-4 border-b-4 border-cyan-600 dark:border-cyan-600',
                'LR' => 'border-l-4 border-t-4 border-cyan-600 dark:border-cyan-600',
                'LL' => 'border-r-4 border-t-4 border-cyan-600 dark:border-cyan-600',
                default => '',
            };
        }
    }

    $configuredStatuses = !empty($settings->cure_statuses) && is_array($settings->cure_statuses)
        ? $settings->cure_statuses
        : [
            ['id' => 'draft', 'name' => 'پیش‌نویس', 'color' => '#f59e0b'],
            ['id' => 'confirmed', 'name' => 'تأیید شده', 'color' => '#10b981'],
        ];

    $statusFilterOptions = collect([['value' => '', 'label' => 'همه وضعیت‌ها']])
        ->merge(collect($configuredStatuses)->map(fn ($st) => [
            'value' => (string) ($st['id'] ?? ''),
            'label' => (string) ($st['name'] ?? ($st['id'] ?? '')),
        ]))
        ->values()
        ->all();

    $sortFilterOptions = [
        ['value' => 'newest', 'label' => 'جدیدترین'],
        ['value' => 'oldest', 'label' => 'قدیمی‌ترین'],
        ['value' => 'total_desc', 'label' => 'بیشترین مبلغ'],
    ];

    $activeFiltersCount = 0;
    if (filled(request('q'))) {
        $activeFiltersCount++;
    }
    if (filled(request('status'))) {
        $activeFiltersCount++;
    }
    if (request()->filled('sort') && request('sort') !== 'newest') {
        $activeFiltersCount++;
    }

    $isLabEnabled = BookingSetting::isLaboratoryEnabled();
    $canCreateLab = auth()->user()?->can('booking.laboratory.create') || auth()->user()?->can('booking.laboratory.manage');
    $canViewPlan = auth()->user()?->canAny(['booking.cure.view', 'booking.cure.view.all', 'booking.cure.view.own', 'booking.cure.manage']);
    $canDeletePlan = auth()->user()?->canAny(['booking.cure.delete', 'booking.cure.manage']);

    $preparedPlans = [];
    foreach ($plans as $plan) {
        $clientName = $plan->client?->full_name ?? $plan->patient_name ?? 'بدون نام';
        $createdBy = $plan->creator?->name ?? 'نامشخص';
        $planItems = is_array($plan->items) ? $plan->items : [];
        $itemCount = count($planItems);
        $teethCount = collect($planItems)->sum(fn ($i) => count($i['teeth'] ?? []));

        $currencyUnit = $settings->currency_unit ?? $plan->currency ?? 'IRT';
        $currency = $currencyMap[$currencyUnit] ?? ($currencyUnit === 'IRR' ? 'ریال' : 'تومان');
        $createdJalali = $plan->created_at && class_exists('\Morilog\Jalali\Jalalian')
            ? Jalalian::fromDateTime($plan->created_at)->format('Y/m/d')
            : ($plan->created_at ? $plan->created_at->format('Y/m/d') : '-');

        $statusMeta = ['label' => $plan->status, 'color' => '#6b7280'];
        foreach ($configuredStatuses as $st) {
            if (($st['id'] ?? null) === $plan->status) {
                $statusMeta = [
                    'label' => $st['name'] ?? $plan->status,
                    'color' => $st['color'] ?? '#6b7280',
                ];
                break;
            }
        }

        $canEdit = auth()->user()->can('booking.cure.edit') || auth()->user()->can('booking.cure.manage');
        if ($plan->status === 'confirmed') {
            $canEdit = $canEdit
                && ($settings->cure_allow_edit_confirmed ?? false)
                && (auth()->user()->can('booking.cure.edit.confirmed') || auth()->user()->can('booking.cure.manage'));
        }

        $isInstallment = !empty($plan->installment_option_id);
        $instMonths = $plan->installment_months ?? 0;
        $instCount = $plan->installment_count ?? 0;
        $instInterval = $plan->installment_interval_months ?? ($instCount > 0 ? round($instMonths / $instCount) : 1);

        $instBreakdown = $plan->installment_breakdown;
        if (is_string($instBreakdown)) {
            $instBreakdown = json_decode($instBreakdown, true);
        }
        $generatedCheques = $plan->generated_cheques;
        if (is_string($generatedCheques)) {
            $generatedCheques = json_decode($generatedCheques, true);
        }

        $allPlanTeeth = [];
        foreach ($planItems as $it) {
            $tArr = $it['teeth'] ?? ($it['rawTeeth'] ?? []);
            if (is_array($tArr)) {
                foreach ($tArr as $t) {
                    $tid = is_array($t) ? ($t['number'] ?? array_values($t)[0] ?? null) : $t;
                    if ($tid) {
                        $allPlanTeeth[] = $tid;
                    }
                }
            }
        }

        $firstContract = null;
        $matchingTemplate = null;
        if (class_exists(\Modules\ContractForge\App\Models\Contract::class)) {
            $firstContract = \Modules\ContractForge\App\Models\Contract::where('contractable_type', get_class($plan))
                ->where('contractable_id', $plan->id)
                ->first();
            if (!$firstContract && auth()->user()->can('contractforge.manage')) {
                $matchingTemplate = \Modules\ContractForge\Services\ContractEngine::findMatchingTemplate('treatment_plan', $plan);
            }
        }

        $preparedPlans[] = [
            'plan' => $plan,
            'clientName' => $clientName,
            'initial' => mb_substr($clientName, 0, 1),
            'createdBy' => $createdBy,
            'items' => $planItems,
            'itemCount' => $itemCount,
            'teethCount' => $teethCount,
            'currency' => $currency,
            'createdJalali' => $createdJalali,
            'statusMeta' => $statusMeta,
            'canEdit' => $canEdit,
            'isInstallment' => $isInstallment,
            'instTitle' => $plan->installment_option_title ?? 'طرح اقساطی',
            'instDownPayment' => $plan->installment_down_payment ?? 0,
            'instMonthly' => $plan->installment_monthly_amount ?? 0,
            'instCount' => $instCount,
            'instMonths' => $instMonths,
            'instFee' => $plan->installment_fee_value ?? 0,
            'instInterval' => $instInterval,
            'instStartDate' => $plan->installment_start_date ?? null,
            'instDpPercent' => $plan->installment_down_payment_percent ?? 0,
            'instFeePercent' => $plan->installment_fee_percent ?? 0,
            'instCashNow' => $plan->installment_cash_now ?? 0,
            'instUncoveredTotal' => $plan->installment_uncovered_total ?? 0,
            'instBreakdown' => is_array($instBreakdown) ? $instBreakdown : [],
            'generatedCheques' => is_array($generatedCheques) ? $generatedCheques : [],
            'planTeethStr' => implode(',', array_unique($allPlanTeeth)),
            'firstContract' => $firstContract,
            'matchingTemplate' => $matchingTemplate,
        ];
    }
@endphp

@section('title', 'لیست طرح‌های درمان')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8" dir="rtl">

        {{-- مسیر راهنما و هدر صفحه --}}
        <header class="space-y-2.5 sm:space-y-3">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            لیست طرح‌های درمان
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                    <x-ui.filter-trigger target="booking-cure-list-filter" :active-count="$activeFiltersCount"/>

                    <x-ui.quick-access
                        label="دسترسی سریع"
                        :items="[
                            ['label' => 'داشبورد نوبت‌دهی', 'href' => Route::has('user.booking.dashboard') ? route('user.booking.dashboard') : '#', 'variant' => 'emerald'],
                            ['label' => 'تنظیمات طرح درمان', 'href' => Route::has('user.booking.settings.edit') ? route('user.booking.settings.edit') . '?tab=cure' : '#', 'variant' => 'amber'],
                        ]"
                    />

                    @can('booking.cure.create')
                        <a href="{{ route('user.booking.cure.create') }}"
                           title="طرح درمان جدید"
                           aria-label="طرح درمان جدید"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">طرح درمان جدید</span>
                        </a>
                    @endcan
                </div>
            </div>
        </header>

        {{-- هشدارها --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                        :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="danger" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- کارت‌های خلاصه آماری --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل طرح‌های درمان" :value="$faNum(number_format($totalCount))" unit="طرح"
                           variant="indigo">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="تأیید شده" :value="$faNum(number_format($statusCounts['confirmed'] ?? 0))" unit="طرح"
                           variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="پیش‌نویس" :value="$faNum(number_format($statusCounts['draft'] ?? 0))" unit="طرح"
                           variant="amber">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="ارزش کل طرح‌ها" :value="$faNum(number_format($totalAmount))"
                           :unit="$defaultCurrencyLabel" variant="sky">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- نوار فیلتر (در دسکتاپ خطی، در موبایل باتم‌شیت) --}}
        <form method="GET" action="{{ route('user.booking.cure.index') }}">
            <x-ui.filter-bar id="booking-cure-list-filter"
                             title="فیلتر و جستجوی طرح‌های درمان"
                             grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                <div class="sm:col-span-2 lg:col-span-4">
                    <div class="relative">
                        <span
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input type="text"
                               name="q"
                               value="{{ request('q') }}"
                               placeholder="جستجوی نام بیمار..."
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                    </div>
                </div>

                <div class="sm:col-span-1 lg:col-span-3">
                    <x-ui.select
                        name="status"
                        :options="$statusFilterOptions"
                        :value="(string) request('status', '')"
                        placeholder="همه وضعیت‌ها"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                <div class="sm:col-span-1 lg:col-span-3">
                    <x-ui.select
                        name="sort"
                        :options="$sortFilterOptions"
                        :value="(string) request('sort', 'newest')"
                        placeholder="مرتب‌سازی"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                  d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>اعمال فیلتر</span>
                    </button>

                    @if($activeFiltersCount > 0)
                        <a href="{{ route('user.booking.cure.index') }}"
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

        {{-- لیست طرح‌های درمان --}}
        @if(count($preparedPlans) > 0)
            {{-- جدول بازشونده دسکتاپ --}}
            <div
                class="hidden md:block bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full whitespace-nowrap text-sm text-right">
                        <thead
                            class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 w-16">#</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">بیمار</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">تاریخ ثبت</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ایجادکننده</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">اقلام و
                                دندان‌ها
                            </th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">وضعیت</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">مبلغ</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">
                                عملیات
                            </th>
                        </tr>
                        </thead>

                        @foreach($preparedPlans as $row)
                            @php
                                $plan = $row['plan'];
                                $currency = $row['currency'];
                            @endphp
                            <tbody x-data="{ expanded: false }"
                                   class="divide-y divide-gray-100 dark:divide-gray-700/50 border-b border-gray-100 dark:border-gray-700/50 last:border-b-0">
                            <tr @click="expanded = !expanded"
                                class="cursor-pointer hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                <td class="px-5 py-4 text-xs font-bold text-gray-400 dark:text-gray-500 tabular-nums">
                                    {{ $faNum($plan->id) }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center text-sm font-black shrink-0">
                                            {{ $row['initial'] }}
                                        </div>
                                        <div class="flex items-center gap-2 flex-wrap min-w-0">
                                            <span
                                                class="font-bold text-gray-900 dark:text-white">{{ $row['clientName'] }}</span>
                                            @if($row['isInstallment'])
                                                <x-ui.badge variant="indigo" size="xs">اقساطی</x-ui.badge>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-xs font-bold text-gray-600 dark:text-gray-300 tabular-nums">
                                    {{ $faNum($row['createdJalali']) }}
                                </td>
                                <td class="px-5 py-4 text-xs font-bold text-gray-700 dark:text-gray-200">
                                    {{ $row['createdBy'] }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-1.5">
                                        <x-ui.badge variant="secondary" size="xs">{{ $faNum($row['itemCount']) }}آیتم
                                        </x-ui.badge>
                                        <x-ui.badge variant="sky" size="xs">{{ $faNum($row['teethCount']) }}دندان
                                        </x-ui.badge>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                        <span
                                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border"
                                            style="background-color: {{ $row['statusMeta']['color'] }}15; color: {{ $row['statusMeta']['color'] }}; border-color: {{ $row['statusMeta']['color'] }}35;">
                                            <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                                  style="background-color: {{ $row['statusMeta']['color'] }};"></span>
                                            {{ $row['statusMeta']['label'] }}
                                        </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div
                                        class="text-[10px] text-gray-400">{{ $row['isInstallment'] ? 'پرداخت نقدی / پیش‌پرداخت' : 'قابل پرداخت' }}</div>
                                    <div
                                        class="font-black tabular-nums {{ $row['isInstallment'] ? 'text-indigo-600 dark:text-indigo-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                        {{ $faNum(number_format($row['isInstallment'] ? $row['instCashNow'] : $plan->total)) }}
                                        <span
                                            class="text-[11px] font-normal text-gray-400 mr-0.5">{{ $currency }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-left" @click.stop>
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($canViewPlan)
                                            <x-ui.action-button :href="route('user.booking.cure.show', $plan)"
                                                                variant="sky" title="مشاهده طرح درمان">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endif

                                        @if($row['canEdit'])
                                            <x-ui.action-button :href="route('user.booking.cure.edit', $plan)"
                                                                variant="indigo" title="ویرایش طرح درمان">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endif

                                        <x-ui.action-button :href="route('user.booking.cure.workflows', $plan)"
                                                            variant="amber" title="بوم و مسیر فرآیندها">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                            </svg>
                                        </x-ui.action-button>

                                        @if($isLabEnabled && $canCreateLab)
                                            <x-ui.action-button :href="route('user.booking.laboratory.index', [
                                                        'client_id' => $plan->client_id,
                                                        'action' => 'create',
                                                        'teeth' => $row['planTeethStr'],
                                                        'doctor_id' => $plan->doctor_id ?? auth()->id()
                                                    ])" variant="emerald" title="ارسال به لابراتوار">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endif

                                        @if($canDeletePlan)
                                            <form method="POST" action="{{ route('user.booking.cure.destroy', $plan) }}"
                                                  class="inline-flex">
                                                @csrf @method('DELETE')
                                                <x-ui.delete-button size="sm"/>
                                            </form>
                                        @endif

                                        <button type="button"
                                                @click.stop="expanded = !expanded"
                                                :aria-expanded="expanded"
                                                title="نمایش جزئیات"
                                                class="w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 flex items-center justify-center transition-all cursor-pointer shrink-0">
                                            <svg class="w-4 h-4 transition-transform duration-200"
                                                 :class="expanded ? 'rotate-180 text-indigo-600 dark:text-indigo-400' : ''"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>

                            {{-- ردیف جزئیات بازشونده دسکتاپ --}}
                            <tr x-show="expanded" x-cloak>
                                <td colspan="8" class="p-5 bg-gray-50/60 dark:bg-gray-900/30 whitespace-normal">
                                    <div class="space-y-4">
                                        {{-- خلاصه مالی --}}
                                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                            <div
                                                class="bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700">
                                                <span class="text-[11px] text-gray-500 dark:text-gray-400 block">مجموع خدمات</span>
                                                <span
                                                    class="text-sm font-black text-gray-800 dark:text-gray-100 tabular-nums">
                                                        {{ $faNum(number_format($plan->subtotal)) }}
                                                        <span
                                                            class="text-[10px] text-gray-400 font-normal">{{ $currency }}</span>
                                                    </span>
                                            </div>
                                            <div
                                                class="bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700">
                                                <span
                                                    class="text-[11px] text-gray-500 dark:text-gray-400 block">تخفیف</span>
                                                <span
                                                    class="text-sm font-black text-rose-600 dark:text-rose-400 tabular-nums">
                                                        @if($plan->discount_value > 0)
                                                        −{{ $faNum(number_format($plan->discount_value)) }} {{ $currency }}
                                                    @else
                                                        ۰
                                                    @endif
                                                    </span>
                                            </div>
                                            <div
                                                class="bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700">
                                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block">
                                                        {{ $row['isInstallment'] ? 'مبلغ کل طرح (اقساطی)' : 'مبلغ قابل پرداخت (نقدی)' }}
                                                    </span>
                                                <span
                                                    class="text-sm font-black tabular-nums {{ $row['isInstallment'] ? 'text-indigo-600 dark:text-indigo-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                                        {{ $faNum(number_format($plan->total)) }}
                                                        <span
                                                            class="text-[10px] text-gray-400 font-normal">{{ $currency }}</span>
                                                    </span>
                                            </div>
                                            @if($row['isInstallment'])
                                                <div
                                                    class="bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700">
                                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block">پرداخت نقدی / پیش‌پرداخت</span>
                                                    <span
                                                        class="text-sm font-black text-amber-600 dark:text-amber-400 tabular-nums">
                                                            {{ $faNum(number_format($row['instCashNow'])) }}
                                                            <span
                                                                class="text-[10px] text-gray-400 font-normal">{{ $currency }}</span>
                                                        </span>
                                                </div>
                                            @endif
                                        </div>

                                        {{-- جزئیات اقساط و چک‌ها --}}
                                        @if($row['isInstallment'])
                                            <div
                                                class="bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-100 dark:border-gray-700 space-y-3">
                                                <div
                                                    class="flex items-center justify-between gap-2 pb-2 border-b border-gray-100 dark:border-gray-700/60">
                                                    <h4 class="text-xs sm:text-sm font-black text-indigo-700 dark:text-indigo-300 flex items-center gap-2">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                             viewBox="0 0 24 24" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                  d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                                        </svg>
                                                        جزئیات طرح اقساطی: {{ $row['instTitle'] }}
                                                    </h4>
                                                    @if($row['instStartDate'])
                                                        <span
                                                            class="text-xs font-bold text-gray-500 dark:text-gray-400">شروع: {{ $faNum($row['instStartDate']) }}</span>
                                                    @endif
                                                </div>

                                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                                    <div
                                                        class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700">
                                                        <span class="text-[10px] text-gray-500 block">پیش‌پرداخت ({{ $faNum($row['instDpPercent']) }}٪)</span>
                                                        <span
                                                            class="text-xs font-black text-amber-600 tabular-nums">{{ $faNum(number_format($row['instDownPayment'])) }} {{ $currency }}</span>
                                                    </div>
                                                    <div
                                                        class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700">
                                                        <span class="text-[10px] text-gray-500 block">مبلغ هر چک</span>
                                                        <span
                                                            class="text-xs font-black text-emerald-600 tabular-nums">{{ $faNum(number_format($row['instMonthly'])) }} {{ $currency }}</span>
                                                    </div>
                                                    <div
                                                        class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700">
                                                        <span
                                                            class="text-[10px] text-gray-500 block">تعداد چک / مدت</span>
                                                        <span class="text-xs font-black text-indigo-600 tabular-nums">{{ $faNum($row['instCount']) }} چک (هر {{ $faNum($row['instInterval']) }} ماه · {{ $faNum($row['instMonths']) }} ماه)</span>
                                                    </div>
                                                    @if($row['instFee'] > 0)
                                                        <div
                                                            class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700">
                                                            <span class="text-[10px] text-gray-500 block">سود اقساط ({{ $faNum($row['instFeePercent']) }}٪)</span>
                                                            <span
                                                                class="text-xs font-black text-rose-600 tabular-nums">{{ $faNum(number_format($row['instFee'])) }} {{ $currency }}</span>
                                                        </div>
                                                    @endif
                                                </div>

                                                @if(!empty($row['instBreakdown']['covered']) || !empty($row['instBreakdown']['uncovered']))
                                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                                        @if(!empty($row['instBreakdown']['covered']))
                                                            <div
                                                                class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700">
                                                                <span
                                                                    class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 block mb-1.5">مشمول اقساط</span>
                                                                <div class="flex flex-wrap gap-1.5">
                                                                    @foreach($row['instBreakdown']['covered'] as $cov)
                                                                        @php $covBrandName = $cov['brandName'] ?? $cov['brand_name'] ?? 'نامشخص'; @endphp
                                                                        <x-ui.badge variant="emerald"
                                                                                    size="xs">{{ $covBrandName }}
                                                                            : {{ $faNum(number_format($cov['price'] ?? 0)) }}</x-ui.badge>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif
                                                        @if(!empty($row['instBreakdown']['uncovered']))
                                                            <div
                                                                class="p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700">
                                                                <span
                                                                    class="text-[10px] font-bold text-amber-600 dark:text-amber-400 block mb-1.5">غیرمشمول (نقدی)</span>
                                                                <div class="flex flex-wrap gap-1.5">
                                                                    @foreach($row['instBreakdown']['uncovered'] as $uncov)
                                                                        @php $uncovBrandName = $uncov['brandName'] ?? $uncov['brand_name'] ?? 'نامشخص'; @endphp
                                                                        <x-ui.badge variant="amber"
                                                                                    size="xs">{{ $uncovBrandName }}
                                                                            : {{ $faNum(number_format($uncov['price'] ?? 0)) }}</x-ui.badge>
                                                                    @endforeach
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif

                                                @if(!empty($row['generatedCheques']))
                                                    <div x-data="{ chequesOpen: false }"
                                                         class="rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                                                        <button type="button" @click="chequesOpen = !chequesOpen"
                                                                class="w-full px-3.5 py-2.5 bg-gray-50 dark:bg-gray-900/40 flex items-center justify-between text-xs font-bold text-gray-700 dark:text-gray-200 cursor-pointer">
                                                                <span class="flex items-center gap-2">
                                                                    <span class="text-indigo-600 dark:text-indigo-400">جدول زمانی چک‌ها</span>
                                                                    <x-ui.badge variant="indigo" size="xs">{{ $faNum(count($row['generatedCheques'])) }} فقره</x-ui.badge>
                                                                </span>
                                                            <span class="flex items-center gap-2 text-gray-500">
                                                                    <span
                                                                        class="tabular-nums">جمع: {{ $faNum(number_format(collect($row['generatedCheques'])->sum('amount'))) }} {{ $currency }}</span>
                                                                    <svg class="w-4 h-4 transition-transform"
                                                                         :class="chequesOpen ? 'rotate-180' : ''"
                                                                         fill="none" viewBox="0 0 24 24"
                                                                         stroke="currentColor" stroke-width="2">
                                                                        <path stroke-linecap="round"
                                                                              stroke-linejoin="round"
                                                                              d="M19 9l-7 7-7-7"/>
                                                                    </svg>
                                                                </span>
                                                        </button>
                                                        <div x-show="chequesOpen" x-cloak
                                                             class="p-3 space-y-1.5 max-h-52 overflow-y-auto sc-thin">
                                                            @foreach($row['generatedCheques'] as $cheque)
                                                                @php $isManual = $cheque['isManual'] ?? false; @endphp
                                                                <div
                                                                    class="flex items-center justify-between p-2 rounded-lg {{ $isManual ? 'bg-emerald-50/50 dark:bg-emerald-900/10 border border-dashed border-emerald-200 dark:border-emerald-800/40' : 'bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700' }}">
                                                                    <div class="flex items-center gap-2">
                                                                        <div
                                                                            class="w-7 h-7 rounded-md {{ $isManual ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600' : 'bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600' }} text-[10px] flex items-center justify-center font-black">
                                                                            @if($isManual)
                                                                                د
                                                                            @else
                                                                                {{ $faNum($cheque['number'] ?? '-') }}
                                                                            @endif
                                                                        </div>
                                                                        <div>
                                                                            <p class="text-[11px] font-bold text-gray-700 dark:text-gray-200">
                                                                                @if($isManual)
                                                                                    چک
                                                                                    دستی {{ isset($cheque['number']) ? '(شماره: ' . $faNum($cheque['number']) . ')' : '' }}
                                                                                @else
                                                                                    قسط {{ $faNum($cheque['number'] ?? '-') }}
                                                                                    از {{ $faNum($cheque['total'] ?? '-') }}
                                                                                @endif
                                                                            </p>
                                                                            <p class="text-[10px] text-indigo-500 dark:text-indigo-400 mt-0.5 flex items-center flex-wrap gap-1.5">
                                                                                <span>{{ $faNum($cheque['display_date'] ?? $cheque['date'] ?? '-') }}</span>
                                                                                @if(!empty($cheque['bankName']))
                                                                                    <span
                                                                                        class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold">بانک {{ $cheque['bankName'] }}</span>
                                                                                @endif
                                                                                @if(!empty($cheque['chequeNumber']))
                                                                                    <span
                                                                                        class="px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-300 font-bold">شماره چک: {{ $faNum($cheque['chequeNumber']) }}</span>
                                                                                @endif
                                                                            </p>
                                                                        </div>
                                                                    </div>
                                                                    <div class="text-left tabular-nums">
                                                                        <p class="text-xs font-black text-emerald-600">{{ $faNum(number_format($cheque['amount'] ?? 0)) }}</p>
                                                                        <p class="text-[9px] text-gray-400">{{ $currency }}</p>
                                                                    </div>
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    </div>
                                                @endif
                                            </div>
                                        @endif

                                        {{-- آیتم‌های طرح درمان --}}
                                        @if(count($row['items']) > 0)
                                            <div
                                                class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                                                <div
                                                    class="px-4 py-2.5 bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center">
                                                    <h4 class="text-xs font-bold text-gray-700 dark:text-gray-200">
                                                        جزئیات آیتم‌های طرح درمان</h4>
                                                    <x-ui.badge variant="indigo"
                                                                size="xs">{{ $faNum($row['itemCount']) }} ردیف خدماتی
                                                    </x-ui.badge>
                                                </div>
                                                <div class="divide-y divide-gray-100 dark:divide-gray-700/60">
                                                    @foreach($row['items'] as $item)
                                                        @php
                                                            $serviceName = $item['service_name'] ?? $item['name'] ?? 'سرویس نامشخص';
                                                            $price = $item['price'] ?? 0;
                                                            $qty = $item['quantity'] ?? 1;
                                                            $subtotal = $item['subtotal'] ?? ($price * $qty);
                                                            $discountedSubtotal = $subtotal;
                                                            $planSubtotal = $plan->subtotal ?? 0;
                                                            $planDiscountType = $plan->discount_type ?? 'amount';
                                                            $planDiscountAmount = $plan->discount_amount ?? 0;
                                                            $planDiscountValue = $plan->discount_value ?? 0;

                                                            if ($planDiscountType === 'percent' && $planDiscountAmount > 0) {
                                                                $discountedSubtotal = $subtotal * (1 - $planDiscountAmount / 100);
                                                            } elseif ($planDiscountType === 'amount' && $planDiscountValue > 0 && $planSubtotal > 0) {
                                                                $proportion = $subtotal / $planSubtotal;
                                                                $discountedSubtotal = $subtotal - ($planDiscountValue * $proportion);
                                                            }
                                                            $discountedSubtotal = max(0, round($discountedSubtotal));
                                                            $hasItemDiscount = abs($subtotal - $discountedSubtotal) > 0;
                                                            $rawTeeth = $item['teeth'] ?? [];
                                                            $brands = $item['brands'] ?? [];
                                                            $categoryValue = $item['category_name'] ?? $item['category'] ?? null;
                                                            $guaranteeValue = $item['warranty'] ?? null;
                                                        @endphp
                                                        <div
                                                            class="px-4 py-2.5 flex flex-wrap lg:flex-nowrap items-center justify-between gap-3 hover:bg-gray-50/50 dark:hover:bg-gray-900/30 transition-colors">
                                                            <div
                                                                class="flex items-center flex-wrap gap-2 min-w-0 flex-1">
                                                                <span
                                                                    class="w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
                                                                <p class="text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100">{{ $serviceName }}</p>
                                                                <span class="text-[11px] text-gray-400">({{ $faNum($qty) }} عدد)</span>

                                                                @foreach($brands as $brand)
                                                                    <x-ui.badge variant="sky" size="xs">
                                                                        {{ !empty($brand['sectionTitle']) ? $brand['sectionTitle'] . ': ' : '' }}{{ $brand['name'] ?? 'نامشخص' }}
                                                                    </x-ui.badge>
                                                                @endforeach
                                                                @if($categoryValue)
                                                                    <x-ui.badge variant="indigo" size="xs">
                                                                        گروه: {{ $categoryValue }}</x-ui.badge>
                                                                @endif
                                                                @if($guaranteeValue)
                                                                    <x-ui.badge variant="emerald" size="xs">
                                                                        ضمانت: {{ $guaranteeValue }}</x-ui.badge>
                                                                @endif
                                                            </div>

                                                            <div class="flex items-center gap-4 shrink-0">
                                                                @if(!empty($rawTeeth) && is_array($rawTeeth))
                                                                    @php
                                                                        $groupedTeeth = ['UR' => [], 'UL' => [], 'LR' => [], 'LL' => []];
                                                                        foreach ($rawTeeth as $tooth) {
                                                                            $toothId = is_array($tooth) ? ($tooth['number'] ?? array_values($tooth)[0]) : $tooth;
                                                                            $toothInfo = $toothMap[$toothId] ?? ['num' => $toothId, 'pos' => 'UR'];
                                                                            $groupedTeeth[$toothInfo['pos']][] = [
                                                                                'num' => $toothInfo['num'],
                                                                                'quadClass' => getCureQuadrantClasses($toothInfo['pos']),
                                                                            ];
                                                                        }
                                                                    @endphp
                                                                    <div class="flex items-center gap-2">
                                                                        <span
                                                                            class="text-[10px] text-gray-400 dark:text-gray-500 font-bold shrink-0">دندان‌ها:</span>
                                                                        <div
                                                                            class="inline-grid grid-cols-2 select-none">
                                                                            <div
                                                                                class="border-l-2 border-b-2 border-slate-300 dark:border-slate-700 pb-0.5 pl-1.5 flex items-center justify-end gap-1 min-w-[32px] min-h-[24px]">
                                                                                @foreach($groupedTeeth['UR'] as $toothData)
                                                                                    <span
                                                                                        class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 border-solid {{ $toothData['quadClass'] }}">
                                                                                            {{ $toothData['num'] }}
                                                                                        </span>
                                                                                @endforeach
                                                                            </div>
                                                                            <div
                                                                                class="border-b-2 border-slate-300 dark:border-slate-700 pb-0.5 pr-1.5 flex items-center justify-start gap-1 min-w-[32px] min-h-[24px]">
                                                                                @foreach($groupedTeeth['UL'] as $toothData)
                                                                                    <span
                                                                                        class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 border-solid {{ $toothData['quadClass'] }}">
                                                                                            {{ $toothData['num'] }}
                                                                                        </span>
                                                                                @endforeach
                                                                            </div>
                                                                            <div
                                                                                class="border-l-2 border-slate-300 dark:border-slate-700 pt-0.5 pl-1.5 flex items-center justify-end gap-1 min-w-[32px] min-h-[24px]">
                                                                                @foreach($groupedTeeth['LR'] as $toothData)
                                                                                    <span
                                                                                        class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 border-solid {{ $toothData['quadClass'] }}">
                                                                                            {{ $toothData['num'] }}
                                                                                        </span>
                                                                                @endforeach
                                                                            </div>
                                                                            <div
                                                                                class="pt-0.5 pr-1.5 flex items-center justify-start gap-1 min-w-[32px] min-h-[24px]">
                                                                                @foreach($groupedTeeth['LL'] as $toothData)
                                                                                    <span
                                                                                        class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 border-solid {{ $toothData['quadClass'] }}">
                                                                                            {{ $toothData['num'] }}
                                                                                        </span>
                                                                                @endforeach
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                @endif

                                                                <div class="text-left tabular-nums whitespace-nowrap">
                                                                    @if($hasItemDiscount)
                                                                        <span
                                                                            class="text-xs font-black text-emerald-600 dark:text-emerald-400">
                                                                                {{ $faNum(number_format($discountedSubtotal)) }}
                                                                                <span
                                                                                    class="text-[10px] text-gray-400 font-normal mr-0.5">{{ $currency }}</span>
                                                                            </span>
                                                                        <span
                                                                            class="text-[10px] text-gray-400 line-through mr-1.5">{{ $faNum(number_format($subtotal)) }}</span>
                                                                    @else
                                                                        <span
                                                                            class="text-xs font-black text-emerald-600 dark:text-emerald-400">
                                                                                {{ $faNum(number_format($subtotal)) }}
                                                                                <span
                                                                                    class="text-[10px] text-gray-400 font-normal mr-0.5">{{ $currency }}</span>
                                                                            </span>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endif

                                        {{-- یادداشت و دکمه‌های قرارداد --}}
                                        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                                            @if($plan->notes)
                                                <div
                                                    class="flex-1 bg-amber-50 dark:bg-amber-900/20 border border-amber-100 dark:border-amber-800/50 rounded-xl p-3 text-xs text-amber-800 dark:text-amber-200 flex items-start gap-2">
                                                    <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none"
                                                         stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              stroke-width="2"
                                                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                    </svg>
                                                    <span>{{ $plan->notes }}</span>
                                                </div>
                                            @else
                                                <div></div>
                                            @endif

                                            <div class="flex items-center gap-2 shrink-0">
                                                @if($row['firstContract'])
                                                    <a href="{{ route('user.contracts.show', $row['firstContract']->id) }}"
                                                       class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs rounded-xl bg-teal-50 text-teal-700 hover:bg-teal-100 dark:bg-teal-900/25 dark:text-teal-300 border border-teal-200/70 dark:border-teal-800/50 transition font-bold">
                                                        مشاهده قرارداد
                                                    </a>
                                                @elseif($row['matchingTemplate'])
                                                    <form action="{{ route('user.contracts.generate_manual') }}"
                                                          method="POST" class="inline">
                                                        @csrf
                                                        <input type="hidden" name="template_id"
                                                               value="{{ $row['matchingTemplate']->id }}">
                                                        <input type="hidden" name="entity_id" value="{{ $plan->id }}">
                                                        <input type="hidden" name="entity_type" value="treatment_plan">
                                                        <button type="submit"
                                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs rounded-xl bg-amber-50 text-amber-700 hover:bg-amber-100 dark:bg-amber-900/25 dark:text-amber-300 border border-amber-200/70 dark:border-amber-800/50 transition font-bold cursor-pointer">
                                                            صدور قرارداد
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            </tbody>
                        @endforeach
                    </table>
                </div>
                <x-ui.pagination :paginator="$plans" item-label="طرح درمان"/>
            </div>

            {{-- کارت‌های موبایل --}}
            <div class="md:hidden space-y-3">
                @foreach($preparedPlans as $row)
                    @php
                        $plan = $row['plan'];
                        $currency = $row['currency'];
                    @endphp
                    <div x-data="{ expanded: false }"
                         class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        <div @click="expanded = !expanded" class="p-4 space-y-3 cursor-pointer">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div
                                        class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center text-sm font-black shrink-0">
                                        {{ $row['initial'] }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $row['clientName'] }}</h3>
                                            @if($row['isInstallment'])
                                                <x-ui.badge variant="indigo" size="xs">اقساطی</x-ui.badge>
                                            @endif
                                        </div>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                            #{{ $faNum($plan->id) }} · {{ $faNum($row['createdJalali']) }}
                                            · {{ $row['createdBy'] }}
                                        </p>
                                    </div>
                                </div>

                                <span
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold border shrink-0"
                                    style="background-color: {{ $row['statusMeta']['color'] }}15; color: {{ $row['statusMeta']['color'] }}; border-color: {{ $row['statusMeta']['color'] }}35;">
                                    <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                          style="background-color: {{ $row['statusMeta']['color'] }};"></span>
                                    {{ $row['statusMeta']['label'] }}
                                </span>
                            </div>

                            <div
                                class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                <div class="flex items-center gap-1.5">
                                    <x-ui.badge variant="secondary" size="xs">{{ $faNum($row['itemCount']) }}آیتم
                                    </x-ui.badge>
                                    <x-ui.badge variant="sky" size="xs">{{ $faNum($row['teethCount']) }}دندان
                                    </x-ui.badge>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="text-left tabular-nums">
                                        <span
                                            class="text-xs font-black {{ $row['isInstallment'] ? 'text-indigo-600 dark:text-indigo-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                            {{ $faNum(number_format($row['isInstallment'] ? $row['instCashNow'] : $plan->total)) }}
                                        </span>
                                        <span class="text-[10px] text-gray-400">{{ $currency }}</span>
                                    </div>
                                    <svg class="w-4 h-4 text-gray-400 transition-transform"
                                         :class="expanded ? 'rotate-180 text-indigo-600' : ''" fill="none"
                                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </div>
                            </div>
                        </div>

                        {{-- نوار عملیات سریع موبایل --}}
                        <div
                            class="flex items-center justify-end gap-1.5 px-4 py-2.5 border-t border-gray-100 dark:border-gray-700/50 bg-gray-50/50 dark:bg-gray-900/20">
                            @if($canViewPlan)
                                <x-ui.action-button :href="route('user.booking.cure.show', $plan)" variant="sky"
                                                    title="مشاهده">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </x-ui.action-button>
                            @endif
                            @if($row['canEdit'])
                                <x-ui.action-button :href="route('user.booking.cure.edit', $plan)" variant="indigo"
                                                    title="ویرایش">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </x-ui.action-button>
                            @endif
                            <x-ui.action-button :href="route('user.booking.cure.workflows', $plan)" variant="amber"
                                                title="بوم فرآیندها">
                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                </svg>
                            </x-ui.action-button>
                            @if($isLabEnabled && $canCreateLab)
                                <x-ui.action-button :href="route('user.booking.laboratory.index', [
                                        'client_id' => $plan->client_id,
                                        'action' => 'create',
                                        'teeth' => $row['planTeethStr'],
                                        'doctor_id' => $plan->doctor_id ?? auth()->id()
                                    ])" variant="emerald" title="لابراتوار">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                    </svg>
                                </x-ui.action-button>
                            @endif
                            @if($canDeletePlan)
                                <form method="POST" action="{{ route('user.booking.cure.destroy', $plan) }}"
                                      class="inline-flex">
                                    @csrf @method('DELETE')
                                    <x-ui.delete-button size="sm"/>
                                </form>
                            @endif
                        </div>

                        {{-- جزئیات بازشونده موبایل --}}
                        <div x-show="expanded" x-cloak
                             class="p-4 border-t border-gray-100 dark:border-gray-700/50 bg-gray-50/50 dark:bg-gray-900/20 space-y-4">
                            <div class="grid grid-cols-2 gap-2.5">
                                <div
                                    class="bg-white dark:bg-gray-800 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700">
                                    <span class="text-[10px] text-gray-500 block">مجموع خدمات</span>
                                    <span
                                        class="text-xs font-black text-gray-800 dark:text-gray-100 tabular-nums">{{ $faNum(number_format($plan->subtotal)) }} {{ $currency }}</span>
                                </div>
                                <div
                                    class="bg-white dark:bg-gray-800 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700">
                                    <span class="text-[10px] text-gray-500 block">تخفیف</span>
                                    <span class="text-xs font-black text-rose-600 tabular-nums">
                                        @if($plan->discount_value > 0)
                                            −{{ $faNum(number_format($plan->discount_value)) }} {{ $currency }}
                                        @else
                                            ۰
                                        @endif
                                    </span>
                                </div>
                                <div
                                    class="bg-white dark:bg-gray-800 rounded-xl p-2.5 border border-gray-100 dark:border-gray-700 col-span-2">
                                    <span
                                        class="text-[10px] text-gray-500 block">{{ $row['isInstallment'] ? 'مبلغ کل (اقساطی)' : 'مبلغ قابل پرداخت (نقدی)' }}</span>
                                    <span
                                        class="text-xs font-black text-emerald-600 tabular-nums">{{ $faNum(number_format($plan->total)) }} {{ $currency }}</span>
                                </div>
                            </div>

                            @if($row['isInstallment'])
                                <div
                                    class="bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-100 dark:border-gray-700 space-y-2.5">
                                    <div
                                        class="flex items-center justify-between text-xs font-bold text-indigo-700 dark:text-indigo-300">
                                        <span>اقساط: {{ $row['instTitle'] }}</span>
                                        <span class="tabular-nums">{{ $faNum($row['instCount']) }} چک</span>
                                    </div>
                                    <div class="grid grid-cols-2 gap-2 text-[11px]">
                                        <div class="p-2 rounded-lg bg-gray-50 dark:bg-gray-900/40">
                                            <span class="text-gray-400 block">پیش‌پرداخت</span>
                                            <span
                                                class="font-black text-amber-600 tabular-nums">{{ $faNum(number_format($row['instDownPayment'])) }}</span>
                                        </div>
                                        <div class="p-2 rounded-lg bg-gray-50 dark:bg-gray-900/40">
                                            <span class="text-gray-400 block">هر قسط</span>
                                            <span
                                                class="font-black text-emerald-600 tabular-nums">{{ $faNum(number_format($row['instMonthly'])) }}</span>
                                        </div>
                                    </div>
                                    @if(!empty($row['generatedCheques']))
                                        <div x-data="{ chequesOpen: false }"
                                             class="rounded-lg border border-gray-100 dark:border-gray-700 overflow-hidden">
                                            <button type="button" @click="chequesOpen = !chequesOpen"
                                                    class="w-full px-3 py-2 bg-gray-50 dark:bg-gray-900/40 flex items-center justify-between text-[11px] font-bold text-gray-700 dark:text-gray-200">
                                                <span>جدول چک‌ها ({{ $faNum(count($row['generatedCheques'])) }})</span>
                                                <svg class="w-3.5 h-3.5 transition-transform"
                                                     :class="chequesOpen ? 'rotate-180' : ''" fill="none"
                                                     viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M19 9l-7 7-7-7"/>
                                                </svg>
                                            </button>
                                            <div x-show="chequesOpen" x-cloak
                                                 class="p-2 space-y-1.5 max-h-44 overflow-y-auto">
                                                @foreach($row['generatedCheques'] as $cheque)
                                                    <div
                                                        class="flex items-center justify-between p-2 rounded bg-gray-50 dark:bg-gray-900/40 text-[11px]">
                                                        <span
                                                            class="font-bold text-gray-700 dark:text-gray-200">{{ $faNum($cheque['display_date'] ?? $cheque['date'] ?? '-') }}</span>
                                                        <span
                                                            class="font-black text-emerald-600 tabular-nums">{{ $faNum(number_format($cheque['amount'] ?? 0)) }} {{ $currency }}</span>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif

                            @if(count($row['items']) > 0)
                                <div
                                    class="bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700/60">
                                    @foreach($row['items'] as $item)
                                        @php
                                            $serviceName = $item['service_name'] ?? $item['name'] ?? 'سرویس نامشخص';
                                            $qty = $item['quantity'] ?? 1;
                                            $subtotal = $item['subtotal'] ?? (($item['price'] ?? 0) * $qty);
                                        @endphp
                                        <div class="p-3 flex items-center justify-between gap-2 text-xs">
                                            <span class="font-bold text-gray-800 dark:text-gray-100">{{ $serviceName }} ({{ $faNum($qty) }})</span>
                                            <span
                                                class="font-black text-emerald-600 tabular-nums">{{ $faNum(number_format($subtotal)) }} {{ $currency }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if($plan->notes)
                                <div
                                    class="bg-amber-50 dark:bg-amber-900/20 border border-amber-100 dark:border-amber-800/50 rounded-xl p-3 text-xs text-amber-800 dark:text-amber-200">
                                    {{ $plan->notes }}
                                </div>
                            @endif

                            @if($row['firstContract'])
                                <a href="{{ route('user.contracts.show', $row['firstContract']->id) }}"
                                   class="w-full inline-flex items-center justify-center px-3 py-2 text-xs rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-900/25 dark:text-teal-300 font-bold">
                                    مشاهده قرارداد
                                </a>
                            @elseif($row['matchingTemplate'])
                                <form action="{{ route('user.contracts.generate_manual') }}" method="POST">
                                    @csrf
                                    <input type="hidden" name="template_id" value="{{ $row['matchingTemplate']->id }}">
                                    <input type="hidden" name="entity_id" value="{{ $plan->id }}">
                                    <input type="hidden" name="entity_type" value="treatment_plan">
                                    <button type="submit"
                                            class="w-full inline-flex items-center justify-center px-3 py-2 text-xs rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-900/25 dark:text-amber-300 font-bold">
                                        صدور قرارداد
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- صفحه‌بندی موبایل --}}
            <div class="md:hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                <x-ui.pagination :paginator="$plans" item-label="طرح درمان"/>
            </div>
        @else
            <x-ui.empty-state
                :title="$activeFiltersCount > 0 ? 'طرح درمانی با این فیلترها یافت نشد' : 'هیچ طرح درمانی ثبت نشده است'"
                :description="$activeFiltersCount > 0 ? 'فیلترهای جستجو را تغییر دهید یا پاک کنید تا همه طرح‌های درمان نمایش داده شوند.' : 'برای شروع، اولین طرح درمان خود را ایجاد کنید.'"
                :action-label="$activeFiltersCount > 0 ? 'پاک کردن فیلترها' : (auth()->user()?->can('booking.cure.create') ? 'ایجاد اولین طرح درمان' : null)"
                :action-url="$activeFiltersCount > 0 ? route('user.booking.cure.index') : route('user.booking.cure.create')"
            />
        @endif

    </div>
@endsection
