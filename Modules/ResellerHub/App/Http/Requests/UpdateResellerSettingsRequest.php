<?php

namespace Modules\ResellerHub\App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use Modules\ResellerHub\App\Helpers\ResellerHelper;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerPackage;

class UpdateResellerSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * Resolve the reseller whose settings are being updated.
     *
     * Mirrors the logic in the HasReseller trait so package references can be
     * scoped to the reseller that actually owns them.
     */
    private function resolvedResellerId(): ?int
    {
        $user = auth()->user();

        if (!$user) {
            return null;
        }

        $isSuperAdmin = method_exists($user, 'hasRole') && $user->hasRole('super-admin');

        if ($isSuperAdmin) {
            $requestedId = $this->input('reseller_id') ?: $this->input('reseller') ?: session('active_reseller_id');

            if ($requestedId && $requestedId !== 'all') {
                $chosen = Reseller::find($requestedId);
                if ($chosen) {
                    return (int) $chosen->id;
                }
            }
        }

        $reseller = Reseller::where('user_id', $user->id)->orderBy('id')->first();

        return $reseller ? (int) $reseller->id : null;
    }

    /**
     * Normalize a package reference, clearing values that no longer exist.
     *
     * A package may have been deleted while it was still referenced by the
     * settings row. Keeping that stale ID would make every settings save fail
     * the "exists" rule, even when the user is editing an unrelated tab.
     */
    private function normalizePackageReference(string $field, ?int $resellerId): void
    {
        $value = $this->input($field);

        if ($value === null || $value === '' || $value === '0') {
            $this->merge([$field => null]);

            return;
        }

        if (!is_numeric($value)) {
            $this->merge([$field => null]);

            return;
        }

        $query = ResellerPackage::query()->whereKey((int) $value);

        if ($resellerId) {
            $query->where('reseller_id', $resellerId);
        }

        if (!$query->exists()) {
            $this->merge([$field => null]);
        }
    }

    /**
     * Prepare inputs for validation.
     */
    protected function prepareForValidation(): void
    {
        $normalizeDigits = function ($val) {
            if ($val === null || $val === '') return null;
            return (int) ResellerHelper::cleanNumber($val);
        };

        if ($this->has('notification_mobile') && $this->input('notification_mobile') !== null) {
            $this->merge(['notification_mobile' => ResellerHelper::normalizeMobile($this->input('notification_mobile'))]);
        }

        if ($this->has('custom_domain_yearly_price')) {
            $this->merge(['custom_domain_yearly_price' => $normalizeDigits($this->input('custom_domain_yearly_price'))]);
        }
        if ($this->has('custom_domain_monthly_price')) {
            $this->merge(['custom_domain_monthly_price' => $normalizeDigits($this->input('custom_domain_monthly_price'))]);
        }
        if ($this->has('custom_domain_setup_fee')) {
            $this->merge(['custom_domain_setup_fee' => $normalizeDigits($this->input('custom_domain_setup_fee'))]);
        }
        if ($this->has('white_label_yearly_price')) {
            $this->merge(['white_label_yearly_price' => $normalizeDigits($this->input('white_label_yearly_price'))]);
        }
        if ($this->has('white_label_monthly_price')) {
            $this->merge(['white_label_monthly_price' => $normalizeDigits($this->input('white_label_monthly_price'))]);
        }
        if ($this->has('white_label_setup_fee')) {
            $this->merge(['white_label_setup_fee' => $normalizeDigits($this->input('white_label_setup_fee'))]);
        }
        if ($this->has('max_advance_renewal_cycles')) {
            $this->merge(['max_advance_renewal_cycles' => $normalizeDigits($this->input('max_advance_renewal_cycles'))]);
        }
        if ($this->has('reseller_rounding_factor')) {
            $this->merge(['reseller_rounding_factor' => $normalizeDigits($this->input('reseller_rounding_factor'))]);
        }
        if ($this->has('default_package_id')) {
            $this->normalizePackageReference('default_package_id', $this->resolvedResellerId());
        }

        if ($this->has('onboarding_tour_steps') && is_string($this->input('onboarding_tour_steps'))) {
            $decoded = json_decode($this->input('onboarding_tour_steps'), true);
            if (is_array($decoded)) {
                $this->merge(['onboarding_tour_steps' => $decoded]);
            }
        }

        if ($this->has('portal_featured_package_id')) {
            $this->normalizePackageReference('portal_featured_package_id', $this->resolvedResellerId());
        }

        if ($this->has('portal_hero_trust_badges') && is_string($this->input('portal_hero_trust_badges'))) {
            $decoded = json_decode($this->input('portal_hero_trust_badges'), true);
            if (is_array($decoded)) {
                $this->merge(['portal_hero_trust_badges' => array_values(array_filter(array_map('trim', $decoded)))]);
            }
        }

        if ($this->has('portal_allowed_periods') && is_string($this->input('portal_allowed_periods'))) {
            $decoded = json_decode($this->input('portal_allowed_periods'), true);
            if (is_array($decoded)) {
                $this->merge(['portal_allowed_periods' => array_values(array_filter($decoded))]);
            }
        }

        if ($this->has('portal_faq_items') && is_string($this->input('portal_faq_items'))) {
            $decoded = json_decode($this->input('portal_faq_items'), true);
            if (is_array($decoded)) {
                $cleanFaq = [];
                foreach ($decoded as $item) {
                    if (is_array($item) && (!empty(trim((string)($item['q'] ?? ''))) || !empty(trim((string)($item['a'] ?? ''))))) {
                        $cleanFaq[] = [
                            'q' => trim((string)($item['q'] ?? '')),
                            'a' => trim((string)($item['a'] ?? '')),
                        ];
                    }
                }
                $this->merge(['portal_faq_items' => $cleanFaq]);
            }
        }

        if ($this->has('portal_value_items') && is_string($this->input('portal_value_items'))) {
            $decoded = json_decode($this->input('portal_value_items'), true);
            if (is_array($decoded)) {
                $cleanItems = [];
                foreach ($decoded as $item) {
                    $title = is_array($item) ? trim((string)($item['title'] ?? '')) : '';
                    $text = is_array($item) ? trim((string)($item['text'] ?? '')) : '';
                    if ($title !== '' || $text !== '') {
                        $cleanItems[] = ['title' => $title, 'text' => $text];
                    }
                }
                $this->merge(['portal_value_items' => $cleanItems]);
            }
        }

        if ($this->has('landing_features') && is_string($this->input('landing_features'))) {
            $decoded = json_decode($this->input('landing_features'), true);
            if (is_array($decoded)) {
                $cleanFeatures = [];
                foreach ($decoded as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $title = trim((string)($item['title'] ?? ''));
                    $text = trim((string)($item['text'] ?? ''));
                    $icon = trim((string)($item['icon'] ?? 'sparkles'));
                    if ($title !== '' || $text !== '') {
                        $cleanFeatures[] = ['icon' => $icon ?: 'sparkles', 'title' => $title, 'text' => $text];
                    }
                }
                $this->merge(['landing_features' => $cleanFeatures]);
            }
        }

        if ($this->has('landing_stats') && is_string($this->input('landing_stats'))) {
            $decoded = json_decode($this->input('landing_stats'), true);
            if (is_array($decoded)) {
                $cleanStats = [];
                foreach ($decoded as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $value = trim((string)($item['value'] ?? ''));
                    $label = trim((string)($item['label'] ?? ''));
                    if ($value !== '' || $label !== '') {
                        $cleanStats[] = ['value' => $value, 'label' => $label];
                    }
                }
                $this->merge(['landing_stats' => $cleanStats]);
            }
        }

        if ($this->has('landing_faq_items') && is_string($this->input('landing_faq_items'))) {
            $decoded = json_decode($this->input('landing_faq_items'), true);
            if (is_array($decoded)) {
                $cleanFaq = [];
                foreach ($decoded as $item) {
                    if (!is_array($item)) {
                        continue;
                    }
                    $q = trim((string)($item['q'] ?? ''));
                    $a = trim((string)($item['a'] ?? ''));
                    if ($q !== '' || $a !== '') {
                        $cleanFaq[] = ['q' => $q, 'a' => $a];
                    }
                }
                $this->merge(['landing_faq_items' => $cleanFaq]);
            }
        }

        // Structural landing settings are submitted as JSON from Alpine models.
        foreach ([
            'landing_hero_trust_badges',
            'landing_hero_visual_items',
            'landing_section_intros',
            'landing_comparison_rows',
            'landing_steps',
            'landing_testimonials',
        ] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $decoded = json_decode($this->input($field), true);
                if (is_array($decoded)) {
                    $this->merge([$field => $decoded]);
                }
            }
        }
    }

    /**
     * Build an "exists" rule scoped to packages owned by the reseller.
     */
    private function packageExistsRule(?int $resellerId)
    {
        $rule = Rule::exists('reseller_packages', 'id');

        if ($resellerId) {
            $rule->where('reseller_id', $resellerId);
        }

        return $rule;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $resellerId = $this->resolvedResellerId();

        return [
            'default_plan_duration_months' => ['required', 'in:6,12,24,36'],
            'max_advance_renewal_cycles' => ['nullable', 'integer', 'min:0', 'max:120'],
            'auto_suspend_expired' => ['nullable', 'boolean'],
            'grace_period_days' => ['nullable', 'integer', 'min:0', 'max:90'],
            'notify_days_before_expiry' => ['nullable', 'integer', 'min:1', 'max:60'],
            'notification_email' => ['nullable', 'email', 'max:191'],
            'notification_mobile' => ['nullable', 'string', 'max:20'],
            'allow_custom_domains' => ['nullable', 'boolean'],
            'subdomain_pattern' => ['nullable', 'string', 'max:100'],
            'enable_default_package_registration' => ['nullable', 'boolean'],
            'default_package_id' => ['nullable', 'integer', $this->packageExistsRule($resellerId)],
            'custom_domain_yearly_price' => ['nullable', 'integer', 'min:0'],
            'custom_domain_monthly_price' => ['nullable', 'integer', 'min:0'],
            'custom_domain_setup_fee' => ['nullable', 'integer', 'min:0'],
            'white_label_yearly_price' => ['nullable', 'integer', 'min:0'],
            'white_label_monthly_price' => ['nullable', 'integer', 'min:0'],
            'white_label_setup_fee' => ['nullable', 'integer', 'min:0'],

            // Financial & Invoicing Settings
            'currency' => ['nullable', 'in:toman,rial'],
            'default_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'tax_mode' => ['nullable', 'string'],
            'reseller_rounding_mode' => ['nullable', 'string', 'in:none,up,down,nearest'],
            'reseller_rounding_factor' => ['nullable', 'integer', 'min:1'],
            'invoice_prefix' => ['nullable', 'string', 'max:20'],
            'invoice_middle_prefix' => ['nullable', 'string', 'max:20'],
            'invoice_suffix' => ['nullable', 'string', 'max:20'],
            'invoice_padding' => ['nullable', 'integer', 'min:1', 'max:10'],
            'invoice_auto' => ['nullable', 'boolean'],
            'invoice_terms' => ['nullable', 'string', 'max:2000'],
            'invoice_footer_note' => ['nullable', 'string', 'max:2000'],
            'reseller_use_global_payment_settings' => ['nullable', 'boolean'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_card_number' => ['nullable', 'string', 'max:30'],
            'bank_shaba_number' => ['nullable', 'string', 'max:35'],
            'bank_account_holder' => ['nullable', 'string', 'max:150'],

            // Print & Official Invoice Settings
            'reseller_print_mode' => ['nullable', 'in:standard,official'],
            'reseller_official_invoice_orientation' => ['nullable', 'in:portrait,landscape'],
            'reseller_stamp_standard_width' => ['nullable', 'integer', 'min:20', 'max:800'],
            'reseller_stamp_standard_height' => ['nullable', 'integer', 'min:20', 'max:600'],
            'reseller_stamp_official_width' => ['nullable', 'integer', 'min:20', 'max:800'],
            'reseller_stamp_official_height' => ['nullable', 'integer', 'min:20', 'max:600'],
            'reseller_economic_number' => ['nullable', 'string', 'max:50'],
            'reseller_national_id' => ['nullable', 'string', 'max:50'],
            'reseller_registration_number' => ['nullable', 'string', 'max:50'],
            'reseller_address' => ['nullable', 'string', 'max:500'],
            'reseller_postal_code' => ['nullable', 'string', 'max:20'],

            // Onboarding & Tour Settings
            'onboarding_tour_enabled' => ['nullable', 'boolean'],
            'onboarding_tour_display_mode' => ['nullable', 'string', 'in:bento,modal_wizard,sticky_banner'],
            'onboarding_tour_enforcement' => ['nullable', 'string', 'in:soft,strict_blocking,grace_period'],
            'onboarding_tour_grace_period_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'onboarding_tour_celebration_title' => ['nullable', 'string', 'max:150'],
            'onboarding_tour_celebration_message' => ['nullable', 'string', 'max:1000'],
            'onboarding_tour_steps' => ['nullable', 'array'],
            'onboarding_tour_optional_reminder_enabled' => ['nullable', 'boolean'],
            'onboarding_tour_optional_reminder_interval_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'onboarding_tour_optional_reminder_mode' => ['nullable', 'string', 'in:pill,card,banner'],

            // Portal & Public Pricing Settings
            'portal_hero_enabled' => ['nullable', 'boolean'],
            'portal_hero_badge' => ['nullable', 'string', 'max:150'],
            'portal_hero_title' => ['nullable', 'string', 'max:255'],
            'portal_hero_subtitle' => ['nullable', 'string', 'max:1000'],
            'portal_hero_trust_badges' => ['nullable', 'array'],
            'portal_default_period' => ['nullable', 'string', 'max:50'],
            'portal_allowed_periods' => ['nullable', 'array'],
            'portal_grid_columns' => ['nullable', 'string', 'in:2,3,4'],
            'portal_package_sort' => ['nullable', 'string', 'in:features_desc,price_asc,price_desc,sort_order'],
            'portal_featured_package_id' => ['nullable', 'integer', $this->packageExistsRule($resellerId)],
            'portal_show_daily_price' => ['nullable', 'boolean'],
            'portal_show_setup_fee' => ['nullable', 'boolean'],
            'portal_cta_text' => ['nullable', 'string', 'max:100'],
            'portal_enable_filters' => ['nullable', 'boolean'],
            'portal_enable_module_filter' => ['nullable', 'boolean'],
            'portal_comparison_mode' => ['nullable', 'string', 'in:collapsible,expanded,disabled'],
            'portal_faq_enabled' => ['nullable', 'boolean'],
            'portal_faq_items' => ['nullable', 'array'],
            'portal_checkout_fast_track' => ['nullable', 'boolean'],
            'portal_value_enabled' => ['nullable', 'boolean'],
            'portal_value_title' => ['nullable', 'string', 'max:255'],
            'portal_value_text' => ['nullable', 'string', 'max:3000'],
            'portal_value_items' => ['nullable', 'array', 'max:12'],
            'portal_value_items.*.title' => ['nullable', 'string', 'max:150'],
            'portal_value_items.*.text' => ['nullable', 'string', 'max:1000'],

            // Tenant Landing (Homepage) Settings
            'landing_primary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'landing_hero_badge' => ['nullable', 'string', 'max:150'],
            'landing_hero_title' => ['nullable', 'string', 'max:255'],
            'landing_hero_subtitle' => ['nullable', 'string', 'max:1000'],
            'landing_about_title' => ['nullable', 'string', 'max:255'],
            'landing_about_text' => ['nullable', 'string', 'max:3000'],
            'landing_features' => ['nullable', 'array', 'max:12'],
            'landing_features.*.icon' => ['nullable', 'string', 'max:30'],
            'landing_features.*.title' => ['nullable', 'string', 'max:150'],
            'landing_features.*.text' => ['nullable', 'string', 'max:600'],
            'landing_stats' => ['nullable', 'array', 'max:8'],
            'landing_stats.*.value' => ['nullable', 'string', 'max:50'],
            'landing_stats.*.label' => ['nullable', 'string', 'max:100'],
            'landing_faq_items' => ['nullable', 'array', 'max:15'],
            'landing_faq_items.*.q' => ['nullable', 'string', 'max:255'],
            'landing_faq_items.*.a' => ['nullable', 'string', 'max:2000'],
            'landing_testimonials' => ['nullable', 'array', 'max:6'],
            'landing_testimonials.*.name' => ['nullable', 'string', 'max:120'],
            'landing_testimonials.*.role' => ['nullable', 'string', 'max:120'],
            'landing_testimonials.*.text' => ['nullable', 'string', 'max:600'],
            'landing_testimonials.*.rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'landing_show_testimonials' => ['nullable', 'boolean'],
            'landing_show_booking' => ['nullable', 'boolean'],
            'landing_show_features' => ['nullable', 'boolean'],
            'landing_show_about' => ['nullable', 'boolean'],
            'landing_show_stats' => ['nullable', 'boolean'],
            'landing_show_faq' => ['nullable', 'boolean'],
            'landing_show_market' => ['nullable', 'boolean'],
            'landing_show_portal' => ['nullable', 'boolean'],
            'landing_container_width' => ['nullable', 'in:compact,standard,wide'],
            'landing_hero_layout' => ['nullable', 'in:split,centered'],
            'landing_hero_cta_label' => ['nullable', 'string', 'max:80'],
            'landing_hero_login_label' => ['nullable', 'string', 'max:80'],
            'landing_hero_trust_badges' => ['nullable', 'array', 'max:6'],
            'landing_hero_trust_badges.*' => ['nullable', 'string', 'max:80'],
            'landing_hero_visual_enabled' => ['nullable', 'boolean'],
            'landing_hero_visual_title' => ['nullable', 'string', 'max:150'],
            'landing_hero_visual_items' => ['nullable', 'array', 'max:4'],
            'landing_hero_visual_items.*.label' => ['nullable', 'string', 'max:80'],
            'landing_hero_visual_items.*.value' => ['nullable', 'string', 'max:50'],
            'landing_hero_visual_items.*.icon' => ['nullable', 'string', 'max:30'],
            'landing_section_intros' => ['nullable', 'array'],
            'landing_section_intros.*.eyebrow' => ['nullable', 'string', 'max:120'],
            'landing_section_intros.*.title' => ['nullable', 'string', 'max:200'],
            'landing_section_intros.*.subtitle' => ['nullable', 'string', 'max:500'],
            'landing_show_comparison' => ['nullable', 'boolean'],
            'landing_comparison_before_title' => ['nullable', 'string', 'max:120'],
            'landing_comparison_after_title' => ['nullable', 'string', 'max:120'],
            'landing_comparison_rows' => ['nullable', 'array', 'max:8'],
            'landing_comparison_rows.*.title' => ['nullable', 'string', 'max:150'],
            'landing_comparison_rows.*.before' => ['nullable', 'string', 'max:300'],
            'landing_comparison_rows.*.after' => ['nullable', 'string', 'max:300'],
            'landing_show_steps' => ['nullable', 'boolean'],
            'landing_steps' => ['nullable', 'array', 'max:6'],
            'landing_steps.*.title' => ['nullable', 'string', 'max:150'],
            'landing_steps.*.text' => ['nullable', 'string', 'max:500'],
            'landing_show_cta' => ['nullable', 'boolean'],
            'landing_cta_primary_label' => ['nullable', 'string', 'max:80'],
            'landing_cta_secondary_label' => ['nullable', 'string', 'max:80'],
            'landing_cta_tone' => ['nullable', 'in:dark,tint'],
            'landing_show_sticky_cta' => ['nullable', 'boolean'],
            'landing_sticky_cta_label' => ['nullable', 'string', 'max:120'],
            'landing_meta_description' => ['nullable', 'string', 'max:500'],
            'landing_og_title' => ['nullable', 'string', 'max:255'],
            'landing_og_description' => ['nullable', 'string', 'max:500'],
            'landing_contact_hours' => ['nullable', 'string', 'max:120'],

            // Platform (infrastructure) modules selection (super-admin only)
            'platform_modules_present' => ['nullable'],
            'platform_modules' => ['nullable', 'array'],
            'platform_modules.*' => ['string', 'max:100'],

            // Branding fields
            'company_name' => ['nullable', 'string', 'max:150'],
            'brand_title' => ['nullable', 'string', 'max:150'],
            'brand_primary_color' => ['nullable', 'string', 'regex:/^#([a-f0-9]{6}|[a-f0-9]{3})$/i'],
            'brand_footer_text' => ['nullable', 'string', 'max:300'],
            'support_phone' => ['nullable', 'string', 'max:30'],
            'support_email' => ['nullable', 'email', 'max:150'],
            'brand_logo' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,svg,webp,bmp,ico,avif,tiff,x-icon', 'max:2048'],
            'brand_favicon' => ['nullable', 'file', 'mimes:ico,png,jpg,jpeg,gif,svg,webp,bmp,avif,tiff,x-icon', 'max:1024'],
            'brand_seal_signature' => ['nullable', 'file', 'mimes:jpeg,png,jpg,gif,svg,webp,bmp', 'max:2048'],
            'remove_brand_logo' => ['nullable', 'boolean'],
            'remove_brand_favicon' => ['nullable', 'boolean'],
            'remove_brand_seal_signature' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Persian validation messages.
     */
    public function messages(): array
    {
        return [
            'default_plan_duration_months.required' => 'انتخاب مدت‌زمان پیش‌فرض لایسنس اولیه الزامی است.',
            'default_plan_duration_months.in' => 'مدت‌زمان لایسنس باید یکی از مقادیر ۶، ۱۲، ۲۴ یا ۳۶ ماه باشد.',
            'grace_period_days.integer' => 'مهلت ارفاقی باید یک عدد صحیح باشد.',
            'grace_period_days.min' => 'مهلت ارفاقی نمی‌تواند منفی باشد.',
            'grace_period_days.max' => 'حداکثر مهلت ارفاقی ۹۰ روز است.',
            'notify_days_before_expiry.integer' => 'روزهای هشدار انقضا باید عدد صحیح باشد.',
            'notify_days_before_expiry.min' => 'روزهای هشدار انقضا حداقل باید ۱ روز باشد.',
            'notify_days_before_expiry.max' => 'روزهای هشدار انقضا حداکثر می‌تواند ۶۰ روز باشد.',
            'notification_email.email' => 'فرمت ایمیل اطلاعیه‌ها معتبر نیست.',
            'notification_mobile.max' => 'شماره موبایل نمی‌تواند بیش از ۲۰ کاراکتر باشد.',
            'company_name.max' => 'نام شرکت نمی‌تواند بیش از ۱۵۰ کاراکتر باشد.',
            'support_email.email' => 'فرمت ایمیل پشتیبانی معتبر نمی‌باشد.',
            'brand_logo.file' => 'فایل لوگو باید یک تصویر معتبر باشد.',
            'brand_logo.mimes' => 'فرمت فایل لوگو معتبر نیست (فرمت‌های تصویری مانند PNG، JPG، SVG، WebP، GIF و... مجاز هستند).',
            'brand_logo.max' => 'حجم فایل لوگو نباید بیش از ۲ مگابایت باشد.',
            'brand_favicon.file' => 'فایل فاوآیکون باید یک تصویر یا آیکون معتبر باشد.',
            'brand_favicon.mimes' => 'فرمت فایل فاوآیکون معتبر نیست (فرمت‌های آیکون و تصویر مانند ICO، PNG، SVG، WebP، JPG و... مجاز هستند).',
            'brand_favicon.max' => 'حجم فایل فاوآیکون نباید بیش از ۱ مگابایت باشد.',
            'brand_seal_signature.file' => 'فایل مهر و امضا باید یک تصویر معتبر باشد.',
            'brand_seal_signature.mimes' => 'فرمت فایل مهر و امضا معتبر نیست (فرمت‌های مجاز: PNG, JPG, WebP, SVG).',
            'brand_seal_signature.max' => 'حجم فایل مهر و امضا نباید بیش از ۲ مگابایت باشد.',
        ];
    }
}
