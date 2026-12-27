<?php

namespace Modules\ResellerHub\App\Models;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\ResellerHub\App\Enums\OnboardingStep;
use Modules\ResellerHub\App\Enums\ResellerSettingKey;
use Modules\ResellerHub\App\Helpers\ResellerHelper;

/**
 * @property int $reseller_id
 * @property int $default_plan_duration_months
 * @property bool $auto_suspend_expired
 * @property int $grace_period_days
 * @property int $notify_days_before_expiry
 * @property string|null $notification_email
 * @property string|null $notification_mobile
 * @property bool $allow_custom_domains
 * @property string $currency
 * @property float $default_tax_rate
 * @property string $tax_mode
 * @property string|null $invoice_prefix
 * @property string|null $invoice_middle_prefix
 * @property string|null $invoice_suffix
 * @property int $invoice_padding
 * @property bool $invoice_auto
 * @property string|null $invoice_terms
 * @property string|null $invoice_footer_note
 * @property bool $reseller_use_global_payment_settings
 * @property string|null $bank_name
 * @property string|null $bank_card_number
 * @property string|null $bank_shaba_number
 * @property string|null $bank_account_holder
 * @property int|null $custom_domain_yearly_price
 * @property int|null $custom_domain_monthly_price
 * @property int|null $custom_domain_setup_fee
 *
 * @method static Builder|ResellerSetting query()
 * @method static ResellerSetting|null find(mixed $id, array $columns = ['*'])
 * @method static ResellerSetting findOrFail(mixed $id, array $columns = ['*'])
 * @method static ResellerSetting firstOrCreate(array $attributes = [], array $values = [])
 * @method static ResellerSetting updateOrCreate(array $attributes, array $values = [])
 * @method static Builder|ResellerSetting where(string|array|Closure $column, mixed $operator = null, mixed $value = null, string $boolean = 'and')
 * @noinspection SqlResolve
 */
class ResellerSetting extends Model
{
    protected $table = 'reseller_settings';

    protected $primaryKey = 'reseller_id';

    public $incrementing = false;

    protected $fillable = [
        'reseller_id',
        'default_plan_duration_months',
        'max_advance_renewal_cycles',
        'auto_suspend_expired',
        'grace_period_days',
        'notify_days_before_expiry',
        'notification_email',
        'notification_mobile',
        'allow_custom_domains',
        'subdomain_pattern',
        'enable_default_package_registration',
        'default_package_id',
        'currency',
        'default_tax_rate',
        'tax_mode',
        'reseller_rounding_mode',
        'reseller_rounding_factor',
        'invoice_prefix',
        'invoice_middle_prefix',
        'invoice_suffix',
        'invoice_padding',
        'invoice_auto',
        'invoice_terms',
        'invoice_footer_note',
        'reseller_use_global_payment_settings',
        'bank_name',
        'bank_card_number',
        'bank_shaba_number',
        'bank_account_holder',
        'custom_domain_yearly_price',
        'custom_domain_monthly_price',
        'custom_domain_setup_fee',
        'white_label_yearly_price',
        'white_label_monthly_price',
        'white_label_setup_fee',
        'enable_module_itemized_pricing',
        'brand_primary_color',
        'reseller_print_mode',
        'reseller_official_invoice_orientation',
        'reseller_stamp_standard_width',
        'reseller_stamp_standard_height',
        'reseller_stamp_official_width',
        'reseller_stamp_official_height',
        'brand_seal_signature',
        'reseller_economic_number',
        'reseller_national_id',
        'reseller_registration_number',
        'reseller_postal_code',
        'reseller_address',
        'onboarding_tour_enabled',
        'onboarding_tour_display_mode',
        'onboarding_tour_enforcement',
        'onboarding_tour_grace_period_days',
        'onboarding_tour_celebration_title',
        'onboarding_tour_celebration_message',
        'onboarding_tour_steps',
        'onboarding_tour_optional_reminder_enabled',
        'onboarding_tour_optional_reminder_interval_days',
        'onboarding_tour_optional_reminder_mode',
        'portal_hero_enabled',
        'portal_hero_badge',
        'portal_hero_title',
        'portal_hero_subtitle',
        'portal_hero_trust_badges',
        'portal_default_period',
        'portal_allowed_periods',
        'portal_grid_columns',
        'portal_package_sort',
        'portal_featured_package_id',
        'portal_show_daily_price',
        'portal_show_setup_fee',
        'portal_cta_text',
        'portal_enable_filters',
        'portal_enable_module_filter',
        'portal_comparison_mode',
        'portal_faq_enabled',
        'portal_faq_items',
        'portal_checkout_fast_track',
        'kyc_enforcement_enabled',
        'kyc_max_attempts_per_tier',
        'kyc_capability_matrix',
        'portal_value_enabled',
        'portal_value_title',
        'portal_value_text',
        'portal_value_items',
        'landing_primary_color',
        'landing_hero_badge',
        'landing_hero_title',
        'landing_hero_subtitle',
        'landing_about_title',
        'landing_about_text',
        'landing_features',
        'landing_stats',
        'landing_faq_items',
        'landing_testimonials',
        'landing_show_testimonials',
        'landing_show_booking',
        'landing_show_features',
        'landing_show_about',
        'landing_show_stats',
        'landing_show_faq',
        'landing_show_market',
        'landing_show_portal',
        'landing_container_width',
        'landing_hero_layout',
        'landing_hero_cta_label',
        'landing_hero_login_label',
        'landing_hero_trust_badges',
        'landing_hero_visual_enabled',
        'landing_hero_visual_title',
        'landing_hero_visual_items',
        'landing_section_intros',
        'landing_show_comparison',
        'landing_comparison_before_title',
        'landing_comparison_after_title',
        'landing_comparison_rows',
        'landing_show_steps',
        'landing_steps',
        'landing_show_cta',
        'landing_cta_primary_label',
        'landing_cta_secondary_label',
        'landing_cta_tone',
        'landing_show_sticky_cta',
        'landing_sticky_cta_label',
        'landing_meta_description',
        'landing_og_title',
        'landing_og_description',
        'landing_contact_hours',
    ];

