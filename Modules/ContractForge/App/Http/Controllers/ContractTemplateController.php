<?php

namespace Modules\ContractForge\App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Modules\ContractForge\App\Models\ContractAttachment;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ContractForge\Services\ContractSigningService;

class ContractTemplateController extends Controller
{
    public function index(Request $request)
    {
        $query = ContractModuleHelper::templateQueryForUser(auth()->user());

        if ($request->filled('search')) {
            $search = trim((string) $request->query('search'));
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('entity_type')) {
            $query->where('entity_type', (string) $request->query('entity_type'));
        }

        if ($request->filled('purpose')) {
            $query->where('purpose', (string) $request->query('purpose'));
        }

        if ($request->filled('status')) {
            if ($request->query('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->query('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $perPage = min(100, max(5, (int) $request->query('per_page', 15)));
        $templates = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();
        $entityTypes = ContractModuleHelper::getAvailableEntityTypes();

        return view('contractforge::user.templates.index', compact('templates', 'entityTypes'));
    }

    public function create(Request $request)
    {
        $entityTypes = ContractModuleHelper::getAvailableEntityTypes();
        $defaultEntityType = old('entity_type', $request->query('entity_type', array_key_first($entityTypes) ?? 'treatment_plan'));
        if (!array_key_exists((string) $defaultEntityType, $entityTypes)) {
            $defaultEntityType = array_key_first($entityTypes) ?? 'treatment_plan';
        }
        $defaultPurpose = old('purpose', $request->query('purpose', 'general'));
        if (!in_array($defaultPurpose, ['general', 'kyc'], true)) {
            $defaultPurpose = 'general';
        }
        $tokens = $this->getAvailableTokens($defaultEntityType);
        $tokensByEntityType = [];
        foreach (array_keys($entityTypes) as $et) {
            $tokensByEntityType[$et] = $this->getAvailableTokens($et);
        }

        $fieldServiceActive = ContractModuleHelper::isModuleActive('FieldService');
        $bookingActive = ContractModuleHelper::isModuleActive('Booking');
        $technicianPresetBlocks = $fieldServiceActive ? $this->getTechnicianPresetBlocks() : [];
        $technicianTermsPresetBlocks = $fieldServiceActive ? $this->getTechnicianTermsPresetBlocks() : [];

        $sourceTemplate = null;
        if ($request->filled('duplicate_id')) {
            $sourceTemplate = ContractModuleHelper::templateQueryForUser(auth()->user())
                ->whereKey($request->duplicate_id)
                ->first();
        }

        $attachments = ContractAttachment::where('is_active', true)->orderBy('name')->get();
        foreach ($attachments as $att) {
            if (!empty($att->code)) {
                $tokens['attachment:' . $att->code] = 'پیوست: ' . $att->name;
            }
        }

        $templateSigningConfig = $sourceTemplate?->signing_config ?? null;
        $signingDefaults = app(ContractSigningService::class)->getConfig();

        return view('contractforge::user.templates.create', compact(
            'entityTypes',
            'tokens',
            'tokensByEntityType',
            'sourceTemplate',
            'fieldServiceActive',
            'bookingActive',
            'technicianPresetBlocks',
            'technicianTermsPresetBlocks',
            'attachments',
            'defaultEntityType',
            'defaultPurpose',
            'templateSigningConfig',
            'signingDefaults'
        ));
    }

    public function store(Request $request)
    {
        $owner = auth()->user();

        // Entity types are a whitelist scoped to the acting user: `sub_account`
        // is reseller-only, so a plain tenant user can never create such a
        // template even by forging the request.
        $allowedEntityTypes = array_keys(ContractModuleHelper::getAvailableEntityTypes($owner));

        $request->validate([
            'name' => 'required|string|max:255',
            'entity_type' => 'required|string|in:' . implode(',', $allowedEntityTypes ?: ['none']),
            'purpose' => 'nullable|in:general,kyc',
            'blocks' => 'nullable|array',
            'css_style' => 'nullable|string',
            'signing_config_enabled' => 'nullable|boolean',
            'signing_checkbox_enabled' => 'nullable|boolean',
            'signing_checkbox_required' => 'nullable|boolean',
            'signing_checkbox_text' => 'nullable|string|max:500',
            'signing_require_scroll' => 'nullable|boolean',
            'signing_hand_enabled' => 'nullable|boolean',
            'signing_hand_required' => 'nullable|boolean',
            'signing_hand_embed_in_pdf' => 'nullable|boolean',
            'signing_otp_enabled' => 'nullable|boolean',
            'signing_otp_required' => 'nullable|boolean',
            'signing_otp_pattern_id' => 'nullable|string|max:120',
            'signing_otp_message_template' => 'nullable|string|max:500',
            'signing_otp_length' => 'nullable|integer|min:4|max:8',
            'signing_otp_ttl' => 'nullable|integer|min:1|max:15',
            'signing_otp_cooldown' => 'nullable|integer|min:15|max:300',
            'signing_otp_max_resends' => 'nullable|integer|min:1|max:10',
            'signing_otp_max_attempts' => 'nullable|integer|min:3|max:10',
        ]);

        $signingConfig = $this->resolveSigningConfigFromRequest($request);

        // Default block structure if none provided
        $blocks = $request->blocks ? array_values($request->blocks) : [
            ['type' => 'header', 'title' => 'قرارداد درمان'],
            ['type' => 'text', 'content' => "این قرارداد فی‌مابین طرفین منعقد گردید.\nنام بیمار: {patient_name}\nتاریخ: {today_jalali}"],
            ['type' => 'table', 'content' => 'plan_items_table'],
            ['type' => 'footer', 'content' => 'مهر و امضای پزشک / امضای بیمار']
        ];

        ContractTemplate::create([
            'name' => $request->name,
            'entity_type' => $request->entity_type,
            'purpose' => $request->input('purpose', 'general'),
            'reseller_id' => ContractModuleHelper::currentResellerId($owner),
            'tenant_id' => $owner?->tenant_id,
            'blocks' => $blocks,
            'css_style' => $request->css_style,
            'signing_config' => $signingConfig,
            'created_by' => auth()->id() ?: 1,
            'is_active' => true,
        ]);

        return redirect()->route('user.contracts.templates.index')
            ->with('success', 'قالب قرارداد با موفقیت ایجاد شد.');
    }

    public function edit(ContractTemplate $template)
    {
        abort_unless(ContractModuleHelper::canUseTemplate($template), 403);
        $entityTypes = ContractModuleHelper::getAvailableEntityTypes();
        $tokens = $this->getAvailableTokens($template->entity_type);
        $tokensByEntityType = [];
        foreach (array_keys($entityTypes) as $et) {
            $tokensByEntityType[$et] = $this->getAvailableTokens($et);
        }

        $fieldServiceActive = ContractModuleHelper::isModuleActive('FieldService');
        $bookingActive = ContractModuleHelper::isModuleActive('Booking');
        $technicianPresetBlocks = $fieldServiceActive ? $this->getTechnicianPresetBlocks() : [];
        $technicianTermsPresetBlocks = $fieldServiceActive ? $this->getTechnicianTermsPresetBlocks() : [];

        $attachments = ContractAttachment::where('is_active', true)->orderBy('name')->get();
        foreach ($attachments as $att) {
            if (!empty($att->code)) {
                $tokens['attachment:' . $att->code] = 'پیوست: ' . $att->name;
            }
        }

        $templateSigningConfig = $template->signing_config;
        $signingDefaults = app(ContractSigningService::class)->getConfig();

        return view('contractforge::user.templates.edit', compact(
            'template',
            'entityTypes',
            'tokens',
            'tokensByEntityType',
            'fieldServiceActive',
            'bookingActive',
            'technicianPresetBlocks',
            'technicianTermsPresetBlocks',
            'attachments',
            'templateSigningConfig',
            'signingDefaults'
        ));
    }

    public function update(Request $request, ContractTemplate $template)
    {
        abort_unless(ContractModuleHelper::canUseTemplate($template), 403);

        $allowedEntityTypes = array_keys(ContractModuleHelper::getAvailableEntityTypes(auth()->user()));

        // A stored template keeps its own entity type editable even when that
        // type is no longer offered (e.g. a module was disabled meanwhile).
        if (is_string($template->entity_type)
            && $template->entity_type !== ''
            && ! in_array($template->entity_type, $allowedEntityTypes, true)) {
            $allowedEntityTypes[] = $template->entity_type;
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'entity_type' => 'required|string|in:' . implode(',', $allowedEntityTypes ?: ['none']),
            'purpose' => 'nullable|in:general,kyc',
            'blocks' => 'nullable|array',
            'css_style' => 'nullable|string',
            'signing_config_enabled' => 'nullable|boolean',
            'signing_checkbox_enabled' => 'nullable|boolean',
            'signing_checkbox_required' => 'nullable|boolean',
            'signing_checkbox_text' => 'nullable|string|max:500',
            'signing_require_scroll' => 'nullable|boolean',
            'signing_hand_enabled' => 'nullable|boolean',
            'signing_hand_required' => 'nullable|boolean',
            'signing_hand_embed_in_pdf' => 'nullable|boolean',
            'signing_otp_enabled' => 'nullable|boolean',
            'signing_otp_required' => 'nullable|boolean',
            'signing_otp_pattern_id' => 'nullable|string|max:120',
            'signing_otp_message_template' => 'nullable|string|max:500',
            'signing_otp_length' => 'nullable|integer|min:4|max:8',
            'signing_otp_ttl' => 'nullable|integer|min:1|max:15',
            'signing_otp_cooldown' => 'nullable|integer|min:15|max:300',
            'signing_otp_max_resends' => 'nullable|integer|min:1|max:10',
            'signing_otp_max_attempts' => 'nullable|integer|min:3|max:10',
        ]);

        $signingConfig = $request->has('signing_config_enabled')
            ? $this->resolveSigningConfigFromRequest($request)
            : $template->signing_config;

        $template->update([
            'name' => $request->name,
            'entity_type' => $request->entity_type,
            'purpose' => $request->input('purpose', $template->purpose ?: 'general'),
            'blocks' => $request->blocks ? array_values($request->blocks) : [],
            'css_style' => $request->css_style,
            'signing_config' => $signingConfig,
        ]);

        return redirect()->route('user.contracts.templates.index')
            ->with('success', 'قالب قرارداد با موفقیت ویرایش شد.');
    }

    /**
     * Build the template-level signing config from the form, or null to inherit
     * the tenant-level defaults.
     */
    protected function resolveSigningConfigFromRequest(Request $request): ?array
    {
        if (! $request->boolean('signing_config_enabled')) {
            return null;
        }

        $cfg = [
            'steps_order' => ContractSigningService::ALL_STEPS,
            'checkbox_enabled' => $request->boolean('signing_checkbox_enabled'),
            'checkbox_required' => $request->boolean('signing_checkbox_required'),
            'checkbox_text' => trim((string) $request->input('signing_checkbox_text', ''))
                ?: 'کلیه مفاد، شرایط و پیوست‌های این قرارداد را با دقت مطالعه کرده و می‌پذیرم.',
            'require_scroll' => $request->boolean('signing_require_scroll'),
            'hand_enabled' => $request->boolean('signing_hand_enabled'),
            'hand_required' => $request->boolean('signing_hand_required'),
            'hand_embed_in_pdf' => $request->boolean('signing_hand_embed_in_pdf'),
            'otp_enabled' => $request->boolean('signing_otp_enabled'),
            'otp_required' => $request->boolean('signing_otp_required'),
            'otp_pattern_id' => trim((string) $request->input('signing_otp_pattern_id', '')),
            'otp_message_template' => trim((string) $request->input('signing_otp_message_template', ''))
                ?: 'کد تأیید امضای قرارداد {contract_number}: {code}',
            'otp_length' => max(4, min(8, (int) $request->input('signing_otp_length', 5))),
            'otp_ttl' => max(1, min(15, (int) $request->input('signing_otp_ttl', 3))),
            'otp_cooldown' => max(15, min(300, (int) $request->input('signing_otp_cooldown', 60))),
            'otp_max_resends' => max(1, min(10, (int) $request->input('signing_otp_max_resends', 5))),
            'otp_max_attempts' => max(3, min(10, (int) $request->input('signing_otp_max_attempts', 5))),
        ];

        $cfg['checkbox_required'] = $cfg['checkbox_enabled'] && $cfg['checkbox_required'];
        $cfg['hand_required'] = $cfg['hand_enabled'] && $cfg['hand_required'];
        $cfg['otp_required'] = $cfg['otp_enabled'] && $cfg['otp_required'];

        if (! $cfg['checkbox_required'] && ! $cfg['hand_required'] && ! $cfg['otp_required']) {
            throw ValidationException::withMessages([
                'signing_config_enabled' => 'برای فعال‌سازی تنظیمات اختصاصی امضا، حداقل یک روش تأیید باید فعال و اجباری باشد.',
            ]);
        }

        return $cfg;
    }

    public function destroy(ContractTemplate $template)
    {
        abort_unless(ContractModuleHelper::canUseTemplate($template), 403);
        $template->delete();
        return redirect()->route('user.contracts.templates.index')
            ->with('success', 'قالب قرارداد با موفقیت حذف شد.');
    }

    protected function getAvailableTokens(string $entityType): array
    {
        if ($entityType === 'user') {
            return [
                'contract_number'         => 'شماره یکتای قرارداد',
                'today_jalali'            => 'تاریخ امروز (جلالی)',
                'user_id'                 => 'شناسه کاربر',
                'user_name'               => 'نام کاربر',
                'user_email'              => 'ایمیل کاربر',
                'user_mobile'             => 'موبایل کاربر',
                'user_role_names'         => 'نقش‌های کاربر (فارسی)',
                'user_role_keys'          => 'نقش‌های کاربر (کلید سیستمی)',
                'user_account_age_days'   => 'عمر حساب (روز)',
                'user_account_age_years'  => 'عمر حساب (سال)',
                'user_created_at_jalali'  => 'تاریخ عضویت (جلالی)',
                'user_created_at'         => 'تاریخ عضویت (میلادی)',
            ];
        }

        if ($entityType === 'sub_account') {
            return [
                'contract_number'              => 'شماره یکتای قرارداد',
                'today_jalali'                 => 'تاریخ امروز (جلالی)',
                'sub_account_id'               => 'شناسه زیرمجموعه',
                'sub_account_name'             => 'نام زیرمجموعه',
                'sub_account_email'            => 'ایمیل زیرمجموعه',
                'sub_account_mobile'           => 'موبایل زیرمجموعه',
                'sub_account_company'          => 'نام شرکت / مجموعه زیرمجموعه',
                'sub_account_status'           => 'وضعیت زیرمجموعه (کلید سیستمی)',
                'sub_account_status_label'     => 'وضعیت زیرمجموعه (فارسی)',
                'sub_account_created_at'       => 'تاریخ ثبت زیرمجموعه (میلادی)',
                'sub_account_created_at_jalali' => 'تاریخ ثبت زیرمجموعه (جلالی)',
                'reseller_name'                => 'نام نمایندگی صادرکننده',
                'tenant_name'                  => 'نام مجموعه (تننت) زیرمجموعه',
            ];
        }

        if ($entityType === 'treatment_plan') {
            return [
                'contract_number' => 'شماره یکتای قرارداد',
                'patient_name' => 'نام بیمار',
                'patient_phone' => 'شماره تماس بیمار',
                'patient_national_code' => 'کد ملی بیمار',
                'patient_case_number' => 'شماره پرونده بیمار',
                'patient_email' => 'ایمیل بیمار',
                'plan_id' => 'شناسه طرح درمان',
                'plan_status' => 'وضعیت طرح درمان',
                'plan_date' => 'تاریخ طرح درمان (جلالی)',
                'today_jalali' => 'تاریخ امروز (جلالی)',
                'system_currency' => 'واحد پول سیستم (تومان/ریال)',
                'clinic_name' => 'نام کلینیک / مجموعه',
                'clinic_phone' => 'شماره تماس کلینیک',
                'clinic_address' => 'آدرس کلینیک',

                // Monetary amounts in numbers
                'plan_total' => 'مبلغ کل طرح درمان (عدد)',
                'plan_final_payable' => 'مبلغ نهایی قابل پرداخت (عدد)',
                'plan_discount' => 'مبلغ تخفیف (عدد)',
                'plan_tax' => 'مبلغ مالیات (عدد)',

                // Monetary amounts in words
                'plan_total_in_words' => 'مبلغ کل به حروف (مثال: سیصد میلیون تومان)',
                'plan_final_payable_in_words' => 'مبلغ نهایی قابل پرداخت به حروف',
                'plan_discount_in_words' => 'مبلغ تخفیف به حروف',
                'plan_tax_in_words' => 'مبلغ مالیات به حروف',
                'plan_notes' => 'یادداشت‌های طرح درمان',

                // Installment tokens
                'installment_option_title' => 'عنوان روش پرداخت اقساطی',
                'installment_down_payment' => 'مبلغ پیش‌پرداخت (عدد)',
                'installment_down_payment_in_words' => 'مبلغ پیش‌پرداخت به حروف',
                'installment_down_payment_percent' => 'درصد پیش‌پرداخت (فقط عدد، مثال: 20)',
                'installment_down_payment_percent_label' => 'درصد پیش‌پرداخت با پسوند (مثال: ۲۰ درصد)',
                'installment_fee_value' => 'مبلغ سود / کارمزد اقساط (عدد)',
                'installment_fee_value_in_words' => 'مبلغ سود / کارمزد اقساط به حروف',
                'installment_fee_percent' => 'درصد سود / کارمزد اقساط (فقط عدد، مثال: 4)',
                'installment_fee_percent_label' => 'درصد سود / کارمزد اقساط با پسوند (مثال: ۴ درصد)',
                'installment_profit_amount' => 'مبلغ سود اقساط (مترادف fee_value)',
                'installment_profit_in_words' => 'مبلغ سود اقساط به حروف',
                'installment_profit_percent' => 'درصد سود اقساط (فقط عدد)',
                'installment_profit_percent_label' => 'درصد سود اقساط با پسوند (مثال: ۴ درصد)',
                'installment_monthly_amount' => 'مبلغ هر قسط ماهیانه (عدد)',
                'installment_monthly_amount_in_words' => 'مبلغ هر قسط به حروف',
                'installment_remaining_amount' => 'مبلغ باقیمانده اقساط (عدد)',
                'installment_remaining_amount_in_words' => 'مبلغ باقیمانده اقساط به حروف',
                'installment_months' => 'تعداد ماه‌های اقساط',
                'installment_due_day' => 'روز سررسید اقساط',
                'installment_start_date' => 'تاریخ شروع اقساط',
                'total_cheques' => 'تعداد چک‌های دریافتی',
                'total_installment_stages' => 'تعداد مراحل پرداخت',

                // Tables
                'plan_items_table' => 'جدول خدمات و ایمپلنت‌ها (HTML)',
                'cheques_table' => 'جدول چک‌های دریافتی (HTML)',
                'installment_breakdown_table' => 'جدول اقساط و مراحل پرداخت (HTML)',
            ];
        }
        if ($entityType === 'field_service_technician') {
            $tokens = [
                'contract_number'         => 'شماره یکتای قرارداد',
                'technician_id'           => 'شناسه تکنسین',
                'technician_name'         => 'نام و نام خانوادگی تکنسین',
                'technician_first_name'   => 'نام تکنسین',
                'technician_last_name'    => 'نام خانوادگی تکنسین',
                'technician_mobile'       => 'شماره موبایل تکنسین',
                'technician_radius_km'    => 'شعاع فعالیت (کیلومتر)',
                'technician_tier'         => 'سطح تکنسین',
                'technician_status'       => 'وضعیت تکنسین',
                'technician_verified_at'  => 'تاریخ تایید احراز هویت',
                'technician_skills_list'  => 'لیست متنی تخصص‌ها و خدمات',
                'technician_skills_table' => 'جدول تخصص‌ها و خدمات (HTML)',
                'platform_name'           => 'نام پلتفرم / مجموعه',
                'today_jalali'            => 'تاریخ امروز (جلالی)',
            ];

            if (class_exists(\App\Models\CustomUserField::class)) {
                $customFields = \App\Models\CustomUserField::where('role_name', 'technician')->orderBy('id')->get();
                $reservedKeys = array_keys($tokens);

                foreach ($customFields as $field) {
                    $key = in_array($field->field_name, $reservedKeys, true)
                        ? 'cf_' . $field->field_name
                        : $field->field_name;
                    $tokens[$key] = ($field->label ?: $field->field_name) . ' (فیلد سفارشی)';
                }
            }

            return $tokens;
        }

        return [];
    }

    protected function getTechnicianPresetBlocks(): array
    {
        return [
            [
                'type' => 'header',
                'align' => 'center',
                'show_border' => '1',
                'title' => 'قرارداد همکاری و عضویت تکنسین در اپلیکیشن «اجی‌مجی»',
                'subtitle' => 'شرکت زانیار آزادیار سهند (صاحب اپلیکیشن «اجی‌مجی») و تکنسین مستقل',
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۱: طرفین قرارداد',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۱-۱) شرکت: شرکت زانیار آزادیار سهند، به شماره ثبت {company_registration_number}، شناسه ملی {company_national_id}، کد اقتصادی {company_economic_code}، کد پستی {company_postal_code}، تلفن {company_phone}، با نمایندگی آقایان برزو ناظری‌راد و محمد براری تنکابنی، دارندگان حق امضای مجاز طبق آگهی روزنامه رسمی شماره {official_gazette_number} مورخ {official_gazette_date} (که از این پس «شرکت» نامیده می‌شود).\n\n۱-۲) تکنسین: آقای/خانم {technician_name} فرزند {father_name}، به شماره ملی {national_code}، شماره شناسنامه {birth_certificate_number}، دارای پروانه کسب/گواهی مهارت فنی شماره {license_number} (تاریخ اعتبار {license_expiry}) صادره از {license_issuer}، کد پستی {postal_code}، تلفن همراه {technician_mobile} (که از این پس «تکنسین» نامیده می‌شود).\n\n۱-۳) رشته و حوزه تخصصی تکنسین: تکنسین رشته/حرفه تخصصی خود را که مطابق پروانه کسب یا گواهی مهارت وی است، در این محل می‌نویسد: {technician_skills_list} (مثال: تأسیسات، برق ساختمان، لوله‌کشی، نصب و تعمیر وسایل سرمایشی و گرمایشی، تعمیر لوازم خانگی، نقاشی ساختمان، نجاری و غیره). ارائه خدمات در خارج از رشته‌ی مندرج در این بند و مدارک پیوست، ممنوع است. افزودن یا تغییر رشته، منوط به ارائه مدارک معتبر و تأیید کتبی شرکت است.\n\n۱-۴) اقرار طرفین: شرکت و تکنسین اقرار می‌کنند که دارای اهلیت قانونی برای انعقاد این قرارداد هستند و نمایندگان شرکت اختیار قانونی امضا دارند. مدارک هویت و صلاحیت تکنسین و مدارک اختیار امضای شرکت (روزنامه رسمی) به ترتیب به عنوان پیوست‌های ۱ و ۲ ضمیمه این قرارداد است.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۲: تعاریف',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۲-۱) سامانه: اپلیکیشن و وب‌سایت «اجی‌مجی» که شرکت از طریق آن درخواست خدمات فنی و خانگی را از شهروندان دریافت و به تکنسین‌های ثبت‌نام‌شده ارجاع می‌دهد.\n۲-۲) مشتری: شخص حقیقی یا حقوقی که از طریق سامانه درخواست خدمات ثبت می‌کند.\n۲-۳) کار: هر درخواست خدمات که از طریق سامانه به تکنسین ارجاع می‌شود و تکنسین آن را می‌پذیرد.\n۲-۴) دستمزد خالص خدمات: مبلغی که مشتری بابت اجرت و دستمزد کار انجام‌شده به‌طور واقعی پرداخت کرده است. این مبلغ شامل هزینه قطعات و لوازم، مالیات و عوارض (از جمله مالیات بر ارزش افزوده)، هزینه ایاب و ذهاب، کارمزدها و مبالغ مستردشده نیست و تخفیف‌ها از آن کسر می‌شود.\n۲-۵) کار موفق: کاری که مشتری تأیید نهایی آن را در سامانه ثبت کرده یا ظرف ۲۴ تا ۴۸ ساعت پس از اعلام اتمام کار به آن اعتراض نکرده و وجه آن به‌طور کامل پرداخت شده باشد.\n۲-۶) کمیسیون: مبلغی که تکنسین بابت دریافت خدمات ارجاع و استفاده از سامانه به شرکت می‌پردازد (ماده ۶).",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۳: موضوع قرارداد',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "موضوع قرارداد عبارت است از همکاری غیرانحصاری طرفین، به منظور ارجاع درخواست‌های مشتریان از طریق سامانه به تکنسین برای ارائه خدمات فنی در رشته‌ی مندرج در بند ۱-۳، شامل نصب، راه‌اندازی، تعمیر و سرویس، در محدوده جغرافیایی {city} و تعیین کمیسیون شرکت در قبال این ارجاع.\nاین قرارداد به استناد قانون مدنی، قانون حمایت از حقوق مصرف‌کنندگان، قانون تجارت الکترونیکی و سایر قوانین حاکم منعقد شده است.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۴: تعهدات شرکت',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۴-۱) ثبت تکنسین در سامانه و ارجاع درخواست‌های مشتریان متناسب با تخصص و محدوده فعالیت او. شرکت هیچ حداقلی از تعداد یا حجم ارجاع را تعهد نمی‌کند.\n۴-۲) ارائه اطلاعات کافی و صحیح درباره هر کار (نوع خدمت، نشانی و زمان درخواستی مشتری) پیش از پذیرش توسط تکنسین.\n۴-۳) ارائه گزارش ماهانه شفاف شامل فهرست کارهای انجام‌شده، تعداد کار موفق، دستمزد خالص هر کار و کمیسیون محاسبه‌شده.\n۴-۴) رسیدگی منصفانه به شکایات مشتریان و اطلاع‌رسانی به تکنسین و شنیدن دفاعیات او پیش از هرگونه اقدام تنبیهی (به‌جز اقدامات فوری موضوع بند ۱۱-۴).\n۴-۵) رعایت اصل عدم تبعیض در ارجاع کار میان تکنسین‌های واجد شرایط و عدم افشای اطلاعات تکنسین بدون رضایت او، مگر به حکم مراجع قانونی یا در حد لازم برای اجرای کار.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۵: تعهدات تکنسین',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۵-۱) ارائه اطلاعات و مدارک صحیح و به‌روز و اطلاع‌رسانی هرگونه تغییر در آن‌ها (از جمله ابطال، تعلیق یا انقضای پروانه یا گواهی مهارت، یا تغییر رشته فعالیت) ظرف ۷ روز کاری. تکنسین مسئول صحت کلیه مدارک و اظهارات خود است.\n۵-۲) ارائه خدمات مطابق اصول فنی، استانداردهای ایمنی، دستورالعمل سازندگان و مقررات مربوط به رشته‌ی خود، با رعایت ایمنی برق، کار در ارتفاع، مواد قابل اشتعال و تحت فشار و سایر خطرات مرتبط با حرفه، با ابزار و تجهیزات مناسب و با ظاهر و رفتار حرفه‌ای.\n۵-۳) رعایت تعرفه‌های مصوب و اعلام شفاف قیمت به مشتری پیش از شروع کار؛ دریافت هرگونه مبلغ مازاد بر توافق، یا فروش کالای غیراصل به‌جای اصل ممنوع است.\n۵-۴) حضور به‌موقع در زمان توافق‌شده با مشتری و اطلاع‌رسانی فوری در صورت عدم امکان حضور. لغو مکرر کار پس از پذیرش، موجب کاهش رتبه یا تعلیق حساب می‌شود.\n۵-۵) ثبت صحیح و به‌موقع وضعیت کار و دستمزد خالص در سامانه و ارائه رسید یا فاکتور به مشتری. ثبت مبلغ کمتر از مبلغ واقعی دریافتی، تخلف از قرارداد محسوب می‌شود.\n۵-۶) ارائه ضمانت خدمات انجام‌شده به مدت {warranty_days} روز و رفع عیوب ناشی از کار خود بدون دریافت اجرت مجدد، در طول مدت ضمانت.\n۵-۷) حفظ اموال و حریم خصوصی مشتری و پرهیز از هرگونه رفتار نامناسب. تکنسین موظف است تجهیزات و ابزار ایمنی لازم را با هزینه خود تأمین کند.\n۵-۸) پرداخت کمیسیون شرکت مطابق ماده ۶.\n۵-۹) تکنسین متعهد است در صورت درخواست مراجع قانونی یا شرکت، مدارک کسب و پروانه خود را ارائه دهد و تمام مجوزها و پروانه‌های لازم برای فعالیت در رشته‌ی خود را در طول قرارداد معتبر نگه دارد.\n۵-۱۰) رفع ایراد کار: مطابق قوانین جمهوری اسلامی ایران، چنانچه تکنسین کارهای انجام‌شده مشتری را با ایراد انجام داده باشد، تکنسین مکلف است در کوتاه‌ترین زمان ممکن ایراد را برطرف نماید؛ در غیر این صورت، علاوه بر دریافت کل مبلغ پرداختی و خسارت وارده طبق قانون، مشتری می‌تواند از تکنسین شکایت به عمل آورد.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۶: کمیسیون و نحوه تسویه',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۶-۱) کمیسیون: تکنسین از «دستمزد کل خدمات» هر کار موفق، {commission_percent} درصد ({commission_percent_num}٪) را به‌عنوان کمیسیون به شرکت می‌پردازد.\n۶-۲) نحوه دریافت وجه: وجه خدمات توسط مشتری به یکی از دو صورت زیر پرداخت می‌شود:\n☐ پرداخت مستقیم به تکنسین: در این حالت تکنسین موظف است کمیسیون شرکت را حداکثر ظرف ۷ روز (یک هفته) تقویمی از تاریخ ثبت اتمام کار در سامانه یا از تاریخ ارائه گزارش ماهانه شرکت (هر کدام زودتر باشد) به حساب شبای رسمی شرکت به شماره {company_shaba_number} نزد بانک {company_bank_name} واریز کند. واریز به حساب شخصی افراد ممنوع است.\n☐ پرداخت از طریق درگاه پرداخت سامانه: در این حالت شرکت سهم تکنسین را پس از کسر کمیسیون و سایر مبالغ قانونی، ظرف ۲۴ تا ۴۸ ساعت روز کاری به حساب شبای او واریز می‌کند.\n۶-۳) تسویه ماهانه و گزارش: کمیسیون هر ماه شمسی طبق گزارش موضوع بند ۴-۳ محاسبه می‌شود. کارهایی که وجه آن‌ها بعداً به مشتری مسترد شود، در تسویه ماه بعد تعدیل می‌گردد.\n۶-۴) حق تهاتر و کسر از مطالبات: شرکت می‌تواند کمیسیون‌های معوق تکنسین و خسارات قراردادی را از هر مبلغی که بابت کارهای بعدی به تکنسین بدهکار است کسر کند.\n۶-۵) مالیات: هر طرف مسئول مالیات و عوارض قانونی خود است. تکنسین مسئول اظهار و پرداخت مالیات درآمد خود است. کمیسیون شرکت، در صورت مشمول بودن، مشمول مالیات بر ارزش افزوده است که به مبلغ افزوده می‌شود و شرکت فاکتور رسمی (از طریق سامانه مودیان) صادر می‌کند.\n۶-۶) اعتراض و حسابرسی: تکنسین می‌تواند ظرف ۳۰ روز از دریافت هر گزارش به آن اعتراض کند و شرکت ظرف ۱۵ روز پاسخ می‌دهد. در صورت اختلاف، شرکت اسناد مرتبط را برای بررسی در اختیار تکنسین قرار می‌دهد. عدم اعتراض در مهلت مذکور، به منزله پذیرش گزارش است.\n۶-۷) تأخیر در پرداخت: در صورت تأخیر در پرداخت از سررسید، طرف بدهکار علاوه بر اصل مبلغ، مکلف به پرداخت جریمه تأخیر به میزان ۲۰ درصد کل فاکتور ماهانه (در چارچوب نرخ مجاز قانونی) است. تأخیر تکنسین در پرداخت کمیسیون بیش از ۷ روز پس از سررسید، شرکت را مجاز به تعلیق دسترسی او به سامانه تا تسویه کامل می‌کند.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۷: استقلال و مسئولیت‌ها',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۷-۱) استقلال: این قرارداد رابطه استخدام، کارفرمایی یا نمایندگی ایجاد نمی‌کند. هر طرف شخصیت حقوقی مستقل دارد. تکنسین کاملاً مستقل کار می‌کند و تحت نظارت، ساعت کاری، حقوق ثابت، دستور یا تبعیت اداری شرکت نیست، در پذیرش یا رد هر کار ارجاعی آزاد است، ابزار و هزینه‌های خود را خود تأمین می‌کند و شیوه فنی اجرای کار را خود تعیین می‌کند. حضور در سامانه به معنای تعهد به ساعت یا حجم مشخص کار نیست.\n۷-۲) قوانین کار و بیمه: تکنسین مشمول قانون کار در رابطه با شرکت نیست و شرکت هیچ تعهدی در خصوص حق بیمه، مزایا، سنوات، عیدی، پاداش یا سایر حقوق ناشی از قانون کار و تأمین اجتماعی ندارد. تکنسین مسئول بیمه و مالیات خود است و در صورت نیاز، رأساً از طریق بیمه صنفی یا بیمه مشاغل آزاد اقدام می‌کند. تکنسین اقرار می‌کند که این قرارداد را با آگاهی کامل از ماهیت مستقل آن پذیرفته و هیچ‌گونه ادعای کارگری یا کارفرمایی نسبت به شرکت ندارد.\n۷-۳) مسئولیت تکنسین: مسئولیت مدنی، کیفری و انتظامی ناشی از اجرای کار، کیفیت خدمات و خسارت به اموال یا اشخاص بر عهده تکنسین است. تکنسین متعهد است شرکت را در برابر هرگونه ادعا، شکایت یا خسارت مشتریان یا اشخاص ثالث ناشی از عملکرد خود جبران و مصون نگه دارد. شرکت می‌تواند ارائه بیمه مسئولیت حرفه‌ای یا بیمه حوادث کار را از تکنسین مطالبه کند.\n۷-۴) مسئولیت شرکت: شرکت مسئول عملکرد سامانه، صحت اطلاعات اعلامی خود و رعایت تعهدات این قرارداد است و در قبال کیفیت فنی کار تکنسین مسئولیتی ندارد، مگر در صورت اعلام آگاهانه اطلاعات خلاف واقع یا قصور در بررسی مدارک. در هر حال، مسئولیت شرکت در برابر تکنسین از مجموع کمیسیون دریافتی شرکت از او در ۳ ماه اخیر تجاوز نمی‌کند.\n۷-۵) حمایت از مصرف‌کننده: طرفین متعهدند قانون حمایت از حقوق مصرف‌کنندگان و تعرفه‌های مصوب را رعایت کنند و از هرگونه گران‌فروشی، تبانی در قیمت یا رویه ناعادلانه نسبت به مشتری پرهیز نمایند.\n۷-۶) نقش معرف: شرکت صرفاً به‌عنوان واسط و معرف، تکنسین را به مشتری معرفی می‌کند و طرف قرارداد خدمات فنی نیست. بر اساس قواعد عمومی مسئولیت مدنی (ماده ۱ قانون مسئولیت مدنی مصوب ۱۳۳۹ و ماده ۳۳۱ قانون مدنی) که مسئولیت را منوط به ارتکاب فعل زیانبار و رابطه سببیت می‌داند، صرفِ معرفی تکنسین موجب مسئولیت مدنی، کیفری یا انتظامی شرکت نیست و شکایت از شرکت تنها به دلیل معرفی تکنسین وجاهت قانونی ندارد؛ مسئولیت اعمال و خدمات ارائه‌شده با تکنسین است. تکنسین می‌پذیرد که مشتری و اشخاص ثالث برای مطالبه خسارت یا طرح شکایت از کار انجام‌شده، به او مراجعه کنند. استثنا: موارد مصرح در بند ۷-۴ (اعلام آگاهانه اطلاعات خلاف واقع یا قصور در بررسی مدارک).",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۸: محرمانگی و حفاظت از داده‌ها',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۸-۱) طرفین اطلاعات تجاری، آمار کارکرد، اطلاعات مالی و داده‌های مشتریان را محرمانه نگه می‌دارند، صرفاً برای اجرای این قرارداد به کار می‌برند و بدون رضایت کتبی طرف مقابل به شخص ثالث ارائه نمی‌دهند، مگر به حکم مراجع قانونی.\n۸-۲) اطلاعات شخصی مشتری (نشانی، تلفن و ...) فقط برای انجام همان کار در اختیار تکنسین قرار می‌گیرد و استفاده از آن برای تبلیغ، ارتباط مستقیم پس از پایان کار یا هر هدف دیگر ممنوع است. شرکت اطلاعات شخصی تکنسین را مطابق قوانین حریم خصوصی و تجارت الکترونیکی نگهداری می‌کند.\n۸-۳) تعهد محرمانگی تا ۳ سال پس از پایان قرارداد پابرجاست.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۹: عدم انحصار و عدم دور زدن سامانه',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۹-۱) عدم انحصار: این قرارداد غیرانحصاری است. تکنسین می‌تواند با سایر پلتفرم‌ها و مشتریان مستقیم همکاری کند و شرکت نیز می‌تواند با هر تکنسین دیگری قرارداد ببندد.\n۹-۲) عدم دور زدن: تکنسین متعهد است مشتریانی را که از طریق سامانه به او معرفی شده‌اند، برای همان کار ارجاع‌شده و برای کارهای تکمیلی یا ادامه آن، در مدت ۶ ماه پس از ارجاع، خارج از سامانه با هدف پرهیز از پرداخت کمیسیون تحت پوشش قرار ندهد. این محدودیت شامل خدمات مستقل او به مشتریان دیگر یا مشتریانی که خود جذب کرده نیست.\n۹-۳) خسارت قراردادی: در صورت نقض بند ۹-۲ یا ثبت مبلغ کمتر از دستمزد واقعی، تکنسین علاوه بر پرداخت کمیسیون اصلی کار، به پرداخت خسارت قراردادی معادل {penalty_multiplier} برابر کمیسیون مربوط (حداقل {penalty_min_rial} ریال) محکوم است. طرفین این مبلغ را متناسب با خسارات احتمالی شرکت می‌دانند و بر آن توافق دارند (ماده ۲۳۰ قانون مدنی).\n۹-۴) محدوده قرارداد: شهر/منطقه {city} است و توسعه آن مستلزم توافق کتبی طرفین است.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۱۰: مالکیت فکری',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "نام، نشان و برند «اجی‌مجی»، نرم‌افزار و محتوای سامانه متعلق به شرکت است و تکنسین حق استفاده تجاری از آن‌ها را خارج از اهداف این قرارداد ندارد. تکنسین فقط با اجازه شرکت می‌تواند خود را «عضو اجی‌مجی» معرفی کند و این حق با پایان قرارداد ساقط می‌شود. هرگونه استفاده تبلیغاتی از نام و نشان شرکت، منوط به تأیید کتبی قبلی است.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۱۱: مدت، تمدید، تعلیق و فسخ',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۱۱-۱) مدت: قرارداد یک سال شمسی از تاریخ امضاست. تمدید فقط با توافق کتبی طرفین و حداقل ۳۰ روز پیش از پایان مدت انجام می‌شود (تمدید خودکار نیست).\n۱۱-۲) فسخ ارادی: هر طرف می‌تواند با اخطار کتبی ۳۰ روزه و بدون نیاز به ذکر دلیل، قرارداد را خاتمه دهد. در این صورت کارهای موفق تا تاریخ خاتمه طبق ماده ۶ تسویه می‌شود.\n۱۱-۳) فسخ فوری: در موارد زیر طرف مقابل می‌تواند با ارسال اخطار کتبی، قرارداد را فوراً فسخ کند: الف) نقض اساسی تعهدات و رفع نشدن آن ظرف ۱۵ روز پس از اخطار؛ ب) تأخیر در پرداخت بیش از ۳۰ روز؛ پ) افشای اطلاعات محرمانه؛ ت) نقض بند ۹-۲؛ ث) شکایات موجه مکرر مشتریان یا ارائه اطلاعات و مدارک جعلی؛ ج) ابطال یا تعلیق پروانه کسب/گواهی مهارت تکنسین؛ چ) ورشکستگی، انحلال یا ابطال مجوز هر یک از طرفین.\n۱۱-۴) تعلیق موقت: شرکت می‌تواند در موارد شکایت جدی مشتری، نقض ایمنی، بروز اختلاف مالی، تأخیر در پرداخت کمیسیون یا درخواست مراجع قانونی، دسترسی تکنسین به سامانه را تا روشن شدن موضوع (حداکثر ۳۰ روز) به‌صورت موقت تعلیق کند و در این مدت دفاعیات تکنسین را بشنود.\n۱۱-۵) آثار پایان قرارداد: تعهدات مالی ایجادشده تا آن زمان، ضمانت کارهای انجام‌شده، محرمانگی، عدم دور زدن (بند ۹-۲) و مسئولیت‌های ماده ۷ با پایان یا فسخ قرارداد باقی می‌ماند.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۱۲: قوه قاهره',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "در صورت وقوع حوادث خارج از اراده طرفین که اجتناب‌ناپذیر و غیرقابل پیش‌بینی باشد (از جمله بلایای طبیعی، جنگ، قطع طولانی اینترنت یا اختلال شبکه، تصمیم مراجع حاکمیتی)، تعهدات متأثر تا رفع حادثه معلق می‌شود. طرف مبتلا باید ظرف ۷ روز مراتب را کتباً اطلاع دهد. اگر این وضعیت بیش از ۶۰ روز ادامه یابد، هر طرف می‌تواند قرارداد را فسخ کند.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۱۳: حل اختلاف و قانون حاکم',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۱۳-۱) این قرارداد تابع قوانین جمهوری اسلامی ایران است.\n۱۳-۲) مرحله اول (مذاکره): اختلاف ابتدا از طریق مذاکره مستقیم ظرف ۳۰ روز حل می‌شود.\n۱۳-۳) مرحله دوم (داوری): در صورت عدم حل، اختلاف به یک داور مرضی‌الطرفین ارجاع می‌شود. در صورت عدم توافق بر داور، به مرکز داوری اتاق بازرگانی، صنایع، معادن و کشاورزی {chamber_city} ارجاع می‌گردد. رأی داور مطابق قانون آیین دادرسی مدنی (مواد ۴۵۴ به بعد) لازم‌الاجراست.\n۱۳-۴) در موارد خارج از صلاحیت داوری، دادگاه صالح شهر {court_city} مرجع رسیدگی است. این ماده مانع مراجعه مشتری به مراجع قانونی یا قضایی (از جمله سازمان حمایت مصرف‌کنندگان و تولیدکنندگان) نخواهد بود.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۱۴: ابلاغ و مکاتبات',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۱۴-۱) نشانی و شماره تماس طرفین همان است که در ماده ۱ آمده است. ابلاغ با نامه سفارشی، رسید، دبیرخانه، پیامک یا پست الکترونیکی رسمی (با تأیید دریافت) و همچنین اعلان در پنل کاربری تکنسین در سامانه معتبر است.\n۱۴-۲) هرگونه تغییر نشانی باید ظرف ۷ روز کتباً اطلاع داده شود، وگرنه ابلاغ به نشانی قبلی معتبر خواهد بود.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'ماده ۱۵: سایر شرایط',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "۱۵-۱) هرگونه تغییر یا الحاق به این قرارداد باید کتبی باشد و به امضای هر دو طرف برسد. شرکت می‌تواند قواعد عمومی سامانه (مانند شیوه رتبه‌بندی و ارجاع) را با ۳۰ روز اطلاع‌رسانی قبلی به‌روزرسانی کند؛ ادامه همکاری پس از این مدت به منزله پذیرش است و تغییر درصد کمیسیون فقط با توافق کتبی ممکن است.\n۱۵-۲) واگذاری حقوق یا تعهدات این قرارداد از سوی تکنسین به شخص ثالث بدون رضایت کتبی شرکت ممنوع است. شرکت می‌تواند حقوق خود را به شرکت‌های وابسته یا جانشین قانونی خود منتقل کند.\n۱۵-۳) هر طرف اقرار می‌کند با اطلاع کامل از شرایط و پس از بررسی مفاد قرارداد، آن را پذیرفته و هیچ تعهد شفاهی یا مکتوب مغایر دیگری وجود ندارد.\n۱۵-۴) باطل یا غیرقابل اجرا شدن هر ماده، به سایر مواد خللی وارد نمی‌کند.\n۱۵-۵) امضای الکترونیکی معتبر یا تأیید قرارداد از طریق سامانه، طبق قانون تجارت الکترونیکی، دارای اعتبار امضای دستی است.\n۱۵-۶) این قرارداد در ۱۵ ماده و ۲ پیوست، در ۲ نسخه با اعتبار واحد، در تاریخ {today_jalali} در شهر {city} تنظیم، امضا و مبادله شد.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'پیوست‌ها',
            ],
            [
                'type' => 'text',
                'align' => 'right',
                'content' => "پیوست ۱: مدارک هویت و صلاحیت تکنسین (تصویر کارت ملی، پروانه کسب/گواهی مهارت فنی و تاریخ اعتبار، گواهی عدم سوءپیشینه در صورت نیاز، شماره شبای بانکی)\nپیوست ۲: مدارک اختیار امضای شرکت (روزنامه رسمی)",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'امضاها',
            ],
            [
                'type' => 'table',
                'content' => 'technician_signatures_table',
            ],
        ];
    }

    protected function getTechnicianTermsPresetBlocks(): array
    {
        return [
            [
                'type' => 'header',
                'align' => 'center',
                'show_border' => '1',
                'title' => 'قوانین و مقررات سایت {platform_name}: سلب مسئولیت کامل',
                'subtitle' => 'توافقنامه لازم‌الاجرای عضویت و استفاده از پلتفرم {platform_name}',
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'مقدمه',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "با کلیک بر روی گزینه «پذیرش قوانین و مقررات» و عضویت در پلتفرم {platform_name}، شما به صورت قطعی و غیرقابل برگشت، موافقت خود را با سلب کامل هرگونه مسئولیت از سایت {platform_name} در قبال تمامی فعالیت‌ها و تعاملات صورت گرفته در این پلتفرم اعلام می‌دارید. این سند به منزله یک توافقنامه لازم‌الاجرا تلقی می‌شود و شما نمی‌توانید بعداً ادعا کنید که از محتوای آن بی‌اطلاع بوده‌اید. استفاده مستمر شما از این سایت به معنی پذیرش بی‌قید و شرط تمامی تغییرات آتی در قوانین است.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'بخش اول: ماهیت پلتفرم و سلب مسئولیت کامل',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "• نقش {platform_name}: {platform_name} صرفاً یک فضای مجازی برای معرفی تکنسین‌ها، فروشگاه‌ها و شرکت‌های گارانتی به مشتریان است. این پلتفرم هیچ‌گونه ارتباط استخدامی، قراردادی، یا قانونی با هیچ‌یک از کاربران (اعم از تکنسین، فروشنده یا شرکت گارانتی) ندارد.\n\n• سلب مسئولیت مطلق: کاربران صراحتاً می‌پذیرند که {platform_name} هیچ‌گونه مسئولیت حقوقی یا قضایی در قبال موارد زیر ندارد و تمامی مسئولیت‌ها مستقیماً بر عهده طرفین معامله (مشتری، تکنسین، فروشگاه یا شرکت گارانتی) است:\n  - کیفیت خدمات یا کالا: شامل نصب، تعمیر، عملکرد، یا اصالت کالا.\n  - خسارات: هرگونه آسیب، صدمه، یا خسارت مالی و جانی ناشی از نصب، تعمیر یا هرگونه فعالیت تکنسین.\n  - مسائل مالی: هرگونه اختلاف در زمینه پرداخت دستمزد، هزینه لوازم مصرفی یا فاکتورهای صادر شده.\n  - اطلاعات کاربران: صحت و سقم اطلاعات هویتی و فنی ارائه‌شده توسط تکنسین‌ها، فروشگاه‌ها و شرکت‌های گارانتی.\n\n• توافق مستقیم: هرگونه توافق (کتبی یا شفاهی)، قرارداد، یا معامله‌ای که بین طرفین انجام می‌شود، کاملاً مستقل از {platform_name} است و پلتفرم در این فرآیند نه واسطه است و نه تضمین‌کننده.\n\n• عدم وجود رابطه کارگزاری: کاربران (اعم از تکنسین، فروشنده یا شرکت گارانتی) صراحتاً تأیید می‌نمایند که رابطه آن‌ها با پلتفرم {platform_name} صرفاً یک رابطه کاربری مستقل است و هیچ‌گونه رابطه استخدامی، کارگزاری، نمایندگی، یا شراکت میان آن‌ها و {platform_name} وجود ندارد. هر فرد مسئول مالیات و بیمه خود است و پلتفرم هیچ‌گونه تعهدی در قبال آن‌ها ندارد.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'بخش دوم: تعهدات و الزامات کاربران',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "• مسئولیت اصالت و کیفیت کالا: مشتری متعهد می‌شود پیش از درخواست خدمات نصب یا تعمیر، اصالت، سلامت و مطابقت کالای دریافتی با فاکتور خرید خود را از هر نظر (شامل مدل، ظرفیت، برند و نو بودن) به دقت بررسی و تأیید کند. با پذیرش خدمات و اعزام نصاب، مشتری حق هرگونه اعتراض در خصوص عدم تطابق کالا با فاکتور، تقلب، یا هرگونه عیب و ایراد ظاهری را از خود سلب می‌نماید. نصاب تنها مسئولیت اجرای خدمات فنی را بر عهده دارد و هیچ‌گونه تعهد و وظیفه‌ای برای بررسی یا تأیید اصالت و مطابقت کالا ندارد.\n\n• تعهد به قوانین کشور: تمامی کاربران (اعم از حقیقی و حقوقی) متعهد به رعایت کامل قوانین جمهوری اسلامی ایران، از جمله قانون تجارت الکترونیک و جرائم رایانه‌ای هستند.\n\n• مسئولیت محتوا و حق ویرایش: مسئولیت کامل محتوای منتشرشده در سایت، بر عهده منتشرکننده آن است. سایت {platform_name} حق دارد هرگونه محتوای ارسالی توسط کاربران را که با قوانین سایت، اخلاق عمومی یا قوانین کشور مغایرت دارد، بدون اطلاع قبلی و بدون نیاز به کسب اجازه، حذف یا ویرایش نماید.\n\n• پرداخت و وجه‌التزام: مشتری صراحتاً می‌پذیرد که در صورت عدم پرداخت مطالبات تکنسین، تکنسین حق دارد این موضوع را از طریق مراجع قضایی پیگیری کند. مشتری همچنین با پرداخت وجه‌التزام روزانه معادل یک درصد از مبلغ فاکتور تا زمان تسویه کامل موافقت می‌نماید. این مبلغ کاملاً قانونی بوده و به فاکتور اصلی اضافه خواهد شد.\n\n• ضمانت جبران خسارت: هر کاربری که به دلیل فعالیت‌های خود موجب طرح دعوای حقوقی یا کیفری علیه {platform_name} شود، متعهد به پرداخت تمامی خسارات و هزینه‌های دادرسی (شامل هزینه وکالت و جرائم احتمالی) به سایت است.\n\n• محدودیت سنی: استفاده از خدمات سایت {platform_name} تنها برای افرادی که اهلیت قانونی (بالای ۱۸ سال تمام) دارند، مجاز است. در صورت ثبت‌نام افراد فاقد اهلیت قانونی، مسئولیت هرگونه اقدام و خسارت ناشی از آن، بر عهده سرپرست یا ولی قهری آن‌ها خواهد بود.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'بخش سوم: حق سلب و اسقاط حق اعتراض',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "• اختیار مطلق سایت: در صورت نقض هر یک از قوانین توسط کاربر، {platform_name} مجاز است بدون اخطار قبلی و به صورت یک‌طرفه، حساب کاربری او را مسدود یا حذف نماید.\n\n• سلب حق اعتراض: کاربر با پذیرش این قوانین، صراحتاً حق هرگونه اعتراض، شکایت یا ادعای حقوقی/قضایی را نسبت به اقدامات سایت {platform_name} از خود سلب و ساقط می‌نماید. در چنین شرایطی، هرگونه موجودی در حساب کاربری متخلف نیز به صلاحدید سایت مسدود شده و غیرقابل پیگیری خواهد بود.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'بخش چهارم: حریم خصوصی، امنیت و مرجع حل اختلافات',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "• جمع‌آوری اطلاعات و سلب مسئولیت از افشای غیرعمدی: کاربران با عضویت، صراحتاً رضایت خود را برای جمع‌آوری و ذخیره‌سازی اطلاعات شخصی و کاربری خود اعلام می‌دارند. در صورتی که به دلیل حملات سایبری یا هر عامل غیرقابل پیش‌بینی، اطلاعات کاربران به صورت غیرعمدی افشا شود، {platform_name} هیچ‌گونه مسئولیت حقوقی یا قضایی در این خصوص نخواهد داشت.\n\n• حل اختلاف بین کاربران و تعیین داور: هرگونه اختلاف میان کاربران (مشتری، تکنسین، فروشگاه یا شرکت گارانتی) باید در وهله اول توسط خود آن‌ها حل و فصل شود. در صورت عدم توافق یا عدم حصول سازش، طرفین صراحتاً می‌پذیرند که آقای امین حاجیان فرزند یوسف به عنوان داور مرضی‌الطرفین، به حل و فصل اختلافات بپردازد. رای داور برای طرفین قطعی، لازم‌الاتباع و غیرقابل اعتراض است و حق هرگونه اعتراض به رای یا درخواست ابطال آن از طریق مراجع قضایی، از طرفین سلب و ساقط می‌گردد. شرط داوری، مستقل از قرارداد اصلی می‌باشد. شیوه ابلاغ رای داور در اختیار و به صلاحیت ایشان است و هزینه داوری ۱۰ درصد از اصل خواسته طرفین تعیین می‌گردد. شهر محل انجام داوری قائم‌شهر و مهلت داوری یک سال است. سایت {platform_name} در این فرآیند هیچ‌گونه دخالت، مسئولیت یا تعهدی ندارد.\n\n• مرجع قضایی و تفسیر قوانین: تنها مرجع صالح برای رسیدگی به اختلافات بین کاربر و {platform_name}، مراجع قضایی شهرستان قائم‌شهر است. طرفین با پذیرش این قوانین، حق طرح دعوا در سایر حوزه‌های قضایی را از خود سلب می‌نمایند. همچنین، تفسیر و اعمال تمامی قوانین و مقررات این سند، بر عهده مدیریت سایت {platform_name} است و کاربران با پذیرش این قوانین، حق هرگونه اعتراض به تفسیرهای انجام شده را از خود سلب می‌نمایند.\n\n• عدم تضمین پایداری خدمات: {platform_name} هیچ‌گونه تضمینی در خصوص پایداری، دسترسی دائمی و بدون وقفه به خدمات سایت ارائه نمی‌دهد. بروز هرگونه اختلال فنی، قطعی، یا نقص سیستمی خارج از کنترل پلتفرم است و کاربران حق هیچ‌گونه اعتراض یا مطالبه خسارت در این موارد را ندارند.",
            ],
            [
                'type' => 'heading',
                'level' => 'h2',
                'align' => 'right',
                'show_border' => '1',
                'title' => 'بخش پنجم: مقررات عمومی',
            ],
            [
                'type' => 'text',
                'align' => 'justify',
                'content' => "حقوق مالکیت معنوی: تمامی محتوا، از جمله متون، تصاویر، لوگوها، طرح‌های گرافیکی و علائم تجاری موجود در سایت، متعلق به {platform_name} است و هرگونه استفاده، کپی‌برداری یا انتشار آن‌ها بدون کسب اجازه کتبی، ممنوع و غیرقانونی است.\n\nقوه قهریه (Force Majeure): در صورت وقوع هرگونه حادثه غیرقابل پیش‌بینی و خارج از کنترل، شامل بلایای طبیعی، جنگ، شورش، قطعی سراسری اینترنت، تحریم یا اقدامات حکومتی، {platform_name} هیچ‌گونه مسئولیتی در قبال عدم انجام تعهدات خود نخواهد داشت.\n\nتفکیک‌پذیری (Severability): در صورتی که هر یک از بندها یا مفاد این قرارداد توسط مراجع ذی‌صلاح قانونی، نامعتبر یا غیرقابل اجرا تشخیص داده شود، این امر هیچ‌گونه خللی در اعتبار و اجرای سایر بندهای قرارداد ایجاد نخواهد کرد و سایر بندها همچنان معتبر و لازم‌الاجرا خواهند بود.",
            ],
        ];
    }
}
