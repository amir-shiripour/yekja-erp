{{-- Payment history of a service invoice (payments/show_invoice, invoices/show): empty state when nothing is registered; one entry per payment with its own tracking code and the shared status badge.
     Pass: open (bool), class. Uses the page's $payments, $fa, $money, $invoiceCurrencyLabel. --}}
<x-portal.section title="تاریخچه پرداختی‌ها" :count="$fa($payments->count())" collapsible :open="$open" :class="$class">
    <x-slot:summary>تاریخچه پرداختی‌های این صورت‌حساب</x-slot:summary>
    @if($payments->isEmpty())
        <x-portal.empty-state title="تاکنون پرداختی برای این فاکتور ثبت نشده است" :icon="$payIcon">پس از واریز یا تایید مدیریت، رسید و ردیف پرداخت در این قسمت نمایش داده خواهد شد.</x-portal.empty-state>
    @else
    <ul class="space-y-2">
        @foreach($payments as $payment)
            @php
                [$entryTone, $entryLabel] = match($payment->status) {
                    'paid' => ['success', 'تایید شده'],
                    'canceled' => ['canceled', 'لغو شده'],
                    default => ['pending', 'در انتظار بررسی'],
                };
            @endphp
            <li class="flex items-center gap-3 rounded-2xl bg-gray-50 p-3 dark:bg-gray-800">
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-x-2 text-sm font-medium text-gray-900 dark:text-gray-100">
                        <span>{{ \Modules\Services\App\Http\Models\Payment::formatMethodName($payment->method, $payment->gateway) }}</span>
                        @if($payment->receipt_url)
                            <a href="{{ $payment->receipt_url }}" target="_blank" rel="noopener noreferrer" class="text-xs font-normal text-gray-900 underline underline-offset-2 focus-visible:rounded focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:text-gray-100" title="مشاهده تصویر فیش واریزی">مشاهده فیش</a>
                        @endif
                    </div>
                    <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-xs text-gray-600 dark:text-gray-300">
                        <span>{{ $fa(jdate($payment->paid_at ?? $payment->created_at)->format('Y/m/d H:i')) }}</span>
                        @if($payment->transaction_id)
                            <span aria-hidden="true">·</span>
                            <span dir="ltr">{{ $fa($payment->transaction_id) }}</span>
                            <x-portal.copy :text="$payment->transaction_id" label="کپی کد پیگیری" />
                        @endif
                    </div>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1.5">
                    <div class="text-sm font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $money($payment->amount) }} <span class="text-xs font-normal text-gray-600 dark:text-gray-300">{{ $invoiceCurrencyLabel }}</span></div>
                    <x-portal.status-icon :tone="$entryTone" :label="$entryLabel" size="badge" />
                </div>
            </li>
        @endforeach
    </ul>
    @endif
</x-portal.section>
