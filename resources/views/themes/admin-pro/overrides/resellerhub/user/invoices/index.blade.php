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
    // column headers send sort_by=total&sort_order=asc; the select works with one value (amount_asc)
    $invSort = (string) (request('sort_by') ?: 'latest');
    $invSortDir = strtolower((string) request('sort_order')) === 'asc' ? 'asc' : 'desc';
    if ($invSort === 'latest' && $invSortDir === 'asc') {
        $invSort = 'oldest';
    } elseif (!in_array($invSort, ['latest', 'oldest'], true) && !preg_match('/_(asc|desc)$/', $invSort)) {
        $invSort .= '_' . $invSortDir;
    }
    $invSort = preg_replace('/^total_/', 'amount_', $invSort);
    if (!in_array($invSort, array_column($invSortOptions, 'value'), true)) {
        $invSortName = ['subaccount' => 'زیرمجموعه', 'status' => 'وضعیت'][preg_replace('/_(asc|desc)$/', '', $invSort)] ?? 'سفارشی';
        $invSortOptions[] = ['value' => $invSort, 'label' => $invSortName . (str_ends_with($invSort, '_asc') ? ' (صعودی)' : ' (نزولی)')];
    }
    $invActiveFilters = count(array_filter(request()->only(['search', 'type', 'status', 'source']), fn ($v) => $v !== null && $v !== '')) + ($invSort !== 'latest' ? 1 : 0);

    // per-row presentation shared by the table and the mobile cards
    $invRow = function ($invoice) use ($faNum) {
        $status = $invoice->status_enum;
        $kind = match (true) {
            $invoice->isUpgrade() => ['ارتقای پکیج', 'emerald'],
            $invoice->isManualRenewal() => ['تمدید دوره‌ای دستی', 'amber'],
            $invoice->isSystemGenerated() || $invoice->isRenewal() => ['تمدید سیستمی', 'indigo'],
            default => null,
        };

        $remaining = $invoice->remainingAmount();
        $canceled = $invoice->isCancelled();

        return [
            'remaining' => $remaining,
            'canceled' => $canceled,
            'payable' => $remaining > 0 && !$canceled,
            'settled' => !$canceled && $remaining <= 0 && $invoice->total > 0,
            'contact' => $invoice->sub_account_mobile ? $faNum($invoice->sub_account_mobile) : $invoice->sub_account_email,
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
        'close' => 'M6 18L18 6M6 6l12 12',
    ];
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:justify-center [&>span]:gap-1.5';
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8">

        {{-- Header (admin-pro hero box) --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-x-6">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>
                    </span>
                    <h1 class="min-w-0 text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">مدیریت فاکتورها</h1>
                </div>

                {{-- Action bar: icon-only on mobile, labelled from sm up --}}
                <div class="flex items-center justify-end gap-2 shrink-0 ms-auto">
                    <x-ui.filter-trigger target="invoices-filter" :active-count="$invActiveFilters" />

                    @include('resellerhub::partials.quick-access')
                </div>
            </div>
        </header>

        {{-- Totals across all matching invoices (independent of pagination) --}}
        {{-- items-start keeps the numbers of a row level when a currency wraps; on mobile 2 per row with the icon in the corner --}}
        <div class="grid grid-cols-1 xl:grid-cols-4 gap-2 sm:gap-4 [&>*]:items-start! [&_p]:text-base! sm:[&_p]:text-xl! [&_p]:break-all [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300! max-sm:[&>*]:relative max-sm:[&>*]:p-3! max-sm:[&>*]:flex-row! max-sm:[&>*]:justify-start! max-sm:[&>*]:text-start! max-sm:[&_.leading-snug]:order-0! max-sm:[&_.leading-snug]:mt-0! max-sm:[&_.leading-snug]:min-h-7 max-sm:[&_.leading-snug]:pe-11 max-sm:[&>*>div>div]:justify-start! max-sm:[&>*>div>div]:mt-1.5! max-sm:[&>*>div:last-child]:absolute max-sm:[&>*>div:last-child]:top-2.5 max-sm:[&>*>div:last-child]:end-2.5 max-sm:[&>*>div:last-child]:size-9! max-sm:[&>*>div:last-child]:rounded-xl! max-sm:[&>*>div:last-child>svg]:size-5!">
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
            @foreach(['type', 'per_page'] as $keep)
                @if(request()->filled($keep))
                    <input type="hidden" name="{{ $keep }}" value="{{ request($keep) }}">
                @endif
            @endforeach
            <x-ui.filter-bar id="invoices-filter" title="فیلتر و جستجوی فاکتورها" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                <div class="sm:col-span-2 lg:col-span-6 xl:col-span-4">
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}" aria-label="جستجوی فاکتورها"
                               placeholder="جستجو: زیرمجموعه، فاکتور، موبایل..."
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 ps-10 pe-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-xs placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-colors">
                    </div>
                </div>
                <div class="lg:col-span-3 xl:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="status" :options="$invStatusOptions" :value="(string) request('status', '')"
                                 placeholder="همه وضعیت‌ها" :searchable="false" :clearable="false" />
                </div>
                <div class="lg:col-span-3 xl:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="source" :options="$invSourceOptions" :value="(string) request('source', '')"
                                 placeholder="همه روش‌ها" :searchable="false" :clearable="false" />
                </div>
                <div class="lg:col-span-6 xl:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="sort_by" :options="$invSortOptions" :value="$invSort"
                                 :searchable="false" :clearable="false" />
                </div>
                <div class="lg:col-span-6 xl:col-span-2 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span>اعمال فیلتر</span>
                    </button>
                    @if($invActiveFilters)
                        <a href="{{ route('reseller.invoices.index') }}" title="حذف فیلترها" aria-label="حذف فیلترها"
                           class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['close'] }}"/></svg>
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- Below xl: heading and cards sit directly on the page; the white box and the table start at xl --}}
        <x-ui.card title="فهرست فاکتورها" body-class="flex-1"
                   header-class="max-xl:px-0! max-xl:pt-0! max-xl:mt-6! max-xl:pb-4! max-xl:border-b-0! max-xl:[&_h2]:text-base! max-xl:[&_svg]:size-5!"
                   class="max-xl:bg-transparent! max-xl:border-0! max-xl:shadow-none! max-xl:rounded-none!">
            <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg></x-slot:icon>

            @if($invoices->isEmpty())
                <div class="xl:p-6">
                    @if($invActiveFilters)
                        <x-ui.empty-state title="هیچ فاکتوری با فیلترهای انتخابی یافت نشد"
                                          description="عبارت جستجو یا فیلترها را تغییر دهید تا نتایج نمایش داده شوند.">
                            <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg></x-slot:icon>
                            <x-slot:actions>
                                <x-ui.link-button tone="gray" :arrow="false" :href="route('reseller.invoices.index')" class="px-4! py-2!">پاک کردن فیلترها</x-ui.link-button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    @else
                        <x-ui.empty-state title="هیچ فاکتوری یافت نشد"
                                          description="شما هنوز هیچ فاکتوری ثبت نکرده‌اید.">
                            <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg></x-slot:icon>
                            <x-slot:actions>
                                <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' px-4! py-2!'" :href="route('reseller.invoices.create')">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>صدور اولین فاکتور
                                </x-ui.link-button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    @endif
                </div>
            @else
                {{-- Desktop table (>= xl) --}}
                <div class="hidden xl:block overflow-x-auto scrollbar-thin">
                    <table class="w-full text-right text-sm">
                        <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs [&>th]:py-3.5 [&>th]:px-3 min-[1400px]:[&>th]:px-4 2xl:[&>th]:px-5 [&>th]:font-bold [&>th]:whitespace-nowrap">
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="invoice_number" label="شماره فاکتور"/></th>
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="subaccount" label="زیرمجموعه"/></th>
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="total" label="مبلغ کل"/></th>
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="status" label="وضعیت"/></th>
                            <th scope="col" class="text-start">
                                <span class="inline-flex items-center gap-1.5"><x-resellerhub::sort-header col="issue_date" label="صدور"/><span class="text-gray-300 dark:text-gray-600">/</span><x-resellerhub::sort-header col="due_date" label="سررسید"/></span>
                            </th>
                            <th scope="col" class="text-end">عملیات</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                        @foreach($invoices as $invoice)
                            @php($r = $invRow($invoice))
                            <tr class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors [&>td]:py-4 [&>td]:px-3 min-[1400px]:[&>td]:px-4 2xl:[&>td]:px-5">
                                <td>
                                    <a href="{{ route('reseller.invoices.show', $invoice->id) }}"
                                       class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums whitespace-nowrap transition-colors">{{ $faNum($invoice->invoice_number) }}</a>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                        @if($r['kind'])
                                            <x-ui.badge :variant="$r['kind'][1]" class="text-[10px]!">{{ $r['kind'][0] }}</x-ui.badge>
                                        @endif
                                        @if($invoice->items->count() > 0)
                                            <span class="text-[11px] text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $faNum($invoice->items->count()) }} قلم خدمات</span>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        @if($invoice->tenant)
                                            <a href="{{ route('reseller.tenants.show', $invoice->tenant_id) }}" title="{{ $invoice->sub_account_name ?: $invoice->tenant->name }} (سامانه: {{ $invoice->tenant->name }})"
                                               class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate max-w-[130px] 2xl:max-w-[220px] transition-colors">{{ $invoice->sub_account_name ?: $invoice->tenant->name }}</a>
                                        @else
                                            <span class="font-bold text-sm text-gray-900 dark:text-white truncate max-w-[130px] 2xl:max-w-[220px]" title="{{ $invoice->sub_account_name }}">{{ $invoice->sub_account_name ?: '—' }}</span>
                                        @endif
                                        <x-ui.badge :variant="$r['online'] ? 'purple' : 'neutral'" class="shrink-0 text-[10px]!">{{ $r['online'] ? 'خرید از سایت' : 'ثبت دستی' }}</x-ui.badge>
                                    </div>
                                    @if($r['contact'])
                                        <div class="mt-1.5 text-xs text-gray-500 dark:text-gray-400 tabular-nums truncate max-w-[220px] text-right" dir="ltr" title="{{ $r['contact'] }}">{{ $r['contact'] }}</div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <x-ui.money class="font-bold text-sm text-gray-900 dark:text-white" :amount="$invoice->total" :currency="$currencyLabel" />
                                    @if($r['settled'])
                                        <div class="mt-1.5 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">تسویه کامل</div>
                                    @elseif($invoice->paid_amount > 0)
                                        <div class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">پرداخت‌شده: <x-ui.money :amount="$invoice->paid_amount" :currency="$currencyLabel" /></div>
                                        @unless($r['canceled'])
                                            <div class="mt-1 text-[11px] font-bold text-amber-600 dark:text-amber-400">مانده: <x-ui.money :amount="$r['remaining']" :currency="$currencyLabel" /></div>
                                        @endunless
                                    @endif
                                </td>
                                <td>
                                    <x-ui.badge :variant="$r['variant']">{{ $invoice->status_label }}</x-ui.badge>
                                </td>
                                <td class="whitespace-nowrap text-[11px] text-gray-500 dark:text-gray-400">
                                    <div class="flex items-center justify-between gap-2 w-fit min-w-28">صدور <span class="text-xs font-medium text-gray-700 dark:text-gray-300 tabular-nums">{{ $faNum($invoice->jalali_issue_date ?: '—') }}</span></div>
                                    <div class="mt-1.5 flex items-center justify-between gap-2 w-fit min-w-28">سررسید <span class="text-xs font-medium text-gray-700 dark:text-gray-300 tabular-nums">{{ $faNum($invoice->jalali_due_date ?: '—') }}</span></div>
                                </td>
                                <td class="text-end whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        @if($r['payable'])
                                            <x-ui.link-button variant="solid" tone="emerald" :arrow="false" :class="$lbIcon . ' max-[1400px]:size-8 max-[1400px]:p-0! max-[1400px]:justify-center max-[1400px]:rounded-full!'"
                                                              :href="route('reseller.invoices.payment', $invoice->id)" title="ثبت پرداخت" aria-label="ثبت پرداخت">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['pay'] }}"/></svg><span class="max-[1400px]:hidden">ثبت پرداخت</span>
                                            </x-ui.link-button>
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

                {{-- Cards (< xl), 2 per row from md --}}
                <div class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3.5 [&>*]:min-w-0">
                    @foreach($invoices as $invoice)
                        @php($r = $invRow($invoice))
                        <x-ui.card body-class="p-3.5 flex-1 space-y-3 text-xs" header-class="px-3.5! py-3! flex-nowrap! items-start! rounded-t-2xl bg-white dark:bg-gray-900" footer-class="p-3!">
                            <x-slot:header>
                                <div class="min-w-0 flex flex-wrap items-center gap-1.5">
                                    <a href="{{ route('reseller.invoices.show', $invoice->id) }}"
                                       class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums break-all transition-colors">{{ $faNum($invoice->invoice_number) }}</a>
                                    @if($r['kind'])
                                        <x-ui.badge :variant="$r['kind'][1]" class="text-[10px]!">{{ $r['kind'][0] }}</x-ui.badge>
                                    @endif
                                </div>
                                <x-ui.badge :variant="$r['variant']" class="shrink-0">{{ $invoice->status_label }}</x-ui.badge>
                            </x-slot:header>

                            <div class="space-y-2.5 [&>div]:flex [&>div]:flex-wrap [&>div]:items-baseline [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1 [&>div>span:first-child]:text-gray-500 dark:[&>div>span:first-child]:text-gray-400">
                                <div>
                                    <span>زیرمجموعه</span>
                                    @if($invoice->tenant)
                                        <a href="{{ route('reseller.tenants.show', $invoice->tenant_id) }}" class="min-w-0 font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 break-words transition-colors">{{ $invoice->sub_account_name ?: $invoice->tenant->name }}</a>
                                    @else
                                        <span class="min-w-0 font-bold text-gray-900 dark:text-white break-words">{{ $invoice->sub_account_name ?: '—' }}</span>
                                    @endif
                                </div>
                                @if($r['contact'])
                                    <div>
                                        <span>{{ $invoice->sub_account_mobile ? 'موبایل' : 'ایمیل' }}</span>
                                        <span class="min-w-0 font-bold text-gray-700 dark:text-gray-300 tabular-nums break-all" dir="ltr">{{ $r['contact'] }}</span>
                                    </div>
                                @endif
                                <div>
                                    <span>منبع</span>
                                    <x-ui.badge :variant="$r['online'] ? 'purple' : 'neutral'" class="text-[10px]!">{{ $r['online'] ? 'خرید از سایت' : 'ثبت دستی' }}</x-ui.badge>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-gray-100 dark:border-gray-700/40 space-y-2.5 [&>div]:flex [&>div]:flex-wrap [&>div]:items-baseline [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1 [&>div>span:first-child]:text-gray-500 dark:[&>div>span:first-child]:text-gray-400">
                                <div>
                                    <span>مبلغ کل</span>
                                    <span class="inline-flex flex-wrap items-baseline gap-x-2">
                                        @if($r['settled'])
                                            <span class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400">تسویه کامل</span>
                                        @endif
                                        <x-ui.money class="font-black text-sm text-gray-900 dark:text-white" :amount="$invoice->total" :currency="$currencyLabel" />
                                    </span>
                                </div>
                                @if(!$r['settled'] && $invoice->paid_amount > 0)
                                    <div>
                                        <span>پرداخت‌شده</span>
                                        <x-ui.money class="font-bold text-gray-700 dark:text-gray-300" :amount="$invoice->paid_amount" :currency="$currencyLabel" />
                                    </div>
                                    @unless($r['canceled'])
                                        <div>
                                            <span>مانده</span>
                                            <x-ui.money class="font-bold text-amber-600 dark:text-amber-400" :amount="$r['remaining']" :currency="$currencyLabel" />
                                        </div>
                                    @endunless
                                @endif
                                <div>
                                    <span>تاریخ صدور</span>
                                    <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $faNum($invoice->jalali_issue_date ?: '—') }}</span>
                                </div>
                                <div>
                                    <span>تاریخ سررسید</span>
                                    <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $faNum($invoice->jalali_due_date ?: '—') }}</span>
                                </div>
                            </div>

                            <x-slot:footer>
                                <div class="w-full flex items-center gap-2 [&>*]:justify-center [&>*]:py-2!">
                                    @if($r['payable'])
                                        <x-ui.link-button variant="solid" tone="emerald" :arrow="false" :class="$lbIcon . ' flex-1'" :href="route('reseller.invoices.payment', $invoice->id)">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['pay'] }}"/></svg>ثبت پرداخت
                                        </x-ui.link-button>
                                    @endif
                                    <x-ui.link-button :arrow="false" :class="$lbIcon . ' flex-1'" :href="route('reseller.invoices.show', $invoice->id)">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>مشاهده
                                    </x-ui.link-button>
                                    <x-ui.link-button tone="gray" :arrow="false" :class="$lbIcon" :href="route('reseller.invoices.print', $invoice->id)" target="_blank" title="چاپ فاکتور" aria-label="چاپ فاکتور">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['print'] }}"/></svg>
                                    </x-ui.link-button>
                                </div>
                            </x-slot:footer>
                        </x-ui.card>
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$invoices" item-label="فاکتور" />
            @endif
        </x-ui.card>

        @include('resellerhub::partials.prevent-double-submit')
    </div>
@endsection
