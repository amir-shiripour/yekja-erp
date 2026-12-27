@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;

    $availableGateways = ResellerHelper::getAvailableGateways();
    $defaultGateway = ResellerHelper::getDefaultGateway();
    $currencyLabel = reseller_currency_label();
    $payUrlTemplate = route('portal.invoices.pay.process', ['invoice' => '__INVOICE_ID__']);
    $amountHtml = new \Illuminate\Support\HtmlString('<span x-text="amountParts[0]"></span> <span class="text-[0.75em]" x-text="amountParts[1]"></span>');
@endphp

{{-- x-data stays on a plain div: Blade does not compile @js() inside component-tag attributes --}}
<div x-data="invoicePaymentModalHandler(@js($availableGateways), @js($defaultGateway), @js($currencyLabel), @js($payUrlTemplate))"
     @keydown.escape.window="closeModal()"
     @open-invoice-payment-modal.window="openModal($event.detail)">
    {{-- when a later answer brings other gateways, the key changes and the open window gets the new list --}}
    <span hidden wire:key="gateways-{{ md5(implode(',', array_keys($availableGateways))) }}" x-init="setGateways(@js((object) $availableGateways), @js($defaultGateway))"></span>
<x-ui.modal show="isOpen" close="closeModal()" max-width="max-w-lg" z-index="z-[99999]"
            aria-labelledby="payment-modal-title" role="dialog" aria-modal="true">

    <x-ui.modal-header id="payment-modal-title" title="پرداخت آنلاین فاکتور سفارش" icon-tone="emerald" close="closeModal()">
        <x-slot:icon>
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
        </x-slot:icon>
    </x-ui.modal-header>

        {{-- Flash Error inside modal if any --}}
        @if(session('error'))
            <div
                class="p-3.5 rounded-xl bg-rose-50/70 dark:bg-rose-950/20 text-rose-800 dark:text-rose-300 text-xs font-bold flex items-center gap-2.5">
                <svg class="w-4 h-4 shrink-0 text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        {{-- Invoice Specs Card --}}
        <div
            class="p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs">
                <span class="text-gray-500 dark:text-gray-400">پکیج:</span>
                <div class="flex flex-wrap items-center gap-1.5">
                    <strong class="font-bold text-gray-900 dark:text-white"
                            x-text="packageName || 'اشتراک سامانه'"></strong>
                    <template x-if="hasPackageDiscount">
                        <span
                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-xs font-black bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400">
                            <svg class="w-2.5 h-2.5 text-rose-500" fill="none" viewBox="0 0 24 24"
                                 stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round"
                                                                                stroke-linejoin="round"
                                                                                d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            <span>تخفیف ویژه دوره</span>
                        </span>
                    </template>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs">
                <span class="text-gray-500 dark:text-gray-400">شماره فاکتور:</span>
                <span class="font-semibold text-gray-700 dark:text-gray-300" dir="ltr"
                      x-text="invoiceNumber ? ('#' + invoiceNumber) : '—'"></span>
            </div>

            <template x-if="hasPackageDiscount && discountAmountFormatted">
                <div
                    class="space-y-1.5 pt-1.5 border-t border-dashed border-gray-200 dark:border-gray-700/60 text-xs">
                    <template x-if="originalTotalFormatted">
                        <div
                            class="flex flex-wrap items-center justify-between gap-1.5 text-gray-400 dark:text-gray-500 line-through">
                            <span>تعرفه اصلی پکیج:</span>
                            <span class="dir-ltr" x-text="originalTotalFormatted"></span>
                        </div>
                    </template>
                    <div class="flex flex-wrap items-center justify-between gap-1.5 text-emerald-600 dark:text-emerald-400 font-bold">
                        <span>سود شما از تخفیف پکیج:</span>
                        <span class="dir-ltr" x-text="'− ' + discountAmountFormatted"></span>
                    </div>
                </div>
            </template>

            <x-portal.amount size="sm" label="مبلغ نهایی قابل پرداخت:"
                             :value="$amountHtml"
                             class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 pt-3 border-t border-gray-200/70 dark:border-gray-700/60 [&_p]:mt-0! [&_p]:text-sm [&_p]:font-black [&_p]:text-rose-600 dark:[&_p]:text-rose-400 [&_p:first-child]:text-xs [&_p:first-child]:font-bold [&_p:first-child]:text-gray-900 dark:[&_p:first-child]:text-white" />
        </div>

        {{-- Form for Gateway Submission --}}
        <form :action="getPayUrl()" method="POST" @submit="submitting = true" class="space-y-4">
            @csrf

            {{-- Gateways Selection --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                    درگاه پرداخت آنلاین شاپرک:
                </label>

                <ul class="space-y-2">
                    @foreach($availableGateways as $gwId => $gw)
                        <li>
                            <label :class="selectedGateway === '{{ $gwId }}' ? 'border-emerald-300 dark:border-emerald-700 bg-emerald-50/60 dark:bg-emerald-950/20' : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900/40'"
                                   class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition-colors">
                                <input type="radio" name="gateway" value="{{ $gwId }}" x-model="selectedGateway" class="w-4 h-4 shrink-0 accent-emerald-600 cursor-pointer">
                                <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 border border-gray-200/70 dark:border-gray-700 bg-white dark:bg-gray-800" aria-hidden="true">
                                    <span @class(['w-2.5 h-2.5 rounded-full', match ($gwId) {
                                        'zarinpal' => 'bg-amber-500',
                                        'zibal' => 'bg-emerald-500',
                                        'behpardakht' => 'bg-rose-600',
                                        'sep' => 'bg-blue-600',
                                        default => 'bg-gray-500',
                                    }])></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-xs font-bold text-gray-900 dark:text-white wrap-anywhere">{{ $gw['name'] ?? $gwId }}</span>
                                    <span class="block mt-1 text-[11px] leading-5 text-gray-500 dark:text-gray-400">{{ $gw['description'] ?? 'پرداخت امن با کلیه کارت‌های عضو شتاب' }}</span>
                                </span>
                                <span class="shrink-0" x-show="selectedGateway === '{{ $gwId }}'"><x-ui.badge variant="success">انتخاب شده</x-ui.badge></span>
                            </label>
                        </li>
                    @endforeach
                </ul>
                <p x-show="blockedReason" x-cloak x-text="blockedReason" id="payment-blocked-reason" role="alert"
                   class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/20 text-amber-800 dark:text-amber-300 text-xs leading-5 font-semibold"></p>
            </div>

            {{-- Action Buttons --}}
            <div class="pt-4 flex items-stretch gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button type="submit"
                        :disabled="submitting || !!blockedReason" aria-describedby="payment-blocked-reason"
                        class="flex-1 min-w-0 min-h-11 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-bold flex items-center justify-center gap-2 cursor-pointer transition-colors shadow-xs">
                    <template x-if="submitting">
                        <svg class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <template x-if="!submitting">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </template>
                    <span class="min-w-0"
                        x-text="submitting ? 'در حال اتصال به درگاه بانکی...' : 'پرداخت'"></span>
                </button>

                <button type="button"
                        @click="const invToCancel = { id: invoiceId, invoice_number: invoiceNumber, package_name: packageName, invoice_due_formatted: amountFormatted }; closeModal(); if (window.openCancelInvoiceModal) { window.openCancelInvoiceModal(invToCancel); }"
                        class="whitespace-nowrap shrink-0 px-3 sm:px-4 min-h-11 rounded-xl text-xs font-bold text-gray-500 dark:text-gray-400 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/50 dark:hover:bg-gray-700 transition-colors cursor-pointer flex items-center justify-center gap-1.5"
                        title="لغو این فاکتور و انصراف">
                    <span>لغو فاکتور</span>
                </button>
            </div>
        </form>

    {{-- Trust Note --}}
    <div class="flex items-start justify-center gap-2 text-xs leading-5 text-gray-400 dark:text-gray-500">
        <svg class="w-3.5 h-3.5 mt-[3px] text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24"
             stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
        </svg>
        <span>اتصال ایمن و مستقیم به سامانه شاپرک بانک مرکزی جمهوری اسلامی ایران</span>
    </div>
</x-ui.modal>
</div>

<script>
    window.faNum = window.faNum || function (str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
    };

    function invoicePaymentModalHandler(availableGateways, defaultGatewayKey, currencyLabel, payUrlTemplate) {
        return {
            isOpen: false,
            submitting: false,
            invoiceId: null,
            invoiceNumber: '',
            packageName: '',
            amountFormatted: '',
            currencyLabel: currencyLabel || 'تومان',
            payUrlTemplate: payUrlTemplate || '',
            availableGateways: availableGateways || {},
            selectedGateway: defaultGatewayKey || (Object.keys(availableGateways || {})[0] || ''),
            hasPackageDiscount: false,
            discountAmountFormatted: '',
            originalTotalFormatted: '',

            // "۳۸,۲۵۸,۱۹۲ تومان" → number and currency, so the currency can be smaller
            get amountParts() {
                const m = String(this.amountFormatted || '').match(/^(.*\S)\s+(\D+)$/);
                return m ? [m[1], m[2]] : [this.amountFormatted, ''];
            },

            setGateways(list, fallback) {
                this.availableGateways = list;
                if (!list[this.selectedGateway]) this.selectedGateway = fallback || Object.keys(list)[0] || '';
            },

            // why the pay button is off ('' = it works)
            get blockedReason() {
                if (!Object.keys(this.availableGateways).length) return 'پرداخت آنلاین فعلاً ممکن نیست، چون هیچ درگاه فعالی در دسترس نیست. لطفاً با پشتیبانی تماس بگیرید.';
                if (!this.invoiceId) return 'فاکتور این سفارش پیدا نشد. لطفاً صفحه را دوباره باز کنید.';
                return '';
            },

            getPayUrl() {
                if (!this.invoiceId) return '#';
                return this.payUrlTemplate.replace('__INVOICE_ID__', String(this.invoiceId));
            },

            openModal(data) {
                if (!data) return;
                if (Array.isArray(data) && data.length > 0) {
                    data = data[0];
                }
                this.invoiceId = data.invoice_id || data.invoiceId || null;
                const rawInvNum = data.invoice_number_formatted || data.invoice_number || data.invoiceNumber || '';
                this.invoiceNumber = data.invoice_number_formatted ? data.invoice_number_formatted : (window.faNum ? window.faNum(rawInvNum) : rawInvNum);
                this.packageName = data.package_name || data.packageName || '';
                this.amountFormatted = data.invoice_due_formatted || data.amountFormatted || (data.invoice_due ? ((window.faNum ? window.faNum(Number(data.invoice_due).toLocaleString('en-US')) : data.invoice_due) + ' ' + this.currencyLabel) : '');
                this.hasPackageDiscount = Boolean(data.has_package_discount || data.hasPackageDiscount || (Number(data.discount_amount || 0) > 0));
                this.discountAmountFormatted = data.discount_amount_formatted || data.discountAmountFormatted || '';
                this.originalTotalFormatted = data.original_total_formatted || data.originalTotalFormatted || '';
                this.submitting = false;

                if ((!this.selectedGateway || !this.availableGateways[this.selectedGateway]) && this.availableGateways) {
                    this.selectedGateway = defaultGatewayKey || (Object.keys(this.availableGateways)[0] || '');
                }

                this.isOpen = true;
            },

            closeModal() {
                this.isOpen = false;
                this.submitting = false;
            }
        };
    }

    // Global helper accessible anywhere in Alpine or vanilla JS
    window.openInvoicePaymentModal = function (payload) {
        window.dispatchEvent(new CustomEvent('open-invoice-payment-modal', {detail: payload}));
    };
</script>
