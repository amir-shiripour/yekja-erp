@extends('layouts.user')

@section('title', 'بررسی درخواست‌های احراز هویت (KYC)')

@section('content')
<div x-data="{
        reasonModalOpen: false,
        approveModalOpen: false,
        approveUrl: '',
        approveName: '',
        openApproveModal(actionUrl, tenantName) {
            this.approveUrl = actionUrl;
            this.approveName = tenantName;
            this.approveModalOpen = true;
        },
        reasonMode: 'reject',
        reasonAction: '',
        reasonTenant: '',
        openReasonModal(mode, actionUrl, tenantName) {
            this.reasonMode = mode;
            this.reasonAction = actionUrl;
            this.reasonTenant = tenantName;
            this.reasonModalOpen = true;
        }
     }"
     class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8 relative">

    @include('resellerhub::partials.toast')

    @php
        $kycActiveFilters = count(array_filter([$search ?? '', $activeStatus ?? '', $activeTier ?? ''], fn($v) => $v !== null && $v !== ''));
        $kycStatusOptions = collect($statuses)->map(fn($st) => ['value' => $st->value, 'label' => $st->label()])->all();
        $kycTierOptions = collect($tiers)->map(fn($t) => ['value' => (string) $t->level, 'label' => $t->name])->all();
    @endphp

    {{-- Header (admin-pro hero box) --}}
    <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-x-6">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-wrap">
                <a href="{{ route('reseller.dashboard') }}" title="بازگشت به داشبورد" aria-label="بازگشت به داشبورد"
                   class="inline-flex items-center justify-center shrink-0 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </a>
                <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0 flex-wrap">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </span>
                <div class="min-w-0 flex-1">
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight break-words">بررسی احراز هویت مستاجران</h1>
                    <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-0.5">بررسی مدارک ارسالی، تایید ارتقای سطح یا ابطال دسترسی قابلیت‌های مالی</p>
                </div>
            </div>

            <div class="flex items-center justify-end self-end gap-2 shrink-0 flex-wrap">
                <x-ui.filter-trigger target="kyc-filter" :active-count="$kycActiveFilters" />

                @include('resellerhub::partials.quick-access')

                <a href="{{ route('reseller.settings.index', ['tab' => 'kyc']) }}"
                   title="تنظیمات مراحل KYC" aria-label="تنظیمات مراحل KYC"
                   class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <span class="hidden sm:inline">تنظیمات مراحل KYC</span>
                </a>
            </div>
        </div>
    </header>

    {{-- KPI cards --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 items-stretch">
        <x-ui.kpi-card label="کل درخواست‌ها" :value="reseller_fa_num($counts['total'] ?? 0)" variant="indigo">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>
        <x-ui.kpi-card label="در انتظار بررسی" :value="reseller_fa_num($counts['pending'] ?? 0)" variant="amber">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>
        <x-ui.kpi-card label="تایید شده" :value="reseller_fa_num($counts['approved'] ?? 0)" variant="emerald">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>
        <x-ui.kpi-card label="رد / ابطال شده" :value="reseller_fa_num($counts['rejected'] ?? 0)" variant="rose">
            <x-slot:icon>
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot:icon>
        </x-ui.kpi-card>
    </div>

    {{-- Filter Bar --}}
    <form method="GET" action="{{ route('reseller.kyc.index') }}" class="mb-8">
        <x-ui.filter-bar id="kyc-filter" title="فیلتر و جستجوی درخواست‌ها" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-2 lg:col-span-5">
                <div class="relative">
                    <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400 flex-wrap">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" name="search" value="{{ $search ?? '' }}"
                           placeholder="جستجو بر اساس نام سامانه، سابدامین، نام کاربر یا ایمیل..."
                           class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 ps-10 pe-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                </div>
            </div>
            <div class="sm:col-span-1 lg:col-span-3">
                <x-ui.select name="status" :options="$kycStatusOptions" :value="(string) ($activeStatus ?? '')"
                             placeholder="همه وضعیت‌ها" :searchable="false" :clearable="false" />
            </div>
            <div class="sm:col-span-1 lg:col-span-2">
                <x-ui.select name="tier" :options="$kycTierOptions" :value="(string) ($activeTier ?? '')"
                             placeholder="همه مراحل" :searchable="false" :clearable="false" />
            </div>
            <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2 flex-wrap">
                <button type="submit"
                        class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>اعمال فیلتر</span>
                </button>
                @if($activeStatus || $activeTier || ($search ?? ''))
                    <a href="{{ route('reseller.kyc.index') }}"
                       class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors cursor-pointer shrink-0"
                       title="حذف فیلترها" aria-label="حذف فیلترها">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </a>
                @endif
            </div>
        </x-ui.filter-bar>
    </form>

    {{-- Main Table Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
        @if($submissions->isEmpty())
            <div class="p-4 sm:p-6">
                <x-ui.empty-state title="درخواست احراز هویتی یافت نشد" description="درخواست‌های جدید مستاجران در این بخش برای بررسی نمایش داده می‌شوند." />
            </div>
        @else
            <div class="md:overflow-x-auto">
                {{-- below md: rows stack as cards (same markup, CSS only) --}}
                <table class="w-full text-right text-xs sm:text-sm max-md:block">
                    <thead class="max-md:hidden border-b border-gray-100 dark:border-gray-700/50 bg-gray-50/75 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400 text-xs">
                        <tr>
                            <th class="py-3.5 px-5 font-bold">سامانه / مستاجر</th>
                            <th class="py-3.5 px-4 font-bold">مرحله درخواستی</th>
                            <th class="py-3.5 px-4 font-bold">وضعیت</th>
                            <th class="py-3.5 px-4 font-bold">تاریخ ارسال</th>
                            <th class="py-3.5 px-5 font-bold text-left">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50 max-md:block max-md:divide-y-0 max-md:p-3 max-md:space-y-3">
                        @foreach($submissions as $sub)
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/60 transition-colors max-md:grid max-md:grid-cols-2 max-md:gap-x-3 max-md:gap-y-3 max-md:items-center max-md:p-4 max-md:rounded-2xl max-md:bg-gray-50/70 max-md:dark:bg-gray-900/40">
                                <td class="py-4 px-5 max-md:p-0 max-md:col-span-2">
                                    <div class="font-black text-gray-900 dark:text-white">
                                        @if($sub->tenant)
                                            <a href="{{ route('reseller.tenants.show', $sub->tenant_id) }}" class="hover:text-indigo-600 transition-colors">
                                                {{ $sub->tenant->name }}
                                            </a>
                                        @else
                                            —
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-gray-500 mt-0.5">
                                        {{ $sub->user?->name }} · سطح فعلی: <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $tierNameMap[(int)($sub->tenant?->kyc_level ?? 0)] ?? ('سطح ' . reseller_fa_num($sub->tenant?->kyc_level ?? 0)) }}</span>
                                    </div>
                                </td>
                                <td class="py-4 px-4 max-md:p-0 max-md:col-span-2 max-md:flex max-md:items-center max-md:justify-between max-md:gap-2">
                                    <span class="md:hidden text-[11px] font-bold text-gray-500 dark:text-gray-400">مرحله درخواستی</span>
                                    <span class="inline-flex whitespace-nowrap px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 text-xs font-black">
                                        {{ $tierNameMap[$sub->tier] ?? ('مرحله ' . reseller_fa_num($sub->tier)) }}
                                    </span>
                                </td>
                                <td class="py-4 px-4 max-md:p-0 max-md:col-span-2">
                                    @php
                                        $kycBadge = match($sub->statusEnum()) {
                                            \Modules\ResellerHub\App\Enums\KycSubmissionStatus::Pending => 'amber',
                                            \Modules\ResellerHub\App\Enums\KycSubmissionStatus::Approved => 'emerald',
                                            \Modules\ResellerHub\App\Enums\KycSubmissionStatus::Rejected => 'rose',
                                            default => 'gray',
                                        };
                                    @endphp
                                    <div class="max-md:flex max-md:items-center max-md:justify-between max-md:gap-2">
                                        <span class="md:hidden text-[11px] font-bold text-gray-500 dark:text-gray-400">وضعیت</span>
                                        <x-ui.badge :variant="$kycBadge" size="md" class="whitespace-nowrap">{{ $sub->statusEnum()->label() }}</x-ui.badge>
                                    </div>
                                    @if($sub->rejection_reason)
                                        <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-1 max-w-xs max-md:max-w-none max-md:text-left">{{ $sub->rejection_reason }}</p>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-xs text-gray-500 whitespace-nowrap max-md:p-0 max-md:col-span-2">
                                    {{ $formatJalali($sub->created_at, 'Y/m/d H:i') }}
                                </td>
                                <td class="py-4 px-5 text-left max-md:p-0 max-md:col-span-2 max-md:pt-3 max-md:border-t max-md:border-gray-200/70 max-md:dark:border-gray-700/50">
                                    <div class="inline-flex items-center gap-1.5 max-md:flex max-md:flex-wrap max-md:justify-end">
                                        <x-ui.action-button
                                            :href="route('reseller.kyc.show', $sub->id)"
                                            variant="indigo"
                                            size="sm"
                                            label="" aria-label="جزئیات">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </x-ui.action-button>

                                        @if($sub->isPending())
                                            <x-ui.action-button
                                                type="button"
                                                variant="emerald"
                                                size="sm"
                                                label="" aria-label="تایید"
                                                @click="openApproveModal('{{ route('reseller.kyc.approve', $sub->id) }}', {{ \Illuminate\Support\Js::from($sub->tenant?->name ?? '') }})">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            </x-ui.action-button>
                                            <x-ui.action-button
                                                type="button"
                                                variant="rose"
                                                size="sm"
                                                label="" aria-label="رد"
                                                @click="openReasonModal('reject', '{{ route('reseller.kyc.reject', $sub->id) }}', {{ \Illuminate\Support\Js::from($sub->tenant?->name ?? '') }})">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </x-ui.action-button>
                                        @elseif($sub->isApproved())
                                            <x-ui.action-button
                                                type="button"
                                                variant="amber"
                                                size="sm"
                                                label="" aria-label="ابطال"
                                                @click="openReasonModal('revoke', '{{ route('reseller.kyc.revoke', $sub->id) }}', {{ \Illuminate\Support\Js::from($sub->tenant?->name ?? '') }})">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                            </x-ui.action-button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if($submissions->hasPages())
            <div class="border-t border-gray-100 dark:border-gray-700/50">
                <x-ui.pagination :paginator="$submissions" />
            </div>
        @endif
    </div>

    {{-- Approve confirmation modal --}}
    <x-ui.modal show="approveModalOpen" close="approveModalOpen = false" role="dialog" aria-modal="true" aria-labelledby="kyc-approve-title">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </span>
            <div class="min-w-0">
                <h3 id="kyc-approve-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">آیا از تایید این درخواست مطمئن هستید؟</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">سامانه: <strong class="text-gray-700 dark:text-gray-200" x-text="approveName"></strong></p>
            </div>
        </div>
        <button type="button" @click="approveModalOpen = false" aria-label="بستن"
                class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
        <form method="POST" :action="approveUrl" class="m-0 mt-4">
            @csrf
            <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button" @click="approveModalOpen = false"
                        class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                    انصراف
                </button>
                <button type="submit" class="w-full sm:w-auto h-11 px-6 rounded-xl text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                    <span>تایید</span>
                </button>
            </div>
        </form>
    </x-ui.modal>

    {{-- Reject / Revoke reason modal --}}
    <x-ui.modal show="reasonModalOpen" close="reasonModalOpen = false" role="dialog" aria-modal="true" aria-labelledby="kyc-reason-title">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                  :class="reasonMode === 'reject' ? 'bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400' : 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400'">
                <svg x-show="reasonMode === 'reject'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                <svg x-show="reasonMode !== 'reject'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            </span>
            <div class="min-w-0">
                <h3 id="kyc-reason-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white" x-text="reasonMode === 'reject' ? 'رد درخواست احراز هویت' : 'ابطال سطح احراز هویت'"></h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">سامانه: <strong class="text-gray-700 dark:text-gray-200" x-text="reasonTenant"></strong></p>
            </div>
        </div>
        <button type="button" @click="reasonModalOpen = false" aria-label="بستن"
                class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
        <form method="POST" :action="reasonAction" class="space-y-4 m-0 mt-4 pt-4 border-t border-gray-100 dark:border-gray-700/60">
            @csrf
            <div>
                <label for="kyc-rejection-reason" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">دلیل (برای مستاجر نمایش داده می‌شود) <span class="text-red-500 font-bold">*</span></label>
                <textarea id="kyc-rejection-reason" name="rejection_reason" rows="3" required minlength="5"
                          placeholder="مثلاً: تصویر کارت ملی ناخوانا است یا نام صاحب حساب مطابقت ندارد..."
                          class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-3 text-xs sm:text-sm text-gray-900 dark:text-white placeholder:text-gray-400 focus:outline-none focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 transition"></textarea>
            </div>
            <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button" @click="reasonModalOpen = false"
                        class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                    انصراف
                </button>
                <button type="submit" class="w-full sm:w-auto h-11 px-6 rounded-xl text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2"
                        :class="reasonMode === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-600 hover:bg-amber-700'"
                        x-text="reasonMode === 'reject' ? 'تایید و رد درخواست' : 'تایید و ابطال سطح'"></button>
            </div>
        </form>
    </x-ui.modal>
</div>
@endsection
