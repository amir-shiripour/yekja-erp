<?php

namespace Modules\ResellerHub\App\Enums;

/**
 * SSOT for keys, types, and categories.
 */
enum ResellerSettingKey: string
{
    // General & Expiry Settings
    case DefaultPlanDurationMonths = 'default_plan_duration_months';
    case MaxAdvanceRenewalCycles = 'max_advance_renewal_cycles';
    case AutoSuspendExpired = 'auto_suspend_expired';
    case GracePeriodDays = 'grace_period_days';
    case NotifyDaysBeforeExpiry = 'notify_days_before_expiry';
    case NotificationEmail = 'notification_email';
    case NotificationMobile = 'notification_mobile';
    case AllowCustomDomains = 'allow_custom_domains';
    case SubdomainPattern = 'subdomain_pattern';
    case EnableDefaultPackageRegistration = 'enable_default_package_registration';
    case DefaultPackageId = 'default_package_id';

    // Pricing & White-label
    case CustomDomainYearlyPrice = 'custom_domain_yearly_price';
    case CustomDomainMonthlyPrice = 'custom_domain_monthly_price';
    case CustomDomainSetupFee = 'custom_domain_setup_fee';
    case WhiteLabelYearlyPrice = 'white_label_yearly_price';
    case WhiteLabelMonthlyPrice = 'white_label_monthly_price';
    case WhiteLabelSetupFee = 'white_label_setup_fee';
    case BrandPrimaryColor = 'brand_primary_color';

    // Financial & Invoicing
    case Currency = 'currency';
    case DefaultTaxRate = 'default_tax_rate';
    case TaxMode = 'tax_mode';
    case ResellerRoundingMode = 'reseller_rounding_mode';
    case ResellerRoundingFactor = 'reseller_rounding_factor';
    case InvoicePrefix = 'invoice_prefix';
    case InvoiceMiddlePrefix = 'invoice_middle_prefix';
    case InvoiceSuffix = 'invoice_suffix';
    case InvoicePadding = 'invoice_padding';
    case InvoiceAuto = 'invoice_auto';
    case InvoiceTerms = 'invoice_terms';
    case InvoiceFooterNote = 'invoice_footer_note';
    case ResellerUseGlobalPaymentSettings = 'reseller_use_global_payment_settings';
    case BankName = 'bank_name';
    case BankCardNumber = 'bank_card_number';
    case BankShabaNumber = 'bank_shaba_number';
    case BankAccountHolder = 'bank_account_holder';

    // Print & Official Invoice
    case ResellerPrintMode = 'reseller_print_mode';
    case ResellerOfficialInvoiceOrientation = 'reseller_official_invoice_orientation';
    case ResellerStampStandardWidth = 'reseller_stamp_standard_width';
    case ResellerStampStandardHeight = 'reseller_stamp_standard_height';
    case ResellerStampOfficialWidth = 'reseller_stamp_official_width';
    case ResellerStampOfficialHeight = 'reseller_stamp_official_height';
    case BrandSealSignature = 'brand_seal_signature';
    case ResellerEconomicNumber = 'reseller_economic_number';
    case ResellerNationalId = 'reseller_national_id';
    case ResellerRegistrationNumber = 'reseller_registration_number';
    case ResellerAddress = 'reseller_address';
    case ResellerPostalCode = 'reseller_postal_code';

    // Onboarding & Tour Settings
    case OnboardingTourEnabled = 'onboarding_tour_enabled';
    case OnboardingTourDisplayMode = 'onboarding_tour_display_mode';
    case OnboardingTourEnforcement = 'onboarding_tour_enforcement';
    case OnboardingTourGracePeriodDays = 'onboarding_tour_grace_period_days';
    case OnboardingTourCelebrationTitle = 'onboarding_tour_celebration_title';
    case OnboardingTourCelebrationMessage = 'onboarding_tour_celebration_message';
    case OnboardingTourSteps = 'onboarding_tour_steps';
    case OnboardingTourOptionalReminderEnabled = 'onboarding_tour_optional_reminder_enabled';
    case OnboardingTourOptionalReminderIntervalDays = 'onboarding_tour_optional_reminder_interval_days';
    case OnboardingTourOptionalReminderMode = 'onboarding_tour_optional_reminder_mode';

