@extends('themes.tenant-landing.layout')

@php
    $homepage = $homepage ?? [];
    $landing = $landing ?? [];
    $currencyLabel = $currencyLabel ?? 'ریال';
    $fa = fn ($value) => \Morilog\Jalali\CalendarUtils::convertNumbers((string) $value);
    $hasContact = trim((string) $supportPhone) !== '' || trim((string) $supportEmail) !== '';

    $bookingSection = is_array($homepage['booking_section'] ?? null) ? $homepage['booking_section'] : ['enabled' => false];
    $providersSection = is_array($homepage['providers_section'] ?? null) ? $homepage['providers_section'] : ['enabled' => false];
    $marketSection = is_array($homepage['market_section'] ?? null) ? $homepage['market_section'] : ['enabled' => false];
    $portalSection = is_array($homepage['portal_section'] ?? null) ? $homepage['portal_section'] : ['enabled' => false];

    $heroCta = is_array($homepage['hero_cta'] ?? null) && !empty($homepage['hero_cta']['url']) ? $homepage['hero_cta'] : null;
    $hasFeatures = !empty($homepage['show_features']) && !empty($homepage['features']);
    $hasFaq = !empty($homepage['show_faq']) && !empty($homepage['faq']);
    $hasTestimonials = !empty($homepage['show_testimonials']) && !empty($homepage['testimonials']);

    $heroCentered = ($homepage['hero_layout'] ?? 'split') === 'centered';
    $heroVisual = $homepage['hero_visual'] ?? ['enabled' => false, 'title' => '', 'slots' => [], 'quick' => null];
    $heroSlots = is_array($heroVisual['slots'] ?? null) ? $heroVisual['slots'] : [];
    $quickBooking = is_array($heroVisual['quick'] ?? null) ? $heroVisual['quick'] : null;
    $hasQuickBooking = $quickBooking !== null && !empty($quickBooking['services']);
    $hasHeroVisual = !empty($heroVisual['enabled']) && (!empty($heroSlots) || $hasQuickBooking);
    $visualAllUrl = $bookingSection['all_url'] ?? ($heroCta['url'] ?? null);

    $sectionIntros = $homepage['section_intros'] ?? [];
    $comparison = $homepage['comparison'] ?? ['enabled' => false, 'rows' => []];
    $steps = $homepage['steps'] ?? ['enabled' => false, 'items' => []];
    $cta = $homepage['cta'] ?? ['enabled' => false];
    $about = is_array($homepage['about'] ?? null) ? $homepage['about'] : ['title' => '', 'text' => '', 'subtitle' => '', 'quick_links' => []];
    $showAbout = (bool) ($homepage['show_about'] ?? true);
    $seo = $homepage['seo'] ?? [];
    $aboutText = trim((string) ($about['text'] ?? ''));
    $contactHours = trim((string) ($homepage['contact_hours'] ?? ''));
    $forwardArrow = 'M10 19l-7-7m0 0l7-7m-7 7h18';

    $intro = fn (string $section): array => array_merge(
        ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
        is_array($sectionIntros[$section] ?? null) ? $sectionIntros[$section] : []
    );

    try {
        $footerYear = \Morilog\Jalali\Jalalian::now()->format('Y');
    } catch (\Throwable) {
        $footerYear = date('Y');
    }
    $footerCopyright = trim((string) ($brandFooterText ?? '')) !== ''
        ? $brandFooterText
        : '© ' . $footerYear . ' ' . $brandTitle . '. تمامی حقوق محفوظ است.';
@endphp

@section('title', ($seo['og_title'] ?? '') !== '' ? $seo['og_title'] : ($homepage['hero_title'] ?? $brandTitle))

