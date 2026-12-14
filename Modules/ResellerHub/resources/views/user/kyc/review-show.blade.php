@extends('layouts.user')

@section('title', 'جزئیات درخواست احراز هویت #' . $submission->id)

@section('content')
<div x-data="{
        reasonModalOpen: false,
        reasonMode: 'reject',
        reasonAction: '',
        openReasonModal(mode, actionUrl) {
            this.reasonMode = mode;
            this.reasonAction = actionUrl;
            this.reasonModalOpen = true;
        }
     }"
     class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6 relative">

    @include('resellerhub::partials.toast')

    {{-- Header Card (Matching ResellerHub Detail Pages) --}}
    <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-3 min-w-0">
                <nav class="flex items-center gap-2 text-xs font-bold text-gray-400 dark:text-gray-500">
                    <a href="{{ route('reseller.dashboard') }}" class="hover:text-indigo-600 transition-colors">نمایندگی فروش</a>
                    <svg class="w-3.5 h-3.5 rtl:rotate-180 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <a href="{{ route('reseller.kyc.index') }}" class="hover:text-indigo-600 transition-colors">بررسی احراز هویت (KYC)</a>
                    <svg class="w-3.5 h-3.5 rtl:rotate-180 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    <span class="text-indigo-600 dark:text-indigo-400 font-black">درخواست #{{ reseller_fa_num($submission->id) }}</span>
                </nav>

                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-lg sm:text-xl font-black text-gray-900 dark:text-white">
                        {{ $submission->tenant?->name ?? 'سامانه' }} — {{ $tierName }}
                    </h1>
                    <span class="inline-flex px-2.5 py-1 rounded-lg border text-xs font-bold {{ $submission->statusEnum()->badgeClass() }}">
                        {{ $submission->statusEnum()->label() }}
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($submission->isPending())
                    <form method="POST" action="{{ route('reseller.kyc.approve', $submission->id) }}" class="m-0">
                        @csrf
                        <x-ui.action-button type="submit" variant="emerald" size="md" label="تایید درخواست">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </x-ui.action-button>
                    </form>
                    <x-ui.action-button
                        type="button"
                        variant="rose"
                        size="md"
                        label="رد درخواست"
                        @click="openReasonModal('reject', '{{ route('reseller.kyc.reject', $submission->id) }}')">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </x-ui.action-button>
                @elseif($submission->isApproved())
                    <x-ui.action-button
                        type="button"
                        variant="amber"
                        size="md"
                        label="ابطال سطح"
                        @click="openReasonModal('revoke', '{{ route('reseller.kyc.revoke', $submission->id) }}')">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    </x-ui.action-button>
                @endif

                <x-ui.action-button :href="route('reseller.kyc.index')" variant="neutral" size="md" label="بازگشت به لیست">
                    <svg class="rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </x-ui.action-button>
            </div>
        </div>
    </header>

    {{-- Field-by-field comparison with the previous application of this tenant --}}
    @include('resellerhub::user.kyc.partials.comparison-card')

    @include('resellerhub::user.kyc.partials.contract-requirement')

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Main Column: Form Data + Inline Media/Video Viewer --}}
        <div class="lg:col-span-8 space-y-6">
            {{-- Submitted Form Fields --}}
            <x-resellerhub::card class="p-5 sm:p-6 space-y-4">
                <h2 class="text-sm font-black text-gray-900 dark:text-white pb-3 border-b border-gray-100 dark:border-gray-700/60">اطلاعات هویتی ثبت‌شده</h2>
                @if(empty($submission->payload))
                    <p class="text-xs text-gray-400">فیلد متنی در این درخواست ثبت نشده است.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($submission->payload as $key => $val)
                            <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-800 space-y-1">
                                <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block">{{ $fieldLabels[$key] ?? $key }}</span>
                                <span class="text-sm font-black text-gray-900 dark:text-white block">{{ is_array($val) ? implode('، ', $val) : $val }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-resellerhub::card>

            {{-- Uploaded Documents & Inline Video Player --}}
            <x-resellerhub::card class="p-5 sm:p-6 space-y-5">
                <h2 class="text-sm font-black text-gray-900 dark:text-white pb-3 border-b border-gray-100 dark:border-gray-700/60">مدارک و ویدیوهای بارگذاری‌شده</h2>
                @if(empty($submission->documents))
                    <p class="text-xs text-gray-400">مدرک یا فایل رسانه‌ای در این درخواست پیوست نشده است.</p>
                @else
                    <div class="space-y-5">
                        @foreach($submission->documents as $idx => $doc)
                            @php
                                $mime = (string) ($doc['mime'] ?? '');
                                $docUrl = route('reseller.kyc.document', [$submission->id, $idx]);
                                $docTitle = $fieldLabels[$doc['field'] ?? ''] ?? ($doc['field'] ?? ('مدرک #' . ($idx + 1)));
                                $isVideo = str_starts_with($mime, 'video/');
                                $isImage = str_starts_with($mime, 'image/');
                            @endphp
                            <div class="rounded-2xl border border-gray-200/80 dark:border-gray-700/70 overflow-hidden bg-gray-50/40 dark:bg-gray-900/30">
                                <div class="px-4 py-3 border-b border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <span class="text-xs font-black text-gray-900 dark:text-white">{{ $docTitle }}</span>
                                        <span class="text-[11px] text-gray-400 mr-2">{{ $isVideo ? 'ویدیو' : ($isImage ? 'تصویر' : 'فایل') }}</span>
                                    </div>
                                    <x-ui.action-button :href="$docUrl" target="_blank" variant="sky" size="sm" label="باز کردن در تب جدید">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </x-ui.action-button>
                                </div>
                                <div class="p-4 flex justify-center bg-white dark:bg-gray-900/60">
                                    @if($isVideo)
                                        <video controls preload="metadata" class="w-full max-h-[420px] rounded-xl bg-black">
                                            <source src="{{ $docUrl }}" type="{{ $mime }}">
                                            مرورگر شما از پخش این ویدیو پشتیبانی نمی‌کند.
                                        </video>
                                    @elseif($isImage)
                                        <a href="{{ $docUrl }}" target="_blank" class="block">
                                            <img src="{{ $docUrl }}" alt="{{ $docTitle }}" class="max-h-[420px] rounded-xl border border-gray-200/80 dark:border-gray-700 object-contain">
                                        </a>
                                    @else
                                        <div class="py-6 text-center space-y-2">
                                            <p class="text-xs font-bold text-gray-600 dark:text-gray-300">{{ $doc['original_name'] ?? 'فایل پیوست' }}</p>
                                            <x-ui.action-button :href="$docUrl" target="_blank" variant="indigo" size="sm" label="مشاهده / دانلود فایل">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            </x-ui.action-button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-resellerhub::card>
        </div>

        {{-- Sidebar Column: Tenant & Review Metadata --}}
        <div class="lg:col-span-4 space-y-6">
            <x-resellerhub::card class="p-5 sm:p-6 space-y-4">
                <h2 class="text-sm font-black text-gray-900 dark:text-white pb-3 border-b border-gray-100 dark:border-gray-700/60">مشخصات درخواست</h2>
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500">سامانه:</span>
                        @if($submission->tenant)
                            <a href="{{ route('reseller.tenants.show', $submission->tenant_id) }}" class="font-black text-indigo-600 hover:underline">{{ $submission->tenant->name }}</a>
                        @else
                            <span class="font-bold">—</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500">کاربر ارسال‌کننده:</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $submission->user?->name ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500">مرحله درخواستی:</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $tierName }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500">تاریخ ارسال:</span>
                        <span class="font-bold text-gray-700 dark:text-gray-300">{{ $formatJalali($submission->created_at, 'Y/m/d H:i') }}</span>
                    </div>
                    @if($submission->reviewed_at)
                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                            <span class="text-gray-500">بررسی‌کننده:</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $submission->reviewer?->name ?? '—' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-gray-500">تاریخ بررسی:</span>
                            <span class="font-bold text-gray-700 dark:text-gray-300">{{ $formatJalali($submission->reviewed_at, 'Y/m/d H:i') }}</span>
                        </div>
                    @endif
                </div>

                @if($submission->rejection_reason)
                    <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-xs font-bold">
                        دلیل رد / ابطال: {{ $submission->rejection_reason }}
                    </div>
                @endif
            </x-resellerhub::card>
        </div>
    </div>

    {{-- Reject / Revoke Modal --}}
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
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">دلیل (برای مستاجر نمایش داده می‌شود) *</label>
                        <textarea name="rejection_reason" rows="3" required minlength="5"
                                  placeholder="مثلاً: تصویر کارت ملی ناخوانا است یا ویدیو واضح نیست..."
                                  class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 p-3 text-xs text-gray-900 dark:text-white"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <x-ui.action-button type="button" variant="neutral" size="sm" label="انصراف" @click="reasonModalOpen = false"/>
                        <x-ui.action-button type="submit" variant="rose" size="sm" label="ثبت و تایید"/>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
