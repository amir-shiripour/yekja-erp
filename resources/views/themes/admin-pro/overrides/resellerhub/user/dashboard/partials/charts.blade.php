@php
    $otherCount = max(0, $totalTenants - $activeTenants - $suspendedTenants);
@endphp

<section class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-stretch">

    <div
        class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between transition-all duration-200 hover:shadow-md">
        <div
            class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <div class="text-indigo-500 dark:text-indigo-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                        </svg>
                    </div>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        رشد مشترکین و درآمد
                    </h2>
                    <x-ui.info-tip title="رشد مشترکین و درآمد" text="نمودار عملکرد بر مبنای تقویم شمسی و فاکتورهای وصول‌شده"/>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3.5 max-sm:w-full">
                <x-ui.segmented-button size="xs" name="dashboard_period" :value="$selectedPeriod"
                                       :options="['30d' => '۳۰ روز', '3m' => '۳ ماه', '6m' => '۶ ماه', '12m' => '۱ سال', 'ytd' => 'امسال']"
                                       x-on:change="switchPeriod($event.detail)" aria-label="انتخاب بازه زمانی"/>
                <div class="hidden sm:flex items-center gap-3 text-xs font-bold">
                    <span class="inline-flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                        <span class="w-2.5 h-2.5 rounded-sm bg-indigo-500"></span>
                        سامانه جدید
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-gray-600 dark:text-gray-300">
                        <span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>
                        درآمد وصولی
                    </span>
                </div>
            </div>
        </div>
        <div class="p-5 sm:p-6 flex-1 flex flex-col justify-center relative">
            <div x-show="chartLoading"
                 x-transition.opacity
                 style="display: none;"
                 class="absolute inset-0 z-10 bg-white/70 dark:bg-gray-800/70 backdrop-blur-xs flex items-center justify-center rounded-2xl">
                <div
                    class="flex items-center gap-2 px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800 shadow-md border border-gray-100 dark:border-gray-700 text-xs font-bold text-indigo-600 dark:text-indigo-400">
                    <svg class="w-4 h-4 animate-spin text-indigo-600 dark:text-indigo-400" fill="none"
                         viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>در حال دریافت داده‌ها...</span>
                </div>
            </div>

            <div class="relative h-64 sm:h-72 w-full">
                <canvas id="resellerGrowthChart" aria-label="نمودار روند رشد مشترکین و گردش درآمدی" role="img"></canvas>
            </div>
        </div>
        <div
            class="px-5 sm:px-6 py-4 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 rounded-b-2xl flex flex-wrap items-center gap-3 sm:gap-6">
            <div class="flex items-center gap-1">
                <div class="text-indigo-500 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                </div>
                <div class="text-sm font-black text-gray-900 dark:text-white">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400">توسعه</span>
                    <span class="tabular-nums" x-text="faNum(periodTenantsCreated)">{{ reseller_fa_num($periodTenantsCreated) }}</span>
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400">سامانه</span>
                </div>
            </div>

            <div class="flex items-center gap-1">
                <div class="text-indigo-500 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <div class="text-sm font-black text-gray-900 dark:text-white">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400">گردش دریافتی:</span>
                    <span class="whitespace-nowrap"><span class="tabular-nums" x-text="periodRevenueFormatted.replace(currencyLabel, '').trim()">{{ reseller_fa_num(number_format((float) $periodRevenue)) }}</span>
                    <span class="text-[0.75em] font-medium opacity-75" x-text="currencyLabel">{{ $currencyLabel }}</span></span>
                </div>
            </div>
        </div>
    </div>
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between transition-all duration-200 hover:shadow-md">
        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="text-indigo-500 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                    </svg>
                </div>
                <div class="flex items-center gap-1.5 min-w-0">
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        کانال‌های ثبت و مبدا سفارشات
                    </h2>
                    {{-- this card sits at the page's left edge: open the tooltip rightwards so it isn't pushed off-screen --}}
                    <span class="contents [&_[role=tooltip]]:start-auto! [&_[role=tooltip]]:-end-2!"><x-ui.info-tip title="کانال‌های ثبت و مبدا سفارشات" text="سهم خرید آنلاین از پرتال در برابر ثبت مستقیم نماینده"/></span>
                </div>
                <x-ui.kebab-menu class="sm:hidden ms-auto" label="عملیات سفارشات" size="sm">
                    <x-portal.dropdown-item icon="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" :href="route('reseller.orders.index')">مدیریت سفارشات</x-portal.dropdown-item>
                </x-ui.kebab-menu>
                <a href="{{ route('reseller.orders.index') }}" class="max-sm:hidden ms-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 text-xs font-bold transition-colors shrink-0 whitespace-nowrap cursor-pointer">
                    <span>مدیریت سفارشات</span>
                    <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
        <div class="p-5 sm:p-6 flex-1 flex flex-col items-center justify-center">
            @if($totalOrdersCount > 0)
                <div class="relative h-48 sm:h-52 w-full flex items-center justify-center">
                    <canvas class="relative z-10" id="resellerStatusChart" aria-label="نمودار مبدا سفارشات" role="img"></canvas>
                    <div
                        class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center">
                        <span class="text-2xl font-black text-gray-900 dark:text-white tabular-nums">
                            {{ reseller_fa_num($totalOrdersCount) }}
                        </span>
                        <span class="text-xs font-bold text-gray-400">مجموع سفارشات</span>
                    </div>
                </div>
                <div class="mt-6 w-full space-y-2.5">
                    <div
                        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-xs font-bold p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100/80 dark:border-gray-800/60">
                        <div class="flex items-center gap-2">
                            <span class="text-gray-700 dark:text-gray-300">خرید آنلاین از سایت</span>
                        </div>
                        <div class="w-full flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                            <span>
                                <span class="text-gray-900 dark:text-white tabular-nums font-black">{{ reseller_fa_num($onlineOrdersCount) }} سفارش</span>
                                <span class="text-purple-600 dark:text-purple-400 font-normal text-xs ms-1">({{ reseller_fa_num(number_format($onlineOrdersRatio, 1)) }}٪)</span>
                            </span>
                            <span class="ms-auto text-xs text-gray-400 font-medium tabular-nums">{{ $money($onlineOrdersRevenue) }}</span>
                        </div>
                    </div>
                    <div
                        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-xs font-bold p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100/80 dark:border-gray-800/60">
                        <div class="flex items-center gap-2">
                            <span class="text-gray-700 dark:text-gray-300">ثبت دستی نماینده</span>
                        </div>
                        <div class="w-full flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                            <span>
                                <span class="text-gray-900 dark:text-white tabular-nums font-black">{{ reseller_fa_num($manualOrdersCount) }} سفارش</span>
                                <span class="text-blue-600 dark:text-blue-400 font-normal text-xs ms-1">({{ reseller_fa_num(number_format($manualOrdersRatio, 1)) }}٪)</span>
                            </span>
                            <span class="ms-auto text-xs text-gray-400 font-medium tabular-nums">{{ $money($manualOrdersRevenue) }}</span>
                        </div>
                    </div>
                </div>
            @else
                <x-ui.empty-state class="w-full" title="سفارشی جهت تحلیل ثبت نشده است" :description="null">
                    <x-slot:icon>
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>
                        </svg>
                    </x-slot:icon>
                </x-ui.empty-state>
            @endif
        </div>
        <div
            class="px-5 sm:px-6 py-3.5 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 rounded-b-2xl flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
            <span class="text-gray-500 dark:text-gray-400">
                ارزش کل: <strong
                    class="text-gray-900 dark:text-white tabular-nums font-black">{{ $money($onlineOrdersRevenue + $manualOrdersRevenue) }}</strong>
            </span>
        </div>
    </div>

