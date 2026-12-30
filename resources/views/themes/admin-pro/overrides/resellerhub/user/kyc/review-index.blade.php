@php
    use Illuminate\Support\Js;
    use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
@endphp
@extends('layouts.user')

@section('title', 'بررسی درخواست‌های احراز هویت (KYC)')

@php
    $faNum = fn ($v) => reseller_fa_num($v);
    $kycActiveFilters = count(array_filter([$search ?? '', $activeStatus ?? '', $activeTier ?? ''], fn ($v) => $v !== null && $v !== ''));
    $kycStatusOptions = collect($statuses)->map(fn ($st) => ['value' => $st->value, 'label' => $st->label()])
        ->prepend(['value' => '', 'label' => 'همه وضعیت‌ها'])->all();
    $kycTierOptions = collect($tiers)->map(fn ($t) => ['value' => (string) $t->level, 'label' => $t->name])
        ->prepend(['value' => '', 'label' => 'همه مراحل'])->values()->all();

    // per-row presentation shared by the table and the mobile cards
    $kycRow = function ($sub) use ($tierNameMap, $faNum) {
        $level = (int) ($sub->tenant?->kyc_level ?? 0);
        $name = Js::from($sub->tenant?->name ?? '—');
        $status = $sub->statusEnum();

        return [
            'stage' => $tierNameMap[$sub->tier] ?? ('سطح ' . $faNum($sub->tier)),
            'current' => $tierNameMap[$level] ?? ('سطح ' . $faNum($level)),
            'status' => $status->label(),
            // isApproved() is false once expires_at has passed, which also hides revoke
            'expired' => $status === KycSubmissionStatus::Approved && !$sub->isApproved(),
            'variant' => match ($status) {
                KycSubmissionStatus::Pending => 'amber',
                KycSubmissionStatus::Approved => 'emerald',
                KycSubmissionStatus::Rejected => 'rose',
                default => 'gray',
            },
            'approve' => "openApproveModal('" . route('reseller.kyc.approve', $sub->id) . "', {$name})",
            'reject' => "openReasonModal('reject', '" . route('reseller.kyc.reject', $sub->id) . "', {$name})",
            'revoke' => "openReasonModal('revoke', '" . route('reseller.kyc.revoke', $sub->id) . "', {$name})",
        ];
    };
    $icon = [
        'shield' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
        'doc' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'view' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
        'check' => 'M5 13l4 4L19 7',
        'close' => 'M6 18L18 6M6 6l12 12',
        'ban' => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
    ];
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:justify-center [&>span]:gap-1.5';
@endphp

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
            // a reason typed for one tenant must not carry over to another
            if (this.reasonAction !== actionUrl) document.getElementById('kyc-rejection-reason').form.reset();
            this.reasonMode = mode;
            this.reasonAction = actionUrl;
            this.reasonTenant = tenantName;
            this.reasonModalOpen = true;
        }
     }"
     class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8">

    {{-- Header (admin-pro hero box) --}}
    <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-x-6">
            <div class="flex items-center gap-2 min-w-0">
                <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['shield'] }}"/></svg>
                </span>
                <h1 class="min-w-0 text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">بررسی احراز هویت مستاجران</h1>
            </div>

            {{-- Action bar: icon-only on mobile, labelled from sm up --}}
            <div class="flex items-center justify-end gap-2 shrink-0 ms-auto">
                <x-ui.filter-trigger target="kyc-filter" :active-count="$kycActiveFilters" />

                @include('resellerhub::partials.quick-access')
            </div>
        </div>
    </header>

    {{-- KPI cards: 2 per row on mobile, small icon beside the label and number --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 max-sm:[&>*]:p-3! max-sm:[&>*]:gap-2.5! max-sm:[&>*>div:last-child]:size-8! max-sm:[&>*>div:last-child]:rounded-xl! max-sm:[&>*>div:last-child>svg]:size-4! [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300! max-sm:[&>*]:flex-row-reverse! max-sm:[&>*]:justify-end! max-sm:[&>*]:text-start! max-sm:[&_.leading-snug]:order-0! max-sm:[&_.leading-snug]:mt-0! max-sm:[&>*>div>div]:justify-start! max-sm:[&>*>div>div]:mt-1! max-sm:[&>*>div:first-child]:flex-1! max-sm:[&>*>div:first-child]:w-auto!">
        <x-ui.kpi-card label="کل درخواست‌ها" :value="$faNum(number_format($counts['total'] ?? 0))" variant="indigo">
            <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['doc'] }}"/></svg></x-slot:icon>
        </x-ui.kpi-card>
        <x-ui.kpi-card label="در انتظار بررسی" :value="$faNum(number_format($counts['pending'] ?? 0))" variant="amber">
            <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
        </x-ui.kpi-card>
        <x-ui.kpi-card label="تایید شده" :value="$faNum(number_format($counts['approved'] ?? 0))" variant="emerald">
            <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
        </x-ui.kpi-card>
        <x-ui.kpi-card label="رد / ابطال شده" :value="$faNum(number_format($counts['rejected'] ?? 0))" variant="rose">
            <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
        </x-ui.kpi-card>
    </div>

    {{-- Filters: inline card on desktop, bottom sheet on mobile via the header trigger --}}
    <form method="GET" action="{{ route('reseller.kyc.index') }}">
        <x-ui.filter-bar id="kyc-filter" title="فیلتر و جستجوی درخواست‌ها" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <div class="sm:col-span-2 lg:col-span-5">
                <div class="relative">
                    <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </span>
                    <input type="text" name="search" value="{{ $search ?? '' }}" aria-label="جستجوی درخواست‌ها"
                           placeholder="جستجو: نام سامانه، سابدامین، نام کاربر یا ایمیل..."
                           class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 ps-10 pe-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-xs placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-colors">
                </div>
            </div>
            <div class="lg:col-span-2 [&_.truncate]:text-[11px]!">
                <x-ui.select name="status" :options="$kycStatusOptions" :value="(string) ($activeStatus ?? '')"
                             placeholder="همه وضعیت‌ها" :searchable="false" :clearable="false" />
            </div>
            <div class="lg:col-span-3 [&_.truncate]:text-[11px]!">
                <x-ui.select name="tier" :options="$kycTierOptions" :value="(string) ($activeTier ?? '')"
                             placeholder="همه مراحل" :searchable="false" :clearable="false" />
            </div>
            <div class="sm:col-span-2 lg:col-span-2 flex items-center gap-2">
                <button type="submit"
                        class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                    <span>اعمال فیلتر</span>
                </button>
                @if($kycActiveFilters)
                    <a href="{{ route('reseller.kyc.index') }}" title="حذف فیلترها" aria-label="حذف فیلترها"
                       class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
                    </a>
                @endif
            </div>
        </x-ui.filter-bar>
    </form>

    {{-- Mobile: heading and cards sit directly on the page; the white box starts at md --}}
    <x-ui.card title="فهرست درخواست‌ها" body-class="flex-1"
               header-class="max-md:px-0! max-md:pt-0! max-md:pb-3! max-md:border-b-0!"
               class="max-md:bg-transparent! max-md:border-0! max-md:shadow-none! max-md:rounded-none!">
        <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['doc'] }}"/></svg></x-slot:icon>

        @if($submissions->isEmpty())
            <div class="md:p-6">
                @if($kycActiveFilters)
                    <x-ui.empty-state title="هیچ درخواستی با فیلترهای انتخابی یافت نشد"
                                      description="عبارت جستجو یا فیلترها را تغییر دهید تا نتایج نمایش داده شوند.">
                        <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['shield'] }}"/></svg></x-slot:icon>
                        <x-slot:actions>
                            <x-ui.link-button tone="gray" :arrow="false" :href="route('reseller.kyc.index')" class="px-4! py-2!">پاک کردن فیلترها</x-ui.link-button>
                        </x-slot:actions>
                    </x-ui.empty-state>
                @else
                    <x-ui.empty-state title="درخواست احراز هویتی یافت نشد"
                                      description="درخواست‌های جدید مستاجران در این بخش برای بررسی نمایش داده می‌شوند.">
                        <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['shield'] }}"/></svg></x-slot:icon>
                    </x-ui.empty-state>
                @endif
            </div>
        @else
            {{-- Desktop table (>= md) --}}
            <div class="hidden md:block overflow-x-auto scrollbar-thin">
                <table class="w-full text-right text-sm">
                    <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs [&>th]:py-3.5 [&>th]:px-4 [&>th]:lg:px-5 [&>th]:font-bold [&>th]:whitespace-nowrap">
                        <th scope="col" class="text-start">سامانه / مستاجر</th>
                        <th scope="col" class="text-start">سطح درخواستی</th>
                        <th scope="col" class="text-start">وضعیت</th>
                        <th scope="col" class="text-start">تاریخ ارسال</th>
                        <th scope="col" class="text-end">عملیات</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                    @foreach($submissions as $sub)
                        @php($r = $kycRow($sub))
                        <tr class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors [&>td]:py-4 [&>td]:px-4 [&>td]:lg:px-5">
                            <td>
                                @if($sub->tenant)
                                    <a href="{{ route('reseller.kyc.show', $sub->id) }}" title="{{ $sub->tenant->name }}"
                                       class="block font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate max-w-[180px] lg:max-w-[260px] transition-colors">{{ $sub->tenant->name }}</a>
                                @else
                                    <span class="font-bold text-gray-900 dark:text-white">—</span>
                                @endif
                                @if($sub->user?->name)
                                    <div class="mt-1.5 text-xs text-gray-500 dark:text-gray-400 truncate max-w-[180px] lg:max-w-[260px]" title="{{ $sub->user->name }}">{{ $sub->user->name }}</div>
                                @endif
                            </td>
                            <td>
                                <x-ui.badge variant="indigo" class="whitespace-normal!">{{ $r['stage'] }}</x-ui.badge>
                                <div class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">سطح فعلی: <span class="font-bold text-gray-700 dark:text-gray-300">{{ $r['current'] }}</span></div>
                            </td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <x-ui.badge :variant="$r['variant']" size="md">{{ $r['status'] }}</x-ui.badge>
                                    @if($r['expired'])
                                        <x-ui.badge variant="gray" size="md" :title="'تاریخ انقضا: ' . $formatJalali($sub->expires_at, 'Y/m/d')">منقضی شده</x-ui.badge>
                                    @endif
                                </div>
                                @if($sub->rejection_reason)
                                    <p class="mt-1.5 max-w-[220px] text-[11px] leading-relaxed text-gray-500 dark:text-gray-400 line-clamp-2 break-words" title="{{ $sub->rejection_reason }}">{{ $sub->rejection_reason }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">
                                {{ $formatJalali($sub->created_at, 'Y/m/d') }}
                                <div class="mt-1 text-[11px] text-gray-400">{{ $formatJalali($sub->created_at, 'H:i') }}</div>
                            </td>
                            <td class="text-end whitespace-nowrap">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    @if($sub->isPending())
                                        <x-ui.action-button variant="emerald" title="تایید" x-on:click="{{ $r['approve'] }}">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                                        </x-ui.action-button>
                                        <x-ui.action-button variant="rose" title="رد" x-on:click="{{ $r['reject'] }}">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
                                        </x-ui.action-button>
                                    @elseif($sub->isApproved())
                                        <x-ui.action-button variant="amber" label="ابطال" x-on:click="{{ $r['revoke'] }}">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>
                                        </x-ui.action-button>
                                    @endif
                                    <x-ui.action-button :href="route('reseller.kyc.show', $sub->id)" variant="indigo" title="جزئیات">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>
                                    </x-ui.action-button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile cards (< md) --}}
            <div class="md:hidden space-y-3.5">
                @foreach($submissions as $sub)
                    @php($r = $kycRow($sub))
                    <x-ui.card body-class="p-3.5 space-y-2.5 text-xs" header-class="px-3.5! py-3! flex-nowrap! items-start!" footer-class="p-3!">
                        <x-slot:header>
                            <div class="min-w-0">
                                @if($sub->tenant)
                                    <a href="{{ route('reseller.kyc.show', $sub->id) }}" class="block font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 break-words transition-colors">{{ $sub->tenant->name }}</a>
                                @else
                                    <span class="font-bold text-sm text-gray-900 dark:text-white">—</span>
                                @endif
                                @if($sub->user?->name)
                                    <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 break-words">{{ $sub->user->name }}</div>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-1.5 shrink-0 max-w-[50%]">
                                <x-ui.badge :variant="$r['variant']">{{ $r['status'] }}</x-ui.badge>
                                @if($r['expired'])
                                    <x-ui.badge variant="gray" :title="'تاریخ انقضا: ' . $formatJalali($sub->expires_at, 'Y/m/d')">منقضی شده</x-ui.badge>
                                @endif
                            </div>
                        </x-slot:header>

                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                            <span class="text-gray-500 dark:text-gray-400">سطح درخواستی</span>
                            <x-ui.badge variant="indigo" class="whitespace-normal!">{{ $r['stage'] }}</x-ui.badge>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                            <span class="text-gray-500 dark:text-gray-400">سطح فعلی</span>
                            <span class="font-bold text-gray-700 dark:text-gray-300">{{ $r['current'] }}</span>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                            <span class="text-gray-500 dark:text-gray-400">تاریخ ارسال</span>
                            <span class="flex gap-2 font-bold text-gray-700 dark:text-gray-300 tabular-nums"><span>{{ $formatJalali($sub->created_at, 'Y/m/d') }}</span><span class="font-medium text-gray-400">{{ $formatJalali($sub->created_at, 'H:i') }}</span></span>
                        </div>
                        @if($sub->rejection_reason)
                            <p class="rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 px-3 py-2 text-[11px] leading-relaxed text-gray-600 dark:text-gray-300 break-words">{{ $sub->rejection_reason }}</p>
                        @endif

                        <x-slot:footer>
                            <div class="w-full flex items-center gap-2 [&>*]:flex-1 [&>*]:justify-center [&>*]:py-2!">
                                @if($sub->isPending())
                                    <x-ui.link-button tone="emerald" :arrow="false" :class="$lbIcon" x-on:click="{{ $r['approve'] }}">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>تایید
                                    </x-ui.link-button>
                                    <x-ui.link-button tone="rose" :arrow="false" :class="$lbIcon" x-on:click="{{ $r['reject'] }}">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>رد
                                    </x-ui.link-button>
                                @elseif($sub->isApproved())
                                    <x-ui.link-button tone="amber" :arrow="false" :class="$lbIcon" x-on:click="{{ $r['revoke'] }}">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>ابطال
                                    </x-ui.link-button>
                                @endif
                                <x-ui.link-button :arrow="false" :class="$lbIcon" :href="route('reseller.kyc.show', $sub->id)">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>جزئیات
                                </x-ui.link-button>
                            </div>
                        </x-slot:footer>
                    </x-ui.card>
                @endforeach
            </div>

            {{-- the controller has a fixed page size, so no page-size dropdown --}}
            <x-ui.pagination :paginator="$submissions" :per-page-options="[$submissions->perPage()]" item-label="درخواست" />
        @endif
    </x-ui.card>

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
        <p class="text-xs text-gray-500 dark:text-gray-400 break-words">سامانه: <strong class="text-gray-900 dark:text-white" x-text="approveName"></strong></p>
        <form method="POST" :action="approveUrl" class="m-0 pt-3 flex items-center gap-2 [&>*]:flex-1 [&>*]:justify-center [&>*]:py-2.5!">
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
        <p class="text-xs text-gray-500 dark:text-gray-400 break-words">سامانه: <strong class="text-gray-900 dark:text-white" x-text="reasonTenant"></strong></p>
        <form method="POST" :action="reasonAction" x-data="{ reasonError: '' }" @reset="reasonError = ''" class="m-0 space-y-4">
            @csrf
            <div>
                <x-ui.field-label for="kyc-rejection-reason" :required="true" tip-title="دلیل" tip="این متن برای مستاجر نمایش داده می‌شود.">دلیل</x-ui.field-label>
                <textarea id="kyc-rejection-reason" name="rejection_reason" rows="3" required minlength="5" maxlength="1000"
                          @input="reasonError = ''"
                          @invalid.prevent="reasonError = $el.value.trim() ? 'دلیل باید حداقل ۵ حرف باشد.' : 'لطفاً دلیل را بنویسید.'; window.toast?.error(reasonError); $el.focus()"
                          :aria-invalid="!!reasonError" :class="reasonError && 'border-rose-400! dark:border-rose-500!'"
                          placeholder="مثلاً: تصویر کارت ملی ناخوانا است یا نام صاحب حساب مطابقت ندارد..."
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
