@extends('clients::layouts.client')

@php
    $title = 'جزئیات سفارش #' . $order->id;

    $payStatusLabel = match($order->payment_status) {
        'paid' => 'پرداخت شده',
        'pending', 'unpaid' => 'در انتظار پرداخت',
        'failed' => 'پرداخت ناموفق',
        'refunded' => 'استرداد شده',
        'canceled' => 'لغو شده',
        default => $order->payment_status
    };

    $delStatusMap = [
        'pending' => ['label' => 'در انتظار تایید', 'tone' => 'pending'],
        'processing' => ['label' => 'در حال پردازش در انبار', 'tone' => 'processing'],
        'shipped' => ['label' => 'مرسوله تحویل پست شده', 'tone' => 'shipped'],
        'delivered' => ['label' => 'مرسوله تحویل خریدار شده', 'tone' => 'success'],
        'canceled' => ['label' => 'سفارش لغو شده', 'tone' => 'canceled'],
    ];
    $ds = $delStatusMap[strtolower($order->delivery_status)] ?? ['label' => $order->delivery_status ?: 'نامشخص', 'tone' => 'neutral'];

    $gatewayName = match(strtolower((string)$order->payment_method)) {
        'zibal' => 'زیبال',
        'zarinpal' => 'زرین‌پال',
        'pos' => 'کارتخوان در محل',
        'transfer' => 'کارت به کارت / واریز فیش',
        'wallet' => 'کیف پول کاربری',
        'cod' => 'پرداخت در محل (نقدی)',
        default => ucfirst($order->payment_method)
    };

    $shipping = $order->shipping_address_json;
@endphp

