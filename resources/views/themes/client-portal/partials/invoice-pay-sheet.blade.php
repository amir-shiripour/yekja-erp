{{-- Invoice pay sheet, shared by invoices/show and payments/show_invoice (their form, fields and clientPaymentModal() Alpine were identical).
     Needs from the page: $invoice, $invoiceCurrencyLabel, $availablePaymentMethods, $bankAccounts; optional $partialAmountId.
     The steps are UI only: every field stays in the one <form>, so submitting works exactly as before. --}}
@php
    $field = 'h-12 w-full rounded-2xl border-0 bg-gray-100 px-4 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary)';
    // pay sheet steps (UI only): amount (when partial payment is allowed) → method → card + details (bank transfer)
    $stepKeys = "[...(allowPartial && maxAmount > 1000 ? ['amount'] : []), 'method', ...(method === 'transfer' ? [...(totalBankAccounts > 0 ? ['card'] : []), 'details'] : [])]";
    $stepLabels = "($stepKeys).map(k => ({ amount: 'مبلغ', method: 'روش پرداخت', card: 'کارت مقصد', details: 'اطلاعات واریز' })[k])";
    $stepNow = "($stepKeys)[Math.min(step, ($stepKeys).length - 1)]";
    $stepLast = "step >= ($stepKeys).length - 1";
