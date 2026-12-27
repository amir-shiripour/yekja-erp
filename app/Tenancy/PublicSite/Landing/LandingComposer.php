<?php

declare(strict_types=1);

namespace App\Tenancy\PublicSite\Landing;

use App\Models\Tenant;
use App\Tenancy\PublicSite\PublicSiteContext;
use Illuminate\Support\Facades\Log;

/**
 * Composes the public tenant landing page from module landing providers.
 *
 * The page is module-agnostic: every active module that registers a provider
 * contributes sections/hero/CTA data; admin settings (landing_*) override copy
 * and toggles. When no module provides public content, the always-available
 * PresenceLandingProvider renders a coherent brand/about/contact page.
 */
class LandingComposer
{
    private const ICON_USER = 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z';

    /**
     * @return array<string, mixed> view data for the tenant-landing theme
     */
    public function compose(Tenant $tenant): array
    {
        // 1. Brand identity (tenant branding → portal branding → fallbacks).
        $branding = is_array($tenant->branding) ? $tenant->branding : [];
        $portalBranding = ['title' => ''];
        $portalAppearance = ['logo_url' => ''];
        try {
            $portalCfg = app(\Modules\Clients\App\Services\ClientPortalConfigService::class);
            $portalBranding = $portalCfg->branding();
            $portalAppearance = $portalCfg->appearance();
        } catch (\Throwable $e) {
        }

        $brandTitle = trim((string) ($branding['brand_title'] ?? ''));
        if ($brandTitle === '') {
            $brandTitle = trim((string) ($portalBranding['title'] ?? ''));
        }
        if ($brandTitle === '') {
            $brandTitle = (string) ($tenant->name ?: config('app.name', 'سامانه'));
        }

        $brandLogo = trim((string) ($branding['brand_logo'] ?? ''));
        $brandLogoUrl = null;
        if ($brandLogo !== '') {
            $brandLogoUrl = preg_match('#^https?://#i', $brandLogo) ? $brandLogo : asset('storage/' . ltrim($brandLogo, '/'));
        } elseif (!empty($portalAppearance['logo_url'])) {
            $brandLogoUrl = (string) $portalAppearance['logo_url'];
            if (str_starts_with($brandLogoUrl, '/') && !str_starts_with($brandLogoUrl, '//')) {
                $brandLogoUrl = url($brandLogoUrl);
            }
        }

        $brandColor = trim((string) ($branding['brand_primary_color'] ?? ''));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $brandColor)) {
            $brandColor = null;
        }

        $resolveSetting = function (string $key, $default) use ($tenant) {
            try {
                $value = $tenant->getBranding($key, $default);

                return $value !== null && $value !== '' ? $value : $default;
            } catch (\Throwable $e) {
                return $default;
            }
        };
        $supportPhone = trim((string) $resolveSetting('support_phone', ''));
        $supportEmail = trim((string) $resolveSetting('support_email', ''));
        $brandFooterText = trim((string) $resolveSetting('brand_footer_text', ''));

        // 2. Admin landing settings (stored values win; defaults are empty).
        $landingConfig = [];
        try {
            $landingConfig = \Modules\ResellerHub\App\Models\ResellerSetting::getLandingConfig((int) $tenant->reseller_id);
        } catch (\Throwable $e) {
            $landingConfig = [];
        }
        $landingDefaults = [
            'landing_hero_badge' => '',
            'landing_hero_title' => '',
            'landing_hero_subtitle' => '',
            'landing_about_title' => '',
            'landing_about_text' => '',
            'landing_features' => [],
            'landing_faq_items' => [],
            'landing_show_booking' => true,
            'landing_show_features' => true,
            'landing_show_about' => true,
            'landing_show_stats' => true,
            'landing_show_faq' => true,
        ];
        $landingConfig = array_merge($landingDefaults, is_array($landingConfig) ? $landingConfig : []);

        $landingColor = trim((string) ($landingConfig['landing_primary_color'] ?? ''));
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $landingColor)) {
            $brandColor = $landingColor;
        }

        $replaceBrand = fn (string $text): string => str_replace('{brand}', $brandTitle, $text);
        $localize = function ($value) use (&$localize, $replaceBrand) {
            if (is_array($value)) {
                return array_map(fn ($item) => $localize($item), $value);
            }
            if (is_string($value)) {
                return $replaceBrand($value);
            }

            return $value;
        };
        $faNum = fn ($v): string => \Morilog\Jalali\CalendarUtils::convertNumbers((string) $v);

        // 3. Active module signature + shared context for providers.
        $modules = [];
        try {
            $modules = array_values(array_map('strval', (array) $tenant->activeModuleSlugs()));
        } catch (\Throwable $e) {
            $modules = [];
        }
        $modulesHash = substr(md5(implode(',', $modules)), 0, 8);

        $shared = [
            'brand' => [
                'title' => $brandTitle,
                'logo_url' => $brandLogoUrl,
                'color' => $brandColor,
                'phone' => $supportPhone,
                'email' => $supportEmail,
                'footer_text' => $brandFooterText,
            ],
            'config' => $landingConfig,
            'fa' => $faNum,
            'modules' => $modules,
            'modules_hash' => $modulesHash,
        ];

        // 4. Resolve providers for this tenant, highest priority first.
        $context = app(PublicSiteContext::class);
        $providers = collect();
        try {
            $providers = collect(app()->tagged('landing.providers'))
                ->filter(fn ($provider) => $provider instanceof LandingProvider)
                ->filter(function (LandingProvider $provider) use ($tenant, $context, $shared): bool {
                    try {
                        return $provider->isAvailable($tenant, $context, $shared);
                    } catch (\Throwable $e) {
                        return false;
                    }
                })
                ->sortByDesc(fn (LandingProvider $provider) => $provider->priority())
                ->values();
        } catch (\Throwable $e) {
            Log::warning('[LandingComposer] provider resolution failed', ['tenant_id' => $tenant->id, 'error' => $e->getMessage()]);
        }
        if ($providers->isEmpty()) {
            $providers = collect([new PresenceLandingProvider()]);
        }

        $contributions = [];
        foreach ($providers as $provider) {
            try {
                $contributions[$provider->key()] = $provider->compose($tenant, $context, $shared);
            } catch (\Throwable $e) {
                Log::error('[LandingComposer] provider compose failed', [
                    'provider' => $provider->key(),
                    'tenant_id' => $tenant->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        if ($contributions === []) {
            $contributions['presence'] = (new PresenceLandingProvider())->compose($tenant, $context, $shared);
        }

        $primaryKey = (string) array_key_first($contributions);
        $primary = $contributions[$primaryKey];
        $isBookingPrimary = $primaryKey === 'booking';
        $withoutFallbackOnly = function (array $items) use ($isBookingPrimary): array {
            if (!$isBookingPrimary) {
                return $items;
            }

            return array_values(array_filter($items, fn ($item) => empty($item['fallback_only'])));
        };

        // 5. Hero (admin overrides → primary provider defaults).
        $hero = is_array($primary['hero'] ?? null) ? $primary['hero'] : [];
        $heroBadge = trim((string) ($landingConfig['landing_hero_badge'] ?? ''));
        $heroTitle = trim((string) ($landingConfig['landing_hero_title'] ?? ''));
        $heroSubtitle = trim((string) ($landingConfig['landing_hero_subtitle'] ?? ''));
        $resolvedHeroTitle = $replaceBrand($heroTitle !== '' ? $heroTitle : (string) ($hero['title'] ?? $brandTitle));
        $resolvedHeroSubtitle = $replaceBrand($heroSubtitle !== '' ? $heroSubtitle : (string) ($hero['subtitle'] ?? ''));

        $heroCta = is_array($hero['cta'] ?? null) && !empty($hero['cta']['url']) ? $hero['cta'] : null;
        $adminHeroCtaLabel = trim((string) ($landingConfig['landing_hero_cta_label'] ?? ''));
        if ($heroCta && $adminHeroCtaLabel !== '') {
            $heroCta['label'] = $localize($adminHeroCtaLabel);
        }

        $heroVisual = is_array($hero['visual'] ?? null) ? $hero['visual'] : null;
        $visualEnabled = $heroVisual
            && (!empty($heroVisual['items']) || !empty($heroVisual['quick']))
            && (bool) ($landingConfig['landing_hero_visual_enabled'] ?? true);
        $adminVisualTitle = trim((string) ($landingConfig['landing_hero_visual_title'] ?? ''));
        $visualTitle = $localize($adminVisualTitle !== '' ? $adminVisualTitle : (string) ($heroVisual['title'] ?? ''));

        // 6. Stats merged from providers (real system numbers only).
        $stats = [];
        foreach ($contributions as $contribution) {
            foreach ((array) ($contribution['stats'] ?? []) as $stat) {
                if (!empty($stat['value']) && !empty($stat['label'])) {
                    $stats[] = $stat;
                }
            }
        }
        $stats = (bool) ($landingConfig['landing_show_stats'] ?? true) ? array_slice($stats, 0, 3) : [];

        // 7. Sections merged by provider priority, with fallback-only and toggle rules.
        $sectionToggles = [
            'booking' => (bool) ($landingConfig['landing_show_booking'] ?? true),
            'providers' => (bool) ($landingConfig['landing_show_booking'] ?? true),
            'steps' => (bool) ($landingConfig['landing_show_steps'] ?? true),
            'market' => (bool) ($landingConfig['landing_show_market'] ?? true),
            'portal' => (bool) ($landingConfig['landing_show_portal'] ?? true),
        ];
        $sections = [];
        foreach ($contributions as $contribution) {
            foreach ((array) ($contribution['sections'] ?? []) as $sectionKey => $section) {
                if (!empty($section['fallback_only']) && $isBookingPrimary) {
                    continue;
                }
                if (empty($section['enabled'])) {
                    continue;
                }
                if (!($sectionToggles[$sectionKey] ?? true)) {
                    continue;
                }
                $sections[$sectionKey] = $section;
            }
        }

        // 8. Capabilities / features (admin custom items win).
        $adminFeatures = is_array($landingConfig['landing_features'] ?? null) ? $landingConfig['landing_features'] : [];
        if ($adminFeatures !== []) {
            $features = $localize($adminFeatures);
        } else {
            $features = [];
            $seenTitles = [];
            foreach ($contributions as $contribution) {
                foreach ($withoutFallbackOnly((array) ($contribution['features'] ?? [])) as $feature) {
                    $title = trim((string) ($feature['title'] ?? ''));
                    if ($title === '' || isset($seenTitles[$title])) {
                        continue;
                    }
                    $seenTitles[$title] = true;
                    $features[] = $feature;
                }
            }
            $features = array_slice($features, 0, 6);
        }
        $showFeatures = (bool) ($landingConfig['landing_show_features'] ?? true) && $features !== [];

        // 9. Steps (admin custom steps win; otherwise primary provider flow).
        $adminSteps = is_array($landingConfig['landing_steps'] ?? null) ? $landingConfig['landing_steps'] : [];
        $stepItems = $adminSteps !== []
            ? $localize($adminSteps)
            : (array) ($sections['steps']['data']['items'] ?? []);
        $showSteps = (bool) ($landingConfig['landing_show_steps'] ?? true) && $stepItems !== [];

        // 10. FAQ (admin custom Q&A wins; otherwise merged provider facts).
        $adminFaq = is_array($landingConfig['landing_faq_items'] ?? null) ? $landingConfig['landing_faq_items'] : [];
        if ($adminFaq !== []) {
            $faqRaw = $localize($adminFaq);
        } else {
            $faqRaw = [];
            $seenQuestions = [];
            foreach ($contributions as $contribution) {
                foreach ($withoutFallbackOnly((array) ($contribution['faq'] ?? [])) as $item) {
                    $q = trim((string) ($item['q'] ?? ''));
                    if ($q === '' || isset($seenQuestions[$q])) {
                        continue;
                    }
                    $seenQuestions[$q] = true;
                    $faqRaw[] = $item;
                }
            }
        }
        $faqItems = array_values(array_filter(array_map(fn ($item) => [
            'q' => $replaceBrand((string) ($item['q'] ?? '')),
            'a' => $replaceBrand((string) ($item['a'] ?? '')),
        ], $faqRaw), fn ($item) => $item['q'] !== '' && $item['a'] !== ''));
        $showFaq = (bool) ($landingConfig['landing_show_faq'] ?? true) && $faqItems !== [];

        // 11. Comparison + testimonials (admin-configured only).
        $comparisonRows = $localize(is_array($landingConfig['landing_comparison_rows'] ?? null) ? $landingConfig['landing_comparison_rows'] : []);
        $comparison = [
            'enabled' => (bool) ($landingConfig['landing_show_comparison'] ?? true) && $comparisonRows !== [],
            'before_title' => $localize((string) ($landingConfig['landing_comparison_before_title'] ?? '')),
            'after_title' => $localize((string) ($landingConfig['landing_comparison_after_title'] ?? '')),
            'rows' => $comparisonRows,
        ];
        $testimonialItems = array_values(array_filter(array_map(fn ($item) => [
            'name' => $replaceBrand(trim((string) ($item['name'] ?? ''))),
            'role' => $replaceBrand(trim((string) ($item['role'] ?? ''))),
            'text' => $replaceBrand(trim((string) ($item['text'] ?? ''))),
            'rating' => max(0, min(5, (int) ($item['rating'] ?? 0))),
        ], is_array($landingConfig['landing_testimonials'] ?? null) ? $landingConfig['landing_testimonials'] : []), fn ($item) => $item['text'] !== ''));
        $showTestimonials = (bool) ($landingConfig['landing_show_testimonials'] ?? true) && $testimonialItems !== [];

        // 12. CTA band + sticky + header CTA (primary provider drives the action).
        $primaryCta = is_array($primary['cta'] ?? null) && !empty($primary['cta']['url']) ? $primary['cta'] : null;
        $tagline = (string) ($primary['tagline'] ?? '');
        $adminCtaPrimaryLabel = trim((string) ($landingConfig['landing_cta_primary_label'] ?? ''));
        $adminCtaSecondaryLabel = trim((string) ($landingConfig['landing_cta_secondary_label'] ?? ''));
        $ctaPrimaryLabel = $localize($adminCtaPrimaryLabel !== '' ? $adminCtaPrimaryLabel : (string) ($primaryCta['label'] ?? ''));
        $ctaSecondaryLabel = $localize($adminCtaSecondaryLabel !== '' ? $adminCtaSecondaryLabel : 'ورود به سامانه');

        $headerCta = $primaryCta ? [
            'label' => $localize((string) ($primaryCta['header_label'] ?? $primaryCta['label'] ?? '')),
            'url' => $primaryCta['url'],
            'icon' => $primaryCta['icon'] ?? null,
        ] : null;

        $stickyEnabled = (bool) ($landingConfig['landing_show_sticky_cta'] ?? true) && $primaryCta !== null;
        $adminStickyLabel = trim((string) ($landingConfig['landing_sticky_cta_label'] ?? ''));
        $stickyLabel = $localize($adminStickyLabel !== '' ? $adminStickyLabel : (string) ($primary['sticky_label'] ?? $brandTitle));

        // 13. Nav (providers' links + about/contact anchor, max 4 destinations).
        $nav = [];
        foreach ($contributions as $contribution) {
            foreach ($withoutFallbackOnly((array) ($contribution['nav'] ?? [])) as $item) {
                $href = trim((string) ($item['href'] ?? ''));
                $label = trim((string) ($item['label'] ?? ''));
                if ($href === '' || $label === '') {
                    continue;
                }
                $nav[$href] = ['href' => $href, 'label' => $label, 'icon' => $item['icon'] ?? null];
            }
        }

        // 14. About / contact / hours.
        $adminAboutTitle = trim((string) ($landingConfig['landing_about_title'] ?? ''));
        $adminAboutText = trim((string) ($landingConfig['landing_about_text'] ?? ''));
        $aboutTitle = $replaceBrand($adminAboutTitle !== '' ? $adminAboutTitle : 'درباره ' . $brandTitle);
        $aboutText = $replaceBrand($adminAboutText !== '' ? $adminAboutText : (string) ($primary['about_text'] ?? ''));
        $hasContact = $supportPhone !== '' || $supportEmail !== '';

        // 15. Section intros resolved (admin override wins over provider/default copy).
        $ctaTitleDefault = trim((string) ($primary['cta_title'] ?? '')) ?: $brandTitle;
        $defaultIntros = [
            'booking' => ['title' => (string) ($sections['booking']['title'] ?? 'سرویس‌های قابل رزرو'), 'subtitle' => (string) ($sections['booking']['subtitle'] ?? '')],
            'features' => ['title' => 'امکانات ' . $brandTitle, 'subtitle' => ''],
            'faq' => ['title' => 'سوالات متداول', 'subtitle' => ''],
            'contact' => ['title' => $aboutTitle, 'subtitle' => ''],
            'comparison' => ['title' => 'مقایسه امکانات', 'subtitle' => ''],
            'steps' => ['title' => (string) ($sections['steps']['title'] ?? 'مراحل'), 'subtitle' => (string) ($sections['steps']['subtitle'] ?? '')],
            'cta' => ['title' => $ctaTitleDefault, 'subtitle' => ''],
            'portal' => ['title' => (string) ($sections['portal']['title'] ?? 'پرتال مراجعین'), 'subtitle' => (string) ($sections['portal']['subtitle'] ?? '')],
            'market' => ['title' => (string) ($sections['market']['title'] ?? 'فروشگاه'), 'subtitle' => (string) ($sections['market']['subtitle'] ?? '')],
        ];
        $adminIntros = is_array($landingConfig['landing_section_intros'] ?? null) ? $landingConfig['landing_section_intros'] : [];
        $resolvedIntros = [];
        foreach ($defaultIntros as $sectionKey => $dyn) {
            $adm = is_array($adminIntros[$sectionKey] ?? null) ? $adminIntros[$sectionKey] : [];
            $admTitle = trim((string) ($adm['title'] ?? ''));
            $admSubtitle = trim((string) ($adm['subtitle'] ?? ''));
            $resolvedIntros[$sectionKey] = [
                'eyebrow' => trim((string) ($adm['eyebrow'] ?? '')),
                'title' => $admTitle !== '' ? $replaceBrand($admTitle) : $dyn['title'],
                'subtitle' => $admSubtitle !== '' ? $replaceBrand($admSubtitle) : $dyn['subtitle'],
            ];
        }
        $aboutTitle = $resolvedIntros['contact']['title'];

        // 16. Quick links (footer/about) derived from actually visible sections.
        $quickLinks = [];
        if (isset($sections['booking'])) {
            $quickLinks[] = ['href' => '#booking', 'label' => 'سرویس‌ها'];
        }
        if (isset($sections['market'])) {
            $quickLinks[] = ['href' => '#market', 'label' => 'فروشگاه'];
        }
        if (isset($sections['portal'])) {
            $quickLinks[] = ['href' => '#portal', 'label' => 'پرتال مراجعین'];
        }
        if ($comparison['enabled']) {
            $quickLinks[] = ['href' => '#comparison', 'label' => 'مقایسه'];
        }
        if ($showTestimonials) {
            $quickLinks[] = ['href' => '#testimonials', 'label' => 'نظرات مراجعین'];
        }
        if ($showFaq) {
            $quickLinks[] = ['href' => '#faq', 'label' => 'سوالات متداول'];
        }

        // 17. About/contact presence in nav + visibility flag.
        $showAbout = (bool) ($landingConfig['landing_show_about'] ?? true);
        $hasAboutContact = $showAbout && ($hasContact || $aboutText !== '' || $resolvedIntros['contact']['subtitle'] !== '');
        if ($hasAboutContact) {
            $nav['#about-contact'] = ['href' => '#about-contact', 'label' => 'درباره و تماس', 'icon' => self::ICON_USER];
        }
        $nav = array_values(array_slice($nav, 0, 4));

        // 18. Contact hours (admin → primary provider's real schedule).
        $adminContactHours = trim((string) ($landingConfig['landing_contact_hours'] ?? ''));
        $contactHours = $localize($adminContactHours !== '' ? $adminContactHours : (string) ($primary['work_hours'] ?? ''));

        // 19. SEO.
        $seoAdminTitle = $localize(trim((string) ($landingConfig['landing_og_title'] ?? '')));
        $seoAdminDesc = $localize(trim((string) ($landingConfig['landing_meta_description'] ?? '')));
        $seoAdminOgDesc = $localize(trim((string) ($landingConfig['landing_og_description'] ?? '')));
        $seo = [
            'description' => $seoAdminDesc !== '' ? $seoAdminDesc : ($resolvedHeroSubtitle !== '' ? $resolvedHeroSubtitle : $brandTitle),
            'og_title' => $seoAdminTitle !== '' ? $seoAdminTitle : $brandTitle,
            'og_description' => $seoAdminOgDesc !== '' ? $seoAdminOgDesc : $resolvedHeroSubtitle,
        ];

        // 20. Normalized sections consumed by the Blade partials.
        $bookingSection = isset($sections['booking']) ? [
            'enabled' => true,
            'notice' => $sections['booking']['data']['notice'] ?? null,
            'empty' => (bool) ($sections['booking']['data']['empty'] ?? false),
            'services' => (array) ($sections['booking']['data']['services'] ?? []),
            'currency_label' => (string) ($sections['booking']['data']['currency_label'] ?? 'ریال'),
            'all_url' => $sections['booking']['data']['all_url'] ?? null,
            'all_label' => (string) ($sections['booking']['data']['all_label'] ?? ''),
        ] : ['enabled' => false];
        $providersSection = isset($sections['providers']) ? [
            'enabled' => true,
            'title' => (string) ($sections['providers']['title'] ?? 'ارائه‌دهندگان'),
            'subtitle' => (string) ($sections['providers']['subtitle'] ?? ''),
            'providers' => (array) ($sections['providers']['data']['providers'] ?? []),
            'count' => (int) ($sections['providers']['data']['count'] ?? 0),
            'all_url' => $sections['providers']['data']['all_url'] ?? null,
            'all_label' => (string) ($sections['providers']['data']['all_label'] ?? ''),
        ] : ['enabled' => false];
        $marketSection = isset($sections['market']) ? [
            'enabled' => true,
            'title' => (string) ($sections['market']['title'] ?? 'فروشگاه'),
            'subtitle' => (string) ($sections['market']['subtitle'] ?? ''),
            'url' => (string) ($sections['market']['data']['url'] ?? ''),
            'label' => (string) ($sections['market']['data']['label'] ?? 'مشاهده فروشگاه'),
        ] : ['enabled' => false];
        $portalSection = isset($sections['portal']) ? [
            'enabled' => true,
            'title' => (string) ($sections['portal']['title'] ?? 'پرتال مراجعین'),
            'subtitle' => (string) ($sections['portal']['subtitle'] ?? ''),
            'url' => (string) ($sections['portal']['data']['url'] ?? ''),
            'label' => (string) ($sections['portal']['data']['label'] ?? 'ورود به پرتال'),
            'items' => (array) ($sections['portal']['data']['items'] ?? []),
        ] : ['enabled' => false];

        $heroLoginLabel = trim((string) ($landingConfig['landing_hero_login_label'] ?? ''));
        $heroLoginLabel = $localize($heroLoginLabel !== '' ? $heroLoginLabel : 'ورود به سامانه');

        $homepage = [
            'hero_badge' => $heroBadge !== '' ? $replaceBrand($heroBadge) : '',
            'hero_title' => $resolvedHeroTitle,
            'hero_subtitle' => $resolvedHeroSubtitle,
            'hero_cta' => $heroCta ? [
                'label' => (string) ($heroCta['label'] ?? ''),
                'url' => (string) ($heroCta['url'] ?? ''),
                'icon' => $heroCta['icon'] ?? null,
            ] : null,
            'hero_login_label' => $heroLoginLabel,
            'hero_trust_badges' => $localize(is_array($landingConfig['landing_hero_trust_badges'] ?? null) ? $landingConfig['landing_hero_trust_badges'] : []),
            'hero_layout' => $landingConfig['landing_hero_layout'] ?? 'split',
            'container_width' => $landingConfig['landing_container_width'] ?? 'standard',
            'hero_visual' => [
                'enabled' => (bool) $visualEnabled,
                'title' => $visualTitle !== '' ? $visualTitle : 'نزدیک‌ترین نوبت‌های خالی',
                'slots' => $visualEnabled ? (array) ($heroVisual['items'] ?? []) : [],
                'quick' => ($visualEnabled && is_array($heroVisual['quick'] ?? null)) ? $heroVisual['quick'] : null,
            ],
            'stats' => $stats,
            'booking_section' => $bookingSection,
            'providers_section' => $providersSection,
            'market_section' => $marketSection,
            'portal_section' => $portalSection,
            'features' => $features,
            'show_features' => $showFeatures,
            'comparison' => $comparison,
            'steps' => [
                'enabled' => $showSteps,
                'items' => $stepItems,
            ],
            'faq' => $faqItems,
            'show_faq' => $showFaq,
            'testimonials' => $testimonialItems,
            'show_testimonials' => $showTestimonials,
            'cta' => [
                'enabled' => (bool) ($landingConfig['landing_show_cta'] ?? true)
                    && ($primaryCta !== null
                        || trim((string) ($adminIntros['cta']['title'] ?? '')) !== ''
                        || trim((string) ($adminIntros['cta']['subtitle'] ?? '')) !== ''),
                'eyebrow' => $resolvedIntros['cta']['eyebrow'],
                'title' => $resolvedIntros['cta']['title'],
                'subtitle' => $resolvedIntros['cta']['subtitle'],
                'primary_label' => $ctaPrimaryLabel,
                'primary_url' => $primaryCta['url'] ?? null,
                'primary_icon' => $primaryCta['icon'] ?? null,
                'secondary_label' => $ctaSecondaryLabel,
                'tone' => $landingConfig['landing_cta_tone'] ?? 'dark',
            ],
            'about' => [
                'title' => $aboutTitle,
                'text' => $aboutText,
                'subtitle' => $resolvedIntros['contact']['subtitle'],
                'quick_links' => $quickLinks,
            ],
            'section_intros' => $resolvedIntros,
            'contact_hours' => $contactHours,
            'seo' => $seo,
            'show_about' => $showAbout,
        ];

        $landing = [
            'modules' => $modules,
            'primary' => $primaryKey,
            'tagline' => $tagline,
            'has_about_contact' => $hasAboutContact,
            'nav' => $nav,
            'header_cta' => $headerCta,
            'sticky_cta' => [
                'enabled' => $stickyEnabled,
                'label' => $stickyLabel,
                'sub_label' => trim((string) ($primary['sticky_sub_label'] ?? '')) !== '' ? (string) $primary['sticky_sub_label'] : $tagline,
                'button_label' => $ctaPrimaryLabel,
                'url' => $primaryCta['url'] ?? null,
            ],
        ];

        $currencyLabel = (string) ($primary['_meta']['currency_label'] ?? 'ریال');

        return [
            'tenant' => $tenant,
            'brandTitle' => $brandTitle,
            'brandLogoUrl' => $brandLogoUrl,
            'brandColor' => $brandColor,
            'brandFooterText' => $brandFooterText,
            'supportPhone' => $supportPhone,
            'supportEmail' => $supportEmail,
            'currencyLabel' => $currencyLabel,
            'homepage' => $homepage,
            'landing' => $landing,
        ];
    }
}
