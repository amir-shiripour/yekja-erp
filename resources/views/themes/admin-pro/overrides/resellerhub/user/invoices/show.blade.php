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
    // sign on the left of the number, inside x-ui.money
    $minus = "[&>span:first-child]:inline-block [&>span:first-child]:[direction:ltr] [&>span:first-child]:before:content-['−']";
    $plus = "[&>span:first-child]:inline-block [&>span:first-child]:[direction:ltr] [&>span:first-child]:before:content-['+']";
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:justify-center [&>span]:gap-1.5';
    $payBadge = fn ($status) => match ($status) {
        ResellerInvoicePayment::STATUS_CANCELED => ['لغو شده', 'gray'],
        ResellerInvoicePayment::STATUS_FAILED => ['ناموفق', 'rose'],
        ResellerInvoicePayment::STATUS_PENDING => ['در انتظار', 'amber'],
        default => ['پرداخت شده', 'emerald'],
    };
    $typeVariants = ['package' => 'indigo', 'package_upgrade' => 'emerald', 'module' => 'purple', 'setup_fee' => 'amber', 'custom_domain' => 'sky', 'white_label' => 'sky'];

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
        'amount' => (float) $p->amount,
        'method' => ResellerInvoicePayment::formatMethodName($p->method, $p->gateway),
        'transaction_id' => $p->transaction_id ?: '—',
    ]);

    // related-document banners (item addition / upgrade / renewal)
    $tones = [
        'emerald' => 'bg-emerald-50/50 dark:bg-emerald-950/15 border-emerald-100 dark:border-emerald-900/40',
        'sky' => 'bg-sky-50/50 dark:bg-sky-950/15 border-sky-100 dark:border-sky-900/40',
        'purple' => 'bg-purple-50/50 dark:bg-purple-950/15 border-purple-100 dark:border-purple-900/40',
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
            ? [route('reseller.orders.show', $orderModel->id), 'مشاهده سفارش مرتبط']
            : ($invoice->parentInvoice ? [route('reseller.invoices.show', $invoice->parentInvoice->id), 'مشاهده فاکتور پایه'] : null);
        $banners[] = ['tone' => 'emerald', 'icon' => $icon['plus'], 'title' => 'این صورتحساب جهت افزودن ماژول / قابلیت به سفارش صادر گردیده است',
            'tip' => 'این سند بابت افزودن ماژول‌ها و دسترسی‌های جدید به سامانه CRM می‌باشد.', 'links' => $link ? [$link] : []];
    } elseif ($invoice->parentInvoice) {
        $banners[] = $invoice->isUpgrade()
            ? ['tone' => 'emerald', 'icon' => $icon['up'], 'title' => 'این صورتحساب جهت ارتقای پکیج صادر گردیده است',
               'tip' => 'این سند بابت مابه‌التفاوت ارتقای پکیج سامانه CRM نسبت به فاکتور قبلی می‌باشد.',
               'links' => [[route('reseller.invoices.show', $invoice->parentInvoice->id), 'مشاهده فاکتور قبلی']]]
            : ['tone' => 'sky', 'icon' => $icon['refresh'], 'title' => 'این صورتحساب جهت تمدید صادر گردیده است',
               'tip' => 'این سند تمدید دوره اشتراک قبلی سامانه CRM می‌باشد.',
               'links' => [[route('reseller.invoices.show', $invoice->parentInvoice->id), 'مشاهده فاکتور پایه']]];
    }

    // below xl these lists sit directly on the page, without the white frame
    $listFrame = 'max-xl:bg-transparent! max-xl:border-0! max-xl:shadow-none! max-xl:rounded-none!';
    $listHead = 'max-xl:px-0! max-xl:pt-0! max-xl:pb-3! max-xl:border-b-0!';
    $hasSide = $invoice->payments->isNotEmpty() || $invoice->terms || $invoice->notes;
@endphp

