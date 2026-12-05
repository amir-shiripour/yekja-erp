`@php use Morilog\Jalali\CalendarUtils; @endphp
@extends('clients::layouts.client')

@php
    $title = 'سفارش‌های من';
@endphp

@section('content')
    <x-portal.page-header title="سفارش‌های من" :back="route('client.dashboard')" dark />
    <div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">

        {{-- فیلترها و جستجو --}}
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
                <a href="{{ route('client.orders.index') }}"
                   class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ !request('status') || request('status') === 'all' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                    <span>همه سفارش‌ها</span> <span class="grid h-5 min-w-5 place-items-center rounded-full bg-gray-100 px-1.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 group-[.is-active]:bg-(--portal-on-primary) group-[.is-active]:text-(--portal-primary)">{{ CalendarUtils::convertNumbers($totalCount ?? 0) }}</span>
                </a>
                <a href="{{ route('client.orders.index', ['status' => 'active']) }}"
                   class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ request('status') === 'active' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>سفارش‌های فعال</span> <span class="grid h-5 min-w-5 place-items-center rounded-full bg-gray-100 px-1.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 group-[.is-active]:bg-(--portal-on-primary) group-[.is-active]:text-(--portal-primary)">{{ CalendarUtils::convertNumbers($activeCount ?? 0) }}</span>
                </a>
                <a href="{{ route('client.orders.index', ['status' => 'pending']) }}"
                   class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ request('status') === 'pending' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-gray-100 dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}">
                    <svg class="size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>سفارش‌های در انتظار</span> <span class="grid h-5 min-w-5 place-items-center rounded-full bg-gray-100 px-1.5 text-[10px] font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300 group-[.is-active]:bg-(--portal-on-primary) group-[.is-active]:text-(--portal-primary)">{{ CalendarUtils::convertNumbers($pendingCount ?? 0) }}</span>
                </a>
            </x-portal.dropdown>

            <form method="GET" action="{{ route('client.orders.index') }}" class="min-w-0 flex-1 md:w-72 md:flex-none">
                @if(request('status'))
                    <input type="hidden" name="status" value="{{ request('status') }}">
                @endif
                <div class="relative">
                    <input type="text" name="search" aria-label="جستجو" value="{{ request('search') }}"
                           placeholder="شماره سفارش یا عنوان سرویس..."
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

        @if($orders->isEmpty())
            <x-portal.empty-state card title="سفارشی یافت نشد" icon="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">تاکنون سفارشی در این وضعیت ثبت نشده است.</x-portal.empty-state>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3 md:gap-5">
                @foreach($orders as $order)
                    @php
                        $statusName = $order->status?->name ?? 'نامشخص';
                        $isActive = str_contains($statusName, 'فعال') && !str_contains($statusName, 'غیر');
                        $isPending = str_contains($statusName, 'انتظار') || str_contains($statusName, 'بررسی');
                        $isCanceled = str_contains($statusName, 'لغو') || str_contains($statusName, 'غیر فعال');

                        $statusTone = match(true) {
                            $isActive => 'success',
                            $isPending => 'pending',
                            $isCanceled => 'canceled',
                            default => 'neutral',
                        };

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
                    @endphp

                    {{-- کارت سفارش: عنوان + وضعیت، دوره · تمدید در یک خط، مبلغ و دکمه‌ها --}}
                    <x-portal.card class="flex flex-col gap-4 rounded-3xl p-4 lg:p-5!">
                        <div class="flex items-start justify-between gap-3">
                            @php
                                $cardOrderTitle = \Modules\Clients\App\Support\OrderDisplayHelper::getTitle($order);
                            @endphp
                            <h3 class="line-clamp-1 text-sm md:text-[15px] font-semibold text-gray-900 dark:text-gray-100">{{ $cardOrderTitle }}</h3>
                            <x-portal.status-icon :tone="$statusTone" :label="$statusName" size="badge" class="shrink-0" />
                        </div>

                        <p class="text-xs text-gray-600 dark:text-gray-300">
                            {{ $cycleLabel }}
                            @if($order->renewal_date)
                                · تمدید {{ CalendarUtils::convertNumbers(jdate($order->renewal_date)->format('Y/m/d')) }}
                            @endif
                        </p>

                        <div class="mt-auto flex flex-wrap items-end justify-between gap-3">
                            <span class="text-lg md:text-xl font-semibold tabular-nums text-gray-900 dark:text-gray-100">
                                {{ CalendarUtils::convertNumbers(number_format($order->total_amount ?: $order->first_payment_amount)) }}
                                <span class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ $order->currency_label ?? 'ریال' }}</span>
                            </span>
                            <div class="flex items-center gap-2">
                                @if($order->invoice_id)
                                    <a href="{{ route('client.invoices.show', $order->invoice_id) }}"
                                       class="grid size-10 place-items-center rounded-full bg-gray-100 text-gray-700 transition-colors hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700"
                                       title="مشاهده فاکتور" aria-label="مشاهده فاکتور">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </a>
                                @endif
                                <x-portal.button class="text-xs [&>svg]:size-4 h-9!" :href="route('client.orders.show', $order->id)" icon="M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z">جزئیات</x-portal.button>
                            </div>
                        </div>
                    </x-portal.card>
                @endforeach
            </div>

            <x-portal.pagination :paginator="$orders" />
        @endif

    </div>
@endsection
