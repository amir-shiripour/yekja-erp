<?php

namespace Modules\ContractForge\Services;

/**
 * Single source of truth for "which fields may a rule condition reference".
 *
 * Both the rule builder UI and the server side evaluator read from here, so a
 * stored condition can never target a field the entity does not expose.
 */
class ConditionFieldRegistry
{
    /**
     * Supported comparison operators (UI + validation whitelist).
     */
    public const OPERATORS = [
        'equals',
        'not_equals',
        'contains',
        'gt',
        'gte',
        'lt',
        'lte',
        'in',
        'not_in',
        'is_null',
        'is_not_null',
    ];

    /**
     * Operators that only need a boolean-ish right hand side (no value input).
     */
    public const VALUELESS_OPERATORS = ['is_null', 'is_not_null'];

    /**
     * Field labels per entity type.
     *
     * @var array<string, array<string, string>>
     */
    protected const FIELDS = [
        'treatment_plan' => [
            'patient_name' => 'نام بیمار',
            'plan_status' => 'وضعیت طرح درمان',
            'installment_option_title' => 'روش پرداخت (installment_option_title)',
            'plan_total' => 'مبلغ کل طرح درمان',
            'plan_final_payable' => 'مبلغ نهایی قابل پرداخت',
            'installment_months' => 'تعداد ماه‌های اقساط',
        ],
        'field_service_technician' => [
            'technician_name' => 'نام تکنسین',
            'technician_mobile' => 'موبایل تکنسین',
            'technician_tier' => 'سطح تکنسین',
            'technician_status' => 'وضعیت تکنسین',
            'technician_radius_km' => 'شعاع فعالیت (کیلومتر)',
            'technician_skills_list' => 'تخصص‌های تکنسین',
        ],
        'user' => [
            'user_name' => 'نام کاربر',
            'user_email' => 'ایمیل کاربر',
            'user_mobile' => 'موبایل کاربر',
            'role_names' => 'نقش‌های کاربر',
            'account_age_days' => 'عمر حساب (روز)',
            'account_age_years' => 'عمر حساب (سال)',
            'email_verified' => 'ایمیل تأیید شده',
            'two_factor_enabled' => 'ورود دومرحله‌ای فعال',
            'created_at' => 'تاریخ عضویت (میلادی)',
        ],
        'sub_account' => [
            'sub_account_name' => 'نام زیرمجموعه',
            'sub_account_email' => 'ایمیل زیرمجموعه',
            'sub_account_mobile' => 'موبایل زیرمجموعه',
            'sub_account_company' => 'نام شرکت زیرمجموعه',
            'sub_account_status' => 'وضعیت زیرمجموعه (active / suspended)',
            'created_at' => 'تاریخ ثبت زیرمجموعه (میلادی)',
        ],
    ];

    /**
     * @return array<string, string>
     */
    public static function fieldsFor(string $entityType): array
    {
        // Historic rules store the technician entity under the old key; they
        // must keep evaluating against the same field whitelist.
        if ($entityType === 'technician_onboarding') {
            $entityType = 'field_service_technician';
        }

        return self::FIELDS[$entityType] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public static function allowedFields(string $entityType): array
    {
        return array_keys(self::fieldsFor($entityType));
    }

    public static function isAllowed(string $entityType, string $field): bool
    {
        return array_key_exists($field, self::fieldsFor($entityType));
    }

    /**
     * Fields that hold list values (need multi-select / array operators).
     *
     * @return array<int, string>
     */
    public static function multiValueFields(): array
    {
        return ['role_names', 'technician_skills_list'];
    }

    /**
     * Fields that must be compared numerically.
     *
     * @return array<int, string>
     */
    public static function numericFields(): array
    {
        return [
            'plan_total',
            'plan_final_payable',
            'installment_months',
            'technician_radius_km',
            'account_age_days',
            'account_age_years',
        ];
    }

    /**
     * Fields that must be compared as booleans.
     *
     * @return array<int, string>
     */
    public static function booleanFields(): array
    {
        return ['email_verified', 'two_factor_enabled'];
    }
}