@section('meta')
    <meta name="description" content="{{ ($seo['description'] ?? '') !== '' ? $seo['description'] : ($homepage['hero_subtitle'] ?? $brandTitle) }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $brandTitle }}">
    <meta property="og:locale" content="{{ str_replace('_', '-', app()->getLocale()) }}_IR">
    <meta property="og:title" content="{{ $seo['og_title'] ?? $brandTitle }}">
    <meta property="og:description" content="{{ $seo['og_description'] ?? ($homepage['hero_subtitle'] ?? '') }}">
    <meta property="og:url" content="{{ url('/') }}">
    @if($brandLogoUrl)
        <meta property="og:image" content="{{ $brandLogoUrl }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo['og_title'] ?? $brandTitle }}">
    <meta name="twitter:description" content="{{ $seo['og_description'] ?? ($homepage['hero_subtitle'] ?? '') }}">
    @if($brandLogoUrl)
        <meta name="twitter:image" content="{{ $brandLogoUrl }}">
    @endif
    <link rel="canonical" href="{{ url('/') }}">

    @php
        $ldGraph = [array_filter([
            '@type' => 'Organization',
            'name' => $brandTitle,
            'url' => url('/'),
            'logo' => $brandLogoUrl,
        ], fn ($v) => $v !== null && $v !== '')];
        $faqEntities = $hasFaq ? collect($homepage['faq'])->filter(fn ($i) => trim((string) ($i['q'] ?? '')) !== '')->map(fn ($i) => [
            '@type' => 'Question',
            'name' => $i['q'],
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a'] ?? ''],
        ])->values()->all() : [];
        if ($faqEntities !== []) {
            $ldGraph[] = ['@type' => 'FAQPage', 'mainEntity' => $faqEntities];
        }
        $ldData = ['@context' => 'https://schema.org', '@graph' => $ldGraph];
    @endphp
    <script type="application/ld+json">{!! json_encode($ldData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endsection

@section('content')
    <div class="space-y-12 lg:space-y-16">
        {{-- 1. Hero: clean single surface, no orbs/mesh/chip, live bookable slots --}}
        <section id="hero" aria-labelledby="tenant-landing-title"
                 class="rounded-(--portal-radius) bg-white px-4 py-8 sm:px-8 sm:py-12 lg:px-12 lg:py-14 dark:bg-gray-900">
            <div class="grid items-center gap-8 {{ $hasHeroVisual && !$heroCentered ? 'lg:grid-cols-[1.05fr_0.95fr]' : 'lg:grid-cols-1' }}">
                <div class="min-w-0 {{ $heroCentered ? 'mx-auto max-w-3xl text-center' : ($hasHeroVisual ? '' : 'max-w-3xl') }}">
                    @if(trim((string) ($homepage['hero_badge'] ?? '')) !== '')
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ $homepage['hero_badge'] }}</p>
                    @endif

                    <h1 id="tenant-landing-title"
                        class="hero-in text-balance {{ trim((string) ($homepage['hero_badge'] ?? '')) !== '' ? 'mt-3' : '' }} text-3xl font-extrabold leading-[1.4] text-gray-900 sm:text-4xl lg:text-[2.75rem] dark:text-gray-50">{{ $homepage['hero_title'] ?? $brandTitle }}</h1>

                    @if(!empty($homepage['hero_subtitle']))
                        <p class="hero-in text-pretty mt-4 max-w-2xl text-base leading-8 text-gray-600 sm:text-lg dark:text-gray-300 {{ $heroCentered ? 'mx-auto' : '' }}" style="--hero-delay:80ms">
                            {{ $homepage['hero_subtitle'] }}
                        </p>
                    @endif

                    <div class="hero-in mt-7 flex flex-wrap items-center gap-3 {{ $heroCentered ? 'justify-center' : '' }}" style="--hero-delay:140ms">
                        @if($heroCta)
                            <x-portal.button :href="$heroCta['url']" size="lg" :icon="$heroCta['icon'] ?? null">{{ $heroCta['label'] }}</x-portal.button>
                        @endif
                        @include('themes.tenant-landing.partials.login-menu', [
                            'size' => 'lg',
                            'label' => ($homepage['hero_login_label'] ?? '') !== '' ? $homepage['hero_login_label'] : 'ورود به سامانه',
                        ])
                    </div>

                    @if(!empty($homepage['hero_trust_badges']))
                        <ul class="mt-6 flex flex-wrap gap-x-5 gap-y-2 text-sm text-gray-600 dark:text-gray-300 {{ $heroCentered ? 'justify-center' : '' }}">
                            @foreach($homepage['hero_trust_badges'] as $badge)
                                <li class="flex items-center gap-1.5">
                                    @include('themes.tenant-landing.partials.icon', ['name' => 'check', 'class' => 'size-4 shrink-0 text-(--portal-tint-ink)', 'strokeWidth' => 2])
                                    {{ $badge }}
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                @if($hasQuickBooking)
                    {{-- Interactive quick-booking widget: live service tabs + provider picker + earliest slots --}}
                    <div class="{{ $heroCentered ? 'mx-auto w-full max-w-2xl text-start' : '' }} border-t border-gray-100 pt-5 lg:border-s lg:border-t-0 lg:ps-8 lg:pt-0 dark:border-gray-800"
                         x-data="LandingQuickBooking({{ \Illuminate\Support\Js::from($quickBooking) }})">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">{{ $heroVisual['title'] }}</h2>
                            @if($visualAllUrl)
                                <a href="{{ $visualAllUrl }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-(--portal-tint-ink) hover:underline">همه زمان‌ها</a>
                            @endif
                        </div>

                        <div class="mt-3 flex flex-wrap gap-2" role="group" aria-label="انتخاب سرویس">
                            <template x-for="service in services" :key="'quick-svc-' + service.id">
                                <button type="button"
                                        @click="selectService(service.id)"
                                        :aria-pressed="(Number(serviceId) === Number(service.id)).toString()"
                                        class="inline-flex min-h-11 items-center rounded-full px-3.5 text-xs font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary)"
                                        :class="Number(serviceId) === Number(service.id) ? 'bg-(--portal-primary) text-(--portal-on-primary)' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                                        x-text="service.name"></button>
                            </template>
                        </div>

                        <div class="mt-2" aria-live="polite">
                            <p x-show="loading" x-cloak class="py-3.5 text-sm text-gray-600 dark:text-gray-300" x-text="labels.loading"></p>

                            <div x-show="!loading && error !== ''" x-cloak class="flex flex-wrap items-center gap-3 py-3 text-sm text-gray-700 dark:text-gray-200">
                                <span x-text="error"></span>
                                <button type="button" @click="retry()" class="inline-flex min-h-11 items-center font-semibold text-(--portal-tint-ink) hover:underline" x-text="labels.retry"></button>
                            </div>

                            <div x-show="!loading && error === '' && slots.length === 0" x-cloak class="py-3 text-sm text-gray-600 dark:text-gray-300">
                                <p x-text="labels.empty"></p>
                                <a :href="currentService ? currentService.service_url : '#'" class="mt-1 inline-flex min-h-11 items-center text-sm font-semibold text-(--portal-tint-ink) hover:underline" x-text="labels.calendar"></a>
                            </div>

                            <ul x-show="!loading && error === '' && slots.length > 0" class="divide-y divide-gray-100 dark:divide-gray-800">
                                <template x-for="(slot, index) in slots" :key="'quick-slot-' + serviceId + '-' + index">
                                    <li>
                                        <a :href="slot.url" class="group flex min-h-11 flex-col gap-1.5 py-3.5 transition-colors sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-gray-900 group-hover:text-(--portal-primary) dark:text-gray-100" x-text="slot.weekday_label + ' ' + slot.date_label + ' · ' + slot.time_label"></span>
                                                <span class="mt-0.5 block text-xs leading-6 text-gray-600 dark:text-gray-300" x-text="slot.provider_name || slot.service_name"></span>
                                            </span>
                                            <span class="flex shrink-0 items-center gap-1.5 text-xs font-semibold text-(--portal-tint-ink)">
                                                <span x-text="slot.price_label"></span>
                                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $forwardArrow }}"/></svg>
                                            </span>
                                        </a>
                                    </li>
                                </template>
                            </ul>

                            <noscript>
                                <ul class="divide-y divide-gray-100 dark:divide-gray-800">
                                    @foreach(($quickBooking['initial_slots'] ?? []) as $slot)
                                        <li>
                                            <a href="{{ $slot['url'] }}" class="group flex min-h-11 flex-col gap-1.5 py-3.5 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                                <span class="min-w-0">
                                                    <span class="block text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $slot['weekday_label'] }} {{ $slot['date_label'] }} · {{ $slot['time_label'] }}</span>
                                                    <span class="mt-0.5 block text-xs leading-6 text-gray-600 dark:text-gray-300">{{ $slot['provider_name'] ?: $slot['service_name'] }}</span>
                                                </span>
                                                <span class="flex shrink-0 items-center gap-1.5 text-xs font-semibold text-(--portal-tint-ink)">
                                                    <span>{{ $slot['price_label'] }}</span>
                                                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $forwardArrow }}"/></svg>
                                                </span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </noscript>
                        </div>
                    </div>
                @elseif($hasHeroVisual)
                    {{-- Live slots list (flat, no floating glass or nested stat tiles) --}}
                    <div class="{{ $heroCentered ? 'mx-auto w-full max-w-2xl text-start' : '' }} border-t border-gray-100 pt-5 lg:border-s lg:border-t-0 lg:ps-8 lg:pt-0 dark:border-gray-800">
                        <div class="flex items-center justify-between gap-3">
                            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">{{ $heroVisual['title'] }}</h2>
                            @if($visualAllUrl)
                                <a href="{{ $visualAllUrl }}" class="inline-flex min-h-11 items-center text-xs font-semibold text-(--portal-tint-ink) hover:underline">همه زمان‌ها</a>
                            @endif
                        </div>
                        <ul class="mt-2 divide-y divide-gray-100 dark:divide-gray-800">
                            @foreach($heroSlots as $slot)
                                <li>
                                    <a href="{{ $slot['url'] }}"
                                       class="group flex min-h-11 flex-col gap-1.5 py-3.5 transition-colors sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold text-gray-900 group-hover:text-(--portal-primary) dark:text-gray-100">{{ $slot['service_name'] }}</span>
                                            <span class="mt-0.5 block text-xs leading-6 text-gray-600 dark:text-gray-300">{{ $slot['weekday_label'] }} {{ $slot['date_label'] }} · {{ $slot['time_label'] }}@if(($slot['provider_name'] ?? '') !== '') · {{ $slot['provider_name'] }}@endif</span>
                                        </span>
                                        <span class="flex shrink-0 items-center gap-1.5 text-xs font-semibold text-(--portal-tint-ink)">
                                            <span>{{ $slot['price_label'] }}</span>
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $forwardArrow }}"/></svg>
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        </section>

        {{-- 1.5 Live stats band (real system numbers, equal columns with dividers) --}}
        @if(!empty($homepage['stats']))
            <section id="stats" aria-label="آمار سامانه" class="rounded-(--portal-radius) bg-white p-5 sm:p-8 dark:bg-gray-900">
                <div class="grid grid-cols-3">
                    @foreach($homepage['stats'] as $stat)
                        @php
                            $statValue = trim((string) ($stat['value'] ?? ''));
                            $toAsciiDigits = fn ($v) => strtr((string) $v, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
                            $statAscii = $toAsciiDigits($statValue);
                            $statNumeric = preg_match('/^\d+$/', $statAscii) === 1 ? $statAscii : null;
                        @endphp
                        <div class="flex flex-col items-center justify-center gap-1.5 px-2 text-center {{ !$loop->first ? 'border-s border-gray-100 dark:border-gray-800' : '' }}">
                            <p class="text-xl font-bold text-gray-900 sm:text-3xl dark:text-gray-50" @if($statNumeric) data-count="{{ $statNumeric }}" @endif>{{ $fa($statValue) }}</p>
                            <p class="text-xs leading-5 text-gray-600 sm:text-sm dark:text-gray-400">{{ $stat['label'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 2. Booking services (white surface, flat rows, no card-in-card) --}}
        @if(!empty($bookingSection['enabled']))
            <section id="booking" class="scroll-mt-24 rounded-(--portal-radius) bg-white p-5 sm:p-8 dark:bg-gray-900">
                @include('themes.tenant-landing.partials.section-heading', ['intro' => $intro('booking'), 'align' => 'start'])

                @if(!empty($bookingSection['notice']))
                    <div class="mt-6">
                        <x-portal.alert tone="warning" :title="$bookingSection['notice']['title'] ?? ''" role="alert">
                            {{ $bookingSection['notice']['message'] ?? 'لطفاً بعداً دوباره مراجعه کنید.' }}
                        </x-portal.alert>
                    </div>
                @elseif(!empty($bookingSection['empty']) || empty($bookingSection['services']))
                    <div class="mt-6">
                        <x-portal.empty-state title="سرویسی برای رزرو ثبت نشده است"
                                              icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                            در حال حاضر امکان رزرو آنلاین وجود ندارد. لطفاً بعداً دوباره مراجعه کنید.
                        </x-portal.empty-state>
                    </div>
                @else
                    @php $bookingCurrency = ($bookingSection['currency_label'] ?? '') !== '' ? $bookingSection['currency_label'] : $currencyLabel; @endphp
                    <div class="mt-6 grid grid-cols-1 gap-x-10 border-t border-gray-100 md:grid-cols-2 dark:border-gray-800">
                        @foreach($bookingSection['services'] as $service)
                            @php $price = (float) ($service['final_price'] ?? 0); @endphp
                            <div class="border-b border-gray-100 py-5 dark:border-gray-800">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <h3 class="min-w-0 flex-1 text-base font-bold leading-7 text-gray-900 dark:text-gray-100">{{ $service['name'] ?? '' }}</h3>
                                    @if(!empty($service['duration_minutes']))
                                        <span class="shrink-0 text-xs text-gray-600 dark:text-gray-400">{{ $fa($service['duration_minutes']) }} دقیقه</span>
                                    @endif
                                </div>
                                @if(!empty($service['description']))
                                    <p class="text-pretty mt-1.5 line-clamp-2 text-sm leading-6 text-gray-600 dark:text-gray-300">{{ $service['description'] }}</p>
                                @endif
                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
                                    <x-portal.amount label="هزینه رزرو"
                                                     :value="$price > 0 ? $fa(number_format($price)) : 'رایگان'"
                                                     :currency="$price > 0 ? $bookingCurrency : null"
                                                     size="sm" />
                                    <x-portal.button :href="route('booking.public.service', $service['id'])" size="md"
                                                     icon="{{ $forwardArrow }}" icon-position="end">انتخاب و رزرو</x-portal.button>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    @if(!empty($bookingSection['all_url']))
                        <div class="mt-6 flex justify-start">
                            <x-portal.button :href="$bookingSection['all_url']" variant="secondary" size="md"
                                             icon="{{ $forwardArrow }}" icon-position="end">{{ ($bookingSection['all_label'] ?? '') !== '' ? $bookingSection['all_label'] : 'مشاهده همه سرویس‌ها' }}</x-portal.button>
                        </div>
                    @endif
                @endif
            </section>
        @endif

        {{-- 2.5 Providers (flat rows with real photos/avatars and real profile facts) --}}
        @if(!empty($providersSection['enabled']) && !empty($providersSection['providers']))
            <section id="providers" class="scroll-mt-24">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="max-w-2xl">
                        <h2 class="text-xl font-bold text-gray-900 sm:text-2xl dark:text-gray-100">{{ $providersSection['title'] ?? '' }}</h2>
                        @if(trim((string) ($providersSection['subtitle'] ?? '')) !== '')
                            <p class="text-pretty mt-2 text-sm leading-7 text-gray-600 dark:text-gray-400">{{ $providersSection['subtitle'] }}</p>
                        @endif
                    </div>
                    @if(($providersSection['count'] ?? 0) > 1 && !empty($providersSection['all_url']))
                        <x-portal.button :href="$providersSection['all_url']" variant="secondary" size="md"
                                         icon="{{ $forwardArrow }}" icon-position="end">{{ $providersSection['all_label'] ?? '' }}</x-portal.button>
                    @endif
                </div>

                <div class="mt-6 grid grid-cols-1 gap-x-8 gap-y-8 md:grid-cols-2">
                    @foreach($providersSection['providers'] as $provider)
                        <article class="flex items-start gap-4 border-t border-gray-200 pt-5 dark:border-gray-800">
                            @if(!empty($provider['avatar_url']))
                                <img src="{{ $provider['avatar_url'] }}" alt="{{ $provider['name'] ?? '' }}" width="80" height="80" loading="lazy" decoding="async" class="size-20 shrink-0 rounded-2xl object-cover">
                            @else
                                <span class="grid size-20 shrink-0 place-items-center rounded-2xl bg-(--portal-tint) text-2xl font-bold text-(--portal-tint-ink)" aria-hidden="true">{{ $provider['initial'] ?? '—' }}</span>
                            @endif
                            <div class="min-w-0 flex-1">
                                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">{{ $provider['name'] ?? '' }}</h3>
                                @if(!empty($provider['specialty']))
                                    <p class="mt-0.5 text-sm text-(--portal-tint-ink)">{{ $provider['specialty'] }}</p>
                                @endif
                                @if(!empty($provider['meta']))
                                    <p class="mt-1 text-xs leading-5 text-gray-600 dark:text-gray-400">{{ $provider['meta'] }}</p>
                                @endif
                                @if(!empty($provider['rating']) || !empty($provider['experience_years']))
                                    <p class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600 dark:text-gray-300">
                                        @if(!empty($provider['rating']))
                                            <span class="inline-flex items-center gap-1">
                                                @include('themes.tenant-landing.partials.icon', ['name' => 'star', 'class' => 'size-3.5 shrink-0 text-amber-500', 'strokeWidth' => 1.8])
                                                <span class="font-semibold text-gray-900 dark:text-gray-100">{{ $fa(number_format((float) $provider['rating'], 1)) }}</span>
                                                <span>از ۵@if(!empty($provider['reviews_count'])) · {{ $fa($provider['reviews_count']) }} نظر@endif</span>
                                            </span>
                                        @endif
                                        @if(!empty($provider['experience_years']))
                                            <span class="inline-flex items-center gap-1">
                                                @include('themes.tenant-landing.partials.icon', ['name' => 'check', 'class' => 'size-3.5 shrink-0 text-(--portal-tint-ink)', 'strokeWidth' => 2.2])
                                                <span>{{ $fa($provider['experience_years']) }} سال سابقه</span>
                                            </span>
                                        @endif
                                    </p>
                                @endif
                                @if(!empty($provider['url']))
                                    <a href="{{ $provider['url'] }}" class="mt-1 inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-(--portal-tint-ink) hover:underline">
                                        مشاهده پروفایل و نوبت‌دهی
                                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $forwardArrow }}"/></svg>
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 2.6 Market (shop module; only when active with a public shop URL) --}}
        @if(!empty($marketSection['enabled']))
            <section id="market" class="scroll-mt-24">
                <div class="flex flex-col gap-5 border-t border-gray-100 pt-6 sm:flex-row sm:items-end sm:justify-between dark:border-gray-800">
                    <div class="max-w-2xl">
                        @include('themes.tenant-landing.partials.section-heading', ['intro' => $intro('market'), 'align' => 'start'])
                    </div>
                    @if(!empty($marketSection['url']))
                        <x-portal.button :href="$marketSection['url']" size="md" icon="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z">{{ ($marketSection['label'] ?? '') !== '' ? $marketSection['label'] : 'مشاهده فروشگاه' }}</x-portal.button>
                    @endif
                </div>
            </section>
        @endif

        {{-- 2.7 Patient portal (clients module; presence fallback for non-booking tenants) --}}
        @if(!empty($portalSection['enabled']))
            <section id="portal" class="scroll-mt-24">
                <div class="grid gap-8 border-t border-gray-100 pt-6 lg:grid-cols-[0.9fr_1.1fr] dark:border-gray-800">
                    <div>
                        @include('themes.tenant-landing.partials.section-heading', ['intro' => $intro('portal'), 'align' => 'start'])
                        @if(!empty($portalSection['url']))
                            <div class="mt-5">
                                <x-portal.button :href="$portalSection['url']" size="md" icon="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">{{ ($portalSection['label'] ?? '') !== '' ? $portalSection['label'] : 'ورود به پرتال' }}</x-portal.button>
                            </div>
                        @endif
                    </div>
                    @if(!empty($portalSection['items']))
                        <ul class="divide-y divide-gray-100 border-y border-gray-100 dark:divide-gray-800 dark:border-gray-800">
                            @foreach($portalSection['items'] as $portalItem)
                                <li class="flex min-h-11 items-center gap-2.5 py-3 text-sm font-medium text-gray-800 dark:text-gray-200">
                                    @include('themes.tenant-landing.partials.icon', ['name' => 'check', 'class' => 'size-4 shrink-0 text-(--portal-tint-ink)', 'strokeWidth' => 2.5])
                                    <span>{{ $portalItem }}</span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        @endif

        {{-- 3. Capabilities (white surface, dynamic from real active tenant features) --}}
        @if($hasFeatures)
            <section id="features" class="scroll-mt-24 rounded-(--portal-radius) bg-white p-5 sm:p-8 dark:bg-gray-900">
                @include('themes.tenant-landing.partials.section-heading', ['intro' => $intro('features'), 'align' => 'start'])

                @php
                    $featureCount = count($homepage['features']);
                    $featureGridClass = match (true) {
                        $featureCount <= 1 => 'grid-cols-1 max-w-2xl',
                        $featureCount === 2 => 'grid-cols-1 sm:grid-cols-2',
                        default => 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3',
                    };
                @endphp
                <div class="mt-6 grid gap-x-10 gap-y-6 {{ $featureGridClass }}">
                    @foreach($homepage['features'] as $feature)
                        <div class="border-t border-gray-200 pt-4 dark:border-gray-800">
                            @if(!empty($feature['url']))
                                <h3 class="text-base font-bold leading-7 text-gray-900 dark:text-gray-100">
                                    <a href="{{ $feature['url'] }}" class="inline-flex min-h-11 items-center transition-colors hover:text-(--portal-primary)">{{ $feature['title'] ?? '' }}</a>
                                </h3>
                            @else
                                <h3 class="text-base font-bold leading-7 text-gray-900 dark:text-gray-100">{{ $feature['title'] ?? '' }}</h3>
                            @endif
                            <p class="text-pretty mt-1.5 text-sm leading-7 text-gray-600 dark:text-gray-300">{{ $feature['text'] ?? '' }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- 4. Comparison (only renders when admin configured rows; mobile labels shown) --}}
        @if(!empty($comparison['enabled']) && !empty($comparison['rows']))
            <section id="comparison" class="scroll-mt-24">
                @include('themes.tenant-landing.partials.section-heading', ['intro' => $intro('comparison'), 'align' => 'start'])

                @php
                    $beforeTitle = ($comparison['before_title'] ?? '') !== '' ? $comparison['before_title'] : 'روش معمولی';
                    $afterTitle = ($comparison['after_title'] ?? '') !== '' ? $comparison['after_title'] : ('با ' . $brandTitle);
                @endphp
                <div class="mt-6 border-t border-gray-200 dark:border-gray-700">
                    <div class="hidden grid-cols-3 gap-4 py-3 text-sm font-bold text-gray-700 sm:grid dark:text-gray-300">
                        <span>امکان</span>
                        <span>{{ $beforeTitle }}</span>
                        <span class="text-(--portal-tint-ink)">{{ $afterTitle }}</span>
                    </div>
                    <div class="divide-y divide-gray-100 dark:divide-gray-800">
                        @foreach($comparison['rows'] as $row)
                            <div class="grid grid-cols-1 gap-3 py-4 sm:grid-cols-3 sm:items-center sm:gap-4">
                                <p class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $row['title'] ?? '' }}</p>
                                <div>
                                    <span class="mb-0.5 block text-xs font-semibold text-gray-500 sm:hidden dark:text-gray-400">{{ $beforeTitle }}</span>
                                    <p class="text-pretty text-sm leading-7 text-gray-600 dark:text-gray-300">{{ $row['before'] ?? '' }}</p>
                                </div>
                                <div>
                                    <span class="mb-0.5 block text-xs font-semibold text-(--portal-tint-ink) sm:hidden">{{ $afterTitle }}</span>
                                    <p class="flex items-start gap-2 text-pretty text-sm font-medium leading-7 text-(--portal-tint-ink)">
                                        @include('themes.tenant-landing.partials.icon', ['name' => 'check', 'class' => 'mt-1.5 size-4 shrink-0', 'strokeWidth' => 2.5])
                                        <span>{{ $row['after'] ?? '' }}</span>
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 5. Steps (derived from real booking flow, flat numbered list) --}}
        @if(!empty($steps['enabled']) && !empty($steps['items']))
            <section id="how-it-works" class="scroll-mt-24">
                @include('themes.tenant-landing.partials.section-heading', ['intro' => $intro('steps'), 'align' => 'start'])

                <ol class="mt-6 grid grid-cols-1 gap-x-10 gap-y-6 sm:grid-cols-3">
                    @foreach($steps['items'] as $step)
                        <li class="border-t border-gray-200 pt-4 dark:border-gray-800">
                            <span class="text-sm font-bold text-(--portal-tint-ink)">گام {{ $fa($loop->iteration) }}</span>
                            <h3 class="mt-2 text-base font-bold text-gray-900 dark:text-gray-100">{{ $step['title'] ?? '' }}</h3>
                            <p class="text-pretty mt-1.5 text-sm leading-7 text-gray-600 dark:text-gray-300">{{ $step['text'] ?? '' }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif

        {{-- 6. FAQ (white surface, real dynamic Q&A, hairline accordion, large tap area) --}}
        @if($hasFaq)
            <section id="faq" class="scroll-mt-24 rounded-(--portal-radius) bg-white p-5 sm:p-8 dark:bg-gray-900">
                <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
                    <div>
                        @include('themes.tenant-landing.partials.section-heading', ['intro' => $intro('faq'), 'align' => 'start'])
                        @if($hasContact && $supportPhone !== '')
                            <div class="mt-4">
                                <x-portal.button :href="'tel:' . preg_replace('/[^0-9+]/', '', $supportPhone)" variant="secondary" size="md"
                                                 icon="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z">تماس با مجموعه</x-portal.button>
                            </div>
                        @endif
                    </div>
                    <div class="divide-y divide-gray-100 border-y border-gray-100 dark:divide-gray-800 dark:border-gray-800">
                        @foreach($homepage['faq'] as $item)
                            @if(trim((string) ($item['q'] ?? '')) !== '' || trim((string) ($item['a'] ?? '')) !== '')
                                <div x-data="{ open: false }" class="py-1">
                                    <button type="button"
                                            @click="open = !open"
                                            :aria-expanded="open.toString()"
                                            aria-controls="landing-faq-panel-{{ $loop->index }}"
                                            class="flex min-h-11 w-full cursor-pointer items-center justify-between gap-4 py-3 text-start text-sm font-semibold text-gray-900 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:text-gray-100">
                                        <span>{{ $item['q'] ?? '' }}</span>
                                        <svg class="size-4 shrink-0 text-gray-500 transition-transform duration-300 ease-out motion-reduce:transition-none dark:text-gray-400" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div id="landing-faq-panel-{{ $loop->index }}"
                                         x-cloak
                                         class="grid transition-[grid-template-rows] duration-300 ease-out motion-reduce:transition-none"
                                         :class="open ? 'grid-rows-[1fr]' : 'grid-rows-[0fr]'">
                                        <div class="overflow-hidden" :inert="!open">
                                            <p class="text-pretty max-w-2xl pb-3 text-sm leading-7 text-gray-600 dark:text-gray-300">{{ $item['a'] ?? '' }}</p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 7. Testimonials (only when real testimonials are configured) --}}
        @if($hasTestimonials)
            <section id="testimonials" class="scroll-mt-24" aria-labelledby="testimonials-title">
                <div class="grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
                    <div class="lg:pt-1">
                        <div id="testimonials-title">
                            @include('themes.tenant-landing.partials.section-heading', ['intro' => $intro('testimonials'), 'align' => 'start'])
                        </div>
                    </div>
                    <div class="grid gap-x-8 gap-y-6 sm:grid-cols-2">
                        @foreach($homepage['testimonials'] as $item)
                            <figure class="flex flex-col border-t border-gray-200 pt-5 dark:border-gray-800">
                                <div class="flex items-center gap-0.5 text-amber-500" role="img" aria-label="{{ $fa((int) ($item['rating'] ?? 0)) }} از ۵ ستاره">
                                    @for($i = 1; $i <= 5; $i++)
                                        <svg class="size-3.5 {{ $i <= (int) ($item['rating'] ?? 0) ? '' : 'text-gray-200 dark:text-gray-700' }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    @endfor
                                </div>
                                <blockquote class="text-pretty mt-3 flex-1 text-sm leading-7 text-gray-700 dark:text-gray-200">{{ $item['text'] }}</blockquote>
                                <figcaption class="mt-4 text-sm font-bold text-gray-900 dark:text-gray-100">
                                    {{ $item['name'] !== '' ? $item['name'] : 'مراجع' }}
                                    @if(trim((string) ($item['role'] ?? '')) !== '')
                                        <span class="ms-2 text-xs font-normal text-gray-600 dark:text-gray-400">{{ $item['role'] }}</span>
                                    @endif
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- 8. Final CTA band (clean dark surface, primary provider drives the action) --}}
        @if(!empty($cta['enabled']))
            <section id="start" class="scroll-mt-24 rounded-(--portal-radius) bg-gray-900 p-6 text-white sm:p-10 dark:bg-gray-900 dark:ring-1 dark:ring-white/10">
                <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="max-w-2xl">
                        @if(trim((string) ($cta['eyebrow'] ?? '')) !== '')
                            <p class="text-sm font-medium text-gray-300">{{ $cta['eyebrow'] }}</p>
                        @endif
                        <h2 class="text-balance text-2xl font-bold leading-snug {{ trim((string) ($cta['eyebrow'] ?? '')) !== '' ? 'mt-2' : '' }} sm:text-3xl">{{ $cta['title'] ?? '' }}</h2>
                        @if(trim((string) ($cta['subtitle'] ?? '')) !== '')
                            <p class="text-pretty mt-2 text-base leading-8 text-gray-300">{{ $cta['subtitle'] }}</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-3">
                        @if(!empty($cta['primary_url']))
                            <x-portal.button :href="$cta['primary_url']" size="lg" variant="surface">{{ ($cta['primary_label'] ?? '') !== '' ? $cta['primary_label'] : 'شروع کنید' }}</x-portal.button>
                        @endif
                        @include('themes.tenant-landing.partials.login-menu', [
                            'size' => 'lg',
                            'variant' => 'secondary',
                            'label' => ($cta['secondary_label'] ?? '') !== '' ? $cta['secondary_label'] : 'ورود به سامانه',
                        ])
                    </div>
                </div>
            </section>
        @endif

        {{-- 9. About + contact + footer: ONE surface, no card-in-card, real contact/hours --}}
        @if($showAbout)
            <section id="about-contact" class="scroll-mt-24 rounded-(--portal-radius) bg-white p-5 sm:p-8 dark:bg-gray-900" aria-labelledby="about-contact-title">
                <div class="grid gap-8 lg:grid-cols-5 lg:gap-10">
                    <div class="lg:col-span-3">
                        <h2 id="about-contact-title" class="text-balance text-xl font-bold text-gray-900 sm:text-2xl dark:text-gray-100">
                            {{ $about['title'] ?? ('درباره ' . $brandTitle) }}
                        </h2>
                        @if($aboutText !== '')
                            <p class="text-pretty mt-3 max-w-[62ch] text-sm leading-7 text-gray-600 dark:text-gray-300">{{ $aboutText }}</p>
                        @endif
                        @if(trim((string) ($about['subtitle'] ?? '')) !== '')
                            <p class="text-pretty mt-2 max-w-[62ch] text-sm leading-7 text-gray-600 dark:text-gray-300">{{ $about['subtitle'] }}</p>
                        @endif

                        <div class="mt-6 flex flex-wrap gap-3">
                            @if(!empty($bookingSection['enabled']) && !empty($bookingSection['all_url']))
                                <x-portal.button :href="$bookingSection['all_url']" size="md" icon="{{ $forwardArrow }}" icon-position="end">مشاهده سرویس‌های قابل رزرو</x-portal.button>
                            @elseif($heroCta)
                                <x-portal.button :href="$heroCta['url']" size="md" :icon="$heroCta['icon'] ?? null">{{ $heroCta['label'] }}</x-portal.button>
                            @endif
                            @if($hasContact && $supportPhone !== '')
                                <x-portal.button :href="'tel:' . preg_replace('/[^0-9+]/', '', $supportPhone)" variant="secondary" size="md"
                                                 icon="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z">تماس تلفنی</x-portal.button>
                            @endif
                        </div>
                    </div>

                    <div class="border-t border-gray-100 pt-6 lg:col-span-2 lg:border-s lg:border-t-0 lg:ps-8 lg:pt-0 dark:border-gray-800">
                        <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">راه‌های ارتباطی</h3>
                        @if($hasContact)
                            <dl class="mt-3 space-y-4">
                                @if($supportPhone !== '')
                                    <div class="flex items-center gap-3">
                                        <span class="shrink-0 text-gray-500 dark:text-gray-400" aria-hidden="true">
                                            @include('themes.tenant-landing.partials.icon', ['name' => 'phone', 'class' => 'size-5'])
                                        </span>
                                        <div class="min-w-0">
                                            <dt class="text-xs text-gray-500 dark:text-gray-400">تلفن تماس</dt>
                                            <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}" dir="ltr" class="inline-flex min-h-11 items-center text-base font-semibold text-gray-900 transition-colors hover:text-(--portal-primary) dark:text-gray-100">{{ $fa($supportPhone) }}</a></dd>
                                        </div>
                                    </div>
                                @endif
                                @if($supportEmail !== '')
                                    <div class="flex items-center gap-3">
                                        <span class="shrink-0 text-gray-500 dark:text-gray-400" aria-hidden="true">
                                            @include('themes.tenant-landing.partials.icon', ['name' => 'mail', 'class' => 'size-5'])
                                        </span>
                                        <div class="min-w-0">
                                            <dt class="text-xs text-gray-500 dark:text-gray-400">ایمیل</dt>
                                            <dd><a href="mailto:{{ $supportEmail }}" dir="ltr" class="inline-flex min-h-11 max-w-full items-center truncate text-sm font-semibold text-gray-900 transition-colors hover:text-(--portal-primary) dark:text-gray-100">{{ $supportEmail }}</a></dd>
                                        </div>
                                    </div>
                                @endif
                            </dl>
                        @else
                            <p class="mt-2 text-sm leading-7 text-gray-600 dark:text-gray-300">برای هماهنگی و پشتیبانی، از طریق راه‌های ارتباطی مجموعه اقدام کنید.</p>
                        @endif

                        @if($contactHours !== '')
                            <p class="mt-4 flex items-center gap-2 border-t border-gray-100 pt-4 text-sm leading-7 text-gray-600 dark:border-gray-800 dark:text-gray-300">
                                @include('themes.tenant-landing.partials.icon', ['name' => 'clock', 'class' => 'size-4 shrink-0'])
                                <span>{{ $contactHours }}</span>
                            </p>
                        @endif

                        @if(!empty($about['quick_links']))
                            <div class="mt-4 border-t border-gray-100 pt-4 dark:border-gray-800">
                                <h3 class="text-sm font-bold text-gray-700 dark:text-gray-200">دسترسی سریع</h3>
                                <div class="mt-1 flex flex-wrap gap-x-5 gap-y-0 text-sm">
                                    @foreach($about['quick_links'] as $link)
                                        <a href="{{ $link['href'] }}" class="inline-flex min-h-11 items-center text-gray-700 transition-colors hover:text-(--portal-primary) dark:text-gray-200">{{ $link['label'] }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </section>
        @endif
    </div>
@endsection

@section('footer')
    @php
        $footerLinks = is_array($about['quick_links'] ?? null) ? $about['quick_links'] : [];
        if ($showAbout) {
            $footerLinks[] = ['href' => '#about-contact', 'label' => 'درباره و تماس'];
        }
        $footerContainer = match ($homepage['container_width'] ?? 'standard') {
            'compact' => 'max-w-5xl',
            'wide' => 'max-w-[1440px]',
            default => 'max-w-7xl',
        };
        $footerLogoIcon = match ($landing['primary'] ?? '') {
            'booking' => 'calendar',
            'market' => 'shop',
            default => 'sparkles',
        };
    @endphp
    <footer class="mt-12 bg-(--landing-ink) text-gray-100">
        <div class="mx-auto {{ $footerContainer }} px-4 py-10 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-2.5">
                        @if($brandLogoUrl)
                            <img src="{{ $brandLogoUrl }}" alt="{{ $brandTitle }}" width="36" height="36" class="size-9 shrink-0 rounded-full object-cover">
                        @else
                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-white/10 text-white" aria-hidden="true">
                                @include('themes.tenant-landing.partials.icon', ['name' => $footerLogoIcon, 'class' => 'size-4.5'])
                            </span>
                        @endif
                        <span class="text-base font-bold text-white">{{ $brandTitle }}</span>
                    </a>
                    @if(trim((string) ($landing['tagline'] ?? '')) !== '')
                        <p class="mt-2 text-sm leading-7 text-gray-300">{{ $landing['tagline'] }}</p>
                    @endif
                </div>

                @if($footerLinks !== [])
                    <nav aria-label="دسترسی سریع">
                        <h2 class="text-sm font-bold text-white">دسترسی سریع</h2>
                        <ul class="mt-2 space-y-0.5">
                            @foreach($footerLinks as $link)
                                <li>
                                    <a href="{{ $link['href'] }}" class="inline-flex min-h-11 items-center text-sm text-gray-300 transition-colors hover:text-white hover:underline">{{ $link['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endif

                @if($hasContact || $contactHours !== '')
                    <div>
                        <h2 class="text-sm font-bold text-white">ارتباط با ما</h2>
                        <ul class="mt-2 space-y-1 text-sm">
                            @if($supportPhone !== '')
                                <li>
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $supportPhone) }}" dir="ltr" class="inline-flex min-h-11 items-center text-gray-300 transition-colors hover:text-white">{{ $fa($supportPhone) }}</a>
                                </li>
                            @endif
                            @if($supportEmail !== '')
                                <li>
                                    <a href="mailto:{{ $supportEmail }}" dir="ltr" class="inline-flex min-h-11 max-w-full items-center truncate text-gray-300 transition-colors hover:text-white">{{ $supportEmail }}</a>
                                </li>
                            @endif
                            @if($contactHours !== '')
                                <li class="flex items-start gap-2 py-2 text-gray-300">
                                    @include('themes.tenant-landing.partials.icon', ['name' => 'clock', 'class' => 'mt-0.5 size-4 shrink-0'])
                                    <span>{{ $contactHours }}</span>
                                </li>
                            @endif
                        </ul>
                    </div>
                @endif
            </div>

            <div class="mt-8 border-t border-white/10 pt-5 text-xs text-gray-400">
                <p>{{ $footerCopyright }}</p>
            </div>
        </div>
    </footer>
@endsection
