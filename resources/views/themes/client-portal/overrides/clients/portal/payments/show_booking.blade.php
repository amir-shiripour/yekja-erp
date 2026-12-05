@extends('clients::layouts.client')

@includeIf('partials.jalali-date-picker')

@php
    $title = 'جزئیات صورت‌حساب نوبت #' . $payment->id;

    $payStatusLabel = match($payment->status) {
        'PAID' => 'پرداخت شده',
        'PENDING' => 'در انتظار پرداخت',
        'FAILED' => 'ناموفق',
        'REFUNDED' => 'استرداد شده',
        'CANCELED' => 'لغو شده',
        'CANCELLED' => 'لغو شده',
        default => $payment->status
    };

    // fallback for paid_at if it's null but status is PAID
    $paidDate = $payment->paid_at ?? ($payment->status === 'PAID' ? $payment->updated_at : null);

    // Map payment mode to readable gateway name
    $gatewayName = match(strtolower((string)$payment->mode)) {
        'zibal' => 'زیبال',
        'zarinpal' => 'زرین‌پال',
        'payping' => 'پی‌پینگ',
        'idpay' => 'آیدی‌پی',
        'sadad' => 'سداد (بانک ملی)',
        'mellat', 'behpardakht' => 'به‌پرداخت (بانک ملت)',
        'saman', 'sep' => 'سامان کیش (سپ)',
        'parsian' => 'پارسارگاد / پارسیان',
        'wallet' => 'کیف پول',
        'cash' => 'پرداخت نقدی / حضوری',
        'online', 'required' => 'پرداخت آنلاین (زرین‌پال)',
        '' => null,
        default => ucfirst($payment->mode)
    };

    $displayAmount = ($bookingCurrencyUnit === 'IRT') ? ($payment->amount / 10) : $payment->amount;

    // status mark (display only)
    $payTone = match($payment->status) {
        'PAID' => 'success', 'PENDING' => 'pending', 'FAILED' => 'danger', 'REFUNDED' => 'refund', 'CANCELED', 'CANCELLED' => 'canceled', default => 'neutral',
    };
    $payText = match($payTone) {
        'success' => 'text-emerald-700', 'pending' => 'text-amber-700', 'danger' => 'text-rose-700', 'canceled' => 'text-red-600', 'refund' => 'text-indigo-700', default => 'text-gray-600',
    };
    $payIcon = 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z';
    $calIcon = 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z';
    $apptStart = $payment->appointment_id ? optional($payment->appointment)->start_at_utc?->copy()->timezone(config('booking.timezones.display_default', 'Asia/Tehran')) : null;
    // display only (hero): tone for the shared badge, Persian digits, title, why this amount, receipt code
    $payTone = $payment->status === 'PENDING' ? 'payment' : $payTone;
    $fa = fn ($v) => \Morilog\Jalali\CalendarUtils::convertNumbers($v);
    $money = fn ($v) => $fa(number_format($v));
    $apptNo = $payment->appointment_id ? $fa('#' . $payment->appointment_id) : null;
    $heroTitle = $apptNo ? 'صورت‌حساب نوبت ' . $apptNo : 'صورت‌حساب ' . $fa('#' . $payment->id);
    $amountLabel = match($payment->status) { 'PENDING' => 'مبلغ قابل پرداخت', 'PAID' => 'مبلغ پرداخت شده', default => 'مبلغ صورت‌حساب' };
    $serviceName = optional(optional($payment->appointment)->service)->name;
    $providerName = optional(optional($payment->appointment)->provider)->full_name ?? optional(optional($payment->appointment)->provider)->name;
    $bankRef = $payment->gateway_ref ?? $payment->transaction_ref;
    $noMethods = empty($availablePaymentMethods);
    $printIcon = 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z';
@endphp

@section('content')
    <x-portal.page-header title="صورت‌حساب مالی نوبت" :back="route('client.payments.index')" dark />
