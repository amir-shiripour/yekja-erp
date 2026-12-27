@extends('themes.client-portal.booking-layout')

@php
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');
    $providerName = $provider->name ?? $provider->full_name ?? $providerLabel;
    $profile = $provider->profile ?? null;
    $media = $provider->doctorMedia ?? collect();
    $photos = $media->where('type', 'photo')->sortBy('sort_order')->values();
    $videos = $media->where('type', 'video')->sortBy('sort_order')->values();
    $avatar = $photos->first()?->file_path ?? null;

    $currencyLabel = ($settings->currency_unit ?? 'IRT') === 'IRR' ? 'ریال' : 'تومان';
    $fa = fn ($value) => \Morilog\Jalali\CalendarUtils::convertNumbers((string) $value);

    $visible = fn (string $section) => $profile ? $profile->isVisible($section) : false;
    $specialties = $profile?->specialties_list ?? [];
    $education = $profile?->education_list ?? [];
    $insurances = is_array($profile?->insurances ?? null) ? $profile->insurances : [];
    $location = trim(implode('، ', array_filter([$profile?->province ?? null, $profile?->city ?? null])));

    $bookingStatus = $bookingStatus ?? \App\Tenancy\PublicSite\PublicSiteContext::ACTIVE;
    $bookingStatusMessage = $bookingStatusMessage ?? '';
    $bookingActive = $bookingStatus === \App\Tenancy\PublicSite\PublicSiteContext::ACTIVE;

    $showStats = $profile && $visible('stats');
    $hasRating = $showStats && $visible('rating') && $profile->effective_rating > 0;
    $hasSatisfaction = $showStats && $visible('satisfaction') && $profile->effective_satisfaction_rate > 0;
    $hasBookings = $showStats && $visible('successful_bookings') && $profile->effective_successful_bookings_count > 0;
    $hasEndorsements = $showStats && $visible('endorsements') && ($profile->effective_endorsements_count > 0 || !empty($profile->effective_endorsements_text));
    $hasStats = $hasRating || $hasSatisfaction || $hasBookings || $hasEndorsements;

    $hasSpecialtiesInfo = ($visible('specialty') && !empty($specialties))
        || ($visible('education') && !empty($education))
        || $profile?->clinic_name
        || $location
        || ($visible('experience') && $profile?->experience_text)
        || $profile?->medical_system_number
        || $profile?->clinic_address;
@endphp

@section('title', $providerName)
@section('header_subtitle', $providerName)