</section>

<section class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start mt-6">
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between transition-all duration-200 hover:shadow-md">
        <div
            class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="text-cyan-600 dark:text-cyan-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        برآورد نقدینگی و سررسیدها
                    </h2>
                    <x-ui.info-tip title="پیش‌بینی سررسید سفارشات و جریان نقدینگی" text="برآورد سامانه‌های در آستانه انقضا و گردش حاصل از تمدید در ۳ ماه آتی"/>
                </div>
            </div>
        </div>
        <div class="p-6 flex-1 flex flex-col justify-center">
            <div class="relative h-64 sm:h-72 w-full">
                <canvas id="resellerPipelineChart" aria-label="نمودار پیش‌بینی سررسید لایسنس‌ها و جریان نقدینگی"
                        role="img"></canvas>
            </div>
        </div>
        <div class="p-5 sm:p-6 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/40 rounded-b-2xl">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                @php
                    $pct30 = $totalPipelineRevenue > 0 ? round(($pipelineData['30d']['revenue'] / $totalPipelineRevenue) * 100) : 0;
                    $pct60 = $totalPipelineRevenue > 0 ? round(($pipelineData['60d']['revenue'] / $totalPipelineRevenue) * 100) : 0;
                    $pct90 = $totalPipelineRevenue > 0 ? round(($pipelineData['90d']['revenue'] / $totalPipelineRevenue) * 100) : 0;
                @endphp
                <div
                    class="p-3.5 rounded-2xl bg-white dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700/50 shadow-2xs flex flex-col justify-between gap-2.5 sm:grid sm:justify-normal sm:grid-rows-subgrid sm:row-span-2 pipeline-card-rose">
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-black text-gray-800 dark:text-gray-200 whitespace-nowrap">
                            <span>۳۰ روز آینده</span>
                        </span>
                        <x-ui.badge variant="rose" class="tabular-nums shrink-0">{{ reseller_fa_num($pipelineData['30d']['count']) }} سامانه</x-ui.badge>
                    </div>
                    <div>
                        <div
                            class="text-xs sm:text-sm font-black text-gray-900 dark:text-white tabular-nums tracking-tight">
                            {{ $money($pipelineData['30d']['revenue']) }}
                        </div>
                        <div class="flex items-center justify-between text-xs text-gray-400 font-bold mt-2">
                            <span>سهم از تمدید</span>
                            <span class="tabular-nums text-rose-600 dark:text-rose-400 font-black">{{ reseller_fa_num($pct30) }}٪</span>
                        </div>
                        <x-ui.progress class="mt-2" :value="$pct30" color="rose" size="sm" :show-percent="false" />
                    </div>
                </div>
                <div
                    class="p-3.5 rounded-2xl bg-white dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700/50 shadow-2xs flex flex-col justify-between gap-2.5 sm:grid sm:justify-normal sm:grid-rows-subgrid sm:row-span-2 pipeline-card-indigo">
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-black text-gray-800 dark:text-gray-200 whitespace-nowrap">
                            <span>۳۱ تا ۶۰ روز</span>
                        </span>
                        <x-ui.badge variant="indigo" class="tabular-nums shrink-0">{{ reseller_fa_num($pipelineData['60d']['count']) }} سامانه</x-ui.badge>
                    </div>
                    <div>
                        <div
                            class="text-xs sm:text-sm font-black text-gray-900 dark:text-white tabular-nums tracking-tight">
                            {{ $money($pipelineData['60d']['revenue']) }}
                        </div>
                        <div class="flex items-center justify-between text-xs text-gray-400 font-bold mt-2">
                            <span>سهم از تمدید</span>
                            <span class="tabular-nums text-indigo-600 dark:text-indigo-400 font-black">{{ reseller_fa_num($pct60) }}٪</span>
                        </div>
                        <x-ui.progress class="mt-2" :value="$pct60" color="indigo" size="sm" :show-percent="false" />
                    </div>
                </div>
                <div
                    class="sm:col-span-2 p-3.5 rounded-2xl bg-white dark:bg-gray-800/80 border border-gray-100 dark:border-gray-700/50 shadow-2xs flex flex-col justify-between gap-2.5 sm:grid sm:justify-normal sm:grid-rows-subgrid sm:row-span-2 pipeline-card-emerald">
                    <div class="flex flex-wrap items-center justify-between gap-1">
                        <span
                            class="inline-flex items-center gap-1.5 text-xs font-black text-gray-800 dark:text-gray-200 whitespace-nowrap">
                            <span>۶۱ تا ۹۰ روز</span>
                        </span>
                        <x-ui.badge variant="emerald" class="tabular-nums shrink-0">{{ reseller_fa_num($pipelineData['90d']['count']) }} سامانه</x-ui.badge>
                    </div>
                    <div>
                        <div
                            class="text-xs sm:text-sm font-black text-gray-900 dark:text-white tabular-nums tracking-tight">
                            {{ $money($pipelineData['90d']['revenue']) }}
                        </div>
                        <div class="flex items-center justify-between text-xs text-gray-400 font-bold mt-2">
                            <span>سهم از تمدید</span>
                            <span class="tabular-nums text-emerald-600 dark:text-emerald-400 font-black">{{ reseller_fa_num($pct90) }}٪</span>
                        </div>
                        <x-ui.progress class="mt-2" :value="$pct90" color="emerald" size="sm" :show-percent="false" />
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between transition-all duration-200 hover:shadow-md">
        <div
            class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span class="text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M11 3.05a2.5 2.5 0 100 5 2.5 2.5 0 000-5zm5 3a2.5 2.5 0 110 5 2.5 2.5 0 010-5zm-10.5 4a2.5 2.5 0 100 5 2.5 2.5 0 000-5zM12 12a2.5 2.5 0 100 5 2.5 2.5 0 000-5z"/>
                        </svg>
                    </span>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        ساختار جریان مالی
                    </h2>
                    <x-ui.info-tip title="ساختار و سلامت جریان مالی" text="ترکیب درآمد وصولی، مطالبات در انتظار و ظرفیت بالقوه تمدیدها"/>
                </div>
            </div>

            <div class="flex items-center gap-2 ms-auto max-sm:[&>span]:text-[10px]! max-sm:[&>span]:px-2!">
                <x-ui.badge variant="emerald" size="md"><span class="inline-flex items-center gap-1.5"><span>وصول نقدی:</span>
                    <span class="tabular-nums">{{ reseller_fa_num(number_format($collectionRate, 1)) }}٪</span></span></x-ui.badge>
            </div>
        </div>
        <div class="p-5 sm:p-6 flex-1 flex flex-col items-center justify-center">
            @if($totalFinancialVolume > 0)
                <div class="relative h-48 sm:h-52 w-full flex items-center justify-center">
                    <canvas class="relative z-10" id="resellerRevenueCompChart" aria-label="نمودار ساختار جریان مالی" role="img"></canvas>
                    <div
                        class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center px-4">
                        <span class="text-xs font-bold text-gray-400">گردش کل ۳ وجهی</span>
                        <span class="text-sm sm:text-base font-black text-gray-900 dark:text-white tabular-nums mt-0.5">
                            {{ $money($totalFinancialVolume) }}
                        </span>
                    </div>
                </div>
                <div class="mt-6 w-full space-y-2.5">
                    @php
                        $collectedRatio = $totalFinancialVolume > 0 ? round(($revenueComposition['collected']['amount'] / $totalFinancialVolume) * 100, 1) : 0;
                        $receivablesRatio = $totalFinancialVolume > 0 ? round(($revenueComposition['receivables']['amount'] / $totalFinancialVolume) * 100, 1) : 0;
                        $forecastedRatio = $totalFinancialVolume > 0 ? round(($revenueComposition['forecasted']['amount'] / $totalFinancialVolume) * 100, 1) : 0;
                    @endphp
                    <div
                        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 max-sm:gap-y-2 text-xs font-bold p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100/80 dark:border-gray-800/60">
                        <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-gray-700 dark:text-gray-300">
                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                            <span>{{ $revenueComposition['collected']['label'] }}</span>
                            <span class="text-xs max-sm:text-[10px] text-gray-400 font-normal">({{ reseller_fa_num($revenueComposition['collected']['count']) }} تراکنش)</span>
                        </span>
                        <div class="flex items-center gap-2 ms-auto">
                            <span
                                class="text-gray-900 dark:text-white tabular-nums font-black">{{ $money($revenueComposition['collected']['amount']) }}</span>
                            <span class="text-emerald-600 dark:text-emerald-400 font-bold text-xs">({{ reseller_fa_num(number_format($collectedRatio, 1)) }}٪)</span>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 max-sm:gap-y-2 text-xs font-bold p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100/80 dark:border-gray-800/60">
                        <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-gray-700 dark:text-gray-300">
                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                            <span>{{ $revenueComposition['receivables']['label'] }}</span>
                            <span class="text-xs max-sm:text-[10px] text-gray-400 font-normal">({{ reseller_fa_num($revenueComposition['receivables']['count']) }} فاکتور)</span>
                        </span>
                        <div class="flex items-center gap-2 ms-auto">
                            <span
                                class="text-gray-900 dark:text-white tabular-nums font-black">{{ $money($revenueComposition['receivables']['amount']) }}</span>
                            <span class="text-amber-600 dark:text-amber-400 font-bold text-xs">({{ reseller_fa_num(number_format($receivablesRatio, 1)) }}٪)</span>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 max-sm:gap-y-2 text-xs font-bold p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100/80 dark:border-gray-800/60">
                        <span class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-gray-700 dark:text-gray-300">
                            <span class="w-2.5 h-2.5 rounded-full bg-indigo-500"></span>
                            <span>{{ $revenueComposition['forecasted']['label'] }}</span>
                            <span class="text-xs max-sm:text-[10px] text-gray-400 font-normal">({{ reseller_fa_num($revenueComposition['forecasted']['count']) }} لایسنس)</span>
                        </span>
                        <div class="flex items-center gap-2 ms-auto">
                            <span
                                class="text-gray-900 dark:text-white tabular-nums font-black">{{ $money($revenueComposition['forecasted']['amount']) }}</span>
                            <span class="text-indigo-600 dark:text-indigo-400 font-bold text-xs">({{ reseller_fa_num(number_format($forecastedRatio, 1)) }}٪)</span>
                        </div>
                    </div>
                </div>
            @else
                <x-ui.empty-state class="w-full" title="گردش مالی ثبت‌شده‌ای جهت ترسیم ساختار وجود ندارد" :description="null">
                    <x-slot:icon>
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </x-slot:icon>
                </x-ui.empty-state>
            @endif
        </div>
        <div
            class="px-5 sm:px-6 py-4 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 rounded-b-2xl flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
            <span class="flex items-center gap-2 text-gray-600 dark:text-gray-300">
                @if($unpaidInvoicesCount === 0)
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>کلیه صورتحساب‌ها تسویه شده‌اند</span>
                @else
                    <span
                        class="tabular-nums font-black text-amber-600 dark:text-amber-400">{{ reseller_fa_num($unpaidInvoicesCount) }} فاکتور در انتظار پیگیری</span>
                @endif
            </span>
            <a href="{{ route('reseller.invoices.index', ['status' => 'unpaid']) }}"
               class="ms-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 text-xs font-bold transition-colors shrink-0 whitespace-nowrap cursor-pointer">
                <span>مشاهده مالی</span>
                <svg class="w-3.5 h-3.5 rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
    </div>

</section>