    protected $casts = [
        'auto_suspend_expired' => 'boolean',
        'allow_custom_domains' => 'boolean',
        'enable_default_package_registration' => 'boolean',
        'default_package_id' => 'integer',
        'enable_module_itemized_pricing' => 'boolean',
        'invoice_auto' => 'boolean',
        'reseller_use_global_payment_settings' => 'boolean',
        'default_plan_duration_months' => 'integer',
        'max_advance_renewal_cycles' => 'integer',
        'grace_period_days' => 'integer',
        'notify_days_before_expiry' => 'integer',
        'invoice_padding' => 'integer',
        'default_tax_rate' => 'float',
        'reseller_rounding_factor' => 'integer',
        'custom_domain_yearly_price' => 'integer',
        'custom_domain_monthly_price' => 'integer',
        'custom_domain_setup_fee' => 'integer',
        'white_label_yearly_price' => 'integer',
        'white_label_monthly_price' => 'integer',
        'white_label_setup_fee' => 'integer',
        'reseller_stamp_standard_width' => 'integer',
        'reseller_stamp_standard_height' => 'integer',
        'reseller_stamp_official_width' => 'integer',
        'reseller_stamp_official_height' => 'integer',
        'onboarding_tour_enabled' => 'boolean',
        'onboarding_tour_grace_period_days' => 'integer',
        'onboarding_tour_steps' => 'array',
        'onboarding_tour_optional_reminder_enabled' => 'boolean',
        'onboarding_tour_optional_reminder_interval_days' => 'integer',
        'portal_hero_enabled' => 'boolean',
        'portal_hero_trust_badges' => 'array',
        'portal_allowed_periods' => 'array',
        'portal_featured_package_id' => 'integer',
        'portal_show_daily_price' => 'boolean',
        'portal_show_setup_fee' => 'boolean',
        'portal_enable_filters' => 'boolean',
        'portal_enable_module_filter' => 'boolean',
        'portal_faq_enabled' => 'boolean',
        'portal_faq_items' => 'array',
        'portal_checkout_fast_track' => 'boolean',
        'kyc_enforcement_enabled' => 'boolean',
        'kyc_max_attempts_per_tier' => 'integer',
        'kyc_capability_matrix' => 'array',
        'portal_value_enabled' => 'boolean',
        'portal_value_items' => 'array',
        'landing_features' => 'array',
        'landing_stats' => 'array',
        'landing_faq_items' => 'array',
        'landing_testimonials' => 'array',
        'landing_show_testimonials' => 'boolean',
        'landing_show_booking' => 'boolean',
        'landing_show_features' => 'boolean',
        'landing_show_about' => 'boolean',
        'landing_show_stats' => 'boolean',
        'landing_show_faq' => 'boolean',
        'landing_show_market' => 'boolean',
        'landing_show_portal' => 'boolean',
        'landing_hero_trust_badges' => 'array',
        'landing_hero_visual_enabled' => 'boolean',
        'landing_hero_visual_items' => 'array',
        'landing_section_intros' => 'array',
        'landing_show_comparison' => 'boolean',
        'landing_comparison_rows' => 'array',
        'landing_show_steps' => 'boolean',
        'landing_steps' => 'array',
        'landing_show_cta' => 'boolean',
        'landing_show_sticky_cta' => 'boolean',
    ];

