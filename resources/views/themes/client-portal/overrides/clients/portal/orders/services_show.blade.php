@extends('clients::layouts.client')

@php
    $title = 'جزئیات سفارش #' . \Morilog\Jalali\CalendarUtils::convertNumbers($order->order_number);

    $statusName = $order->status?->name ?? 'نامشخص';
    $isActive = str_contains($statusName, 'فعال') && !str_contains($statusName, 'غیر');
    $isPending = str_contains($statusName, 'انتظار') || str_contains($statusName, 'بررسی');
    $isCanceled = str_contains($statusName, 'لغو') || str_contains($statusName, 'غیر فعال');


    $cycleLabel = match($order->billing_cycle) {
        'monthly' => 'ماهانه',
        'quarterly' => '۳ ماهه',
        'semi_annual', 'semi-annual' => '۶ ماهه',
        'annual' => 'سالانه',
        'biennial' => '۲ ساله',
        'triennial' => '۳ ساله',
        'one_time', 'onetime' => 'یکباره',
        default => $order->billing_cycle ?: 'یکباره'
    };

    $orderTotal = $order->total_amount ?: $order->first_payment_amount ?: 0;

    $relatedInvoices = $order->related_invoices;
    $primaryInvoice = $order->invoice ?? $relatedInvoices->first();

    // Extract custom fields from the order's primary invoice item
    $displayCustomFields = [];
    $packageTitle = null;
    $invoiceItem = null;

    if ($primaryInvoice) {
        if ($order->service_id) {
            $invoiceItem = $primaryInvoice->items->where('service_id', $order->service_id)->first();
        } else {
            $invoiceItem = $primaryInvoice->items->where('custom_service_name', $order->notes)->first()
                ?? $primaryInvoice->items->where('description', $order->notes)->first()
                ?? $primaryInvoice->items->first(fn($it) => empty($it->service_id));
        }
    }

    $orderServiceTitle = \Modules\Clients\App\Support\OrderDisplayHelper::getTitle($order);
    if ($orderServiceTitle === 'سفارش خدمات' && $invoiceItem) {
        $orderServiceTitle = $invoiceItem->custom_service_name ?: ($invoiceItem->description ?: 'سفارش خدمات');
    }

    if ($invoiceItem) {
        $packageTitle = $invoiceItem->meta['_packageTitle'] ?? null;
        if (!empty($invoiceItem->meta['custom_fields']) && $order->service) {
            $customFieldsData = $invoiceItem->meta['custom_fields'];
            $customFieldsPrices = $invoiceItem->meta['custom_fields_prices'] ?? [];
            $basePrice = $invoiceItem->unit_price ?? 0;
            $serviceCustomFields = $order->service->customFields->keyBy('id');

            foreach ($customFieldsData as $fieldId => $value) {
                $field = $serviceCustomFields->get($fieldId);
                if ($field) {
                    $displayValue = $value;
                    if ($field->type === 'checkbox') {
                        $displayValue = in_array($value, [true, '1', 1], true) ? 'بله' : 'خیر';
                    } elseif ($field->type === 'multiselect' && is_array($value)) {
                        $displayValue = implode('، ', $value);
                    } elseif (is_array($value)) {
                        $displayValue = implode('، ', $value);
                    }

                    if ($displayValue !== '' && $displayValue !== null && $displayValue !== 'خیر') {
                        $price = 0;
                        $hasPricing = $field->has_pricing ?? false;
                        if ($hasPricing) {
                            if ($field->type === 'multiselect' && is_array($value)) {
                                $totalPrice = 0;
                                foreach ($value as $opt) {
                                    $optPrice = is_array($customFieldsPrices[$fieldId] ?? null)
                                        ? ($customFieldsPrices[$fieldId][$opt] ?? null)
                                        : null;
                                    if ($optPrice === null) {
                                        $optPrice = $field->getOptionPrice($opt, $basePrice);
                                    }
                                    $totalPrice += (float)$optPrice;
                                }
                                $price = $totalPrice;
                            } else {
                                if (isset($customFieldsPrices[$fieldId]) && !is_array($customFieldsPrices[$fieldId])) {
                                    $price = (float)$customFieldsPrices[$fieldId];
                                } else {
                                    if (in_array($field->type, ['select', 'radio'])) {
                                        $price = $field->getOptionPrice($displayValue, $basePrice);
                                    } else {
                                        $price = $field->pricing_type === 'percentage'
                                            ? $basePrice * ((float)($field->pricing_amount ?? 0) / 100)
                                            : (float)($field->pricing_amount ?? 0);
                                    }
                                }
                            }
                        }

                        $displayCustomFields[] = [
                            'label' => $field->label,
                            'value' => $displayValue,
                            'has_pricing' => $hasPricing,
                            'price' => $price,
                        ];
                    }
                }
            }
        }
    }

    // display only: status mark, renewal countdown, pending invoice (moved up from the invoices block)
    $statusTone = match(true) {
        $isActive => 'success',
        $isPending => 'pending',
        $isCanceled => 'canceled',
        default => 'neutral',
    };
    $statusText = match($statusTone) {
        'success' => 'text-emerald-700', 'pending' => 'text-amber-700', 'canceled' => 'text-rose-700', default => 'text-gray-600',
    };
    $renewalDate = $order->effective_renewal_date ? \Carbon\Carbon::parse($order->effective_renewal_date)->startOfDay() : null;
    $daysLeft = $renewalDate ? (int) now()->startOfDay()->diffInDays($renewalDate, false) : null;
    $currencyLabel = $order->currency_label ?? 'ریال';
    $pendingInvoice = $relatedInvoices->first(fn($i) => str_contains($i->status?->name ?? '', 'انتظار') || str_contains($i->status?->name ?? '', 'معوقه'));
    $payIcon = 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z';
    $serviceDesc = optional($order->service)->description ?: ($invoiceItem?->description && $invoiceItem->description !== $orderServiceTitle ? $invoiceItem->description : null);
    // display only (hero): which state, the badge, what is owed, how far into the billing cycle, the meta line
    $fa = fn ($v) => \Morilog\Jalali\CalendarUtils::convertNumbers($v);
    $money = fn ($v) => $fa(number_format($v));
    $heroState = $pendingInvoice ? 'pending' : ($isActive ? 'active' : 'other');
    [$heroTone, $heroLabel] = match($heroState) {
        'pending' => ['payment', 'در انتظار پرداخت'],
        'active' => ['success', $statusName],
        default => [$statusTone, $statusName],
    };
    $pendingRemaining = $pendingInvoice ? max(0, $pendingInvoice->total - $pendingInvoice->paid_amount) : 0;
    $pendingCurrency = $pendingInvoice?->currency_label ?? $currencyLabel;
    $pendingIsRenewal = $pendingInvoice && !empty($pendingInvoice->meta['source_order_id']) && $pendingInvoice->id != $order->invoice_id;
    $pendingOverdue = $pendingInvoice && str_contains($pendingInvoice->status?->name ?? '', 'معوقه');
    $renews = $heroState === 'active' && $renewalDate && $order->billing_cycle !== 'one_time';
    $cycleMonths = match($order->billing_cycle) {
        'monthly' => 1, 'quarterly' => 3, 'semi_annual', 'semi-annual' => 6, 'annual' => 12, 'biennial' => 24, 'triennial' => 36, default => null,
    };
    $cyclePercent = null;
    if ($renewalDate && $cycleMonths) {
        $cycleStart = $renewalDate->copy()->subMonths($cycleMonths);
        $cycleDays = max(1, $cycleStart->diffInDays($renewalDate));
        $cyclePercent = (int) round(min(100, max(0, $cycleStart->diffInDays(now()->startOfDay(), false) / $cycleDays * 100)));
    }
    [$heroAmountLabel, $heroAmount, $heroCurrency] = match(true) {
        $heroState === 'pending' => ['مبلغ قابل پرداخت', $money($pendingRemaining), $pendingCurrency],
        $renews => ['تمدید بعدی', $fa(jdate($renewalDate)->format('j F Y')), null], // shown at amount-size="date"
        default => ['مبلغ سفارش', $money($orderTotal), $currencyLabel],
    };
    $metaParts = array_values(array_filter([
        $packageTitle,
        optional(optional($order->service)->category)->name ?: ($order->service_id ? 'عمومی' : 'ردیف دستی (سفارشی)'),
        $cycleLabel,
        $order->issue_date ? 'ثبت ' . $fa(jdate($order->issue_date)->format('Y/m/d')) : null,
    ]));
    $orderNumber = '#' . str_replace('-', "\u{2011}", $fa($order->order_number)); // non-breaking hyphens keep it on one line
    $orderSteps = ['ثبت سفارش', 'پرداخت فاکتور', 'فعال‌سازی']; // pending: the client is on step 2
