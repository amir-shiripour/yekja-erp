@php use Modules\ResellerHub\App\Helpers\ResellerHelper; @endphp
@extends('layouts.user')
@section('title', 'ثبت پرداختی فاکتور #' . $invoice->invoice_number)

@php
    $conversionFactor = $conversionFactor ?? 1.0;
    $currency         = $currency ?? 'toman';
    $currencyLabel    = reseller_currency_label($currency);

    $useGlobalPayment = filter_var($resellerSettings['reseller_use_global_payment_settings'] ?? true, FILTER_VALIDATE_BOOLEAN);

    $onlineGateways = [];
    $bankTransferAccounts = [];
    $posDevices = [];
    $activePaymentMethods = [];

    if ($useGlobalPayment) {
        $activePaymentMethods = json_decode($settings['active_payment_methods'] ?? '[]', true);
        if (!is_array($activePaymentMethods)) {
            $activePaymentMethods = [];
        }

        $activeSystemGateways = ResellerHelper::getAvailableGateways();
        foreach ($activeSystemGateways as $gKey => $gInfo) {
            $onlineGateways[$gKey] = $gInfo['name'];
        }

        $rawAccounts = in_array('transfer', $activePaymentMethods) ? json_decode($settings['bank_transfer_accounts'] ?? '[]', true) : [];
        if (is_array($rawAccounts)) {
            foreach ($rawAccounts as $acc) {
                if (is_array($acc)) {
                    $bankTransferAccounts[] = $acc;
                }
            }
        }
        $posDevices = in_array('pos', $activePaymentMethods) ? json_decode($settings['pos_devices'] ?? '[]', true) : [];
    }

    // TEMPORARY local design aid: ?demo=1 fills every payment method with fake data (remove with the dev toolbar)
    $demoPayment = app()->isLocal() && request()->boolean('demo');
    if ($demoPayment) {
        $useGlobalPayment = true;
        $activePaymentMethods = ['online', 'transfer', 'pos', 'cod'];
        $onlineGateways = ['zibal' => 'زیبال', 'zarinpal' => 'زرین‌پال', 'idpay' => 'آیدی‌پی'];
        $bankTransferAccounts = [
            ['id' => 'demo1', 'bank_name' => 'بانک ملت', 'name' => 'حساب اصلی', 'owner_name' => 'شرکت نمونه', 'card_number' => '6104337812345678', 'account_number' => '1234567890', 'iban' => 'IR120120000000001234567890'],
            ['id' => 'demo2', 'bank_name' => 'بانک ملی', 'name' => 'حساب دوم', 'owner_name' => 'علی محمدی با نام بسیار طولانی برای تست', 'card_number' => '6037991234567890', 'account_number' => '', 'iban' => ''],
        ];
        $posDevices = [['id' => 'pos1', 'name' => 'کارتخوان دفتر مرکزی', 'description' => 'طبقه دوم'], ['id' => 'pos2', 'name' => 'کارتخوان سیار', 'description' => '']];
        $customerWallet = (object) ['balance' => 250000];
    }

    $hasOnlineMethod = $useGlobalPayment && in_array('online', $activePaymentMethods) && count($onlineGateways) > 0;
    // accounts and devices exist only in the global settings; without them there is nothing to pick
    $hasTransferMethod = $useGlobalPayment && count($bankTransferAccounts) > 0;
    $hasPosMethod = $useGlobalPayment && is_array($posDevices) && count($posDevices) > 0;
    $hasCodMethod = $useGlobalPayment && in_array('cod', $activePaymentMethods);

    $hasManual = $hasTransferMethod || $hasPosMethod || $hasCodMethod;

    $invoiceTotal = $invoice->total * $conversionFactor;
    $paidAmount   = $invoice->calculatePaidAmount() * $conversionFactor;
    $dueAmount    = max(0, $invoiceTotal - $paidAmount);

    $card = 'p-3 sm:p-4 rounded-xl border text-start transition-colors cursor-pointer focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/40';
    $on = 'border-indigo-500 bg-indigo-50/60 dark:bg-indigo-950/30 ring-2 ring-indigo-500/15';
    $off = 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-indigo-300 dark:hover:border-indigo-700';
    $stepNo = 'flex items-center justify-center w-6 h-6 rounded-full text-white font-bold text-xs shrink-0';
    $sectionTitle = 'flex items-center gap-2.5 min-w-0 text-sm sm:text-base font-black text-gray-900 dark:text-white';
    $label = 'block text-xs font-bold text-gray-700 dark:text-gray-300';
    $methodLimit = 6; // cards per group before «نمایش بیشتر»
    $input = 'w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 px-3 text-sm font-bold text-center placeholder:text-xs placeholder:font-medium placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-colors';
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8" x-data="paymentWizard()"
         @pageshow.window="if ($event.persisted) isSubmitting = false">

        {{-- Header (admin-pro hero box) --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <x-ui.back-button :href="route('reseller.invoices.show', $invoice->id)" label="بازگشت به فاکتور" :guard="true" class="ml-1!" />
                <span class="flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                </span>
                <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight flex flex-wrap items-center gap-x-1.5 min-w-0">
                    <span>ثبت پرداختی فاکتور</span>
                    <span class="hidden sm:inline">نمایندگی</span>
                    <span class="text-emerald-600 dark:text-emerald-400 tabular-nums break-all" dir="ltr">#{{ reseller_fa_num($invoice->invoice_number) }}</span>
                </h1>
            </div>
        </header>

        {{-- Invoice summary: captured once, shown as an accordion on mobile/tablet and as the sidebar card on xl --}}
        @php ob_start(); @endphp
        <dl class="space-y-3 text-xs sm:text-sm">
                        <div class="flex flex-wrap justify-between items-center gap-x-3 gap-y-1">
                            <dt class="font-medium text-gray-500 dark:text-gray-400 shrink-0">مشتری:</dt>
                            <dd class="font-bold text-gray-900 dark:text-gray-100 text-end break-words min-w-0">{{ $invoice->sub_account_name ?? '—' }}</dd>
                        </div>
                        @if($invoice->tenant)
                            <div class="flex flex-wrap justify-between items-center gap-x-3 gap-y-1">
                                <dt class="font-medium text-gray-500 dark:text-gray-400 shrink-0">سامانه:</dt>
                                <dd class="font-bold text-indigo-600 dark:text-indigo-400 text-end break-words min-w-0">{{ $invoice->tenant->name }}</dd>
                            </div>
                        @endif
                        <div class="flex flex-wrap justify-between items-center gap-x-3 gap-y-1">
                            <dt class="font-medium text-gray-500 dark:text-gray-400 shrink-0">مبلغ کل فاکتور:</dt>
                            <dd class="font-bold text-gray-900 dark:text-gray-100 shrink-0"><x-ui.money :amount="$invoiceTotal" :currency="$currencyLabel" /></dd>
                        </div>
                        <div class="flex flex-wrap justify-between items-center gap-x-3 gap-y-1 pb-3 border-b border-dashed border-gray-200 dark:border-gray-700">
                            <dt class="font-medium text-gray-500 dark:text-gray-400 shrink-0">پرداخت شده قبلی:</dt>
                            <dd class="font-bold text-emerald-600 dark:text-emerald-400 shrink-0"><x-ui.money :amount="$paidAmount" :currency="$currencyLabel" /></dd>
                        </div>
                        <div class="p-3 rounded-xl bg-amber-50/60 dark:bg-amber-950/20 border border-amber-100 dark:border-amber-900/40 flex flex-wrap justify-between items-center gap-2">
                            <dt class="font-bold text-amber-800 dark:text-amber-300 text-xs">مانده بدهی فاکتور:</dt>
                            <dd class="font-black text-lg text-amber-700 dark:text-amber-300"><x-ui.money :amount="$dueAmount" :currency="$currencyLabel" /></dd>
                        </div>
                    </dl>
        @php $summaryList = new \Illuminate\Support\HtmlString(ob_get_clean()); @endphp
        <x-ui.accordion-card title="خلاصه وضعیت فاکتور" class="xl:hidden" body-class="p-4">
            {{ $summaryList }}
        </x-ui.accordion-card>

        @if(isset($errors) && $errors->any())
            <div x-ref="serverErrors">
                <x-ui.alert variant="error" title="خطا در ثبت اطلاعات!">
                    <ul class="list-disc ps-4 space-y-1 text-xs">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            </div>
        @endif

        <form id="paymentForm" data-leave-guard @if($demoPayment) onsubmit="event.preventDefault(); event.stopImmediatePropagation(); window.toast?.info('حالت دمو: پرداخت ارسال نشد'); return false;" @endif action="{{ route('reseller.invoices.payment.store', $invoice->id) }}" method="POST"
              @submit.prevent="submitForm"
              class="grid grid-cols-1 xl:grid-cols-12 gap-4 sm:gap-6 items-start">
            @csrf

            {{-- Main column. Below xl both columns dissolve into one list: type, method, wallet, rows + submit, totals --}}
            <div class="max-xl:contents xl:col-span-8 2xl:col-span-9 xl:space-y-6 min-w-0">

                {{-- Step 1: payment type --}}
                <x-ui.card x-ref="stepType" class="max-xl:order-1 min-w-0" body-class="p-4 sm:p-6">
                    <x-slot:header>
                        <h2 class="{{ $sectionTitle }}"><span class="{{ $stepNo }} bg-indigo-600">۱</span> انتخاب نوع پرداخت</h2>
                    </x-slot:header>
                    @if(!$hasOnlineMethod && !$hasManual)
                        <x-ui.empty-state title="هیچ روش پرداختی در دسترس نیست" class="py-8! rounded-2xl!"
                                          :description="$useGlobalPayment ? 'هنوز درگاه، حساب بانکی یا کارتخوانی در تنظیمات سیستم فعال نشده است.' : 'گزینه «فراخوانی روش‌های پرداخت از تنظیمات سیستم» در تنظیمات مالی خاموش است.'">
                            <x-slot:icon><svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg></x-slot:icon>
                            @unless($useGlobalPayment)
                                <x-slot:actions><x-ui.link-button class="px-4! py-2!" :href="route('reseller.settings.index', ['tab' => 'finance'])">تنظیمات مالی</x-ui.link-button></x-slot:actions>
                            @endunless
                        </x-ui.empty-state>
                    @else
                    <div class="grid grid-cols-1 {{ $hasOnlineMethod && $hasManual ? 'sm:grid-cols-2' : '' }} gap-3">
                        @if($hasOnlineMethod)
                            <button type="button" @click="setPaymentType('online')" :aria-pressed="(paymentType === 'online').toString()"
                                    class="{{ $card }} flex sm:flex-col items-center sm:justify-center sm:text-center gap-3"
                                    :class="paymentType === 'online' ? '{{ $on }}' : '{{ $off }}'">
                                <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><rect x="2.5" y="5.5" width="19" height="13" rx="2.5"/><path stroke-linecap="round" d="M2.5 9.5h19"/><path stroke-linecap="round" d="M6 14.5h4"/></svg>
                                </span>
                                <span class="text-xs font-bold" :class="paymentType === 'online' ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300'">پرداخت آنلاین</span>
                            </button>
                        @endif

                        @if($hasManual)
                            <button type="button" @click="setPaymentType('manual')" :aria-pressed="(paymentType === 'manual').toString()"
                                    class="{{ $card }} flex sm:flex-col items-center sm:justify-center sm:text-center gap-3"
                                    :class="paymentType === 'manual' ? '{{ $on }}' : '{{ $off }}'">
                                <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.75"/><path stroke-linecap="round" d="M5.5 9v0M18.5 15v0"/></svg>
                                </span>
                                <span class="text-xs font-bold" :class="paymentType === 'manual' ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-700 dark:text-gray-300'">پرداخت بانکی / پوز / در محل</span>
                            </button>
                        @endif
                    </div>
                    @endif
                </x-ui.card>

                {{-- Step 2: exact method --}}
                <div data-step="methods" class="max-xl:order-2 min-w-0" x-data="{ methodsOpen: !!paymentType }" x-init="$watch('paymentType', v => $nextTick(() => methodsOpen = !!v))" x-show="methodsOpen" x-collapse x-cloak>
                    <x-ui.accordion-card title="انتخاب روش دقیق پرداخت" :open="true">
                        <x-slot:icon><span class="{{ $stepNo }} bg-indigo-600">۲</span></x-slot:icon>
                        {{-- switching type swaps the panels; animate the box height instead of jumping --}}
                        <div x-init="$watch('paymentType', (v, o) => { if (!o) return; const from = $el.offsetHeight; $nextTick(() => { const to = $el.offsetHeight; if (from !== to) $el.animate([{ height: from + 'px', overflow: 'hidden' }, { height: to + 'px', overflow: 'hidden' }], { duration: 300, easing: 'cubic-bezier(.4,0,.2,1)' }); }) })">
                            @php
                                $check = fn ($expr) => new \Illuminate\Support\HtmlString(
                                    '<span class="w-5 h-5 rounded-full border-2 flex items-center justify-center transition-colors shrink-0" :class="' . $expr . ' ? \'border-indigo-600 bg-indigo-600 text-white\' : \'border-gray-300 dark:border-gray-600\'">'
                                    . '<svg x-show="' . $expr . '" class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>'
                                );
                            @endphp

                            {{-- Online gateways --}}
                            @if($hasOnlineMethod)
                                <x-ui.show-more :count="count($onlineGateways)" :limit="$methodLimit" button-class="sm:col-span-2 xl:col-span-3" x-show="paymentType === 'online'" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 [&>*]:min-w-0">
                                    @foreach($onlineGateways as $key => $name)
                                        <button type="button" @if($loop->index >= $methodLimit) x-show="more || isMethodSelected('{{ $key }}')" x-collapse x-cloak @endif :aria-pressed="isMethodSelected('{{ $key }}').toString()" @click="toggleMethod('{{ $key }}', 'درگاه {{ $name }}', '{{ $key }}')"
                                                class="{{ $card }} flex items-center justify-between gap-3"
                                                :class="isMethodSelected('{{ $key }}') ? '{{ $on }}' : '{{ $off }}'">
                                            <span class="flex items-center gap-3 min-w-0">
                                                <span class="text-xs font-bold text-gray-900 dark:text-gray-100 break-words">{{ $name }}</span>
                                            </span>
                                            {{ $check("isMethodSelected('" . $key . "')") }}
                                        </button>
                                    @endforeach
                                </x-ui.show-more>
                            @endif

                            {{-- Manual: transfer / POS / COD --}}
                            <div x-show="paymentType === 'manual'" class="space-y-5">
                                @if($hasTransferMethod)
                                    <div class="space-y-2.5">
                                        <h3 class="text-xs font-bold text-gray-600 dark:text-gray-400">کارت به کارت / حواله بانکی</h3>
                                        <x-ui.show-more :count="count($bankTransferAccounts)" :limit="$methodLimit" class="grid grid-cols-1 sm:grid-cols-2 gap-3 [&>*]:min-w-0">
                                            @foreach($bankTransferAccounts as $account)
                                                @php
                                                    $accId = 'transfer-' . ($account['id'] ?? '');
                                                    $bankName = $account['bank_name'] ?? '';
                                                    $ownerName = $account['owner_name'] ?? $account['name'] ?? '';
                                                    if (empty($bankName) && !empty($ownerName) && (str_contains($ownerName, 'بانک') || str_contains($ownerName, 'Bank'))) {
                                                        $bankName = $ownerName;
                                                        $ownerName = '';
                                                    }
                                                    $title = !empty($bankName) ? $bankName : (!empty($ownerName) ? $ownerName : 'حساب بانکی');
                                                @endphp
                                                <button type="button" @if($loop->index >= $methodLimit) x-show="more || isMethodSelected('{{ $accId }}')" x-collapse x-cloak @endif :aria-pressed="isMethodSelected('{{ $accId }}').toString()" @click="toggleMethod('{{ $accId }}', 'حواله/کارت {{ reseller_fa_num($title) }}')"
                                                        class="{{ $card }} flex flex-col gap-3"
                                                        :class="isMethodSelected('{{ $accId }}') ? '{{ $on }}' : '{{ $off }}'">
                                                    <span class="w-full flex items-start justify-between gap-3">
                                                        <span class="flex items-center gap-3 min-w-0">
                                                            <span class="min-w-0">
                                                                <span class="block text-sm font-bold text-gray-900 dark:text-gray-100 break-words">{{ reseller_fa_num($title) }}</span>
                                                                @if(!empty($ownerName))
                                                                    <span class="block text-xs font-medium text-gray-500 dark:text-gray-400 mt-0.5">به نام: {{ reseller_fa_num($ownerName) }}</span>
                                                                @endif
                                                            </span>
                                                        </span>
                                                        {{ $check("isMethodSelected('" . $accId . "')") }}
                                                    </span>
                                                    @if(!empty($account['card_number']) || !empty($account['account_number']) || !empty($account['iban']))
                                                        <span class="w-full space-y-1.5 pt-2.5 border-t border-gray-100 dark:border-gray-700/60 text-xs">
                                                            @foreach(['card_number' => 'شماره کارت:', 'account_number' => 'شماره حساب:', 'iban' => 'شماره شبا:'] as $field => $fieldLabel)
                                                                @if(!empty($account[$field]))
                                                                    <span class="flex items-center justify-between gap-2">
                                                                        <span class="text-gray-500 dark:text-gray-400 font-medium shrink-0">{{ $fieldLabel }}</span>
                                                                        <strong class="font-bold tabular-nums text-gray-800 dark:text-gray-200 break-all text-end" dir="ltr">{{ reseller_fa_num($account[$field]) }}</strong>
                                                                    </span>
                                                                @endif
                                                            @endforeach
                                                        </span>
                                                    @endif
                                                </button>
                                            @endforeach
                                        </x-ui.show-more>
                                    </div>
                                @endif

                                @if($hasPosMethod)
                                    <div class="space-y-2.5">
                                        <h3 class="text-xs font-bold text-gray-600 dark:text-gray-400">دستگاه‌های کارتخوان (POS)</h3>
                                        <x-ui.show-more :count="count($posDevices)" :limit="$methodLimit" class="grid grid-cols-1 sm:grid-cols-2 gap-3 [&>*]:min-w-0">
                                            @foreach($posDevices as $device)
                                                @php $posId = 'pos-' . ($device['id'] ?? ''); @endphp
                                                <button type="button" @if($loop->index >= $methodLimit) x-show="more || isMethodSelected('{{ $posId }}')" x-collapse x-cloak @endif :aria-pressed="isMethodSelected('{{ $posId }}').toString()" @click="toggleMethod('{{ $posId }}', 'دستگاه پوز {{ $device['name'] ?? '' }}')"
                                                        class="{{ $card }} flex items-center justify-between gap-3"
                                                        :class="isMethodSelected('{{ $posId }}') ? '{{ $on }}' : '{{ $off }}'">
                                                    <span class="flex items-center gap-3 min-w-0">
                                                        <span class="min-w-0">
                                                            <span class="block text-xs font-bold text-gray-900 dark:text-gray-100 break-words">{{ $device['name'] ?? 'کارتخوان' }}</span>
                                                            <span class="block text-xs text-gray-500 dark:text-gray-400 mt-0.5 break-words">{{ $device['description'] ?? 'پرداخت با کارتخوان' }}</span>
                                                        </span>
                                                    </span>
                                                    {{ $check("isMethodSelected('" . $posId . "')") }}
                                                </button>
                                            @endforeach
                                        </x-ui.show-more>
                                    </div>
                                @endif

                                @if($hasCodMethod)
                                    <div class="space-y-2.5">
                                        <h3 class="text-xs font-bold text-gray-600 dark:text-gray-400">پرداخت در محل (COD)</h3>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                            <button type="button" :aria-pressed="isMethodSelected('cod').toString()" @click="toggleMethod('cod', 'پرداخت در محل (COD)')"
                                                    class="{{ $card }} flex items-center justify-between gap-3"
                                                    :class="isMethodSelected('cod') ? '{{ $on }}' : '{{ $off }}'">
                                                <span class="flex items-center gap-3 min-w-0">
                                                    <span class="text-xs font-bold text-gray-900 dark:text-gray-100">پرداخت در محل (COD)</span>
                                                </span>
                                                {{ $check("isMethodSelected('cod')") }}
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </x-ui.accordion-card>
                </div>

                {{-- Step 3: payment rows + date + submit --}}
                <div class="max-xl:order-4 min-w-0" x-show="!!(paymentType || selectedRows.length > 0)" x-collapse x-cloak>
                <x-ui.card body-class="p-4 sm:p-6 space-y-5" header-class="flex-nowrap!">
                    <x-slot:header>
                        <h2 class="{{ $sectionTitle }}"><span class="{{ $stepNo }} bg-emerald-600">۳</span> جدول ردیف‌های پرداختی و نهایی‌سازی</h2>
                        <x-ui.badge variant="emerald" class="shrink-0 max-md:hidden">
                            <span class="tabular-nums" x-text="selectedRows.length.toLocaleString('fa-IR')"></span> ردیف
                        </x-ui.badge>
                    </x-slot:header>
                        {{-- submit errors (total above the debt, nothing selected); goes away once the amounts change --}}
                        <div x-ref="formError" x-show="formError" x-collapse x-cloak>
                            <x-ui.alert variant="error"><span class="font-bold" x-text="formError"></span></x-ui.alert>
                        </div>

                        <template x-if="selectedRows.length === 0">
                            <x-ui.empty-state title="هنوز هیچ روش پرداختی انتخاب نشده است."
                                              description="لطفاً از کارت‌های بالا یا کیف پول مشتری، روش پرداخت دلخواه خود را انتخاب کنید." class="py-8! rounded-2xl!">
                                <x-slot:icon>
                                    <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                                </x-slot:icon>
                            </x-ui.empty-state>
                        </template>

                        <div x-show="selectedRows.length > 0" class="space-y-3">
                            <div class="md:hidden flex justify-end">
                                <x-ui.badge variant="emerald"><span class="tabular-nums" x-text="selectedRows.length.toLocaleString('fa-IR')"></span> ردیف</x-ui.badge>
                            </div>
                            <template x-for="(row, index) in selectedRows" :key="row.id">
                                <div class="p-3.5 sm:p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 flex flex-col md:flex-row md:items-end gap-3 md:gap-4"
                                     :data-row="index">
                                    {{-- Hidden inputs --}}
                                    <template x-if="row.type === 'wallet'">
                                        <div class="hidden">
                                            <input type="hidden" name="use_wallet" value="1">
                                            <input type="hidden" name="wallet_amount" :value="getNumericAmount(row.amount)">
                                        </div>
                                    </template>
                                    <template x-if="row.type === 'direct'">
                                        <div class="hidden">
                                            <input type="hidden" :name="'payment_items[' + row.method + '][method]'" :value="row.method">
                                            <input type="hidden" :name="'payment_items[' + row.method + '][amount]'" :value="getNumericAmount(row.amount)">
                                            <input type="hidden" :name="'payment_items[' + row.method + '][transaction_id]'" :value="row.transaction_id">
                                            <input type="hidden" :name="'payment_items[' + row.method + '][gateway]'" :value="row.gateway">
                                        </div>
                                    </template>

                                    {{-- Title (+ mobile delete) --}}
                                    <div class="flex items-center justify-between gap-2.5 md:min-w-[200px] xl:min-w-[130px] 2xl:min-w-[200px] md:self-center">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <div class="min-w-0">
                                                <span class="block text-xs font-bold text-gray-900 dark:text-white break-words" x-text="row.title"></span>
                                                <span class="text-[11px] text-gray-500 dark:text-gray-400" x-text="'ردیف ' + (index + 1).toLocaleString('fa-IR')"></span>
                                            </div>
                                        </div>
                                        <x-ui.delete-button class="md:hidden" x-on:confirmed="removeRow(index)" />
                                    </div>

                                    {{-- Amount --}}
                                    <div class="w-full md:flex-1 md:max-w-xs">
                                        <x-ui.field-label x-bind:for="'amount-' + index">مبلغ پرداختی این ردیف ({{ $currencyLabel }})</x-ui.field-label>
                                        <input type="text" inputmode="numeric" :id="'amount-' + index" data-amount
                                               :value="row.amount"
                                               @input="row.amount = formatPriceInput($event.target.value); $event.target.removeAttribute('data-invalid')"
                                               :readonly="row.is_readonly_amount === true"
                                               placeholder="مبلغ را وارد کنید..."
                                               class="{{ $input }} tabular-nums data-invalid:border-rose-400 data-invalid:ring-2 data-invalid:ring-rose-500/20"
                                               :class="row.is_readonly_amount === true ? 'bg-gray-50 dark:bg-gray-900/60 text-gray-500 cursor-not-allowed' : 'bg-white dark:bg-gray-900 text-gray-900 dark:text-white'">
                                    </div>

                                    {{-- Tracking code --}}
                                    <div class="w-full md:flex-1 md:max-w-xs">
                                        <div class="flex items-center gap-1.5 mb-2">
                                            <label :for="'ref-' + index" class="{{ $label }}" x-text="row.gateway ? 'کد پیگیری' : 'کد پیگیری / ارجاع (اختیاری)'"></label>
                                            <span x-show="row.gateway" class="inline-flex">
                                                <x-ui.info-tip title="کد پیگیری" text="در صورت خالی بودن به درگاه متصل می‌شوید."/>
                                            </span>
                                        </div>
                                        <input type="text" :id="'ref-' + index"
                                               x-model="row.transaction_id"
                                               :readonly="row.is_readonly_id === true"
                                               placeholder="شماره پیگیری..."
                                               class="{{ $input }} font-medium"
                                               :class="row.is_readonly_id === true ? 'bg-gray-50 dark:bg-gray-900/60 text-gray-500 cursor-not-allowed' : 'bg-white dark:bg-gray-900 text-gray-900 dark:text-white'">
                                    </div>

                                    {{-- Desktop delete --}}
                                    <div class="hidden md:flex items-center justify-end ms-auto pb-1">
                                        <x-ui.delete-button x-on:confirmed="removeRow(index)" />
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Date & submit --}}
                        <div class="pt-5 border-t border-gray-100 dark:border-gray-700/50 space-y-4">
                            <div class="sm:max-w-xs">
                                <x-ui.field-label for="payment_date">تاریخ واریز پرداختی‌ها</x-ui.field-label>
                                <input type="text" id="payment_date" name="paid_at" x-model="paidAtDate" readonly data-jdp-only-date
                                       placeholder="انتخاب تاریخ..."
                                       class="{{ $input }} cursor-pointer bg-white dark:bg-gray-900 text-gray-900 dark:text-white tabular-nums">
                            </div>
                            <button type="submit" :disabled="isSubmitting"
                                    class="w-full h-12 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-bold shadow-xs shadow-emerald-600/20 transition-all active:scale-[0.99] flex items-center justify-center gap-2 cursor-pointer">
                                <svg x-show="isSubmitting" x-cloak class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                                <svg x-show="!isSubmitting" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span x-text="isSubmitting ? 'در حال پردازش...' : (hasOnlyOnlineWithoutRef ? 'اتصال به درگاه و پرداخت آنلاین' : 'ثبت نهایی تمامی پرداختی‌ها')">ثبت نهایی تمامی پرداختی‌ها</span>
                            </button>
                        </div>
                </x-ui.card>
                </div>
            </div>

            {{-- Sidebar: summary, wallet, breakdown --}}
            <div class="max-xl:contents xl:col-span-4 2xl:col-span-3 xl:space-y-6 xl:sticky xl:top-24 min-w-0">
                <x-ui.card title="خلاصه وضعیت فاکتور" class="max-xl:hidden" body-class="p-4 sm:p-5">{{ $summaryList }}</x-ui.card>

                @if(isset($customerWallet) && $customerWallet->balance > 0)
                    <x-ui.card class="max-xl:order-3 min-w-0 bg-emerald-50/40! dark:bg-emerald-950/15! border-emerald-100! dark:border-emerald-900/40!"
                               header-class="border-emerald-100! dark:border-emerald-900/40!" body-class="p-4 sm:p-5">
                        <x-slot:header>
                            <div class="flex items-start gap-2.5 min-w-0">
                                <span class="text-emerald-600 dark:text-emerald-400 shrink-0">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                </span>
                                <div class="min-w-0">
                                    <h2 class="text-sm font-black text-gray-900 dark:text-white">پرداخت از کیف پول مشتری</h2>
                                    <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">موجودی: <x-ui.money class="font-bold text-emerald-700 dark:text-emerald-300" :amount="$customerWallet->balance * $conversionFactor" :currency="$currencyLabel" /></p>
                                </div>
                            </div>
                        </x-slot:header>
                            <x-ui.checkbox color="emerald" checked-expr="isWalletSelected()" x-on:change="toggleWallet()"
                                           label-expr="isWalletSelected() ? 'کسر از کیف پول فعال است' : 'افزودن کیف پول به پرداختی‌ها'" />
                    </x-ui.card>
                @endif

                <div class="max-xl:order-5 min-w-0" x-show="selectedRows.length > 0" x-collapse x-cloak>
                <x-ui.card title="ترکیب پرداختی‌های این فرم" body-class="p-4 sm:p-5">
                    <x-slot:icon><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg></x-slot:icon>
                    <dl class="space-y-2.5 text-xs">
                        <div class="flex justify-between items-center gap-3 text-gray-600 dark:text-gray-300" x-show="walletDeduction > 0">
                            <dt class="font-medium">کسر از کیف پول:</dt>
                            <dd class="font-bold text-emerald-600 dark:text-emerald-400"><x-ui.money expr="walletDeduction" :currency="$currencyLabel" /></dd>
                        </div>
                        <div class="flex justify-between items-center gap-3 text-gray-600 dark:text-gray-300" x-show="totalDirectPaymentsAmount > 0">
                            <dt class="font-medium">مجموع مستقیم:</dt>
                            <dd class="font-bold text-indigo-600 dark:text-indigo-400"><x-ui.money expr="totalDirectPaymentsAmount" :currency="$currencyLabel" /></dd>
                        </div>
                        <div class="pt-2.5 border-t border-gray-100 dark:border-gray-700 flex justify-between items-center gap-3">
                            <dt class="font-black text-gray-900 dark:text-white">مجموع پرداختی فرم:</dt>
                            <dd class="font-black text-base text-emerald-600 dark:text-emerald-400"><x-ui.money expr="totalPaidInForm" :currency="$currencyLabel" /></dd>
                        </div>
                        <div class="flex justify-between items-center gap-3 text-gray-500 dark:text-gray-400">
                            <dt class="font-medium">مانده بدهی نهایی:</dt>
                            <dd class="font-bold" :class="remainingUnpaidInForm === 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'"><x-ui.money expr="remainingUnpaidInForm" :currency="$currencyLabel" /></dd>
                        </div>
                    </dl>
                </x-ui.card>
                </div>
            </div>
        </form>
        <x-ui.leave-confirm />
    </div>

    @push('scripts')
        <script>
            document.addEventListener('alpine:init', () => {
                Alpine.data('paymentWizard', () => ({
                    isSubmitting: false,
                    invoiceTotal: {{ $invoiceTotal }},
                    dueAmount: {{ $dueAmount }},
                    walletBalance: {{ isset($customerWallet) ? ((float)$customerWallet->balance * $conversionFactor) : 0 }},
                    paymentType: null,
                    showMethodDetails: true,
                    paidAtDate: '',

                    selectedRows: [],
                    formError: '',

                    // x-ui.toast (the module's showResellerNotice modal isn't loaded on this page)
                    notify(message, title) {
                        if (window.toast) window.toast.error(message, title);
                        else if (typeof window.showResellerNotice === 'function') window.showResellerNotice({ title, message, type: 'warning' });
                    },

                    // submit errors show as an alert box on top of the rows, not as a toast
                    showFormError(message, input) {
                        this.formError = message;
                        // the box is still display:none in this tick, and hidden elements can't be scrolled to
                        this.$nextTick(() => requestAnimationFrame(() => this.$refs.formError.scrollIntoView({ behavior: 'smooth', block: 'center' })));
                        if (input) setTimeout(() => input.focus({ preventScroll: true }), 350);
                    },

                    focusInvalid(el) {
                        if (!el) return;
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        if (el.matches('input')) setTimeout(() => el.focus({ preventScroll: true }), 350);
                    },

                    isWalletSelected() {
                        return this.selectedRows.some(r => r.type === 'wallet');
                    },

                    isMethodSelected(methodId) {
                        return this.selectedRows.some(r => r.method === methodId);
                    },

                    setPaymentType(type) {
                        if (this.paymentType !== type) {
                            this.paymentType = type;
                            this.showMethodDetails = true;
                        }
                    },

                    toggleWallet() {
                        let index = this.selectedRows.findIndex(r => r.type === 'wallet');
                        if (index > -1) {
                            this.selectedRows.splice(index, 1);
                        } else {
                            if (this.walletBalance <= 0) {
                                this.notify('موجودی کیف پول مشتری صفر است.', 'موجودی کیف پول');
                                return;
                            }
                            let rem = this.remainingUnpaidInForm;
                            let initialWalletAmt = Math.min(this.walletBalance, rem > 0 ? rem : this.dueAmount);
                            this.selectedRows.push({
                                id: 'wallet',
                                type: 'wallet',
                                method: 'wallet',
                                title: 'پرداخت از کیف پول مشتری',
                                amount: this.formatPriceInput(initialWalletAmt),
                                transaction_id: 'کیف پول',
                                is_readonly_amount: false,
                                is_readonly_id: true
                            });
                        }
                    },

                    toggleMethod(methodId, title, gateway = '') {
                        let index = this.selectedRows.findIndex(r => r.method === methodId);
                        if (index > -1) {
                            this.selectedRows.splice(index, 1);
                        } else {
                            let rem = this.remainingUnpaidInForm;
                            let initialAmt = rem > 0 ? rem : this.dueAmount;
                            this.selectedRows.push({
                                id: methodId,
                                type: 'direct',
                                method: methodId,
                                title: title,
                                amount: this.formatPriceInput(initialAmt),
                                transaction_id: '',
                                gateway: gateway,
                                is_readonly_amount: false,
                                is_readonly_id: false
                            });
                        }
                    },

                    removeRow(index) {
                        this.selectedRows.splice(index, 1);
                    },

                    get walletDeduction() {
                        let r = this.selectedRows.find(item => item.type === 'wallet');
                        if (!r) return 0;
                        let amt = this.getNumericAmount(r.amount);
                        return Math.min(amt, Math.min(this.walletBalance, this.dueAmount));
                    },

                    get totalDirectPaymentsAmount() {
                        return this.selectedRows
                            .filter(r => r.type === 'direct')
                            .reduce((sum, r) => sum + this.getNumericAmount(r.amount), 0);
                    },

                    get totalPaidInForm() {
                        return this.walletDeduction + this.totalDirectPaymentsAmount;
                    },

                    get remainingUnpaidInForm() {
                        return Math.max(0, this.dueAmount - this.totalPaidInForm);
                    },

                    get hasOnlyOnlineWithoutRef() {
                        return this.selectedRows.length === 1 &&
                            this.selectedRows[0].type === 'direct' &&
                            Boolean(this.selectedRows[0].gateway) &&
                            !this.selectedRows[0].transaction_id;
                    },

                    init() {
                        const oldWallet = @json(old('use_wallet'));
                        if (oldWallet) {
                            let oldWAmt = @json(old('wallet_amount', ''));
                            this.selectedRows.push({
                                id: 'wallet',
                                type: 'wallet',
                                method: 'wallet',
                                title: 'پرداخت از کیف پول مشتری',
                                amount: oldWAmt ? this.formatPriceInput(oldWAmt) : this.formatPriceInput(Math.min(this.walletBalance, this.dueAmount)),
                                transaction_id: 'کیف پول',
                                is_readonly_amount: false,
                                is_readonly_id: true
                            });
                        }

                        const oldPaymentItems = @json(old('payment_items', []));
                        if (typeof oldPaymentItems === 'object' && oldPaymentItems !== null) {
                            Object.keys(oldPaymentItems).forEach(key => {
                                let item = oldPaymentItems[key];
                                if (item && item.method) {
                                    this.selectedRows.push({
                                        id: item.method,
                                        type: 'direct',
                                        method: item.method,
                                        title: 'روش ' + item.method,
                                        amount: this.formatPriceInput(item.amount || ''),
                                        transaction_id: item.transaction_id || '',
                                        gateway: item.gateway || '',
                                        is_readonly_amount: false,
                                        is_readonly_id: false
                                    });
                                }
                            });
                        }

                        this.setDefaultDates();

                        this.$watch('totalPaidInForm', () => {
                            this.formError = '';
                            document.querySelectorAll('#paymentForm [data-amount][data-invalid]').forEach(i => i.removeAttribute('data-invalid'));
                        });

                        // server-side validation failed: toast + bring the error box into view
                        if (this.$refs.serverErrors) {
                            this.$nextTick(() => {
                                this.notify('لطفا موارد مشخص‌شده را تکمیل نمایید');
                                this.focusInvalid(this.$refs.serverErrors);
                            });
                        }
                    },

                    gregorianToJalali(date) {
                        try {
                            const formatter = new Intl.DateTimeFormat('en-US', {
                                calendar: 'persian',
                                year: 'numeric',
                                month: '2-digit',
                                day: '2-digit'
                            });
                            let parts = formatter.formatToParts(date);
                            let y = parts.find(p => p.type === 'year').value;
                            let m = parts.find(p => p.type === 'month').value;
                            let d = parts.find(p => p.type === 'day').value;
                            return `${y}/${m.toString().padStart(2, '0')}/${d.toString().padStart(2, '0')}`;
                        } catch (e) {
                            return '';
                        }
                    },

                    setDefaultDates() {
                        const todayJalali = this.gregorianToJalali(new Date());
                        this.paidAtDate = todayJalali;
                        this.$nextTick(() => {
                            const el = document.querySelector('input[name="paid_at"]');
                            if (el) {
                                el.value = this.paidAtDate;
                                el.dispatchEvent(new Event('input', {bubbles: true}));
                                el.dispatchEvent(new Event('change', {bubbles: true}));
                            }
                        });
                    },

                    submitForm(event) {
                        if (this.isSubmitting) {
                            if (event) event.preventDefault();
                            return false;
                        }

                        let totalPaid = this.totalPaidInForm;

                        if (totalPaid <= 0) {
                            const amount = [...document.querySelectorAll('#paymentForm [data-amount]')].find(i => this.getNumericAmount(i.value) <= 0);
                            if (amount) amount.setAttribute('data-invalid', '');
                            this.showFormError('لطفاً حداقل یک روش پرداخت را انتخاب یا مبلغی وارد کنید.', amount);
                            return;
                        }

                        if (totalPaid > this.dueAmount) {
                            const amounts = [...document.querySelectorAll('#paymentForm [data-amount]')];
                            amounts.forEach(i => i.setAttribute('data-invalid', ''));
                            this.showFormError('مجموع مبالغ پرداختی (' + this.formatPriceInput(totalPaid) + ' ' + @json($currencyLabel) +') نمی‌تواند بیشتر از مانده بدهی فاکتور (' + this.formatPriceInput(this.dueAmount) + ' ' + @json($currencyLabel) +') باشد.', amounts[0]);
                            return;
                        }

                        this.isSubmitting = true;
                        const form = document.getElementById('paymentForm');
                        if (form) {
                            form.submit();
                        } else if (this.$el && typeof this.$el.submit === 'function') {
                            this.$el.submit();
                        }
                    },

                    getNumericAmount(val) {
                        if (!val) return 0;
                        return Number(String(val)
                            .replace(/[\u06F0-\u06F9]/g, d => d.charCodeAt(0) - 0x06F0)
                            .replace(/[\u0660-\u0669]/g, d => d.charCodeAt(0) - 0x0660)
                            .replace(/[^\d]/g, ''));
                    },

                    formatPriceInput(val) {
                        if (val === null || val === undefined || val === '') return '';
                        let num_str = String(val)
                            .replace(/[\u06F0-\u06F9]/g, d => d.charCodeAt(0) - 0x06F0)
                            .replace(/[\u0660-\u0669]/g, d => d.charCodeAt(0) - 0x0660)
                            .replace(/[^\d]/g, '');
                        if (num_str === '') return '';
                        return Number(num_str).toLocaleString('en-US');
                    },
                }));
            });
        </script>
    @endpush

    @include('resellerhub::partials.toast')
    @include('partials.jalali-date-picker')
@endsection
