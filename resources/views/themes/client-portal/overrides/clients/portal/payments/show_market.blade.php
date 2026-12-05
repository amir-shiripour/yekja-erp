@extends('clients::layouts.client')

@php
    $title = 'جزئیات صورت‌حساب فروشگاه #' . $order->id;

    $statusMap = [
        'pending' => 'PENDING',
        'unpaid' => 'PENDING',
        'paid' => 'PAID',
        'failed' => 'FAILED',
        'refunded' => 'REFUNDED',
        'canceled' => 'CANCELED'
    ];
    $normalizedStatus = $statusMap[strtolower($order->payment_status)] ?? strtoupper($order->payment_status);

    $payStatusColor = match($normalizedStatus) {
        'PAID' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400',
        'PENDING' => 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400',
        'FAILED' => 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400',
        'REFUNDED' => 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400',
        'CANCELED' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
        'CANCELLED' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
        default => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300'
    };

    $payStatusLabel = match($normalizedStatus) {
        'PAID' => 'پرداخت شده',
        'PENDING' => 'در انتظار پرداخت',
        'FAILED' => 'ناموفق',
        'REFUNDED' => 'استرداد شده',
        'CANCELED' => 'لغو شده',
        'CANCELLED' => 'لغو شده',
        default => $normalizedStatus
    };

    // fallback for paid date for market (use updated_at when it's PAID)
    $paidDate = $normalizedStatus === 'PAID' ? $order->updated_at : null;

    // Map payment method to readable gateway name
    $gatewayName = match(strtolower((string)$order->payment_method)) {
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
        'online' => 'پرداخت آنلاین',
        'pos' => 'کارتخوان در محل',
        'transfer' => 'کارت به کارت / واریز فیش',
        'cod' => 'پرداخت در محل (نقدی)',
        '' => null,
        default => ucfirst($order->payment_method)
    };
@endphp

