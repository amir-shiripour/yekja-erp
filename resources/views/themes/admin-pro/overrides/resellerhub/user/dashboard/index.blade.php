@php
    use App\Tenancy\TenantManager;

    // Currency label always smaller than the number (shared by every dashboard partial)
    $money = fn ($v) => new \Illuminate\Support\HtmlString(
        '<span class="whitespace-nowrap"><span class="tabular-nums">' . e(reseller_fa_num(number_format((float) $v))) . '</span> <span class="text-[max(0.75em,9px)] font-medium opacity-75">' . e($currencyLabel) . '</span></span>'
    );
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
        class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8 relative">

        @include('resellerhub::partials.toast')

        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all space-y-3 sm:space-y-4">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2 min-w-0">
                    <span
                        class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">
                            مرکز مدیریت نمایندگی فروش
                        </h1>
                    </div>
                </div>

                {{-- Action Bar: Single Core Operational Action (CRM Creation) --}}
                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                    @include('resellerhub::partials.quick-access')
                </div>
            </div>

            {{-- Focused Meta Ribbon: Only Jalali Date & Current Analytical Period --}}
            <div class="flex flex-wrap items-center gap-2 max-sm:justify-end max-sm:[&>span]:text-[10px]! max-sm:[&>span]:px-2!">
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
                        <span x-text="selectedPeriodLabel">{{ $selectedPeriodLabel }}</span>
                    </span>
                </x-ui.badge>
            </div>
        </header>

        @include('resellerhub::user.dashboard.partials.kpi-cards')

        <div class="space-y-3 pt-1">
            @php
                $dashTabs = [
                    ['value' => 'operations', 'label' => 'مرکز عملیات و اقدام', 'badge' => reseller_fa_num($expiringSoonTenants + $unpaidInvoicesCount) . ' اقدام',
                     'icon' => '<svg class="w-4 h-4 text-rose-600 dark:text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>'],
                    ['value' => 'analytics', 'label' => 'تحلیل‌های مالی و عملکرد', 'badge' => reseller_fa_num($activeRatio) . '٪',
                     'icon' => '<svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>'],
                    ['value' => 'intelligence', 'label' => 'تحلیل منابع و رفتار مشترکین', 'badge' => reseller_fa_num($totalTenants) . ' سامانه',
                     'icon' => '<svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z"/></svg>'],
                ];
            @endphp
            <x-ui.segmented-button model="activeTab" :options="$dashTabs" size="lg" :full-width="true"
                                   x-on:change="setTab($event.detail)" aria-label="بخش‌های داشبورد نماینده"
                                   class="p-1.5! max-sm:flex-nowrap! max-sm:overflow-x-auto scrollbar-thin [&>button]:min-w-max max-sm:[&>button]:flex-none! max-sm:[&>button]:text-[11px]! max-sm:[&>button]:min-h-[34px]! max-sm:[&>button]:px-3! [&_span]:whitespace-nowrap!"/>
            <div role="tabpanel" id="tabpanel-operations" aria-label="مرکز عملیات و اقدام"
                 x-show="activeTab === 'operations'"
                 x-transition:enter="transition-opacity duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-cloak
                 class="space-y-6 sm:space-y-8">

                @include('resellerhub::user.dashboard.partials.action-lists')
            </div>

            <div role="tabpanel" id="tabpanel-analytics" aria-label="تحلیل‌های مالی و عملکرد"
                 x-show="activeTab === 'analytics'"
                 x-transition:enter="transition-opacity duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-cloak
                 class="space-y-6 sm:space-y-8">

                @include('resellerhub::user.dashboard.partials.charts')
            </div>

            <div role="tabpanel" id="tabpanel-intelligence" aria-label="تحلیل منابع و رفتار مشترکین"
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
    </div>

    @include('resellerhub::partials.prevent-double-submit')
@endsection