@section('content')
    <div class="space-y-4 lg:space-y-6">
        <x-portal.detail-hero :title="$providerName" tone="success" :status="$profile?->specialty_text ?: $providerLabel"
                              id="provider-profile-title">
            <x-slot:tile>
                @if($avatar)
                    <img src="{{ asset('storage/' . $avatar) }}" alt="{{ $providerName }}" class="size-full rounded-2xl object-cover">
                @else
                    <svg class="size-8 md:size-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                @endif
            </x-slot:tile>
            <x-slot:meta>
                <x-portal.button :href="route('booking.public.index')" variant="surface" size="sm"
                                 icon="M14 5l7 7m0 0l-7 7m7-7H3">{{ ($settings->user_appointment_flow ?? 'SERVICE_FIRST') === 'PROVIDER_FIRST' && !($singleProvider ?? false) ? 'بازگشت به لیست ' . $providersLabel : 'بازگشت به لیست خدمات' }}</x-portal.button>
                @if($profile?->medical_system_number)
                    <span>شماره نظام پزشکی: {{ $fa($profile->medical_system_number) }}</span>
                @endif
            </x-slot:meta>
            @if($profile?->clinic_name || $location)
                <x-slot:note>
                    @if($profile?->clinic_name)<span class="block">{{ $profile->clinic_name }}</span>@endif
                    @if($location)<span class="block">{{ $location }}</span>@endif
                </x-slot:note>
            @endif
        </x-portal.detail-hero>

        {{-- Services (module-aware) --}}
        <x-ui.accordion-card tone="portal" :open="true"
                             :title="config('booking.labels.services', 'خدمات') . ' قابل رزرو'"
                             :subtitle="$bookingActive ? 'برای رزرو، سرویس مورد نظر را انتخاب کنید.' : null">
            <x-slot:icon>
                <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
            </x-slot:icon>
            <x-slot:badge>
                <span class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">
                    {{ $fa($availableServices->count()) }}
                </span>
            </x-slot:badge>

            @if(! $bookingActive)
                <x-portal.alert tone="warning" :title="$bookingStatusMessage ?: 'رزرو آنلاین در حال حاضر فعال نیست.'" role="status">
                    برای هماهنگی نوبت می‌توانید تلفنی تماس بگیرید.
                </x-portal.alert>
            @elseif($availableServices->isEmpty())
                <x-portal.empty-state :title="'خدمتی برای این ' . $providerLabel . ' ثبت نشده است'"
                                      icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                    در حال حاضر امکان رزرو آنلاین برای این ارائه‌دهنده وجود ندارد.
                </x-portal.empty-state>
            @else
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach($availableServices as $service)
                        @php
                            $price = (float) ($service->final_price ?? $service->base_price ?? 0);
                        @endphp
                        <div class="flex flex-col rounded-2xl bg-gray-50 p-3 dark:bg-gray-800">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $service->name }}</p>
                                    @if($service->description)
                                        <p class="mt-1 line-clamp-2 text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">{{ $service->description }}</p>
                                    @endif
                                </div>
                                <span class="shrink-0 rounded-full bg-white px-2.5 py-0.5 text-[11px] font-medium text-gray-700 shadow-(--portal-shadow) dark:bg-gray-700 dark:text-gray-200">
                                    {{ $service->duration_minutes ? $fa($service->duration_minutes) . ' دقیقه' : 'قابل رزرو' }}
                                </span>
                            </div>
                            <div class="mt-3 flex flex-1 items-end justify-between gap-3 border-t border-gray-200 pt-3 dark:border-gray-700">
                                <x-portal.amount label="هزینه رزرو"
                                                 :value="$price > 0 ? $fa(number_format($price)) : 'رایگان'"
                                                 :currency="$price > 0 ? $currencyLabel : null"
                                                 size="sm" />
                                <x-portal.button :href="route('booking.public.service', ['service' => $service, 'provider' => $provider->id])" size="sm"
                                                 icon="M10 19l-7-7m0 0l7-7m-7 7h18">انتخاب و رزرو</x-portal.button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ui.accordion-card>

        {{-- About --}}
        @if($visible('about_me') && $profile?->about_me)
            <x-ui.accordion-card tone="portal" :open="true" :title="'درباره ' . $providerName">
                <x-slot:icon>
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                </x-slot:icon>
                <p class="text-sm leading-7 text-gray-700 dark:text-gray-300">{{ $profile->about_me }}</p>
            </x-ui.accordion-card>
        @endif

        {{-- Stats --}}
        @if($hasStats)
            <x-ui.accordion-card tone="portal" title="آمار و امتیازها">
                <x-slot:icon>
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                </x-slot:icon>
                <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                    @if($hasRating)
                        <div class="rounded-2xl bg-gray-50 p-3 md:p-4 dark:bg-gray-800">
                            <p class="text-xs text-gray-500 dark:text-gray-400">امتیاز کاربران</p>
                            <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900 dark:text-gray-100">
                                {{ $fa(number_format($profile->effective_rating, 1)) }}
                                <span class="text-xs font-normal text-amber-500">از ۵</span>
                            </p>
                            @if($profile->effective_reviews_count > 0)
                                <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">{{ $fa(number_format($profile->effective_reviews_count)) }} نظر ثبت‌شده</p>
                            @endif
                        </div>
                    @endif
                    @if($hasSatisfaction)
                        <div class="rounded-2xl bg-gray-50 p-3 md:p-4 dark:bg-gray-800">
                            <p class="text-xs text-gray-500 dark:text-gray-400">رضایت مراجعان</p>
                            <p class="mt-2 text-2xl font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">{{ $fa($profile->effective_satisfaction_rate) }}٪</p>
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">پیشنهاد کاربران</p>
                        </div>
                    @endif
                    @if($hasBookings)
                        <div class="rounded-2xl bg-gray-50 p-3 md:p-4 dark:bg-gray-800">
                            <p class="text-xs text-gray-500 dark:text-gray-400">نوبت‌های موفق</p>
                            <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $fa(number_format($profile->effective_successful_bookings_count)) }}</p>
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">در {{ $profile->effective_platform_name }}</p>
                        </div>
                    @endif
                    @if($hasEndorsements)
                        <div class="rounded-2xl bg-gray-50 p-3 md:p-4 dark:bg-gray-800">
                            <p class="text-xs text-gray-500 dark:text-gray-400">تایید همکاران</p>
                            <p class="mt-2 text-2xl font-semibold tabular-nums text-amber-600 dark:text-amber-400">{{ $fa(number_format($profile->effective_endorsements_count)) }}</p>
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">{{ $profile->effective_endorsements_text }}</p>
                        </div>
                    @endif
                </div>
            </x-ui.accordion-card>
        @endif

        {{-- Specialties / education / info --}}
        @if($hasSpecialtiesInfo)
            <x-ui.accordion-card tone="portal" title="اطلاعات تخصصی">
                <x-slot:icon>
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </x-slot:icon>
                <dl class="space-y-1">
                    @if($visible('specialty') && !empty($specialties))
                        <x-portal.fact label="تخصص">
                            <span class="flex flex-wrap justify-end gap-1.5">
                                @foreach($specialties as $spec)
                                    <span class="inline-flex items-center rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">{{ $spec }}</span>
                                @endforeach
                            </span>
                        </x-portal.fact>
                    @endif
                    @if($visible('medical_system_number') && $profile?->medical_system_number)
                        <x-portal.fact label="شماره نظام پزشکی" ltr>{{ $fa($profile->medical_system_number) }}</x-portal.fact>
                    @endif
                    @if($visible('experience') && $profile?->experience_text)
                        <x-portal.fact label="سابقه فعالیت">{{ $fa($profile->experience_text) }}</x-portal.fact>
                    @endif
                    @if($profile?->clinic_name)
                        <x-portal.fact label="نام کلینیک">{{ $profile->clinic_name }}</x-portal.fact>
                    @endif
                    @if($location)
                        <x-portal.fact label="شهر">{{ $location }}</x-portal.fact>
                    @endif
                    @if($profile?->clinic_address)
                        <x-portal.fact label="نشانی">{{ $profile->clinic_address }}</x-portal.fact>
                    @endif
                </dl>

                @if($visible('education') && !empty($education))
                    <div class="mt-4 rounded-2xl bg-gray-50 p-4 dark:bg-gray-800">
                        <p class="mb-2 text-xs font-semibold text-gray-900 dark:text-gray-100">تحصیلات و مدارک</p>
                        <ul class="space-y-1.5">
                            @foreach($education as $edu)
                                <li class="flex items-start gap-2 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                                    <svg class="mt-0.5 size-3.5 shrink-0 text-(--portal-tint-ink)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    <span>{{ $edu }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </x-ui.accordion-card>
        @endif

        {{-- Insurances --}}
        @if($visible('insurances') && !empty($insurances))
            <x-ui.accordion-card tone="portal" title="بیمه‌های طرف قرارداد">
                <x-slot:icon>
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                </x-slot:icon>
                <x-slot:badge>
                    <span class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">{{ $fa(count($insurances)) }}</span>
                </x-slot:badge>
                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach($insurances as $ins)
                        <div class="flex items-center gap-3 rounded-2xl bg-gray-50 p-3 dark:bg-gray-800">
                            @if(!empty($ins['logo']))
                                <img src="{{ asset('storage/' . $ins['logo']) }}" alt="{{ $ins['name'] ?? '' }}" class="size-11 shrink-0 rounded-2xl object-cover">
                            @else
                                <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-(--portal-tint) text-(--portal-tint-ink)" aria-hidden="true">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </span>
                            @endif
                            <span class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $ins['name'] ?? 'بیمه' }}</span>
                        </div>
                    @endforeach
                </div>
            </x-ui.accordion-card>
        @endif

        {{-- Gallery --}}
        @if($visible('gallery') && $photos->isNotEmpty())
            <x-ui.accordion-card tone="portal" title="گالری تصاویر">
                <x-slot:icon>
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                </x-slot:icon>
                <x-slot:badge>
                    <span class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">{{ $fa($photos->count()) }}</span>
                </x-slot:badge>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach($photos as $photo)
                        <a href="{{ asset('storage/' . $photo->file_path) }}" target="_blank" rel="noopener"
                           class="group block aspect-square overflow-hidden rounded-2xl bg-gray-100 dark:bg-gray-800">
                            <img src="{{ asset('storage/' . $photo->file_path) }}" alt="{{ $providerName }}"
                                 loading="lazy" class="size-full object-cover transition-transform duration-300 group-hover:scale-105">
                        </a>
                    @endforeach
                </div>
            </x-ui.accordion-card>
        @endif

        {{-- Videos --}}
        @if($visible('video') && $videos->isNotEmpty())
            <x-ui.accordion-card tone="portal" title="ویدیوهای معرفی">
                <x-slot:icon>
                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14m-9-4h7a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2v-4a2 2 0 012-2z"/></svg>
                </x-slot:icon>
                <x-slot:badge>
                    <span class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">{{ $fa($videos->count()) }}</span>
                </x-slot:badge>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach($videos as $video)
                        <video controls preload="metadata" class="w-full rounded-2xl bg-black">
                            <source src="{{ asset('storage/' . $video->file_path) }}" type="{{ $video->mime_type ?? 'video/mp4' }}">
                        </video>
                    @endforeach
                </div>
            </x-ui.accordion-card>
        @endif
    </div>
@endsection
