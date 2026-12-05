@extends('clients::layouts.client')

@php
    $title = 'نوبت‌های من';
@endphp

@section('content')
    <x-portal.page-header title="مدیریت نوبت‌ها" :back="route('client.dashboard')" dark />
<div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-700">

    {{-- فیلتر وضعیت --}}
    <div class="p-1 md:overflow-x-auto mb-4">
        {{-- موبایل: چیپ‌ها داخل یک منوی کشویی کنار جستجو (همان لینک‌ها). دسکتاپ: ردیف چیپ مثل قبل --}}
        <x-portal.dropdown inline class="shrink-0 md:contents" placement="bottom-start"
                           trigger-class="inline-flex h-10 md:h-11 items-center gap-2 rounded-full bg-(--portal-primary) px-4 text-xs font-medium text-(--portal-on-primary) focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 md:hidden"
                           menu-class="flex items-center gap-2 md:min-w-max max-md:absolute max-md:start-0 max-md:top-full max-md:z-30 max-md:mt-2 max-md:w-64 max-md:flex-col max-md:items-stretch max-md:gap-1 max-md:overflow-visible max-md:rounded-3xl max-md:bg-white max-md:p-2 max-md:dark:bg-gray-900 max-md:shadow-2xl max-md:[&>a]:shadow-none max-md:[&>a>span:nth-of-type(2)]:ms-auto max-md:hidden">
            <x-slot:trigger>
                <span x-text="label">فیلتر</span>
                <svg class="size-3 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </x-slot:trigger>
            <a href="{{ route('client.appointments.index') }}" class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ !request('status') || request('status') === 'all' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-(--portal-tint) dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}"><svg class="size-3 md:size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg><span>همه نوبت‌ها</span></a>
            <a href="{{ route('client.appointments.index', ['status' => 'PENDING_PAYMENT']) }}" class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ request('status') === 'PENDING_PAYMENT' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-(--portal-tint) dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}"><svg class="size-3 md:size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg><span>نیازمند پرداخت</span></a>
            <a href="{{ route('client.appointments.index', ['status' => 'CONFIRMED']) }}" class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ request('status') === 'CONFIRMED' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-(--portal-tint) dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}"><svg class="size-3 md:size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span>تایید شده</span></a>
            <a href="{{ route('client.appointments.index', ['status' => 'DONE']) }}" class="group inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs md:text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 {{ request('status') === 'DONE' ? 'is-active bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-white text-gray-700 shadow-(--portal-shadow) hover:bg-(--portal-tint) dark:bg-gray-900 dark:text-gray-200 dark:hover:bg-gray-800' }}"><svg class="size-3 md:size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg><span>انجام شده</span></a>
            </x-portal.dropdown>
    </div>

    @if($appointments->isEmpty())
        <x-portal.empty-state card title="نوبتی یافت نشد" icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">شما هنوز هیچ نوبتی در سیستم ثبت نکرده‌اید و یا نوبتی با این وضعیت وجود ندارد.</x-portal.empty-state>
    @else
        @php
            $viewIcon = 'M15 12a3 3 0 11-6 0 3 3 0 016 0zM2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z';
        @endphp
        <x-portal.table label="نوبت‌ها" :columns="[['نوبت', 'min-w-0 flex-1'], ['پزشک', 'md:w-48 md:shrink-0'], ['تاریخ', 'md:w-28 md:shrink-0'], ['ساعت', 'md:w-20 md:shrink-0'], ['وضعیت', 'md:w-40 md:shrink-0'], ['عملیات', 'md:w-36 md:shrink-0']]">
            @foreach($appointments as $appointment)
                @php
                    $appTone = match($appointment->status) {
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
                        'CANCELED_BY_ADMIN' => 'لغو سیستمی',
                        'DONE' => 'انجام شده',
                        'RESCHEDULED' => 'تغییر زمان',
                        'NO_SHOW' => 'عدم حضور',
                        'DRAFT' => 'پیش‌نویس',
                        default => $appointment->status
                    };
                @endphp
                @php
                    $tz = config('booking.timezones.display_default', 'Asia/Tehran');
                    $startLocal = $appointment->start_at_utc?->copy()->timezone($tz);
                @endphp
                {{-- phones: service / doctor · date · time / badge + button; md+: one row of cells --}}
                <div role="row" class="grid grid-cols-[auto_auto_auto_minmax(0,1fr)_auto] items-center gap-x-2 gap-y-1.5 p-4 transition-colors hover:bg-gray-50 md:flex md:gap-0 md:p-0 dark:hover:bg-white/5">
                    <div role="cell" class="col-span-5 min-w-0 md:flex-1 md:px-6 md:py-4">
                        <div class="truncate font-semibold text-gray-900 md:whitespace-normal dark:text-gray-100">{{ $appointment->service?->name ?? 'سرویس نامشخص' }}</div>
                    </div>
                    <div role="cell" class="col-start-1 row-start-2 min-w-0 truncate text-xs text-gray-600 md:w-48 md:shrink-0 md:px-6 md:py-4 md:text-sm md:text-gray-700 dark:text-gray-300">{{ $appointment->provider?->name ?? '—' }}</div>
                    <div role="cell" class="col-start-2 row-start-2 text-xs text-gray-600 tabular-nums before:me-2 before:content-['·'] md:w-28 md:shrink-0 md:px-6 md:py-4 md:text-sm md:text-gray-700 md:before:hidden dark:text-gray-300">{{ $startLocal ? \Morilog\Jalali\CalendarUtils::convertNumbers(\Morilog\Jalali\Jalalian::fromDateTime($startLocal)->format('Y/m/d')) : '—' }}</div>
                    <div role="cell" class="col-start-3 row-start-2 text-xs text-gray-600 tabular-nums before:me-2 before:content-['·'] md:w-20 md:shrink-0 md:px-6 md:py-4 md:text-sm md:text-gray-700 md:before:hidden dark:text-gray-300"><span dir="ltr">{{ $startLocal ? \Morilog\Jalali\CalendarUtils::convertNumbers($startLocal->format('H:i')) : '—' }}</span></div>
                    <div role="cell" class="col-span-3 col-start-1 row-start-3 justify-self-start self-end md:self-center md:w-40 md:shrink-0 md:px-6 md:py-4">
                        <x-portal.status-icon :tone="$appTone" :label="$appStatusLabel" size="badge" />
                    </div>
                    <div role="cell" class="col-span-2 col-start-4 row-start-3 justify-self-end md:w-36 md:shrink-0 md:px-6 md:py-4">
                        <x-portal.button size="sm" class="text-xs!" :href="route('client.appointments.show', $appointment->id)" :icon="$viewIcon">مشاهده</x-portal.button>
                    </div>
                </div>
            @endforeach
            <x-slot:footer>
                <x-portal.pagination grid :paginator="$appointments" />
            </x-slot:footer>
        </x-portal.table>
    @endif
</div>
@endsection
