@php
    use Modules\ResellerHub\App\Enums\InvoiceStatus;
    use Modules\ResellerHub\App\Models\ResellerInvoicePayment;
@endphp

@extends('layouts.user')
@section('title', 'فاکتور: ' . $invoice->invoice_number)

@php
    $currency        = $currency ?? ($settings['currency'] ?? 'toman');
    $currencyLabel   = $currencyLabel ?? reseller_currency_label($currency);
    $faNum           = $faNum ?? fn ($str) => reseller_fa_num($str);
    $remainingAmount = $invoice->remainingAmount();
    $isCanceled      = $invoice->isCancelled();
    $statusLabel     = $invoice->status_label;
    $statusVariant   = $invoice->status_enum === InvoiceStatus::OVERDUE ? 'rose' : ($invoice->status_enum?->color() ?? 'neutral');
    $isItemAddition  = !empty($invoice->meta['is_item_addition']);
    $isRenewal       = !$invoice->isUpgrade() && !$isItemAddition && ($invoice->parent_invoice_id || !empty($invoice->meta['is_renewal']));
    $moduleTitles    = $moduleTitles ?? [];
    $date            = fn ($d) => $faNum($toJalali($d)?->format('Y/m/d') ?? '—');
    // amount + smaller currency label
    $money = fn ($v, $sign = '') => new \Illuminate\Support\HtmlString(
        $sign . '<span class="tabular-nums">' . e($faNum(number_format((float) $v))) . '</span> <span class="text-[0.75em] font-medium opacity-75">' . e($currencyLabel) . '</span>'
    );

    $kind = match (true) {
        $invoice->isUpgrade() => ['فاکتور ارتقای پکیج', 'emerald'],
        $invoice->isManualRenewal() => ['فاکتور تمدید (دستی)', 'sky'],
        $isItemAddition => ['افزودن ماژول / قابلیت', 'emerald'],
        $invoice->isSystemGenerated() || $isRenewal => ['ایجاد سیستمی (تمدید)', 'indigo'],
        default => null,
    };

    $orderModel = $invoice->getOrderModel();
    $isOrderCustom = $orderModel ? $orderModel->isCustomPackage() : false;
    $effectivePackage = null;
    if (!$isItemAddition && !$isOrderCustom && !($invoice->tenant && empty($invoice->tenant->package_id))) {
        $effectivePackage = $invoice->package ?? $invoice->tenant?->package;
    }

    $visibleItems = $invoice->items->reject(function ($it) {
        $desc = trim((string)($it->description ?? ''));
        $title = trim((string)($it->title ?? ''));
        return ($it->item_type === 'custom' || $it->item_type === null)
            && ((int)$it->unit_price === 0)
            && (str_starts_with($desc, 'راه‌اندازی سامانه CRM اختصاصی') || str_starts_with($title, 'راه‌اندازی سامانه CRM اختصاصی'));
    });
    $enableItemized = (bool)($settings['enable_module_itemized_pricing'] ?? false);
    $hasPackage = $invoice->package_id || $visibleItems->contains(fn($it) => in_array($it->item_type, ['package', 'package_upgrade']));
    $isItemized = $enableItemized || (!$hasPackage && $visibleItems->contains(fn($it) => in_array($it->item_type, ['module', 'feature']) && (int)$it->unit_price > 0));
    // Do not display 0-cost bundled module rows on package invoices
    if ($hasPackage && !$isItemized) {
        $visibleItems = $visibleItems->reject(fn($it) => $it->item_type === 'module' && ((int)($it->unit_price ?? 0) === 0));
    }
    $preparedItems = $visibleItems->values()->map(function ($it) {
        $displayTitle = $it->title;
        $extractedLimits = [];
        if (preg_match('/—\s*\[سقف:\s*(.+?)\]/u', $displayTitle, $limitMatches)) {
            $extractedLimits[] = trim($limitMatches[1]);
            $displayTitle = trim(preg_replace('/—\s*\[سقف:\s*(.+?)\]/u', '', $displayTitle));
        }
        return [
            'model' => $it,
            'isSetupFee' => $it->item_type === 'setup_fee',
            'isPackage' => $it->item_type === 'package',
            'isUpgrade' => $it->item_type === 'package_upgrade',
            'isModule' => $it->item_type === 'module',
            'isExtra' => in_array($it->item_type, ['custom_domain', 'white_label'], true),
            'displayTitle' => $displayTitle,
            'extractedLimits' => $extractedLimits,
            'showDesc' => !empty($it->description) && $it->description !== $it->title && !str_starts_with((string) $it->title, (string) $it->description),
        ];
    });
    $packageItem = $visibleItems->firstWhere('item_type', 'package') ?? $visibleItems->firstWhere('item_type', 'package_upgrade');
    $pkgItemDiscount = $packageItem ? (int)$packageItem->discount_amount : 0;

    // data for the cancel-payment modal, keyed by row index
    $paymentRows = $invoice->payments->values()->map(fn ($p) => [
        'url' => route('reseller.invoices.payments.cancel', [$invoice->id, $p->id]),
        'date' => $date($p->paid_at),
        'amount' => $faNum(number_format($p->amount)) . ' ' . $currencyLabel,
        'method' => ResellerInvoicePayment::formatMethodName($p->method, $p->gateway),
        'transaction_id' => $p->transaction_id ?: '—',
    ]);

    // related-document banners (item addition / upgrade / renewal)
    $tones = [
        'emerald' => ['box' => 'bg-emerald-50/50 dark:bg-emerald-950/15 border-emerald-100 dark:border-emerald-900/40', 'icon' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300', 'link' => 'text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/60 hover:bg-emerald-50 dark:hover:bg-emerald-900/40'],
        'sky' => ['box' => 'bg-sky-50/50 dark:bg-sky-950/15 border-sky-100 dark:border-sky-900/40', 'icon' => 'bg-sky-100 text-sky-700 dark:bg-sky-900/50 dark:text-sky-300', 'link' => 'text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800/60 hover:bg-sky-50 dark:hover:bg-sky-900/40'],
        'purple' => ['box' => 'bg-purple-50/50 dark:bg-purple-950/15 border-purple-100 dark:border-purple-900/40', 'icon' => 'bg-purple-100 text-purple-700 dark:bg-purple-900/50 dark:text-purple-300', 'link' => 'text-purple-700 dark:text-purple-300 border-purple-200 dark:border-purple-800/60 hover:bg-purple-50 dark:hover:bg-purple-900/40'],
    ];
    $icon = [
        'invoice' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'card' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        'ban' => 'M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636',
        'print' => 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z',
        'plus' => 'M12 6v6m0 0v6m0-6h6m-6 0H6',
        'up' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6',
        'refresh' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15',
        'clock' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'user' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'list' => 'M4 6h16M4 10h16M4 14h16M4 18h16',
        'external' => 'M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14',
        'chevron' => 'M15 19l-7-7 7-7',
        'tag' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
        'building' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        'chart' => 'M13 17h8m0 0V9m0 8l-8-8-4 4-6-6',
        'cal' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        'check' => 'M5 13l4 4L19 7',
        'warn' => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'info' => 'M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'bag' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
        'gear' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z',
        'bars' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'down' => 'M19 9l-7 7-7-7',
    ];

    $banners = [];
    if ($isItemAddition) {
        $link = $orderModel
            ? [route('reseller.orders.show', $orderModel->id), 'مشاهده سفارش مرتبط #' . $faNum($orderModel->order_number)]
            : ($invoice->parentInvoice ? [route('reseller.invoices.show', $invoice->parentInvoice->id), 'مشاهده فاکتور پایه #' . $faNum($invoice->parentInvoice->invoice_number)] : null);
        $banners[] = ['tone' => 'emerald', 'icon' => $icon['plus'], 'title' => 'این صورتحساب جهت افزودن ماژول / قابلیت به سفارش صادر گردیده است',
            'tip' => 'این سند بابت افزودن ماژول‌ها و دسترسی‌های جدید به سامانه CRM می‌باشد.', 'links' => $link ? [$link] : []];
    } elseif ($invoice->parentInvoice) {
        $banners[] = $invoice->isUpgrade()
            ? ['tone' => 'emerald', 'icon' => $icon['up'], 'title' => 'این صورتحساب جهت ارتقای پکیج صادر گردیده است',
               'tip' => 'این سند بابت مابه‌التفاوت ارتقای پکیج سامانه CRM نسبت به فاکتور قبلی می‌باشد.',
               'links' => [[route('reseller.invoices.show', $invoice->parentInvoice->id), 'مشاهده فاکتور قبلی #' . $faNum($invoice->parentInvoice->invoice_number)]]]
            : ['tone' => 'sky', 'icon' => $icon['refresh'], 'title' => 'این صورتحساب جهت تمدید صادر گردیده است',
               'tip' => 'این سند تمدید دوره اشتراک قبلی سامانه CRM می‌باشد.',
               'links' => [[route('reseller.invoices.show', $invoice->parentInvoice->id), 'مشاهده فاکتور پایه #' . $faNum($invoice->parentInvoice->invoice_number)]]];
    }

    $sectionCard = 'bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs';
    $sectionHead = 'px-4 sm:px-6 py-3.5 sm:py-4 border-b border-gray-100 dark:border-gray-700/50 flex items-center justify-between gap-3';
    $sectionTitle = 'text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2 min-w-0';
    $hasSide = $invoice->payments->isNotEmpty() || $invoice->terms || $invoice->notes;
@endphp

@section('content')
    <div x-data="{
            openCancelInvoiceModal: false,
            isCancellingInvoice: false,
            openCancelPaymentModal: false,
            isCancellingPayment: false,
            cancelPaymentActionUrl: '',
            cancelPaymentDetails: { date: '', amount: '', method: '', transaction_id: '' },
            paymentRows: {{ \Illuminate\Support\Js::from($paymentRows) }},
            askCancelPayment(i) {
                const p = this.paymentRows[i];
                this.cancelPaymentActionUrl = p.url;
                this.cancelPaymentDetails = { date: p.date, amount: p.amount, method: p.method, transaction_id: p.transaction_id };
                this.openCancelPaymentModal = true;
            }
         }"
         class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8">

        {{-- Header (admin-pro hero box) --}}
        <header class="{{ $sectionCard }} p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-x-6">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 grow basis-64">
                    <a href="{{ route('reseller.invoices.index') }}" title="بازگشت به فاکتورها" aria-label="بازگشت به فاکتورها"
                       class="ml-1 inline-flex items-center justify-center shrink-0 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                        <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                    </a>
                    <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>
                    </span>
                    <div class="min-w-0 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight flex flex-wrap items-center gap-x-2 min-w-0">
                            <span>جزئیات فاکتور</span>
                            <span class="text-indigo-600 dark:text-indigo-400 tabular-nums break-all" dir="ltr">{{ $faNum($invoice->invoice_number) }}</span>
                        </h1>
                        @if($kind)
                            <x-ui.badge :variant="$kind[1]">{{ $kind[0] }}</x-ui.badge>
                        @endif
                    </div>

                    {{-- Mobile: actions in a three-dot menu --}}
                    <x-ui.kebab-menu class="sm:hidden ms-auto" label="عملیات فاکتور">
                        @if(!$isCanceled && $remainingAmount > 0)
                            <x-portal.dropdown-item :icon="$icon['card']" :href="route('reseller.invoices.payment', $invoice->id)">{{ $invoice->paid_amount == 0 ? 'ثبت پرداختی' : 'ثبت پرداخت جدید' }}</x-portal.dropdown-item>
                        @endif
                        <x-portal.dropdown-item :icon="$icon['print']" :href="route('reseller.invoices.print', $invoice->id)" target="_blank">دانلود PDF</x-portal.dropdown-item>
                        @if(!$isCanceled && $remainingAmount > 0)
                            <x-portal.dropdown-item :icon="$icon['ban']" :danger="true" x-on:click="openCancelInvoiceModal = true">لغو فاکتور</x-portal.dropdown-item>
                        @endif
                    </x-ui.kebab-menu>
                </div>

                {{-- Actions (sm and up) --}}
                <div class="hidden sm:flex items-center justify-end gap-2 flex-wrap shrink-0">
                    @if(!$isCanceled && $remainingAmount > 0)
                        <a href="{{ route('reseller.invoices.payment', $invoice->id) }}"
                           title="{{ $invoice->paid_amount == 0 ? 'ثبت پرداختی' : 'ثبت پرداخت جدید' }}"
                           aria-label="{{ $invoice->paid_amount == 0 ? 'ثبت پرداختی' : 'ثبت پرداخت جدید' }}"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-emerald-600/20 transition-all active:scale-95 whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['card'] }}"/></svg>
                            <span class="hidden sm:inline">{{ $invoice->paid_amount == 0 ? 'ثبت پرداختی' : 'ثبت پرداخت جدید' }}</span>
                        </a>
                        <button type="button" @click="openCancelInvoiceModal = true" title="لغو فاکتور" aria-label="لغو فاکتور"
                                class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 text-xs sm:text-sm font-bold transition-colors cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>
                            <span class="hidden sm:inline">لغو فاکتور</span>
                        </button>
                    @endif

                    <a href="{{ route('reseller.invoices.print', $invoice->id) }}" id="pdf-download-btn" target="_blank"
                       title="دانلود PDF" aria-label="دانلود PDF"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 dark:bg-sky-950/40 dark:hover:bg-sky-900/50 border border-sky-200/80 dark:border-sky-800/60 text-sky-700 dark:text-sky-300 text-xs sm:text-sm font-bold transition-colors whitespace-nowrap">
                        <svg id="pdf-icon-default" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['print'] }}"/></svg>
                        <svg id="pdf-icon-spinner" class="w-4 h-4 animate-spin hidden shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        <span id="pdf-btn-text" class="hidden sm:inline">دانلود PDF</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Connected order --}}
        @if($invoice->order)
            <div class="rounded-2xl border p-4 sm:p-5 {{ $tones['emerald']['box'] }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-5">
                    <div class="flex flex-col sm:flex-row items-center gap-3 min-w-0 text-center sm:text-start">
                        <span class="flex items-center justify-center w-10 h-10 rounded-xl shrink-0 {{ $tones['emerald']['icon'] }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bag'] }}"/></svg>
                        </span>
                        <div class="min-w-0 w-full sm:w-auto">
                            <h3 class="font-black text-sm text-gray-900 dark:text-white flex items-center justify-center sm:justify-start gap-x-2 gap-y-1 flex-wrap">
                                <span>این صورتحساب به سفارش متصل است:</span>
                                <span class="text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $invoice->order->order_number }}</span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-xl text-[11px] font-bold whitespace-nowrap {{ $invoice->order->status_badge['bg'] }}">{{ $invoice->order->status_label }}</span>
                            </h3>
                            {{-- mobile: label/value rows; sm+: one inline line --}}
                            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-x-3 gap-y-2 sm:gap-y-1 text-xs text-gray-500 dark:text-gray-400 mt-3 sm:mt-1.5 text-start [&>span:not(.dot)]:flex [&>span:not(.dot)]:justify-between [&>span:not(.dot)]:gap-2 sm:[&>span:not(.dot)]:inline">
                                <span>دوره اشتراک: <strong class="text-gray-800 dark:text-gray-200">{{ $invoice->order->billing_cycle_label }}</strong></span>
                                <span class="dot hidden sm:inline text-gray-300 dark:text-gray-600">•</span>
                                <span>سررسید تمدید دوره بعد: <strong class="text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $date($invoice->order->renewal_date ?? $invoice->order->end_date) }}</strong></span>
                                @if($invoice->order->renewal_price)
                                    <span class="dot hidden sm:inline text-gray-300 dark:text-gray-600">•</span>
                                    <span>مبلغ تمدید دوره: <strong class="text-gray-800 dark:text-gray-200">{{ $money($invoice->order->renewal_price) }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <a href="{{ route('reseller.orders.show', $invoice->order->id) }}"
                       class="w-full sm:w-auto inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-emerald-600/20 transition-colors shrink-0 whitespace-nowrap">
                        <span>مشاهده سفارش و لایسنس</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['chevron'] }}"/></svg>
                    </a>
                </div>
            </div>
        @endif

        {{-- Related documents (item addition / upgrade / renewal / later renewals) --}}
        @foreach($banners as $b)
            @php $t = $tones[$b['tone']]; @endphp
            <div class="rounded-2xl border p-4 sm:p-5 {{ $t['box'] }}">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex items-center justify-center w-10 h-10 rounded-xl shrink-0 {{ $t['icon'] }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $b['icon'] }}"/></svg>
                        </span>
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white leading-relaxed">{{ $b['title'] }}</h3>
                            <x-ui.info-tip :text="$b['tip']" :title="$b['title']" class="shrink-0"/>
                        </div>
                    </div>
                    @foreach($b['links'] as [$href, $text])
                        <a href="{{ $href }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-white dark:bg-gray-800 border text-xs font-bold shadow-2xs transition-colors whitespace-nowrap {{ $t['link'] }}">
                            <span class="tabular-nums">{{ $text }}</span>
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['chevron'] }}"/></svg>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if($invoice->renewals->isNotEmpty())
            @php $t = $tones['purple']; @endphp
            <div class="rounded-2xl border p-4 sm:p-5 {{ $t['box'] }}">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex items-center justify-center w-10 h-10 rounded-xl shrink-0 {{ $t['icon'] }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['clock'] }}"/></svg>
                        </span>
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white leading-relaxed">فاکتورهای تمدید دوره‌های بعدی برای این سند:</h3>
                            <x-ui.info-tip :text="'تاکنون ' . $faNum($invoice->renewals->count()) . ' دوره تمدید برای این سامانه صادر شده است.'" title="فاکتورهای تمدید" class="shrink-0"/>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @foreach($invoice->renewals as $ren)
                            <a href="{{ route('reseller.invoices.show', $ren->id) }}"
                               class="inline-flex items-center gap-2 ps-3 pe-1.5 py-1.5 rounded-xl bg-white dark:bg-gray-800 border text-xs font-bold shadow-2xs transition-colors whitespace-nowrap {{ $t['link'] }}">
                                <span class="tabular-nums">فاکتور #{{ $faNum($ren->invoice_number) }}</span>
                                <x-ui.badge :variant="$ren->isPaid() ? 'emerald' : 'amber'">{{ $ren->status_label }}</x-ui.badge>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        {{-- Customer --}}
        <section class="{{ $sectionCard }}">
            <div class="{{ $sectionHead }}">
                <h2 class="{{ $sectionTitle }}">
                    <svg class="w-5 h-5 text-sky-600 dark:text-sky-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg>
                    <span>اطلاعات مشتری و طرفین قرارداد</span>
                </h2>
            </div>
            <dl class="p-4 sm:p-6 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                @php $tile = 'min-w-0 rounded-xl bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-700/50 p-3 sm:p-4'; $lbl = 'text-[11px] sm:text-xs font-bold text-gray-500 dark:text-gray-400 mb-1.5'; @endphp
                <div class="{{ $tile }} col-span-2 lg:col-span-1">
                    <dt class="{{ $lbl }}">نام کاربری</dt>
                    <dd class="text-sm font-bold text-gray-900 dark:text-white break-words">{{ $invoice->sub_account_name ?: '—' }}</dd>
                </div>
                <div class="{{ $tile }}">
                    <dt class="{{ $lbl }}">شماره تماس زیرحساب</dt>
                    <dd class="text-sm font-bold text-gray-900 dark:text-white tabular-nums">
                        @if($invoice->sub_account_mobile)<span dir="ltr">{{ $faNum($invoice->sub_account_mobile) }}</span>@else — @endif
                    </dd>
                </div>
                <div class="{{ $tile }}">
                    <dt class="{{ $lbl }}">سامانه متصل</dt>
                    <dd class="text-sm font-bold min-w-0">
                        @if($invoice->tenant)
                            <a href="{{ $invoice->tenant->url ?? ('/' . $invoice->tenant->subdomain) }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1 max-w-full text-indigo-600 dark:text-indigo-400 hover:underline">
                                <span class="truncate" dir="ltr">{{ $invoice->tenant->subdomain }}</span>
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                            </a>
                        @else
                            <span class="text-gray-400">—</span>
                        @endif
                    </dd>
                </div>
                <div class="{{ $tile }} col-span-2 lg:col-span-1">
                    <dt class="{{ $lbl }}">ایمیل کاربر</dt>
                    <dd class="text-sm font-medium text-gray-800 dark:text-gray-200 break-all">
                        @if($invoice->sub_account_email)<span dir="ltr">{{ $invoice->sub_account_email }}</span>@else — @endif
                    </dd>
                </div>
            </dl>
        </section>

        {{-- Line items --}}
        <section class="{{ $sectionCard }} overflow-hidden">
            <div class="{{ $sectionHead }}">
                <h2 class="{{ $sectionTitle }}">
                    <svg class="w-5 h-5 text-violet-600 dark:text-violet-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['list'] }}"/></svg>
                    <span>اقلام و خدمات فاکتور</span>
                </h2>
                <x-ui.badge variant="purple" size="md">{{ $faNum($visibleItems->count()) }} ردیف</x-ui.badge>
            </div>

            {{-- Mobile: one card per line item --}}
            <div class="md:hidden p-3.5 space-y-3">
                @foreach($preparedItems as $entry)
                    @php $item = $entry['model']; @endphp
                    <div class="rounded-xl border border-gray-200/80 dark:border-gray-700/70 p-3.5 space-y-3 {{ $item->row_bg_class }}">
                        <div class="flex items-start justify-between gap-2.5">
                            <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                <span class="shrink-0 w-6 h-6 mt-0.5 flex items-center justify-center rounded-lg text-xs font-black {{ $item->icon_badge_class }}">
                                    @if($entry['isSetupFee'])
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['gear'] }}"/></svg>
                                    @else
                                        {{ reseller_fa_num($loop->iteration) }}
                                    @endif
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-xs font-bold text-gray-900 dark:text-gray-100 leading-5 break-words">{{ $entry['displayTitle'] }}</p>
                                    @if($entry['showDesc'])
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 leading-relaxed break-words">{{ $item->description }}</p>
                                    @endif
                                </div>
                            </div>
                            @if(!$isItemized)
                                <span class="shrink-0 whitespace-nowrap inline-flex items-center px-2 py-0.5 rounded-xl text-[11px] font-bold {{ $item->type_badge_class }}">{{ $item->type_label }}</span>
                            @endif
                        </div>

                        @if(count($entry['extractedLimits']) > 0)
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="text-[11px] font-bold text-amber-600 dark:text-amber-400">سقف‌های مصرف:</span>
                                @foreach($entry['extractedLimits'] as $lim)
                                    <x-ui.badge variant="amber">{{ $lim }}</x-ui.badge>
                                @endforeach
                            </div>
                        @elseif(!$isItemized && $entry['isModule'])
                            <span class="inline-flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400 font-medium">
                                <svg class="w-3 h-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                                سقف مصرف: نامحدود
                            </span>
                        @endif

                        @if(!$isItemized)
                            <div class="rounded-lg bg-gray-50 dark:bg-gray-900/40 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-gray-500 dark:text-gray-400">دوره:</span>
                                    @if($entry['isSetupFee'])
                                        <span class="font-bold text-amber-700 dark:text-amber-400">یک‌باره</span>
                                    @else
                                        <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $item->duration_text }}</span>
                                        @if(($item->quantity ?? 1) > 1 && ($item->duration_months ?? 0) > 0)
                                            <span class="text-gray-300">×</span>
                                            <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ reseller_fa_num($item->quantity) }}</span>
                                        @endif
                                    @endif
                                </div>
                                <div>
                                    @if($entry['isPackage'] || $entry['isUpgrade'])
                                        <x-ui.badge variant="emerald">محاسبه در خلاصه مالی</x-ui.badge>
                                    @elseif($entry['isModule'])
                                        <x-ui.badge variant="gray">شامل در پکیج</x-ui.badge>
                                    @elseif($entry['isSetupFee'])
                                        <x-ui.badge variant="amber">هزینه یکباره راه‌اندازی</x-ui.badge>
                                    @elseif($entry['isExtra'])
                                        <x-ui.badge variant="sky">خدمت جانبی اختصاصی</x-ui.badge>
                                    @elseif(($item->total_price ?? 0) > 0 || ($item->unit_price ?? 0) > 0)
                                        <span class="font-bold text-gray-900 dark:text-white">{{ $money($item->total_price ?: $item->unit_price) }}</span>
                                    @else
                                        <span class="text-[11px] text-gray-400">بدون هزینه</span>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="rounded-lg bg-gray-50 dark:bg-gray-900/40 p-2.5 grid grid-cols-2 gap-2 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-gray-500 dark:text-gray-400">مدت / تعداد:</span>
                                    <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">
                                        @if($entry['isSetupFee'])
                                            یک‌باره
                                        @else
                                            {{ $faNum($item->duration_months) }} ماهه
                                            @if(($item->quantity ?? 1) > 1) × {{ $faNum($item->quantity) }} @endif
                                        @endif
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-gray-500 dark:text-gray-400">مبلغ واحد:</span>
                                    <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $faNum(number_format($item->unit_price)) }}</span>
                                </div>
                                @if(($item->discount_amount ?? 0) > 0)
                                    <div class="col-span-2 flex items-center justify-between gap-2">
                                        <span class="text-gray-500 dark:text-gray-400">تخفیف:</span>
                                        <span class="font-bold text-rose-600 dark:text-rose-400">{{ $money($item->discount_amount) }}</span>
                                    </div>
                                @endif
                                <div class="col-span-2 pt-1.5 border-t border-dashed border-gray-200 dark:border-gray-700 flex items-center justify-between gap-2">
                                    <span class="font-bold text-gray-700 dark:text-gray-300">مبلغ کل:</span>
                                    <span class="font-black text-indigo-600 dark:text-indigo-400">{{ $money($item->total_price) }}</span>
                                </div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            {{-- Desktop table --}}
            <div class="hidden md:block overflow-x-auto scrollbar-thin">
                <table class="w-full text-sm text-start min-w-[850px]">
                    <thead class="bg-gray-50/80 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-700/50">
                    <tr class="text-xs font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                        @if(!$isItemized)
                            <th scope="col" class="text-start px-4 py-3.5">شرح خدمت / پکیج و ماژول‌ها</th>
                            <th scope="col" class="text-center px-3 py-3.5 w-36">نوع قلم</th>
                            <th scope="col" class="text-center px-3 py-3.5 w-28">دوره / تعداد</th>
                            <th scope="col" class="text-center px-3 py-3.5 w-32">تخفیف</th>
                            <th scope="col" class="text-center px-4 py-3.5 w-56">وضعیت در فاکتور</th>
                        @else
                            <th scope="col" class="text-start px-4 py-3.5 w-[38%]">شرح خدمت</th>
                            <th scope="col" class="text-center px-2 py-3.5 w-16">تعداد</th>
                            <th scope="col" class="text-center px-2 py-3.5 w-32">مبلغ واحد ({{ $currencyLabel }})</th>
                            <th scope="col" class="text-center px-2 py-3.5 w-32">تخفیف ردیف</th>
                            <th scope="col" class="text-center px-2 py-3.5 w-36">مبلغ کل</th>
                        @endif
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($preparedItems as $entry)
                        @php $item = $entry['model']; @endphp
                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-900/20 transition-colors {{ $item->row_bg_class }}">
                            @if(!$isItemized)
                                <td class="px-4 py-3.5">
                                    <div class="flex items-start gap-2.5">
                                        <span class="shrink-0 w-6 h-6 flex items-center justify-center rounded-lg text-xs font-black {{ $item->icon_badge_class }}">
                                            @if($entry['isSetupFee'])
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['gear'] }}"/></svg>
                                            @else
                                                {{ reseller_fa_num($loop->iteration) }}
                                            @endif
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-xs font-bold text-gray-900 dark:text-gray-100 leading-6">{{ $entry['displayTitle'] }}</p>
                                            @if($entry['showDesc'])
                                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 leading-relaxed">{{ $item->description }}</p>
                                            @endif
                                            @if(count($entry['extractedLimits']) > 0)
                                                <div class="flex items-center gap-1.5 flex-wrap mt-1.5">
                                                    <span class="inline-flex items-center gap-1 text-xs font-bold text-amber-600 dark:text-amber-400">
                                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bars'] }}"/></svg>
                                                        سقف‌های مصرف:
                                                    </span>
                                                    @foreach($entry['extractedLimits'] as $lim)
                                                        <x-ui.badge variant="amber">{{ $lim }}</x-ui.badge>
                                                    @endforeach
                                                </div>
                                            @elseif($entry['isModule'])
                                                <span class="mt-1 inline-flex items-center gap-1 text-xs text-gray-500 dark:text-gray-400 font-medium">
                                                    <svg class="w-3 h-3 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                                                    سقف مصرف: نامحدود
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-xl text-[11px] font-bold {{ $item->type_badge_class }}">{{ $item->type_label }}</span>
                                </td>
                                <td class="px-3 py-3.5 text-center whitespace-nowrap text-xs">
                                    @if($entry['isSetupFee'])
                                        <span class="font-bold text-amber-700 dark:text-amber-400">یک‌باره</span>
                                    @else
                                        <span class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $item->duration_text }}</span>
                                        @if(($item->quantity ?? 1) > 1 && ($item->duration_months ?? 0) > 0)
                                            <span class="text-gray-300">×</span>
                                            <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ reseller_fa_num($item->quantity) }}</span>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-center whitespace-nowrap text-xs font-bold text-rose-600 dark:text-rose-400">
                                    @if(($item->discount_amount ?? 0) > 0)
                                        {{ $money($item->discount_amount) }}
                                    @elseif(($entry['isPackage'] || $entry['isUpgrade']) && $effectivePackage && (float)($effectivePackage->discount_value ?? 0) > 0)
                                        @if($effectivePackage->discount_type === 'percent')
                                            <span class="tabular-nums">{{ $faNum($effectivePackage->discount_value) }}٪</span>
                                        @else
                                            {{ $money($effectivePackage->discount_value) }}
                                        @endif
                                    @else
                                        <span class="font-normal text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    @if($entry['isPackage'] || $entry['isUpgrade'])
                                        <x-ui.badge variant="emerald">محاسبه در خلاصه مالی</x-ui.badge>
                                    @elseif($entry['isModule'])
                                        <x-ui.badge variant="gray" :dot="true">شامل در پکیج (بدون هزینه مجزا)</x-ui.badge>
                                    @elseif($entry['isSetupFee'])
                                        <x-ui.badge variant="amber">هزینه یکباره راه‌اندازی</x-ui.badge>
                                    @elseif($entry['isExtra'])
                                        <x-ui.badge variant="sky">خدمت جانبی اختصاصی</x-ui.badge>
                                    @elseif(($item->total_price ?? 0) > 0 || ($item->unit_price ?? 0) > 0)
                                        <span class="text-xs font-bold text-gray-900 dark:text-white">{{ $money($item->total_price ?: $item->unit_price) }}</span>
                                    @else
                                        <x-ui.badge variant="gray">بدون هزینه</x-ui.badge>
                                    @endif
                                </td>
                            @else
                                <td class="px-4 py-3.5 text-start text-xs leading-relaxed">
                                    <div class="font-bold text-gray-900 dark:text-gray-100">{{ $item->title }}</div>
                                    @if($item->description)
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $item->description }}</div>
                                    @endif
                                </td>
                                <td class="px-2 py-3.5 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center gap-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/50 px-2.5 py-1 text-xs">
                                        @if($entry['isSetupFee'])
                                            <span class="font-bold text-amber-700 dark:text-amber-400">یک‌باره</span>
                                        @else
                                            <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum($item->duration_months) }}</span>
                                            <span class="font-bold text-gray-500 dark:text-gray-400">ماهه</span>
                                            @if(($item->quantity ?? 1) > 1)
                                                <span class="text-gray-300">×</span>
                                                <span class="font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum($item->quantity) }}</span>
                                            @endif
                                        @endif
                                    </span>
                                </td>
                                <td class="px-2 py-3.5 text-center whitespace-nowrap tabular-nums font-medium text-gray-700 dark:text-gray-300">{{ $faNum(number_format($item->unit_price)) }}</td>
                                <td class="px-2 py-3.5 text-center whitespace-nowrap font-medium text-rose-600 dark:text-rose-400">
                                    @if(($item->discount_amount ?? 0) > 0) {{ $money($item->discount_amount) }} @else <span class="text-gray-400">—</span> @endif
                                </td>
                                <td class="px-2 py-3.5 text-center whitespace-nowrap font-bold text-gray-900 dark:text-white">{{ $money($item->total_price) }}</td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Totals --}}
            <div class="bg-gray-50/70 dark:bg-gray-900/30 border-t border-gray-100 dark:border-gray-700/50 p-4 sm:p-6">
                <dl class="w-full space-y-3 text-sm">
                    <div class="flex justify-between items-center gap-3 text-gray-600 dark:text-gray-400">
                        <dt class="font-medium">جمع مبالغ اقلام:</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200">{{ $money($invoice->subtotal) }}</dd>
                    </div>
                    @if($invoice->tax_amount > 0)
                        <div class="flex justify-between items-center gap-3 text-amber-600 dark:text-amber-400">
                            <dt class="font-medium">مالیات و عوارض ({{ $faNum($invoice->tax_percent) }}٪):</dt>
                            <dd class="font-bold">{{ $money($invoice->tax_amount, '+ ') }}</dd>
                        </div>
                    @endif
                    @if($pkgItemDiscount > 0)
                        <div class="flex justify-between items-center gap-3 text-rose-600 dark:text-rose-400">
                            <dt class="font-medium flex items-center gap-1.5">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tag'] }}"/></svg>
                                تخفیف پکیج:
                            </dt>
                            <dd class="font-bold">{{ $money($pkgItemDiscount, '− ') }}</dd>
                        </div>
                    @endif
                    @if($invoice->discount_amount > $pkgItemDiscount)
                        <div class="flex justify-between items-center gap-3 text-rose-600 dark:text-rose-400">
                            <dt class="font-medium">تخفیف عمومی فاکتور:</dt>
                            <dd class="font-bold">{{ $money($invoice->discount_amount - $pkgItemDiscount, '− ') }}</dd>
                        </div>
                    @elseif($invoice->discount_amount > 0 && $pkgItemDiscount == 0)
                        <div class="flex justify-between items-center gap-3 text-rose-600 dark:text-rose-400">
                            <dt class="font-medium">مجموع تخفیف‌ها:</dt>
                            <dd class="font-bold">{{ $money($invoice->discount_amount, '− ') }}</dd>
                        </div>
                    @endif
                    @if(!empty($invoice->meta['rounding']['is_rounded']))
                        @php $roundDiff = (int)($invoice->meta['rounding']['diff'] ?? 0); @endphp
                        <div class="flex justify-between items-center gap-3 {{ $roundDiff > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            <dt class="font-medium">تعدیل رندسازی مبلغ:</dt>
                            <dd class="font-bold">{{ $money(abs($roundDiff), $roundDiff > 0 ? '+ ' : '− ') }}</dd>
                        </div>
                    @endif
                    <div class="pt-3 border-t-2 border-dashed border-gray-200 dark:border-gray-700 flex justify-between items-center gap-3">
                        <dt>
                            <span class="block font-black text-gray-900 dark:text-white text-base">مبلغ نهایی:</span>
                            <span class="block text-[11px] sm:text-xs font-medium text-gray-500 dark:text-gray-400 mt-0.5">پس از کسر تخفیف و اعمال مالیات</span>
                        </dt>
                        <dd class="font-black text-indigo-600 dark:text-indigo-400 text-xl sm:text-2xl shrink-0">{{ $money($invoice->total) }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        {{-- Connected tenant & package --}}
        @if($invoice->tenant || $effectivePackage)
            @php
                $row = 'flex justify-between items-center gap-3 py-2 border-b border-gray-100 dark:border-gray-700/50 last:border-b-0';
                $rowKey = 'text-gray-500 dark:text-gray-400 font-medium shrink-0';
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 items-stretch">
                @if($invoice->tenant)
                    <section class="{{ $sectionCard }} flex flex-col">
                        <div class="{{ $sectionHead }}">
                            <h2 class="{{ $sectionTitle }}">
                                <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['building'] }}"/></svg>
                                <span>سامانه CRM متصل</span>
                            </h2>
                            <x-ui.badge :variant="$invoice->tenant->isActive() ? 'emerald' : 'rose'" :dot="true">{{ $invoice->tenant->isActive() ? 'فعال' : 'غیرفعال' }}</x-ui.badge>
                        </div>
                        <dl class="px-4 sm:px-6 py-2 text-xs flex-1">
                            <div class="{{ $row }}"><dt class="{{ $rowKey }}">نام سامانه:</dt><dd class="font-bold text-gray-900 dark:text-gray-100 text-end break-words min-w-0">{{ $invoice->tenant->name }}</dd></div>
                            <div class="{{ $row }}"><dt class="{{ $rowKey }}">زیردامنه:</dt><dd class="font-bold text-indigo-600 dark:text-indigo-400 truncate min-w-0" dir="ltr">{{ $invoice->tenant->subdomain }}</dd></div>
                            @if($invoice->tenant->custom_domain)
                                <div class="{{ $row }}"><dt class="{{ $rowKey }}">دامنه اختصاصی:</dt><dd class="font-bold text-sky-600 dark:text-sky-400 truncate min-w-0" dir="ltr">{{ $invoice->tenant->custom_domain }}</dd></div>
                            @endif
                            <div class="{{ $row }}"><dt class="{{ $rowKey }}">شناسه سیستم:</dt><dd class="text-gray-600 dark:text-gray-300 tabular-nums" dir="ltr">#{{ $invoice->tenant->id }}</dd></div>
                        </dl>
                        @if($invoice->tenant->url)
                            <div class="px-4 sm:px-6 pb-4 sm:pb-6 pt-2">
                                <a href="{{ $invoice->tenant->url }}" target="_blank" rel="noopener"
                                   class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 border border-indigo-100 dark:border-indigo-800/50 text-indigo-700 dark:text-indigo-300 text-xs font-bold transition-colors">
                                    <span>ورود به محیط سامانه CRM</span>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                                </a>
                            </div>
                        @endif
                    </section>
                @endif

                @if($effectivePackage)
                    @php $pkgHasDiscount = (float)($effectivePackage->discount_value ?? 0) > 0 || ($packageItem && $packageItem->discount_amount > 0); @endphp
                    <section class="{{ $sectionCard }} flex flex-col">
                        <div class="{{ $sectionHead }}">
                            <h2 class="{{ $sectionTitle }}">
                                <span class="truncate">پکیج: {{ $effectivePackage->name }}</span>
                            </h2>
                        </div>
                        <div class="px-4 sm:px-6 pt-4 flex-1">
                            <div class="rounded-xl px-3.5 py-3 border flex items-center justify-between gap-2 {{ $pkgHasDiscount ? 'bg-rose-50/50 dark:bg-rose-950/15 border-rose-100 dark:border-rose-900/40' : 'bg-gray-50/70 dark:bg-gray-900/30 border-gray-100 dark:border-gray-700/50' }}">
                                <span class="text-xs font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tag'] }}"/></svg>
                                    تخفیف پکیج:
                                    @if((float)($effectivePackage->discount_value ?? 0) > 0)
                                        <x-ui.info-tip text="این تخفیف روی تعرفه استاندارد دوره‌های این پکیج به صورت پیش‌فرض فعال و اعمال شده است." title="تخفیف پکیج"/>
                                    @endif
                                </span>
                                @if((float)($effectivePackage->discount_value ?? 0) > 0)
                                    <span class="text-sm font-bold text-rose-600 dark:text-rose-400">{{ $effectivePackage->discount_type === 'percent' ? $faNum($effectivePackage->discount_value) . '٪' : $money($effectivePackage->discount_value) }}</span>
                                @elseif($packageItem && $packageItem->discount_amount > 0)
                                    <span class="text-sm font-bold text-rose-600 dark:text-rose-400">{{ $money($packageItem->discount_amount) }}</span>
                                @else
                                    <span class="text-xs font-medium text-gray-400">بدون تخفیف</span>
                                @endif
                            </div>
                            <dl class="text-xs mt-2">
                                <div class="{{ $row }}"><dt class="{{ $rowKey }}">تعداد ماژول‌های پکیج:</dt><dd class="font-bold text-gray-900 dark:text-gray-100">{{ $faNum($effectivePackage->modules_count) }} ماژول</dd></div>
                                <div class="{{ $row }}"><dt class="{{ $rowKey }}">تعداد امکانات پکیج:</dt><dd class="font-bold text-gray-900 dark:text-gray-100">{{ $faNum($effectivePackage->features_count) }} قابلیت</dd></div>
                                @if($effectivePackage->yearly_price > 0)
                                    <div class="{{ $row }}"><dt class="{{ $rowKey }}">تعرفه سالانه پایه:</dt><dd class="font-bold text-gray-900 dark:text-gray-100">{{ $money($effectivePackage->yearly_price) }}</dd></div>
                                @endif
                                @if($effectivePackage->setup_fee > 0)
                                    <div class="{{ $row }}"><dt class="{{ $rowKey }}">هزینه راه‌اندازی اولیه:</dt><dd class="font-bold text-gray-900 dark:text-gray-100">{{ $money($effectivePackage->setup_fee) }}</dd></div>
                                @endif
                            </dl>
                        </div>
                        <div class="px-4 sm:px-6 pb-4 sm:pb-6 pt-2">
                            <a href="{{ route('reseller.packages.show', $effectivePackage->id) }}" target="_blank"
                               class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-xl bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/40 dark:hover:bg-purple-900/50 border border-purple-100 dark:border-purple-800/50 text-purple-700 dark:text-purple-300 text-xs font-bold transition-colors">
                                <span>مشاهده جزییات کامل پکیج</span>
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                            </a>
                        </div>
                    </section>
                @else
                    <section class="{{ $sectionCard }} flex flex-col">
                        <div class="{{ $sectionHead }}">
                            <h2 class="{{ $sectionTitle }}">
                                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                                <span>پکیج: سفارشی (Custom)</span>
                            </h2>
                            <x-ui.badge variant="emerald">طرح اختصاصی</x-ui.badge>
                        </div>
                        <div class="px-4 sm:px-6 py-4 flex-1">
                            <div class="rounded-xl px-3.5 py-3 border bg-emerald-50/50 dark:bg-emerald-950/15 border-emerald-100 dark:border-emerald-900/40 flex items-center gap-1.5">
                                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">سفارشی‌سازی دستی</span>
                                <x-ui.info-tip text="این فاکتور/سفارش دارای پکیج سفارشی است و ماژول‌ها و دسترسی‌های آن به صورت اختصاصی تنظیم گردیده‌اند." title="سفارشی‌سازی دستی"/>
                            </div>
                            @if($orderModel)
                                <dl class="text-xs mt-2">
                                    <div class="{{ $row }}">
                                        <dt class="{{ $rowKey }}">سفارش مرتبط:</dt>
                                        <dd><a href="{{ route('reseller.orders.show', $orderModel->id) }}" class="font-bold text-indigo-600 dark:text-indigo-400 hover:underline tabular-nums">#{{ $faNum($orderModel->order_number) }}</a></dd>
                                    </div>
                                    <div class="{{ $row }}">
                                        <dt class="{{ $rowKey }}">ماژول‌های فعال سفارش:</dt>
                                        <dd class="font-bold text-emerald-600 dark:text-emerald-400">{{ $faNum(count($orderModel->modules_snapshot ?? [])) }} ماژول</dd>
                                    </div>
                                </dl>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
        @endif

        {{-- Summary + payments + terms --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
            <section class="{{ $sectionCard }} order-2 lg:order-1 {{ $hasSide ? 'lg:col-span-5 xl:col-span-4' : 'lg:col-span-6' }}">
                <div class="{{ $sectionHead }}">
                    <h2 class="{{ $sectionTitle }}">
                        <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['chart'] }}"/></svg>
                        <span>خلاصه وضعیت فاکتور</span>
                    </h2>
                </div>
                <div class="p-4 sm:p-6 space-y-4 text-sm">
                    <div class="flex justify-between items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/50">
                        <span class="font-medium text-xs sm:text-sm text-gray-600 dark:text-gray-400">وضعیت فعلی:</span>
                        <x-ui.badge :variant="$statusVariant" size="md" :dot="true">{{ $statusLabel }}</x-ui.badge>
                    </div>

                    <div class="grid {{ $invoice->due_date ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5 text-xs">
                        <div class="rounded-xl p-2.5 sm:p-3 bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-700/50 flex items-center gap-2.5 min-w-0">
                            <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['cal'] }}"/></svg>
                            </span>
                            <div class="min-w-0">
                                <span class="block text-[11px] text-gray-500 dark:text-gray-400 font-medium">تاریخ صدور</span>
                                <span class="block tabular-nums text-xs sm:text-[13px] font-bold text-gray-800 dark:text-gray-200 mt-0.5">{{ $date($invoice->issue_date) }}</span>
                            </div>
                        </div>
                        @if($invoice->due_date)
                            <div class="rounded-xl p-2.5 sm:p-3 bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-700/50 flex items-center gap-2.5 min-w-0">
                                <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 dark:bg-amber-500/15 dark:text-amber-400 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['clock'] }}"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <span class="block text-[11px] text-gray-500 dark:text-gray-400 font-medium">تاریخ سررسید</span>
                                    <span class="block tabular-nums text-xs sm:text-[13px] font-bold text-gray-800 dark:text-gray-200 mt-0.5">{{ $date($invoice->due_date) }}</span>
                                </div>
                            </div>
                        @endif
                        @if($invoice->paid_at)
                            <div class="{{ $invoice->due_date ? 'col-span-2' : '' }} rounded-xl px-3 py-2.5 bg-emerald-50/50 dark:bg-emerald-950/15 border border-emerald-100 dark:border-emerald-900/40 flex items-center justify-between gap-2 text-emerald-700 dark:text-emerald-300">
                                <span class="flex items-center gap-2 text-[11px] font-bold">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                                    تاریخ پرداخت
                                </span>
                                <span class="tabular-nums font-bold text-xs">{{ $date($invoice->paid_at) }}</span>
                            </div>
                        @endif
                    </div>

                    <dl class="space-y-3">
                        <div class="flex justify-between items-center gap-3 text-gray-600 dark:text-gray-400">
                            <dt class="font-medium">مبلغ کل:</dt>
                            <dd class="font-bold text-gray-900 dark:text-gray-100">{{ $money($invoice->total) }}</dd>
                        </div>
                        <div class="flex justify-between items-center gap-3 text-emerald-600 dark:text-emerald-400">
                            <dt class="font-medium">پرداخت شده:</dt>
                            <dd class="font-bold">{{ $money($invoice->paid_amount) }}</dd>
                        </div>
                        <div class="pt-3 border-t-2 border-dashed border-gray-200 dark:border-gray-700 flex justify-between items-center gap-3">
                            <dt class="font-black text-gray-900 dark:text-white">مانده بدهی:</dt>
                            <dd class="font-black text-lg sm:text-xl {{ $remainingAmount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $money($remainingAmount) }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            @if($hasSide)
                <div class="lg:col-span-7 xl:col-span-8 space-y-4 sm:space-y-6 order-1 lg:order-2 min-w-0">
                    @if($invoice->payments->isNotEmpty())
                        <section class="{{ $sectionCard }} overflow-hidden">
                            <div class="{{ $sectionHead }} flex-wrap">
                                <h2 class="{{ $sectionTitle }}">
                                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['card'] }}"/></svg>
                                    <span>اطلاعات پرداخت</span>
                                </h2>
                                @if(!$isCanceled && $remainingAmount > 0)
                                    <a href="{{ route('reseller.invoices.payment', $invoice->id) }}"
                                       class="inline-flex items-center gap-1.5 px-3 h-8 rounded-full bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:hover:bg-emerald-900/50 border border-emerald-200/80 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 text-xs font-bold transition-colors whitespace-nowrap">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                                        <span>ثبت پرداخت جدید</span>
                                    </a>
                                @endif
                            </div>

                            {{-- Mobile: one card per payment --}}
                            <div class="md:hidden p-3.5 space-y-3">
                                @foreach($invoice->payments as $payment)
                                    <div class="rounded-xl border border-gray-200/80 dark:border-gray-700/70 p-3.5 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-gray-100 dark:border-gray-700/50">
                                            <span class="text-xs font-bold tabular-nums text-gray-700 dark:text-gray-300">{{ $date($payment->paid_at) }}</span>
                                            <x-ui.badge :variant="$payment->status === 'canceled' ? 'gray' : 'emerald'">{{ $payment->status === 'canceled' ? 'لغو شده' : 'پرداخت شده' }}</x-ui.badge>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs text-gray-500 dark:text-gray-400">مبلغ پرداختی:</span>
                                            <span class="text-sm font-black text-gray-900 dark:text-white">{{ $money($payment->amount) }}</span>
                                        </div>
                                        <dl class="space-y-2 text-xs">
                                            <div class="flex items-center justify-between gap-2">
                                                <dt class="text-gray-500 dark:text-gray-400 shrink-0">روش پرداخت:</dt>
                                                <dd class="font-bold text-gray-800 dark:text-gray-200 text-end">{{ ResellerInvoicePayment::formatMethodName($payment->method, $payment->gateway) }}</dd>
                                            </div>
                                            <div class="flex items-center justify-between gap-2">
                                                <dt class="text-gray-500 dark:text-gray-400 shrink-0">کد رهگیری:</dt>
                                                <dd class="font-medium tabular-nums text-gray-700 dark:text-gray-300 break-all" dir="ltr">{{ $payment->transaction_id ?: '—' }}</dd>
                                            </div>
                                            @if($payment->notes)
                                                <dd class="pt-1.5 border-t border-gray-200/60 dark:border-gray-700/60 text-gray-600 dark:text-gray-400 leading-relaxed break-words">{{ $payment->notes }}</dd>
                                            @endif
                                        </dl>
                                        @if($payment->status !== 'canceled' && !$isCanceled)
                                            <div class="flex justify-end">
                                                <x-ui.action-button variant="rose" label="لغو تراکنش" x-on:click="askCancelPayment({{ $loop->index }})">
                                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>
                                                </x-ui.action-button>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            <div class="hidden md:block overflow-x-auto scrollbar-thin">
                                <table class="w-full text-sm text-start">
                                    <thead class="bg-gray-50/80 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-700/50">
                                    <tr class="text-xs font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                        <th scope="col" class="px-4 py-3 text-start">تاریخ</th>
                                        <th scope="col" class="px-4 py-3 text-start">مبلغ</th>
                                        <th scope="col" class="px-4 py-3 text-start">وضعیت</th>
                                        <th scope="col" class="px-4 py-3 text-start">روش پرداخت</th>
                                        <th scope="col" class="px-4 py-3 text-start">کد رهگیری</th>
                                        <th scope="col" class="px-4 py-3 text-start">یادداشت</th>
                                        <th scope="col" class="px-4 py-3"><span class="sr-only">عملیات</span></th>
                                    </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                    @foreach($invoice->payments as $payment)
                                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-900/20 transition-colors">
                                            <td class="px-4 py-3.5 tabular-nums text-gray-700 dark:text-gray-300 text-xs whitespace-nowrap">{{ $date($payment->paid_at) }}</td>
                                            <td class="px-4 py-3.5 font-bold text-gray-900 dark:text-gray-100 whitespace-nowrap">{{ $money($payment->amount) }}</td>
                                            <td class="px-4 py-3.5 whitespace-nowrap">
                                                <x-ui.badge :variant="$payment->status === 'canceled' ? 'gray' : 'emerald'">{{ $payment->status === 'canceled' ? 'لغو شده' : 'پرداخت شده' }}</x-ui.badge>
                                            </td>
                                            <td class="px-4 py-3.5 text-gray-700 dark:text-gray-300 text-xs font-medium">{{ ResellerInvoicePayment::formatMethodName($payment->method, $payment->gateway) }}</td>
                                            <td class="px-4 py-3.5 text-gray-600 dark:text-gray-400 tabular-nums text-xs" dir="ltr">{{ $payment->transaction_id ?: '—' }}</td>
                                            <td class="px-4 py-3.5 text-gray-600 dark:text-gray-400 text-xs max-w-[180px] truncate" title="{{ $payment->notes }}">{{ $payment->notes ?: '—' }}</td>
                                            <td class="px-4 py-3.5 whitespace-nowrap text-end">
                                                @if($payment->status !== 'canceled' && !$isCanceled)
                                                    <x-ui.action-button variant="rose" label="لغو" title="لغو تراکنش" x-on:click="askCancelPayment({{ $loop->index }})">
                                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>
                                                    </x-ui.action-button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif

                    @if($invoice->terms || $invoice->notes)
                        <section x-data="{ openTerms: false }" class="{{ $sectionCard }} overflow-hidden">
                            <button type="button" @click="openTerms = !openTerms" :aria-expanded="openTerms.toString()"
                                    class="w-full px-4 sm:px-6 py-3.5 sm:py-4 flex items-center justify-between gap-3 text-start cursor-pointer select-none hover:bg-gray-50/60 dark:hover:bg-gray-900/20 transition-colors focus:outline-none focus-visible:bg-gray-50">
                                <span class="{{ $sectionTitle }}">
                                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>
                                    <span>شرایط، قوانین و یادداشت فاکتور</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-3 h-8 rounded-full text-xs font-bold shrink-0 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-2xs">
                                    <span x-text="openTerms ? 'بستن' : 'مشاهده'">مشاهده</span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="openTerms && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['down'] }}"/></svg>
                                </span>
                            </button>
                            <div x-show="openTerms" x-collapse x-cloak>
                                <div class="px-4 pb-4 sm:px-6 sm:pb-6 pt-3.5 border-t border-gray-100 dark:border-gray-700/50">
                                    <p class="rounded-xl bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-700/50 p-3.5 sm:p-4 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-200 leading-relaxed sm:leading-loose whitespace-pre-line break-words">{{ trim(($invoice->terms ? $invoice->terms . "\n" : '') . ($invoice->notes ?? '')) }}</p>
                                </div>
                            </div>
                        </section>
                    @endif
                </div>
            @endif
        </div>

        {{-- Cancel invoice --}}
        <x-ui.modal show="openCancelInvoiceModal" close="openCancelInvoiceModal = false">
            <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700">
                <span class="text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['warn'] }}"/></svg>
                </span>
                <div class="min-w-0">
                    <h3 class="text-base font-black text-gray-900 dark:text-white">تأیید لغو صورتحساب</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">فاکتور شماره {{ $faNum($invoice->invoice_number) }}</p>
                </div>
            </div>
            <p class="text-sm font-bold text-gray-700 dark:text-gray-300 leading-relaxed">
                آیا از لغو این صورتحساب اطمینان دارید؟ وضعیت سند به «لغو شده» تغییر یافته و غیرفعال می‌گردد.
            </p>
            <dl class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 space-y-2.5 text-xs">
                <div class="flex justify-between items-center gap-3">
                    <dt class="text-gray-500 dark:text-gray-400">خریدار:</dt>
                    <dd class="font-bold text-gray-900 dark:text-white text-end break-words">{{ $invoice->sub_account_name }}</dd>
                </div>
                <div class="flex justify-between items-center gap-3">
                    <dt class="text-gray-500 dark:text-gray-400">مبلغ کل فاکتور:</dt>
                    <dd class="font-bold text-gray-900 dark:text-white">{{ $money($invoice->total) }}</dd>
                </div>
                <div class="flex justify-between items-center gap-3 pt-2 border-t border-gray-200/60 dark:border-gray-700/60">
                    <dt class="text-gray-500 dark:text-gray-400">مانده بدهی:</dt>
                    <dd class="font-black text-rose-600 dark:text-rose-400">{{ $money($remainingAmount) }}</dd>
                </div>
            </dl>
            <div class="p-3.5 rounded-xl bg-rose-50/60 dark:bg-rose-950/20 border border-rose-100 dark:border-rose-900/40 flex items-start gap-2.5 text-rose-800 dark:text-rose-300">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['warn'] }}"/></svg>
                <span class="text-xs leading-relaxed font-bold">توجه: این عملیات غیرقابل بازگشت است. سفارش فعال و لایسنس‌های مرتبط با این صورتحساب نیز به حالت لغوشده منتقل خواهند شد.</span>
            </div>
            <form action="{{ route('reseller.invoices.cancel', $invoice->id) }}" method="POST"
                  @submit="isCancellingInvoice = true" class="pt-1 flex items-center justify-end gap-2.5">
                @csrf
                <button type="button" @click="openCancelInvoiceModal = false"
                        class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors cursor-pointer">
                    انصراف
                </button>
                <button type="submit" :disabled="isCancellingInvoice"
                        class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white text-xs font-bold shadow-xs shadow-rose-600/20 transition-colors cursor-pointer flex items-center gap-2">
                    <svg x-show="isCancellingInvoice" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    <span>بله، فاکتور لغو شود</span>
                </button>
            </form>
        </x-ui.modal>

        {{-- Cancel payment --}}
        <x-ui.modal show="openCancelPaymentModal" close="openCancelPaymentModal = false">
            <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700">
                <span class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['card'] }}"/></svg>
                </span>
                <h3 class="text-base font-black text-gray-900 dark:text-white">تأیید لغو ردیف پرداختی</h3>
            </div>
            <p class="text-sm font-bold text-gray-700 dark:text-gray-300 leading-relaxed">
                آیا از لغو این تراکنش پرداختی اطمینان دارید؟ مبلغ پرداختی مجدداً به مانده بدهی فاکتور بازخواهد گشت.
            </p>
            <dl class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 space-y-2.5 text-xs">
                <div class="flex justify-between items-center gap-3">
                    <dt class="text-gray-500 dark:text-gray-400">مبلغ تراکنش:</dt>
                    <dd x-text="cancelPaymentDetails.amount" class="font-black tabular-nums text-emerald-600 dark:text-emerald-400 text-sm"></dd>
                </div>
                <div class="flex justify-between items-center gap-3">
                    <dt class="text-gray-500 dark:text-gray-400">تاریخ پرداخت:</dt>
                    <dd x-text="cancelPaymentDetails.date" class="font-bold tabular-nums text-gray-800 dark:text-gray-200"></dd>
                </div>
                <div class="flex justify-between items-center gap-3">
                    <dt class="text-gray-500 dark:text-gray-400">روش پرداخت:</dt>
                    <dd x-text="cancelPaymentDetails.method" class="font-bold text-gray-800 dark:text-gray-200 text-end"></dd>
                </div>
                <div x-show="cancelPaymentDetails.transaction_id && cancelPaymentDetails.transaction_id !== '—'"
                     class="flex justify-between items-center gap-3 pt-2 border-t border-gray-200/60 dark:border-gray-700/60">
                    <dt class="text-gray-500 dark:text-gray-400">کد رهگیری:</dt>
                    <dd x-text="cancelPaymentDetails.transaction_id" dir="ltr" class="font-medium tabular-nums text-gray-700 dark:text-gray-300 break-all"></dd>
                </div>
            </dl>
            <div class="p-3.5 rounded-xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900/40 flex items-start gap-2.5 text-amber-800 dark:text-amber-300">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['info'] }}"/></svg>
                <span class="text-xs leading-relaxed font-bold">پس از لغو، وضعیت پرداخت به «لغو شده» تغییر یافته و در صورت تسویه کامل قبلی، وضعیت فاکتور به «در انتظار پرداخت» باز خواهد گشت.</span>
            </div>
            <form :action="cancelPaymentActionUrl" method="POST"
                  @submit="isCancellingPayment = true" class="pt-1 flex items-center justify-end gap-2.5">
                @csrf
                <button type="button" @click="openCancelPaymentModal = false"
                        class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors cursor-pointer">
                    انصراف
                </button>
                <button type="submit" :disabled="isCancellingPayment"
                        class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-50 text-white text-xs font-bold shadow-xs shadow-rose-600/20 transition-colors cursor-pointer flex items-center gap-2">
                    <svg x-show="isCancellingPayment" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    <span>بله، پرداخت لغو شود</span>
                </button>
            </form>
        </x-ui.modal>

        @include('resellerhub::partials.toast')
    </div>
    @include('resellerhub::partials.prevent-double-submit')
@endsection

@push('scripts')
    <script>
        document.getElementById('pdf-download-btn')?.addEventListener('click', function () {
            const btn = this;
            const iconDef = document.getElementById('pdf-icon-default');
            const iconSpin = document.getElementById('pdf-icon-spinner');
            const btnText = document.getElementById('pdf-btn-text');
            if (iconDef && iconSpin && btnText) {
                iconDef.classList.add('hidden');
                iconSpin.classList.remove('hidden');
                btnText.textContent = 'در حال ساخت PDF...';
                btn.classList.add('opacity-75', 'pointer-events-none');
                setTimeout(() => {
                    iconDef.classList.remove('hidden');
                    iconSpin.classList.add('hidden');
                    btnText.textContent = 'دانلود PDF';
                    btn.classList.remove('opacity-75', 'pointer-events-none');
                }, 30000);
            }
        });
    </script>
@endpush
