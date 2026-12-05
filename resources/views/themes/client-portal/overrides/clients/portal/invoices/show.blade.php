@php use Morilog\Jalali\CalendarUtils; @endphp
@extends('clients::layouts.client')

@includeIf('partials.jalali-date-picker')

@php
    $title = 'رسید و جزئیات فاکتور #' . CalendarUtils::convertNumbers($invoice->invoice_number);

    $statusName = $invoice->status?->name ?? 'نامشخص';
    $isPaid = str_contains($statusName, 'پرداخت شده');
    $isPending = str_contains($statusName, 'انتظار') || str_contains($statusName, 'معوقه');
    $isCanceled = str_contains($statusName, 'لغو') || str_contains($statusName, 'ادغام');

    // status mark (display only): one icon per meaning, shared by every portal page
    $statusTone = match(true) {
        $isPaid => 'success',
        str_contains($statusName, 'معوقه') => 'danger',
        $isPending => 'pending',
        str_contains($statusName, 'ادغام') => 'refund',
        $isCanceled => 'canceled',
        default => 'neutral',
    };
    $statusText = match($statusTone) {
        'success' => 'text-emerald-700', 'danger' => 'text-rose-700', 'pending' => 'text-amber-700', default => 'text-gray-600',
    };

    $remainingBalance = max(0, $invoice->total - $invoice->paid_amount);
    $invoiceCurrency = strtolower($invoice->currency ?? \Modules\Settings\Entities\Setting::where('key', 'currency')->value('value') ?? 'rial');
    $invoiceCurrencyLabel = in_array($invoiceCurrency, ['rial', 'irr', 'ریال']) ? 'ریال' : 'تومان';
    $paidPercent = $invoice->total > 0 ? min(100, round($invoice->paid_amount / $invoice->total * 100)) : 0;

    $printIcon = 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z';
    $payIcon = 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z';
    // display only, for the shared invoice body (same values the payments/show_invoice page computes)
    $payStatusLabel = $statusName;
    $paidDate = $invoice->paid_at ?? ($isPaid ? $invoice->updated_at : null);
    $displayAmount = $remainingBalance > 0 ? $remainingBalance : $invoice->total;
    $latestPayment = $invoice->payments ? $invoice->payments->sortByDesc('created_at')->first() : null;
    $methodKey = $invoice->payment_method ?: ($latestPayment?->method ?? '');
    $gatewayName = \Modules\Services\App\Http\Models\Payment::formatMethodName($methodKey, $invoice->payment_gateway ?: ($latestPayment?->gateway ?? ''));
    if ($gatewayName === '—' || empty($methodKey)) { $gatewayName = $isPaid ? 'تسویه شده' : 'در انتظار ثبت پرداخت'; }
    $linkedOrder = $linkedOrder ?? null;
@endphp

