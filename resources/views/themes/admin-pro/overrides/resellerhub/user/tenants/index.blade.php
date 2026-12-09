@extends('layouts.user')

@section('title', 'مدیریت سامانه‌ها و کاربران')

@section('content')
    @php
        $tenantsActiveFilters = count(array_filter(request()->only(['search', 'status', 'kyc_level', 'sort_by']), fn($v, $k) => $v !== null && $v !== '' && !($k === 'sort_by' && $v === 'latest'), ARRAY_FILTER_USE_BOTH));
    @endphp
    <div x-data="resellerDashboard({
            activeTab: 'fleet',
            hubTab: '{{ request()->input('tab', $activeTab ?? 'tenants') }}',
            selectedPeriod: '6m',
            chartLabels: [],
            tenantsData: [],
            revenueData: [],
            metrics: {},
            routes: {
                metrics: '{{ route('reseller.dashboard') }}',
                quickSubAccount: '{{ route('reseller.sub-accounts.quick-store') }}'
            }
         })"
         class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8 relative">

        @include('resellerhub::partials.toast')

        {{-- Header (admin-pro hero box) --}}
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-6">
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
                            مدیریت سامانه‌ها و کاربران
                        </h1>
                    </div>
                </div>

                {{-- Action Bar: icon-only on mobile, labelled from sm up --}}
                <div class="flex items-center justify-end sm:justify-end gap-2 shrink-0 flex-wrap">
                    <x-ui.filter-trigger target="tenants-filter" :active-count="$tenantsActiveFilters" />

                    @include('resellerhub::partials.quick-access')

                    <a href="{{ route('reseller.dashboard') }}"
                       title="پیشخوان" aria-label="پیشخوان"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700/60 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                        </svg>
                        <span class="hidden sm:inline">پیشخوان</span>
                    </a>

                    @can('resellerhub.sub-accounts.create')
                        <a href="{{ route('reseller.sub-accounts.create') }}"
                           title="کاربر جدید" aria-label="کاربر جدید"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-100/80 dark:bg-emerald-950/50 dark:hover:bg-emerald-900/60 border border-emerald-200/80 dark:border-emerald-800 text-emerald-700 dark:text-emerald-300 text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                            </svg>
                            <span class="hidden sm:inline">کاربر جدید</span>
                        </a>
                    @endcan

                    @can('resellerhub.tenants.create')
                        <a href="{{ route('reseller.tenants.create') }}"
                           title="ساخت سامانه جدید" aria-label="ساخت سامانه جدید"
                           class="group inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0 transition-transform group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">ساخت سامانه جدید</span>
                        </a>
                    @endcan
                </div>
            </div>
        </header>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
            <x-ui.kpi-card label="همه سامانه‌ها" :value="reseller_fa_num($totalTenants ?? 0)">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="کاربران" variant="purple" :value="reseller_fa_num($totalSubAccounts ?? 0)">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="سامانه‌های فعال" variant="emerald" :value="reseller_fa_num($activeTenants ?? 0)">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="مسدود یا منقضی" variant="rose" :value="reseller_fa_num(($suspendedTenants ?? 0) + ($expiredTenants ?? 0))">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Unified CRMs & Clients Table --}}
        <div id="unified-tenants-panel" class="space-y-6 sm:space-y-8">
            @include('resellerhub::user.dashboard.partials.tenants-table')
        </div>

        {{-- Modal Partials --}}
        @include('resellerhub::partials.suspend-modal')
        @include('resellerhub::partials.renew-modal')
        @include('resellerhub::partials.tenant-delete-modal')
        @include('resellerhub::partials.subaccount-delete-modal')

        {{-- Scripts --}}
        @include('resellerhub::user.dashboard.partials.scripts')
    </div>
@endsection