@endphp
{{-- Pay sheet: same form, fields and Alpine (clientPaymentModal) as before; only split into steps --}}
<x-portal.sheet show="showPaymentModal" close="closeModal()" id="modal-title" title="تکمیل و تسویه صورت‌حساب خدمات"
                subtitle="روش پرداخت دلخواه را انتخاب کرده و اطلاعات را تکمیل کنید">
    <form :action="formAction" method="POST" enctype="multipart/form-data" id="clientPaymentForm"
          x-data="{ step: 0 }" x-effect="showPaymentModal || (step = 0); if (step > ({{ $stepKeys }}).length - 1) step = ({{ $stepKeys }}).length - 1"
          @keydown.enter="if ($event.target.tagName === 'INPUT' && !({{ $stepLast }})) { $event.preventDefault(); step++ }"
          class="flex min-h-0 flex-1 flex-col">
        @csrf
        <input type="hidden" name="payment_method" :value="method">
        <input type="hidden" name="sub_item" :value="subItem">
        <input type="hidden" name="amount" :value="allowPartial && paymentMode === 'partial' ? customAmount : rawAmountNumber">

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto overscroll-contain px-5 pb-5">
            {{-- amount on the first step only (the details step repeats it above the form); the copy sits next to it --}}
            <div x-show="step === 0" class="rounded-3xl bg-gray-50 p-4">
                <div class="flex items-center justify-between gap-3 text-xs text-gray-500">
                    <span x-text="allowPartial && paymentMode === 'partial' ? 'مبلغ انتخابی برای پرداخت' : 'مبلغ قابل پرداخت فاکتور'">مبلغ قابل پرداخت فاکتور</span>
                    <span dir="ltr">فاکتور #{{ \Morilog\Jalali\CalendarUtils::convertNumbers($invoice->invoice_number) }}</span>
                </div>
                <div class="mt-1 flex items-center gap-2">
                    <span class="text-2xl font-semibold tabular-nums text-gray-900" x-text="paymentAmount"></span>
                    <span class="text-xs text-gray-500">{{ $invoiceCurrencyLabel }}</span>
                    <button type="button" @click="copyAmount()" x-effect="copiedKey === 'amount' && $dispatch('portal-toast', 'مبلغ کپی شد')" aria-label="کپی مبلغ" title="کپی مبلغ"
                            class="relative ms-1 grid size-8 place-items-center rounded-full bg-white text-gray-600 shadow-(--portal-shadow) transition-colors hover:text-gray-900 focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
                        <x-portal.copy-icon on="copiedKey === 'amount'" />
                    </button>
                </div>
            </div>

            <x-portal.stepper :items="$stepLabels" :current="'Math.min(step, (' . $stepKeys . ').length - 1)'" x-show="({{ $stepKeys }}).length > 1" />

            {{-- step: amount (only when partial payment is allowed) --}}
            <div x-show="{{ $stepNow }} === 'amount'">
                <template x-if="allowPartial && maxAmount > 1000">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <label class="text-sm font-semibold text-gray-900">نحوه پرداخت فاکتور</label>
                            <span class="text-xs text-(--portal-tint-ink)">پرداخت مرحله‌ای مجاز است</span>
                        </div>
                        <x-portal.segment>
                            <x-portal.segment-item active="paymentMode === 'full'" x-on:click="setPaymentMode('full')">تسویه کل مانده</x-portal.segment-item>
                            <x-portal.segment-item active="paymentMode === 'partial'" x-on:click="setPaymentMode('partial')">پرداخت مبلغ دلخواه (جزئی)</x-portal.segment-item>
                        </x-portal.segment>

                        <div x-show="paymentMode === 'partial'" x-transition x-cloak class="space-y-3">
                            <div class="flex items-center justify-between">
                                <label for="{{ $partialAmountId ?? 'custom_partial_amount' }}" class="text-xs font-medium text-gray-700">مبلغ مورد نظر برای واریز:</label>
                                <span class="text-xs text-gray-500">حداکثر: <strong class="font-semibold text-gray-900" x-text="formatNumber(maxAmount) + ' {{ $invoiceCurrencyLabel }}'"></strong></span>
                            </div>
                            <div class="relative flex items-center">
                                <input type="text" id="{{ $partialAmountId ?? 'custom_partial_amount' }}" :value="customAmountFormatted" @input="onCustomAmountInput($event)"
                                       placeholder="مبلغ را وارد کنید..." dir="ltr" inputmode="numeric"
                                       class="{{ $field }} text-center text-base font-semibold" :class="amountError && 'ring-1 ring-rose-500'">
                                <span class="pointer-events-none absolute left-4 select-none text-xs text-gray-500">{{ $invoiceCurrencyLabel }}</span>
                            </div>
                            <template x-if="amountError">
                                <p class="text-xs text-rose-600" x-text="amountError"></p>
                            </template>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="me-1 text-xs text-gray-500">انتخاب سریع:</span>
                                <button type="button" @click="setQuickPercent(25)" class="rounded-full bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-800 hover:bg-gray-200">۲۵٪</button>
                                <button type="button" @click="setQuickPercent(50)" class="rounded-full bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-800 hover:bg-gray-200">۵۰٪</button>
                                <button type="button" @click="setQuickPercent(75)" class="rounded-full bg-gray-100 px-3 py-1.5 text-xs font-medium text-gray-800 hover:bg-gray-200">۷۵٪</button>
                                <button type="button" @click="setPaymentMode('full')" class="rounded-full bg-(--portal-tint) px-3 py-1.5 text-xs font-medium text-(--portal-tint-ink)">۱۰۰٪ (کل)</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- step: method --}}
            <div x-show="{{ $stepNow }} === 'method'" class="space-y-4">
                <p id="pay-method-label" class="text-sm font-semibold text-gray-900">انتخاب روش پرداخت</p>
                @include('themes.client-portal.partials.pay-methods')
            </div>

            {{-- step: destination card (bank transfer) --}}
            @if(!empty($bankAccounts))
                <div x-show="{{ $stepNow }} === 'card'" class="space-y-4">
                    @include('themes.client-portal.partials.pay-bank-picker')
                </div>
            @endif

            {{-- step: payer details + receipt (bank transfer) --}}
            <div x-show="{{ $stepNow }} === 'details'" class="space-y-4">
                <p class="text-sm font-semibold text-gray-900">ثبت مشخصات واریز و تصویر رسید</p>
                @include('themes.client-portal.partials.pay-amount-row', ['currencyLabel' => $invoiceCurrencyLabel])
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="payer_name" class="mb-1.5 block text-xs font-medium text-gray-700">نام و نام خانوادگی واریزکننده</label>
                        <input type="text" name="payer_name" id="payer_name" value="{{ auth('client')->user()->full_name ?? '' }}"
                               class="{{ $field }}" placeholder="نام صاحب حساب واریز کننده">
                    </div>
                    <div>
                        <label for="payer_mobile" class="mb-1.5 block text-xs font-medium text-gray-700">شماره تماس واریزکننده</label>
                        <input type="text" name="payer_mobile" id="payer_mobile" value="{{ auth('client')->user()->mobile ?? auth('client')->user()->phone ?? '' }}"
                               class="{{ $field }} text-left" dir="ltr" inputmode="tel" placeholder="09123456789">
                    </div>
                    <div>
                        <label for="tracking_code" class="mb-1.5 block text-xs font-medium text-gray-700">شماره پیگیری / کد ارجاع</label>
                        <input type="text" name="tracking_code" id="tracking_code" class="{{ $field }}" dir="ltr" placeholder="7654321">
                    </div>
                    <div>
                        <label for="payment_date" class="mb-1.5 block text-xs font-medium text-gray-700">تاریخ واریز</label>
                        <x-portal.date-input name="payment_date" id="payment_date" :value="jdate()->format('Y/m/d')" placeholder="1402/05/20" />
                    </div>
                    <div class="sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-medium text-gray-700">تصویر یا فایل فیش واریزی</span>
                        <x-portal.drop-zone name="receipt_file" id="receipt_file" accept="image/*,.pdf" x-on:change="handleFileSelect($event)"
                                            title="فیش را اینجا رها کنید" hint="فرمت‌های مجاز: JPG, PNG, PDF (حداکثر ۱۰ مگابایت)" />
                    </div>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2 bg-white px-5 pt-3 pb-5 shadow-[0_-1px_0_rgb(0_0_0/.05)]">
            <button type="button" x-show="step > 0" @click="step--"
                    class="inline-flex h-12 items-center justify-center gap-1.5 rounded-full bg-gray-100 px-5 text-sm font-medium text-gray-800 hover:bg-gray-200">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                قبلی
            </button>
            <button type="button" x-show="step === 0" @click="closeModal()"
                    class="inline-flex h-12 items-center justify-center rounded-full bg-gray-100 px-5 text-sm font-medium text-gray-800 hover:bg-gray-200">انصراف</button>
            <button type="button" x-show="!({{ $stepLast }})" @click="step++"
                    :disabled="!method || ({{ $stepNow }} === 'amount' && allowPartial && paymentMode === 'partial' && (amountError || !customAmount || parseInt(customAmount) <= 0))"
                    class="inline-flex h-12 flex-1 items-center justify-center gap-1.5 rounded-full bg-(--portal-primary) px-6 text-sm font-semibold text-white hover:bg-(--portal-primary-strong) disabled:opacity-50">
                بعدی
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="submit" x-show="{{ $stepLast }}"
                    :disabled="!method || (allowPartial && paymentMode === 'partial' && (amountError || !customAmount || parseInt(customAmount) <= 0))"
                    class="inline-flex h-12 flex-1 items-center justify-center gap-2 rounded-full bg-(--portal-primary) px-6 text-sm font-semibold text-white hover:bg-(--portal-primary-strong) disabled:cursor-not-allowed disabled:opacity-50">
                <template x-if="method === 'online'">
                    <span>انتقال به درگاه پرداخت آنلاین</span>
                </template>
                <template x-if="method === 'transfer'">
                    <span>ثبت فیش و ارسال برای تایید</span>
                </template>
                <template x-if="method !== 'online' && method !== 'transfer'">
                    <span>تایید و ثبت نهایی پرداخت</span>
                </template>
            </button>
        </div>
    </form>
</x-portal.sheet>