@section('content')
    <x-portal.page-header title="فاکتور" :back="route('client.invoices.index')" dark />
    <div x-data="clientPaymentModal()" class="w-full space-y-4 lg:space-y-6">
        @include('themes.client-portal.partials.invoice-detail', ['issueDate' => $invoice->issue_date ?? $invoice->created_at])
        @include('themes.client-portal.partials.invoice-pay-sheet')

    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('clientPaymentModal', () => ({
                showPaymentModal: false,
                paymentId: null,
                paymentAmount: '0',
                rawAmountNumber: '0',
                allowPartial: @json((bool)($allowPartialPayment ?? false)),
                paymentMode: 'full',
                maxAmount: 0,
                customAmount: '',
                customAmountFormatted: '',
                amountError: '',
                availableMethods: @json(array_keys($availablePaymentMethods ?? [])),
                method: (@json(array_keys($availablePaymentMethods ?? [])))[0] || 'transfer',
                subItem: '',
                subItemsMap: @json($paymentSubItems ?? []),
                baseUrl: '{{ url("clients/invoices") }}',
                activeBankIndex: 0,
                totalBankAccounts: {{ count($bankAccounts ?? []) }},
                copiedKey: null,
                receiptFileName: '',

                get formAction() {
                    if (!this.paymentId) return '{{ route("client.invoices.pay", $invoice->id) }}';
                    return this.baseUrl + '/' + this.paymentId + '/pay';
                },

                formatNumber(num) {
                    if (!num && num !== 0) return '0';
                    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                },

                setPaymentMode(mode) {
                    this.paymentMode = mode;
                    this.amountError = '';
                    if (mode === 'full') {
                        this.rawAmountNumber = this.maxAmount.toString();
                        this.paymentAmount = this.formatNumber(this.maxAmount);
                        this.customAmount = this.maxAmount.toString();
                        this.customAmountFormatted = this.formatNumber(this.maxAmount);
                    } else {
                        if (!this.customAmount || parseInt(this.customAmount) >= this.maxAmount) {
                            const half = Math.round(this.maxAmount / 2);
                            this.setCustomAmount(half > 0 ? half : this.maxAmount);
                        }
                    }
                },

                setQuickPercent(percent) {
                    if (this.maxAmount <= 0) return;
                    const amt = Math.round((this.maxAmount * percent) / 100);
                    this.setCustomAmount(amt);
                },

                setCustomAmount(val) {
                    let num = parseInt(val.toString().replace(/,/g, '').replace(/[^0-9]/g, '')) || 0;
                    if (num > this.maxAmount) {
                        num = this.maxAmount;
                        this.amountError = 'مبلغ نمی‌تواند بیشتر از مانده فاکتور باشد.';
                    } else if (num < 1000 && this.maxAmount >= 1000) {
                        this.amountError = 'حداقل مبلغ قابل پرداخت ۱,۰۰۰ {{ $invoiceCurrencyLabel }} است.';
                    } else {
                        this.amountError = '';
                    }

                    this.customAmount = num > 0 ? num.toString() : '';
                    this.customAmountFormatted = num > 0 ? this.formatNumber(num) : '';
                    this.rawAmountNumber = num.toString();
                    this.paymentAmount = this.formatNumber(num);
                },

                onCustomAmountInput(e) {
                    const raw = e.target.value;
                    const persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                    const arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
                    const english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
                    let clean = raw;
                    for (let i = 0; i < 10; i++) {
                        clean = clean.replaceAll(persian[i], english[i]).replaceAll(arabic[i], english[i]);
                    }
                    clean = clean.replace(/[^0-9]/g, '');
                    let num = parseInt(clean) || 0;

                    if (num > this.maxAmount) {
                        num = this.maxAmount;
                        this.amountError = 'مبلغ نمی‌تواند بیشتر از مانده فاکتور باشد.';
                    } else if (num < 1000 && this.maxAmount >= 1000 && num > 0) {
                        this.amountError = 'حداقل مبلغ قابل پرداخت ۱,۰۰۰ {{ $invoiceCurrencyLabel }} است.';
                    } else {
                        this.amountError = '';
                    }

                    this.customAmount = num > 0 ? num.toString() : '';
                    this.customAmountFormatted = num > 0 ? this.formatNumber(num) : '';
                    this.rawAmountNumber = num.toString();
                    this.paymentAmount = this.formatNumber(num);
                },

                scrollToActiveBank() {
                    this.$nextTick(() => {
                        const track = this.$refs.bankTrack;
                        if (track && track.children && track.children[0] && track.children[0].children[this.activeBankIndex]) {
                            const card = track.children[0].children[this.activeBankIndex];
                            const targetLeft = card.offsetLeft - (track.clientWidth / 2) + (card.clientWidth / 2);
                            track.scrollTo({left: targetLeft, behavior: 'smooth'});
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
                    const cleanNum = parseInt(amount.toString().replace(/,/g, '').replace(/[^0-9]/g, '')) || 0;
                    this.maxAmount = cleanNum;
                    this.rawAmountNumber = cleanNum.toString();
                    this.paymentAmount = this.formatNumber(cleanNum);
                    this.paymentMode = 'full';
                    this.customAmount = cleanNum.toString();
                    this.customAmountFormatted = this.formatNumber(cleanNum);
                    this.amountError = '';

                    const defaultMethod = (this.availableMethods && this.availableMethods.length > 0) ? this.availableMethods[0] : 'transfer';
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
                    } catch (err) {
                    }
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
