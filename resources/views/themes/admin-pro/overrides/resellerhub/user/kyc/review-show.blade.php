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
        'website' => 'وب‌سایت',
        'fax' => 'شماره فکس',
        'national_card' => 'کارت ملی',
        'selfie' => 'سلفی',
        'video' => 'ویدیو',
        'business_license' => 'جواز کسب',
    ];
    $statusVariant = match ($submission->statusEnum()->value) {
        'pending' => 'amber',
        'approved' => 'emerald',
        'rejected' => 'rose',
        default => 'gray',
    };
    // stages without their own name (deleted tiers) read «سطح n» like the named ones
    $tierName = $tierModel?->name ?? ('سطح ' . reseller_fa_num($submission->tier));
    // isApproved() is false once expires_at has passed, which also hides revoke
    $kycExpired = $submission->statusEnum()->value === 'approved' && !$submission->isApproved();
    $icon = [
        'check' => 'M5 13l4 4L19 7',
        'close' => 'M6 18L18 6M6 6l12 12',
        'ban' => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
        'calendar' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'clock' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'image' => 'M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z',
        'video' => 'M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z',
        'file' => 'M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z',
        'table' => 'M3 10h18M3 15h18M9 5v14M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
        'open' => 'M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14',
    ];
    $copyPlain = 'size-5! bg-transparent! border-0! shadow-none! text-gray-400! hover:text-indigo-600! dark:hover:text-indigo-400! [&.shadow-md]:bg-transparent! [&.shadow-md]:text-emerald-600! [&_svg.text-white]:text-emerald-600!';
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:justify-center [&>span]:gap-1.5';
    // x-ui.alert stacked: icon + title on row one, full-width description on row two
    $alertStack = 'block! rounded-xl! p-3.5! break-words [&>svg]:float-start [&>svg]:me-2 max-sm:[&>div>p]:text-sm [&>div>div]:clear-both [&>div>div]:pt-1.5 [&>div>div]:leading-6 max-sm:[&>div>div]:text-[11px] border-none!';

    // changes against the earlier request; a first request has none (everything would count as «added»)
    $previous = $comparison['previous'];
    $changedFields = collect($previous ? $comparison['fields'] : [])->where('type', '!=', 'same');
    $comparisonDocuments = collect($previous ? $comparison['documents'] : []);
    $changedDocuments = $comparisonDocuments->where('type', '!=', 'same');
    // only replaced/unchanged data has a former version; newly added data has nothing to show
    $oldFields = $changedFields->where('type', 'changed')->keyBy('key');
    $oldDocuments = $comparisonDocuments->whereIn('type', ['changed', 'same'])
        ->keyBy(fn ($doc) => $doc['new']['url'])
        ->map(fn ($doc) => $doc['old']);
    // the diff service falls back to English headlines («National Card») for fields without a saved label
    $labelFa = collect($kycLabelFallback)->mapWithKeys(fn ($fa, $key) => [\Illuminate\Support\Str::headline($key) => $fa]);
    // links, emails, Latin names: shown left-aligned
    $isLtr = fn ($text) => preg_match('/[A-Za-z]/', (string) $text) && !preg_match('/\p{Arabic}/u', (string) $text);
    $docType = fn ($mime) => match (true) {
        str_starts_with((string) $mime, 'image/') => 'image',
        str_starts_with((string) $mime, 'video/') => 'video',
        default => 'file',
    };