@section('content')
    <div x-data="{
            openCancelInvoiceModal: false,
            isCancellingInvoice: false,
            openCancelPaymentModal: false,
            isCancellingPayment: false,
            cancelPaymentActionUrl: '',
            cancelPaymentDetails: { date: '', amount: 0, method: '', transaction_id: '' },
            paymentRows: {{ \Illuminate\Support\Js::from($paymentRows) }},
            askCancelPayment(i) {
                const p = this.paymentRows[i];
                this.cancelPaymentActionUrl = p.url;
                this.cancelPaymentDetails = { date: p.date, amount: p.amount, method: p.method, transaction_id: p.transaction_id };
                this.openCancelPaymentModal = true;
            },
            lockScroll(on) {
                const page = document.documentElement;
                if (on === (page.style.overflow === 'hidden')) return;
                page.style.scrollbarGutter = on && window.innerWidth !== page.clientWidth ? 'stable' : '';
                page.style.overflow = on ? 'hidden' : '';
            }
         }"
         x-effect="lockScroll(openCancelInvoiceModal || openCancelPaymentModal)"
         class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8">

        {{-- Header (admin-pro hero box) --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 sm:gap-x-6">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 grow basis-64">
                    <x-ui.back-button :href="route('reseller.invoices.index')" label="بازگشت به فاکتورها" class="ml-1!" />
                    <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>
                    </span>
                    <div class="min-w-0 flex flex-wrap items-center gap-x-3 gap-y-1.5">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight flex flex-wrap items-center gap-x-2 min-w-0">
                            <span>جزئیات فاکتور</span>
                            <span class="text-indigo-600 dark:text-indigo-400 tabular-nums break-all" dir="ltr">{{ $faNum($invoice->invoice_number) }}</span>
                        </h1>
                        @if($kind)
                            <x-ui.badge :variant="$kind[1]" class="max-sm:hidden">{{ $kind[0] }}</x-ui.badge>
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
                        <x-ui.link-button variant="solid" tone="emerald" :arrow="false" :class="$lbIcon . ' px-3.5! py-2!'" :href="route('reseller.invoices.payment', $invoice->id)">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['card'] }}"/></svg>{{ $invoice->paid_amount == 0 ? 'ثبت پرداختی' : 'ثبت پرداخت جدید' }}
                        </x-ui.link-button>
                        <x-ui.link-button tone="rose" :arrow="false" :class="$lbIcon . ' px-3.5! py-2!'" x-on:click="openCancelInvoiceModal = true">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>لغو فاکتور
                        </x-ui.link-button>
                    @endif

                    <x-ui.link-button id="pdf-download-btn" :arrow="false" :class="$lbIcon . ' px-3.5! py-2!'" :href="route('reseller.invoices.print', $invoice->id)" target="_blank">
                        <svg id="pdf-icon-default" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['print'] }}"/></svg>
                        <svg id="pdf-icon-spinner" class="w-4 h-4 animate-spin hidden shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        <span id="pdf-btn-text">دانلود PDF</span>
                    </x-ui.link-button>
                </div>
            </div>
            @if($kind)
                {{-- mobile: kind badge on its own line, under the kebab --}}
                <div class="sm:hidden flex justify-end mt-3">
                    <x-ui.badge :variant="$kind[1]">{{ $kind[0] }}</x-ui.badge>
                </div>
            @endif
        </header>

        {{-- Flash success/error as an alert box instead of the layout toast --}}
        @php
            $pageFlash = array_filter(['success' => session('success'), 'danger' => session('error')]);
            session()->forget(['success', 'error']);
        @endphp
        @foreach($pageFlash as $tone => $msg)
            <x-portal.alert :tone="$tone" :title="$tone === 'success' ? 'انجام شد' : 'خطا'" role="{{ $tone === 'success' ? 'status' : 'alert' }}"
                            class="rounded-2xl! {{ $tone === 'success' ? 'dark:bg-emerald-950/30! dark:text-emerald-300!' : 'dark:bg-rose-950/30! dark:text-rose-300!' }}">{{ $msg }}</x-portal.alert>
        @endforeach

        {{-- Connected order --}}
        @if($invoice->order)
            <div class="rounded-2xl border p-4 sm:p-5 {{ $tones['emerald'] }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-5">
                    <div class="flex items-start gap-2 sm:gap-3 min-w-0">
                        <span class="flex items-center justify-center shrink-0 text-emerald-600 dark:text-emerald-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['bag'] }}"/></svg>
                        </span>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-black text-xs sm:text-sm text-gray-900 dark:text-white leading-relaxed flex items-center gap-x-2 gap-y-1 flex-wrap">
                                <span>این صورتحساب به سفارش متصل است:</span>
                                <span class="text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $invoice->order->order_number }}</span>
                                <x-ui.badge :variant="$invoice->order->status_enum?->color() ?? 'gray'">{{ $invoice->order->status_label }}</x-ui.badge>
                            </h3>
                            {{-- mobile: label/value rows; sm+: one inline line --}}
                            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-x-3 gap-y-2 sm:gap-y-1 text-xs text-gray-500 dark:text-gray-400 mt-3 sm:mt-1.5 text-start [&>span:not(.dot)]:flex [&>span:not(.dot)]:justify-between [&>span:not(.dot)]:gap-2 sm:[&>span:not(.dot)]:inline">
                                <span>دوره اشتراک: <strong class="text-gray-800 dark:text-gray-200">{{ $invoice->order->billing_cycle_label }}</strong></span>
                                <span class="dot hidden sm:inline text-gray-300 dark:text-gray-600">•</span>
                                <span>سررسید تمدید دوره بعد: <strong class="text-indigo-600 dark:text-indigo-400 tabular-nums">{{ $date($invoice->order->renewal_date ?? $invoice->order->end_date) }}</strong></span>
                                @if($invoice->order->renewal_price)
                                    <span class="dot hidden sm:inline text-gray-300 dark:text-gray-600">•</span>
                                    <span>مبلغ تمدید دوره: <strong class="text-gray-800 dark:text-gray-200"><x-ui.money :amount="$invoice->order->renewal_price" :currency="$currencyLabel" /></strong></span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <x-ui.link-button variant="solid" tone="emerald" class="max-sm:w-full justify-center px-3.5! py-2!" :href="route('reseller.orders.show', $invoice->order->id)">مشاهده سفارش و لایسنس</x-ui.link-button>
                </div>
            </div>
        @endif

        {{-- Related documents (item addition / upgrade / renewal / later renewals) --}}
        @foreach($banners as $b)
            <div class="rounded-2xl border p-4 sm:p-5 {{ $tones[$b['tone']] }}">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-start sm:items-center gap-2 sm:gap-3 min-w-0">
                        <span class="flex items-center justify-center shrink-0 max-sm:mt-0.5 {{ $b['tone'] === 'sky' ? 'text-sky-600 dark:text-sky-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $b['icon'] }}"/></svg>
                        </span>
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white leading-relaxed">{{ $b['title'] }}</h3>
                        </div>
                    </div>
                    @foreach($b['links'] as [$href, $text])
                        <x-ui.link-button variant="solid" tone="emerald" :class="'max-sm:ms-auto px-3.5! py-2! ' . ($b['tone'] === 'sky' ? 'bg-sky-600! hover:bg-sky-700!' : '')" :href="$href">{{ $text }}</x-ui.link-button>
                    @endforeach
                </div>
            </div>
        @endforeach

        @if($invoice->renewals->isNotEmpty())
            <div class="rounded-2xl border p-4 sm:p-5 {{ $tones['purple'] }}">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="flex items-center justify-center shrink-0 text-purple-600 dark:text-purple-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['clock'] }}"/></svg>
                        </span>
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white leading-relaxed">فاکتورهای تمدید دوره‌های بعدی برای این سند:</h3>
                            <x-ui.info-tip :text="'تاکنون ' . $faNum($invoice->renewals->count()) . ' دوره تمدید برای این سامانه صادر شده است.'" title="فاکتورهای تمدید" class="shrink-0"/>
                        </div>
                    </div>
                    <x-ui.show-more :count="$invoice->renewals->count()" button-class="" class="flex flex-wrap gap-2 min-w-0">
                        @foreach($invoice->renewals as $ren)
                            <div @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif>
                                <x-ui.link-button tone="purple" class="px-3.5! py-2! tabular-nums bg-purple-100/70! hover:bg-purple-100! dark:bg-purple-900/40! dark:hover:bg-purple-900/60!" :href="route('reseller.invoices.show', $ren->id)">فاکتور #{{ $faNum($ren->invoice_number) }}</x-ui.link-button>
                            </div>
                        @endforeach
                    </x-ui.show-more>
                </div>
            </div>
        @endif

        {{-- Customer --}}
        <x-ui.card title="اطلاعات مشتری و طرفین قرارداد" icon-tone="sky" body-class="p-4 sm:p-6">
            <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg></x-slot:icon>
            <dl class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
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
        </x-ui.card>

        {{-- Line items --}}
        <x-ui.card title="اقلام و خدمات فاکتور" icon-tone="purple" body-class="flex-1" :header-class="$listHead . ' flex-nowrap!'" :class="$listFrame">
            <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['list'] }}"/></svg></x-slot:icon>
            <x-slot:actions>
                <x-ui.badge variant="purple" class="shrink-0">{{ $faNum($visibleItems->count()) }} ردیف</x-ui.badge>
            </x-slot:actions>

            {{-- Below xl: one card per line item, 2 per row from md --}}
            <x-ui.show-more :count="$preparedItems->count()" button-class="md:col-span-2" class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3 [&>*]:min-w-0">
                @foreach($preparedItems as $entry)
                    @php $item = $entry['model']; @endphp
                    <div @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif
                         class="rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs bg-white dark:bg-gray-800">
                    <div class="h-full p-3.5 flex flex-col gap-3">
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
                                <x-ui.badge :variant="$typeVariants[$item->item_type] ?? 'gray'" class="shrink-0">{{ $item->type_label }}</x-ui.badge>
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
                            <div class="mt-auto rounded-xl bg-gray-50 dark:bg-gray-900/40 px-3 py-2 flex flex-wrap items-center justify-between gap-2 text-xs">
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
                                        <span class="font-bold text-gray-900 dark:text-white"><x-ui.money :amount="$item->total_price ?: $item->unit_price" :currency="$currencyLabel" /></span>
                                    @else
                                        <span class="text-[11px] text-gray-400">بدون هزینه</span>
                                    @endif
                                </div>
                            </div>
                        @else
                            <div class="mt-auto rounded-xl bg-gray-50 dark:bg-gray-900/40 p-2.5 grid grid-cols-2 gap-2 text-xs">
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
                                        <span class="font-bold text-rose-600 dark:text-rose-400"><x-ui.money :amount="$item->discount_amount" :currency="$currencyLabel" /></span>
                                    </div>
                                @endif
                                <div class="col-span-2 pt-1.5 border-t border-dashed border-gray-200 dark:border-gray-700 flex items-center justify-between gap-2">
                                    <span class="font-bold text-gray-700 dark:text-gray-300">مبلغ کل:</span>
                                    <span class="font-black text-indigo-600 dark:text-indigo-400"><x-ui.money :amount="$item->total_price" :currency="$currencyLabel" /></span>
                                </div>
                            </div>
                        @endif
                    </div>
                    </div>
                @endforeach
            </x-ui.show-more>

            {{-- Desktop table (>= xl) --}}
            <div class="hidden xl:block overflow-x-auto scrollbar-thin">
                <table class="w-full text-sm text-start">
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
                                    <x-ui.badge :variant="$typeVariants[$item->item_type] ?? 'gray'">{{ $item->type_label }}</x-ui.badge>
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
                                        <x-ui.money :amount="$item->discount_amount" :currency="$currencyLabel" />
                                    @elseif(($entry['isPackage'] || $entry['isUpgrade']) && $effectivePackage && (float)($effectivePackage->discount_value ?? 0) > 0)
                                        @if($effectivePackage->discount_type === 'percent')
                                            <span class="tabular-nums">{{ $faNum($effectivePackage->discount_value) }}٪</span>
                                        @else
                                            <x-ui.money :amount="$effectivePackage->discount_value" :currency="$currencyLabel" />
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
                                        <span class="text-xs font-bold text-gray-900 dark:text-white"><x-ui.money :amount="$item->total_price ?: $item->unit_price" :currency="$currencyLabel" /></span>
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
                                    @if(($item->discount_amount ?? 0) > 0) <x-ui.money :amount="$item->discount_amount" :currency="$currencyLabel" /> @else <span class="text-gray-400">—</span> @endif
                                </td>
                                <td class="px-2 py-3.5 text-center whitespace-nowrap font-bold text-gray-900 dark:text-white"><x-ui.money :amount="$item->total_price" :currency="$currencyLabel" /></td>
                            @endif
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Totals --}}
            <div class="p-4 sm:p-6 max-xl:mt-3 max-xl:rounded-2xl max-xl:border max-xl:shadow-xs max-xl:bg-white max-xl:dark:bg-gray-800 xl:border-t xl:rounded-b-2xl xl:bg-gray-50/70 xl:dark:bg-gray-900/30 border-gray-100 dark:border-gray-700/50">
                <dl class="w-full space-y-3 text-sm">
                    <div class="flex justify-between items-center gap-3 text-gray-600 dark:text-gray-400">
                        <dt class="font-medium">جمع مبالغ اقلام:</dt>
                        <dd class="font-bold text-gray-800 dark:text-gray-200"><x-ui.money :amount="$invoice->subtotal" :currency="$currencyLabel" /></dd>
                    </div>
                    @if($invoice->tax_amount > 0)
                        <div class="flex justify-between items-center gap-3 text-amber-600 dark:text-amber-400">
                            <dt class="font-medium">مالیات و عوارض ({{ $faNum($invoice->tax_percent) }}٪):</dt>
                            <dd class="font-bold"><x-ui.money :class="$plus" :amount="$invoice->tax_amount" :currency="$currencyLabel" /></dd>
                        </div>
                    @endif
                    @if($pkgItemDiscount > 0)
                        <div class="flex justify-between items-center gap-3 text-rose-600 dark:text-rose-400">
                            <dt class="font-medium flex items-center gap-1.5">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tag'] }}"/></svg>
                                تخفیف پکیج:
                            </dt>
                            <dd class="font-bold"><x-ui.money :class="$minus" :amount="$pkgItemDiscount" :currency="$currencyLabel" /></dd>
                        </div>
                    @endif
                    @if($invoice->discount_amount > $pkgItemDiscount)
                        <div class="flex justify-between items-center gap-3 text-rose-600 dark:text-rose-400">
                            <dt class="font-medium">تخفیف عمومی فاکتور:</dt>
                            <dd class="font-bold"><x-ui.money :class="$minus" :amount="$invoice->discount_amount - $pkgItemDiscount" :currency="$currencyLabel" /></dd>
                        </div>
                    @elseif($invoice->discount_amount > 0 && $pkgItemDiscount == 0)
                        <div class="flex justify-between items-center gap-3 text-rose-600 dark:text-rose-400">
                            <dt class="font-medium">مجموع تخفیف‌ها:</dt>
                            <dd class="font-bold"><x-ui.money :class="$minus" :amount="$invoice->discount_amount" :currency="$currencyLabel" /></dd>
                        </div>
                    @endif
                    @if(!empty($invoice->meta['rounding']['is_rounded']))
                        @php $roundDiff = (int)($invoice->meta['rounding']['diff'] ?? 0); @endphp
                        <div class="flex justify-between items-center gap-3 {{ $roundDiff > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                            <dt class="font-medium">تعدیل رندسازی مبلغ:</dt>
                            <dd class="font-bold"><x-ui.money :class="$roundDiff > 0 ? $plus : $minus" :amount="abs($roundDiff)" :currency="$currencyLabel" /></dd>
                        </div>
                    @endif
                    <div class="pt-3 border-t-2 border-dashed border-gray-200 dark:border-gray-700 flex justify-between items-center gap-3">
                        <dt class="font-black text-gray-900 dark:text-white text-sm sm:text-base flex items-center gap-1.5">مبلغ نهایی: </dt>
                        <dd class="font-black text-indigo-600 dark:text-indigo-400 text-lg sm:text-2xl"><x-ui.money :amount="$invoice->total" :currency="$currencyLabel" /></dd>
                    </div>
                </dl>
            </div>
        </x-ui.card>

        {{-- Connected tenant & package --}}
        @if($invoice->tenant || $effectivePackage)
            @php
                $row = 'flex justify-between items-center gap-3 py-2 border-b border-gray-100 dark:border-gray-700/50 last:border-b-0';
                $rowKey = 'text-gray-500 dark:text-gray-400 font-medium shrink-0';
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-6 items-stretch">
                @if($invoice->tenant)
                    <x-ui.card title="سامانه CRM متصل" body-class="px-4 sm:px-6 py-3 flex-1" header-class="flex-nowrap!" footer-class="p-3!">
                        <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['building'] }}"/></svg></x-slot:icon>
                        <x-slot:actions>
                            <x-ui.badge :variant="$invoice->tenant->isActive() ? 'emerald' : 'rose'" :dot="true" class="shrink-0">{{ $invoice->tenant->isActive() ? 'فعال' : 'غیرفعال' }}</x-ui.badge>
                        </x-slot:actions>
                        <dl class="text-xs">
                            <div class="{{ $row }}"><dt class="{{ $rowKey }}">نام سامانه:</dt><dd class="font-bold text-gray-900 dark:text-gray-100 text-end break-words min-w-0">{{ $invoice->tenant->name }}</dd></div>
                            <div class="{{ $row }}"><dt class="{{ $rowKey }}">زیردامنه:</dt><dd class="font-bold text-indigo-600 dark:text-indigo-400 truncate min-w-0" dir="ltr">{{ $invoice->tenant->subdomain }}</dd></div>
                            @if($invoice->tenant->custom_domain)
                                <div class="{{ $row }}"><dt class="{{ $rowKey }}">دامنه اختصاصی:</dt><dd class="font-bold text-sky-600 dark:text-sky-400 truncate min-w-0" dir="ltr">{{ $invoice->tenant->custom_domain }}</dd></div>
                            @endif
                            <div class="{{ $row }}"><dt class="{{ $rowKey }}">شناسه سیستم:</dt><dd class="text-gray-600 dark:text-gray-300 tabular-nums" dir="ltr">#{{ $invoice->tenant->id }}</dd></div>
                        </dl>
                        @if($invoice->tenant->url)
                            <x-slot:footer>
                                <x-ui.link-button :arrow="false" :class="$lbIcon . ' w-full justify-center py-2!'" :href="$invoice->tenant->url" target="_blank" rel="noopener">
                                    ورود به محیط سامانه CRM<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                                </x-ui.link-button>
                            </x-slot:footer>
                        @endif
                    </x-ui.card>
                @endif

                @if($effectivePackage)
                    @php $pkgHasDiscount = (float)($effectivePackage->discount_value ?? 0) > 0 || ($packageItem && $packageItem->discount_amount > 0); @endphp
                    <x-ui.card body-class="px-4 sm:px-6 py-4 flex-1" footer-class="p-3!">
                        <x-slot:header>
                            <h2 class="min-w-0 text-sm sm:text-base font-black text-gray-900 dark:text-white break-words">پکیج: {{ $effectivePackage->name }}</h2>
                        </x-slot:header>
                            <div class="rounded-xl px-3.5 py-3 border flex items-center justify-between gap-2 {{ $pkgHasDiscount ? 'bg-rose-50/50 dark:bg-rose-950/15 border-rose-100 dark:border-rose-900/40' : 'bg-gray-50/70 dark:bg-gray-900/30 border-gray-100 dark:border-gray-700/50' }}">
                                <span class="text-xs font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                                    <svg class="w-4 h-4 text-rose-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tag'] }}"/></svg>
                                    تخفیف پکیج:
                                    @if((float)($effectivePackage->discount_value ?? 0) > 0)
                                        <x-ui.info-tip text="این تخفیف روی تعرفه استاندارد دوره‌های این پکیج به صورت پیش‌فرض فعال و اعمال شده است." title="تخفیف پکیج"/>
                                    @endif
                                </span>
                                @if((float)($effectivePackage->discount_value ?? 0) > 0)
                                    <span class="text-sm font-bold text-rose-600 dark:text-rose-400">{{ $effectivePackage->discount_type === 'percent' ? $faNum($effectivePackage->discount_value) . '٪' : '' }}@if($effectivePackage->discount_type !== 'percent')<x-ui.money :amount="$effectivePackage->discount_value" :currency="$currencyLabel" />@endif</span>
                                @elseif($packageItem && $packageItem->discount_amount > 0)
                                    <span class="text-sm font-bold text-rose-600 dark:text-rose-400"><x-ui.money :amount="$packageItem->discount_amount" :currency="$currencyLabel" /></span>
                                @else
                                    <span class="text-xs font-medium text-gray-400">بدون تخفیف</span>
                                @endif
                            </div>
                            <dl class="text-xs mt-2">
                                <div class="{{ $row }}"><dt class="{{ $rowKey }}">تعداد ماژول‌های پکیج:</dt><dd class="font-bold text-gray-900 dark:text-gray-100">{{ $faNum($effectivePackage->modules_count) }} ماژول</dd></div>
                                <div class="{{ $row }}"><dt class="{{ $rowKey }}">تعداد امکانات پکیج:</dt><dd class="font-bold text-gray-900 dark:text-gray-100">{{ $faNum($effectivePackage->features_count) }} قابلیت</dd></div>
                                @if($effectivePackage->yearly_price > 0)
                                    <div class="{{ $row }}"><dt class="{{ $rowKey }}">تعرفه سالانه پایه:</dt><dd class="font-bold text-gray-900 dark:text-gray-100"><x-ui.money :amount="$effectivePackage->yearly_price" :currency="$currencyLabel" /></dd></div>
                                @endif
                                @if($effectivePackage->setup_fee > 0)
                                    <div class="{{ $row }}"><dt class="{{ $rowKey }}">هزینه راه‌اندازی اولیه:</dt><dd class="font-bold text-gray-900 dark:text-gray-100"><x-ui.money :amount="$effectivePackage->setup_fee" :currency="$currencyLabel" /></dd></div>
                                @endif
                            </dl>
                        <x-slot:footer>
                            <x-ui.link-button tone="purple" :arrow="false" :class="$lbIcon . ' w-full justify-center py-2!'" :href="route('reseller.packages.show', $effectivePackage->id)" target="_blank">
                                مشاهده جزییات کامل پکیج<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                            </x-ui.link-button>
                        </x-slot:footer>
                    </x-ui.card>
                @else
                    <x-ui.card title="پکیج: سفارشی (Custom)" body-class="px-4 sm:px-6 py-4 flex-1" header-class="flex-nowrap!">
                        <x-slot:actions><x-ui.badge variant="emerald" class="shrink-0">طرح اختصاصی</x-ui.badge></x-slot:actions>
                            <div class="rounded-xl px-3.5 py-3 border bg-emerald-50/50 dark:bg-emerald-950/15 border-emerald-100 dark:border-emerald-900/40 flex items-center gap-1.5">
                                <span class="text-xs font-bold text-emerald-800 dark:text-emerald-300">سفارشی‌سازی دستی</span>
                                <x-ui.info-tip text="این فاکتور/سفارش دارای پکیج سفارشی است و ماژول‌ها و دسترسی‌های آن به صورت اختصاصی تنظیم گردیده‌اند." title="سفارشی‌سازی دستی" class="[&_[role=tooltip]]:max-w-44"/>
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
                    </x-ui.card>
                @endif
            </div>
        @endif

        {{-- Summary + payments + terms --}}
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-4 sm:gap-6 items-start">
            <x-ui.card title="خلاصه وضعیت فاکتور" header-class="flex-nowrap!"
                       :class="$hasSide ? 'max-xl:order-2 xl:col-span-4' : 'xl:col-span-12'"
                       :body-class="'p-4 sm:p-6 text-sm grid grid-cols-1 gap-4 ' . ($hasSide ? 'max-xl:md:grid-cols-2 max-xl:md:gap-8' : 'md:grid-cols-2 md:gap-8')">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['chart'] }}"/></svg></x-slot:icon>
                <x-slot:actions>
                    <x-ui.badge :variant="$statusVariant" class="shrink-0">{{ $statusLabel }}</x-ui.badge>
                </x-slot:actions>
                    <div class="grid {{ $invoice->due_date ? 'grid-cols-2' : 'grid-cols-1' }} gap-2.5 text-xs content-start">
                        <div class="rounded-xl p-2.5 sm:p-3 bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-700/50 flex items-start gap-2.5 min-w-0">
                            <span class="text-indigo-600 dark:text-indigo-400 shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['cal'] }}"/></svg>
                            </span>
                            <div class="min-w-0">
                                <span class="block text-[11px] text-gray-500 dark:text-gray-400 font-medium">تاریخ صدور</span>
                                <span class="block tabular-nums text-xs sm:text-[13px] font-bold text-gray-800 dark:text-gray-200 mt-1.5">{{ $date($invoice->issue_date) }}</span>
                            </div>
                        </div>
                        @if($invoice->due_date)
                            <div class="rounded-xl p-2.5 sm:p-3 bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-700/50 flex items-start gap-2.5 min-w-0">
                                <span class="text-amber-600 dark:text-amber-400 shrink-0">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['clock'] }}"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <span class="block text-[11px] text-gray-500 dark:text-gray-400 font-medium">تاریخ سررسید</span>
                                    <span class="block tabular-nums text-xs sm:text-[13px] font-bold text-gray-800 dark:text-gray-200 mt-1.5">{{ $date($invoice->due_date) }}</span>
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
                            <dd class="font-bold text-gray-900 dark:text-gray-100"><x-ui.money :amount="$invoice->total" :currency="$currencyLabel" /></dd>
                        </div>
                        <div class="flex justify-between items-center gap-3 text-emerald-600 dark:text-emerald-400">
                            <dt class="font-medium">پرداخت شده:</dt>
                            <dd class="font-bold"><x-ui.money :amount="$invoice->paid_amount" :currency="$currencyLabel" /></dd>
                        </div>
                        <div class="pt-3 border-t-2 border-dashed border-gray-200 dark:border-gray-700 flex justify-between items-center gap-3">
                            <dt class="font-black text-gray-900 dark:text-white">مانده بدهی:</dt>
                            <dd class="font-black text-lg sm:text-xl {{ $remainingAmount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}"><x-ui.money :amount="$remainingAmount" :currency="$currencyLabel" /></dd>
                        </div>
                    </dl>
            </x-ui.card>

            @if($hasSide)
                <div class="xl:col-span-8 space-y-4 sm:space-y-6 max-xl:order-1 min-w-0">
                    @if($invoice->payments->isNotEmpty())
                        <x-ui.card title="اطلاعات پرداخت" icon-tone="emerald" body-class="flex-1" :header-class="$listHead" :class="$listFrame">
                            <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['card'] }}"/></svg></x-slot:icon>
                            @if(!$isCanceled && $remainingAmount > 0)
                                <x-slot:actions>
                                    <x-ui.link-button tone="emerald" :arrow="false" :class="$lbIcon" :href="route('reseller.invoices.payment', $invoice->id)">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>ثبت پرداخت جدید
                                    </x-ui.link-button>
                                </x-slot:actions>
                            @endif

                            {{-- Below xl: one card per payment, 2 per row from md --}}
                            <x-ui.show-more :count="$invoice->payments->count()" button-class="md:col-span-2" class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3 [&>*]:min-w-0">
                                @foreach($invoice->payments as $payment)
                                    @php [$payLabel, $payVariant] = $payBadge($payment->status); @endphp
                                    <div @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif
                                         class="rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs bg-white dark:bg-gray-800">
                                    <div class="h-full p-3.5 flex flex-col gap-2.5">
                                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-gray-100 dark:border-gray-700/50">
                                            <span class="text-xs font-bold tabular-nums text-gray-700 dark:text-gray-300">{{ $date($payment->paid_at) }}</span>
                                            <x-ui.badge :variant="$payVariant">{{ $payLabel }}</x-ui.badge>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs text-gray-500 dark:text-gray-400">مبلغ پرداختی:</span>
                                            <span class="text-sm font-black text-gray-900 dark:text-white"><x-ui.money :amount="$payment->amount" :currency="$currencyLabel" /></span>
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
                                            <div class="mt-auto flex justify-end">
                                                <x-ui.action-button variant="rose" label="لغو تراکنش" x-on:click="askCancelPayment({{ $loop->index }})">
                                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>
                                                </x-ui.action-button>
                                            </div>
                                        @endif
                                    </div>
                                    </div>
                                @endforeach
                            </x-ui.show-more>

                            <div class="hidden xl:block overflow-x-auto scrollbar-thin">
                                <table class="w-full text-sm text-start [&_:is(th,td)]:px-2.5! 2xl:[&_:is(th,td)]:px-4! [&_:is(th,td):first-child]:ps-5! [&_:is(th,td):last-child]:pe-5!">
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
                                        @php [$payLabel, $payVariant] = $payBadge($payment->status); @endphp
                                        <tr class="hover:bg-gray-50/60 dark:hover:bg-gray-900/20 transition-colors">
                                            <td class="px-4 py-3.5 tabular-nums text-gray-700 dark:text-gray-300 text-xs whitespace-nowrap">{{ $date($payment->paid_at) }}</td>
                                            <td class="px-4 py-3.5 font-bold text-gray-900 dark:text-gray-100 whitespace-nowrap"><x-ui.money :amount="$payment->amount" :currency="$currencyLabel" /></td>
                                            <td class="px-4 py-3.5 whitespace-nowrap">
                                                <x-ui.badge :variant="$payVariant">{{ $payLabel }}</x-ui.badge>
                                            </td>
                                            <td class="px-4 py-3.5 text-gray-700 dark:text-gray-300 text-xs font-medium">{{ ResellerInvoicePayment::formatMethodName($payment->method, $payment->gateway) }}</td>
                                            <td class="px-4 py-3.5 text-gray-600 dark:text-gray-400 tabular-nums text-xs" dir="ltr">{{ $payment->transaction_id ?: '—' }}</td>
                                            <td class="px-4 py-3.5 text-gray-600 dark:text-gray-400 text-xs">
                                                @if($payment->notes)<div class="max-w-[76px] min-[1400px]:max-w-[140px] 2xl:max-w-[240px]"><x-ui.clamp>{{ $payment->notes }}</x-ui.clamp></div>@else — @endif
                                            </td>
                                            <td class="px-4 py-3.5 whitespace-nowrap text-end">
                                                @if($payment->status !== 'canceled' && !$isCanceled)
                                                    <x-ui.action-button variant="rose" title="لغو تراکنش" x-on:click="askCancelPayment({{ $loop->index }})">
                                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['ban'] }}"/></svg>
                                                    </x-ui.action-button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </x-ui.card>
                    @endif

                    @if($invoice->terms || $invoice->notes)
                        <x-ui.accordion-card title="شرایط، قوانین و یادداشت فاکتور">
                            <x-slot:icon>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg>
                            </x-slot:icon>
                            <p class="rounded-xl bg-gray-50/70 dark:bg-gray-900/30 border border-gray-100 dark:border-gray-700/50 p-3.5 sm:p-4 text-xs sm:text-sm font-medium text-gray-700 dark:text-gray-200 leading-relaxed sm:leading-loose whitespace-pre-line break-words">{{ trim(($invoice->terms ? $invoice->terms . "\n" : '') . ($invoice->notes ?? '')) }}</p>
                        </x-ui.accordion-card>
                    @endif
                </div>
            @endif
        </div>

        {{-- Cancel invoice --}}
        <x-ui.modal show="openCancelInvoiceModal" close="openCancelInvoiceModal = false" role="dialog" aria-modal="true" x-on:keydown.escape.window="openCancelInvoiceModal = false">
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
                    <dd class="font-bold text-gray-900 dark:text-white"><x-ui.money :amount="$invoice->total" :currency="$currencyLabel" /></dd>
                </div>
                <div class="flex justify-between items-center gap-3 pt-2 border-t border-gray-200/60 dark:border-gray-700/60">
                    <dt class="text-gray-500 dark:text-gray-400">مانده بدهی:</dt>
                    <dd class="font-black text-rose-600 dark:text-rose-400"><x-ui.money :amount="$remainingAmount" :currency="$currencyLabel" /></dd>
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
        <x-ui.modal show="openCancelPaymentModal" close="openCancelPaymentModal = false" role="dialog" aria-modal="true" x-on:keydown.escape.window="openCancelPaymentModal = false">
            <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700">
                <span class="text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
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
                    <dd class="font-black text-emerald-600 dark:text-emerald-400 text-sm"><x-ui.money expr="cancelPaymentDetails.amount" :currency="$currencyLabel" /></dd>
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