<div x-data="clientPaymentModal()" class="w-full space-y-4 lg:space-y-6">

    @if(session('success'))
        <x-portal.alert tone="success" :title="session('success')" />
    @endif
    @if(session('error'))
        <x-portal.alert tone="danger" :title="session('error')" role="alert" />
    @endif

    {{-- Hero (shared layout): appointment date tile, badge, title, meta line; amount, why this amount / paid line, the action --}}
    <x-portal.detail-hero id="booking-payment-title" :title="$heroTitle" :tone="$payTone" :status="$payStatusLabel"
                          :amount-label="$amountLabel" :amount="$money($displayAmount)" :currency="$bookingCurrencyLabel">
        <x-slot:tile>
            @if($apptStart)
                <span class="text-3xl font-semibold leading-none tabular-nums text-gray-900 md:text-[38px] dark:text-gray-100">{{ $fa(jdate($apptStart)->format('d')) }}</span>
                <span class="text-sm text-gray-600 md:text-base dark:text-gray-300">{{ jdate($apptStart)->format('F Y') }}</span>
            @else
                <svg class="size-9 md:size-11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $calIcon }}"/></svg>
            @endif
        </x-slot:tile>
        <x-slot:meta>
            <span>{{ $fa(jdate($payment->created_at)->format('Y/m/d H:i')) }}</span>
            @if($payment->appointment_id)
                <span aria-hidden="true">·</span>
                <a href="{{ route('client.appointments.show', $payment->appointment_id) }}" class="font-medium text-gray-900 underline-offset-4 hover:underline focus-visible:rounded focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:text-gray-100">مشاهده نوبت {{ $apptNo }} <span aria-hidden="true">←</span></a>
            @endif
        </x-slot:meta>
        <x-slot:note>
            @if($payment->status === 'PENDING')
                <p>هزینه رزرو {{ $serviceName ?? 'نوبت' }}</p>
                @if($noMethods)<p id="no-pay-methods">هیچ روش پرداختی فعال نیست.</p>@endif
            @elseif($payment->status === 'PAID')
                <p>پرداخت شده در {{ $paidDate ? $fa(jdate($paidDate)->format('Y/m/d')) : '---' }}</p>
                @if($bankRef)
                    <p class="flex items-center gap-1.5 lg:justify-end">
                        کد پیگیری <span dir="ltr" class="font-medium text-gray-900 dark:text-gray-100">{{ $fa($bankRef) }}</span>
                        <x-portal.copy :text="$bankRef" label="کپی کد پیگیری" />
                    </p>
                @endif
            @else
                <p>{{ $payment->status === 'FAILED' ? 'پرداخت ناموفق' : $payStatusLabel }}</p>
            @endif
        </x-slot:note>
        @if(in_array($payment->status, ['PENDING', 'PAID'], true))
            <x-slot:action>
                @if($payment->status === 'PENDING')
                    <x-portal.button block :icon="$payIcon" @click="openModal({{ $payment->id }}, '{{ number_format($displayAmount) }}')" :disabled="$noMethods" :aria-describedby="$noMethods ? 'no-pay-methods' : null">پرداخت</x-portal.button>
                @else
                    <x-portal.button variant="secondary" block :icon="$printIcon" onclick="window.print()">چاپ رسید</x-portal.button>
                @endif
            </x-slot:action>
        @endif
    </x-portal.detail-hero>

    <div class="space-y-4 lg:grid lg:grid-cols-3 lg:items-start lg:gap-6 lg:space-y-0">
        <x-portal.section title="اطلاعات تراکنش" class="lg:col-span-2 p-4">
            <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                <x-portal.fact label="روش / درگاه پرداخت">{{ $gatewayName ?: 'ثبت نشده' }}</x-portal.fact>
                <x-portal.fact label="کد ارجاع بانکی" ltr :copy="$bankRef">{{ $bankRef ? $fa($bankRef) : '---' }}</x-portal.fact>
                <x-portal.fact label="شناسه سیستم" ltr :copy="$payment->id">{{ $fa('#' . $payment->id) }}</x-portal.fact>
                <x-portal.fact label="تاریخ ایجاد" ltr>{{ $fa(jdate($payment->created_at)->format('Y/m/d H:i')) }}</x-portal.fact>
                @if($payment->status === 'PAID')
                    <x-portal.fact label="تاریخ پرداخت" ltr>{{ $paidDate ? $fa(jdate($paidDate)->format('Y/m/d H:i')) : '---' }}</x-portal.fact>
                @endif
            </dl>
        </x-portal.section>

        {{-- the amount lives in the hero; this card keeps the item --}}
        <x-portal.section title="اقلام" class="p-4">
            <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                <li class="flex items-center justify-between gap-3 py-3 text-sm">
                    <div class="min-w-0">
                        <p class="truncate font-medium text-gray-900 dark:text-gray-100">هزینه رزرو {{ $serviceName ?? '---' }}</p>
                        <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">ارائه‌دهنده: {{ $providerName ?? '---' }}</p>
                    </div>
                    <span class="shrink-0 font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $money($displayAmount) }} <span class="text-xs font-normal text-gray-600 dark:text-gray-300">{{ $bookingCurrencyLabel }}</span></span>
                </li>
            </ul>
        </x-portal.section>
    </div>

    {{-- phones: the hero's action in the shared sticky bar --}}
    @if($payment->status === 'PENDING')
        <x-portal.action-bar>
            <x-portal.button size="lg" class="flex-1" :icon="$payIcon" @click="openModal({{ $payment->id }}, '{{ number_format($displayAmount) }}')" :disabled="$noMethods">
                @if($noMethods)
                    هیچ روش پرداختی فعال نیست
                @else
                    پرداخت · {{ $money($displayAmount) }} <span class="text-xs font-normal opacity-70">{{ $bookingCurrencyLabel }}</span>
                @endif
            </x-portal.button>
        </x-portal.action-bar>
    @elseif($payment->status === 'PAID')
        <x-portal.action-bar>
            <x-portal.button variant="secondary" size="lg" class="flex-1" :icon="$printIcon" onclick="window.print()">چاپ رسید</x-portal.button>
        </x-portal.action-bar>
    @endif

    @include('themes.client-portal.partials.booking-pay-sheet', ['bookingRef' => $payment->id, 'payerClient' => auth('client')->user()])

</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('clientPaymentModal', () => ({
            showPaymentModal: false,
            paymentId: null,
            paymentAmount: '0',
            rawAmountNumber: '0',
            availableMethods: @json(array_keys($availablePaymentMethods ?? [])),
            method: (@json(array_keys($availablePaymentMethods ?? [])))[0] || '',
            subItem: '',
            subItemsMap: @json($paymentSubItems ?? []),
            baseUrl: '{{ url("clients/payments") }}',
            activeBankIndex: 0,
            totalBankAccounts: {{ count($bankAccounts ?? []) }},
            copiedKey: null,
            receiptFileName: '',

            get formAction() {
                if(!this.paymentId) return '#';
                return this.baseUrl + '/' + this.paymentId + '/process';
            },

            scrollToActiveBank() {
                this.$nextTick(() => {
                    if (this.$refs.bankTrack && this.$refs.bankTrack.children && this.$refs.bankTrack.children[0] && this.$refs.bankTrack.children[0].children[this.activeBankIndex]) {
                        this.$refs.bankTrack.children[0].children[this.activeBankIndex].scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                    }
                });
            },

            nextBank() {
                if (this.totalBankAccounts > 0) {
                    this.activeBankIndex = (this.activeBankIndex + 1) % this.totalBankAccounts;
                    const items = this.subItemsMap['transfer'] || [];
                    if (items[this.activeBankIndex]) {
                        this.subItem = items[this.activeBankIndex].id;
                    }
                    this.scrollToActiveBank();
                }
            },

            prevBank() {
                if (this.totalBankAccounts > 0) {
                    this.activeBankIndex = (this.activeBankIndex - 1 + this.totalBankAccounts) % this.totalBankAccounts;
                    const items = this.subItemsMap['transfer'] || [];
                    if (items[this.activeBankIndex]) {
                        this.subItem = items[this.activeBankIndex].id;
                    }
                    this.scrollToActiveBank();
                }
            },

            selectBank(index, id) {
                this.activeBankIndex = index;
                this.subItem = id;
                this.scrollToActiveBank();
            },

            selectMethod(m) {
                this.method = m;
                const items = this.subItemsMap[m] || [];
                this.subItem = items.length > 0 ? items[0].id : '';
                this.activeBankIndex = 0;
                if (m === 'transfer') {
                    this.$nextTick(() => this.scrollToActiveBank());
                }
            },

            openModal(id, amount) {
                this.paymentId = id;
                this.paymentAmount = amount;
                this.rawAmountNumber = amount.toString().replace(/,/g, '').replace(/[^0-9]/g, '');

                const defaultMethod = (this.availableMethods && this.availableMethods.length > 0) ? this.availableMethods[0] : '';
                this.method = defaultMethod;
                this.activeBankIndex = 0;
                this.copiedKey = null;
                this.receiptFileName = '';

                const items = this.subItemsMap[this.method] || [];
                this.subItem = items.length > 0 ? items[0].id : '';

                const form = document.getElementById('clientPaymentForm');
                if (form) form.reset();
                this.showPaymentModal = true;
                document.body.classList.add('overflow-hidden');
                setTimeout(() => this.scrollToActiveBank(), 150);
            },

            closeModal() {
                this.showPaymentModal = false;
                this.paymentId = null;
                document.body.classList.remove('overflow-hidden');
            },

            hasSubItems() {
                return this.currentSubItems.length > 0;
            },

            get currentSubItems() {
                return this.subItemsMap[this.method] || [];
            },

            handleFileSelect(e) {
                const file = e.target.files[0];
                if (file) {
                    this.receiptFileName = file.name;
                }
            },

            copyAmount() {
                if (this.rawAmountNumber) {
                    this.copyToClipboard(this.rawAmountNumber, 'amount');
                }
            },

            copyToClipboard(text, key) {
                if (!text) return;
                const cleanText = text.toString().replace(/\s+/g, '');

                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(cleanText).then(() => {
                        this.setCopiedState(key);
                    }).catch(() => {
                        this.fallbackCopy(cleanText, key);
                    });
                } else {
                    this.fallbackCopy(cleanText, key);
                }
            },

            fallbackCopy(text, key) {
                const textArea = document.createElement("textarea");
                textArea.value = text;
                textArea.style.position = "fixed";
                textArea.style.opacity = "0";
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                try {
                    document.execCommand('copy');
                    this.setCopiedState(key);
                } catch (err) {}
                document.body.removeChild(textArea);
            },

            setCopiedState(key) {
                this.copiedKey = key;
                setTimeout(() => {
                    if (this.copiedKey === key) {
                        this.copiedKey = null;
                    }
                }, 2500);
            }
        }));
    });
</script>
@endsection
