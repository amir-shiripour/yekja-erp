@php

    use Modules\Clients\App\Services\ClientPortalConfigService;
 use Modules\Clients\App\Support\OrderDisplayHelper;
 use Morilog\Jalali\CalendarUtils;

@endphp
@extends('clients::layouts.client')

@php
    $title = 'داشبورد ناحیه کاربری';
    $portalCfg = app(ClientPortalConfigService::class);
    $portalBranding = $portalCfg->branding();
    $portalWidgets = $portalCfg->widgets();
    $clientDisplayName = $client->full_name ?: $client->username;
    $welcomeHeadline = str_replace('{name}', $clientDisplayName, $portalBranding['welcome_title'] ?: 'خوش آمدید، {name}');
@endphp

@section('content')
    <x-client-portal.shell dark>
        <x-slot:header>
            @if($portalBranding['hero_enabled'] ?? true)
                <div>
                    <h1 class="text-xl md:text-3xl font-medium text-gray-900 dark:text-gray-100">
                        {{ $welcomeHeadline }}
                    </h1>
                    @if(!empty($portalBranding['welcome_subtitle']))
                        <p class="mt-1.5 text-xs md:text-sm text-gray-600 dark:text-gray-400">{{ $portalBranding['welcome_subtitle'] }}</p>
                    @endif
                </div>
            @endif
        </x-slot:header>
        @if(($portalWidgets['pending_payment_alert'] ?? true) && isset($recentAppointments) && $recentAppointments->where('status', 'PENDING_PAYMENT')->count() > 0)
            <div class="flex gap-3 text-gray-950 dark:text-gray-100">
                <div class="min-w-0 flex-1">
                    <h3 class="text-sm font-med">شما نوبت(های) در انتظار پرداخت
                        دارید</h3>
                    <p class="mt-2 text-xs leading-relaxed text-gray-600 dark:text-gray-300">برای قطعی شدن نوبت‌های خود،
                        لطفاً در اسرع
                        وقت نسبت به پرداخت یا ثبت فیش اقدام نمایید.</p>
                    <div class="mt-5 flex flex-wrap gap-2">
                        <a href="{{ route('client.appointments.index', ['status' => 'PENDING_PAYMENT']) }}"
                           class="inline-flex items-center rounded-full bg-(--portal-primary) px-4 py-2 text-xs font-med text-(--portal-on-primary) transition-colors hover:bg-(--portal-primary-strong) focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2">
                            مشاهده نوبت‌ها
                        </a>
                        <button type="button" x-on:click="$dispatch('portal-notice-close')"
                                class="hidden items-center rounded-full bg-gray-100 dark:bg-gray-800 px-4 py-2 text-xs font-semibold text-gray-800 dark:text-gray-200 transition-colors hover:bg-gray-200 dark:hover:bg-gray-700 focus-visible:ring-2 focus-visible:ring-(--portal-primary) in-data-[notice-modal]:inline-flex">
                            بستن
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </x-client-portal.shell>

    <div class="space-y-8 animate-in fade-in slide-in-from-bottom-4 duration-700">
        @php
            $showPaymentsCard = (bool) ($portalWidgets['payments'] ?? true);
            $activeCards = 0;
            if ($showPaymentsCard) $activeCards++;
            if ($showBookingFeatures) $activeCards++;
            if ($showMarketFeatures) $activeCards++;
            if ($showInvoiceFeatures ?? false) $activeCards++;
            if ($showOrderFeatures ?? false) $activeCards++;

            $gridColsClass = match(true) {
                $activeCards >= 4 => 'lg:grid-cols-5',
                $activeCards === 3 => 'lg:grid-cols-3',
                default => 'lg:grid-cols-2'
            };
        @endphp
        @if($activeCards > 0)
            <div class="grid grid-cols-2 {{ $gridColsClass }} gap-3 md:gap-4">

                @if($showPaymentsCard)
                    <a href="{{ route('client.payments.index') }}"
                       class="col-span-2 md:col-span-1 group flex flex-col justify-between gap-4 md:gap-7 rounded-2xl md:rounded-3xl bg-(--portal-primary-strong) p-4 md:p-5 shadow-(--portal-shadow) transition-shadow  focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2">
                        <div class="flex items-center gap-2.5">
                    <span
                        class="grid size-9 shrink-0 place-items-center rounded-xl bg-(--portal-on-primary)/10 text-(--portal-on-primary)">
                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"
                             aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                            <span
                                class="min-w-0 text-sm font-medium leading-snug text-(--portal-on-primary)/80 transition-colors group-hover:text-(--portal-on-primary)">لیست صورت‌حساب‌ها</span>
                        </div>
                        <div class="px-2 flex flex-wrap items-end justify-between gap-x-3 gap-y-2">
                            <span class="text-2xl font-semibold  text-(--portal-on-primary) sm:text-2xl">{{ CalendarUtils::convertNumbers(number_format($unpaidInvoicesSum ?? 0)) }} <span
                                    class="text-sm font-normal text-(--portal-on-primary)/75">ریال</span></span>
                            <span
                                class="whitespace-nowrap text-[10px] md:text-[11px] font-medium text-red-100 dark:text-rose-900">پرداخت نشده</span>
                        </div>
                    </a>
                @endif

                @if($showBookingFeatures)
                    <a href="{{ route('client.appointments.index') }}"
                       class="group flex flex-col justify-between rounded-2xl md:rounded-3xl bg-white dark:bg-gray-900 p-3 md:p-4 shadow-(--portal-shadow) transition-shadow  focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 gap-4 md:gap-7">
                        <div class="flex items-center gap-2 md:gap-2.5">
                    <span
                        class="grid size-7 md:size-9 shrink-0 place-items-center rounded-xl bg-(--portal-tint) text-(--portal-tint-ink)">
                        <svg class="size-3.5 md:size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round"
                                                                       d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                            <span
                                class="min-w-0 text-[13px] font-medium leading-snug transition-colors text-gray-600 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-gray-100">نوبت های من</span>
                        </div>
                        <div class="px-2 flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <span
                                class="text-2xl font-semibold  text-gray-900 dark:text-gray-100">{{ CalendarUtils::convertNumbers($activeAppointmentsCount ?? 0) }}</span>
                            <span
                                class="whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] md:text-[11px] font-normal bg-emerald-100 text-emerald-700">فعال و در انتظار</span>
                        </div>
                    </a>
                @endif

                @if($showOrderFeatures ?? false)
                    <a href="{{ route('client.orders.index') }}"
                       class="group flex flex-col justify-between rounded-2xl md:rounded-3xl bg-white dark:bg-gray-900 p-3 md:p-4 shadow-(--portal-shadow) transition-shadow  focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 gap-4 md:gap-7">
                        <div class="flex items-center gap-2 md:gap-2.5">
                    <span
                        class="grid size-7 md:size-9 shrink-0 place-items-center rounded-xl bg-(--portal-tint) text-(--portal-tint-ink)">
                        <svg class="size-3.5 md:size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round"
                                                                       d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                    </span>
                            <span
                                class="min-w-0 text-[13px] font-medium leading-snug transition-colors text-gray-600 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-gray-100">سفارش‌های من</span>
                        </div>
                        <div class="px-2 flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <span
                                class="text-2xl font-semibold  text-gray-900 dark:text-gray-100">{{ CalendarUtils::convertNumbers($activeOrdersCount ?? 0) }}</span>
                            <span
                                class="whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] md:text-[11px] font-normal bg-emerald-100 text-emerald-700">فعال</span>
                        </div>
                    </a>
                @endif

                @if($showInvoiceFeatures ?? false)
                    <a href="{{ route('client.invoices.index') }}"
                       class="group flex flex-col justify-between rounded-2xl md:rounded-3xl bg-white dark:bg-gray-900 p-3 md:p-4 shadow-(--portal-shadow) transition-shadow  focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 gap-4 md:gap-7">
                        <div class="flex items-center gap-2 md:gap-2.5">
                    <span
                        class="grid size-7 md:size-9 shrink-0 place-items-center rounded-xl bg-(--portal-tint) text-(--portal-tint-ink)">
                        <svg class="size-3.5 md:size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round"
                                                                       d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                            <span
                                class="min-w-0 text-[13px] font-medium leading-snug transition-colors text-gray-600 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-gray-100">فاکتورهای من</span>
                        </div>
                        <div class="px-2 flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <span
                                class="text-2xl font-semibold  text-gray-900 dark:text-gray-100">{{ CalendarUtils::convertNumbers($unpaidInvoicesCount ?? 0) }}</span>
                            <span
                                class="whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] md:text-[11px] font-normal bg-red-100 text-red-700">پرداخت نشده</span>
                        </div>
                    </a>
                @endif

                @if($showMarketFeatures)
                    <a href="{{ Route::has('client.market.orders.index') ? route('client.market.orders.index') : '#' }}"
                       class="group flex flex-col justify-between rounded-2xl md:rounded-3xl bg-white dark:bg-gray-900 p-3 md:p-4 shadow-(--portal-shadow) transition-shadow  focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 gap-4 md:gap-7">
                        <div class="flex items-center gap-2 md:gap-2.5">
                    <span
                        class="grid size-7 md:size-9 shrink-0 place-items-center rounded-xl bg-(--portal-tint) text-(--portal-tint-ink)">
                        <svg class="size-3.5 md:size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round"
                                                                       d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/></svg>
                    </span>
                            <span
                                class="min-w-0 text-[13px] font-medium leading-snug transition-colors text-gray-600 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-gray-100">سفارشات فروشگاه</span>
                        </div>
                        <div class="px-2 flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <span
                                class="text-2xl font-semibold  text-gray-900 dark:text-gray-100">{{ $activeMarketOrdersCount ?? 0 }}</span>
                            <span
                                class="whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] md:text-[11px] font-normal bg-blue-100 text-blue-700">در حال پردازش</span>
                        </div>
                    </a>
                @endif

            </div>
        @endif
        <div class="columns-1 gap-6 md:columns-2 2xl:columns-3">
            @if(($showPaymentsCard ?? true) && isset($recentPayments) && $recentPayments->isNotEmpty())
                <section
                    class="mb-6 break-inside-avoid rounded-3xl md:rounded-(--portal-radius) bg-white dark:bg-gray-900 p-4 shadow-(--portal-shadow) md:p-5 lg:p-6">
                    @include('themes.client-portal.partials.card-header', [
                        'title' => 'لیست صورتحساب‌ها', 'more' => route('client.payments.index'),
                    ])
                    <div class="text-sm">
                        <div role="list" class="[&>*:nth-child(n+4)]:hidden">
                            @foreach($recentPayments as $payment)
                                @continue(in_array($payment->status, ['CANCELED', 'CANCELLED'], true))
                                @php
                                    $payStatusTone = match($payment->status) {
                                        'PAID' => 'success',
                                        'PENDING' => 'pending',
                                        'FAILED' => 'danger',
                                        'REFUNDED' => 'refund',
                                        default => 'neutral'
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
                                @endphp
                                <div role="listitem"
                                     class="flex cursor-pointer items-center gap-3 rounded-2xl px-3 py-3 transition-colors hover:bg-gray-50 dark:hover:bg-white/5"
                                     onclick="window.location.href='{{ route('client.payments.show', ['type' => $payment->type, 'id' => $payment->id]) }}'">
                                    <div class="min-w-0 flex-1">
                                        <div
                                            class="truncate font-medium text-gray-900 dark:text-gray-100">{{ $payment->type_label }}</div>
                                        <div
                                            class="mt-2 flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400">
                                            <x-portal.status-icon :tone="$payStatusTone" size="xs"/>
                                            {{ $payStatusLabel }}
                                            · {{ $payment->date ? CalendarUtils::convertNumbers(jdate($payment->date)->format('Y/m/d')) : '---' }}
                                        </div>
                                    </div>
                                    <div
                                        class="shrink-0 whitespace-nowrap font-semibold text-gray-900 dark:text-gray-100">
                                        {{ CalendarUtils::convertNumbers(number_format($payment->amount_display)) }}
                                        <span
                                            class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ $payment->currency_label }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div
                            class="mx-3 mt-2 flex items-end justify-between gap-3 border-t border-dashed border-gray-200 dark:border-gray-700 pt-4 pb-2">
                            <span class="text-sm text-gray-500 dark:text-gray-400">پرداخت نشده</span>
                            <span class="text-xl md:text-2xl font-bold  text-gray-950 dark:text-gray-100">{{ CalendarUtils::convertNumbers(number_format($unpaidInvoicesSum ?? 0)) }}
                                <span class="text-xs font-normal text-gray-500 dark:text-gray-400">ریال</span></span>
                        </div>
                    </div>
                    <a href="{{ route('client.payments.index') }}"
                       class="mt-4 flex w-full items-center justify-center gap-2 rounded-full bg-(--portal-primary) px-5 py-3 text-xs md:text-sm font-bold text-(--portal-on-primary) transition-colors hover:bg-(--portal-primary-strong) focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2">
                        مشاهده صورت‌حساب‌ها
                    </a>
                </section>
            @endif

            @if(($showInvoiceFeatures ?? false) && isset($recentInvoices) && $recentInvoices->isNotEmpty())
                <section
                    class="mb-6 break-inside-avoid rounded-3xl md:rounded-(--portal-radius) bg-white dark:bg-gray-900 p-4 shadow-(--portal-shadow) md:p-5 lg:p-6">
                    @include('themes.client-portal.partials.card-header', [
                        'title' => 'آخرین فاکتورها', 'more' => route('client.invoices.index'),
                    ])
                    <ul class="text-sm">
                        @foreach($recentInvoices->take(3) as $invoice)
                            @php
                                $invStatus = $invoice->status?->name ?? 'نامشخص';
                                $invTone = match(true) {
                                    str_contains($invStatus, 'پرداخت شده') => 'success',
                                    str_contains($invStatus, 'انتظار') => 'payment',
                                    str_contains($invStatus, 'معوقه') => 'danger',
                                    default => 'neutral',
                                };
                            @endphp
                            <li>
                                <a href="{{ route('client.invoices.show', $invoice->id) }}"
                                   class="flex h-11 items-center gap-2.5 rounded-2xl px-3 transition-colors hover:bg-gray-50 dark:hover:bg-white/5 focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
                                    <x-portal.status-icon :tone="$invTone" :label="$invStatus" size="icon"/>
                                    <span class="min-w-0 flex-1 truncate font-medium text-gray-900 dark:text-gray-100">#{{ CalendarUtils::convertNumbers($invoice->invoice_number) }}
                                        <span
                                            class="ms-1 text-xs font-normal text-gray-500 dark:text-gray-400">{{ $invoice->created_at ? CalendarUtils::convertNumbers(jdate($invoice->created_at)->format('Y/m/d')) : '' }}</span></span>
                                    <span
                                        class="shrink-0 whitespace-nowrap font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ CalendarUtils::convertNumbers(number_format($invoice->total)) }}
                                        <span
                                            class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ $invoice->currency_label ?? 'ریال' }}</span></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if(($showBookingFeatures ?? false) && isset($recentAppointments) && $recentAppointments->isNotEmpty())
                <section
                    class="mb-6 break-inside-avoid rounded-3xl md:rounded-(--portal-radius) bg-white dark:bg-gray-900 p-4 shadow-(--portal-shadow) md:p-5 lg:p-6">
                    @include('themes.client-portal.partials.card-header', [
                        'title' => 'آخرین نوبت های شما', 'more' => route('client.appointments.index'),
                    ])
                    <div role="list" class="space-y-1 text-sm [&>*:nth-child(n+4)]:hidden">
                        @foreach($recentAppointments as $appointment)
                            @php
                                $tz = config('booking.timezones.display_default', 'Asia/Tehran');
                                $startLocal = $appointment->start_at_utc?->copy()->timezone($tz);

                                $appStatusTone = match($appointment->status) {
                                    'CONFIRMED' => 'success',
                                    'PENDING' => 'pending',
                                    'PENDING_PAYMENT' => 'payment',
                                    'CANCELED_BY_CLIENT', 'CANCELED_BY_ADMIN' => 'canceled',
                                    'DONE' => 'done',
                                    default => 'neutral'
                                };

                                $appStatusLabel = match($appointment->status) {
                                    'CONFIRMED' => 'تایید شده',
                                    'PENDING' => 'در انتظار بررسی',
                                    'PENDING_PAYMENT' => 'در انتظار پرداخت',
                                    'CANCELED_BY_CLIENT' => 'لغو توسط شما',
                                    'CANCELED_BY_ADMIN' => 'لغو توسط سیستم',
                                    'DONE' => 'انجام شده',
                                    'RESCHEDULED' => 'تغییر زمان',
                                    'NO_SHOW' => 'عدم حضور',
                                    'DRAFT' => 'پیش‌نویس',
                                    default => $appointment->status
                                };
                            @endphp
                            <div role="listitem"
                                 class="flex cursor-pointer mb-3 md:mb-0 items-center gap-3 rounded-2xl md:p-2 md:pl-5 transition-colors hover:bg-gray-50 dark:hover:bg-white/5"
                                 onclick="window.location.href='{{ route('client.appointments.show', $appointment->id) }}'">
                                <div @class(['grid size-13 md:size-14 shrink-0 place-content-center rounded-xl md:rounded-2xl text-center',
                                             $loop->first ? 'bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-(--portal-tint) text-(--portal-tint-ink)'])>
                                    @if($startLocal)
                                        <span
                                            class="text-lg font-bold leading-none">{{ CalendarUtils::convertNumbers(jdate($startLocal)->format('d')) }}</span>
                                        <span
                                            class="mt-1 text-xs leading-none">{{ jdate($startLocal)->format('F') }}</span>
                                    @else
                                        <span class="text-sm">---</span>
                                    @endif
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="truncate font-medium text-gray-900 dark:text-gray-100">{{ $appointment->service->name ?? '---' }}</div>
                                    <div class="mt-2 md:mt-0.5 truncate text-xs text-gray-500 dark:text-gray-400">
                                        {{ $appointment->provider->full_name ?? $appointment->provider->name ?? '---' }}
                                        · {{ $startLocal ? CalendarUtils::convertNumbers($startLocal->format('H:i')) : '---' }}
                                    </div>
                                </div>
                                <span
                                    class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap text-xs text-gray-600 dark:text-gray-300"><x-portal.status-icon
                                        :tone="$appStatusTone" size="xs"/>{{ $appStatusLabel }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if(($showOrderFeatures ?? false) && isset($recentOrders) && $recentOrders->isNotEmpty())
                <section
                    class="mb-6 break-inside-avoid rounded-3xl md:rounded-(--portal-radius) bg-white dark:bg-gray-900 p-4 shadow-(--portal-shadow) md:p-5 lg:p-6">
                    @include('themes.client-portal.partials.card-header', [
                        'title' => 'آخرین سفارش‌های خدمات شما', 'more' => route('client.orders.index'),
                    ])
                    <div role="list" class="space-y-2.5 text-sm [&>*:nth-child(n+3)]:hidden">
                        @foreach($recentOrders as $order)
                            @php
                                $ordStatusName = $order->status?->name ?? 'نامشخص';
                                $isActive = str_contains($ordStatusName, 'فعال') && !str_contains($ordStatusName, 'غیر');
                                $isPending = str_contains($ordStatusName, 'انتظار') || str_contains($ordStatusName, 'بررسی');
                                $isCanceled = str_contains($ordStatusName, 'لغو') || str_contains($ordStatusName, 'غیر فعال');

                                $ordStatusTone = match(true) {
                                    $isActive => 'success',
                                    $isPending => 'pending',
                                    $isCanceled => 'canceled',
                                    default => 'neutral'
                                };
                            @endphp
                            <div role="listitem"
                                 class="flex cursor-pointer items-center gap-3 rounded-[20px] bg-gray-50 dark:bg-gray-800 p-3 pl-5 transition-colors hover:bg-gray-100 dark:hover:bg-gray-800"
                                 onclick="window.location.href='{{ route('client.orders.show', $order->id) }}'">
                                <span
                                    class="grid size-10 shrink-0 place-items-center rounded-full bg-white dark:bg-gray-900 text-(--portal-primary)">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2" aria-hidden="true"><path stroke-linecap="round"
                                                                                   stroke-linejoin="round"
                                                                                   d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div
                                        class="truncate font-medium text-gray-900 dark:text-gray-100">{{ OrderDisplayHelper::getTitle($order) }}</div>
                                    <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                        #{{ CalendarUtils::convertNumbers($order->order_number) }}
                                        · {{ $order->created_at ? CalendarUtils::convertNumbers(jdate($order->created_at)->format('Y/m/d')) : '---' }}</div>
                                </div>
                                <span
                                    class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap text-xs text-gray-600 dark:text-gray-300"><x-portal.status-icon
                                        :tone="$ordStatusTone" size="xs"/>{{ $ordStatusName }}</span>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($showMarketFeatures && isset($recentMarketOrders) && $recentMarketOrders->isNotEmpty())
                <section
                    class="mb-6 break-inside-avoid rounded-3xl md:rounded-(--portal-radius) bg-white dark:bg-gray-900 p-4 shadow-(--portal-shadow) md:p-5 lg:p-6">
                    @include('themes.client-portal.partials.card-header', [
                        'title' => 'آخرین سفارشات فروشگاه', 'more' => Route::has('client.market.orders.index') ? route('client.market.orders.index') : '#',

                    ])
                    <div role="list" class="space-y-1 text-sm [&>*:nth-child(n+3)]:hidden">
                        @foreach($recentMarketOrders as $order)
                            @php
                                $delStatusMap = [
                                    'pending' => ['icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'label' => 'در انتظار تایید', 'class' => 'text-amber-700'],
                                    'processing' => ['icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'label' => 'در حال پردازش', 'class' => 'text-blue-700'],
                                    'shipped' => ['icon' => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0', 'label' => 'ارسال شده', 'class' => 'text-indigo-700'],
                                    'delivered' => ['icon' => 'M5 13l4 4L19 7', 'label' => 'تحویل داده شده', 'class' => 'text-emerald-700'],
                                    'canceled' => ['icon' => 'M6 18L18 6M6 6l12 12', 'label' => 'لغو شده', 'class' => 'text-rose-700'],
                                ];
                                $ds = $delStatusMap[strtolower($order->delivery_status)] ?? ['icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'label' => $order->delivery_status ?: 'نامشخص', 'class' => 'text-gray-700 dark:text-gray-300'];
                            @endphp
                            <div role="listitem"
                                 class="flex cursor-pointer items-center gap-3 rounded-2xl p-2 pl-3 transition-colors hover:bg-gray-50 dark:hover:bg-white/5"
                                 onclick="window.location.href='{{ Route::has('client.market.orders.show') ? route('client.market.orders.show', $order->id) : '#' }}'">
                                <span
                                    class="grid size-10 shrink-0 place-items-center rounded-full bg-amber-100 {{ $ds['class'] }}">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2" aria-hidden="true"><path stroke-linecap="round"
                                                                                   stroke-linejoin="round"
                                                                                   d="{{ $ds['icon'] }}"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="font-medium text-gray-900 dark:text-gray-100">
                                        #{{ CalendarUtils::convertNumbers($order->tracking_code ?? $order->id) }}</div>
                                    <div
                                        class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">{{ $order->created_at ? CalendarUtils::convertNumbers(jdate($order->created_at)->format('Y/m/d')) : '---' }}</div>
                                </div>
                                <div class="shrink-0 text-end">
                                    <div
                                        class="whitespace-nowrap font-bold text-gray-900 dark:text-gray-100">{{ CalendarUtils::convertNumbers(number_format($order->grand_total ?? 0)) }}
                                        <span
                                            class="text-xs font-normal text-gray-600 dark:text-gray-300">{{ $order->currency_label ?? 'ریال' }}</span>
                                    </div>
                                    <div
                                        class="mt-0.5 text-xs font-semibold {{ $ds['class'] }}">{{ $ds['label'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

        </div>

    </div>
@endsection
