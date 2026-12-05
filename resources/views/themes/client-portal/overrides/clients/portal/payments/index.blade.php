@php use Morilog\Jalali\CalendarUtils; @endphp
@extends('clients::layouts.client')

@php
    $title = 'لیست صورت‌حساب‌ها و پرداخت‌ها';
@endphp

@section('content')
    <x-portal.page-header title="تاریخچه پرداخت‌های من" :back="route('client.dashboard')" dark />
    <div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">
        <div
            class="flex items-center justify-between gap-2 md:gap-4">
            {{-- موبایل: چیپ‌ها داخل یک منوی کشویی کنار جستجو (همان لینک‌ها). دسکتاپ: ردیف چیپ مثل قبل --}}
            <x-portal.dropdown inline class="shrink-0 md:contents" placement="bottom-start"
                               trigger-class="inline-flex h-10 items-center gap-2 rounded-full bg-(--portal-primary) px-4 text-xs font-medium text-(--portal-on-primary) focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 md:hidden"
                               menu-class="flex items-center gap-2 overflow-x-auto md:w-auto p-1 max-md:absolute max-md:start-0 max-md:top-full max-md:z-30 max-md:mt-2 max-md:w-64 max-md:flex-col max-md:items-stretch max-md:gap-1 max-md:overflow-visible max-md:rounded-3xl max-md:bg-white max-md:p-2 max-md:dark:bg-gray-900 max-md:shadow-2xl max-md:[&>a]:shadow-none max-md:[&>a>span:nth-of-type(2)]:ms-auto max-md:hidden">
                <x-slot:trigger>
                    <span x-text="label">فیلتر</span>
                    <svg class="size-3 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </x-slot:trigger>
                <a href="{{ route('client.payments.index', array_filter(['search' => request('search')])) }}"
                   class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ !request('status') || request('status') === 'all' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span>همه پرداخت‌ها</span> <span class="grid h-5 min-w-5 place-items-center rounded-full bg-gray-100 px-1.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 group-[.is-active]:bg-(--portal-on-primary) group-[.is-active]:text-(--portal-primary)">{{ CalendarUtils::convertNumbers($totalCount ?? 0) }}</span>
                </a>
                <a href="{{ route('client.payments.index', array_filter(['status' => 'paid', 'search' => request('search')])) }}"
                   class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ request('status') === 'paid' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>پرداخت شده</span> <span class="grid h-5 min-w-5 place-items-center rounded-full bg-gray-100 px-1.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 group-[.is-active]:bg-(--portal-on-primary) group-[.is-active]:text-(--portal-primary)">{{ CalendarUtils::convertNumbers($paidCount ?? 0) }}</span>
                </a>
                <a href="{{ route('client.payments.index', array_filter(['status' => 'pending', 'search' => request('search')])) }}"
                   class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ request('status') === 'pending' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>در انتظار پرداخت</span> <span class="grid h-5 min-w-5 place-items-center rounded-full bg-gray-100 px-1.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 group-[.is-active]:bg-(--portal-on-primary) group-[.is-active]:text-(--portal-primary)">{{ CalendarUtils::convertNumbers($pendingCount ?? 0) }}</span>
                </a>
                <a href="{{ route('client.payments.index', array_filter(['status' => 'canceled', 'search' => request('search')])) }}"
                   class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ in_array(request('status'), ['canceled', 'failed']) ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>لغو شده / ناموفق</span> <span class="grid h-5 min-w-5 place-items-center rounded-full bg-gray-100 px-1.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 group-[.is-active]:bg-(--portal-on-primary) group-[.is-active]:text-(--portal-primary)">{{ CalendarUtils::convertNumbers($canceledCount ?? 0) }}</span>
                </a>
            </x-portal.dropdown>

            <form method="GET" action="{{ route('client.payments.index') }}" class="min-w-0 flex-1 md:w-72 md:flex-none">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <div class="relative">
                    <input type="text" name="search" aria-label="جستجو" value="{{ request('search') }}"
                           placeholder="شماره پیگیری، عنوان یا نوع..."
                           class="h-10 w-full rounded-full border-0 bg-white shadow-(--portal-shadow) ps-4 pe-10 text-xs! md:text-sm! text-gray-900 placeholder-gray-400 dark:bg-gray-900 dark:text-gray-100 dark:placeholder-gray-500 outline-none focus:ring-2 focus:ring-(--portal-primary)">
                    <button type="submit" aria-label="جستجو"
                            class="absolute left-4 top-3.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </button>
                </div>
            </form>
        </div>
        @if($allPayments->isEmpty())
            <x-portal.empty-state card title="هیچ صورت‌حسابی یافت نشد" icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z">
                @if(request('search') || (request('status') && request('status') !== 'all'))
                    با فیلترهای انتخابی هیچ پرداختی یافت نشد.
                @else
                    تا این لحظه صورت‌حساب مالی برای شما در سیستم ثبت نشده است.
                @endif
                @if(request('search') || (request('status') && request('status') !== 'all'))
                    <x-slot:action>
                        <a href="{{ route('client.payments.index') }}"
                           class="inline-flex h-10 items-center rounded-full bg-gray-100 px-4 text-xs font-medium text-gray-800 transition-colors hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-white/10 dark:text-gray-100 dark:hover:bg-white/15">
                            پاکسازی فیلترها
                        </a>
                    </x-slot:action>
                @endif
            </x-portal.empty-state>
        @else
            @php
                $payIcon = 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z';
                $viewIcon = 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z';
            @endphp
            <x-portal.table label="پرداخت‌ها" :columns="[['شناسه / بابت', 'min-w-0 flex-1'], ['سرویس', 'md:w-32 md:shrink-0'], ['مبلغ', 'md:w-40 md:shrink-0'], ['تاریخ', 'md:w-28 md:shrink-0'], ['ساعت', 'md:w-20 md:shrink-0'], ['وضعیت', 'md:w-40 md:shrink-0'], ['عملیات', 'md:w-36 md:shrink-0']]">
                @foreach($allPayments as $payment)
                    @php
                        $payTone = match($payment->status) {
                            'PAID' => 'success',
                            'PENDING' => 'payment',
                            'FAILED' => 'danger',
                            'REFUNDED' => 'refund',
                            'CANCELED', 'CANCELLED' => 'canceled',
                            default => 'neutral'
                        };

                        $payStatusLabel = match($payment->status) {
                            'PAID' => 'پرداخت شده',
                            'PENDING' => 'در انتظار پرداخت',
                            'FAILED' => 'ناموفق',
                            'REFUNDED' => 'استرداد شده',
                            'CANCELED', 'CANCELLED' => 'لغو شده',
                            default => $payment->status
                        };
                        $serviceLabel = match($payment->type) {
                            'booking' => 'نوبت',
                            'market' => 'فروشگاه',
                            'invoice' => 'سفارش خدمات',
                            default => $payment->type_label ?? '—',
                        };
                    @endphp
                    {{-- phones: title + amount / service · date · time / badge + button; md+: one row of cells --}}
                    <div role="row" class="grid grid-cols-[auto_auto_auto_minmax(0,1fr)_auto] items-center gap-x-2 gap-y-1.5 p-4 transition-colors hover:bg-gray-50 md:flex md:gap-0 md:p-0 dark:hover:bg-white/5">
                        <div role="cell" class="col-span-4 min-w-0 md:flex-1 md:px-6 md:py-4">
                            <div class="truncate font-semibold mb-2 md:mb-0 text-gray-900 md:whitespace-normal dark:text-gray-100">{{ $payment->title }}</div>
                        </div>
                        <div role="cell" class="col-start-1 row-start-2 whitespace-nowrap text-xs text-gray-600 md:w-32 md:shrink-0 md:px-6 md:py-4 md:text-sm md:text-gray-700 dark:text-gray-300">{{ $serviceLabel }}</div>
                        <div role="cell" class="col-start-5 row-start-1 whitespace-nowrap text-end font-medium text-gray-900 md:w-40 md:shrink-0 md:px-6 md:py-4 md:text-start dark:text-gray-100">
                            @php
                                if ($payment->type === 'booking') {
                                    $displayAmt = ($bookingCurrencyUnit === 'IRT') ? ($payment->amount / 10) : $payment->amount;
                                    $currLabel = $bookingCurrencyLabel;
                                } elseif (isset($payment->payment_record) && isset($payment->payment_record->currency_label)) {
                                    $displayAmt = $payment->amount;
                                    $currLabel = $payment->payment_record->currency_label;
                                } elseif (isset($payment->payment_record->currency)) {
                                    $displayAmt = $payment->amount;
                                    $currLabel = in_array(strtolower($payment->payment_record->currency), ['rial', 'irr', 'ریال']) ? 'ریال' : 'تومان';
                                } else {
                                    $displayAmt = $payment->amount;
                                    $currLabel = 'ریال';
                                }
                            @endphp
                            {{ CalendarUtils::convertNumbers(number_format($displayAmt)) }} <span class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ $currLabel }}</span>
                        </div>
                        <div role="cell" class="col-start-2 row-start-2 text-xs text-gray-600 tabular-nums before:me-2 before:content-['·'] md:w-28 md:shrink-0 md:px-6 md:py-4 md:text-sm md:text-gray-700 md:before:hidden dark:text-gray-300">{{ $payment->date ? CalendarUtils::convertNumbers(jdate($payment->date)->format('Y/m/d')) : '---' }}</div>
                        <div role="cell" class="col-start-3 row-start-2 text-xs text-gray-600 tabular-nums before:me-2 before:content-['·'] md:w-20 md:shrink-0 md:px-6 md:py-4 md:text-sm md:text-gray-700 md:before:hidden dark:text-gray-300"><span dir="ltr">{{ $payment->date ? CalendarUtils::convertNumbers(jdate($payment->date)->format('H:i')) : '---' }}</span></div>
                        <div role="cell" class="col-span-3 col-start-1 row-start-3 justify-self-start self-end md:self-center md:w-40 md:shrink-0 md:px-6 md:py-4">
                            <x-portal.status-icon :tone="$payTone" :label="$payStatusLabel" size="badge" />
                        </div>
                        <div role="cell" class="col-span-2 col-start-4 row-start-3 justify-self-end md:w-36 md:shrink-0 md:px-6 md:py-4">
                            @php
                                // one button per row: settled → «مشاهده», anything still open (pending, canceled, failed) → «پرداخت»; same link for both
                                $rowSettled = in_array(strtoupper((string) $payment->status), ['PAID', 'REFUNDED'], true);
                                $rowLink = match($payment->type) {
                                    'booking' => route('client.payments.show', ['type' => 'booking', 'id' => $payment->id]),
                                    'invoice' => route('client.payments.show', ['type' => 'invoice', 'id' => $payment->invoice_id]),
                                    'market'  => $rowSettled ? route('client.market.orders.show', $payment->id) : url('/clients/payments/market/' . $payment->id),
                                    default   => null,
                                };
                            @endphp
                            @if($rowLink)
                                <x-portal.button size="sm" class="max-md:text-xs" :href="$rowLink" :icon="$rowSettled ? $viewIcon : $payIcon">{{ $rowSettled ? 'مشاهده' : 'پرداخت' }}</x-portal.button>
                            @endif
                        </div>
                    </div>
                @endforeach
                <x-slot:footer>
                    <x-portal.pagination grid :paginator="$allPayments" />
                </x-slot:footer>
            </x-portal.table>
        @endif
    </div>
@endsection
