@php use Morilog\Jalali\CalendarUtils; @endphp
{{-- Body of a service invoice page, shared by payments/show_invoice and invoices/show (one layout, fixed once for both).
     Each page keeps its own header, x-data, pay sheet include and <script>; it passes issueDate and defines, as the payments page does:
     $invoice, $statusName, $isPaid, $isPending, $statusTone, $payStatusLabel, $paidDate, $gatewayName, $remainingBalance, $displayAmount,
     $invoiceCurrencyLabel, $paidPercent, $printIcon, $payIcon, optional $linkedOrder. Display only. --}}
    @php
        // display only: which hero to show, from data the page already has (status name, due date, paid date, payment entries)
        $fa = fn ($v) => CalendarUtils::convertNumbers($v);
        $money = fn ($v) => $fa(number_format($v));
        $payments = $invoice->payments ?? collect();
        $reviewCount = $payments->filter(fn ($p) => !in_array($p->status, ['paid', 'canceled'], true))->count();
        $isOverdue = str_contains($statusName, 'معوقه');
        $heroState = match(true) {
            $isPaid => 'paid',
            $reviewCount > 0 => 'review',
            $isPending && $remainingBalance > 0 => 'unpaid',
            default => 'other',
        };
        $heroTone = match($heroState) {
            'paid' => 'success', 'review' => 'pending', 'unpaid' => $isOverdue ? 'danger' : 'payment', default => $statusTone,
        };
        $heroTitle = 'فاکتور ' . "\u{2066}#" . $fa($invoice->invoice_number) . "\u{2069}"; // LTR isolate: keeps «#SRV-…» in order inside RTL text
        $heroLabel = $heroState === 'review' ? 'در انتظار بررسی' : $payStatusLabel;
        $heroAmount = in_array($heroState, ['review', 'unpaid'], true) ? $remainingBalance : $invoice->total;
        $canPay = $isPending && $remainingBalance > 0;
        $partlyPaid = $invoice->paid_amount > 0 && $invoice->paid_amount < $invoice->total;
        $dueText = $invoice->due_date ? $fa(jdate($invoice->due_date)->format('Y/m/d')) : 'فوری';
        $historyOnTop = $heroState === 'review';
        $qty = fn ($q) => $fa(rtrim(rtrim(number_format((float) $q, 2, '.', ''), '0'), '.'));
        $docIcon = 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z';
        $printLinks = [
            ['نسخه چاپی', route('client.invoices.print', $invoice->id)],
            ['نسخه رسمی (مالیاتی)', route('client.invoices.print', ['invoice' => $invoice->id, 'mode' => 'official'])],
            ['نسخه استاندارد', route('client.invoices.print', ['invoice' => $invoice->id, 'mode' => 'standard'])],
        ];
        $iconBtn = 'grid size-10 place-items-center rounded-full bg-gray-100 text-gray-700 transition-colors hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-white/15';
        $labelBtn = 'inline-flex h-10 w-full items-center justify-center gap-2 rounded-full bg-gray-100 px-5 text-sm font-medium text-gray-800 transition-colors hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-white/15';
    @endphp

        @if(session('success'))
            <x-portal.alert tone="success" :title="session('success')" />
        @endif
        @if(session('error'))
            <x-portal.alert tone="danger" :title="session('error')" role="alert" />
        @endif

        {{-- payments under review: say it before the hero, like the appointment page's status alert --}}
        @if($heroState === 'review')
            <x-portal.alert tone="pending" :title="$fa($reviewCount) . ' پرداخت در انتظار بررسی است'" :dismiss-key="'invoice-review-' . $invoice->id">پیش از پرداخت دوباره، منتظر تایید بمانید.</x-portal.alert>
        @endif

        {{-- Hero (shared detail-hero): one answer per state — do I have to pay, how much, until when --}}
        <x-portal.detail-hero id="invoice-title" :title="$heroTitle" :tone="$heroTone" :status="$heroLabel" :amount="$money($heroAmount)" :currency="$invoiceCurrencyLabel">
            <x-slot:meta>
                @if(in_array($heroState, ['unpaid', 'review'], true))
                    <span>مهلت پرداخت: <span @class(['font-medium', 'text-rose-700 dark:text-rose-400' => $isOverdue, 'text-gray-900 dark:text-gray-100' => !$isOverdue])>{{ $dueText }}</span></span>
                @else
                    <span>صدور {{ $fa(jdate($issueDate)->format('Y/m/d')) }}</span>
                @endif
                @if(isset($linkedOrder) && $linkedOrder)
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('client.orders.show', $linkedOrder->id) }}" title="{{ \Modules\Clients\App\Support\OrderDisplayHelper::getTitle($linkedOrder) }}"
                       class="font-medium text-gray-900 underline-offset-4 hover:underline focus-visible:rounded focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:text-gray-100">سفارش <span dir="ltr">{{ $fa($linkedOrder->order_number) }}</span> <span aria-hidden="true">←</span></a>
                @endif
            </x-slot:meta>
            <x-slot:note>
                @if($partlyPaid)
                    <div class="pt-2">
                        <div class="h-2 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-800" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $paidPercent }}" aria-label="درصد پرداخت‌شده">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $paidPercent }}%"></div>
                        </div>
                        <p class="mt-1.5">پرداخت شده {{ $money($invoice->paid_amount) }} از {{ $money($invoice->total) }} {{ $invoiceCurrencyLabel }}</p>
                    </div>
                @endif
            </x-slot:note>
            <x-slot:action>
                <div class="flex items-center gap-2 lg:justify-end">
                    @if($heroState === 'paid')
                        <x-portal.dropdown width="w-56" class="flex-1" trigger-label="چاپ / دانلود فاکتور" :trigger-class="$labelBtn">
                            <x-slot:trigger><svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $printIcon }}"/></svg> چاپ / دانلود فاکتور</x-slot:trigger>
                            @foreach($printLinks as [$printLabel, $printHref])<x-portal.dropdown-item :href="$printHref" target="_blank">{{ $printLabel }}</x-portal.dropdown-item>@endforeach
                        </x-portal.dropdown>
                    @else
                        @if($heroState === 'unpaid')
                            <x-portal.button block class="flex-1" :icon="$payIcon" @click="openModal({{ $invoice->id }}, '{{ number_format($displayAmount) }}')">پرداخت</x-portal.button>
                        @elseif($heroState === 'review' && $canPay)
                            <x-portal.button variant="secondary" size="sm" :icon="$payIcon" @click="openModal({{ $invoice->id }}, '{{ number_format($displayAmount) }}')">پرداخت جدید</x-portal.button>
                        @endif
                        <x-portal.dropdown width="w-56" trigger-label="چاپ" :trigger-class="$iconBtn" title="چاپ">
                            <x-slot:trigger><svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $printIcon }}"/></svg></x-slot:trigger>
                            @foreach($printLinks as [$printLabel, $printHref])<x-portal.dropdown-item :href="$printHref" target="_blank">{{ $printLabel }}</x-portal.dropdown-item>@endforeach
                        </x-portal.dropdown>
                    @endif
                </div>
            </x-slot:action>
        </x-portal.detail-hero>



        <div class="flex flex-col gap-4 lg:grid lg:grid-cols-4 lg:items-start lg:gap-6">
            {{-- payment history: open and right under the hero while something is under review; otherwise collapsed in the side column --}}
            @if($historyOnTop)
                @include('themes.client-portal.partials.invoice-payment-history', ['open' => true, 'class' => 'p-4'])
            @endif
            {{-- phones: items, history, customer (customer is order-last) — desktop keeps the grid order --}}
            {{-- one invoice card, like paper: items on top, totals under them on the end side --}}
            <x-portal.section title="اقلام فاکتور" :count="$fa(max(1, $invoice->items->count()))" class="p-4 lg:col-span-2">
                <div class="hidden rounded-2xl bg-gray-50 px-4 py-2.5 text-xs text-gray-600 md:flex dark:bg-gray-800 dark:text-gray-300">
                    <span class="w-2/5 shrink-0">شرح خدمت / کالا</span>
                    <span class="flex-1 text-center">تعداد</span>
                    <span class="flex-1 text-center">مبلغ واحد</span>
                    <span class="flex-1 text-center">تخفیف</span>
                    <span class="flex-1 text-center">مالیات</span>
                    <span class="flex-1 text-end">مبلغ کل</span>
                </div>
                @php
                    $rows = $invoice->items->isNotEmpty()
                        ? $invoice->items->map(fn ($it) => ['name' => $it->item_name ?: optional($it->service)->name ?: 'خدمات', 'desc' => $it->description, 'qty' => $it->quantity, 'unit' => $it->unit_price, 'discount' => $it->discount_amount ?? 0, 'tax' => $it->tax_amount ?? 0, 'total' => $it->total])
                        : collect([['name' => optional($invoice->service)->name ?: 'خدمات ثبت شده', 'desc' => null, 'qty' => 1, 'unit' => $invoice->subtotal ?: $invoice->total, 'discount' => $invoice->discount_amount ?? 0, 'tax' => $invoice->tax_amount ?? 0, 'total' => $invoice->total]]);
                @endphp
                <ul class="divide-y divide-gray-100 text-sm dark:divide-gray-800">
                    @foreach($rows as $index => $row)
                        <li class="flex items-start gap-3 py-3 md:items-center md:gap-0 md:px-4">
                            <div class="min-w-0 flex-1 md:w-2/5 md:flex-none md:shrink-0 md:pe-3">
                                <div class="font-medium text-xs text-gray-900 dark:text-gray-100"><span class="sr-only">{{ $fa($index + 1) }}. </span>{{ $row['name'] }}</div>
                                @if($row['desc'])<div class="mt-0.5 text-xs text-gray-600 dark:text-gray-300">{{ $row['desc'] }}</div>@endif
                                <div class="mt-1 text-xs text-gray-600 md:hidden dark:text-gray-300">
                                    {{ $qty($row['qty']) }} × {{ $money($row['unit']) }}
                                    @if($row['discount'] > 0) · تخفیف {{ $money($row['discount']) }} @endif
                                    @if($row['tax'] > 0) · مالیات {{ $money($row['tax']) }} @endif
                                </div>
                            </div>
                            <span class="hidden flex-1 text-center tabular-nums text-gray-700 md:block dark:text-gray-200">{{ $qty($row['qty']) }}</span>
                            <span class="hidden flex-1 text-center tabular-nums text-gray-700 md:block dark:text-gray-200">{{ $money($row['unit']) }}</span>
                            <span class="hidden flex-1 text-center tabular-nums text-gray-600 md:block dark:text-gray-300">{{ $money($row['discount']) }}</span>
                            <span class="hidden flex-1 text-center tabular-nums text-gray-600 md:block dark:text-gray-300">{{ $money($row['tax']) }}</span>
                            <span class="shrink-0 font-semibold tabular-nums text-gray-900 md:flex-1 md:text-end md:whitespace-nowrap dark:text-gray-100">{{ $money($row['total']) }} <span class="text-xs font-normal text-gray-600 dark:text-gray-300">{{ $invoiceCurrencyLabel }}</span></span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-2 divide-y divide-gray-100 border-t border-dashed border-gray-200 pt-2 md:ms-auto dark:divide-gray-800 dark:border-gray-700">
                    @if(($invoice->subtotal ?: $invoice->total) != $invoice->total)
                        <x-portal.fact label="جمع جزء">{{ $money($invoice->subtotal) }} {{ $invoiceCurrencyLabel }}</x-portal.fact>
                    @endif
                    @if($invoice->discount_amount > 0)
                        <x-portal.fact label="تخفیف" class="[&_dd]:text-emerald-700">- {{ $money($invoice->discount_amount) }} {{ $invoiceCurrencyLabel }}</x-portal.fact>
                    @endif
                    @if($invoice->tax_amount > 0)
                        <x-portal.fact :label="'مالیات و عوارض (' . $fa($invoice->tax_percent) . '%)'">{{ $money($invoice->tax_amount) }} {{ $invoiceCurrencyLabel }}</x-portal.fact>
                    @endif
                    @if($payments->isNotEmpty())
                        <x-portal.fact label="شیوه تسویه / درگاه">{{ $gatewayName }}</x-portal.fact>
                    @endif
                    <x-portal.fact label="جمع کل فاکتور" class="[&_dd]:font-semibold">{{ $money($invoice->total) }} {{ $invoiceCurrencyLabel }}</x-portal.fact>
                </dl>
            </x-portal.section>

            <div class="flex flex-col gap-4 max-lg:order-last lg:gap-6">
                <x-portal.section title="مشخصات تحویل‌گیرنده / مشتری" collapsible :open="false" :phone-open="false" class="p-4">
                    <x-slot:summary>{{ $invoice->client_name ?: optional($invoice->customer)->full_name }}</x-slot:summary>
                    <dl class="divide-y divide-gray-100 dark:divide-gray-800">
                        <x-portal.fact label="نام">{{ $invoice->client_name ?: optional($invoice->customer)->full_name }}</x-portal.fact>
                        <x-portal.fact label="شماره تماس" ltr>{{ $fa($invoice->client_phone ?: optional($invoice->customer)->phone) }}</x-portal.fact>
                        @if($invoice->client_email || optional($invoice->customer)->email)
                            <x-portal.fact label="ایمیل" ltr>{{ $invoice->client_email ?: optional($invoice->customer)->email }}</x-portal.fact>
                        @endif
                    </dl>
                </x-portal.section>
            </div>
            @if(!$historyOnTop)
                @include('themes.client-portal.partials.invoice-payment-history', ['open' => false, 'class' => 'p-4'])
            @endif
        </div>

        {{-- phones: the hero's action in the shared sticky bar --}}
        @if($heroState === 'unpaid')
            <x-portal.action-bar>
                <x-portal.button size="lg" class="flex-1" :icon="$payIcon" @click="openModal({{ $invoice->id }}, '{{ number_format($displayAmount) }}')">
                    پرداخت · {{ $money($displayAmount) }} <span class="text-xs font-normal opacity-70">{{ $invoiceCurrencyLabel }}</span>
                </x-portal.button>
            </x-portal.action-bar>
        @elseif($heroState === 'review')
            <x-portal.action-bar>
                <p class="flex-1 ps-3 text-sm font-semibold tabular-nums text-gray-900 dark:text-gray-100">
                    <span class="block text-xs font-normal text-gray-600 dark:text-gray-300">مانده قابل پرداخت</span>
                    {{ $money($remainingBalance) }} <span class="text-xs font-normal text-gray-600 dark:text-gray-300">{{ $invoiceCurrencyLabel }}</span>
                </p>
                @if($canPay)
                    <x-portal.button variant="secondary" size="sm" @click="openModal({{ $invoice->id }}, '{{ number_format($displayAmount) }}')">پرداخت جدید</x-portal.button>
                @endif
            </x-portal.action-bar>
        @elseif($heroState === 'paid')
            <x-portal.action-bar>
                <x-portal.dropdown width="w-56" placement="top-end" class="flex-1" trigger-label="چاپ فاکتور" :trigger-class="str_replace('h-10', 'h-12', $labelBtn)">
                    <x-slot:trigger><svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $printIcon }}"/></svg> چاپ فاکتور</x-slot:trigger>
                    @foreach($printLinks as [$printLabel, $printHref])<x-portal.dropdown-item :href="$printHref" target="_blank">{{ $printLabel }}</x-portal.dropdown-item>@endforeach
                </x-portal.dropdown>
            </x-portal.action-bar>
        @endif

