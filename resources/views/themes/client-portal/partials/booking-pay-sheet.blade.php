{{-- Booking pay sheet, shared by appointments/show and payments/show_booking (their form, fields and clientPaymentModal() Alpine were identical).
     Needs from the page: $bookingRef (shown id), $payerClient (client whose name/phone prefill the payer fields), $bookingCurrencyLabel, $availablePaymentMethods, $bankAccounts.
     The steps are UI only: every field stays in the one <form>, so submitting works exactly as before. --}}
@php
    $field = 'h-12 w-full rounded-2xl border-0 bg-gray-100 px-4 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500';
    // no active method: the sheet says so and its buttons stay off (the script would otherwise fall back to 'online' and fail at the gateway)
    $noMethods = empty($availablePaymentMethods);
    // steps (UI only): method → destination card (bank transfer) → payer details + receipt (transfer / pos / installment)
    $stepKeys = "['method', ...(method === 'transfer' && totalBankAccounts > 0 ? ['card'] : []), ...(['transfer', 'pos', 'installment'].includes(method) ? ['details'] : [])]";
    $stepLabels = "($stepKeys).map(k => ({ method: 'روش پرداخت', card: 'کارت مقصد', details: 'اطلاعات واریز' })[k])";
    $stepNow = "($stepKeys)[Math.min(step, ($stepKeys).length - 1)]";
    $stepLast = "step >= ($stepKeys).length - 1";
