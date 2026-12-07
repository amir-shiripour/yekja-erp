@extends('layouts.user')

@section('title', 'بررسی درخواست‌های احراز هویت (KYC)')

@section('content')
<div x-data="{
        reasonModalOpen: false,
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
     class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8 relative">

    @include('resellerhub::partials.toast')

    {{-- Header Section (Matching ResellerHub Fleet/Invoices Index) --}}
    <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="space-y-3 min-w-0">
                <nav class="flex items-center gap-2 text-xs font-bold text-gray-400 dark:text-gray-500">
                    <a href="{{ route('user.dashboard') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">پیشخوان</a>
                    <svg class="w-3.5 h-3.5 rtl:rotate-180 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <a href="{{ route('reseller.dashboard') }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">نمایندگی فروش</a>
                    <svg class="w-3.5 h-3.5 rtl:rotate-180 text-gray-300 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <span class="text-indigo-600 dark:text-indigo-400 font-black">بررسی احراز هویت (KYC)</span>
                </nav>

                <div class="flex items-center gap-3">
                    <span class="flex items-center justify-center w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">بررسی احراز هویت مستاجران</h1>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">بررسی مدارک ارسالی، تایید ارتقای سطح یا ابطال دسترسی قابلیت‌های مالی</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('reseller.settings.index', ['tab' => 'kyc']) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-800 text-xs font-black transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                    <span>تنظیمات مراحل KYC</span>
                </a>
                <a href="{{ route('reseller.tenants.index') }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-gray-50 hover:bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 border border-gray-200/80 dark:border-gray-700 text-xs font-bold">
                    <span>مدیریت سامانه‌ها</span>
                </a>
            </div>
        </div>
    </header>

    {{-- 4 KPI Summary Cards (Matching ResellerHub Standard) --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <x-resellerhub::card class="p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-xs font-bold text-gray-400 block truncate">کل درخواست‌ها</span>
                <p class="text-2xl font-black text-gray-900 dark:text-white mt-1.5">{{ reseller_fa_num($counts['total'] ?? 0) }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            </div>
        </x-resellerhub::card>

        <x-resellerhub::card class="p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-xs font-bold text-gray-400 block truncate">در انتظار بررسی</span>
                <p class="text-2xl font-black text-amber-600 dark:text-amber-400 mt-1.5">{{ reseller_fa_num($counts['pending'] ?? 0) }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </x-resellerhub::card>

        <x-resellerhub::card class="p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-xs font-bold text-gray-400 block truncate">تایید شده</span>
                <p class="text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1.5">{{ reseller_fa_num($counts['approved'] ?? 0) }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </x-resellerhub::card>

        <x-resellerhub::card class="p-5 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-xs font-bold text-gray-400 block truncate">رد / ابطال شده</span>
                <p class="text-2xl font-black text-rose-600 dark:text-rose-400 mt-1.5">{{ reseller_fa_num($counts['rejected'] ?? 0) }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
        </x-resellerhub::card>
    </div>

    {{-- Main Table Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs overflow-hidden">
        {{-- Filter Bar --}}
        <div class="px-5 sm:px-6 py-4 bg-gray-50/75 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
            <form method="GET" action="{{ route('reseller.kyc.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center m-0">
                <div class="relative lg:col-span-6 sm:col-span-2">
                    <input type="text" name="search" value="{{ $search ?? '' }}"
                           placeholder="جستجو بر اساس نام سامانه، سابدامین، نام کاربر یا ایمیل..."
                           class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-2.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                </div>
                <div class="lg:col-span-3">
                    <select name="status" onchange="this.form.submit()"
                            class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2.5 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-200 cursor-pointer">
                        <option value="">همه وضعیت‌ها</option>
                        @foreach($statuses as $st)
                            <option value="{{ $st->value }}" @selected($activeStatus === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-3 flex items-center gap-2">
                    <select name="tier" onchange="this.form.submit()"
                            class="flex-1 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2.5 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-200 cursor-pointer">
                        <option value="">همه مراحل</option>
                        @foreach($tiers as $t)
                            <option value="{{ $t->level }}" @selected((string)($activeTier ?? '') === (string)$t->level)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                    @if($activeStatus || $activeTier || ($search ?? ''))
                        <a href="{{ route('reseller.kyc.index') }}" class="p-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300" title="حذف فیلترها">✕</a>
                    @endif
                </div>
            </form>
        </div>

        @if($submissions->isEmpty())
            <div class="p-12 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-gray-100 dark:bg-gray-700/60 text-gray-400 flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </div>
                <p class="text-sm font-bold text-gray-900 dark:text-white">درخواست احراز هویتی یافت نشد</p>
                <p class="text-xs text-gray-500">درخواست‌های جدید مستاجران در این بخش برای بررسی نمایش داده می‌شوند.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-right text-xs sm:text-sm">
                    <thead class="border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/75 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400 text-xs">
                        <tr>
                            <th class="py-3.5 px-5 font-bold">سامانه / مستاجر</th>
                            <th class="py-3.5 px-4 font-bold">مرحله درخواستی</th>
                            <th class="py-3.5 px-4 font-bold">وضعیت</th>
                            <th class="py-3.5 px-4 font-bold">تاریخ ارسال</th>
                            <th class="py-3.5 px-5 font-bold text-left">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @foreach($submissions as $sub)
                            <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-800/60 transition-colors">
                                <td class="py-4 px-5">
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
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-1 rounded-lg bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/50 text-xs font-black">
                                        {{ $tierNameMap[$sub->tier] ?? ('مرحله ' . reseller_fa_num($sub->tier)) }}
                                    </span>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex px-2.5 py-1 rounded-lg border text-xs font-bold {{ $sub->statusEnum()->badgeClass() }}">
                                        {{ $sub->statusEnum()->label() }}
                                    </span>
                                    @if($sub->rejection_reason)
                                        <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-1 max-w-xs">{{ $sub->rejection_reason }}</p>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-xs text-gray-500 whitespace-nowrap">
                                    {{ $formatJalali($sub->created_at, 'Y/m/d H:i') }}
                                </td>
                                <td class="py-4 px-5 text-left">
                                    <div class="inline-flex items-center gap-1.5">
                                        <x-ui.action-button
                                            :href="route('reseller.kyc.show', $sub->id)"
                                            variant="indigo"
                                            size="sm"
                                            label="جزئیات">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                        </x-ui.action-button>

                                        @if($sub->isPending())
                                            <form method="POST" action="{{ route('reseller.kyc.approve', $sub->id) }}" class="m-0">
                                                @csrf
                                                <x-ui.action-button type="submit" variant="emerald" size="sm" label="تایید">
                                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                                </x-ui.action-button>
                                            </form>
                                            <x-ui.action-button
                                                type="button"
                                                variant="rose"
                                                size="sm"
                                                label="رد"
                                                @click="openReasonModal('reject', '{{ route('reseller.kyc.reject', $sub->id) }}', {{ \Illuminate\Support\Js::from($sub->tenant?->name ?? '') }})">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                            </x-ui.action-button>
                                        @elseif($sub->isApproved())
                                            <x-ui.action-button
                                                type="button"
                                                variant="amber"
                                                size="sm"
                                                label="ابطال"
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
            <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700/60">
                {{ $submissions->links() }}
            </div>
        @endif
    </div>

    {{-- Clean Reject / Revoke Reason Modal --}}
    <div x-show="reasonModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs" @click="reasonModalOpen = false"></div>
        <div class="flex min-h-screen items-center justify-center p-4">
            <div class="relative w-full max-w-md rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xl overflow-hidden text-right">
                <div class="px-6 py-4 bg-gray-50/80 dark:bg-gray-900/50 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                    <h3 class="text-sm font-black text-gray-900 dark:text-white" x-text="reasonMode === 'reject' ? 'رد درخواست احراز هویت' : 'ابطال سطح احراز هویت'"></h3>
                    <button type="button" @click="reasonModalOpen = false" class="text-gray-400 hover:text-gray-600 cursor-pointer">✕</button>
                </div>
                <form method="POST" :action="reasonAction" class="p-6 space-y-4">
                    @csrf
                    <p class="text-xs text-gray-600 dark:text-gray-300">
                        سامانه: <strong class="text-gray-900 dark:text-white" x-text="reasonTenant"></strong>
                    </p>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">دلیل (برای مستاجر نمایش داده می‌شود) *</label>
                        <textarea name="rejection_reason" rows="3" required minlength="5"
                                  placeholder="مثلاً: تصویر کارت ملی ناخوانا است یا نام صاحب حساب مطابقت ندارد..."
                                  class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 p-3 text-xs text-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="reasonModalOpen = false" class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">انصراف</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black cursor-pointer"
                                x-text="reasonMode === 'reject' ? 'تایید و رد درخواست' : 'تایید و ابطال سطح'"></button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
