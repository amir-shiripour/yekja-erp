@php
    use Modules\ResellerHub\App\Enums\InvoiceStatus;
@endphp
@extends('layouts.user')
@section('title', 'مدیریت فاکتورها')

@php
    $currency      = $currency ?? ($settings['currency'] ?? 'toman');
    $currencyLabel = $currencyLabel ?? reseller_currency_label($currency);
    $faNum         = $faNum ?? fn ($str) => reseller_fa_num($str);
    $grandCount = $grandCount ?? 0;
    $grandTotal = $grandTotal ?? 0;
    $grandPaid  = $grandPaid ?? 0;
    $grandDue   = $grandDue ?? 0;

    $invStatusOptions = array_merge(
        [['value' => '', 'label' => 'همه وضعیت‌ها']],
        array_map(fn ($st) => ['value' => $st->value, 'label' => $st->label()], InvoiceStatus::cases())
    );
    $invSourceOptions = [
        ['value' => '', 'label' => 'همه روش‌ها'],
        ['value' => 'online', 'label' => 'خرید از سایت'],
        ['value' => 'manual', 'label' => 'ثبت دستی'],
    ];
    $invSortOptions = [
        ['value' => 'latest', 'label' => 'جدیدترین (پیش‌فرض)'],
        ['value' => 'oldest', 'label' => 'قدیمی‌ترین'],
        ['value' => 'issue_date_desc', 'label' => 'تاریخ صدور (جدیدترین)'],
        ['value' => 'issue_date_asc', 'label' => 'تاریخ صدور (قدیمی‌ترین)'],
        ['value' => 'due_date_asc', 'label' => 'سررسید (نزدیک‌ترین)'],
        ['value' => 'due_date_desc', 'label' => 'سررسید (دورترین)'],
        ['value' => 'amount_desc', 'label' => 'مبلغ فاکتور (بیشترین)'],
        ['value' => 'amount_asc', 'label' => 'مبلغ فاکتور (کمترین)'],
        ['value' => 'invoice_number_asc', 'label' => 'شماره فاکتور (صعودی)'],
        ['value' => 'invoice_number_desc', 'label' => 'شماره فاکتور (نزولی)'],
    ];
    $invSort = (string) request('sort_by', 'latest');
    $invSort = ['total_desc' => 'amount_desc', 'total_asc' => 'amount_asc'][$invSort] ?? $invSort;
    $invHasFilters = request()->hasAny(['search', 'type', 'status', 'source', 'sort_by', 'sort_order']);
    $invActiveFilters = count(array_filter(request()->only(['search', 'status', 'source', 'sort_by']), fn ($v, $k) => $v !== null && $v !== '' && !($k === 'sort_by' && $v === 'latest'), ARRAY_FILTER_USE_BOTH));

    // per-row presentation shared by the table and the mobile cards
    $invRow = function ($invoice) {
        $status = $invoice->status_enum;
        $kind = match (true) {
            $invoice->isUpgrade() => ['ارتقای پکیج', 'emerald'],
            $invoice->isManualRenewal() => ['تمدید دوره‌ای دستی', 'amber'],
            $invoice->isSystemGenerated() || $invoice->isRenewal() => ['تمدید سیستمی', 'indigo'],
            default => null,
        };

        return [
            'remaining' => $invoice->remainingAmount(),
            'canceled' => $invoice->isCancelled(),
            'variant' => $status === InvoiceStatus::OVERDUE ? 'rose' : ($status?->color() ?? 'neutral'),
            'kind' => $kind,
            'online' => $invoice->isOnlinePurchase(),
        ];
    };
    $icon = [
        'invoice' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'pay' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'view' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
        'print' => 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z',
        'plus' => 'M12 4v16m8-8H4',
    ];
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8">

        {{-- Header (admin-pro hero box) --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-6">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>
                    </span>
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">مدیریت فاکتورها</h1>
                </div>

                {{-- Action bar: icon-only on mobile, labelled from sm up --}}
                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                    <x-ui.filter-trigger target="invoices-filter" :active-count="$invActiveFilters" />

                    @include('resellerhub::partials.quick-access')


                    <a href="{{ route('reseller.invoices.create') }}" title="صدور فاکتور جدید" aria-label="صدور فاکتور جدید"
                       class="group inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors shrink-0 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0 transition-transform group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                        <span class="hidden sm:inline">صدور فاکتور جدید</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Totals across all matching invoices (independent of pagination) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300! max-sm:[&>*]:flex-row-reverse! max-sm:[&>*]:justify-end! max-sm:[&>*]:text-start! max-sm:[&_.leading-snug]:order-0! max-sm:[&_.leading-snug]:mt-0! max-sm:[&>*>div>div]:justify-start! max-sm:[&>*>div>div]:mt-1! max-sm:[&>*>div:first-child]:flex-1! max-sm:[&>*>div:first-child]:w-auto!">
            <x-ui.kpi-card label="کل فاکتورها" :value="$faNum(number_format($grandCount))" unit="فاکتور">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="جمع کل مبالغ" variant="sky" :value="$faNum(number_format($grandTotal))" :unit="$currencyLabel">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['pay'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="مبالغ پرداخت‌شده" variant="emerald" :value="$faNum(number_format($grandPaid))" :unit="$currencyLabel">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="مانده دریافتی" variant="amber" :value="$faNum(number_format($grandDue))" :unit="$currencyLabel">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Filters: inline card on desktop, bottom sheet on mobile via the header trigger --}}
        <form method="GET" action="{{ route('reseller.invoices.index') }}">
            @if(request('sort_order'))
                <input type="hidden" name="sort_order" value="{{ request('sort_order') }}">
            @endif
            <x-ui.filter-bar id="invoices-filter" title="فیلتر و جستجوی فاکتورها" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                <div class="sm:col-span-2 lg:col-span-4">
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="جستجو: زیرمجموعه، فاکتور، موبایل..."
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 ps-10 pe-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-xs placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-colors">
                    </div>
                </div>
                <div class="sm:col-span-1 lg:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="status" :options="$invStatusOptions" :value="(string) request('status', '')"
                                 placeholder="همه وضعیت‌ها" :searchable="false" :clearable="false" />
                </div>
                <div class="sm:col-span-1 lg:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="source" :options="$invSourceOptions" :value="(string) request('source', '')"
                                 placeholder="همه روش‌ها" :searchable="false" :clearable="false" />
                </div>
                <div class="sm:col-span-1 lg:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="sort_by" :options="$invSortOptions" :value="$invSort"
                                 :searchable="false" :clearable="false" />
                </div>
                <div class="sm:col-span-1 lg:col-span-2 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span>اعمال فیلتر</span>
                    </button>
                    @if($invHasFilters)
                        <a href="{{ route('reseller.invoices.index') }}" title="حذف فیلترها" aria-label="حذف فیلترها"
                           class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- Mobile: heading and cards sit directly on the page; the white box starts at md --}}
        <div class="md:bg-white md:dark:bg-gray-800 md:rounded-2xl md:border md:border-gray-100 md:dark:border-gray-700/50 md:shadow-xs md:overflow-hidden">
            <div class="pb-3 md:px-6 md:py-4 md:border-b md:border-gray-100 md:dark:border-gray-700/40 flex items-center gap-2">
                <span class="text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>
                </span>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">فهرست فاکتورها</h2>
            </div>

            @if($invoices->isEmpty())
                <div class="md:p-6">
                    @if($invHasFilters)
                        <x-ui.empty-state title="هیچ فاکتوری با فیلترهای انتخابی یافت نشد"
                                          description="عبارت جستجو یا فیلترها را تغییر دهید تا نتایج نمایش داده شوند.">
                            <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg></x-slot:icon>
                            <x-slot:actions>
                                <a href="{{ route('reseller.invoices.index') }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60 transition-colors">
                                    پاک کردن فیلترها
                                </a>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    @else
                        <x-ui.empty-state title="هیچ فاکتوری یافت نشد"
                                          description="شما هنوز هیچ فاکتوری ثبت نکرده‌اید.">
                            <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg></x-slot:icon>
                            <x-slot:actions>
                                <a href="{{ route('reseller.invoices.create') }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                                    <span>ثبت اولین سفارش</span>
                                </a>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    @endif
                </div>
            @else
                {{-- Desktop table (>= md) --}}
                <div class="hidden md:block overflow-x-auto scrollbar-thin">
                    <table class="w-full text-right text-sm">
                        <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs">
                            <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start"><x-resellerhub::sort-header col="invoice_number" label="شماره فاکتور"/></th>
                            <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start"><x-resellerhub::sort-header col="subaccount" label="زیرمجموعه"/></th>
                            <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start"><x-resellerhub::sort-header col="total" label="مبلغ کل"/></th>
                            <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start"><x-resellerhub::sort-header col="status" label="وضعیت فاکتور"/></th>
                            <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start"><x-resellerhub::sort-header col="issue_date" label="تاریخ صدور"/></th>
                            <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start"><x-resellerhub::sort-header col="due_date" label="تاریخ سررسید"/></th>
                            <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-end">عملیات</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                        @foreach($invoices as $invoice)
                            @php($r = $invRow($invoice))
                            <tr class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors">
                                <td class="py-4 px-4 sm:px-5">
                                    <a href="{{ route('reseller.invoices.show', $invoice->id) }}"
                                       class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums whitespace-nowrap transition-colors">
                                        {{ $faNum($invoice->invoice_number) }}
                                    </a>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        @if($r['kind'])
                                            <x-ui.badge :variant="$r['kind'][1]">{{ $r['kind'][0] }}</x-ui.badge>
                                        @endif
                                        @if($invoice->items->count() > 0)
                                            <span class="text-[11px] text-gray-400">{{ $faNum($invoice->items->count()) }} قلم خدمات</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="py-4 px-4 sm:px-5">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        @if($invoice->tenant)
                                            <a href="{{ route('reseller.tenants.show', $invoice->tenant_id) }}" title="سامانه: {{ $invoice->tenant->name }}"
                                               class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate max-w-[220px] transition-colors">{{ $invoice->sub_account_name ?: $invoice->tenant->name }}</a>
                                        @else
                                            <span class="font-bold text-sm text-gray-900 dark:text-white truncate max-w-[220px]" title="{{ $invoice->sub_account_name }}">{{ $invoice->sub_account_name ?: '—' }}</span>
                                        @endif
                                        <x-ui.badge :variant="$r['online'] ? 'purple' : 'neutral'">{{ $r['online'] ? 'خرید از سایت' : 'ثبت دستی' }}</x-ui.badge>
                                    </div>
                                    @if($invoice->sub_account_mobile)
                                        <div class="mt-2 text-xs text-gray-500 dark:text-gray-400 tabular-nums" dir="ltr" style="text-align: right">{{ $faNum($invoice->sub_account_mobile) }}</div>
                                    @elseif($invoice->sub_account_email)
                                        <div class="mt-2 text-xs text-gray-400 truncate max-w-[220px]" dir="ltr" style="text-align: right" title="{{ $invoice->sub_account_email }}">{{ $invoice->sub_account_email }}</div>
                                    @endif
                                </td>
                                <td class="py-4 px-4 sm:px-5 whitespace-nowrap">
                                    <x-ui.price :amount="$invoice->total" :currency="$currencyLabel" :free-label="null" />
                                    @if($r['remaining'] <= 0 && $invoice->total > 0)
                                        <div class="mt-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">تسویه کامل</div>
                                    @elseif($invoice->paid_amount > 0)
                                        <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 tabular-nums">پرداخت‌شده: {{ $faNum(number_format($invoice->paid_amount)) }} <span class="text-[10px]">{{ $currencyLabel }}</span></div>
                                        <div class="text-[11px] font-bold text-amber-600 dark:text-amber-400 tabular-nums">مانده: {{ $faNum(number_format($r['remaining'])) }} <span class="text-[10px] font-medium">{{ $currencyLabel }}</span></div>
                                    @endif
                                </td>
                                <td class="py-4 px-4 sm:px-5">
                                    <x-ui.badge :variant="$r['variant']" size="md">{{ $invoice->status_label }}</x-ui.badge>
                                </td>
                                <td class="py-4 px-4 sm:px-5 whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ $faNum($invoice->jalali_issue_date ?: '—') }}</td>
                                <td class="py-4 px-4 sm:px-5 whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ $faNum($invoice->jalali_due_date ?: '—') }}</td>
                                <td class="py-4 px-4 sm:px-5 text-end whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if($r['remaining'] > 0 && !$r['canceled'])
                                            <a href="{{ route('reseller.invoices.payment', $invoice->id) }}" title="ثبت پرداخت"
                                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white dark:bg-emerald-950/60 dark:hover:bg-emerald-600 dark:text-emerald-300 dark:hover:text-white text-xs font-bold transition-colors">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['pay'] }}"/></svg>
                                                <span>ثبت پرداخت</span>
                                            </a>
                                        @endif
                                        <x-ui.action-button :href="route('reseller.invoices.show', $invoice->id)" title="مشاهده" variant="indigo">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>
                                        </x-ui.action-button>
                                        <x-ui.action-button :href="route('reseller.invoices.print', $invoice->id)" target="_blank" title="دانلود / چاپ فاکتور" variant="sky">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['print'] }}"/></svg>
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
                    @foreach($invoices as $invoice)
                        @php($r = $invRow($invoice))
                        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                            <div class="p-3.5 bg-gray-50/60 dark:bg-gray-900/35 border-b border-gray-100 dark:border-gray-700/40 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('reseller.invoices.show', $invoice->id) }}"
                                       class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums whitespace-nowrap transition-colors">
                                        {{ $faNum($invoice->invoice_number) }}
                                    </a>
                                    @if($r['kind'])
                                        <x-ui.badge :variant="$r['kind'][1]">{{ $r['kind'][0] }}</x-ui.badge>
                                    @endif
                                </div>
                                <x-ui.badge :variant="$r['variant']" class="shrink-0">{{ $invoice->status_label }}</x-ui.badge>
                            </div>

                            <div class="p-3.5 space-y-3 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        @if($invoice->tenant)
                                            <a href="{{ route('reseller.tenants.show', $invoice->tenant_id) }}" class="block font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate">{{ $invoice->sub_account_name ?: $invoice->tenant->name }}</a>
                                        @else
                                            <div class="font-bold text-gray-900 dark:text-white truncate">{{ $invoice->sub_account_name ?: '—' }}</div>
                                        @endif
                                        @if($invoice->sub_account_mobile)
                                            <div class="mt-1.5 text-gray-500 dark:text-gray-400 tabular-nums" dir="ltr" style="text-align: right">{{ $faNum($invoice->sub_account_mobile) }}</div>
                                        @elseif($invoice->sub_account_email)
                                            <div class="mt-1.5 text-gray-400 truncate" dir="ltr" style="text-align: right">{{ $invoice->sub_account_email }}</div>
                                        @endif
                                    </div>
                                    <x-ui.badge :variant="$r['online'] ? 'purple' : 'neutral'" class="shrink-0">{{ $r['online'] ? 'خرید از سایت' : 'ثبت دستی' }}</x-ui.badge>
                                </div>


                                <div class="flex flex-wrap items-end justify-between gap-x-3 gap-y-1.5 pt-3 border-t border-gray-100 dark:border-gray-700/40">
                                    <div>
                                        <span class="block text-[11px] text-gray-400 mb-0.5">مبلغ کل</span>
                                        <x-ui.price :amount="$invoice->total" :currency="$currencyLabel" :free-label="null" />
                                    </div>
                                    @if($r['canceled'])
                                        <span class="font-bold text-rose-600 dark:text-rose-400">لغو شده</span>
                                    @elseif($r['remaining'] <= 0 && $invoice->total > 0)
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400">تسویه کامل</span>
                                    @elseif($invoice->paid_amount > 0)
                                        <div class="text-end">
                                            <span class="block text-[11px] text-amber-600 dark:text-amber-400 mb-0.5">مانده (پرداختی: {{ $faNum(number_format($invoice->paid_amount)) }})</span>
                                            <span class="font-black text-amber-700 dark:text-amber-400 tabular-nums">{{ $faNum(number_format($r['remaining'])) }} <span class="text-[10px] font-medium">{{ $currencyLabel }}</span></span>
                                        </div>
                                    @else
                                        <span class="font-bold text-amber-600 dark:text-amber-400">در انتظار پرداخت</span>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-gray-500 dark:text-gray-400">
                                    <span>صدور: <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $faNum($invoice->jalali_issue_date ?: '—') }}</span></span>
                                    <span>سررسید: <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $faNum($invoice->jalali_due_date ?: '—') }}</span></span>
                                </div>
                            </div>

                            <div class="p-3 bg-gray-50/60 dark:bg-gray-900/35 border-t border-gray-100 dark:border-gray-700/40 flex items-center gap-2">
                                @if($r['remaining'] > 0 && !$r['canceled'])
                                    <a href="{{ route('reseller.invoices.payment', $invoice->id) }}"
                                       class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white dark:bg-emerald-950/60 dark:hover:bg-emerald-600 dark:text-emerald-300 dark:hover:text-white text-xs font-bold transition-colors">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['pay'] }}"/></svg>
                                        <span>ثبت پرداخت</span>
                                    </a>
                                @endif
                                <a href="{{ route('reseller.invoices.show', $invoice->id) }}"
                                   class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white dark:bg-indigo-950/60 dark:hover:bg-indigo-600 dark:text-indigo-300 dark:hover:text-white text-xs font-bold transition-colors">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>
                                    <span>مشاهده</span>
                                </a>
                                <a href="{{ route('reseller.invoices.print', $invoice->id) }}" target="_blank" title="چاپ فاکتور" aria-label="چاپ فاکتور"
                                   class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-sky-600 transition-colors shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['print'] }}"/></svg>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$invoices" item-label="فاکتور" />
            @endif
        </div>

        @include('resellerhub::partials.prevent-double-submit')
    </div>
@endsection
