@php
    use App\Tenancy\TenantManager;

    $shortcuts = [
        [
            'color' => 'indigo',
            'url' => route('reseller.tenants.create'),
            'title' => 'ساخت سامانه جدید',
            'desc' => 'راه‌اندازی آنی و تحویل سامانه اختصاصی به مشتری',
            'badge' => null,
            'hover_border' => 'hover:border-indigo-400 dark:hover:border-indigo-500 hover:shadow-indigo-500/10',
            'hover_text' => 'group-hover:text-indigo-600 dark:group-hover:text-indigo-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>',
        ],
        [
            'color' => 'teal',
            'url' => route('reseller.sub-accounts.index'),
            'title' => 'کاربران زیرمجموعه',
            'desc' => 'مدیریت اشخاص، کسب‌وکارها و کاربران',
            'badge' => reseller_fa_num($subAccountsCount) . ' حساب',
            'hover_border' => 'hover:border-teal-400 dark:hover:border-teal-500 hover:shadow-teal-500/10',
            'hover_text' => 'group-hover:text-teal-600 dark:group-hover:text-teal-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M23 21v-2a4 4 0 00-3-3.87"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 3.13a4 4 0 010 7.75"/>',
        ],
        [
            'color' => 'violet',
            'url' => route('reseller.packages.index'),
            'title' => ' پکیج‌ ها',
            'desc' => 'بسته‌بندی امکانات و طرح‌های اشتراک دوره‌ای',
            'badge' => reseller_fa_num($activePackagesCount) . ' فعال',
            'hover_border' => 'hover:border-violet-400 dark:hover:border-violet-500 hover:shadow-violet-500/10',
            'hover_text' => 'group-hover:text-violet-600 dark:group-hover:text-violet-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
        ],
        [
            'color' => 'rose',
            'url' => route('reseller.invoices.index'),
            'title' => 'فاکتورها و مالی',
            'desc' => 'صدور، پیگیری مطالبات و تسویه بانکی',
            'badge' => $unpaidInvoicesCount > 0 ? (reseller_fa_num($unpaidInvoicesCount) . ' باز') : null,
            'hover_border' => 'hover:border-rose-400 dark:hover:border-rose-500 hover:shadow-rose-500/10',
            'hover_text' => 'group-hover:text-rose-600 dark:group-hover:text-rose-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16a2 2 0 002 2h10a2 2 0 002-2zM7.5 8.5h.01m.99 5.5h.01"/>',
        ],
        [
            'color' => 'sky',
            'url' => route('reseller.orders.index'),
            'title' => 'سفارشات سامانه‌ها',
            'desc' => 'رهگیری و تمدید سفارش‌ها',
            'badge' => $activeOrdersCount > 0 ? (reseller_fa_num($activeOrdersCount) . ' جاری') : null,
            'hover_border' => 'hover:border-sky-400 dark:hover:border-sky-500 hover:shadow-sky-500/10',
            'hover_text' => 'group-hover:text-sky-600 dark:group-hover:text-sky-400',
            'icon' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/>',
        ],
        [
            'color' => 'amber',
            'url' => route('reseller.pricings.index'),
            'title' => 'تعرفه‌گذاری ماژول‌ها',
            'desc' => 'قیمت‌گذاری آیتمی و فعال‌سازی قابلیت‌ها',
            'badge' => null,
            'hover_border' => 'hover:border-amber-400 dark:hover:border-amber-500 hover:shadow-amber-500/10',
            'hover_text' => 'group-hover:text-amber-600 dark:group-hover:text-amber-400',
            'icon' => '<line x1="12" y1="1" x2="12" y2="23"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>',
        ],
        [
            'color' => 'fuchsia',
            'url' => route('reseller.settings.index'),
            'title' => ' تنظیمات',
            'desc' => 'پیکربندی اختصاصی لوگو و درگاه',
            'badge' => 'تنظیمات',
            'hover_border' => 'hover:border-fuchsia-400 dark:hover:border-fuchsia-500 hover:shadow-fuchsia-500/10',
            'hover_text' => 'group-hover:text-fuchsia-600 dark:group-hover:text-fuchsia-400',
            'icon' => '<circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>',
        ],
    ];

    $isSuperAdmin = $isSuperAdmin ?? (auth()->user() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super-admin'));
    if ($isSuperAdmin) {
        $shortcuts[] = [
            'color' => 'cyan',
            'url' => route('reseller.tenants.export'),
            'title' => 'استخراج دیتابیس',
            'desc' => 'تهیه نسخه پشتیبان SQL و JSON از دیتابیس مشتریان',
            'badge' => 'SQL + JSON',
            'hover_border' => 'hover:border-cyan-400 dark:hover:border-cyan-500 hover:shadow-cyan-500/10',
            'hover_text' => 'group-hover:text-cyan-600 dark:group-hover:text-cyan-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>',
        ];
    }

    // Quick-access dropdown (same component as /user/clients) built from the former shortcuts section
    $quickAccessVariants = ['indigo' => 'indigo', 'teal' => 'emerald', 'violet' => 'purple', 'rose' => 'rose', 'sky' => 'sky', 'amber' => 'amber', 'fuchsia' => 'purple', 'cyan' => 'sky'];
    $quickAccessGroups = [[
        'title' => 'دسترسی سریع و کنسول ابزارهای نمایندگی',
        'items' => array_map(fn ($item) => [
            'label' => trim($item['title']),
            'description' => $item['desc'],
            'href' => $item['url'],
            'variant' => $quickAccessVariants[$item['color']] ?? 'slate',
            'badge' => $item['badge'],
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">' . $item['icon'] . '</svg>',
        ], $shortcuts),
    ]];
@endphp

@extends('layouts.user')

@section('title', 'مرکز نمایندگی فروش')

@section('content')

    @include('resellerhub::user.dashboard.partials.scripts')

    <div
        x-data="resellerDashboard({
            activeTenants: {{ (int)$activeTenants }},
            suspendedTenants: {{ (int)$suspendedTenants }},
            totalTenants: {{ (int)$totalTenants }},
            expiredTenants: {{ (int)$expiredTenants }},
            selectedPeriod: '{{ $selectedPeriod }}',
            selectedPeriodLabel: '{{ $selectedPeriodLabel }}',
            periodRevenue: {{ (int)$periodRevenue }},
            periodRevenueFormatted: '{{ reseller_price($periodRevenue) }}',
            periodTenantsCreated: {{ (int)$periodTenantsCreated }},
            revenueGrowthPercent: {{ $revenueGrowthPercent !== null ? $revenueGrowthPercent : 'null' }},
            tenantsGrowthPercent: {{ $tenantsGrowthPercent !== null ? $tenantsGrowthPercent : 'null' }},
            todayJalali: '{{ reseller_format_jalali(now(), 'Y/m/d', false) }}',
            currencyLabel: '{{ $currencyLabel }}',
            dashboardUrl: '{{ route('reseller.dashboard') }}'
        })"
        class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 md:pb-8 relative">

        @include('resellerhub::partials.toast')

        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all space-y-3 sm:space-y-4">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            مرکز مدیریت نمایندگی فروش
                        </h1>
                    </div>
                </div>

                {{-- Action Bar: Single Core Operational Action (CRM Creation) --}}
                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                    <x-ui.quick-access :groups="$quickAccessGroups" />

                    <a href="{{ route('reseller.tenants.create') }}"
                       title="ساخت سامانه جدید"
                       aria-label="ساخت سامانه جدید"
                       class="group inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0 transition-transform group-hover:rotate-90" fill="none"
                             stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">ساخت سامانه جدید</span>
                    </a>
                </div>
            </div>

            {{-- Focused Meta Ribbon: Only Jalali Date & Current Analytical Period --}}
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.badge variant="neutral" size="md">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        {{ reseller_fa_num(reseller_format_jalali(now(), 'l، d F Y')) }}
                    </span>
                </x-ui.badge>

                <x-ui.badge variant="indigo" size="md">
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>دوره تحلیلی:</span>
                        <span x-text="selectedPeriodLabel">{{ $selectedPeriodLabel }}</span>
                    </span>
                </x-ui.badge>
            </div>
        </header>

        @include('resellerhub::user.dashboard.partials.kpi-cards')

        <div class="space-y-3 pt-1">
            <div
                role="tablist" aria-label="بخش‌های داشبورد نماینده"
                class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-2.5 p-1.5 sm:p-2 bg-gray-100 dark:bg-gray-800/90 border border-gray-200/80 dark:border-gray-700/60 rounded-2xl shadow-xs">
                <button type="button" role="tab" id="tab-operations" aria-controls="tabpanel-operations"
                        :aria-selected="activeTab === 'operations' ? 'true' : 'false'"
                        @click="setTab('operations')"
                        :class="activeTab === 'operations' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/40 dark:hover:bg-gray-700/30'"
                        class="px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-2xl transition-all duration-200 flex items-center justify-between gap-2.5 text-start cursor-pointer group">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <span
                            class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                            :class="activeTab === 'operations' ? 'bg-rose-500 text-white shadow-xs shadow-rose-500/20' : 'bg-white dark:bg-gray-800 text-rose-600 dark:text-rose-400 border border-gray-200/60 dark:border-gray-700/60'">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-black tracking-tight truncate">مرکز عملیات و اقدام</div>
                            <div
                                class="text-xs text-gray-400 dark:text-gray-500 font-medium truncate hidden md:block">
                                سررسیدها و معوقات
                            </div>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-lg text-xs font-black tabular-nums shrink-0"
                          :class="activeTab === 'operations' ? 'bg-rose-50 dark:bg-rose-950/70 text-rose-700 dark:text-rose-300 border border-rose-200/60 dark:border-rose-800/40' : 'bg-gray-200/70 dark:bg-gray-800 text-gray-600 dark:text-gray-400'">
                        {{ reseller_fa_num($expiringSoonTenants + $unpaidInvoicesCount) }} اقدام
                    </span>
                </button>
                <button type="button" role="tab" id="tab-analytics" aria-controls="tabpanel-analytics"
                        :aria-selected="activeTab === 'analytics' ? 'true' : 'false'"
                        @click="setTab('analytics')"
                        :class="activeTab === 'analytics' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/40 dark:hover:bg-gray-700/30'"
                        class="px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-2xl transition-all duration-200 flex items-center justify-between gap-2.5 text-start cursor-pointer group">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <span
                            class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                            :class="activeTab === 'analytics' ? 'bg-indigo-500 text-white shadow-xs shadow-indigo-500/20' : 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 border border-gray-200/60 dark:border-gray-700/60'">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-black tracking-tight truncate">تحلیل‌های مالی و عملکرد
                            </div>
                            <div
                                class="text-xs text-gray-400 dark:text-gray-500 font-medium truncate hidden md:block">
                                روند درآمد و نقدینگی
                            </div>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-lg text-xs font-black tabular-nums shrink-0"
                          :class="activeTab === 'analytics' ? 'bg-indigo-50 dark:bg-indigo-950/70 text-indigo-700 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-800/40' : 'bg-gray-200/70 dark:bg-gray-800 text-gray-600 dark:text-gray-400'">
                        {{ reseller_fa_num($activeRatio) }}٪
                    </span>
                </button>
                <button type="button" role="tab" id="tab-intelligence" aria-controls="tabpanel-intelligence"
                        :aria-selected="activeTab === 'intelligence' ? 'true' : 'false'"
                        @click="setTab('intelligence')"
                        :class="activeTab === 'intelligence' ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-sm ring-1 ring-black/5 dark:ring-white/10' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white hover:bg-white/40 dark:hover:bg-gray-700/30'"
                        class="px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-2xl transition-all duration-200 flex items-center justify-between gap-2.5 text-start cursor-pointer group">
                    <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                        <span
                            class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl flex items-center justify-center shrink-0 transition-transform group-hover:scale-105"
                            :class="activeTab === 'intelligence' ? 'bg-amber-500 text-white shadow-xs shadow-amber-500/20' : 'bg-white dark:bg-gray-800 text-amber-600 dark:text-amber-400 border border-gray-200/60 dark:border-gray-700/60'">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-black tracking-tight truncate">تحلیل منابع و رفتار مشترکین
                            </div>
                            <div
                                class="text-xs text-gray-400 dark:text-gray-500 font-medium truncate hidden md:block">
                                سقف مصرف و روند استقرار
                            </div>
                        </div>
                    </div>
                    <span class="px-2 py-0.5 rounded-lg text-xs font-black tabular-nums shrink-0"
                          :class="activeTab === 'intelligence' ? 'bg-amber-50 dark:bg-amber-950/70 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/40' : 'bg-gray-200/70 dark:bg-gray-800 text-gray-600 dark:text-gray-400'">
                        {{ reseller_fa_num($totalTenants) }} سامانه
                    </span>
                </button>
            </div>
            <div role="tabpanel" id="tabpanel-operations" aria-labelledby="tab-operations"
                 x-show="activeTab === 'operations'"
                 x-transition:enter="transition-opacity duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-cloak
                 class="space-y-6 sm:space-y-8">

                @include('resellerhub::user.dashboard.partials.action-lists')
            </div>

            <div role="tabpanel" id="tabpanel-analytics" aria-labelledby="tab-analytics"
                 x-show="activeTab === 'analytics'"
                 x-transition:enter="transition-opacity duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-cloak
                 class="space-y-6 sm:space-y-8">

                @include('resellerhub::user.dashboard.partials.charts')
            </div>

            <div role="tabpanel" id="tabpanel-intelligence" aria-labelledby="tab-intelligence"
                 x-show="activeTab === 'intelligence'"
                 x-transition:enter="transition-opacity duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-cloak
                 class="space-y-6 sm:space-y-8">

                @include('resellerhub::user.dashboard.partials.intelligence')
            </div>

            {{-- Reusable Real-time Suspend/Unsuspend Confirmation Modal --}}
            @include('resellerhub::partials.suspend-modal')

            {{-- Reusable Real-time License Renewal Modal --}}
            @include('resellerhub::partials.renew-modal')
        </div>
@endsection