@section('content')
    <x-portal.page-header title="صورت‌حساب سفارش فروشگاه" :back="route('client.payments.index')" dark />
    @php
        // display only: status tone, the hero's line under the amount, amounts and the breakdown that explains them
        $statusTone = match($normalizedStatus) {
            'PAID' => 'success', 'PENDING' => 'payment', 'FAILED' => 'danger', 'REFUNDED' => 'refund',
            'CANCELED', 'CANCELLED' => 'canceled', default => 'neutral',
        };
        $cur = $order->currency_label ?? 'تومان';
        $refCode = $order->payment_ref_id ?: $order->transaction_id;
        $fa = fn ($v) => \Morilog\Jalali\CalendarUtils::convertNumbers($v);
        $money = fn ($v) => $fa(number_format($v));
        $orderNo = $fa('#' . $order->id);
        $amountLabel = match($normalizedStatus) { 'PENDING' => 'مبلغ قابل پرداخت', 'PAID' => 'مبلغ پرداخت شده', default => 'مبلغ سفارش' };
        $breakdown = $money($order->total_items_price) . ' کالا'
            . ($order->total_shipping_cost > 0 ? ' + ' . $money($order->total_shipping_cost) . ' ارسال' : '')
            . ($order->total_discount > 0 ? ' − ' . $money($order->total_discount) . ' تخفیف' : '');
        $payIcon = 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z';
        $printIcon = 'M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z';
    @endphp
    <div class="w-full space-y-4 lg:space-y-6">

        {{-- Hero. Start side: tile, title, status badge, one meta line (date · order link).
             End side: amount, why this amount (breakdown) or the paid line, then the action (desktop; phones get the sticky bar). --}}
        <x-portal.detail-hero id="market-payment-title" :title="'صورت‌حساب سفارش ' . $orderNo" :tone="$statusTone" :status="$payStatusLabel"
                              :amount-label="$amountLabel" :amount="$money($order->grand_total)" :currency="$cur">
            <x-slot:tile>
                <svg class="size-9 md:size-11" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
            </x-slot:tile>
            <x-slot:meta>
                <span>{{ $fa(jdate($order->created_at)->format('Y/m/d H:i')) }}</span>
                <span aria-hidden="true">·</span>
                <a href="{{ route('client.market.orders.show', $order->id) }}" class="font-medium text-gray-900 underline-offset-4 hover:underline focus-visible:rounded focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:text-gray-100">مشاهده سفارش {{ $orderNo }} <span aria-hidden="true">←</span></a>
            </x-slot:meta>
            <x-slot:note>
                @if($normalizedStatus === 'PENDING')
                    <p>{{ $breakdown }}</p>
                @elseif($normalizedStatus === 'PAID')
                    <p>پرداخت شده در {{ $paidDate ? $fa(jdate($paidDate)->format('Y/m/d')) : '---' }}</p>
                    @if($refCode)
                        <p class="flex items-center gap-1.5 lg:justify-end">
                            کد پیگیری <span dir="ltr" class="font-medium text-gray-900 dark:text-gray-100">{{ $fa($refCode) }}</span>
                            <x-portal.copy :text="$refCode" label="کپی کد پیگیری" />
                        </p>
                    @endif
                @elseif(in_array($normalizedStatus, ['FAILED', 'CANCELED', 'CANCELLED', 'REFUNDED'], true))
                    <p>{{ $normalizedStatus === 'FAILED' ? 'پرداخت ناموفق' : $payStatusLabel }}</p>
                @endif
            </x-slot:note>
            @if(in_array($normalizedStatus, ['PENDING', 'PAID'], true))
                <x-slot:action>
                    @if($normalizedStatus === 'PENDING')
                        {{-- no action yet: the shop has no payment endpoint for this modal (see notes); same as before the redesign --}}
                        <x-portal.button block :icon="$payIcon">پرداخت</x-portal.button>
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
                    <x-portal.fact label="کد پیگیری پرداخت (بانکی)" ltr :copy="$refCode">{{ $refCode ? $fa($refCode) : '---' }}</x-portal.fact>
                    <x-portal.fact label="شناسه سفارش" ltr :copy="$order->id">#{{ $order->id }}</x-portal.fact>
                    <x-portal.fact label="تاریخ ایجاد">{{ $fa(jdate($order->created_at)->format('Y/m/d H:i')) }}</x-portal.fact>
                    @if($normalizedStatus === 'PAID')
                        <x-portal.fact label="تاریخ پرداخت">{{ $paidDate ? $fa(jdate($paidDate)->format('Y/m/d H:i')) : '---' }}</x-portal.fact>
                    @endif
                </dl>
            </x-portal.section>

            {{-- the amounts moved to the hero's breakdown line; this card keeps the item list --}}
            <x-portal.section title="اقلام سفارش" :count="$fa($order->items?->count() ?? 0)" class="p-4">
                @if($order->items && $order->items->isNotEmpty())
                    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($order->items as $item)
                            <li class="flex items-center justify-between gap-3 py-3 text-sm">
                                <div class="min-w-0">
                                    <p class="truncate font-medium text-gray-900 dark:text-gray-100">{{ $item->product_title }}</p>
                                    <p class="mt-0.5 text-xs text-gray-600 tabular-nums dark:text-gray-300">{{ $fa($item->quantity) }} × {{ $money($item->unit_price) }}</p>
                                </div>
                                <span class="shrink-0 font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $money($item->total_price) }} <span class="text-xs font-normal text-gray-600 dark:text-gray-300">{{ $cur }}</span></span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <x-portal.empty-state title="قلمی ثبت نشده است" icon="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                @endif
            </x-portal.section>
        </div>

        {{-- phones: the hero's action in the shared sticky bar --}}
        @if($normalizedStatus === 'PENDING')
            <x-portal.action-bar>
                <x-portal.button size="lg" class="flex-1" :icon="$payIcon">پرداخت · {{ $money($order->grand_total) }} <span class="text-xs font-normal opacity-70">{{ $cur }}</span></x-portal.button>
            </x-portal.action-bar>
        @elseif($normalizedStatus === 'PAID')
            <x-portal.action-bar>
                <x-portal.button variant="secondary" size="lg" class="flex-1" :icon="$printIcon" onclick="window.print()">چاپ رسید</x-portal.button>
            </x-portal.action-bar>
        @endif
    </div>
@endsection