@endphp
<x-portal.sheet show="showPaymentModal" close="closeModal()" id="modal-title" title="تکمیل و تسویه صورت‌حساب نوبت"
                subtitle="روش پرداخت دلخواه را انتخاب کرده و اطلاعات را تکمیل کنید">
    <form :action="formAction" method="POST" enctype="multipart/form-data" id="clientPaymentForm"
          x-data="{ step: 0 }" x-effect="showPaymentModal || (step = 0); if (step > ({{ $stepKeys }}).length - 1) step = ({{ $stepKeys }}).length - 1"
          @keydown.enter="if ($event.target.tagName === 'INPUT' && !({{ $stepLast }})) { $event.preventDefault(); step++ }"
          class="flex min-h-0 flex-1 flex-col">
        @csrf
        <input type="hidden" name="payment_method" :value="method">
        <input type="hidden" name="sub_item" :value="subItem">

        <div class="min-h-0 flex-1 space-y-5 overflow-y-auto overscroll-contain px-5 pb-5">
            {{-- amount on the first step only (the details step repeats it above the form); the copy sits next to it --}}
            <div x-show="step === 0" class="rounded-3xl bg-gray-50 p-4 dark:bg-gray-800">
                <div class="flex items-center justify-between gap-3 text-xs text-gray-500 dark:text-gray-400">
                    <span>مبلغ قابل پرداخت صورت‌حساب</span>
                    <span dir="ltr">نوبت #{{ \Morilog\Jalali\CalendarUtils::convertNumbers($bookingRef) }}</span>
                </div>
                <div class="mt-3 flex items-center justify-end gap-2">
                    <button type="button" @click="copyAmount()" x-effect="copiedKey === 'amount' && $dispatch('portal-toast', 'مبلغ کپی شد')" aria-label="کپی مبلغ" title="کپی مبلغ"
                            class="relative ms-1 grid size-6 place-items-center rounded-full bg-white text-gray-600 shadow-(--portal-shadow) transition-colors hover:text-gray-900 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-700 dark:text-gray-300">
                        <x-portal.copy-icon on="copiedKey === 'amount'" />
                    </button>
                    <span class="text-2xl font-semibold tabular-nums text-gray-900 dark:text-gray-100" x-text="paymentAmount"></span>
                    <span class="text-xs text-gray-500 dark:text-gray-400">{{ $bookingCurrencyLabel }}</span>

                </div>
            </div>

            <x-portal.stepper :items="$stepLabels" :current="'Math.min(step, (' . $stepKeys . ').length - 1)'" x-show="({{ $stepKeys }}).length > 1" />

            {{-- step: method --}}
            <div x-show="{{ $stepNow }} === 'method'" class="space-y-4">
                <p id="pay-method-label" class="text-sm font-semibold text-gray-900 dark:text-gray-100">انتخاب روش پرداخت</p>
                @if($noMethods)
                    <x-portal.empty-state role="status" title="هیچ روش پرداختی فعال نیست"
                                          icon="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636">
                        پرداخت این نوبت فعلاً ممکن نیست. لطفاً با مجموعه تماس بگیرید.
                    </x-portal.empty-state>
                @endif
                @include('themes.client-portal.partials.pay-methods')
            </div>

            {{-- step: destination card (bank transfer) --}}
            @if(!empty($bankAccounts))
                <div x-show="{{ $stepNow }} === 'card'" class="space-y-4">
                    @include('themes.client-portal.partials.pay-bank-picker')
                </div>
            @endif

            {{-- step: payer details + receipt (transfer / pos / installment) --}}
            <div x-show="{{ $stepNow }} === 'details'" class="space-y-4">
                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">ثبت مشخصات واریز و تصویر رسید</p>
                @include('themes.client-portal.partials.pay-amount-row', ['currencyLabel' => $bookingCurrencyLabel])
                @if(empty($bankAccounts))
                    <p x-show="method === 'transfer'" class="flex items-start gap-2 rounded-2xl bg-orange-50 p-3 text-xs leading-relaxed text-orange-800"><x-portal.status-icon tone="warning" class="!text-current" />لطفاً مبلغ صورت‌حساب را به شماره حساب مجموعه واریز کرده و فیش آن را ثبت کنید.</p>
                @endif
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="payer_name" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">نام و نام خانوادگی واریزکننده</label>
                        <input type="text" name="payer_name" id="payer_name" value="{{ $payerClient->full_name ?? '' }}"
                               class="{{ $field }}" placeholder="نام صاحب حساب واریز کننده">
                    </div>
                    <div>
                        <label for="payer_mobile" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">شماره تماس واریزکننده</label>
                        <input type="text" name="payer_mobile" id="payer_mobile" value="{{ $payerClient->mobile ?? $payerClient->phone ?? '' }}"
                               class="{{ $field }} text-left" dir="ltr" inputmode="tel" placeholder="09123456789">
                    </div>
                    <div>
                        <label for="tracking_code" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">شماره پیگیری / کد ارجاع</label>
                        <input type="text" name="tracking_code" id="tracking_code" class="{{ $field }}" dir="ltr" placeholder="مثال: 7654321">
                    </div>
                    <div>
                        <label for="payment_date" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">تاریخ واریز</label>
                        <x-portal.date-input name="payment_date" id="payment_date" :value="jdate()->format('Y/m/d')" placeholder="1402/05/20" data-jdp-min-date="today" required />
                    </div>
                    <div class="sm:col-span-2">
                        <span class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">تصویر یا فایل فیش واریزی</span>
                        <x-portal.drop-zone name="receipt_file" id="receipt_file" accept="image/*,.pdf" x-on:change="handleFileSelect($event)" x-bind:required="method !== 'online'"
                                            title="فیش را اینجا رها کنید" hint="فرمت‌های مجاز: JPG, PNG, PDF (حداکثر ۱۰ مگابایت)" />
                    </div>
                </div>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2 bg-white px-5 pt-3 pb-5 shadow-[0_-1px_0_rgb(0_0_0/.05)] dark:bg-gray-900 dark:shadow-[0_-1px_0_rgb(255_255_255/.06)]">
            <button type="button" x-show="step > 0" @click="step--"
                    class="inline-flex h-12 items-center justify-center gap-1.5 rounded-full bg-gray-100 px-5 text-sm font-medium text-gray-800 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                قبلی
            </button>
            <button type="button" x-show="step === 0" @click="closeModal()"
                    class="inline-flex h-12 items-center justify-center rounded-full bg-gray-100 px-5 text-sm font-medium text-gray-800 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">انصراف</button>
            <button type="button" x-show="!({{ $stepLast }})" @click="step++"
                    :disabled="{{ $noMethods ? 'true' : '!method' }}"
                    class="inline-flex h-12 flex-1 items-center justify-center gap-1.5 rounded-full bg-(--portal-primary) px-6 text-sm font-semibold text-(--portal-on-primary) hover:bg-(--portal-primary-strong) disabled:cursor-not-allowed disabled:opacity-40">
                بعدی
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            </button>
            <button type="submit" x-show="{{ $stepLast }}"
                    :disabled="{{ $noMethods ? 'true' : '!method' }}" @disabled($noMethods)
                    class="inline-flex h-12 flex-1 items-center justify-center gap-2 rounded-full bg-(--portal-primary) px-6 text-sm font-semibold text-(--portal-on-primary) hover:bg-(--portal-primary-strong) disabled:cursor-not-allowed disabled:opacity-40">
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
