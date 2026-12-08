@php
    $suspendedRatio = $totalTenants > 0 ? round(($suspendedTenants / $totalTenants) * 100, 1) : 0;
    $expiredRatio = $totalTenants > 0 ? round(($expiredTenants / $totalTenants) * 100, 1) : 0;
@endphp

<section class="space-y-4">
    {{-- 4 Minimalist Executive Metric Cards with Subtle Ambient Glow & Alpine Reactivity --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">

        {{-- Card 1: Active Fleet & Operational Health --}}
        <div
            class="relative overflow-hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between">
            <div class="relative z-10">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-gray-400 dark:text-gray-400 truncate">
                        سامانه‌های فعال CRM
                    </span>
                    <x-ui.badge variant="neutral" class="tabular-nums shrink-0"
                        x-text="faNum(activeRatio) + '٪ پایداری'">{{ reseller_fa_num($activeRatio) }}٪ پایداری</x-ui.badge>
                </div>

                <div class="mt-1.5 flex items-baseline gap-1.5">
                    <span class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight"
                          x-text="faNum(activeTenants)">
                        {{ reseller_fa_num($activeTenants) }}
                    </span>
                    <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500">
                        از مجموع <span x-text="faNum(totalTenants)">{{ reseller_fa_num($totalTenants) }}</span> سامانه
                    </span>
                </div>
            </div>

            <div class="relative z-10 mt-3 pt-3 border-t border-gray-100 dark:border-gray-700/50 space-y-2">
                {{-- Micro Distribution Bar --}}
                <div class="h-1.5 rounded-full bg-gray-100 dark:bg-gray-700/60 overflow-hidden flex">
                    <div :style="'width: ' + activeRatio + '%'" style="width: {{ $activeRatio }}%"
                         class="h-full bg-emerald-500 transition-all duration-500" title="فعال"></div>
                    <div :style="'width: ' + suspendedRatio + '%'" style="width: {{ $suspendedRatio }}%"
                         class="h-full bg-amber-500 transition-all duration-500" title="معلق"></div>
                    <div :style="'width: ' + expiredRatio + '%'" style="width: {{ $expiredRatio }}%"
                         class="h-full bg-rose-500 transition-all duration-500" title="منقضی"></div>
                </div>

                <div class="flex items-center justify-between gap-2 text-[11px] text-gray-400 dark:text-gray-500 font-medium pt-0.5">
                    <span x-text="faNum(activeTenants) + ' فعال'">{{ reseller_fa_num($activeTenants) }} فعال</span>
                    <span
                        x-text="faNum(suspendedTenants) + ' معلق'">{{ reseller_fa_num($suspendedTenants) }} معلق</span>
                    <span x-text="faNum(expiredTenants) + ' منقضی'">{{ reseller_fa_num($expiredTenants) }} منقضی</span>
                </div>
            </div>
        </div>

        {{-- Card 2: Period Realized Revenue & Growth --}}
        <div
            class="relative overflow-hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between">
            <div class="relative z-10">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-gray-400 dark:text-gray-400 truncate">
                        درآمد وصولی (<span x-text="selectedPeriodLabel">{{ $selectedPeriodLabel }}</span>)
                    </span>

                    <template x-if="revenueGrowthPercent !== null && revenueGrowthPercent != 0">
                        <x-ui.badge variant="neutral" class="tabular-nums shrink-0"><span class="inline-flex items-center gap-1">
                            <svg x-show="revenueGrowthPercent > 0"
                                 class="w-3 h-3 text-emerald-600 dark:text-emerald-400" fill="none"
                                 stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>
                            </svg>
                            <svg x-show="revenueGrowthPercent < 0" class="w-3 h-3 text-rose-600 dark:text-rose-400"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="M13 17h8m0 0V9m0 8l-8-8-4 4-6-6"/>
                            </svg>
                            <span
                                x-text="(revenueGrowthPercent > 0 ? '+' : '') + faNum(revenueGrowthPercent) + '٪'"></span>
                        </span></x-ui.badge>
                    </template>
                    <template x-if="revenueGrowthPercent === null || revenueGrowthPercent == 0">
                        <span class="text-xs font-bold text-gray-400 dark:text-gray-500">
                            {{ reseller_fa_num($paidInvoicesCount) }} فاکتور
                        </span>
                    </template>
                </div>

                <div class="mt-1.5 flex items-baseline gap-1.5 min-w-0">
                    <span
                        class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight truncate"
                        x-text="periodRevenueFormatted">
                        {{ reseller_price($periodRevenue) }}
                    </span>
                </div>
            </div>

            <div
                class="relative z-10 mt-3 pt-3 border-t border-gray-100 dark:border-gray-700/50 flex items-center justify-between text-[11px] font-medium text-gray-400 dark:text-gray-500 gap-2">
                <span class="truncate">
                    {{ reseller_fa_num($paidInvoicesCount) }} فاکتور وصول‌شده
                </span>
                <span class="truncate">
                    کل دوره‌ها: {{ reseller_price($totalRevenue) }}
                </span>
            </div>
        </div>

        {{-- Card 3: Receivables & Liquidity --}}
        <div
            class="relative overflow-hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between">
            <div class="relative z-10">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-gray-400 dark:text-gray-400 truncate">
                        مطالبات در انتظار تسویه
                    </span>

                    @if($overdueInvoicesCount > 0)
                        <a href="{{ route('reseller.invoices.index', ['status' => 'overdue']) }}"
                           class="inline-flex items-center px-2.5 py-0.5 rounded-xl text-[11px] font-bold whitespace-nowrap shrink-0 bg-rose-50 text-rose-700 border border-rose-200/80 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60 hover:bg-rose-100 dark:hover:bg-rose-950/70 transition-colors">
                            {{ reseller_fa_num($overdueInvoicesCount) }} معوق
                        </a>
                    @else
                        <x-ui.badge variant="neutral" class="shrink-0">جریان نقدینگی پایدار</x-ui.badge>
                    @endif
                </div>

                <div class="mt-1.5 flex items-baseline gap-1.5 min-w-0">
                    <span
                        class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight truncate">
                        {{ reseller_price($unpaidInvoicesTotal) }}
                    </span>
                </div>
            </div>

            <div
                class="relative z-10 mt-3 pt-3 border-t border-gray-100 dark:border-gray-700/50 flex items-center justify-between text-[11px] font-medium text-gray-400 dark:text-gray-500 gap-2">
                <span class="truncate">
                    {{ reseller_fa_num($unpaidInvoicesCount) }} فاکتور باز
                </span>
                <span class="truncate">
                    میانگین سامانه: {{ $arpu > 0 ? reseller_price($arpu) : '—' }}
                </span>
            </div>
        </div>

        {{-- Card 4: New Fleet Acquisition & Ecosystem --}}
        <div
            class="relative overflow-hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between">
            <div class="relative z-10">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-gray-400 dark:text-gray-400 truncate">
                        سامانه جدید (<span x-text="selectedPeriodLabel">{{ $selectedPeriodLabel }}</span>)
                    </span>

                    <x-ui.badge variant="neutral" class="shrink-0">{{ reseller_fa_num($subAccountsCount) }} مشتری</x-ui.badge>
                </div>

                <div class="mt-1.5 flex items-baseline gap-1.5">
                    <span class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight"
                          x-text="faNum(periodTenantsCreated)">
                        {{ reseller_fa_num($periodTenantsCreated) }}
                    </span>
                    <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500">سامانه مستقر شده</span>
                </div>
            </div>

            <div
                class="relative z-10 mt-3 pt-3 border-t border-gray-100 dark:border-gray-700/50 flex items-center justify-between text-[11px] font-medium text-gray-400 dark:text-gray-500 gap-2">
                <span class="truncate">
                    {{ reseller_fa_num($activePackagesCount) }} پکیج فعال آماده فروش
                </span>
                <span class="truncate">
                    {{ reseller_fa_num($activeOrdersCount) }} سفارش جاری
                </span>
            </div>
        </div>
    </div>
</section>
