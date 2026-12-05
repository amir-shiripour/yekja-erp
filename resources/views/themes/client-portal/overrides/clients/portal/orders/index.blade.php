@extends('clients::layouts.client')

@php
    $title = 'لیست سفارشات فروشگاه';
@endphp

@section('content')
    <x-portal.page-header title="سفارشات فروشگاه من" :back="route('client.dashboard')" dark />
<div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">

    {{-- کارت‌های سفارش (به جای جدول، با تایید مدیر). کلیک روی کارت مثل ردیف جدول قبلی به جزئیات می‌رود --}}
    <div class="grid grid-cols-1 gap-3 md:gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse($orders as $order)
            @php
                            $payTone = match($order->payment_status) {
                                'paid' => 'success',
                                'pending', 'unpaid' => 'payment',
                                'failed' => 'danger',
                                'refunded' => 'refund',
                                'canceled' => 'canceled',
                                default => 'neutral'
                            };

                            $payStatusLabel = match($order->payment_status) {
                                'paid' => 'پرداخت شده',
                                'pending', 'unpaid' => 'در انتظار پرداخت',
                                'failed' => 'پرداخت ناموفق',
                                'refunded' => 'استرداد شده',
                                'canceled' => 'لغو شده',
                                default => $order->payment_status
                            };
                            $delStatusMap = [
                                'pending' => ['tone' => 'pending', 'label' => 'در انتظار تایید'],
                                'processing' => ['tone' => 'processing', 'label' => 'در حال پردازش'],
                                'shipped' => ['tone' => 'shipped', 'label' => 'ارسال شده'],
                                'delivered' => ['tone' => 'done', 'label' => 'تحویل داده شده'],
                                'canceled' => ['tone' => 'canceled', 'label' => 'لغو شده'],
                            ];
                            $ds = $delStatusMap[strtolower($order->delivery_status)] ?? ['tone' => 'neutral', 'label' => $order->delivery_status ?: 'نامشخص'];
            @endphp
            <x-portal.card class="flex cursor-pointer flex-col gap-3 rounded-3xl p-4 md:p-4! lg:p-4!" onclick="window.location.href='{{ route('client.market.orders.show', $order->id) }}'">
                <div class="flex items-start gap-3 border-b border-gray-100 border-dashed pb-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-3">
                            <span class="font-semibold text-gray-900 dark:text-gray-100">#{{ \Morilog\Jalali\CalendarUtils::convertNumbers($order->tracking_code ?: $order->id) }}</span>
                            <span class="shrink-0 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($order->grand_total ?? 0)) }} <span class="text-xs font-normal text-gray-500 dark:text-gray-400">تومان</span></span>
                        </div>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">{{ $order->created_at ? \Morilog\Jalali\CalendarUtils::convertNumbers(jdate($order->created_at)->format('Y/m/d')) : '---' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <x-portal.status-icon :tone="$payTone" :label="$payStatusLabel" size="badge" />
                    <x-portal.status-icon :tone="$ds['tone']" :label="$ds['label']" size="badge" />
                    <svg class="ms-auto size-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </div>
            </x-portal.card>
        @empty
            <x-portal.empty-state card class="col-span-full" title="هیچ سفارشی ثبت نشده است" icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">سفارش‌های شما پس از ثبت خرید در اینجا نمایش داده خواهند شد.</x-portal.empty-state>
        @endforelse
    </div>

    <x-portal.pagination :paginator="$orders" />

</div>
@endsection
