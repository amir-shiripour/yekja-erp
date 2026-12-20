@php
    use Modules\ResellerHub\App\Models\ResellerSetting;
@endphp
@extends('layouts.user')
@section('title', 'مدیریت سفارشات')

@php
    $resellerId    = $reseller->id ?? (auth()->user()?->reseller?->id ?? 0);
    $currency      = $currency ?? ($settings['currency'] ?? ResellerSetting::getCurrencyForReseller($resellerId));
    $currencyLabel = $currencyLabel ?? reseller_currency_label($currency);
    $faNum         = $faNum ?? fn ($str) => reseller_fa_num($str);

    $ordStatusOptions = array_merge(
        [['value' => '', 'label' => 'همه وضعیت‌ها']],
        array_map(fn ($st) => ['value' => (string) $st->id, 'label' => $st->name], $statuses)
    );
    $ordPackageOptions = array_merge(
        [['value' => '', 'label' => 'همه پکیج‌ها']],
        $packages->map(fn ($pkg) => ['value' => (string) $pkg->id, 'label' => $pkg->name])->all()
    );
    $ordSourceOptions = [
        ['value' => '', 'label' => 'همه روش‌ها'],
        ['value' => 'online', 'label' => 'خرید از سایت'],
        ['value' => 'manual', 'label' => 'ثبت دستی'],
    ];
    $ordSortOptions = [
        ['value' => 'latest', 'label' => 'جدیدترین (پیش‌فرض)'],
        ['value' => 'oldest', 'label' => 'قدیمی‌ترین'],
        ['value' => 'renewal_date_asc', 'label' => 'تاریخ تمدید (نزدیک‌ترین)'],
        ['value' => 'renewal_date_desc', 'label' => 'تاریخ تمدید (دورترین)'],
        ['value' => 'issue_date_desc', 'label' => 'تاریخ صدور (جدیدترین)'],
        ['value' => 'issue_date_asc', 'label' => 'تاریخ صدور (قدیمی‌ترین)'],
        ['value' => 'amount_desc', 'label' => 'مبلغ نهایی (بیشترین)'],
        ['value' => 'amount_asc', 'label' => 'مبلغ نهایی (کمترین)'],
        ['value' => 'order_number_asc', 'label' => 'شماره سفارش (صعودی)'],
        ['value' => 'order_number_desc', 'label' => 'شماره سفارش (نزولی)'],
    ];
    $ordHasFilters = request()->hasAny(['search', 'status', 'package_id', 'source', 'sort_by', 'sort_order']);
    $ordActiveFilters = count(array_filter(request()->only(['search', 'status', 'package_id', 'source', 'sort_by']), fn ($v, $k) => $v !== null && $v !== '' && !($k === 'sort_by' && $v === 'latest'), ARRAY_FILTER_USE_BOTH));

    // per-row presentation shared by the table and the mobile cards
    $ordRow = function ($order) {
        $invoice = $order->invoice;
        $pkg = $order->isCustomPackage() ? null : ($order->package ?? $invoice?->package);

        return [
            'invoice' => $invoice,
            'customer' => $order->sub_account_name ?: 'نامشخص',
            'start' => $order->start_date ?: ($invoice ? $invoice->issue_date : $order->created_at),
            'renewalDate' => $order->renewal_date ?: $order->end_date,
            'final' => $invoice ? $invoice->total : $order->total_amount,
            'renewalPrice' => $order->renewal_price > 0 ? $order->renewal_price : $order->total_amount,
            'cycle' => $order->billing_cycle ? ($order->billing_cycle_label ?: reseller_duration_label($order->billing_cycle)) : null,
            'pkg' => $pkg,
            'pkgName' => $pkg?->name ?? 'سفارش سامانه',
            'variant' => $order->status_enum?->color() ?? 'gray',
            'online' => $order->isOnlinePurchase(),
        ];
    };
    $icon = [
        'order' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
        'invoice' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'view' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
        'plus' => 'M12 4v16m8-8H4',
        'tenant' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'user' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    ];
    $money = fn ($v) => new \Illuminate\Support\HtmlString('<span class="whitespace-nowrap"><span class="tabular-nums">' . e($faNum(number_format((float) $v))) . '</span> <span class="text-[0.75em] font-medium text-gray-400">' . e($currencyLabel) . '</span></span>');
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8">

        {{-- Header (admin-pro hero box) --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
            <div class="flex items-center justify-between gap-3 sm:gap-6">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['order'] }}"/></svg>
                    </span>
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight whitespace-nowrap">مدیریت سفارشات</h1>
                </div>

                {{-- Action bar: icon-only on mobile, labelled from sm up --}}
                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-ui.filter-trigger target="orders-filter" :active-count="$ordActiveFilters" />

                    @include('resellerhub::partials.quick-access')

                    <a href="{{ route('reseller.invoices.create') }}" title="سفارش جدید" aria-label="سفارش جدید"
                       class="group inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors shrink-0 whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0 transition-transform group-hover:rotate-90" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                        <span class="hidden sm:inline">سفارش جدید</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Summary strip --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300! max-sm:[&>*]:flex-row-reverse! max-sm:[&>*]:justify-end! max-sm:[&>*]:text-start! max-sm:[&_.leading-snug]:order-0! max-sm:[&_.leading-snug]:mt-0! max-sm:[&>*>div>div]:justify-start! max-sm:[&>*>div>div]:mt-1! max-sm:[&>*>div:first-child]:flex-1! max-sm:[&>*>div:first-child]:w-auto!">
            <x-ui.kpi-card label="کل سفارشات" :value="$faNum(number_format($totalOrders ?? 0))" unit="سفارش">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['order'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="سفارشات فعال" variant="emerald" :value="$faNum(number_format($activeOrders ?? 0))" unit="فعال">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="در انتظار پرداخت" variant="amber" :value="$faNum(number_format($pendingOrders ?? 0))" unit="در انتظار">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="گردش مالی موفق" variant="sky" :value="$faNum(number_format($totalSales ?? 0))" :unit="$currencyLabel">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg></x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Filters: inline card on desktop, bottom sheet on mobile via the header trigger --}}
        <form method="GET" action="{{ route('reseller.orders.index') }}">
            @if(request('sort_order'))
                <input type="hidden" name="sort_order" value="{{ request('sort_order') }}">
            @endif
            <x-ui.filter-bar id="orders-filter" title="فیلتر و جستجوی سفارشات" grid-class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-12 gap-3 items-center">
                <div class="sm:col-span-2 {{ $ordHasFilters ? 'xl:col-span-2' : 'xl:col-span-3' }}">
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}"
                               placeholder="جستجو: کاربر زیرمجموعه، شماره سفارش، سامانه..."
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 ps-10 pe-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-xs placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-colors">
                    </div>
                </div>
                <div class="sm:col-span-1 xl:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="status" :options="$ordStatusOptions" :value="(string) request('status', '')"
                                 placeholder="همه وضعیت‌ها" :searchable="false" :clearable="false" />
                </div>
                <div class="sm:col-span-1 xl:col-span-2 [&_.truncate]:text-[11px]!">
                    {{-- packages can number in the hundreds: searchable --}}
                    <x-ui.select name="package_id" :options="$ordPackageOptions" :value="(string) request('package_id', '')"
                                 placeholder="همه پکیج‌ها" :searchable="true" :clearable="false" />
                </div>
                <div class="sm:col-span-1 xl:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="source" :options="$ordSourceOptions" :value="(string) request('source', '')"
                                 placeholder="همه روش‌ها" :searchable="false" :clearable="false" />
                </div>
                <div class="sm:col-span-1 xl:col-span-2 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="sort_by" :options="$ordSortOptions" :value="(string) request('sort_by', 'latest')"
                                 :searchable="false" :clearable="false" />
                </div>
                <div class="sm:col-span-2 {{ $ordHasFilters ? 'xl:col-span-2' : 'xl:col-span-1' }} flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span class="xl:hidden 2xl:inline">فیلتر</span>
                    </button>
                    @if($ordHasFilters)
                        <a href="{{ route('reseller.orders.index') }}" title="پاک کردن فیلترها" aria-label="پاک کردن فیلترها"
                           class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- Mobile/tablet: heading and cards sit directly on the page; the white box starts at xl --}}
        <div class="xl:bg-white xl:dark:bg-gray-800 xl:rounded-2xl xl:border xl:border-gray-100 xl:dark:border-gray-700/50 xl:shadow-xs xl:overflow-hidden">
            <div class="pb-3 xl:px-6 xl:py-4 xl:border-b xl:border-gray-100 xl:dark:border-gray-700/40 flex items-center gap-2">
                <span class="text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['order'] }}"/></svg>
                </span>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">فهرست سفارشات</h2>
            </div>

            @if($orders->isEmpty())
                <div class="xl:p-6">
                    <x-ui.empty-state title="سفارشی یافت نشد"
                                      description="هنوز سفارشی ثبت نشده است یا با فیلترهای انتخابی شما همخوانی ندارد.">
                        <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['order'] }}"/></svg></x-slot:icon>
                        <x-slot:actions>
                            @if($ordHasFilters)
                                <a href="{{ route('reseller.orders.index') }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60 transition-colors">
                                    پاک کردن فیلترها
                                </a>
                            @else
                                <a href="{{ route('reseller.invoices.create') }}"
                                   class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-xs transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                                    <span>ثبت سفارش جدید</span>
                                </a>
                            @endif
                        </x-slot:actions>
                    </x-ui.empty-state>
                </div>
            @else
                {{-- Desktop table (>= xl); the details column stays pinned if it still overflows --}}
                <div class="hidden xl:block overflow-x-auto scrollbar-thin">
                    <table class="w-full text-right text-sm">
                        <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs">
                            <th scope="col" class="py-3.5 px-3 xl:px-4 font-bold text-start leading-snug"><x-resellerhub::sort-header col="service" label="سرویس و کاربر زیرمجموعه"/></th>
                            <th scope="col" class="py-3.5 px-3 xl:px-4 font-bold text-start whitespace-nowrap">منبع</th>
                            <th scope="col" class="py-3.5 px-3 xl:px-4 font-bold text-start leading-snug"><x-resellerhub::sort-header col="invoice" label="شماره فاکتور"/></th>
                            <th scope="col" class="py-3.5 px-3 xl:px-4 font-bold text-start leading-snug"><x-resellerhub::sort-header col="renewal_price" label="دوره و مبلغ تمدید"/></th>
                            <th scope="col" class="py-3.5 px-3 xl:px-4 font-bold text-start leading-snug"><x-resellerhub::sort-header col="total_amount" label="مبلغ نهایی سرویس"/></th>
                            <th scope="col" class="py-3.5 px-3 xl:px-4 font-bold text-start leading-snug"><x-resellerhub::sort-header col="issue_date" label="تاریخ صدور"/></th>
                            <th scope="col" class="py-3.5 px-3 xl:px-4 font-bold text-start leading-snug"><x-resellerhub::sort-header col="renewal_date" label="تاریخ تمدید"/></th>
                            <th scope="col" class="py-3.5 px-3 xl:px-4 font-bold text-start leading-snug"><x-resellerhub::sort-header col="status" label="وضعیت"/></th>
                            <th scope="col" class="sticky left-0 shadow-[8px_0_8px_-8px_rgb(0_0_0/0.12)] bg-[color-mix(in_oklab,var(--color-gray-50)_60%,white)] dark:bg-[color-mix(in_oklab,var(--color-gray-900)_35%,var(--color-gray-800))] py-3.5 px-3 xl:px-4 font-bold whitespace-nowrap text-end">جزئیات</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                        @foreach($orders as $order)
                            @php($r = $ordRow($order))
                            <tr class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors">
                                <td class="py-4 px-3 xl:px-4">
                                    <div class="min-w-0">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <a href="{{ route('reseller.orders.show', $order->id) }}"
                                                   class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 truncate max-w-[180px] transition-colors" title="{{ $r['pkgName'] }}">{{ $r['pkgName'] }}</a>
                                            </div>
                                            @if($order->tenant)
                                                <a href="{{ route('reseller.tenants.show', $order->tenant_id) }}" title="{{ $order->tenant->name }}"
                                                   class="mt-1.5 flex items-center gap-1 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline min-w-0">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tenant'] }}"/></svg>
                                                    <span class="truncate max-w-[180px]">{{ $order->tenant->subdomain }}</span>
                                                </a>
                                            @endif
                                            <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-0.5 text-xs text-gray-500 dark:text-gray-400 min-w-0">
                                                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg>
                                                <span class="truncate max-w-[140px]" title="{{ $r['customer'] }}">{{ $r['customer'] }}</span>
                                                <span class="text-gray-300 dark:text-gray-600">•</span>
                                                <span class="text-gray-400 tabular-nums whitespace-nowrap">{{ $faNum($order->order_number) }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-3 xl:px-4 whitespace-nowrap">
                                    <x-ui.badge :variant="$r['online'] ? 'purple' : 'gray'" class="text-[10px]! px-2!">{{ $r['online'] ? 'خرید از سایت' : 'ثبت دستی' }}</x-ui.badge>
                                </td>
                                <td class="py-4 px-3 xl:px-4 whitespace-nowrap">
                                    @if($r['invoice'])
                                        <a href="{{ route('reseller.invoices.show', $r['invoice']->id) }}"
                                           class="text-xs font-bold text-gray-700 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums transition-colors">{{ $faNum($r['invoice']->invoice_number) }}</a>
                                    @else
                                        <span class="text-xs text-gray-400">بدون فاکتور</span>
                                    @endif
                                </td>
                                <td class="py-4 px-3 xl:px-4 whitespace-nowrap">
                                    @if($r['cycle'] && $r['renewalPrice'] > 0)
                                        <div class="font-bold text-sm text-gray-900 dark:text-white">{{ $money($r['renewalPrice']) }}</div>
                                        <x-ui.badge variant="indigo" class="mt-1 text-[10px]! px-2!">{{ $r['cycle'] }}</x-ui.badge>
                                    @else
                                        <span class="text-xs text-gray-400">بدون تمدید</span>
                                    @endif
                                </td>
                                <td class="py-4 px-3 xl:px-4 whitespace-nowrap font-bold text-sm text-gray-900 dark:text-white">{{ $money($r['final']) }}</td>
                                <td class="py-4 px-3 xl:px-4 whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ $r['start'] ? reseller_format_jalali($r['start']) : '—' }}</td>
                                <td class="py-4 px-3 xl:px-4 whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ $r['renewalDate'] ? reseller_format_jalali($r['renewalDate']) : '—' }}</td>
                                <td class="py-4 px-3 xl:px-4">
                                    <x-ui.badge :variant="$r['variant']" class="text-[10px]! px-2!">{{ $order->status_label }}</x-ui.badge>
                                </td>
                                <td class="sticky left-0 shadow-[8px_0_8px_-8px_rgb(0_0_0/0.12)] bg-white dark:bg-gray-800 py-4 px-3 xl:px-4 text-end">
                                    <x-ui.action-button :href="route('reseller.orders.show', $order->id)" title="جزئیات سفارش" variant="indigo">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>
                                    </x-ui.action-button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile/tablet cards (< xl): 2 columns from md --}}
                <div class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3.5 [&>*]:min-w-0">
                    @foreach($orders as $order)
                        @php($r = $ordRow($order))
                        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                            <div class="p-3.5 bg-gray-50/60 dark:bg-gray-900/35 border-b border-gray-100 dark:border-gray-700/40 flex items-start justify-between gap-3">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="min-w-0">
                                        <a href="{{ route('reseller.orders.show', $order->id) }}"
                                           class="block font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 break-words transition-colors">{{ $r['pkgName'] }}</a>
                                        <span class="block mt-0.5 text-[11px] text-gray-400 tabular-nums">{{ $faNum($order->order_number) }}</span>
                                    </div>
                                </div>
                                <x-ui.badge :variant="$r['variant']" class="shrink-0">{{ $order->status_label }}</x-ui.badge>
                            </div>

                            <div class="p-3.5 space-y-3 text-xs">
                                <dl class="space-y-4">
                                    <div class="flex items-center justify-between gap-2">
                                        <dt class="text-gray-500 dark:text-gray-400 shrink-0">کاربر زیرمجموعه:</dt>
                                        <dd class="flex items-center gap-1.5 min-w-0">
                                            <span class="font-bold text-gray-900 dark:text-white truncate">{{ $r['customer'] }}</span>
                                            <x-ui.badge :variant="$r['online'] ? 'purple' : 'gray'" class="shrink-0">{{ $r['online'] ? 'خرید از سایت' : 'ثبت دستی' }}</x-ui.badge>
                                        </dd>
                                    </div>
                                    @if($order->tenant)
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-500 dark:text-gray-400 shrink-0">سامانه:</dt>
                                            <dd class="min-w-0"><a href="{{ route('reseller.tenants.show', $order->tenant_id) }}" class="block font-bold text-indigo-600 dark:text-indigo-400 hover:underline truncate">{{ $order->tenant->subdomain }}</a></dd>
                                        </div>
                                    @endif
                                    @if($r['invoice'])
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-500 dark:text-gray-400 shrink-0">شماره فاکتور:</dt>
                                            <dd><a href="{{ route('reseller.invoices.show', $r['invoice']->id) }}" class="font-bold text-gray-700 dark:text-gray-300 hover:text-indigo-600 tabular-nums">{{ $faNum($r['invoice']->invoice_number) }}</a></dd>
                                        </div>
                                    @endif
                                </dl>

                                <div class="flex flex-wrap items-end justify-between gap-x-3 gap-y-1.5 pt-3 border-t border-gray-100 dark:border-gray-700/40">
                                    <div>
                                        <span class="block text-[11px] text-gray-400 mb-2">مبلغ نهایی سرویس</span>
                                        <span class="text-sm font-black text-gray-900 dark:text-white">{{ $money($r['final']) }}</span>
                                    </div>
                                    <div class="text-end">
                                        <span class="block text-[11px] text-gray-400 mb-2">تمدید {{ $r['cycle'] }}</span>
                                        @if($r['cycle'] && $r['renewalPrice'] > 0)
                                            <span class="font-bold text-gray-900 dark:text-white">{{ $money($r['renewalPrice']) }}</span>
                                        @else
                                            <span class="font-bold text-gray-400">بدون تمدید</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-gray-500 dark:text-gray-400">
                                    <span>صدور: <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $r['start'] ? reseller_format_jalali($r['start']) : '—' }}</span></span>
                                    <span>تمدید: <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $r['renewalDate'] ? reseller_format_jalali($r['renewalDate']) : '—' }}</span></span>
                                </div>
                            </div>

                            <div class="p-3 bg-gray-50/60 dark:bg-gray-900/35 border-t border-gray-100 dark:border-gray-700/40 flex items-center gap-2">
                                <a href="{{ route('reseller.orders.show', $order->id) }}"
                                   class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white dark:bg-indigo-950/60 dark:hover:bg-indigo-600 dark:text-indigo-300 dark:hover:text-white text-xs font-bold transition-colors">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>
                                    <span>مشاهده جزئیات</span>
                                </a>
                                @if($r['invoice'])
                                    <a href="{{ route('reseller.invoices.show', $r['invoice']->id) }}"
                                       class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:text-indigo-600 text-xs font-bold transition-colors shrink-0">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>
                                        <span>فاکتور</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-3.5 xl:mt-0">
                    <x-ui.pagination :paginator="$orders" item-label="سفارش" />
                </div>
            @endif
        </div>

        @include('resellerhub::partials.prevent-double-submit')
    </div>
@endsection
