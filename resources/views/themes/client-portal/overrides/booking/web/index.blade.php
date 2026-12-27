@extends('themes.client-portal.booking-layout')

@php
    $isProviderFlow = ($flow ?? 'SERVICE_FIRST') === 'PROVIDER_FIRST';
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');
    $currencyLabel = ($settings->currency_unit ?? 'IRT') === 'IRR' ? 'ریال' : 'تومان';
    $fa = fn ($value) => \Morilog\Jalali\CalendarUtils::convertNumbers((string) $value);
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $itemsCount = isset($items) ? $items->count() : 0;
    $bookingStatus = $bookingStatus ?? \App\Tenancy\PublicSite\PublicSiteContext::ACTIVE;
    $bookingStatusMessage = $bookingStatusMessage ?? '';
    $bookingActive = $bookingStatus === \App\Tenancy\PublicSite\PublicSiteContext::ACTIVE;
@endphp

@section('title', 'رزرو آنلاین نوبت')

@section('content')
    <div class="space-y-4 lg:space-y-6">
        @if(!$bookingActive)
            <x-portal.alert tone="warning" :title="$bookingStatusMessage ?: 'رزرو آنلاین در حال حاضر غیرفعال است.'" role="alert">
                @if($bookingStatus === \App\Tenancy\PublicSite\PublicSiteContext::QUOTA_FULL)
                    برای هماهنگی نوبت می‌توانید تلفنی تماس بگیرید.
                @else
                    در حال حاضر امکان ثبت نوبت آنلاین وجود ندارد. لطفاً بعداً دوباره مراجعه کنید.
                @endif
            </x-portal.alert>
        @endif

        <x-portal.card class="relative overflow-hidden">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3 sm:items-center">
                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-(--portal-tint) text-(--portal-tint-ink)" aria-hidden="true">
                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-lg font-semibold text-gray-900 sm:text-xl dark:text-gray-100">
                            {{ $isProviderFlow ? 'رزرو آنلاین با ' . $providerLabel : 'رزرو آنلاین نوبت' }}
                        </h1>
                        <p class="mt-1 text-xs leading-relaxed text-gray-500 sm:text-sm dark:text-gray-400">
                            {{ $isProviderFlow
                                ? $providerLabel . ' مورد نظر خود را انتخاب کنید و در چند مرحله ساده نوبت بگیرید.'
                                : 'سرویس مورد نظر خود را انتخاب کنید و در چند مرحله ساده نوبت خود را ثبت کنید.' }}
                        </p>
                    </div>
                </div>

                @if($itemsCount > 0 && $bookingActive)
                    <span class="inline-flex w-fit shrink-0 items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-medium text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300">
                        <span class="size-1.5 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        {{ $fa($itemsCount) }} {{ $isProviderFlow ? $providerLabel . ' فعال' : 'سرویس فعال' }}
                    </span>
                @endif
            </div>
        </x-portal.card>

        @if($itemsCount > 0 && $bookingActive)
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                    {{ $isProviderFlow ? $providersLabel . ' قابل انتخاب' : 'سرویس‌های قابل رزرو' }}
                </h2>
                <span class="text-[11px] text-gray-500 sm:text-xs dark:text-gray-400">برای مشاهده زمان‌های خالی، یک مورد را انتخاب کنید</span>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 lg:gap-4">
                @foreach($items as $item)
                    @if($isProviderFlow)
                        @php
                            $providerName = $item->name ?? $item->full_name ?? $providerLabel;
                            $profile = $item->profile ?? null;
                            $specialty = $profile?->specialty_text ?: ($profile?->specialty ?? '');
                            $clinic = $profile?->clinic_name ?? '';
                            $location = trim(implode('، ', array_filter([$profile?->province ?? null, $profile?->city ?? null])));
                            $bio = $profile?->about_me ?? null;
                            $media = $item->doctorMedia ?? collect();
                            $photo = $media->where('type', 'photo')->sortBy('sort_order')->first();
                            $avatar = $photo ? asset('storage/' . $photo->file_path) : null;
                            $price = (float) ($item->min_price ?? 0);
                            $link = route('booking.public.provider', $item->id);
                        @endphp
                        <x-portal.card as="article" class="flex flex-col gap-4">
                            <div class="flex items-start gap-3">
                                @if($avatar)
                                    <img src="{{ $avatar }}" alt="{{ $providerName }}" class="size-12 shrink-0 rounded-2xl object-cover">
                                @else
                                    <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-(--portal-tint) text-(--portal-tint-ink)" aria-hidden="true">
                                        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    </span>
                                @endif
                                <div class="min-w-0 flex-1">
                                    <h3 class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $providerName }}</h3>
                                    @if($specialty !== '')
                                        <p class="mt-0.5 truncate text-xs text-(--portal-tint-ink)">{{ $specialty }}</p>
                                    @endif
                                    @if($bio)
                                        <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $bio }}</p>
                                    @endif
                                </div>
                            </div>

                            @if($clinic !== '' || $location !== '')
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-[11px] text-gray-500 dark:text-gray-400">
                                    @if($clinic !== '')<span>{{ $clinic }}</span>@endif
                                    @if($clinic !== '' && $location !== '')<span class="text-gray-300 dark:text-gray-600">•</span>@endif
                                    @if($location !== '')<span>{{ $location }}</span>@endif
                                </div>
                            @endif

                            <div class="mt-auto flex items-end justify-between gap-3 border-t border-gray-100 pt-3 dark:border-gray-800">
                                <x-portal.amount label="شروع قیمت از"
                                                 :value="$price > 0 ? $fa(number_format($price)) : 'رایگان'"
                                                 :currency="$price > 0 ? $currencyLabel : null"
                                                 size="sm" />
                                <x-portal.button :href="$link" size="sm" icon="M10 19l-7-7m0 0l7-7m-7 7h18">انتخاب و رزرو</x-portal.button>
                            </div>
                        </x-portal.card>
                    @else
                        @php
                            $price = (float) ($item->final_price ?? $item->base_price ?? 0);
                            $link = route('booking.public.service', $item->id);
                        @endphp
                        <x-portal.card as="article" class="flex flex-col gap-4">
                            <div class="flex items-start gap-3">
                                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-(--portal-tint) text-(--portal-tint-ink)" aria-hidden="true">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $item->name }}</h3>
                                    @if(!empty($item->description))
                                        <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $item->description }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-auto flex items-end justify-between gap-3 border-t border-gray-100 pt-3 dark:border-gray-800">
                                <x-portal.amount label="هزینه رزرو"
                                                 :value="$price > 0 ? $fa(number_format($price)) : 'رایگان'"
                                                 :currency="$price > 0 ? $currencyLabel : null"
                                                 size="sm" />
                                <x-portal.button :href="$link" size="sm" icon="M10 19l-7-7m0 0l7-7m-7 7h18">انتخاب و رزرو</x-portal.button>
                            </div>
                        </x-portal.card>
                    @endif
                @endforeach
            </div>
        @elseif($bookingActive)
            <x-portal.empty-state card title="هیچ سرویسی برای رزرو یافت نشد" icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                در حال حاضر سرویس فعالی برای رزرو آنلاین وجود ندارد. لطفاً بعداً دوباره مراجعه کنید.
            </x-portal.empty-state>
        @endif
    </div>
@endsection
