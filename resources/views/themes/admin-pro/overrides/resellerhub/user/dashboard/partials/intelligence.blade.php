<div class="space-y-6 sm:space-y-8" x-data="{ quotaTab: 'features' }">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300! lg:[&_.leading-snug]:min-h-[2lh] [&>*]:relative [&>*]:items-stretch! [&>*>div:last-child]:absolute! [&>*>div:last-child]:top-4 [&>*>div:last-child]:left-4 sm:[&>*>div:last-child]:top-5 sm:[&>*>div:last-child]:left-5 [&>*>div:last-child]:size-8! [&>*>div:last-child]:rounded-xl! [&>*>div:last-child_svg]:size-4! max-sm:[&>*>div:first-child]:gap-5! [&>*>div:first-child]:w-full! [&>*>div:first-child]:content-between! max-sm:[&>*]:flex-row! max-sm:[&>*]:justify-between! max-sm:[&>*]:text-start! [&>*>div:first-child]:flex! [&>*>div:first-child]:flex-row! [&>*>div:first-child]:flex-wrap! [&>*>div:first-child]:items-baseline! [&>*>div:first-child]:justify-between! [&>*>div:first-child]:gap-x-3! [&_.leading-snug]:basis-full! [&_.leading-snug]:order-0! [&_.leading-snug]:mt-0! [&>*>div>div]:justify-start! [&>*>div>div]:order-1! [&>*>div:first-child>span:last-child]:order-2! [&>*>div:first-child>span:last-child]:mt-1.5! [&>*>div:first-child>span:last-child]:ms-auto! max-sm:[&>*>div:first-child]:flex-1! max-sm:[&>*>div:first-child]:w-auto!">
        <x-ui.kpi-card label="تراکم قابلیت‌های تجاری در سامانه‌ها"
                       :value="reseller_fa_num(number_format($avgFeaturesPerTenant, 1))"
                       unit="قابلیت / سامانه"
                       :subtitle="'مجموع ' . reseller_fa_num($totalFeaturesActiveCount) . ' قابلیت فعال تخصصی'">
            <x-slot:icon><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg></x-slot:icon>
        </x-ui.kpi-card>

        {{-- KPI 2: Leading Commercial Package --}}
        @php
            $topPkgColor = $topCommercialPackage ? ($topCommercialPackage['color'] ?? '#f59e0b') : '#f59e0b';
        @endphp
        {{-- Same markup as x-ui.kpi-card; hand-built to keep the tooltip on the package name --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 flex items-center justify-between gap-3 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-bold text-gray-400 dark:text-gray-400 block leading-snug">پکیج تجاری برتر بازار</span>
                <div class="mt-1.5 flex flex-wrap items-baseline gap-1.5 min-w-0">
                    <p class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white leading-tight truncate"
                       title="{{ $topCommercialPackage ? $topCommercialPackage['name'] : '—' }}">
                        {{ $topCommercialPackage ? $topCommercialPackage['name'] : '—' }}
                    </p>
                </div>
                <span class="mt-1 block text-[11px] text-gray-400 dark:text-gray-500 truncate">
                    {{ reseller_fa_num(number_format($topCommercialPackage ? $topCommercialPackage['ratio'] : 0, 1)) }}٪ سهم تقاضای تجاری
                </span>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        {{-- KPI 3: Fleet Vitality Rate --}}
        {{-- Same markup as x-ui.kpi-card; hand-built to keep the emerald unit colour --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 flex items-center justify-between gap-3 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5">
            <div class="min-w-0 flex-1">
                <span class="text-xs font-bold text-gray-400 dark:text-gray-400 block leading-snug">شاخص سلامت و پایداری</span>
                <div class="mt-1.5 flex flex-wrap items-baseline gap-1.5">
                    <p class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tabular-nums leading-tight">
                        {{ reseller_fa_num(number_format($activeRatio, 1)) }}٪
                    </p>
                    <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">فعال و عملیاتی</span>
                </div>
                <span class="mt-1 block text-[11px] text-gray-400 dark:text-gray-500 truncate">
                    {{ reseller_fa_num($activeTenants) }} از {{ reseller_fa_num($totalTenants) }} سامانه فعال
                </span>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 shadow-2xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </div>

        {{-- KPI 4: Fleet Maturity & Average Age --}}
        <x-ui.kpi-card label="میانگین سابقه مشترکین"
                       :value="reseller_fa_num($avgFleetAgeDays)"
                       unit="روز استقرار"
                       :subtitle="'حدود ' . reseller_fa_num(number_format($avgFleetAgeMonths, 1)) . ' ماه میانگین عمر مفید'">
            <x-slot:icon><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
        </x-ui.kpi-card>

    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div
            class="lg:col-span-7 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between transition-all duration-200 hover:shadow-md">
            <div
                class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2.5">
                        <div
                        class="text-indigo-500 dark:text-indigo-400 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                            </svg>
                        </div>
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                            x-text="quotaTab === 'features' ? 'ضریب نفوذ قابلیت‌ها' : 'گزارش سهمیه و مصرف'">
                            تحلیل ضریب نفوذ قابلیت‌های تجاری
                        </h2>
                        <x-ui.info-tip title-expr="quotaTab === 'features' ? 'ضریب نفوذ قابلیت‌های تجاری' : 'گزارش سهمیه و مصرف'"
                                       text-expr="quotaTab === 'features' ? 'سنجش میزان بهره‌مندی مشترکین از ویژگی‌های تجاری و امکانات ارزش افزوده' : 'تفکیک سامانه‌ها بر اساس محدودیت سهمیه مصرفی در برابر لایسنس نامحدود'"/>
                    </div>
                </div>
                <div class="flex items-center gap-2 ms-auto sm:hidden">
                    <x-ui.kebab-menu class="sm:hidden" label="عملیات سامانه‌ها" size="sm">
                        <x-portal.dropdown-item icon="M4 6h16M4 12h16M4 18h16" :href="route('reseller.tenants.index')">مشاهده لیست سامانه‌ها</x-portal.dropdown-item>
                    </x-ui.kebab-menu>
                </div>
                <x-ui.segmented-button model="quotaTab"
                                       :options="['features' => 'قابلیت‌های تجاری', 'limits' => 'سقف‌ها و سهمیه‌ها']"
                                       x-on:change="switchCapabilitiesView($event.detail)" />
            </div>
            <div class="p-5 sm:p-6 flex-1 flex flex-col justify-center">
                <div class="relative h-64 sm:h-72 w-full">
                    <canvas id="resellerCapabilitiesChart" aria-label="نمودار تحلیل قابلیت‌ها و سقف‌ها"
                            role="img"></canvas>
                </div>
                <div x-show="quotaTab === 'features'" x-data="{ more: false }" class="mt-6 w-full grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($featuresStats as $f)
                        @php $legendExtra = $loop->index >= 6; @endphp
                        <div @if($legendExtra) x-show="more" x-collapse @endif
                            class="flex flex-wrap items-center justify-between gap-x-2 gap-y-2 text-xs font-bold p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100/80 dark:border-gray-800/60">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                      style="background-color: {{ $f['color'] }};"></span>
                                <span class="text-gray-700 dark:text-gray-300 min-w-0 break-words"
                                      title="{{ $f['name'] }}">{{ $f['name'] }}</span>
                            </div>
                            <div class="flex items-center gap-2 shrink-0 whitespace-nowrap ms-auto">
                                <span class="text-gray-900 dark:text-white tabular-nums font-black">{{ reseller_fa_num($f['count']) }} سامانه</span>
                                <span
                                    class="font-bold tabular-nums text-xs {{ $f['count'] > 0 ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-400' }}">({{ reseller_fa_num(number_format($f['ratio'], 1)) }}٪)</span>
                            </div>
                        </div>
                    @endforeach
                    @if($featuresStats->count() > 6)
                        <button type="button" @click="more = !more" :aria-expanded="more.toString()"
                                class="sm:col-span-2 w-full inline-flex items-center justify-center gap-1.5 py-2 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors cursor-pointer">
                            <span x-text="more ? 'نمایش کمتر' : 'نمایش بیشتر ({{ reseller_fa_num($featuresStats->count() - 6) }})'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="more && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    @endif
                </div>
                <div x-show="quotaTab === 'limits'" x-cloak x-data="{ more: false }" class="mt-6 w-full grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    @foreach($limitsStats as $l)
                        @php $legendExtra = $loop->index >= 6; @endphp
                        <div @if($legendExtra) x-show="more" x-collapse @endif
                            class="p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100/80 dark:border-gray-800/60 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 text-xs font-bold">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                          style="background-color: {{ $l['color'] }};"></span>
                                    <span class="text-gray-700 dark:text-gray-300 min-w-0 break-words"
                                          title="{{ $l['name'] }}">{{ $l['name'] }}</span>
                                </div>
                                <span
                                    class="text-emerald-600 dark:text-emerald-400 tabular-nums font-black text-xs shrink-0 whitespace-nowrap">
                                    {{ reseller_fa_num(number_format($l['limitedRatio'], 1)) }}٪ دارای سقف
                                </span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-gray-400 font-medium pt-0.5">
                                <span>{{ reseller_fa_num($l['limitedCount']) }} سامانه محدود</span>
                                <span>{{ reseller_fa_num($l['unlimitedCount']) }} سامانه نامحدود</span>
                            </div>
                        </div>
                    @endforeach
                    @if($limitsStats->count() > 6)
                        <button type="button" @click="more = !more" :aria-expanded="more.toString()"
                                class="sm:col-span-2 w-full inline-flex items-center justify-center gap-1.5 py-2 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors cursor-pointer">
                            <span x-text="more ? 'نمایش کمتر' : 'نمایش بیشتر ({{ reseller_fa_num($limitsStats->count() - 6) }})'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="more && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    @endif
                </div>
            </div>
            <div
                class="px-5 sm:px-6 py-3.5 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 rounded-b-2xl flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
                <span class="text-gray-500 dark:text-gray-400">
                    <strong class="text-indigo-600 dark:text-indigo-400 font-black tabular-nums">
                        {{ reseller_fa_num(number_format($avgFeaturesPerTenant, 1)) }} قابلیت
                    </strong>
                    میانگین هر سامانه
                </span>
                <a href="{{ route('reseller.tenants.index') }}" class="max-sm:hidden inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 text-xs font-bold transition-colors shrink-0 whitespace-nowrap cursor-pointer">
                    <span>مشاهده لیست سامانه‌ها</span>
                    <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
        <div
            class="lg:col-span-5 bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between transition-all duration-200 hover:shadow-md">
            <div
                class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex items-center gap-2.5">
                        <div
                        class="text-indigo-500 dark:text-indigo-400 flex items-center justify-center shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/>
                            </svg>
                        </div>
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                            سهم بازار پکیج‌ها
                        </h2>
                        <x-ui.info-tip title="سهم بازار پکیج‌ها" text="ترکیب پکیج های فعال در سامانه‌های کاربران زیرمجموعه"/>
                    </div>
                </div>
                <a href="{{ route('reseller.packages.index') }}" class="max-sm:hidden ms-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/50 dark:hover:bg-purple-950/80 text-purple-700 dark:text-purple-300 text-xs font-bold transition-colors shrink-0 whitespace-nowrap cursor-pointer">
                    <span>مدیریت پکیج ها</span>
                    <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
                <x-ui.kebab-menu class="sm:hidden ms-auto" label="عملیات پکیج‌ها" size="sm">
                    <x-portal.dropdown-item icon="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" :href="route('reseller.packages.index')">مدیریت پکیج ها</x-portal.dropdown-item>
                </x-ui.kebab-menu>
            </div>
            <div class="p-5 sm:p-6 flex-1 flex flex-col items-center justify-center">
                @if($packageDistribution->isNotEmpty())
                    <div class="relative h-48 sm:h-52 w-full flex items-center justify-center">
                        <canvas class="relative z-10" id="resellerPackagesChart" aria-label="نمودار سهم پکیج‌ها" role="img"></canvas>
                        <div
                            class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none text-center">
                            <span class="text-2xl font-black text-gray-900 dark:text-white tabular-nums">
                                {{ reseller_fa_num($totalTenants) }}
                            </span>
                            <span class="text-xs font-bold text-gray-400">کل لایسنس‌ها</span>
                        </div>
                    </div>
                    <div class="mt-6 w-full space-y-2" x-data="{ more: false }">
                        @foreach($packageDistribution as $pkg)
                        @php $legendExtra = $loop->index >= 6; @endphp
                            <div @if($legendExtra) x-show="more" x-collapse @endif
                                class="flex flex-wrap items-center justify-between gap-x-2 gap-y-2 text-xs font-bold p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100/80 dark:border-gray-800/60">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                          style="background-color: {{ $pkg['color'] }};"></span>
                                    <span class="text-gray-700 dark:text-gray-300 min-w-0 break-words"
                                          title="{{ $pkg['name'] }}">
                                        {{ $pkg['name'] }}
                                    </span>
                                </div>
                                <div class="text-end shrink-0 whitespace-nowrap ms-auto">
                                    <span class="text-gray-900 dark:text-white tabular-nums font-black">
                                        {{ reseller_fa_num($pkg['count']) }} سامانه
                                    </span>
                                    <span class="font-bold text-xs ms-1 tabular-nums"
                                          style="color: {{ $pkg['color'] }};">({{ reseller_fa_num(number_format($pkg['ratio'], 1)) }}٪)</span>
                                </div>
                            </div>
                        @endforeach
                    @if($packageDistribution->count() > 6)
                        <button type="button" @click="more = !more" :aria-expanded="more.toString()"
                                class="sm:col-span-2 w-full inline-flex items-center justify-center gap-1.5 py-2 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors cursor-pointer">
                            <span x-text="more ? 'نمایش کمتر' : 'نمایش بیشتر ({{ reseller_fa_num($packageDistribution->count() - 6) }})'"></span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="more && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    @endif
                    </div>
                @else
                    <x-ui.empty-state class="w-full" title="پکیجی برای سامانه‌ها تعریف نشده است" :description="null">
                        <x-slot:icon>
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                            </svg>
                        </x-slot:icon>
                    </x-ui.empty-state>
                @endif
            </div>
            <div
                class="px-5 sm:px-6 py-3.5 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 rounded-b-2xl flex flex-wrap items-center justify-between gap-2 text-xs font-bold">
                <span class="text-gray-500 dark:text-gray-400">
                    <strong class="text-gray-900 dark:text-white tabular-nums font-black">{{ reseller_fa_num($packagesCount) }}</strong> پکیج تعریف‌شده
                </span>
            </div>
        </div>
    </div>

    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between transition-all duration-200 hover:shadow-md">
        <div
            class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2.5">
                    <span
                        class="text-teal-600 dark:text-teal-400 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </span>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                         طول عمر سامانه‌ها
                    </h2>
                </div>
            </div>
        </div>

        <div class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7">
                <div class="relative h-60 sm:h-64 w-full">
                    <canvas id="resellerRetentionChart" aria-label="نمودار طول عمر سامانه" role="img"></canvas>
                </div>
            </div>
            <div class="lg:col-span-5 space-y-3">
                <div class="space-y-2">
                    @foreach($retentionCohorts as $key => $cohort)
                        <div
                            class="p-3 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100/80 dark:border-gray-800/60 flex items-center justify-between">
                            <div class="flex items-start gap-1.5">
                                <span class="mt-0.5 w-3 h-3 rounded-full shrink-0"
                                      style="background-color: {{ $cohort['color'] }};"></span>
                                <div>
                                    <div
                                        class="text-xs font-black text-gray-900 dark:text-white">{{ $cohort['label'] }}</div>
                                    <div class="text-xs text-gray-400 font-medium mt-2">{{ $cohort['sublabel'] }}</div>
                                </div>
                            </div>
                            <div class="text-end">
                                <span class="text-xs font-black text-gray-900 dark:text-white tabular-nums">
                                    {{ reseller_fa_num($cohort['count']) }} سامانه
                                </span>
                                <div class="mt-1 text-xs font-bold text-teal-600 dark:text-teal-400 tabular-nums">
                                    {{ reseller_fa_num(number_format($cohort['ratio'], 1)) }}٪
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                {{-- Smart analysis: revealed on demand (short "analysing" beat, then the text types in word by word; instant with reduced motion) --}}
                <div x-data="smartInsight()">
                    <button type="button" x-show="state !== 'done'" @click="run()" :disabled="state === 'loading'" :aria-busy="(state === 'loading').toString()"
                            class="group relative w-full overflow-hidden p-[1.5px] rounded-2xl bg-indigo-600 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/30 hover:shadow-lg hover:shadow-indigo-500/40 transition-all active:scale-[.98] disabled:cursor-wait cursor-pointer">
                        {{-- neon edge: a conic light spins behind the 1.5px rim of the inner face --}}
                        <span aria-hidden="true" class="absolute left-1/2 top-1/2 w-[250%] aspect-square -translate-x-1/2 -translate-y-1/2 bg-[conic-gradient(from_0deg,transparent_0_65%,#c7d2fe_82%,#ffffff_88%,#c7d2fe_92%,transparent_100%)] animate-[spin_3s_linear_infinite] motion-reduce:animate-none"></span>
                        <span class="relative z-10 flex items-center justify-center gap-2 px-4 py-3 rounded-[calc(1rem-1.5px)] bg-indigo-600 group-hover:bg-indigo-700 transition-colors">
                        <svg x-show="state === 'idle'" class="w-4 h-4 shrink-0 transition-transform group-hover:scale-110" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2L4.09 12.96a.5.5 0 00.39.81H11l-1 8.23 8.91-10.96a.5.5 0 00-.39-.81H12l1-8.23z"/></svg>
                        <svg x-show="state === 'loading'" x-cloak class="w-4 h-4 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        <span x-text="state === 'loading' ? 'در حال تحلیل سامانه شما…' : 'تحلیل هوشمند'">تحلیل هوشمند</span>
                        </span>
                    </button>
                    <template x-ref="full"><span>
                        @if(($retentionCohorts['new']['ratio'] ?? 0) > 50)
                            شبکه مشترکین شما در فاز <strong class="text-indigo-600 dark:text-indigo-400 font-bold">رشد
                                شتابان و ورود کاربران جدید</strong> قرار دارد. اولویت کلیدی، توانمندسازی مشترکین نوپا در
                            ۳۰ روز نخست جهت افزایش ضریب تمدید است.
                        @else
                            توزیع سابقه مشترکین در وضعیت پایداری قرار دارد. تمرکز بر ارتقای ماژول‌ها و فروش مکمل
                            به مشترکین قدیمی توصیه می‌شود.
                        @endif
                    </span></template>
                    <div x-show="state === 'done'" x-cloak x-collapse
                         class="p-4 rounded-2xl bg-indigo-50/60 dark:bg-indigo-950/30 border border-indigo-100/80 dark:border-indigo-900/40 space-y-1.5">
                        <div class="flex items-center gap-2 text-indigo-700 dark:text-indigo-300 font-black text-xs">
                            <svg class="w-4 h-4 shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2L4.09 12.96a.5.5 0 00.39.81H11l-1 8.23 8.91-10.96a.5.5 0 00-.39-.81H12l1-8.23z"/></svg>
                            <span>تحلیل هوشمند</span>
                            <span class="ms-auto text-[11px] font-medium text-gray-400 tabular-nums">بر اساس {{ reseller_fa_num(collect($retentionCohorts)->sum('count')) }} سامانه</span>
                        </div>
                        <p x-ref="out" aria-live="polite" class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed min-h-[2lh]"></p>
                    </div>
                </div>
            </div>

        </div>
        <div
            class="px-5 sm:px-6 py-3.5 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 rounded-b-2xl flex flex-wrap items-center justify-between max-sm:justify-center max-sm:text-center gap-2 text-xs font-bold">
            <span class="text-gray-500 dark:text-gray-400">
                شاخص ماندگاری ۳ ماهه نخست:
                <strong class="text-teal-600 dark:text-teal-400 tabular-nums font-black">
                    {{ reseller_fa_num(number_format((($retentionCohorts['new']['ratio'] ?? 0) + ($retentionCohorts['onboarding']['ratio'] ?? 0)), 1)) }}٪
                </strong>
            </span>
            <span class="text-gray-400 text-xs">به‌روزرسانی همگام با پایگاه داده</span>
        </div>
    </div>

</div>

@once
    <script>
        function smartInsight() {
            return {
                state: 'idle',
                run() {
                    if (this.state !== 'idle') return;
                    const html = this.$refs.full.innerHTML;
                    const words = this.$refs.full.content.textContent.trim().split(/\s+/);
                    const out = this.$refs.out;
                    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) { out.innerHTML = html; this.state = 'done'; return; }
                    this.state = 'loading';
                    setTimeout(() => {
                        this.state = 'done';
                        let i = 0;
                        const tick = setInterval(() => {
                            out.textContent = words.slice(0, ++i).join(' ');
                            if (i >= words.length) { clearInterval(tick); out.innerHTML = html; } // restore the bold phrase once fully typed
                        }, 45);
                    }, 1400);
                },
            };
        }
    </script>
@endonce
