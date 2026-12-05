@extends('clients::layouts.client')

@php
    $title = 'جزئیات نوبت #' . $appointment->id;

    $appStatusLabel = match($appointment->status) {
        'CONFIRMED' => 'تایید شده',
        'PENDING' => 'در انتظار تایید',
        'PENDING_PAYMENT' => 'در انتظار پرداخت',
        'CANCELED_BY_CLIENT' => 'لغو توسط شما',
        'CANCELED_BY_ADMIN' => 'لغو توسط سیستم',
        'DONE' => 'انجام شده',
        'RESCHEDULED' => 'تغییر زمان',
        'NO_SHOW' => 'عدم حضور',
        'DRAFT' => 'پیش‌نویس',
        default => $appointment->status
    };

    $canCancel = in_array($appointment->status, [
        \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED,
        \Modules\Booking\Entities\Appointment::STATUS_PENDING,
        \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT,
        \Modules\Booking\Entities\Appointment::STATUS_RESCHEDULED
    ]);

    // Calculate Financials
    $service = $appointment->service;

    $basePrice = $service?->base_price ?: 0;
    $discountPrice = $service?->discount_price ?: 0;
    // قیمت خدمت به واحد پول تنظیمات (مثلاً تومان یا ریال)
    $totalPrice = $discountPrice > 0 ? $discountPrice : $basePrice;

    // booking_payments.amount همیشه به ریال (IRR) در دیتابیس ذخیره شده
    // اگر واحد تنظیمات تومان (IRT) باشد باید مبلغ پرداخت را تقسیم بر ۱۰ کنیم
    $paidSumIRR = $appointment->payments->where('status', 'PAID')->sum('amount');
    $totalPaid = ($bookingCurrencyUnit === 'IRT') ? ($paidSumIRR / 10) : $paidSumIRR;

    $remainingBalance = max(0, $totalPrice - $totalPaid);

    if ($service?->payment_mode === 'NONE' || $totalPrice == 0) {
        $financialStatusLabel = 'بدون نیاز به پرداخت آنلاین';
    } elseif ($remainingBalance == 0) {
        $financialStatusLabel = 'تسویه شده';
    } elseif ($totalPaid > 0) {
        $financialStatusLabel = 'پرداخت بخشی از مبلغ';
    } else {
        $financialStatusLabel = 'نیازمند پرداخت';
    }

    $tz = config('booking.timezones.display_default', 'Asia/Tehran');
    $startLocal = $appointment->start_at_utc?->copy()->timezone($tz);
    $endLocal = $appointment->end_at_utc?->copy()->timezone($tz);

    // status mark + next-step hint (display only, derived from the same status match)
    $statusTone = match($appointment->status) {
        'CONFIRMED' => 'success',
        'PENDING' => 'pending',
        'PENDING_PAYMENT' => 'payment',
        'CANCELED_BY_CLIENT', 'CANCELED_BY_ADMIN' => 'canceled',
        'DONE' => 'done',
        default => 'neutral',
    };
    // the hint becomes a HeroUI-style alert under the header: title + this hint as its description
    $idFa = \Morilog\Jalali\CalendarUtils::convertNumbers($appointment->id);
    $statusTitle = match($appointment->status) {
        'CONFIRMED' => "نوبت #{$idFa} شما تایید شد",
        'PENDING' => "نوبت #{$idFa} شما ثبت شد",
        'PENDING_PAYMENT' => "نوبت #{$idFa} شما رزرو شد",
        'CANCELED_BY_CLIENT', 'CANCELED_BY_ADMIN' => "نوبت #{$idFa} لغو شد",
        'DONE' => "نوبت #{$idFa} انجام شد",
        default => $appStatusLabel,
    };
    $statusHint = match($appointment->status) {
        'CONFIRMED' => 'نوبت شما قطعی است؛ در زمان مقرر حاضر باشید.',
        'PENDING' => 'نوبت شما ثبت شده و در انتظار تایید است.',
        'PENDING_PAYMENT' => 'نوبت شما رزرو شده؛ برای قطعی شدن، مبلغ باقیمانده را پرداخت کنید.',
        'CANCELED_BY_CLIENT', 'CANCELED_BY_ADMIN' => 'این نوبت لغو شده است.',
        'DONE' => 'این نوبت انجام شده است.',
        default => null,
    };
    // the one payment the pay button settles: the page's own pending booking payment
    $pendingPayment = $appointment->payments->firstWhere('status', 'PENDING');
    $pendingAmount = $pendingPayment ? (($bookingCurrencyUnit === 'IRT') ? ($pendingPayment->amount / 10) : $pendingPayment->amount) : 0;
    $payIcon = 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z';
    // display only: once nothing is pending, the newest paid payment's receipt takes the pay button's place
    $heroReceipt = $pendingPayment ? null : $appointment->payments->where('status', 'PAID')->sortByDesc('created_at')->first();
    // display only: can the pending payment be paid at all
    $noMethods = empty($availablePaymentMethods);
    $receiptIcon = 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z';
