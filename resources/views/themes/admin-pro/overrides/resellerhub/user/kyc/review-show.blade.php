@extends('layouts.user')

@section('title', 'جزئیات درخواست احراز هویت #' . $submission->id)

@section('content')
@php
    $kycLabelFallback = [
        'full_name' => 'نام و نام خانوادگی',
        'first_name' => 'نام',
        'last_name' => 'نام خانوادگی',
        'father_name' => 'نام پدر',
        'mobile' => 'شماره موبایل',
        'phone' => 'شماره تلفن',
        'email' => 'ایمیل',
        'national_id' => 'کد ملی',
        'national_code' => 'کد ملی',
        'birth_date' => 'تاریخ تولد',
        'address' => 'آدرس',
        'postal_code' => 'کد پستی',
        'company_name' => 'نام شرکت',
        'economic_code' => 'کد اقتصادی',
    ];
    $statusVariant = match ($submission->statusEnum()->value) {
        'pending' => 'amber',
        'approved' => 'emerald',
        'rejected' => 'rose',
        default => 'slate',
    };
@endphp
<div x-data="{
        reasonModalOpen: false,
        approveModalOpen: false,
        reasonMode: 'reject',
        reasonAction: '',
        openReasonModal(mode, actionUrl) {
            this.reasonMode = mode;
            this.reasonAction = actionUrl;
            this.reasonModalOpen = true;
        }
     }"
     class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8 relative">

    @include('resellerhub::partials.toast')

    {{-- Header (admin-pro hero box) --}}
    <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-x-6">
            <div class="flex justify-between md:justify-start items-center gap-2 sm:gap-3 min-w-0 grow basis-[28rem] flex-wrap">
                <a href="{{ route('reseller.kyc.index') }}"
                   title="بازگشت به لیست" aria-label="بازگشت به لیست"
                   class="inline-flex items-center justify-center shrink-0 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                </a>
                <h1 class="mt-2 md:mt-0 order-1 md:order-0 text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight break-words">
                    {{ $submission->tenant?->name ?? 'سامانه' }} — {{ $tierName }}
                </h1>
                <x-ui.badge :variant="$statusVariant" dot class="shrink-0">{{ $submission->statusEnum()->label() }}</x-ui.badge>
            </div>

            <div class="flex grow md:grow-0 items-center justify-end gap-2 shrink-0 flex-wrap">
                @if($submission->isPending())
                    <x-ui.action-button type="button" variant="emerald" size="md" label="تایید درخواست" responsive
                                        @click="approveModalOpen = true">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </x-ui.action-button>
                    <x-ui.action-button
                        type="button"
                        variant="rose"
                        size="md"
                        label="رد درخواست"
                        responsive
                        @click="openReasonModal('reject', '{{ route('reseller.kyc.reject', $submission->id) }}')">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </x-ui.action-button>
                @elseif($submission->isApproved())
                    <x-ui.action-button
                        type="button"
                        variant="amber"
                        size="md"
                        label="ابطال سطح"
                        responsive
                        @click="openReasonModal('revoke', '{{ route('reseller.kyc.revoke', $submission->id) }}')">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                    </x-ui.action-button>
                @endif

            </div>
        </div>
    </header>

    {{-- Field-by-field comparison with the previous application of this tenant --}}
    @include('resellerhub::user.kyc.partials.comparison-card')

    @include('resellerhub::user.kyc.partials.contract-requirement')

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6">
        {{-- Main Column --}}
        <div class="lg:col-span-8 space-y-4 sm:space-y-6">
            {{-- Submitted Form Fields (indigo) --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-gray-100 dark:border-gray-700/60 flex-wrap">
                    <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 shrink-0 flex-wrap">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg>
                    </span>
                    <h2 class="text-sm font-black text-gray-900 dark:text-white">اطلاعات هویتی ثبت‌شده</h2>
                </div>
                @if(empty($submission->payload))
                    <p class="text-xs text-gray-400">فیلد متنی در این درخواست ثبت نشده است.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @foreach($submission->payload as $key => $val)
                            @php $displayVal = is_array($val) ? implode('، ', $val) : (string) $val; @endphp
                            <div class="p-3.5 rounded-xl bg-indigo-50/60 dark:bg-indigo-950/25 border border-transparent space-y-1">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-[11px] font-bold text-indigo-700/80 dark:text-indigo-300/80 block">{{ $fieldLabels[$key] ?? $kycLabelFallback[$key] ?? $key }}</span>
                                    <x-ui.copy-button :text="$displayVal" icon-only />
                                </div>
                                <span class="text-sm font-black text-gray-900 dark:text-white block break-words">{{ $displayVal }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Uploaded Documents (sky) --}}
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-gray-100 dark:border-gray-700/60 flex-wrap">
                    <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 shrink-0 flex-wrap">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
                    </span>
                    <h2 class="text-sm font-black text-gray-900 dark:text-white">مدارک و ویدیوهای بارگذاری‌شده</h2>
                </div>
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
                            <div class="rounded-2xl overflow-hidden bg-sky-50/50 dark:bg-sky-950/20">
                                <div class="px-4 py-3 flex items-center justify-between gap-3 flex-wrap">
                                    <div class="min-w-0">
                                        <span class="text-xs font-black text-gray-900 dark:text-white">{{ $docTitle }}</span>
                                        <span class="text-[11px] text-sky-600/80 dark:text-sky-400/80 mr-2">{{ $isVideo ? 'ویدیو' : ($isImage ? 'تصویر' : 'فایل') }}</span>
                                    </div>
                                    <x-ui.action-button :href="$docUrl" target="_blank" variant="sky" size="sm" label="باز کردن در تب جدید">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </x-ui.action-button>
                                </div>
                                <div class="p-4 flex justify-center bg-white/60 dark:bg-gray-900/40 flex-wrap">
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
            </div>
        </div>

        {{-- Sidebar Column (amber: request history) --}}
        <div class="lg:col-span-4 space-y-4 sm:space-y-6">
            <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-4">
                <div class="flex items-center gap-3 pb-3 border-b border-gray-100 dark:border-gray-700/60 flex-wrap">
                    <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 shrink-0 flex-wrap">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                    <h2 class="text-sm font-black text-gray-900 dark:text-white">مشخصات درخواست</h2>
                </div>
                <div class="space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/25 flex-wrap">
                        <span class="text-gray-500 dark:text-gray-400">سامانه:</span>
                        @if($submission->tenant)
                            <a href="{{ route('reseller.tenants.show', $submission->tenant_id) }}" class="font-black text-indigo-600 hover:underline">{{ $submission->tenant->name }}</a>
                        @else
                            <span class="font-bold">—</span>
                        @endif
                    </div>
                    <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/25 flex-wrap">
                        <span class="text-gray-500 dark:text-gray-400">کاربر ارسال‌کننده:</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ $submission->user?->name ?? '—' }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/25 flex-wrap">
                        <span class="text-gray-500 dark:text-gray-400">مرحله درخواستی:</span>
                        <x-ui.badge variant="indigo">{{ $tierName }}</x-ui.badge>
                    </div>
                    <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/25 flex-wrap">
                        <span class="text-gray-500 dark:text-gray-400">تاریخ ارسال:</span>
                        <span class="font-bold text-gray-700 dark:text-gray-300">{{ $formatJalali($submission->created_at, 'Y/m/d H:i') }}</span>
                    </div>
                    @if($submission->reviewed_at)
                        <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/25 flex-wrap">
                            <span class="text-gray-500 dark:text-gray-400">بررسی‌کننده:</span>
                            <span class="font-bold text-gray-900 dark:text-white">{{ $submission->reviewer?->name ?? '—' }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-2 p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/25 flex-wrap">
                            <span class="text-gray-500 dark:text-gray-400">تاریخ بررسی:</span>
                            <span class="font-bold text-gray-700 dark:text-gray-300">{{ $formatJalali($submission->reviewed_at, 'Y/m/d H:i') }}</span>
                        </div>
                    @endif
                </div>

                @if($submission->rejection_reason)
                    <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 text-xs font-bold">
                        دلیل رد / ابطال: {{ $submission->rejection_reason }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Approve confirmation --}}
    <x-ui.modal show="approveModalOpen" close="approveModalOpen = false" role="dialog" aria-modal="true" aria-labelledby="kyc-approve-title">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </span>
            <div class="min-w-0">
                <h3 id="kyc-approve-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">آیا از تایید این درخواست مطمئن هستید؟</h3>
                <p class="text-xs font-bold text-gray-500 dark:text-gray-400 mt-1 truncate">{{ $submission->tenant?->name ?? 'سامانه' }} — {{ $tierName }}</p>
            </div>
        </div>
        <button type="button" @click="approveModalOpen = false" aria-label="بستن"
                class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
        <form method="POST" action="{{ route('reseller.kyc.approve', $submission->id) }}" class="m-0 mt-4">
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

    {{-- Reject / Revoke Modal --}}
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
                          placeholder="مثلاً: تصویر کارت ملی ناخوانا است یا ویدیو واضح نیست..."
                          class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-3 text-xs sm:text-sm text-gray-900 dark:text-white placeholder:text-gray-400 focus:outline-none focus:border-rose-400 focus:ring-4 focus:ring-rose-500/10 transition"></textarea>
            </div>
            <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button" @click="reasonModalOpen = false"
                        class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                    انصراف
                </button>
                <button type="submit" class="w-full sm:w-auto h-11 px-6 rounded-xl text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2"
                        :class="reasonMode === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-600 hover:bg-amber-700'"
                        >ثبت و تایید</button>
            </div>
        </form>
    </x-ui.modal>
</div>
@endsection