    /**
     * @var array<int, self|null>
     */
    private static array $runtimeCache = [];

    /**
     * Clear runtime cache (useful in tests and background workers).
     */
    public static function clearRuntimeCache(): void
    {
        self::$runtimeCache = [];
    }

    /**
     * Keep the memo consistent with writes made through the model.
     */
    protected static function booted(): void
    {
        static::saved(static function (self $setting): void {
            self::$runtimeCache[(int)$setting->reseller_id] = $setting;
        });

        static::deleted(static function (self $setting): void {
            unset(self::$runtimeCache[(int)$setting->reseller_id]);
        });
    }

    /**
     * Find setting model for a reseller using request-level memoization.
     */
    public static function findForReseller(?int $resellerId): ?self
    {
        if (!$resellerId) {
            return null;
        }

        if (array_key_exists($resellerId, self::$runtimeCache)) {
            return self::$runtimeCache[$resellerId];
        }

        return self::$runtimeCache[$resellerId] = self::where('reseller_id', $resellerId)->first();
    }

    /**
     * Get a setting value for a specific reseller.
     */
    public static function get(int $resellerId, string|ResellerSettingKey $key, $default = null)
    {
        $setting = self::findForReseller($resellerId);
        $keyName = $key instanceof ResellerSettingKey ? $key->value : $key;

        if (!$setting || !isset($setting->$keyName)) {
            return $default;
        }

        return $setting->$keyName;
    }

    /**
     * Set a single setting value for a specific reseller.
     */
    public static function set(int $resellerId, string|ResellerSettingKey $key, $value): void
    {
        $keyName = $key instanceof ResellerSettingKey ? $key->value : $key;
        self::setMany($resellerId, [$keyName => $value]);
    }

    /**
     * Set multiple setting values for a specific reseller in a single query.
     */
    public static function setMany(int $resellerId, array $attributes): self
    {
        $setting = self::firstOrCreate(
            ['reseller_id' => $resellerId],
            []
        );

        $setting->fill($attributes);
        $setting->save();

        self::$runtimeCache[$resellerId] = $setting;

        return $setting;
    }

    /**
     * Retrieve all settings for a specific reseller as an associative array.
     */
    public static function allForReseller(int $resellerId): array
    {
        $setting = self::findForReseller($resellerId);

        if (!$setting) {
            return [];
        }

        return $setting->toArray();
    }

    /**
     * Alias for allForReseller to prevent BadMethodCallException.
     */
    public static function getSettings(?int $resellerId): array
    {
        if (!$resellerId) {
            return [];
        }

        return self::allForReseller($resellerId);
    }

    /**
     * Get the active currency code for a specific reseller (or current logged-in reseller).
     */
    public static function getCurrencyForReseller(?int $resellerId = null): string
    {
        if (!$resellerId && auth()->check()) {
            $resellerId = auth()->user()?->reseller?->id ?? null;
        }

        return $resellerId ? (string)self::get($resellerId, 'currency', 'toman') : 'toman';
    }

    /**
     * Get the Persian label for a specific reseller.
     */
    public static function getCurrencyLabelForReseller(?int $resellerId = null): string
    {
        $currency = self::getCurrencyForReseller($resellerId);

        return ResellerHelper::currencyLabel($currency);
    }

    /**
     * Relationship to the configured default package for registration.
     */
    public function defaultPackage(): BelongsTo
    {
        return $this->belongsTo(ResellerPackage::class, 'default_package_id');
    }

    /**
     * Check if default package registration is enabled for this reseller.
     */
    public function isDefaultPackageRegistrationActive(): bool
    {
        if (!(bool)$this->enable_default_package_registration || empty($this->default_package_id)) {
            return false;
        }

        return ResellerPackage::where('is_active', true)
            ->where('reseller_id', $this->reseller_id)
            ->where('id', $this->default_package_id)
            ->exists();
    }

    /**
     * Get default registration package model for a given reseller id if active.
     */
    public static function getDefaultRegistrationPackage(?int $resellerId): ?ResellerPackage
    {
        if (!$resellerId) {
            return null;
        }

        $setting = self::findForReseller($resellerId);
        if (!$setting || !$setting->enable_default_package_registration || !$setting->default_package_id) {
            return null;
        }

        return ResellerPackage::where('is_active', true)
            ->where('reseller_id', $resellerId)
            ->find($setting->default_package_id);
    }

