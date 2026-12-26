<?php

declare(strict_types=1);

namespace App\Tenancy\PublicSite\Landing;

use App\Models\Tenant;
use App\Tenancy\PublicSite\PublicSiteContext;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

/**
 * Landing contribution of the Booking (appointments) module.
 *
 * All values come from live booking data: bookable services, active online
 * providers, availability rules, next free slots and configured flow. Heavy
 * lookups are cached for 60 seconds per tenant + active-module signature.
 */
class BookingLandingProvider implements LandingProvider
{
    private const ICON_CALENDAR = 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z';
    private const ICON_USERS = 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z';

    // Single source of truth for booking terminology on the landing page.
    private const TERM_SERVICE = 'سرویس';
    private const TERM_SERVICES = 'سرویس‌ها';
    private const TERM_SERVICES_EZAFE = 'سرویس‌های';
    private const TERM_SERVICES_INDEF = 'سرویس‌هایی';

    public function key(): string
    {
        return 'booking';
    }

    public function priority(): int
    {
        return 100;
    }

    public function isAvailable(Tenant $tenant, PublicSiteContext $context, array $shared): bool
    {
        try {
            return class_exists(\Modules\Booking\Entities\BookingService::class)
                && $context->hasModule('booking');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function compose(Tenant $tenant, PublicSiteContext $context, array $shared): array
    {
        $brand = $shared['brand'];
        $config = $shared['config'];
        $fa = $shared['fa'];
        $brandTitle = $brand['title'];
        $supportPhone = $brand['phone'];
        $supportEmail = $brand['email'];
        $modulesHash = (string) ($shared['modules_hash'] ?? '');

        $context->applyProviderLabels();
        $providerLabels = $context->providerLabels();
        $providerLabel = (string) ($providerLabels['provider'] ?? 'ارائه‌دهنده');
        $providerPluralLabel = (string) ($providerLabels['providers'] ?? 'ارائه‌دهندگان');

        $bookingStatus = $context->bookingStatus();
        $bookingActive = $bookingStatus === PublicSiteContext::ACTIVE;
        $bookingStatusMessage = $context->statusMessage($bookingStatus);

        $onlineProviders = collect();
        $singleProvider = false;
        if ($bookingActive) {
            try {
                $onlineProviders = $context->onlineProviders();
                $onlineProviders->each(function ($provider) {
                    if (method_exists($provider, 'loadMissing')) {
                        $provider->loadMissing(['profile', 'doctorMedia']);
                    }
                });
                $singleProvider = $onlineProviders->count() === 1;
            } catch (\Throwable $e) {
                $onlineProviders = collect();
            }
        }

        $livePayload = Cache::remember(
            'landing_live_payload:tenant:' . $tenant->id . ':' . $modulesHash,
            now()->addSeconds(60),
            fn (): array => $this->buildLivePayload((int) $tenant->id, $bookingActive, $onlineProviders)
        );

        $availableServices = collect($livePayload['top_services'] ?? []);
        $bookableServiceCount = (int) ($livePayload['bookable_count'] ?? 0);
        $minPrice = (float) ($livePayload['min_price'] ?? 0);
        $workHoursSummary = (string) ($livePayload['work_hours'] ?? '');
        $heroSlots = is_array($livePayload['hero_slots'] ?? null) ? $livePayload['hero_slots'] : [];
        $currencyLabel = (string) ($livePayload['currency_label'] ?? 'ریال');
        $paymentMethods = is_array($livePayload['payment_methods'] ?? null) ? $livePayload['payment_methods'] : [];
        $providerCount = $onlineProviders->count();

        $adminContactHours = trim((string) ($config['landing_contact_hours'] ?? ''));
        $contactHours = $adminContactHours !== '' ? $adminContactHours : $workHoursSummary;

        $bookingIndexUrl = Route::has('booking.public.index') ? route('booking.public.index') : null;
        $providersIndexUrl = Route::has('booking.public.providers') ? route('booking.public.providers') : null;

        // Live stats derived from real booking records.
        $stats = [];
        if ($bookableServiceCount > 0) {
            $stats[] = ['value' => (string) $bookableServiceCount, 'label' => self::TERM_SERVICE . ' قابل رزرو'];
        }
        if ($providerCount > 0) {
            $stats[] = ['value' => (string) $providerCount, 'label' => $providerLabel . ' فعال'];
        }
        if ($minPrice > 0) {
            $stats[] = ['value' => number_format($minPrice), 'label' => 'شروع هزینه به ' . $currencyLabel];
        }

        // Provider rows for the providers section (moved from the Blade view so
        // the section contract is self-contained). Every field is read from the
        // provider's real doctor profile and respects its visibility flags.
        $providerRows = [];
        foreach ($onlineProviders->take(3) as $provider) {
            $pProfile = $provider->profile ?? null;
            $pMedia = $provider->doctorMedia ?? collect();
            $pPhoto = $pMedia->where('type', 'photo')->sortBy('sort_order')->first();
            $pAvatar = $pPhoto ? asset('storage/' . $pPhoto->file_path) : null;
            $pName = (string) ($provider->name ?? $provider->full_name ?? ($providerLabel . ' #' . $provider->id));
            $isVisible = fn (string $section): bool => !$pProfile || !method_exists($pProfile, 'isVisible') || $pProfile->isVisible($section);

            $pClinic = ($pProfile && $isVisible('clinic_name')) ? ($pProfile->clinic_name ?? '') : '';
            $pLocation = ($pProfile && $isVisible('location'))
                ? trim(implode('، ', array_filter([$pProfile->province ?? null, $pProfile->city ?? null])))
                : '';
            $pSpecialty = ($pProfile && $isVisible('specialty')) ? trim((string) ($pProfile->specialty_text ?? '')) : '';
            $pExperience = ($pProfile && $isVisible('experience')) ? ($pProfile->experience_years ?? null) : null;
            $pRating = null;
            $pReviews = 0;
            if ($pProfile && $isVisible('stats') && $isVisible('rating')) {
                $rating = (float) ($pProfile->effective_rating ?? 0);
                if ($rating > 0) {
                    $pRating = $rating;
                    $pReviews = (int) ($pProfile->effective_reviews_count ?? 0);
                }
            }

            $cleanName = preg_replace('/^(دکتر|دكتر|Dr\.?|استاد|مهندس)\s*/u', '', trim($pName)) ?? '';
            $initial = mb_substr($cleanName !== '' ? $cleanName : $pName, 0, 1);

            $providerRows[] = [
                'name' => $pName,
                'initial' => $initial,
                'specialty' => $pSpecialty,
                'meta' => trim(implode(' · ', array_filter([$pClinic, $pLocation]))),
                'avatar_url' => $pAvatar,
                'experience_years' => $pExperience ? (int) $pExperience : null,
                'rating' => $pRating,
                'reviews_count' => $pReviews,
                'url' => route('booking.public.provider', $provider->id),
            ];
        }

        $bookingSectionEnabled = (bool) ($config['landing_show_booking'] ?? true);
        $bookingNotice = $bookingSectionEnabled && !$bookingActive && trim((string) $bookingStatusMessage) !== '';

        $bookingSection = [
            'type' => 'booking',
            'id' => 'booking',
            'title' => self::TERM_SERVICES_EZAFE . ' قابل رزرو',
            'enabled' => $bookingSectionEnabled && ($bookingActive || $bookingNotice),
            'data' => [
                'notice' => $bookingNotice ? [
                    'title' => $bookingStatusMessage,
                    'message' => $supportPhone !== ''
                        ? 'برای هماهنگی و رزرو می‌توانید در ساعات کاری با ما تماس بگیرید.'
                        : 'لطفاً بعداً دوباره مراجعه کنید.',
                ] : null,
                'empty' => $bookingActive && $availableServices->isEmpty(),
                'services' => $bookingActive ? $availableServices->all() : [],
                'currency_label' => $currencyLabel,
                'all_url' => $bookingIndexUrl,
                'all_label' => $singleProvider
                    ? 'مشاهده همه ' . self::TERM_SERVICES
                    : 'مشاهده همه ' . self::TERM_SERVICES . ' و ' . $providerPluralLabel,
            ],
        ];

        $providersSection = [
            'type' => 'providers',
            'id' => 'providers',
            'title' => $providerPluralLabel,
            'subtitle' => 'برای مشاهده جزئیات بیشتر و رزرو نوبت، ' . $providerLabel . ' مورد نظر خود را انتخاب کنید.',
            'enabled' => $bookingSectionEnabled && $bookingActive && $providerRows !== [],
            'data' => [
                'providers' => $providerRows,
                'count' => $providerCount,
                'all_url' => $providersIndexUrl,
                'all_label' => 'مشاهده همه ' . $providerPluralLabel,
            ],
        ];

        // Steps reflect the real configured booking flow and live counts.
        $stepItems = [];
        if ($bookingActive) {
            $flowSetting = 'SERVICE_FIRST';
            try {
                $flowSetting = (string) (\Modules\Booking\Entities\BookingSetting::current()->user_appointment_flow ?? 'SERVICE_FIRST');
            } catch (\Throwable $e) {
                $flowSetting = 'SERVICE_FIRST';
            }
            $flow = strtoupper($flowSetting);
            if ($flow === 'PROVIDER_FIRST') {
                $stepItems[] = [
                    'title' => 'انتخاب ' . $providerLabel,
                    'text' => $providerCount > 0
                        ? 'از میان ' . $fa($providerCount) . ' ' . $providerLabel . ' فعال، نفر مورد نظر را انتخاب کنید.'
                        : 'پروفایل ارائه‌دهنده مورد نظر را مشاهده کنید.',
                ];
                $stepItems[] = [
                    'title' => 'انتخاب ' . self::TERM_SERVICE . ' و زمان',
                    'text' => $bookableServiceCount > 0
                        ? 'از میان ' . $fa($bookableServiceCount) . ' ' . self::TERM_SERVICE . ' فعال، ' . self::TERM_SERVICE . ' و ساعت خالی دلخواه را انتخاب کنید.'
                        : self::TERM_SERVICE . ' و ساعت خالی مناسب خود را انتخاب کنید.',
                ];
            } else {
                $stepItems[] = [
                    'title' => 'انتخاب ' . self::TERM_SERVICE,
                    'text' => $bookableServiceCount > 0
                        ? 'از میان ' . $fa($bookableServiceCount) . ' ' . self::TERM_SERVICE . ' قابل رزرو، ' . self::TERM_SERVICE . ' مورد نظر را انتخاب کنید.'
                        : self::TERM_SERVICE . ' مورد نظر خود را از فهرست ' . self::TERM_SERVICES . ' انتخاب کنید.',
                ];
                $stepItems[] = [
                    'title' => 'انتخاب زمان خالی',
                    'text' => 'روز و ساعت مناسب خود را از بین زمان‌های خالی تقویم انتخاب کنید.',
                ];
            }
            $stepItems[] = [
                'title' => 'ثبت و پیگیری',
                'text' => Route::has('client.login')
                    ? 'نوبت ثبت می‌شود و وضعیت آن را می‌توانید در پرتال مراجعین پیگیری کنید.'
                    : 'اطلاعات تماس خود را ثبت کنید تا نوبت شما در سامانه ثبت شود.',
            ];
        }

        $stepsSection = [
            'type' => 'steps',
            'id' => 'how-it-works',
            'title' => 'مراحل رزرو نوبت',
            'enabled' => (bool) ($config['landing_show_steps'] ?? true) && $stepItems !== [],
            'data' => ['items' => $stepItems],
        ];

        // FAQ items built strictly from live booking facts.
        $faq = [];
        if ($bookableServiceCount > 0) {
            $names = $availableServices->take(4)->pluck('name')->filter()->values();
            $faq[] = [
                'q' => 'چه ' . self::TERM_SERVICES_INDEF . ' در ' . $brandTitle . ' قابل رزرو است؟',
                'a' => 'در حال حاضر ' . $fa($bookableServiceCount) . ' ' . self::TERM_SERVICE . ' برای رزرو آنلاین فعال است'
                    . ($names->isNotEmpty() ? ' (از جمله ' . $names->implode('، ') . ')' : '')
                    . '. فهرست کامل، زمان هر ' . self::TERM_SERVICE . ' و هزینه آن در بخش ' . self::TERM_SERVICES_EZAFE . ' قابل رزرو آمده است.',
            ];
        }
        if ($providerCount > 0) {
            $providerNames = $onlineProviders->map(fn ($p) => trim((string) ($p->name ?? $p->full_name ?? '')))->filter()->values();
            if ($providerNames->isNotEmpty()) {
                $faq[] = [
                    'q' => $providerPluralLabel . ' این مجموعه چه کسانی هستند؟',
                    'a' => $providerNames->take(4)->implode('، ')
                        . ($providerNames->count() > 4 ? ' و سایر همکاران' : '')
                        . ' (' . $fa($providerCount) . ' نفر در مجموع) امکان رزرو نوبت دارند.',
                ];
            }
        }
        if ($contactHours !== '') {
            $faq[] = [
                'q' => 'ساعات کاری ' . $brandTitle . ' چه زمانی است؟',
                'a' => 'بر اساس برنامه کاری ثبت‌شده در سامانه، ساعات کاری ' . $contactHours . ' است. نزدیک‌ترین زمان‌های خالی به‌صورت لحظه‌ای در بخش رزرو نمایش داده می‌شوند.',
            ];
        }
        if ($paymentMethods !== []) {
            $faq[] = [
                'q' => 'پرداخت هزینه رزرو چگونه انجام می‌شود؟',
                'a' => 'روش‌های پرداخت فعال ' . $brandTitle . ' عبارت‌اند از: ' . implode('، ', array_values($paymentMethods)) . '. پس از ثبت نوبت، روش پرداخت مورد نظر را انتخاب می‌کنید.',
            ];
        }
        if ($supportPhone !== '' || $supportEmail !== '') {
            $parts = [];
            if ($supportPhone !== '') {
                $parts[] = 'شماره تماس ' . $fa($supportPhone);
            }
            if ($supportEmail !== '') {
                $parts[] = 'ایمیل ' . $supportEmail;
            }
            $faq[] = [
                'q' => 'چگونه با ' . $brandTitle . ' تماس بگیرم؟',
                'a' => 'از طریق ' . implode(' یا ', $parts) . ' می‌توانید با مجموعه در ارتباط باشید.',
            ];
        }

        // Capabilities derived from real booking data.
        $features = [];
        if ($bookingActive && $bookableServiceCount > 0 && $bookingIndexUrl) {
            $features[] = [
                'icon' => 'calendar',
                'title' => 'رزرو آنلاین ' . self::TERM_SERVICES,
                'text' => $fa($bookableServiceCount) . ' ' . self::TERM_SERVICE . ' فعال با نمایش مستقیم زمان‌های خالی و هزینه',
                'url' => $bookingIndexUrl,
            ];
        }
        if ($bookingActive && $providerCount > 0 && $providersIndexUrl) {
            $features[] = [
                'icon' => 'users',
                'title' => 'انتخاب ' . $providerLabel,
                'text' => $fa($providerCount) . ' ' . $providerPluralLabel . ' فعال با پروفایل و زمان‌های قابل رزرو',
                'url' => $providersIndexUrl,
            ];
        }

        // Derived hero copy.
        $heroTitle = $bookingActive ? 'رزرو آنلاین ' . self::TERM_SERVICES_EZAFE . ' ' . $brandTitle : $brandTitle;
        $heroSubtitle = $bookingActive && $bookableServiceCount > 0
            ? 'انتخاب و رزرو مستقیم از میان ' . $fa($bookableServiceCount) . ' ' . self::TERM_SERVICE . ' فعال'
                . ($providerCount > 0 ? ' با ' . $fa($providerCount) . ' ' . $providerLabel . ' مجموعه' : '')
                . ($workHoursSummary !== '' ? '؛ ساعات کاری ' . $workHoursSummary : '') . '.'
            : '';

        // About copy from real booking facts.
        $aboutParts = [];
        if ($bookableServiceCount > 0) {
            $aboutParts[] = 'در حال حاضر ' . $fa($bookableServiceCount) . ' ' . self::TERM_SERVICE . ' برای رزرو آنلاین در ' . $brandTitle . ' فعال است';
        }
        if ($providerCount > 0) {
            $aboutParts[] = $fa($providerCount) . ' ' . $providerLabel . ' نوبت‌دهی آنلاین دارند';
        }
        if ($workHoursSummary !== '') {
            $aboutParts[] = 'ساعات کاری ' . $workHoursSummary;
        }
        $aboutText = $aboutParts !== [] ? implode('؛ ', $aboutParts) . '.' : '';

        $ctaUrl = $bookingActive ? $bookingIndexUrl : null;
        $ctaLabel = 'رزرو نوبت';

        // Hero quick-booking widget: real bookable services (with their online
        // providers), live earliest slots for the default service, and URLs to
        // fetch new slots from booking.public.earliest without a page reload.
        $quickServices = [];
        foreach (array_slice((array) ($livePayload['top_services'] ?? []), 0, 6) as $svc) {
            $svcProviders = [];
            foreach ((array) ($svc['providers'] ?? []) as $p) {
                $pid = (int) ($p['id'] ?? 0);
                if ($pid > 0) {
                    $svcProviders[] = ['id' => $pid, 'name' => (string) ($p['name'] ?? '')];
                }
            }
            if ($svcProviders === []) {
                continue;
            }
            $svcPrice = (float) ($svc['final_price'] ?? 0);
            $quickServices[] = [
                'id' => (int) $svc['id'],
                'name' => (string) $svc['name'],
                'price_label' => $svcPrice > 0 ? $fa(number_format($svcPrice)) . ' ' . $currencyLabel : 'رایگان',
                'providers' => $svcProviders,
                'earliest_url' => route('booking.public.earliest', ['service' => (int) $svc['id']]),
                'service_url' => route('booking.public.service', ['service' => (int) $svc['id']]),
            ];
        }

        $quickBooking = null;
        if ($bookingActive && $quickServices !== []) {
            $initialService = $quickServices[0];
            $serviceSlots = (array) ($livePayload['service_slots'] ?? []);
            $quickBooking = [
                'services' => $quickServices,
                'initial_service_id' => $initialService['id'],
                'initial_slots' => $serviceSlots[$initialService['id']] ?? [],
                'labels' => [
                    'loading' => 'در حال بررسی زمان‌های خالی…',
                    'empty' => 'زمان خالی برای این ' . self::TERM_SERVICE . ' در روزهای آینده پیدا نشد.',
                    'error' => 'دریافت زمان‌های خالی ناموفق بود. دوباره تلاش کنید.',
                    'retry' => 'تلاش دوباره',
                    'calendar' => 'مشاهده تقویم کامل',
                ],
            ];
        }

        $visualEnabled = (bool) ($config['landing_hero_visual_enabled'] ?? true)
            && ($heroSlots !== [] || $quickBooking !== null);

        return [
            'tagline' => $bookingActive ? 'رزرو آنلاین' : '',
            'hero' => [
                'title' => $heroTitle,
                'subtitle' => $heroSubtitle,
                'cta' => $ctaUrl ? [
                    'label' => $ctaLabel,
                    'url' => $ctaUrl,
                    'icon' => self::ICON_CALENDAR,
                    'header_label' => 'رزرو نوبت',
                ] : null,
                'visual' => $visualEnabled ? [
                    'type' => $quickBooking !== null ? 'quick_booking' : 'slots',
                    'title' => $quickBooking !== null ? 'رزرو سریع نوبت' : 'نزدیک‌ترین نوبت‌های خالی',
                    'items' => $heroSlots,
                    'quick' => $quickBooking,
                ] : null,
            ],
            'stats' => $stats,
            'sections' => [
                'booking' => $bookingSection,
                'providers' => $providersSection,
                'steps' => $stepsSection,
            ],
            'features' => $features,
            'faq' => $faq,
            'nav' => array_values(array_filter([
                $bookingSection['enabled'] && $bookingIndexUrl ? ['href' => '#booking', 'label' => self::TERM_SERVICES, 'icon' => self::ICON_CALENDAR] : null,
                $providersSection['enabled'] ? ['href' => '#providers', 'label' => $providerPluralLabel, 'icon' => self::ICON_USERS] : null,
            ])),
            'work_hours' => $workHoursSummary,
            'about_text' => $aboutText,
            'cta' => $ctaUrl ? [
                'label' => $ctaLabel,
                'url' => $ctaUrl,
                'icon' => self::ICON_CALENDAR,
                'header_label' => 'رزرو نوبت',
            ] : null,
            'cta_title' => $bookingActive ? 'رزرو آنلاین در ' . $brandTitle : null,
            'sticky_label' => $bookingActive ? 'رزرو آنلاین ' . $brandTitle : null,
            'sticky_sub_label' => $heroSlots !== []
                ? 'نزدیک‌ترین نوبت: ' . $heroSlots[0]['weekday_label'] . ' ' . $heroSlots[0]['date_label'] . '، ' . $heroSlots[0]['start_time_label']
                : null,
            'seo' => [
                'title' => $heroTitle,
                'description' => $heroSubtitle,
            ],
            // Extra keys consumed by the composer (not part of the public contract).
            '_meta' => [
                'active' => $bookingActive,
                'status' => $bookingStatus,
                'currency_label' => $currencyLabel,
            ],
        ];
    }

    /**
     * Compute all live booking facts as a plain array (cached 60s per tenant +
     * module signature): bookable services, prices, work hours, next slots.
     */
    protected function buildLivePayload(int $tenantId, bool $bookingActive, $onlineProviders): array
    {
        $payload = [
            'top_services' => [],
            'bookable_count' => 0,
            'min_price' => 0.0,
            'work_hours' => $this->workHoursSummary($tenantId),
            'hero_slots' => [],
            'service_slots' => [],
            'currency_label' => 'ریال',
            'payment_methods' => [],
        ];

        if (!$bookingActive || !class_exists(\Modules\Booking\Entities\BookingService::class)) {
            return $payload;
        }

        try {
            $bookingSettings = \Modules\Booking\Entities\BookingSetting::current();
            $currencyLabel = (($bookingSettings->currency_unit ?? 'IRT') === 'IRR') ? 'ریال' : 'تومان';
            $engine = app(\Modules\Booking\Services\BookingEngine::class);
            $providerNames = $onlineProviders->mapWithKeys(
                fn ($p) => [(int) $p->id => trim((string) ($p->name ?? $p->full_name ?? ''))]
            )->all();
            // Provider rating drives the order of providers for multi-provider
            // services (higher rated first; ties keep a stable id order).
            $providerRatings = [];
            foreach ($onlineProviders as $p) {
                $profile = $p->profile ?? null;
                $rating = 0.0;
                if ($profile) {
                    $ratingVisible = !method_exists($profile, 'isVisible')
                        || ($profile->isVisible('stats') && $profile->isVisible('rating'));
                    if ($ratingVisible) {
                        $rating = (float) ($profile->effective_rating ?? 0);
                    }
                }
                $providerRatings[(int) $p->id] = $rating;
            }

            $services = \Modules\Booking\Entities\BookingService::query()
                ->where('status', \Modules\Booking\Entities\BookingService::STATUS_ACTIVE)
                ->with(['serviceProviders' => fn ($query) => $query->where('is_active', true)])
                ->orderBy('name')
                ->get();

            $bookableRows = [];
            foreach ($services as $service) {
                $onlineProviderRows = [];
                foreach ($service->serviceProviders as $sp) {
                    if ($sp->is_active && $engine->isOnlineBookingEnabled((int) $service->id, (int) $sp->provider_user_id)) {
                        $pid = (int) $sp->provider_user_id;
                        $onlineProviderRows[] = ['id' => $pid, 'name' => $providerNames[$pid] ?? ''];
                    }
                }
                if ($onlineProviderRows === []) {
                    continue;
                }
                usort($onlineProviderRows, function (array $a, array $b) use ($providerRatings): int {
                    $byRating = ($providerRatings[$b['id']] ?? 0.0) <=> ($providerRatings[$a['id']] ?? 0.0);

                    return $byRating !== 0 ? $byRating : ($a['id'] <=> $b['id']);
                });
                $providerId = $onlineProviderRows[0]['id'];
                $bookableRows[] = [
                    'id' => (int) $service->id,
                    'name' => (string) $service->name,
                    'description' => $service->description ? (string) $service->description : null,
                    'duration_minutes' => $service->duration_minutes ? (int) $service->duration_minutes : null,
                    'final_price' => $this->servicePrice((float) $service->base_price, $bookingSettings),
                    'provider_id' => $providerId,
                    'provider_name' => $providerNames[$providerId] ?? '',
                    'providers' => $onlineProviderRows,
                ];
            }

            $prices = array_column($bookableRows, 'final_price');
            $positivePrices = array_filter($prices, fn ($p) => (float) $p > 0);
            $payload['currency_label'] = $currencyLabel;
            $payload['payment_methods'] = $this->activePaymentMethods();
            $payload['bookable_count'] = count($bookableRows);
            $payload['min_price'] = !empty($positivePrices) ? (float) min($positivePrices) : 0.0;
            $payload['top_services'] = array_slice($bookableRows, 0, 6);
            $slotData = !empty($bookableRows)
                ? $this->nextAvailableSlots($bookableRows, $engine, $currencyLabel)
                : ['hero' => [], 'per_service' => []];
            $payload['hero_slots'] = $slotData['hero'];
            $payload['service_slots'] = $slotData['per_service'];

            return $payload;
        } catch (\Throwable $e) {
            Log::warning('[BookingLandingProvider] live payload failed', [
                'tenant_id' => $tenantId,
                'error' => $e->getMessage(),
            ]);

            return $payload;
        }
    }

    /**
     * Active payment methods configured for this tenant (same settings the
     * public booking checkout and client portal read). Returns keyed labels.
     *
     * @return array<string, string>
     */
    protected function activePaymentMethods(): array
    {
        try {
            $settingsMap = app(\Modules\Settings\Services\TenantSettingsService::class)->all();
        } catch (\Throwable $e) {
            return [];
        }

        $activeRaw = $settingsMap['active_payment_methods'] ?? '[]';
        $activeMethods = is_string($activeRaw)
            ? (json_decode($activeRaw, true) ?: [])
            : (is_array($activeRaw) ? $activeRaw : []);
        if (!is_array($activeMethods)) {
            return [];
        }

        $hasOnlineGateway = false;
        foreach (['zarinpal_status', 'zibal_status', 'behpardakht_status', 'sep_status'] as $gatewayKey) {
            if (($settingsMap[$gatewayKey] ?? '') === 'active') {
                $hasOnlineGateway = true;
                break;
            }
        }

        $rawAccounts = is_string($settingsMap['bank_transfer_accounts'] ?? null)
            ? (json_decode($settingsMap['bank_transfer_accounts'], true) ?: [])
            : (is_array($settingsMap['bank_transfer_accounts'] ?? null) ? $settingsMap['bank_transfer_accounts'] : []);
        $activeAccounts = array_filter($rawAccounts, function ($acc) {
            return is_array($acc) && (!isset($acc['is_active']) || filter_var($acc['is_active'], FILTER_VALIDATE_BOOLEAN));
        });

        $methods = [];
        if (in_array('online', $activeMethods, true) && $hasOnlineGateway) {
            $methods['online'] = 'درگاه پرداخت آنلاین';
        }
        if (in_array('pos', $activeMethods, true) && ($settingsMap['pos_status'] ?? '') === 'active') {
            $methods['pos'] = 'دستگاه کارتخوان (POS)';
        }
        if (in_array('transfer', $activeMethods, true) && ($settingsMap['bank_transfer_status'] ?? '') === 'active' && !empty($activeAccounts)) {
            $methods['transfer'] = 'کارت به کارت / انتقال بانکی';
        }
        if (in_array('cod', $activeMethods, true) && ($settingsMap['cod_status'] ?? '') === 'active') {
            $methods['cod'] = 'پرداخت در محل';
        }
        if (in_array('installment', $activeMethods, true) && ($settingsMap['installment_status'] ?? '') === 'active') {
            $methods['installment'] = 'پرداخت قسطی';
        }

        return $methods;
    }

    /**
     * Final service price with the booking tax settings applied.
     */
    protected function servicePrice(float $basePrice, $bookingSettings): float
    {
        $price = $basePrice;
        if ($bookingSettings && $bookingSettings->tax_enabled) {
            $amount = (float) $bookingSettings->tax_amount;
            $price = $bookingSettings->tax_type === 'PERCENT'
                ? $price + ($price * $amount / 100)
                : $price + $amount;
        }

        return $price;
    }

    /**
     * Real working-hours summary derived from the GLOBAL availability rules for
     * this tenant (plus shared global rules with tenant_id NULL, matching
     * BookingEngine's lookup). Returns e.g. "شنبه تا پنجشنبه، ۰۹:۰۰ تا ۱۸:۰۰".
     */
    protected function workHoursSummary(?int $tenantId): string
    {
        try {
            if (!class_exists(\Modules\Booking\Entities\BookingAvailabilityRule::class)) {
                return '';
            }

            $rows = \Modules\Booking\Entities\BookingAvailabilityRule::withoutGlobalScope(\App\Tenancy\Scopes\TenantScope::class)
                ->where('scope_type', \Modules\Booking\Entities\BookingAvailabilityRule::SCOPE_GLOBAL)
                ->where(function ($q) use ($tenantId) {
                    $q->whereNull('tenant_id');
                    if ($tenantId) {
                        $q->orWhere('tenant_id', $tenantId);
                    }
                })
                ->where('is_closed', false)
                ->whereNotNull('work_start_local')
                ->whereNotNull('work_end_local')
                ->get(['weekday', 'work_start_local', 'work_end_local']);

            if ($rows->isEmpty()) {
                return '';
            }

            $byDay = [];
            foreach ($rows as $row) {
                $day = (int) $row->weekday;
                $start = substr((string) $row->work_start_local, 0, 5);
                $end = substr((string) $row->work_end_local, 0, 5);
                if (!isset($byDay[$day])) {
                    $byDay[$day] = [$start, $end];
                } else {
                    $byDay[$day][0] = min($byDay[$day][0], $start);
                    $byDay[$day][1] = max($byDay[$day][1], $end);
                }
            }
            ksort($byDay);

            $days = array_keys($byDay);
            $dayNames = [0 => 'شنبه', 1 => 'یکشنبه', 2 => 'دوشنبه', 3 => 'سه‌شنبه', 4 => 'چهارشنبه', 5 => 'پنجشنبه', 6 => 'جمعه'];
            $names = array_map(fn ($d) => $dayNames[$d] ?? (string) $d, $days);

            $isContiguous = count($days) > 1 && ($days[count($days) - 1] - $days[0] === count($days) - 1);
            if (count($days) === 7) {
                $daysLabel = 'همه روزهای هفته';
            } elseif ($isContiguous) {
                $daysLabel = $names[0] . ' تا ' . $names[count($names) - 1];
            } else {
                $daysLabel = implode('، ', $names);
            }

            $minStart = min(array_column($byDay, 0));
            $maxEnd = max(array_column($byDay, 1));
            $convert = fn ($s) => \Morilog\Jalali\CalendarUtils::convertNumbers($s);

            return $daysLabel . '، ' . $convert($minStart) . ' تا ' . $convert($maxEnd);
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Live next-available slots for each of the top bookable services: exactly
     * up to 3 slots per service, taken in provider rating order (highest rated
     * online provider first, lower rated providers only fill remaining slots).
     * Also returns the 3 soonest slots across all services for the static list.
     *
     * @return array{hero: array<int, array<string, mixed>>, per_service: array<int, array<int, array<string, mixed>>>}
     */
    protected function nextAvailableSlots(array $bookableRows, $engine, string $currencyLabel): array
    {
        $perService = [];
        $candidates = [];
        try {
            foreach (array_slice($bookableRows, 0, 6) as $service) {
                $serviceId = (int) ($service['id'] ?? 0);
                if ($serviceId <= 0) {
                    continue;
                }
                $providers = (array) ($service['providers'] ?? []);
                if ($providers === [] && !empty($service['provider_id'])) {
                    $providers = [['id' => (int) $service['provider_id'], 'name' => (string) ($service['provider_name'] ?? '')]];
                }

                $serviceRows = [];
                foreach ($providers as $provider) {
                    if (count($serviceRows) >= 3) {
                        break;
                    }
                    $providerId = (int) ($provider['id'] ?? 0);
                    if ($providerId <= 0) {
                        continue;
                    }
                    $providerName = (string) ($provider['name'] ?? '');
                    try {
                        $slots = $engine->nextAvailableSlots($serviceId, $providerId, null, 14, 3);
                    } catch (\Throwable $e) {
                        $slots = [];
                    }
                    foreach ($slots as $slot) {
                        if (count($serviceRows) >= 3) {
                            break;
                        }
                        $localDate = (string) ($slot['local_date'] ?? '');
                        $startTime = (string) ($slot['start_time'] ?? '');
                        if ($localDate === '' || $startTime === '') {
                            continue;
                        }
                        $jDate = \Morilog\Jalali\Jalalian::forge($localDate);
                        $startTimeLabel = \Morilog\Jalali\CalendarUtils::convertNumbers($startTime);
                        $timeLabel = $startTimeLabel
                            . (!empty($slot['end_time']) ? ' تا ' . \Morilog\Jalali\CalendarUtils::convertNumbers((string) $slot['end_time']) : '');
                        $price = (float) ($service['final_price'] ?? 0);

                        $row = [
                            'service_id' => $serviceId,
                            'provider_id' => $providerId,
                            'date_label' => \Morilog\Jalali\CalendarUtils::convertNumbers($jDate->format('j %B Y')),
                            'weekday_label' => $jDate->format('l'),
                            'start_time_label' => $startTimeLabel,
                            'time_label' => $timeLabel,
                            'service_name' => (string) $service['name'],
                            'provider_name' => $providerName,
                            'price_label' => $price > 0
                                ? \Morilog\Jalali\CalendarUtils::convertNumbers(number_format($price)) . ' ' . $currencyLabel
                                : 'رایگان',
                            'url' => route('booking.public.service', ['service' => $serviceId, 'provider' => $providerId]),
                        ];
                        $serviceRows[] = $row;
                        $candidates[] = ['sort_key' => (string) ($slot['start_at_utc'] ?? ($localDate . ' ' . $startTime))] + $row;
                    }
                }
                $perService[$serviceId] = $serviceRows;
            }

            usort($candidates, fn ($a, $b) => strcmp($a['sort_key'], $b['sort_key']));
            $hero = array_values(array_map(
                fn ($item) => array_diff_key($item, ['sort_key' => true]),
                array_slice($candidates, 0, 3)
            ));
        } catch (\Throwable $e) {
            $hero = [];
        }

        return ['hero' => $hero, 'per_service' => $perService];
    }
}