@endphp
<div x-data="{
        reasonModalOpen: false,
        approveModalOpen: false,
        reasonMode: 'reject',
        reasonAction: '',
        previewOpen: false,
        previewFailed: false,
        previewLoading: false,
        preview: {},
        compareFieldsOpen: false,
        compareDocumentsOpen: false,
        // the page behind an open modal must not scroll; the gutter keeps it from shifting sideways
        lockScroll(on) {
            const page = document.documentElement;
            if (on === (page.style.overflow === 'hidden')) return;
            page.style.scrollbarGutter = on && window.innerWidth !== page.clientWidth ? 'stable' : '';
            page.style.overflow = on ? 'hidden' : '';
        },
        openPreview(data) {
            // same file again: its load/error events will not fire a second time
            if (this.preview.url !== data.url) {
                this.previewFailed = false;
                this.previewLoading = true;
                this.preview = { ...data };
            }
            this.previewOpen = true;
        },
        closePreview() {
            this.previewOpen = false;
            document.getElementById('kyc-preview-video')?.pause();
        },
        openReasonModal(mode, actionUrl) {
            this.reasonMode = mode;
            this.reasonAction = actionUrl;
            this.reasonModalOpen = true;
        }
     }"
     x-effect="lockScroll(previewOpen || compareFieldsOpen || compareDocumentsOpen || approveModalOpen || reasonModalOpen)"
     class="max-w-screen-2xl mx-auto space-y-4 sm:space-y-6">

    {{-- Header (admin-pro hero box) --}}
    <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-4">
            <div class="flex items-start sm:items-center gap-1 min-w-0 max-sm:w-full">
                <x-ui.back-button :href="route('reseller.kyc.index')" label="بازگشت به لیست" class="max-sm:mt-0.5" />
                <div class="flex flex-wrap items-center gap-x-3 gap-y-2 min-w-0 max-sm:flex-1">
                    <h1 class="min-w-0 text-sm sm:text-xl font-black text-gray-900 dark:text-white tracking-tight break-words">{{ $submission->tenant?->name ?? 'سامانه' }} — {{ $tierName }}</h1>
                    <div class="flex flex-wrap items-center gap-2 max-sm:ms-auto">
                        <x-ui.badge :variant="$statusVariant" dot class="shrink-0">{{ $submission->statusEnum()->label() }}</x-ui.badge>
                        @if($kycExpired)
                            <x-ui.badge variant="gray" class="shrink-0" :title="'تاریخ انقضا: ' . $formatJalali($submission->expires_at, 'Y/m/d')">منقضی شده</x-ui.badge>
                        @endif
                    </div>
                </div>
            </div>

            @if($submission->isPending() || $submission->isApproved())
                <div class="flex items-center gap-2 max-sm:w-full sm:ms-auto max-sm:[&>*]:flex-1 [&>*]:justify-center [&>*]:px-4! [&>*]:py-2.5!">
                    @if($submission->isPending())
                        <x-ui.link-button tone="emerald" :arrow="false" :class="$lbIcon" x-on:click="approveModalOpen = true">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>تایید درخواست
                        </x-ui.link-button>
                        <x-ui.link-button tone="rose" :arrow="false" :class="$lbIcon" x-on:click="openReasonModal('reject', '{{ route('reseller.kyc.reject', $submission->id) }}')">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>رد درخواست
                        </x-ui.link-button>
                    @else
                        <x-ui.link-button tone="amber" :arrow="false" :class="$lbIcon" x-on:click="openReasonModal('revoke', '{{ route('reseller.kyc.revoke', $submission->id) }}')">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>ابطال سطح
                        </x-ui.link-button>
                    @endif
                </div>
            @endif
        </div>
    </header>

    @include('resellerhub::user.kyc.partials.contract-requirement')

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
        {{-- Main Column --}}
        <div class="lg:col-span-8 min-w-0 space-y-4 sm:space-y-6">
            <x-ui.accordion-card title="اطلاعات هویتی ثبت‌شده" wrap-title :open="!$previous || $changedFields->isNotEmpty()" class="[&>.grid]:grid-cols-1 max-sm:[&_button.w-8]:size-7!" header-class="max-sm:px-5! py-3!">
                <x-slot:icon><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/></svg></x-slot:icon>
                @if($changedFields->isNotEmpty())
                    <x-slot:actions>
                        <x-ui.link-button :arrow="false" :class="$lbIcon . ' max-sm:p-1.5!'" title="مقایسه درخواست‌ها" aria-haspopup="dialog" x-on:click="compareFieldsOpen = true">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['table'] }}"/></svg><span class="max-sm:sr-only">مقایسه درخواست‌ها</span>
                        </x-ui.link-button>
                    </x-slot:actions>
                @endif
                @include('resellerhub::user.kyc.partials.decline-alert')
                @if(empty($submission->payload))
                    <p class="text-xs text-gray-500 dark:text-gray-400">فیلد متنی در این درخواست ثبت نشده است.</p>
                @else
                    <div class="grid grid-flow-row-dense grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3">
                        @foreach($submission->payload as $key => $val)
                            @php $displayVal = is_array($val) ? implode('، ', $val) : (string) $val; @endphp
                            <div x-data="{ historyOpen: false }" class="relative min-w-0 p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 {{ mb_strlen($displayVal) > 60 ? 'col-span-full' : '' }}">
                                @php $oldField = $oldFields->get((string) $key); @endphp
                                <span class="block text-[11px] text-gray-500 dark:text-gray-400 {{ $oldField ? 'pe-6' : '' }}">{{ $fieldLabels[$key] ?? $kycLabelFallback[$key] ?? $key }}</span>
                                @if($oldField)
                                    @include('resellerhub::user.kyc.partials.history-button')
                                    {{-- former value, joined to the current one by a dotted line --}}
                                    <div class="grid grid-cols-1 grid-rows-[0fr] transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none" :class="{ 'grid-rows-[0fr]': !historyOpen, 'grid-rows-[1fr]': historyOpen }">
                                        <div class="min-h-0 overflow-hidden" inert :inert="!historyOpen">
                                            <p class="relative mt-1.5 ps-4 pb-1 text-sm text-gray-400 dark:text-gray-500 break-words">
                                                <span aria-hidden="true" class="absolute start-0 top-[7px] size-1.5 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                                                <span aria-hidden="true" class="absolute start-[2.5px] top-3.5 bottom-0 w-px bg-gray-200 dark:bg-gray-700"></span>
                                                <span class="sr-only">مقدار قبلی:</span> <bdi class="{{ $isLtr($oldField['old']) ? 'inline-block max-w-full text-left' : '' }}">{{ $oldField['old'] !== '' ? $oldField['old'] : '—' }}</bdi>
                                            </p>
                                        </div>
                                    </div>
                                @endif
                                <div class="relative flex items-start gap-1.5 pt-1.5 transition-[padding] duration-300 ease-out motion-reduce:transition-none" :class="historyOpen ? 'ps-4' : ''">
                                    {{-- ltr values: text on the left, copy button on its right --}}
                                    @if($oldField)
                                        <span aria-hidden="true" class="absolute inset-0 pointer-events-none opacity-0 transition-opacity duration-300" :class="{ 'opacity-0': !historyOpen }">
                                            <span class="absolute start-[2.5px] top-0 h-3 w-px bg-gray-200 dark:bg-gray-700"></span>
                                            <span class="absolute start-0 top-[13px] size-1.5 rounded-full bg-orange-500"></span>
                                        </span>
                                    @endif
                                    <span @if($isLtr($displayVal)) dir="ltr" @endif class="min-w-0 text-sm font-bold text-gray-900 dark:text-white break-words {{ $isLtr($displayVal) ? 'order-1 text-left' : '' }}">{{ $displayVal !== '' ? $displayVal : '—' }}</span>
                                    @if($displayVal !== '')
                                        <x-ui.copy-button :text="$displayVal" icon-only :class="$copyPlain . ' shrink-0'" />
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.accordion-card>

            <x-ui.accordion-card title="مدارک و ویدیوهای بارگذاری‌شده" variant="sky" wrap-title :open="!$previous || $changedDocuments->isNotEmpty()" class="[&>.grid]:grid-cols-1 max-sm:[&_button.w-8]:size-7!" header-class="max-sm:px-5! py-3!">
                <x-slot:icon><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg></x-slot:icon>
                @if($comparisonDocuments->isNotEmpty())
                    <x-slot:actions>
                        <x-ui.link-button :arrow="false" :class="$lbIcon . ' max-sm:p-1.5!'" title="مقایسه درخواست‌ها" aria-haspopup="dialog" x-on:click="compareDocumentsOpen = true">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['table'] }}"/></svg><span class="max-sm:sr-only">مقایسه درخواست‌ها</span>
                        </x-ui.link-button>
                    </x-slot:actions>
                @endif
                @include('resellerhub::user.kyc.partials.decline-alert')
                @if(empty($submission->documents))
                    <p class="text-xs text-gray-500 dark:text-gray-400">مدرک یا فایل رسانه‌ای در این درخواست پیوست نشده است.</p>
                @else
                    <div class="space-y-3">
                        @foreach($submission->documents as $idx => $doc)
                            @php
                                $mime = (string) ($doc['mime'] ?? '');
                                $docUrl = route('reseller.kyc.document', [$submission->id, $idx]);
                                $docTitle = $fieldLabels[$doc['field'] ?? ''] ?? $kycLabelFallback[$doc['field'] ?? ''] ?? ($doc['field'] ?? ('مدرک #' . reseller_fa_num($idx + 1)));
                                $type = $docType($mime);
                                $docName = $doc['original_name'] ?? $doc['name'] ?? 'فایل پیوست';
                                $oldDoc = $oldDocuments->get($docUrl);
                            @endphp
                            <div x-data="{ historyOpen: false }" class="relative rounded-xl border border-gray-100 dark:border-gray-700/50 bg-gray-50/70 dark:bg-gray-900/40 hover:border-indigo-200 dark:hover:border-indigo-800 hover:bg-indigo-50/40 dark:hover:bg-indigo-950/20 transition-colors">
                                @if($oldDoc)
                                    @include('resellerhub::user.kyc.partials.history-button')
                                    {{-- former file, joined to the current one by a dotted line --}}
                                    <div class="grid grid-cols-1 grid-rows-[0fr] transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none" :class="{ 'grid-rows-[0fr]': !historyOpen, 'grid-rows-[1fr]': historyOpen }">
                                        <div class="min-h-0 overflow-hidden" inert :inert="!historyOpen">
                                            <div class="relative ps-5">
                                                <span aria-hidden="true" class="absolute start-3.5 top-1/2 -translate-y-1/2 size-1.5 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                                                <span aria-hidden="true" class="absolute start-[16.5px] top-[calc(50%+5px)] bottom-0 w-px bg-gray-200 dark:bg-gray-700"></span>
                                                <span class="sr-only">فایل قبلی:</span>
                                                @include('resellerhub::user.kyc.partials.doc-item', ['itemUrl' => $oldDoc['url'], 'itemTitle' => $docTitle, 'itemName' => $oldDoc['name'], 'itemType' => $docType($oldDoc['mime']), 'itemClass' => 'pe-10 opacity-50 hover:opacity-100 focus-visible:opacity-100 transition-opacity'])
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <div class="relative flex flex-wrap items-center transition-[padding] duration-300 ease-out motion-reduce:transition-none" :class="historyOpen ? 'ps-5' : ''">
                                    @if($oldDoc)
                                        <span aria-hidden="true" class="absolute inset-0 pointer-events-none opacity-0 transition-opacity duration-300" :class="{ 'opacity-0': !historyOpen }">
                                            <span class="absolute start-[16.5px] top-0 bottom-[calc(50%+5px)] w-px bg-gray-200 dark:bg-gray-700"></span>
                                            <span class="absolute start-3.5 top-1/2 -translate-y-1/2 size-1.5 rounded-full bg-orange-500"></span>
                                        </span>
                                    @endif
                                    @include('resellerhub::user.kyc.partials.doc-item', ['itemUrl' => $docUrl, 'itemTitle' => $docTitle, 'itemName' => $docName, 'itemType' => $type, 'itemClass' => 'flex-1 basis-56' . ($oldDoc ? ' pe-10' : '')])
                                    @if($type === 'file')
                                        <x-ui.link-button tone="indigo" :arrow="false" :class="$lbIcon . ' ms-auto me-3.5 max-sm:mb-3.5' . ($oldDoc ? ' sm:me-10' : '')" :href="$docUrl" target="_blank" rel="noopener">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['open'] }}"/></svg>مشاهده / دانلود فایل
                                        </x-ui.link-button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ui.accordion-card>
        </div>

        {{-- Sidebar --}}
        <x-ui.card title="مشخصات درخواست" icon-tone="amber" class="lg:col-span-4 min-w-0" body-class="px-4 sm:px-6 py-2">
            <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
            <dl class="divide-y divide-gray-100 dark:divide-gray-700/50 text-xs [&>div]:py-3 [&>div]:flex [&>div]:flex-wrap [&>div]:items-center [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1.5 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400 [&_dd]:min-w-0 [&_dd]:break-words [&_dd]:leading-6 [&_dd]:font-bold [&_dd]:text-gray-900 dark:[&_dd]:text-white">
                <div>
                    <dt>سامانه</dt>
                    <dd>
                        @if($submission->tenant)
                            <a href="{{ route('reseller.tenants.show', $submission->tenant_id) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">{{ $submission->tenant->name }}</a>
                        @else
                            —
                        @endif
                    </dd>
                </div>
                <div><dt>کاربر ارسال‌کننده</dt><dd>{{ $submission->user?->name ?? '—' }}</dd></div>
                <div><dt>سطح درخواستی</dt><dd><x-ui.badge variant="indigo" class="whitespace-normal! leading-normal!">{{ $tierName }}</x-ui.badge></dd></div>
                <div>
                    <dt>تاریخ ارسال</dt>
                    <dd class="flex flex-wrap gap-x-3 tabular-nums">
                        <span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['calendar'] }}"/></svg>{{ $formatJalali($submission->created_at, 'Y/m/d') }}</span>
                        <span class="inline-flex items-center gap-1 font-medium text-gray-500 dark:text-gray-400"><svg class="w-3.5 h-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['clock'] }}"/></svg>{{ $formatJalali($submission->created_at, 'H:i') }}</span>
                    </dd>
                </div>
                @if($submission->reviewed_at)
                    <div><dt>بررسی‌کننده</dt><dd>{{ $submission->reviewer?->name ?? '—' }}</dd></div>
                    <div>
                        <dt>تاریخ بررسی</dt>
                        <dd class="flex flex-wrap gap-x-3 tabular-nums">
                            <span class="inline-flex items-center gap-1"><svg class="w-3.5 h-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['calendar'] }}"/></svg>{{ $formatJalali($submission->reviewed_at, 'Y/m/d') }}</span>
                            <span class="inline-flex items-center gap-1 font-medium text-gray-500 dark:text-gray-400"><svg class="w-3.5 h-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['clock'] }}"/></svg>{{ $formatJalali($submission->reviewed_at, 'H:i') }}</span>
                        </dd>
                    </div>
                @endif
            </dl>
            @if($submission->rejection_reason)
                <x-ui.alert variant="error" title="دلیل رد / ابطال" :class="$alertStack . ' mt-1 mb-3'">{{ $submission->rejection_reason }}</x-ui.alert>
            @endif
        </x-ui.card>
    </div>

    @include('resellerhub::user.kyc.partials.comparison-modals')

    {{-- Image / video preview modal --}}
    <x-ui.modal show="previewOpen" close="closePreview()" max-width="max-w-3xl" role="dialog" aria-modal="true" aria-labelledby="kyc-preview-title" x-on:keydown.escape.window="closePreview()">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div class="min-w-0">
                <h3 id="kyc-preview-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white break-words" x-text="preview.title"></h3>
                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 truncate"><bdi x-text="preview.name"></bdi></p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <x-ui.link-button href="#" x-bind:href="preview.url" tone="indigo" :arrow="false" :class="$lbIcon . ' max-sm:text-[10px]! max-sm:px-2.5!'" target="_blank" rel="noopener">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['open'] }}"/></svg>باز کردن در تب جدید
                </x-ui.link-button>
                <button type="button" @click="closePreview()" aria-label="بستن" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
                </button>
            </div>
        </div>
        <div class="relative flex items-center justify-center min-h-40 rounded-xl overflow-hidden bg-gray-50 dark:bg-gray-900/40">
            <span x-show="previewLoading" role="status" aria-label="در حال بارگذاری" class="absolute size-6 rounded-full border-2 border-gray-300 dark:border-gray-600 border-t-indigo-600 dark:border-t-indigo-400 animate-spin"></span>
            <p x-show="previewFailed" class="p-4 text-xs text-gray-500 dark:text-gray-400">فایل در دسترس نیست.</p>
            <template x-if="preview.type === 'image'">
                <img x-show="!previewFailed" :src="preview.url" :alt="preview.title" x-on:load="previewLoading = false" x-on:error="previewFailed = true; previewLoading = false" class="max-w-full max-h-[70vh] object-contain">
            </template>
            <template x-if="preview.type === 'video'">
                <video id="kyc-preview-video" x-show="!previewFailed" :src="preview.url" x-on:loadedmetadata="previewLoading = false" x-on:error="previewFailed = true; previewLoading = false" controls playsinline preload="metadata" class="w-full max-h-[70vh] bg-black"></video>
            </template>
        </div>
    </x-ui.modal>

    {{-- Approve confirmation modal --}}
    <x-ui.modal show="approveModalOpen" close="approveModalOpen = false" role="dialog" aria-modal="true" aria-labelledby="kyc-approve-title">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div class="flex items-start gap-2.5 min-w-0">
                <svg class="w-5 h-5 mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                <h3 id="kyc-approve-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">آیا از تایید این درخواست مطمئن هستید؟</h3>
            </div>
            <button type="button" @click="approveModalOpen = false" aria-label="بستن" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
            </button>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 break-words">سامانه: <strong class="text-gray-900 dark:text-white">{{ $submission->tenant?->name ?? 'سامانه' }} — {{ $tierName }}</strong></p>
        <form method="POST" action="{{ route('reseller.kyc.approve', $submission->id) }}" class="m-0 pt-3 flex items-center gap-2 [&>*]:flex-1 [&>*]:justify-center [&>*]:py-2.5!">
            @csrf
            <x-ui.link-button tone="gray" :arrow="false" x-on:click="approveModalOpen = false">انصراف</x-ui.link-button>
            <button type="submit" class="inline-flex items-center px-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">تایید</button>
        </form>
    </x-ui.modal>

    {{-- Reject / Revoke reason modal --}}
    <x-ui.modal show="reasonModalOpen" close="reasonModalOpen = false" role="dialog" aria-modal="true" aria-labelledby="kyc-reason-title">
        <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div class="flex items-start gap-2.5 min-w-0">
                <span class="mt-0.5 shrink-0" :class="reasonMode === 'reject' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400'">
                    <svg x-show="reasonMode === 'reject'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
                    <svg x-show="reasonMode !== 'reject'" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>
                </span>
                <h3 id="kyc-reason-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white" x-text="reasonMode === 'reject' ? 'رد درخواست احراز هویت' : 'ابطال سطح احراز هویت'"></h3>
            </div>
            <button type="button" @click="reasonModalOpen = false" aria-label="بستن" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
            </button>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 break-words">سامانه: <strong class="text-gray-900 dark:text-white">{{ $submission->tenant?->name ?? 'سامانه' }} — {{ $tierName }}</strong></p>
        <form method="POST" :action="reasonAction" x-data="{ reasonError: '' }" @reset="reasonError = ''" class="m-0 space-y-4">
            @csrf
            <div>
                <x-ui.field-label for="kyc-rejection-reason" :required="true" tip-title="دلیل" tip="این متن برای مستاجر نمایش داده می‌شود.">دلیل</x-ui.field-label>
                <textarea id="kyc-rejection-reason" name="rejection_reason" rows="3" required minlength="5" maxlength="1000"
                          @input="reasonError = ''"
                          @invalid.prevent="reasonError = $el.value.trim() ? 'دلیل باید حداقل ۵ حرف باشد.' : 'لطفاً دلیل را بنویسید.'; window.toast?.error(reasonError); $el.focus()"
                          :aria-invalid="!!reasonError" :class="reasonError && 'border-rose-400! dark:border-rose-500!'"
                          placeholder="مثلاً: تصویر کارت ملی ناخوانا است یا ویدیو واضح نیست..."
                          class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 p-3 text-sm text-gray-900 dark:text-white placeholder:text-xs placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 scrollbar-thin transition-colors"></textarea>
                <p x-show="reasonError" x-cloak x-text="reasonError" class="mt-1.5 text-xs font-semibold text-rose-600 dark:text-rose-400"></p>
            </div>
            <div class="flex items-center gap-2 [&>*]:flex-1 [&>*]:justify-center [&>*]:py-2.5!">
                <x-ui.link-button tone="gray" :arrow="false" x-on:click="reasonModalOpen = false">انصراف</x-ui.link-button>
                <button type="submit" class="inline-flex items-center px-3 rounded-xl text-white text-xs font-bold shadow-xs transition-colors cursor-pointer"
                        :class="reasonMode === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-600 hover:bg-amber-700'"
                        x-text="reasonMode === 'reject' ? 'تایید و رد درخواست' : 'تایید و ابطال سطح'"></button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.form-errors />
    @include('resellerhub::partials.prevent-double-submit')
</div>
@endsection