    // Portal & Public Pricing Settings
    case PortalHeroEnabled = 'portal_hero_enabled';
    case PortalHeroBadge = 'portal_hero_badge';
    case PortalHeroTitle = 'portal_hero_title';
    case PortalHeroSubtitle = 'portal_hero_subtitle';
    case PortalHeroTrustBadges = 'portal_hero_trust_badges';
    case PortalDefaultPeriod = 'portal_default_period';
    case PortalAllowedPeriods = 'portal_allowed_periods';
    case PortalGridColumns = 'portal_grid_columns';
    case PortalPackageSort = 'portal_package_sort';
    case PortalFeaturedPackageId = 'portal_featured_package_id';
    case PortalShowDailyPrice = 'portal_show_daily_price';
    case PortalShowSetupFee = 'portal_show_setup_fee';
    case PortalCtaText = 'portal_cta_text';
    case PortalEnableFilters = 'portal_enable_filters';
    case PortalEnableModuleFilter = 'portal_enable_module_filter';
    case PortalComparisonMode = 'portal_comparison_mode';
    case PortalFaqEnabled = 'portal_faq_enabled';
    case PortalFaqItems = 'portal_faq_items';
    case PortalCheckoutFastTrack = 'portal_checkout_fast_track';

    // Multi-Tier KYC Settings
    case KycEnforcementEnabled = 'kyc_enforcement_enabled';
    case KycMaxAttemptsPerTier = 'kyc_max_attempts_per_tier';
    case KycCapabilityMatrix = 'kyc_capability_matrix';
    case PortalValueEnabled = 'portal_value_enabled';
    case PortalValueTitle = 'portal_value_title';
    case PortalValueText = 'portal_value_text';
    case PortalValueItems = 'portal_value_items';

    // Tenant Landing (Homepage) Settings
    case LandingPrimaryColor = 'landing_primary_color';
    case LandingHeroBadge = 'landing_hero_badge';
    case LandingHeroTitle = 'landing_hero_title';
    case LandingHeroSubtitle = 'landing_hero_subtitle';
    case LandingAboutTitle = 'landing_about_title';
    case LandingAboutText = 'landing_about_text';
    case LandingFeatures = 'landing_features';
    case LandingStats = 'landing_stats';
    case LandingFaqItems = 'landing_faq_items';
    case LandingTestimonials = 'landing_testimonials';
    case LandingShowTestimonials = 'landing_show_testimonials';
    case LandingShowBooking = 'landing_show_booking';
    case LandingShowFeatures = 'landing_show_features';
    case LandingShowAbout = 'landing_show_about';
    case LandingShowStats = 'landing_show_stats';
    case LandingShowFaq = 'landing_show_faq';
    case LandingShowMarket = 'landing_show_market';
    case LandingShowPortal = 'landing_show_portal';
    case LandingContainerWidth = 'landing_container_width';
    case LandingHeroLayout = 'landing_hero_layout';
    case LandingHeroCtaLabel = 'landing_hero_cta_label';
    case LandingHeroLoginLabel = 'landing_hero_login_label';
    case LandingHeroTrustBadges = 'landing_hero_trust_badges';
    case LandingHeroVisualEnabled = 'landing_hero_visual_enabled';
    case LandingHeroVisualTitle = 'landing_hero_visual_title';
    case LandingHeroVisualItems = 'landing_hero_visual_items';
    case LandingSectionIntros = 'landing_section_intros';
    case LandingShowComparison = 'landing_show_comparison';
    case LandingComparisonBeforeTitle = 'landing_comparison_before_title';
    case LandingComparisonAfterTitle = 'landing_comparison_after_title';
    case LandingComparisonRows = 'landing_comparison_rows';
    case LandingShowSteps = 'landing_show_steps';
    case LandingSteps = 'landing_steps';
    case LandingShowCta = 'landing_show_cta';
    case LandingCtaPrimaryLabel = 'landing_cta_primary_label';
    case LandingCtaSecondaryLabel = 'landing_cta_secondary_label';
    case LandingCtaTone = 'landing_cta_tone';
    case LandingShowStickyCta = 'landing_show_sticky_cta';
    case LandingStickyCtaLabel = 'landing_sticky_cta_label';
    case LandingMetaDescription = 'landing_meta_description';
    case LandingOgTitle = 'landing_og_title';
    case LandingOgDescription = 'landing_og_description';
    case LandingContactHours = 'landing_contact_hours';

    /**
     * Resolve ResellerSettingKey instance safely from string or self.
     */
    public static function resolve(string|self|null $key): ?self
    {
        if ($key instanceof self) {
            return $key;
        }

        if (empty($key) || !is_string($key)) {
            return null;
        }

        return self::tryFrom(trim($key));
    }
}
