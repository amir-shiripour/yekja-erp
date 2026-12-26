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
         class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8 relative">

        @include('resellerhub::partials.toast')

        {{-- Header (admin-pro hero box) --}}
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-6">
                <div class="flex items-center gap-2 min-w-0">
                    <span
                        class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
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
                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap ms-auto">
                    <x-ui.filter-trigger target="tenants-filter" :active-count="$tenantsActiveFilters" />

                    @include('resellerhub::partials.quick-access')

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

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-4 [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300! max-sm:[&>*>div:last-child]:w-9! max-sm:[&>*>div:last-child]:h-9! max-sm:[&>*>div:last-child]:rounded-xl! max-sm:[&>*]:flex-row-reverse! max-sm:[&>*]:justify-end! max-sm:*:p-3! max-sm:*:gap-2!  max-sm:[&>*]:text-start! max-sm:[&_.leading-snug]:order-0! max-sm:[&_.leading-snug]:mt-0! max-sm:[&>*>div>div]:justify-start! max-sm:[&>*>div>div]:mt-1! max-sm:[&>*>div:first-child]:flex-1! max-sm:[&>*>div:first-child]:w-auto!">
            <x-ui.kpi-card label="همه سامانه‌ها" :value="reseller_fa_num($totalTenants ?? 0)">
                <x-slot:icon><svg class="w-4 h-4 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="کاربران" variant="purple" :value="reseller_fa_num($totalSubAccounts ?? 0)">
                <x-slot:icon><svg class="w-4 h-4 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="سامانه‌های فعال" variant="emerald" :value="reseller_fa_num($activeTenants ?? 0)">
                <x-slot:icon><svg class="w-4 h-4 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="مسدود یا منقضی" variant="rose" :value="reseller_fa_num(($suspendedTenants ?? 0) + ($expiredTenants ?? 0))">
                <x-slot:icon><svg class="w-4 h-4 md:w-6 md:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg></x-slot:icon>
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
        @include('resellerhub::partials.prevent-double-submit')

        {{-- Scripts --}}
        <x-ui.chart-setup />
        @include('resellerhub::user.dashboard.partials.scripts')
    </div>
@endsection