    /**
     * Default copy for the pricing page's "why cheaper" section.
     * Used when a setting is empty, by both the portal settings tab and the website pricing page.
     *
     * @return array<string, mixed>
     */
    public static function getDefaultPricingSections(): array
    {
        return [
            'portal_value_title' => 'چرا اشتراک یکجا به‌صرفه‌تر است؟',
            'portal_value_text' => 'طراحی جداگانه سایت سئوشده، خرید هاست و دامنه، تهیه نرم‌افزار نوبت‌دهی، پنل پیامک و سیستم حسابداری در سال اول ده‌ها میلیون تومان هزینه و هفته‌ها زمان می‌برد. در یکجا تمامی این زیرساخت‌ها در قالب یک سیستم مدیریت اشتراکی (SaaS ERP) آماده است؛ با پلن رایگان همیشگی شروع می‌کنید و حتی در پلن حرفه‌ای، هزینه اشتراک یک سال شما کمتر از خسارت ۲ نوبت کنسل‌شده در ماه است.',
            'portal_value_items' => [
                [
                    'title' => 'تفاوت پرداخت پلن رایگان و پولی',
                    'text' => 'در پلن رایگان همیشگی (تا ۲۰ نوبت و ۳ محصول)، پرداخت حضوری و کارت‌به‌کارت (آپلود فیش) فعال است. در پلن‌های پولی نوبت‌دهی روی زیرآدرس یکجا، پس از احراز هویت آنلاین می‌توانید درگاه تسهیم رسمی یکجا را فعال کنید؛ برای فروشگاه کالا و دامنه‌های اختصاصی نیز اتصال سریع درگاه مستقل شما فراهم است.',
                ],
                [
                    'title' => 'دریافت دامنه اختصاصی .ir رایگان',
                    'text' => 'با تهیه اشتراک ۶ ماهه یا سالانه پلن حرفه‌ای یا سازمانی، یک دامنه .ir به نام برند شما به‌صورت رایگان ثبت و به صفحه اختصاصی‌تان متصل می‌شود.',
                ],
                [
                    'title' => 'شرایط لغو اشتراک و بازگشت وجه',
                    'text' => 'مطابق قوانین و مقررات یکجا، تا ۷ روز پس از خرید اشتراک (در صورت عدم ثبت بیش از ۱۰ نوبت/سفارش)، امکان لغو و استرداد وجه پس از کسر هزینه‌های مصرفی (دامنه ثبت‌شده یا پیامک مصرفی) وجود دارد.',
                ],
            ],
        ];
    }

    /**
     * Default copy for the tenant public homepage (landing) settings.
     *
     * @return array<string, mixed>
     */
    public static function getDefaultLandingContent(): array
    {
        // Only UI labels and structural defaults live here. Numbers, schedules,
        // metrics, services, providers and live slots are never hardcoded; the
        // controller derives them from real system data when the admin left a
        // field unset. Copy arrays default to empty so sample/placeholder
        // marketing text never appears as if it were real tenant data.
        return [
            'landing_primary_color' => '',
            'landing_hero_badge' => '',
            'landing_hero_title' => '',
            'landing_hero_subtitle' => '',
            'landing_about_title' => '',
            'landing_about_text' => '',
            'landing_features' => [],
            'landing_stats' => [],
            'landing_faq_items' => [],
            'landing_show_booking' => true,
            'landing_show_features' => true,
            'landing_show_about' => true,
            'landing_show_stats' => true,
            'landing_show_faq' => true,
            'landing_show_market' => true,
            'landing_show_portal' => true,
            'landing_testimonials' => [],
            'landing_show_testimonials' => true,
            'landing_container_width' => 'standard',
            'landing_hero_layout' => 'split',
            'landing_hero_cta_label' => '',
            'landing_hero_login_label' => '',
            'landing_hero_trust_badges' => [],
            'landing_hero_visual_enabled' => true,
            'landing_hero_visual_title' => '',
            'landing_hero_visual_items' => [],
            'landing_section_intros' => [
                'booking' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
                'features' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
                'faq' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
                'contact' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
                'comparison' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
                'steps' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
                'cta' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
                'portal' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
                'market' => ['eyebrow' => '', 'title' => '', 'subtitle' => ''],
            ],
            'landing_show_comparison' => true,
            'landing_comparison_before_title' => '',
            'landing_comparison_after_title' => '',
            'landing_comparison_rows' => [],
            'landing_show_steps' => true,
            'landing_steps' => [],
            'landing_show_cta' => true,
            'landing_cta_primary_label' => '',
            'landing_cta_secondary_label' => '',
            'landing_cta_tone' => 'dark',
            'landing_show_sticky_cta' => true,
            'landing_sticky_cta_label' => '',
            'landing_meta_description' => '',
            'landing_og_title' => '{brand}',
            'landing_og_description' => '',
            'landing_contact_hours' => '',
        ];
    }