@endphp

@section('content')
    <x-portal.page-header :title="'جزئیات نوبت #' . $appointment->id" :back="route('client.appointments.index')" dark />
@includeIf('partials.jalali-date-picker')

<div class="w-full space-y-4 lg:space-y-6" x-data="clientPaymentModal()">

    @if(session('success'))
        <x-portal.alert tone="success" :title="session('success')" />
    @endif

    @if(session('error'))
        <x-portal.alert tone="danger" :title="session('error')" role="alert" />
    @endif

    {{-- what this status means and what to do: HeroUI alert, first line only until tapped, closable for this session --}}
    @if($statusHint)
        <x-portal.alert :tone="$statusTone" :title="$statusTitle" :dismiss-key="'appointment-' . $appointment->id">{{ $statusHint }}</x-portal.alert>
    @endif

    {{-- Hero (shared detail-hero): when + what + status; md+ the amount, lg+ the pay / receipt button (phones: the sticky bar has them) --}}
    <x-portal.detail-hero id="appointment-title" :title="$service->name ?? '---'" :tone="$statusTone" :status="$appStatusLabel"
                          :amount-label="$remainingBalance > 0 ? 'مبلغ باقیمانده' : null"
                          :amount="$remainingBalance > 0 ? \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($remainingBalance)) : null" :currency="$bookingCurrencyLabel">

        <x-slot:meta>
            <p class="sr-only">{{ $startLocal ? \Morilog\Jalali\CalendarUtils::convertNumbers(jdate($startLocal)->format('l j F Y')) : '' }}</p>
            <span class="flex items-center gap-1.5">
                <svg class="size-3.5 md:size-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                ساعت <span dir="ltr">{{ $startLocal ? \Morilog\Jalali\CalendarUtils::convertNumbers($startLocal->format('H:i')) : '---' }}</span>
                @if($endLocal) تا <span dir="ltr">{{ \Morilog\Jalali\CalendarUtils::convertNumbers($endLocal->format('H:i')) }}</span> @endif
            </span>
            @if($showProviderInfo ?? true)
                <span class="flex min-w-0 items-center gap-1.5">
                    <svg class="size-3.5 md:size-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    <span class="truncate">{{ $appointment->provider->full_name ?? $appointment->provider->name ?? '---' }}</span>
                </span>
            @endif
        </x-slot:meta>
        @if($pendingPayment && $noMethods)
            <x-slot:note>
                <p id="no-pay-methods" class="flex items-center gap-1.5 lg:justify-end">
                    <x-portal.status-icon tone="neutral" size="xs" />
                    هیچ روش پرداختی فعال نیست.
                </p>
            </x-slot:note>
        @endif
        {{-- the action that settles it; once paid, the newest receipt takes the button's place --}}
        @if($pendingPayment || $heroReceipt)
            <x-slot:action>
                @if($pendingPayment)
                    <x-portal.button block :icon="$payIcon" @click="openModal({{ $pendingPayment->id }}, '{{ number_format($pendingAmount) }}')" :disabled="$noMethods" :aria-describedby="$noMethods ? 'no-pay-methods' : null">پرداخت</x-portal.button>
                @else
                    <x-portal.button block :icon="$receiptIcon" :href="route('client.payments.show', ['type' => 'booking', 'id' => $heroReceipt->id])">رسید</x-portal.button>
                @endif
            </x-slot:action>
        @endif
    </x-portal.detail-hero>

    <div class="space-y-4 lg:grid lg:grid-cols-3 lg:items-start lg:gap-6 lg:space-y-0">
        <div class="space-y-4 lg:col-span-2 lg:space-y-6">

            {{-- جزئیات پرداخت: rows on phones, outlined blocks on desktop; only the remaining amount is tinted --}}
            <x-portal.section title="جزئیات پرداخت" class="rounded-2xl md:rounded-3xl">
                <x-slot:action><span class="text-xs text-gray-500 dark:text-gray-400">{{ $financialStatusLabel }}</span></x-slot:action>
                <dl class="divide-y divide-gray-100 grid grid-cols-1 lg:grid-cols-3 gap-2.5 lg:divide-y-0 dark:divide-gray-800">
                    <x-portal.fact stacked="lg" label="مبلغ کل نوبت" class="py-1.5">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($totalPrice)) }} {{ $bookingCurrencyLabel }}</x-portal.fact>
                    <x-portal.fact stacked="lg" label="پرداخت شده">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($totalPaid)) }} {{ $bookingCurrencyLabel }}</x-portal.fact>
                    {{-- summary row, like the invoice's remaining row: tinted, bold; amber while something is due, never red --}}
                    <x-portal.total-row stacked label="مبلغ باقیمانده" :tone="$remainingBalance > 0 ? 'due' : 'settled'">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($remainingBalance)) }} {{ $bookingCurrencyLabel }}</x-portal.total-row>
                </dl>
            </x-portal.section>

            @if(($showServiceDescription ?? true) && !empty($service?->description))
                <x-portal.section title="توضیحات سرویس" collapsible :open="false" class="max-lg:rounded-3xl">
                    <x-slot:summary>{{ $service->name ?? '' }}</x-slot:summary>
                    <div class="prose max-w-none text-sm leading-relaxed text-gray-700 dark:prose-invert dark:text-gray-300">
                        {!! $service->description !!}
                    </div>
                </x-portal.section>
            @endif

            {{-- اطلاعات فرم (پاسخ‌ها) --}}
            @if(($showSupplementaryInfo ?? true) && !empty($formResponses))
                <x-portal.section title="اطلاعات تکمیلی" :count="count($formResponses)" collapsible class="rounded-2xl md:rounded-3xl">
                    <x-slot:summary>پاسخ‌های شما به فرم رزرو</x-slot:summary>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        @foreach($formResponses as $response)
                            <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-800">
                                <span class="mb-1.5 block text-xs text-gray-500 dark:text-gray-400">{{ $response['label'] }}</span>
                                @php $value = $response['value']; @endphp
                                <span class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                    @if(is_array($value))
                                        {{ implode('، ', array_filter(array_map('strval', $value))) ?: '---' }}
                                    @else
                                        {{ $value !== null && $value !== '' ? $value : '---' }}
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                </x-portal.section>
            @endif
        </div>

        <div class="space-y-4 lg:space-y-6">
            {{-- تاریخچه پرداخت‌ها: status badge on each row; a receipt only exists once a payment is paid --}}
            <x-portal.section title="تاریخچه پرداخت‌های نوبت" :count="$appointment->payments->count()" class="rounded-2xl md:rounded-3xl">
                @if($appointment->payments->isEmpty())
                    <x-portal.empty-state title="بدون صورت‌حساب" :icon="$payIcon">هنوز پرداختی برای این نوبت ثبت نشده است.</x-portal.empty-state>
                @else
                    <ul class="space-y-2.5">
                        @foreach($appointment->payments as $payment)
                            @php
                                $payTone = match($payment->status) {
                                    'PAID' => 'success', 'PENDING' => 'pending', 'FAILED' => 'danger', 'REFUNDED' => 'refund', 'CANCELED', 'CANCELLED' => 'canceled', default => 'neutral',
                                };
                                $payStatusLabel = match($payment->status) {
                                    'PAID' => 'پرداخت شده',
                                    'PENDING' => 'در انتظار پرداخت',
                                    'FAILED' => 'ناموفق',
                                    'REFUNDED' => 'استرداد شده',
                                    'CANCELED' => 'لغو شده',
                                    'CANCELLED' => 'لغو شده',
                                    default => $payment->status
                                };
                                // booking_payments.amount به IRR ذخیره شده - نمایش با واحد تنظیمات
                                $displayAmount = ($bookingCurrencyUnit === 'IRT') ? ($payment->amount / 10) : $payment->amount;
                            @endphp
                            {{-- icon-only status on the amount's start side; the newest receipt lives in the hero, older paid rows keep theirs --}}
                            <x-portal.list-row :tone="$payTone" :status="$payStatusLabel">
                                {{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($displayAmount)) }} <span class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ $bookingCurrencyLabel }}</span>
                                <x-slot:meta><span dir="ltr">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(jdate($payment->created_at)->format('Y/m/d H:i')) }}</span></x-slot:meta>
                                @if($payment->status === 'PAID' && $payment->id !== $heroReceipt?->id)
                                    <x-slot:end>
                                        <x-portal.button variant="surface" size="sm" :icon="$receiptIcon" :href="route('client.payments.show', ['type' => 'booking', 'id' => $payment->id])">رسید</x-portal.button>
                                    </x-slot:end>
                                @endif
                            </x-portal.list-row>
                        @endforeach
                    </ul>
                @endif
            </x-portal.section>

            {{-- appointment actions as visible text buttons; cancelling asks first in a small dialog with the red button again --}}
            @if($canCancel)
                <x-portal.section title="مدیریت نوبت" class="rounded-2xl md:rounded-3xl" x-data="{ confirmCancel: false }">
                    <p class="text-xs leading-relaxed text-gray-500 dark:text-gray-400">اگر در زمان نوبت نمی‌توانید حاضر شوید، آن را لغو کنید تا زمان برای دیگران آزاد شود.</p>
                    <x-portal.button variant="danger-soft" size="sm" class="mt-3" icon="M6 18L18 6M6 6l12 12" @click="confirmCancel = true" aria-haspopup="dialog">لغو نوبت</x-portal.button>

                    <x-portal.modal show="confirmCancel" close="confirmCancel = false" id="cancel-title" title="آیا از لغو این نوبت اطمینان دارید؟" description="این عمل غیرقابل بازگشت است.">
                        <x-slot:footer>
                            <form action="{{ route('client.appointments.cancel', $appointment->id) }}" method="POST" class="flex w-full items-center gap-2">
                                @csrf
                                <x-portal.button variant="secondary" size="lg" class="flex-1" @click="confirmCancel = false">انصراف</x-portal.button>
                                <x-portal.button variant="danger" size="lg" type="submit" class="flex-1">لغو نوبت</x-portal.button>
                            </form>
                        </x-slot:footer>
                    </x-portal.modal>
                </x-portal.section>
            @endif
        </div>
    </div>

    @if($pendingPayment)
        <x-portal.action-bar>
            <x-portal.button size="lg" class="flex-1" @click="openModal({{ $pendingPayment->id }}, '{{ number_format($pendingAmount) }}')" :disabled="$noMethods">
                @if($noMethods)
                    هیچ روش پرداختی فعال نیست
                @else
                    پرداخت {{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($pendingAmount)) }}
                    <span class="text-xs font-normal opacity-70">{{ $bookingCurrencyLabel }}</span>
                @endif
            </x-portal.button>
        </x-portal.action-bar>
    @elseif($heroReceipt)
        <x-portal.action-bar>
            <x-portal.button size="lg" class="flex-1" :icon="$receiptIcon" :href="route('client.payments.show', ['type' => 'booking', 'id' => $heroReceipt->id])">رسید</x-portal.button>
        </x-portal.action-bar>
    @endif

    @include('themes.client-portal.partials.booking-pay-sheet', ['bookingRef' => $appointment->id, 'payerClient' => $appointment->client])
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('clientPaymentModal', () => ({
            showPaymentModal: false,
            paymentId: null,
            paymentAmount: '0',
            rawAmountNumber: '0',
            availableMethods: @json(array_keys($availablePaymentMethods ?? [])),
            method: (@json(array_keys($availablePaymentMethods ?? [])))[0] || 'online',
            subItem: '',
            subItemsMap: @json($paymentSubItems ?? []),
            baseUrl: '{{ url("clients/payments") }}',
            activeBankIndex: 0,
            totalBankAccounts: {{ count($bankAccounts ?? []) }},
            copiedKey: null,
            receiptFileName: '',

            lockScroll() {
                document.body.classList.add('overflow-hidden');
            },

            unlockScroll() {
                document.body.classList.remove('overflow-hidden');
            },

            init() {
                this.$watch('showPaymentModal', (val) => {
                    if (val) {
                        this.lockScroll();
                    } else {
                        this.unlockScroll();
                    }
                });

                // اطمینان از آزاد شدن اسکرول در صورت خروج ناگهانی
                window.addEventListener('beforeunload', () => {
                    this.unlockScroll();
                });
            },

            get formAction() {
                if(!this.paymentId) return '#';
                return this.baseUrl + '/' + this.paymentId + '/process';
            },

            scrollToActiveBank() {
                this.$nextTick(() => {
                    const track = this.$refs.bankTrack;
                    if (track && track.children && track.children[0] && track.children[0].children[this.activeBankIndex]) {
                        const card = track.children[0].children[this.activeBankIndex];
                        const targetLeft = card.offsetLeft - (track.clientWidth / 2) + (card.clientWidth / 2);
                        track.scrollTo({ left: targetLeft, behavior: 'smooth' });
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
                this.lockScroll();
                if (m === 'transfer') {
                    this.$nextTick(() => this.scrollToActiveBank());
                }
            },

            openModal(id, amount) {
                this.paymentId = id;
                this.paymentAmount = amount;
                // Save raw amount without commas for copying
                this.rawAmountNumber = amount.toString().replace(/,/g, '').replace(/[^0-9]/g, '');

                const defaultMethod = (this.availableMethods && this.availableMethods.length > 0) ? this.availableMethods[0] : 'online';
                this.method = defaultMethod;
                this.activeBankIndex = 0;
                this.copiedKey = null;
                this.receiptFileName = '';

                const items = this.subItemsMap[this.method] || [];
                this.subItem = items.length > 0 ? items[0].id : '';

                const form = document.getElementById('clientPaymentForm');
                if (form) form.reset();
                this.showPaymentModal = true;
                this.lockScroll();
                setTimeout(() => this.scrollToActiveBank(), 150);
            },

            closeModal() {
                this.showPaymentModal = false;
                this.paymentId = null;
                this.unlockScroll();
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