@section('content')
    @php
        $addressText = 'استان ' . ($shipping['province'] ?? '---') . '، شهر ' . ($shipping['city'] ?? '---') . (!empty($shipping['address']) ? '، ' . $shipping['address'] : '');
        // display only (hero, same structure as the service order page): state, badge, amount, delivery steps
        $fa = fn ($v) => \Morilog\Jalali\CalendarUtils::convertNumbers($v);
        $money = fn ($v) => $fa(number_format($v));
        $isCanceled = $order->delivery_status === 'canceled' || $order->payment_status === 'canceled';
        $isUnpaid = !$isCanceled && in_array($order->payment_status, ['pending', 'unpaid', 'failed'], true);
        [$heroTone, $heroLabel] = match(true) {
            $isCanceled => ['canceled', $order->delivery_status === 'canceled' ? $ds['label'] : $payStatusLabel],
            $isUnpaid => [$order->payment_status === 'failed' ? 'danger' : 'payment', $payStatusLabel],
            default => [$ds['tone'], $ds['label']],
        };
        $firstItem = $order->items->first();
        $heroTitle = $firstItem ? $firstItem->product_title . ($order->items->count() > 1 ? ' و ' . $fa($order->items->count() - 1) . ' کالای دیگر' : '') : 'سفارش فروشگاه';
        $orderNumber = '#ORD' . "\u{2011}" . $fa($order->id); // non-breaking hyphen keeps it on one line
        $deliverySteps = ['ثبت سفارش', 'پردازش در انبار', 'ارسال مرسوله', 'تحویل نهایی'];
        // delivered = every step done, so the index runs past the last step
        $deliveryStep = match($order->delivery_status) { 'processing' => 1, 'shipped' => 2, 'delivered' => 4, default => 0 };
    @endphp
    <x-portal.page-header title="جزئیات سفارش" :back="route('client.market.orders.index')" dark />
    <div class="w-full space-y-4 lg:space-y-6">

        {{-- Hero (shared detail-hero): what the order is, its state and total. The footer row holds the delivery steps or the canceled note --}}
        <x-portal.detail-hero id="order-title" :title="$heroTitle" :tone="$heroTone" :status="$heroLabel" :amount-label="$isUnpaid ? 'مبلغ قابل پرداخت' : 'مبلغ کل پرداختی'" :amount="$money($order->grand_total)" currency="تومان" phone-end>
            <x-slot:meta>
                <span class="flex basis-full items-center gap-1.5">
                    <span class="sr-only">شماره سفارش</span>
                    <span dir="ltr" class="font-medium text-gray-900 tabular-nums dark:text-gray-100">{{ $orderNumber }}</span>
                    <x-portal.copy :text="'ORD-' . $order->id" label="کپی شماره سفارش" />
                </span>
            </x-slot:meta>
            <x-slot:footer>
                @if($isCanceled)
                    <p class="rounded-2xl bg-gray-100 px-4 py-3 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">این سفارش لغو شده است.</p>
                @else
                    {{-- delivery steps: circles with labels from md, a 4-part bar with one line on phones --}}
                    <x-portal.stepper x-data class="hidden md:block" :items="json_encode($deliverySteps, JSON_UNESCAPED_UNICODE)" :current="$deliveryStep" labeled />
                    <div class="md:hidden">
                        <div class="flex gap-1" aria-hidden="true">
                            @foreach($deliverySteps as $i => $step)
                                <span @class(['h-1.5 flex-1 rounded-full', 'bg-(--portal-primary)' => $i <= $deliveryStep, 'bg-gray-200 dark:bg-gray-800' => $i > $deliveryStep])></span>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-gray-600 dark:text-gray-300">
                            @if($deliveryStep >= count($deliverySteps))
                                <span class="font-semibold text-gray-900 dark:text-gray-100">{{ end($deliverySteps) }}</span> · انجام شد
                            @else
                                مرحله {{ $fa($deliveryStep + 1) }} از {{ $fa(count($deliverySteps)) }} · <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $deliverySteps[$deliveryStep] }}</span>
                            @endif
                        </p>
                    </div>
                @endif
            </x-slot:footer>
        </x-portal.detail-hero>

        <div class="space-y-4 lg:grid lg:grid-cols-3 lg:items-start lg:gap-6 lg:space-y-0">
                {{-- اقلام سفارش --}}
                <x-portal.section title="اقلام خریداری شده" :count="$fa($order->items->count())" class="p-4">
                    <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($order->items as $item)
                            <li class="flex items-center gap-3 py-3 first:pt-0 last:pb-0">
                                <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-2xl bg-gray-50 dark:bg-gray-800">
                                    @if($item->vendorProduct && $item->vendorProduct->variant && $item->vendorProduct->variant->masterProduct && $item->vendorProduct->variant->masterProduct->main_image_url)
                                        <img src="{{ $item->vendorProduct->variant->masterProduct->main_image_url }}" alt="" class="size-full object-cover">
                                    @else
                                        <svg class="size-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                        </svg>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $item->product_title }}</h3>
                                    @if($item->vendorProduct && $item->vendorProduct->variant)
                                        @if($item->vendorProduct->variant->variant_code)
                                            <span class="mt-1 block text-xs text-gray-600 dark:text-gray-300">کد تنوع: <span dir="ltr">{{ $item->vendorProduct->variant->variant_code }}</span></span>
                                        @endif
                                        @if($item->vendorProduct->variant->name)
                                            <span class="mt-0.5 block text-xs text-gray-600 dark:text-gray-300">تنوع: {{ $item->vendorProduct->variant->name }}</span>
                                        @endif
                                    @endif
                                    @if($item->vendor)
                                        <span class="mt-0.5 block text-xs text-gray-600 dark:text-gray-300">فروشنده: {{ $item->vendor->store_name }}</span>
                                    @endif
                                </div>
                                <div class="shrink-0 text-end">
                                    <div class="text-sm font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($item->total_price)) }} <span class="text-xs font-normal text-gray-500 dark:text-gray-400">تومان</span></div>
                                    <div class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($item->unit_price)) }} × {{ \Morilog\Jalali\CalendarUtils::convertNumbers($item->quantity) }}</div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </x-portal.section>

                {{-- آدرس تحویل --}}
                <x-portal.section title="نشانی و اطلاعات تحویل‌گیرنده" class="p-4">
                    <x-slot:action><x-portal.copy :text="$addressText" label="کپی نشانی" /></x-slot:action>
                    <div class="flex items-start gap-3 rounded-2xl bg-gray-50 p-4 dark:bg-gray-800">
                        <svg class="mt-0.5 size-5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                        <div>
                            <p class="text-xs text-gray-600 dark:text-gray-300">نشانی پستی</p>
                            <p class="mt-1 text-sm leading-relaxed text-gray-900 dark:text-gray-100">
                                استان {{ $shipping['province'] ?? '---' }}، شهر {{ $shipping['city'] ?? '---' }}
                                @if(!empty($shipping['address']))
                                    ، {{ $shipping['address'] }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <dl class="mt-2 divide-y divide-gray-100 dark:divide-gray-800">
                        <x-portal.fact label="نام تحویل‌گیرنده">{{ !empty($shipping['recipient_name']) ? $shipping['recipient_name'] : ($order->client ? $order->client->full_name : '---') }}</x-portal.fact>
                        <x-portal.fact label="شماره تماس" ltr>{{ !empty($shipping['recipient_mobile']) ? \Morilog\Jalali\CalendarUtils::convertNumbers($shipping['recipient_mobile']) : ($order->client ? \Morilog\Jalali\CalendarUtils::convertNumbers($order->client->phone) : '---') }}</x-portal.fact>
                        @if(!empty($shipping['recipient_national_code']))
                            <x-portal.fact label="کد ملی گیرنده" ltr>{{ \Morilog\Jalali\CalendarUtils::convertNumbers($shipping['recipient_national_code']) }}</x-portal.fact>
                        @endif
                    </dl>
                </x-portal.section>
                <div class="flex flex-col gap-6">
                    {{-- فاکتور مالی --}}
                    <x-portal.section title="خلاصه صورت‌حساب" class="p-4">
                        <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                            <x-portal.fact label="قیمت اقلام سفارش">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($order->total_items_price)) }} تومان</x-portal.fact>
                            @if($order->total_shipping_cost > 0)
                                <x-portal.fact label="هزینه ارسال">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($order->total_shipping_cost)) }} تومان</x-portal.fact>
                            @endif
                            @if($order->total_discount > 0)
                                <x-portal.fact label="تخفیف" class="[&_dd]:text-emerald-700 dark:[&_dd]:text-emerald-400">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($order->total_discount)) }}- تومان</x-portal.fact>
                            @endif
                            <x-portal.fact label="مبلغ کل پرداختی" class="[&_dd]:font-semibold">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($order->grand_total)) }} تومان</x-portal.fact>
                        </dl>

                    </x-portal.section>
                    {{-- تراکنش بانکی --}}
                    <x-portal.section title="جزئیات پرداخت" collapsible :open="false" :phone-open="false" class="p-4">
                        <x-slot:summary>{{ $gatewayName }} · {{ $payStatusLabel }}</x-slot:summary>
                        <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                            <x-portal.fact label="روش پرداخت">{{ $gatewayName }}</x-portal.fact>
                            <x-portal.fact label="وضعیت پرداخت">{{ $payStatusLabel }}</x-portal.fact>
                            @if($order->payment_ref_id)
                                <x-portal.fact label="کد پیگیری تراکنش (ارجاع)" ltr :copy="$order->payment_ref_id">{{ \Morilog\Jalali\CalendarUtils::convertNumbers($order->payment_ref_id) }}</x-portal.fact>
                            @endif
                            @if($order->transaction_id)
                                <x-portal.fact label="کد رهگیری تراکنش" ltr :copy="$order->transaction_id">{{ \Morilog\Jalali\CalendarUtils::convertNumbers($order->transaction_id) }}</x-portal.fact>
                            @endif
                            @if($order->paid_at)
                                <x-portal.fact label="تاریخ تراکنش">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(jdate($order->paid_at)->format('Y/m/d H:i')) }}</x-portal.fact>
                            @endif
                        </dl>
                    </x-portal.section>
                </div>



        </div>
    </div>
@endsection