    /**
     * Resolved landing config for a reseller (stored values over defaults).
     *
     * @return array<string, mixed>
     */
    public static function getLandingConfig(?int $resellerId): array
    {
        $config = self::getDefaultLandingContent();
        $setting = $resellerId ? self::findForReseller($resellerId) : null;

        if (!$setting) {
            return $config;
        }

        foreach ($config as $key => $default) {
            $value = $setting->getAttribute($key);

            if (str_starts_with($key, 'landing_show_')) {
                if (!is_null($value)) {
                    $config[$key] = (bool) $value;
                }
                continue;
            }

            if ($key === 'landing_section_intros') {
                $merged = is_array($default) ? $default : [];
                if (is_array($value)) {
                    foreach ($value as $section => $copy) {
                        if (is_string($section) && is_array($copy)) {
                            $merged[$section] = array_merge($default[$section] ?? [], $copy);
                        }
                    }
                }
                $config[$key] = $merged;
                continue;
            }

            if (is_array($default)) {
                if (is_array($value) && !empty($value)) {
                    $config[$key] = $value;
                }
                continue;
            }

            if (!is_null($value) && trim((string) $value) !== '') {
                $config[$key] = (string) $value;
            }
        }

        return $config;
    }

    /**
     * Get default predefined onboarding steps.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getDefaultOnboardingSteps(): array
    {
        return OnboardingStep::defaultStepsArray();
    }

    /**
     * Get sorted onboarding tour steps for a reseller.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function getOnboardingTourSteps(?int $resellerId): array
    {
        $setting = self::findForReseller($resellerId);
        $steps = $setting?->onboarding_tour_steps;
        $defaultSteps = self::getDefaultOnboardingSteps();

        if (empty($steps) || !is_array($steps)) {
            $steps = $defaultSteps;
        } else {
            // Ensure all essential core steps (KYC, Domain, Branding/White-label, Package) are always present
            $existingSlugs = array_column($steps, 'slug');
            foreach ($defaultSteps as $defaultCoreStep) {
                if (!in_array($defaultCoreStep['slug'], $existingSlugs, true)) {
                    $defaultCoreStep['sort_order'] = count($steps) + 1;
                    $steps[] = $defaultCoreStep;
                }
            }
        }

        // Guarantee core steps are permanently marked as core and mandatory
        $coreSlugs = array_column($defaultSteps, 'slug');
        foreach ($steps as &$step) {
            if (in_array($step['slug'] ?? '', $coreSlugs, true)) {
                $step['is_core'] = true;
                $step['is_required'] = true;
            }
        }
        unset($step);

        usort($steps, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));

        return array_values($steps);
    }

    /**
     * Get full onboarding tour config for a reseller with defaults.
     *
     * @return array<string, mixed>
     */
    public static function getOnboardingTourConfig(?int $resellerId): array
    {
        $setting = self::findForReseller($resellerId);

        return [
            'enabled' => $setting ? (bool)$setting->onboarding_tour_enabled : true,
            'display_mode' => $setting?->onboarding_tour_display_mode ?: 'bento',
            'enforcement' => $setting?->onboarding_tour_enforcement ?: 'soft',
            'grace_period_days' => (int)($setting?->onboarding_tour_grace_period_days ?? 3),
            'celebration_title' => $setting?->onboarding_tour_celebration_title ?: 'تبریک! سامانه CRM شما ۱۰۰٪ پیکربندی و فعال شد',
            'celebration_message' => $setting?->onboarding_tour_celebration_message ?: 'احراز هویت، دامنه اختصاصی، برند وایت‌لیبل و پکیج شما فعال هستند. تمامی ماژول‌ها در سایدبار در دسترس شما قرار دارند.',
            'steps' => self::getOnboardingTourSteps($resellerId),
            'optional_reminder_enabled' => $setting ? (bool)($setting->onboarding_tour_optional_reminder_enabled ?? true) : true,
            'optional_reminder_interval_days' => (int)($setting?->onboarding_tour_optional_reminder_interval_days ?? 3),
            'optional_reminder_mode' => $setting?->onboarding_tour_optional_reminder_mode ?: 'pill',
        ];
    }
}
