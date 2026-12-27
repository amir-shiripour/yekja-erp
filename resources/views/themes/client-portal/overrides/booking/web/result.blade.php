@extends('themes.client-portal.booking-layout')

@php
    $currencyMap = ['IRR' => 'ریال', 'IRT' => 'تومان'];
    $settings = \Modules\Booking\Entities\BookingSetting::current();
    $currencyLabel = $currencyMap[$settings->currency_unit ?? 'IRR'] ?? ($settings->currency_unit ?? 'ریال');
    $fa = fn ($value) => \Morilog\Jalali\CalendarUtils::convertNumbers((string) $value);

    $statusLabels = [
        'DRAFT' => ['label' => 'پیش‌نویس', 'tone' => 'neutral'],
        'PENDING_PAYMENT' => ['label' => 'در انتظار پرداخت', 'tone' => 'payment'],
        'PENDING' => ['label' => 'در انتظار تایید', 'tone' => 'pending'],
        'CONFIRMED' => ['label' => 'تایید شده', 'tone' => 'success'],
        'DONE' => ['label' => 'انجام شده', 'tone' => 'done'],
        'NO_SHOW' => ['label' => 'عدم حضور', 'tone' => 'danger'],
        'CANCELED_BY_ADMIN' => ['label' => 'لغو توسط سیستم', 'tone' => 'canceled'],
        'CANCELED_BY_CLIENT' => ['label' => 'لغو توسط شما', 'tone' => 'canceled'],
        'RESCHEDULED' => ['label' => 'تغییر زمان', 'tone' => 'neutral'],
    ];
    $statusData = $statusLabels[$appointment->status] ?? ['label' => $appointment->status, 'tone' => 'neutral'];

    $scheduleTz = config('booking.timezones.display_default', 'Asia/Tehran');
    $startLocal = \Carbon\Carbon::parse($appointment->start_at_utc)->timezone($scheduleTz);
    $endLocal = \Carbon\Carbon::parse($appointment->end_at_utc)->timezone($scheduleTz);
    try {
        $dateStr = \Morilog\Jalali\Jalalian::fromCarbon($startLocal)->format('Y/m/d');
    } catch (\Throwable $e) {
        $dateStr = $startLocal->format('Y/m/d');
    }

    $paymentTones = [
        'PAID' => 'success',
        'FAILED' => 'danger',
        'CANCELLED' => 'canceled',
        'PENDING' => 'payment',
    ];
@endphp

@section('title', 'نتیجه رزرو نوبت')

