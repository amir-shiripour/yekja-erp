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
    // column headers send sort_by=total_amount&sort_order=asc; the select works with one value (amount_asc)
    $ordSort = (string) (request('sort_by') ?: 'latest');
    $ordSortDir = strtolower((string) request('sort_order')) === 'asc' ? 'asc' : 'desc';
    if ($ordSort === 'latest' && $ordSortDir === 'asc') {
        $ordSort = 'oldest';
    } elseif (!in_array($ordSort, ['latest', 'oldest'], true) && !preg_match('/_(asc|desc)$/', $ordSort)) {
        $ordSort .= '_' . $ordSortDir;
    }
    $ordSort = preg_replace('/^total_amount_/', 'amount_', $ordSort);
    if (!in_array($ordSort, array_column($ordSortOptions, 'value'), true)) {
        $ordSortName = ['service' => 'سرویس', 'invoice' => 'شماره فاکتور', 'renewal_price' => 'مبلغ تمدید', 'status' => 'وضعیت'][preg_replace('/_(asc|desc)$/', '', $ordSort)] ?? 'سفارشی';
        $ordSortOptions[] = ['value' => $ordSort, 'label' => $ordSortName . (str_ends_with($ordSort, '_asc') ? ' (صعودی)' : ' (نزولی)')];
    }
    $ordActiveFilters = count(array_filter(request()->only(['search', 'status', 'package_id', 'source']), fn ($v) => $v !== null && $v !== '')) + ($ordSort !== 'latest' ? 1 : 0);

    // per-row presentation shared by the table and the mobile cards
    $ordRow = function ($order) {
        $invoice = $order->invoice;
        $pkg = $order->isCustomPackage() ? null : ($order->package ?? $invoice?->package);

        $renewalPrice = $order->renewal_price > 0 ? $order->renewal_price : $order->total_amount;

        return [
            'renews' => $order->billing_cycle && $renewalPrice > 0,
            'invoice' => $invoice,
            'customer' => $order->sub_account_name ?: 'نامشخص',
            'start' => $order->start_date ?: ($invoice ? $invoice->issue_date : $order->created_at),
            'renewalDate' => $order->renewal_date ?: $order->end_date,
            'final' => $invoice ? $invoice->total : $order->total_amount,
            'renewalPrice' => $renewalPrice,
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
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:justify-center [&>span]:gap-1.5';
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8">

        {{-- Header (admin-pro hero box) --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-x-6">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['order'] }}"/></svg>
                    </span>
                    <h1 class="min-w-0 text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight">مدیریت سفارشات</h1>
                </div>

                {{-- Action bar: icon-only on mobile, labelled from sm up --}}
                <div class="flex items-center justify-end gap-2 shrink-0 ms-auto">
                    <x-ui.filter-trigger target="orders-filter" :active-count="$ordActiveFilters" />

                    @include('resellerhub::partials.quick-access')
                </div>
            </div>
        </header>

        {{-- Summary strip --}}
        <div class="grid grid-cols-1 xl:grid-cols-4 gap-2 sm:gap-4 [&>*]:items-start! [&_p]:text-base! sm:[&_p]:text-xl! [&_p]:break-all [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300! max-sm:[&>*]:relative max-sm:[&>*]:p-3! max-sm:[&>*]:flex-row! max-sm:[&>*]:justify-start! max-sm:[&>*]:text-start! max-sm:[&_.leading-snug]:order-0! max-sm:[&_.leading-snug]:mt-0! max-sm:[&_.leading-snug]:min-h-7 max-sm:[&_.leading-snug]:pe-11 max-sm:[&>*>div>div]:justify-start! max-sm:[&>*>div>div]:mt-1.5! max-sm:[&>*>div:last-child]:absolute max-sm:[&>*>div:last-child]:top-2.5 max-sm:[&>*>div:last-child]:end-2.5 max-sm:[&>*>div:last-child]:size-9! max-sm:[&>*>div:last-child]:rounded-xl! max-sm:[&>*>div:last-child>svg]:size-5!">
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
            @if(request()->filled('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif
            <x-ui.filter-bar id="orders-filter" title="فیلتر و جستجوی سفارشات" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 xl:grid-cols-[minmax(0,1.7fr)_repeat(4,minmax(0,1fr))_auto] gap-3 items-center">
                <div class="sm:col-span-2 lg:col-span-6 xl:col-span-1">
                    <div class="relative">
                        <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </span>
                        <input type="text" name="search" value="{{ request('search') }}" aria-label="جستجوی سفارشات"
                               placeholder="جستجو: کاربر، سفارش، سامانه..."
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 ps-10 pe-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-xs placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-colors">
                    </div>
                </div>
                <div class="lg:col-span-3 xl:col-span-1 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="status" :options="$ordStatusOptions" :value="(string) request('status', '')"
                                 placeholder="همه وضعیت‌ها" :searchable="false" :clearable="false" />
                </div>
                <div class="lg:col-span-3 xl:col-span-1 [&_.truncate]:text-[11px]!">
                    {{-- packages can number in the hundreds: searchable --}}
                    <x-ui.select name="package_id" :options="$ordPackageOptions" :value="(string) request('package_id', '')"
                                 placeholder="همه پکیج‌ها" :searchable="true" :clearable="false" />
                </div>
                <div class="lg:col-span-4 xl:col-span-1 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="source" :options="$ordSourceOptions" :value="(string) request('source', '')"
                                 placeholder="همه روش‌ها" :searchable="false" :clearable="false" />
                </div>
                <div class="lg:col-span-4 xl:col-span-1 [&_.truncate]:text-[11px]!">
                    <x-ui.select name="sort_by" :options="$ordSortOptions" :value="$ordSort"
                                 :searchable="false" :clearable="false" />
                </div>
                <div class="sm:col-span-2 lg:col-span-4 xl:col-span-1 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/></svg>
                        <span>فیلتر</span>
                    </button>
                    @if($ordActiveFilters)
                        <a href="{{ route('reseller.orders.index') }}" title="پاک کردن فیلترها" aria-label="پاک کردن فیلترها"
                           class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- Below xl: heading and cards sit directly on the page; the white box and the table start at xl --}}
        <x-ui.card title="فهرست سفارشات" body-class="flex-1"
                   header-class="max-xl:px-0! max-xl:pt-0! max-xl:mt-6! max-xl:pb-4! max-xl:border-b-0! max-xl:[&_h2]:text-base! max-xl:[&_svg]:size-5!"
                   class="max-xl:bg-transparent! max-xl:border-0! max-xl:shadow-none! max-xl:rounded-none!">
            <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['order'] }}"/></svg></x-slot:icon>

            @if($orders->isEmpty())
                <div class="xl:p-6">
                    <x-ui.empty-state :title="$ordActiveFilters ? 'هیچ سفارشی با فیلترهای انتخابی یافت نشد' : 'هیچ سفارشی یافت نشد'"
                                      :description="$ordActiveFilters ? 'عبارت جستجو یا فیلترها را تغییر دهید تا نتایج نمایش داده شوند.' : 'هنوز سفارشی ثبت نشده است.'">
                        <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['order'] }}"/></svg></x-slot:icon>
                        <x-slot:actions>
                            @if($ordActiveFilters)
                                <x-ui.link-button tone="gray" :arrow="false" :href="route('reseller.orders.index')" class="px-4! py-2!">پاک کردن فیلترها</x-ui.link-button>
                            @else
                                <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' px-4! py-2!'" :href="route('reseller.invoices.create')">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>ثبت سفارش جدید
                                </x-ui.link-button>
                            @endif
                        </x-slot:actions>
                    </x-ui.empty-state>
                </div>
            @else
                {{-- Desktop table (>= xl); the details column stays pinned if very long amounts make it scroll --}}
                <div class="hidden xl:block overflow-x-auto scrollbar-thin">
                    <table class="w-full text-right text-sm">
                        <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs [&>th]:py-3.5 [&>th]:px-3 min-[1400px]:[&>th]:px-4 2xl:[&>th]:px-5 [&>th]:font-bold [&>th]:whitespace-nowrap">
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="service" label="سرویس و کاربر زیرمجموعه"/></th>
                            <th scope="col" class="text-start">منبع</th>
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="invoice" label="شماره فاکتور"/></th>
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="total_amount" label="مبلغ نهایی"/></th>
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="renewal_price" label="مبلغ تمدید"/></th>
                            <th scope="col" class="text-start">
                                <span class="inline-flex items-center gap-1.5"><x-resellerhub::sort-header col="issue_date" label="صدور"/><span class="text-gray-300 dark:text-gray-600">/</span><x-resellerhub::sort-header col="renewal_date" label="تمدید"/></span>
                            </th>
                            <th scope="col" class="text-start"><x-resellerhub::sort-header col="status" label="وضعیت"/></th>
                            <th scope="col" class="sticky left-0 bg-[color-mix(in_oklab,var(--color-gray-50)_60%,white)] dark:bg-[color-mix(in_oklab,var(--color-gray-900)_35%,var(--color-gray-800))] text-end">جزئیات</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                        @foreach($orders as $order)
                            @php($r = $ordRow($order))
                            <tr class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors [&>td]:py-4 [&>td]:px-3 min-[1400px]:[&>td]:px-4 2xl:[&>td]:px-5">
                                <td>
                                    <a href="{{ route('reseller.orders.show', $order->id) }}" title="{{ $r['pkgName'] }}"
                                       class="block w-fit max-w-[170px] min-[1400px]:max-w-[210px] 2xl:max-w-[320px] truncate font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">{{ $r['pkgName'] }}</a>
                                    <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400 tabular-nums whitespace-nowrap">{{ $faNum($order->order_number) }}</div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs">
                                        <span class="inline-flex items-center gap-1 text-gray-600 dark:text-gray-300" title="{{ $r['customer'] }}">
                                            <svg class="w-3.5 h-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg>
                                            <span class="truncate max-w-[130px] 2xl:max-w-[200px]">{{ $r['customer'] }}</span>
                                        </span>
                                        @if($order->tenant)
                                            <a href="{{ route('reseller.tenants.show', $order->tenant_id) }}" title="{{ $order->tenant->name }}"
                                               class="inline-flex items-center gap-1 font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tenant'] }}"/></svg>
                                                <span class="truncate max-w-[130px] 2xl:max-w-[200px]">{{ $order->tenant->subdomain }}</span>
                                            </a>
                                        @endif
                                    </div>
                                </td>
                                <td><x-ui.badge :variant="$r['online'] ? 'purple' : 'neutral'" class="text-[10px]!">{{ $r['online'] ? 'خرید از سایت' : 'ثبت دستی' }}</x-ui.badge></td>
                                <td class="whitespace-nowrap">
                                    @if($r['invoice'])
                                        <a href="{{ route('reseller.invoices.show', $r['invoice']->id) }}"
                                           class="text-xs font-bold text-gray-700 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums transition-colors">{{ $faNum($r['invoice']->invoice_number) }}</a>
                                    @else
                                        <span class="text-xs text-gray-400">بدون فاکتور</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap"><x-ui.money class="font-bold text-sm text-gray-900 dark:text-white" :amount="$r['final']" :currency="$currencyLabel" /></td>
                                <td class="whitespace-nowrap">
                                    @if($r['renews'])
                                        <x-ui.money class="font-bold text-sm text-gray-900 dark:text-white" :amount="$r['renewalPrice']" :currency="$currencyLabel" />
                                        <div class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">{{ $r['cycle'] }}</div>
                                    @else
                                        <span class="text-xs text-gray-400">بدون تمدید</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap text-[11px] text-gray-500 dark:text-gray-400">
                                    <div class="flex items-center justify-between gap-2 w-fit min-w-24">صدور <span class="text-xs font-medium text-gray-700 dark:text-gray-300 tabular-nums">{{ $r['start'] ? reseller_format_jalali($r['start']) : '—' }}</span></div>
                                    <div class="mt-1.5 flex items-center justify-between gap-2 w-fit min-w-24">تمدید <span class="text-xs font-medium text-gray-700 dark:text-gray-300 tabular-nums">{{ $r['renewalDate'] ? reseller_format_jalali($r['renewalDate']) : '—' }}</span></div>
                                </td>
                                <td><x-ui.badge :variant="$r['variant']">{{ $order->status_label }}</x-ui.badge></td>
                                <td class="sticky left-0 bg-white dark:bg-gray-800 text-end">
                                    <x-ui.action-button :href="route('reseller.orders.show', $order->id)" title="جزئیات سفارش" variant="indigo">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>
                                    </x-ui.action-button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Cards (< xl), 2 per row from md --}}
                <div class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3.5 [&>*]:min-w-0">
                    @foreach($orders as $order)
                        @php($r = $ordRow($order))
                        <x-ui.card body-class="p-3.5 flex-1 space-y-3 text-xs" header-class="px-3.5! py-3! flex-nowrap! items-start! rounded-t-2xl bg-white dark:bg-gray-900" footer-class="p-3!">
                            <x-slot:header>
                                <div class="min-w-0">
                                    <a href="{{ route('reseller.orders.show', $order->id) }}"
                                       class="block font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 break-words transition-colors">{{ $r['pkgName'] }}</a>
                                    <span class="block mt-1 text-[11px] text-gray-500 dark:text-gray-400 tabular-nums break-all">{{ $faNum($order->order_number) }}</span>
                                </div>
                                <x-ui.badge :variant="$r['variant']" class="shrink-0">{{ $order->status_label }}</x-ui.badge>
                            </x-slot:header>

                            <div class="space-y-2.5 [&>div]:flex [&>div]:flex-wrap [&>div]:items-baseline [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1 [&>div>span:first-child]:text-gray-500 dark:[&>div>span:first-child]:text-gray-400">
                                <div>
                                    <span>کاربر زیرمجموعه</span>
                                    <span class="min-w-0 font-bold text-gray-900 dark:text-white break-words">{{ $r['customer'] }}</span>
                                </div>
                                @if($order->tenant)
                                    <a href="{{ route('reseller.tenants.show', $order->tenant_id) }}" title="{{ $order->tenant->name }}"
                                       class="flex items-start gap-1.5 w-full font-bold leading-5 text-indigo-600 dark:text-indigo-400 hover:underline">
                                        <svg class="w-3.5 h-3.5 mt-[3px] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tenant'] }}"/></svg><span class="min-w-0 break-all">{{ $order->tenant->subdomain }}</span>
                                    </a>
                                @endif
                                <div>
                                    <span>منبع</span>
                                    <x-ui.badge :variant="$r['online'] ? 'purple' : 'neutral'" class="text-[10px]!">{{ $r['online'] ? 'خرید از سایت' : 'ثبت دستی' }}</x-ui.badge>
                                </div>
                            </div>

                            <div class="pt-3 border-t border-gray-100 dark:border-gray-700/40 space-y-2.5 [&>div]:flex [&>div]:flex-wrap [&>div]:items-baseline [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1 [&>div>span:first-child]:text-gray-500 dark:[&>div>span:first-child]:text-gray-400">
                                <div>
                                    <span>مبلغ نهایی سرویس</span>
                                    <x-ui.money class="font-black text-sm text-gray-900 dark:text-white" :amount="$r['final']" :currency="$currencyLabel" />
                                </div>
                                <div>
                                    <span>تمدید {{ $r['renews'] ? $r['cycle'] : '' }}</span>
                                    @if($r['renews'])
                                        <x-ui.money class="font-bold text-gray-700 dark:text-gray-300" :amount="$r['renewalPrice']" :currency="$currencyLabel" />
                                    @else
                                        <span class="text-gray-400">بدون تمدید</span>
                                    @endif
                                </div>
                                @if($r['invoice'])
                                    <div>
                                        <span>شماره فاکتور</span>
                                        <a href="{{ route('reseller.invoices.show', $r['invoice']->id) }}" class="font-bold text-gray-700 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums break-all transition-colors">{{ $faNum($r['invoice']->invoice_number) }}</a>
                                    </div>
                                @endif
                                <div>
                                    <span>تاریخ صدور</span>
                                    <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $r['start'] ? reseller_format_jalali($r['start']) : '—' }}</span>
                                </div>
                                <div>
                                    <span>تاریخ تمدید</span>
                                    <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $r['renewalDate'] ? reseller_format_jalali($r['renewalDate']) : '—' }}</span>
                                </div>
                            </div>

                            <x-slot:footer>
                                <div class="w-full flex items-center gap-2 [&>*]:justify-center [&>*]:py-2!">
                                    <x-ui.link-button :arrow="false" :class="$lbIcon . ' flex-1'" :href="route('reseller.orders.show', $order->id)">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>مشاهده جزئیات
                                    </x-ui.link-button>
                                    @if($r['invoice'])
                                        <x-ui.link-button tone="gray" :arrow="false" :class="$lbIcon" :href="route('reseller.invoices.show', $r['invoice']->id)">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>فاکتور
                                        </x-ui.link-button>
                                    @endif
                                </div>
                            </x-slot:footer>
                        </x-ui.card>
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$orders" item-label="سفارش" />
            @endif
        </x-ui.card>

        @include('resellerhub::partials.prevent-double-submit')
    </div>
@endsection