@endphp


@section('content')
    <x-portal.page-header title="جزئیات سفارش" :back="route('client.orders.index')" dark />
    <div class="w-full space-y-4 lg:space-y-6">

        @if(session('success'))
            <x-portal.alert tone="success" :title="session('success')" />
        @endif
        @if(session('error'))
            <x-portal.alert tone="danger" :title="session('error')" role="alert" />
        @endif

        {{-- Hero (shared detail-hero): pending = what to pay; active = when it renews. The footer row holds the long items: steps, the cycle bar, the inactive note --}}
        <x-portal.detail-hero id="order-title" :title="$orderServiceTitle" :tone="$heroTone" :status="$heroLabel" :amount-label="$heroAmountLabel" :amount="$heroAmount" :currency="$heroCurrency" :amount-size="$renews ? 'date' : 'lg'" :phone-end="$renews">
            <x-slot:meta>
                <span class="flex basis-full items-center gap-1.5">
                    <span class="sr-only">شماره سفارش</span>
                    <span dir="ltr" class="font-medium text-gray-900 tabular-nums dark:text-gray-100">{{ $orderNumber }}</span>
                    <x-portal.copy :text="$order->order_number" label="کپی شماره سفارش" />
                </span>
{{--                @foreach($metaParts as $part)--}}
{{--                    @if(!$loop->first)<span aria-hidden="true">·</span>@endif--}}
{{--                    <span>{{ $part }}</span>--}}
{{--                @endforeach--}}
            </x-slot:meta>
            @if($heroState === 'pending')
                <x-slot:action>
                    <x-portal.button block :icon="$payIcon" :href="route('client.invoices.show', $pendingInvoice->id)">پرداخت فاکتور</x-portal.button>
                </x-slot:action>
                <x-slot:footer>
                    {{-- order steps: circles with labels from md, a 3-part bar with one line on phones --}}
                    <x-portal.stepper x-data class="hidden md:block" :items="json_encode($orderSteps, JSON_UNESCAPED_UNICODE)" current="1" labeled />
                    <div class="md:hidden">
                        <div class="flex gap-1" aria-hidden="true">
                            @foreach($orderSteps as $i => $step)
                                <span @class(['h-1.5 flex-1 rounded-full', 'bg-(--portal-primary)' => $i <= 1, 'bg-gray-200 dark:bg-gray-800' => $i > 1])></span>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-gray-600 dark:text-gray-300">مرحله ۲ از ۳ · <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $orderSteps[1] }}</span></p>
                    </div>
                </x-slot:footer>
            @elseif($renews && $cyclePercent !== null)
                <x-slot:footer>
                    <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $cyclePercent }}" aria-label="پیشرفت دوره فعلی">
                        <div @class(['h-full rounded-full', 'bg-(--portal-primary)' => $daysLeft > 30, 'bg-amber-500' => $daysLeft >= 0 && $daysLeft <= 30, 'bg-rose-500' => $daysLeft < 0]) style="width: {{ $cyclePercent }}%"></div>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-3 text-xs tabular-nums">
                        <span @class(['font-medium', 'text-gray-900 dark:text-gray-100' => $daysLeft > 30, 'text-rose-700 dark:text-rose-400' => $daysLeft < 0, 'text-amber-800 dark:text-amber-300' => $daysLeft >= 0 && $daysLeft <= 30])>{{ $daysLeft < 0 ? $fa(abs($daysLeft)) . ' روز گذشته' : $fa($daysLeft) . ' روز مانده' }}</span>
                        <span class="text-gray-600 dark:text-gray-300">{{ $fa(jdate($renewalDate)->format('Y/m/d')) }}</span>
                    </div>
                </x-slot:footer>
            @elseif($isCanceled)
                <x-slot:footer>
                    {{-- placeholder text, waiting for the final wording --}}
                    <p class="rounded-2xl bg-gray-100 px-4 py-3 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">این سفارش غیرفعال است.</p>
                </x-slot:footer>
            @endif
        </x-portal.detail-hero>

        <div class="space-y-4 lg:grid lg:grid-cols-3 lg:items-start lg:gap-6 lg:space-y-0">

                @if($relatedInvoices->isNotEmpty())
                    <x-portal.section title="صورت‌حساب‌های این سفارش" :count="$fa($relatedInvoices->count())" class="p-4">
                        <ul class="space-y-2">
                            @foreach($relatedInvoices as $relInv)
                                @php
                                    $rStatusName = $relInv->status?->name ?? 'نامشخص';
                                    $rIsPaid = str_contains($rStatusName, 'پرداخت شده');
                                    $rIsPending = str_contains($rStatusName, 'انتظار') || str_contains($rStatusName, 'معوقه');
                                    $rIsCanceled = str_contains($rStatusName, 'لغو') || str_contains($rStatusName, 'ادغام');
                                    $rTone = match(true) {
                                        $rIsPaid => 'success',
                                        str_contains($rStatusName, 'معوقه') => 'danger',
                                        $rIsPending => 'payment',
                                        str_contains($rStatusName, 'ادغام') => 'refund',
                                        $rIsCanceled => 'canceled',
                                        default => 'neutral',
                                    };
                                    $isPrimary = $relInv->id == $order->invoice_id;
                                    $isRenewal = !empty($relInv->meta['source_order_id']) && $relInv->id != $order->invoice_id;
                                @endphp
                                <li>
                                    <a href="{{ route('client.invoices.show', $relInv->id) }}" class="flex items-center gap-3 rounded-2xl bg-gray-50 p-3 transition-colors hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:hover:bg-white/10">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5 text-sm font-medium text-gray-900 dark:text-gray-100">
                                                <span dir="ltr">#{{ $fa($relInv->invoice_number ?: $relInv->proforma_invoice_number) }}</span>
                                                @if($isRenewal)
                                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-normal text-indigo-700">تمدید دوره‌ای</span>
                                                @elseif($isPrimary)
                                                    <span class="rounded-full bg-gray-200 px-2 py-0.5 text-xs font-normal text-gray-700 dark:bg-gray-700 dark:text-gray-200">فاکتور اولیه</span>
                                                @endif
                                            </div>
                                            <div class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                                                <span>{{ $money($relInv->total) }} {{ $relInv->currency_label ?? 'ریال' }}</span>
                                                @if($relInv->issue_date)<span> · {{ $fa(jdate($relInv->issue_date)->format('Y/m/d')) }}</span>@endif
                                            </div>
                                        </div>
                                        <x-portal.status-icon :tone="$rTone" :label="$rStatusName" size="badge" />
                                        <svg class="size-4 shrink-0 text-gray-400 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </x-portal.section>
                @endif

                <x-portal.section title="مشخصات و شرایط سرویس" class="p-4">
                    <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                        <x-portal.fact label="عنوان کامل سرویس">{{ $orderServiceTitle }}@if($packageTitle) · {{ $packageTitle }}@endif</x-portal.fact>
                        <x-portal.fact label="دسته‌بندی خدمت">{{ optional(optional($order->service)->category)->name ?: ($order->service_id ? 'عمومی' : 'ردیف دستی (سفارشی)') }}</x-portal.fact>
                        <x-portal.fact label="تاریخ صدور">{{ $order->issue_date ? $fa(jdate($order->issue_date)->format('Y/m/d')) : '---' }}</x-portal.fact>
                        <x-portal.fact label="دوره صورت‌حساب">{{ $cycleLabel }}</x-portal.fact>
                        <x-portal.fact label="هزینه سفارش">{{ $money($orderTotal) }} {{ $currencyLabel }}</x-portal.fact>
                        <x-portal.fact label="هزینه تمدید در دوره‌های بعد">
                            @if($order->billing_cycle === 'one_time')
                                فاقد تمدید (سفارش یکباره)
                            @else
                                {{ $money($order->calculated_renewal_price) }} {{ $currencyLabel }}
                            @endif
                        </x-portal.fact>
                    </dl>
                </x-portal.section>

                @if(!empty($displayCustomFields))
                    <x-portal.section class="p-4" title="مشخصات و گزینه‌های انتخابی سفارش" :count="\Morilog\Jalali\CalendarUtils::convertNumbers(count($displayCustomFields))" collapsible class="p-4">
                        <ul class="grid gap-2 sm:grid-cols-2">
                            @foreach($displayCustomFields as $cf)
                                <li class="flex items-center justify-between gap-3 rounded-2xl bg-gray-50 p-3 text-sm dark:bg-gray-800">
                                    <span class="text-gray-600 dark:text-gray-300">{{ $cf['label'] }}</span>
                                    <span class="flex items-center gap-2 font-medium text-gray-900 dark:text-gray-100">
                                        <span>{{ $cf['value'] }}</span>
                                        @if($cf['has_pricing'] && $cf['price'] > 0)
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-normal text-indigo-700">+{{ \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($cf['price'])) }}</span>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </x-portal.section>
                @endif

                @if($serviceDesc || ($order->notes && $order->notes !== $orderServiceTitle))
                    <x-portal.section title="توضیحات و یادداشت‌ها" collapsible class="p-4">
                        <div class="space-y-4">
                            @if($serviceDesc)
                                <div>
                                    <p class="mb-2 text-xs text-gray-600 dark:text-gray-300">توضیحات و ویژگی‌های سرویس</p>
                                    <div class="rounded-2xl bg-gray-50 p-4 text-sm leading-relaxed text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                        {!! nl2br(e($serviceDesc)) !!}
                                    </div>
                                </div>
                            @endif

                            @if($order->notes && $order->notes !== $orderServiceTitle)
                                <div>
                                    <p class="mb-2 text-xs text-gray-600 dark:text-gray-300">یادداشت‌های اختصاصی سفارش</p>
                                    <div class="rounded-2xl bg-amber-50 p-4 text-sm leading-relaxed text-amber-900 dark:text-amber-200">
                                        {!! nl2br(e($order->notes)) !!}
                                    </div>
                                </div>
                            @endif
                        </div>
                    </x-portal.section>
                @endif

            <x-portal.section title="اطلاعات سفارش‌دهنده" collapsible :open="false" :phone-open="false" class="p-4">
                <x-slot:summary>{{ $order->client_name ?: optional($order->customer)->full_name ?: '---' }}</x-slot:summary>
                <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                        <x-portal.fact label="نام و نام خانوادگی">{{ $order->client_name ?: optional($order->customer)->full_name ?: '---' }}</x-portal.fact>
                        <x-portal.fact label="شماره تماس" ltr>{{ \Morilog\Jalali\CalendarUtils::convertNumbers($order->client_phone ?: optional($order->customer)->phone ?: optional($order->customer)->mobile ?: '---') }}</x-portal.fact>
                        @if($order->client_email || optional($order->customer)->email)
                            <x-portal.fact label="ایمیل" ltr>{{ $order->client_email ?: optional($order->customer)->email }}</x-portal.fact>
                        @endif
                    </dl>
            </x-portal.section>
        </div>

        {{-- phones: pay in the shared sticky bar (pending only) --}}
        @if($heroState === 'pending')
            <x-portal.action-bar>
                <x-portal.button size="lg" class="flex-1" :icon="$payIcon" :href="route('client.invoices.show', $pendingInvoice->id)">
                    پرداخت فاکتور · {{ $money($pendingRemaining) }} <span class="text-xs font-normal opacity-70">{{ $pendingCurrency }}</span>
                </x-portal.button>
            </x-portal.action-bar>
        @endif
    </div>
@endsection