@section('content')
    <div class="space-y-4 lg:space-y-6">
        @if(session('success'))
            <x-portal.alert tone="success" title="{{ session('success') }}" />
        @endif
        @if(session('error'))
            <x-portal.alert tone="danger" title="{{ session('error') }}" role="alert" />
        @endif

        <x-portal.detail-hero id="booking-result-title" :title="$appointment->service->name ?? 'نوبت رزرو شده'"
                              :tone="$statusData['tone']" :status="$statusData['label']">
            <x-slot:tile>
                <svg class="size-8 md:size-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </x-slot:tile>
            <x-slot:meta>
                <span>نوبت #{{ $fa($appointment->id) }}</span>
                <span class="text-gray-300 dark:text-gray-600">•</span>
                <span>{{ $fa($dateStr) }} از {{ $fa($startLocal->format('H:i')) }} تا {{ $fa($endLocal->format('H:i')) }}</span>
            </x-slot:meta>
        </x-portal.detail-hero>

        <div class="space-y-4 lg:grid lg:grid-cols-3 lg:items-start lg:gap-6 lg:space-y-0">
            <div class="space-y-4 lg:col-span-2 lg:space-y-6">
                <x-portal.section title="جزئیات نوبت">
                    <dl class="space-y-1">
                        <x-portal.fact label="{{ config('booking.labels.service', 'سرویس') }}">{{ $appointment->service->name ?? '---' }}</x-portal.fact>
                        <x-portal.fact label="{{ config('booking.labels.provider', 'ارائه‌دهنده') }}">{{ $appointment->provider->name ?? $appointment->provider->full_name ?? '---' }}</x-portal.fact>
                        <x-portal.fact label="تاریخ">{{ $fa($dateStr) }}</x-portal.fact>
                        <x-portal.fact label="ساعت">{{ $fa($startLocal->format('H:i')) }} تا {{ $fa($endLocal->format('H:i')) }}</x-portal.fact>
                        <x-portal.fact label="ثبت‌کننده">{{ $appointment->client->full_name ?? '---' }}</x-portal.fact>
                        <x-portal.fact label="وضعیت نوبت">
                            <x-portal.status-icon :tone="$statusData['tone']" :label="$statusData['label']" size="badge" />
                        </x-portal.fact>
                    </dl>
                </x-portal.section>

                @if($appointment->payments->isNotEmpty())
                    <x-portal.section title="وضعیت مالی و پرداخت" :count="$appointment->payments->count()">
                        <div class="space-y-3">
                            @foreach($appointment->payments as $payment)
                                @php
                                    $tone = $paymentTones[$payment->status] ?? 'neutral';
                                    $paymentLabel = match ($payment->status) {
                                        'PAID' => 'پرداخت شده',
                                        'FAILED' => 'ناموفق',
                                        'CANCELLED' => 'لغو شده',
                                        default => in_array($payment->type, ['transfer', 'pos', 'cod', 'installment'], true) ? 'در انتظار تایید رسید' : 'در انتظار پرداخت',
                                    };
                                    $typeLabels = [
                                        'booking' => 'درگاه پرداخت آنلاین',
                                        'online' => 'درگاه پرداخت آنلاین',
                                        'transfer' => 'کارت به کارت / انتقال بانکی',
                                        'pos' => 'دستگاه کارتخوان',
                                        'cod' => 'پرداخت در محل',
                                        'installment' => 'پرداخت قسطی / چک',
                                    ];
                                    $paymentTypeLabel = $typeLabels[$payment->type ?? '']
                                        ?? (($payment->mode ?? '') === 'REQUIRED' ? 'درگاه آنلاین' : 'پرداخت اختیاری/پیش‌پرداخت');
                                    $paymentMeta = is_array($payment->meta) ? $payment->meta : [];
                                @endphp
                                <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-800">
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <div class="flex items-baseline gap-1.5">
                                                <span class="text-xl font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $fa(number_format((float) $payment->amount)) }}</span>
                                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $currencyMap[$payment->currency_unit] ?? $payment->currency_unit }}</span>
                                            </div>
                                            <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                                                نوع پرداخت: {{ $paymentTypeLabel }}
                                                @if(!empty($paymentMeta['sub_item_label']))
                                                    <span class="text-gray-300 dark:text-gray-600">•</span> {{ $paymentMeta['sub_item_label'] }}
                                                @endif
                                            </p>
                                            @if(!empty($paymentMeta['payer_name']))
                                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                    واریزکننده: {{ $paymentMeta['payer_name'] }}
                                                    @if(!empty($paymentMeta['payer_mobile']))
                                                        <span class="text-gray-300 dark:text-gray-600">•</span> <span dir="ltr">{{ $paymentMeta['payer_mobile'] }}</span>
                                                    @endif
                                                </p>
                                            @endif
                                            @if($payment->transaction_ref || !empty($paymentMeta['tracking_code']))
                                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                    کد پیگیری: <span class="font-mono text-gray-800 dark:text-gray-200" dir="ltr">{{ $payment->transaction_ref ?: $paymentMeta['tracking_code'] }}</span>
                                                </p>
                                            @endif
                                            @if(!empty($paymentMeta['receipt_url']))
                                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                    رسید: <a href="{{ $paymentMeta['receipt_url'] }}" target="_blank" rel="noopener" class="font-medium text-(--portal-primary) hover:underline">مشاهده فایل رسید</a>
                                                </p>
                                            @endif
                                        </div>
                                        <x-portal.status-icon :tone="$tone" :label="$paymentLabel" size="badge" />
                                    </div>

                                    @if(in_array($payment->status, ['FAILED', 'CANCELLED'], true))
                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-3 dark:border-gray-700">
                                            <span class="text-xs text-gray-600 dark:text-gray-300">آیا مایل به تلاش مجدد برای رزرو و پرداخت هستید؟</span>
                                            <x-portal.button :href="route('booking.public.service', $appointment->service_id)" size="sm" icon="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">رزرو مجدد</x-portal.button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-portal.section>
                @endif
            </div>

            <aside class="space-y-4 lg:sticky lg:top-24">
                <x-portal.section title="اقدامات">
                    <div class="space-y-2.5">
                        <x-portal.button :href="route('booking.public.index')" variant="secondary" block icon="M14 5l7 7m0 0l-7 7m7-7H3">بازگشت به لیست {{ config('booking.labels.services', 'سرویس‌ها') }}</x-portal.button>
                        @if(Auth::guard('client')->check())
                            <x-portal.button :href="route('client.dashboard')" block icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">بازگشت به پنل کاربری</x-portal.button>
                        @endif
                    </div>
                </x-portal.section>
            </aside>
        </div>
    </div>
@endsection
