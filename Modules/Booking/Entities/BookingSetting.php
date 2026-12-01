<?php

namespace Modules\Booking\Entities;

use Illuminate\Database\Eloquent\Model;

class BookingSetting extends Model
{
    protected $table = 'booking_settings';

    protected $fillable = [
        'tenant_id',
        'currency_unit',
        'global_online_booking_enabled',
        'default_slot_duration_minutes',
        'default_capacity_per_slot',
        'default_capacity_per_day',
        'default_buffer_before_minutes',
        'default_buffer_after_minutes',
        'allow_role_service_creation',
        'allowed_roles',
        'statement_roles',
            'category_management_scope',
            'form_management_scope',
            'service_category_selection_scope',
            'service_form_selection_scope',
            'operator_appointment_flow',
            'user_appointment_flow',
            'allow_appointment_entry_exit_times',
            'allow_manual_time_override',
            'tax_enabled',
            'tax_type',
            'tax_amount',
            'cure_default_status',
            'cure_allow_edit_confirmed',
            'cure_allow_discount',
            'cure_max_discount_percent',
            'cure_discount_type',
            'cure_auto_tax',
            'cure_warranty_enabled',
            'cure_default_warranty_months',
            'cure_default_warranty_text',
            'cure_default_notes',
            'cure_require_notes',
            'cure_tooth_numbering_system',
            'cure_auto_highlight_teeth',
            'cure_show_tooth_filter',
            'cure_dental_chart_enabled',
            'cure_allowed_categories',
            'cure_statuses',
            'cure_assignable_roles',
            'show_service_description',
            'show_supplementary_info',
            'show_provider_info',
            'ads',
            'appointment_statuses',
            'queue_enabled',
            'queue_max_size',
            'client_schedule_enabled',
            'monitoring_quick_status_enabled',
            'monitoring_refresh_interval_seconds',
            'laboratory_enabled',
            'laboratory_default_partner',
            'laboratory_settings',
            'key',
            'value',
        ];

        protected $casts = [
            'global_online_booking_enabled' => 'boolean',
            'queue_enabled' => 'boolean',
            'queue_max_size' => 'integer',
            'client_schedule_enabled' => 'boolean',
            'monitoring_quick_status_enabled' => 'boolean',
            'monitoring_refresh_interval_seconds' => 'integer',
            'laboratory_enabled' => 'boolean',
            'laboratory_settings' => 'array',
            'allow_role_service_creation' => 'boolean',
            'allowed_roles' => 'array',
            'statement_roles' => 'array',
            'allow_appointment_entry_exit_times' => 'boolean',
            'allow_manual_time_override' => 'boolean',
            'tax_enabled' => 'boolean',
            'cure_allow_edit_confirmed' => 'boolean',
            'cure_allow_discount' => 'boolean',
            'cure_auto_tax' => 'boolean',
            'cure_warranty_enabled' => 'boolean',
            'cure_require_notes' => 'boolean',
            'cure_auto_highlight_teeth' => 'boolean',
            'cure_show_tooth_filter' => 'boolean',
            'cure_dental_chart_enabled' => 'boolean',
            'cure_allowed_categories' => 'array',
            'cure_statuses' => 'array',
            'cure_assignable_roles' => 'array',
            'show_service_description' => 'boolean',
            'show_supplementary_info' => 'boolean',
            'show_provider_info' => 'boolean',
            'ads' => 'array',
            'appointment_statuses' => 'array',
        ];

        public static function defaultAllowedRoleIds(): array
        {
            try {
                $adminRole = \Spatie\Permission\Models\Role::query()->where('name', 'admin')->first();
                return $adminRole ? [(int) $adminRole->id] : [];
            } catch (\Throwable) {
                return [];
            }
        }

        public function getAllowedRolesAttribute($value): array
        {
            $roles = [];
            if (!empty($value)) {
                $decoded = is_array($value) ? $value : json_decode($value, true);
                $roles = is_array($decoded) ? $decoded : [];
            }

            if (empty($roles)) {
                return static::defaultAllowedRoleIds();
            }

            return array_values(array_filter(array_map('intval', (array) $roles), fn ($id) => $id > 0));
        }

        public static function isLaboratoryEnabled(): bool
        {
            $setting = static::current();
            return (bool) ($setting->laboratory_enabled ?? false);
        }

        public function getLaboratoryDefaultPartnerAttribute($value): string
        {
            return $value ?: 'آرمان سلامت';
        }

        public static function defaultLaboratorySettings(): array
        {
            return [
                'types' => [
                    [
                        'id' => 'external',
                        'name' => 'لابراتوار طرف قرارداد (خارجی)',
                        'default_partner' => 'آرمان سلامت',
                        'categories' => [
                            [
                                'id' => 'units_1_2',
                                'name' => '۱ تا ۲ واحدی',
                                'description' => 'پروتزهای تک واحدی و دو واحدی',
                                'stages' => [
                                    ['key' => 'followup_1', 'title' => 'پیگیری اول', 'offset' => 7, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'followup_2', 'title' => 'پیگیری دوم', 'offset' => 5, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'receive_work', 'title' => 'دریافت کار (پیگیری ۳)', 'offset' => 3, 'unit' => 'days', 'is_receive' => true],
                                ],
                            ],
                            [
                                'id' => 'units_3_6',
                                'name' => '۳ تا ۶ واحدی',
                                'description' => 'پروتزهای ۳ تا ۶ واحدی',
                                'stages' => [
                                    ['key' => 'followup_1', 'title' => 'پیگیری اول', 'offset' => 10, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'followup_2', 'title' => 'پیگیری دوم', 'offset' => 5, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'receive_work', 'title' => 'دریافت کار (پیگیری ۳)', 'offset' => 5, 'unit' => 'days', 'is_receive' => true],
                                ],
                            ],
                            [
                                'id' => 'units_7_11',
                                'name' => '۷ تا ۱۱ واحدی',
                                'description' => 'پروتزهای ۷ تا ۱۱ واحدی',
                                'stages' => [
                                    ['key' => 'followup_1', 'title' => 'پیگیری اول', 'offset' => 15, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'followup_2', 'title' => 'پیگیری دوم', 'offset' => 5, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'followup_3', 'title' => 'پیگیری سوم', 'offset' => 5, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'receive_work', 'title' => 'دریافت کار (پیگیری ۴)', 'offset' => 5, 'unit' => 'days', 'is_receive' => true],
                                ],
                            ],
                            [
                                'id' => 'nodentia',
                                'name' => 'متد نودنشیا / صبوری',
                                'description' => 'روش اختصاصی نودنشیا',
                                'stages' => [
                                    ['key' => 'followup_1', 'title' => 'پیگیری اول', 'offset' => 3, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'followup_2', 'title' => 'پیگیری دوم', 'offset' => 3, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'receive_work', 'title' => 'دریافت کار (پیگیری ۳)', 'offset' => 4, 'unit' => 'days', 'is_receive' => true],
                                ],
                            ],
                        ],
                    ],
                    [
                        'id' => 'in_house',
                        'name' => 'لابراتوار دیجیتال مطب (داخلی)',
                        'default_partner' => 'لابراتوار دیجیتال مطب',
                        'categories' => [
                            [
                                'id' => 'digital_standard',
                                'name' => 'جریان کامل طراحی و میلینگ سنتر',
                                'description' => 'طراحی در مطب و ارسال به میلینگ',
                                'stages' => [
                                    ['key' => 'scan_delivery', 'title' => 'تحویل اسکن به طراح', 'offset' => 12, 'unit' => 'hours', 'is_receive' => false],
                                    ['key' => 'initial_design', 'title' => 'طراحی اولیه', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                                    ['key' => 'qc_review', 'title' => 'بررسی QC', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                                    ['key' => 'doctor_approval', 'title' => 'تایید پزشک', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                                    ['key' => 'send_to_milling', 'title' => 'ارسال به میلینگ سنتر', 'offset' => 0, 'unit' => 'days', 'is_receive' => false],
                                    ['key' => 'receive_from_milling', 'title' => 'دریافت از میلینگ سنتر', 'offset' => 3, 'unit' => 'days', 'is_receive' => true],
                                ],
                            ],
                            [
                                'id' => 'digital_fast',
                                'name' => 'سفارش فوری مطب (Chairside)',
                                'description' => 'طراحی و تراش فوری داخل مطب',
                                'stages' => [
                                    ['key' => 'scan_design', 'title' => 'طراحی دیجیتال فوری', 'offset' => 2, 'unit' => 'hours', 'is_receive' => false],
                                    ['key' => 'milling', 'title' => 'میلینگ و سینتر', 'offset' => 4, 'unit' => 'hours', 'is_receive' => false],
                                    ['key' => 'finish', 'title' => 'فینیشینگ و آماده تحویل', 'offset' => 2, 'unit' => 'hours', 'is_receive' => true],
                                ],
                            ],
                        ],
                    ],
                ],
                'integrations' => [
                    'reminders' => [
                        'enabled'        => true,
                        'assign_type'    => 'role', // 'role' or 'user'
                        'target_role'    => 'secretary',
                        'target_user_id' => null,
                    ],
                    'followups' => [
                        'enabled'        => true,
                        'assign_type'    => 'role', // 'role' or 'user'
                        'target_role'    => 'secretary',
                        'target_user_id' => null,
                    ],
                    'tasks' => [
                        'enabled'        => true,
                        'assign_type'    => 'role', // 'role' or 'user'
                        'target_role'    => 'technician',
                        'target_user_id' => null,
                    ],
                ],
            ];
        }

        public static function getLaboratoryIntegrationSettings(): array
        {
            $settings = static::current();
            $labSettings = $settings->laboratory_settings ?? [];
            $defaults = static::defaultLaboratorySettings()['integrations'];
            
            $current = $labSettings['integrations'] ?? [];
            return [
                'reminders' => array_merge($defaults['reminders'], $current['reminders'] ?? []),
                'followups' => array_merge($defaults['followups'], $current['followups'] ?? []),
                'tasks'     => array_merge($defaults['tasks'], $current['tasks'] ?? []),
            ];
        }

        public static function convertLegacyLaboratorySettings(array $legacy): array
        {
            $defaults = static::defaultLaboratorySettings();
            $types = $defaults['types'];

            // If legacy external_labs exists, update stages
            if (!empty($legacy['external_labs'])) {
                foreach ($types as &$type) {
                    if ($type['id'] === 'external') {
                        foreach ($type['categories'] as &$cat) {
                            if (isset($legacy['external_labs'][$cat['id']]['stages'])) {
                                $cat['stages'] = $legacy['external_labs'][$cat['id']]['stages'];
                            }
                        }
                    }
                }
            }

            return ['types' => $types];
        }

        public function getLaboratorySettingsAttribute($value): array
        {
            $defaults = static::defaultLaboratorySettings();
            if (empty($value)) {
                return $defaults;
            }
            $decoded = is_string($value) ? json_decode($value, true) : $value;
            if (!is_array($decoded)) {
                return $defaults;
            }
            if (isset($decoded['types']) && is_array($decoded['types'])) {
                if (!isset($decoded['partners']) || !is_array($decoded['partners'])) {
                    $decoded['partners'] = [];
                }
                return $decoded;
            }
            return static::convertLegacyLaboratorySettings($decoded);
        }

        public static function getLaboratoryPartners(): array
        {
            $settings = static::current();
            $cfg = $settings->laboratory_settings;
            $partners = $cfg['partners'] ?? [];
            return is_array($partners) ? array_values($partners) : [];
        }

        public static function resolveLaboratoryStageOptions(array $stageConfig): array
        {
            $source = $stageConfig['options_source'] ?? 'custom';
            if ($source === 'partners') {
                $partners = static::getLaboratoryPartners();
                $mapped = [];
                foreach ($partners as $p) {
                    $label = trim((string) ($p['name'] ?? ''));
                    $key = trim((string) ($p['id'] ?? ''));
                    if ($label === '' || $key === '') {
                        continue;
                    }
                    $mapped[] = [
                        'key'      => $key,
                        'label'    => $label,
                        'lab_type' => $p['lab_type'] ?? null,
                    ];
                }
                if (!empty($mapped)) {
                    return $mapped;
                }
            }

            $options = $stageConfig['options'] ?? [];
            return is_array($options) ? array_values($options) : [];
        }

        public static function getLaboratoryTypesList(): array
        {
            $settings = static::current();
            $cfg = $settings->laboratory_settings;
            $types = $cfg['types'] ?? [];
            return array_map(function ($t) {
                return [
                    'id' => $t['id'] ?? '',
                    'name' => $t['name'] ?? '',
                    'default_partner' => $t['default_partner'] ?? '',
                ];
            }, $types);
        }

        public static function getLaboratoryCategoriesForType(string $typeId): array
        {
            $settings = static::current();
            $cfg = $settings->laboratory_settings;
            $types = $cfg['types'] ?? [];

            foreach ($types as $t) {
                if (($t['id'] ?? '') === $typeId) {
                    return $t['categories'] ?? [];
                }
            }

            return [];
        }

        public static function findLaboratoryCategory(string $typeId, string $categoryId): ?array
        {
            $categories = static::getLaboratoryCategoriesForType($typeId);
            foreach ($categories as $cat) {
                if (($cat['id'] ?? '') === $categoryId) {
                    return $cat;
                }
            }
            // Fallback: search across all types
            $settings = static::current();
            $cfg = $settings->laboratory_settings;
            foreach ($cfg['types'] ?? [] as $t) {
                foreach ($t['categories'] ?? [] as $cat) {
                    if (($cat['id'] ?? '') === $categoryId) {
                        return $cat;
                    }
                }
            }
            return null;
        }

        public static function getLaboratoryCategoryVariants(string $typeId, string $categoryId): array
        {
            $cat = static::findLaboratoryCategory($typeId, $categoryId);
            if (!$cat || empty($cat['has_variants']) || empty($cat['variants']) || !is_array($cat['variants'])) {
                return [];
            }
            return array_values($cat['variants']);
        }

        public static function getLaboratoryCategoryStages(string $typeId, string $categoryId, ?string $variantKey = null): array
        {
            $cat = static::findLaboratoryCategory($typeId, $categoryId);
            if (!$cat) {
                return [];
            }

            if (!empty($cat['has_variants']) && !empty($cat['variants']) && is_array($cat['variants'])) {
                if ($variantKey) {
                    foreach ($cat['variants'] as $variant) {
                        if (($variant['id'] ?? '') === $variantKey) {
                            return $variant['stages'] ?? [];
                        }
                    }
                }
                return $cat['variants'][0]['stages'] ?? [];
            }

            return $cat['stages'] ?? [];
        }

        public static function findLaboratoryStageTemplateByKey(string $typeId, string $categoryId, ?string $variantKey, string $stageKey): ?array
        {
            $stages = static::getLaboratoryCategoryStages($typeId, $categoryId, $variantKey);
            return static::searchStageTemplateRecursive($stages, $stageKey);
        }

        protected static function searchStageTemplateRecursive(array $stages, string $stageKey): ?array
        {
            foreach ($stages as $stage) {
                $key = $stage['key'] ?? $stage['stage_key'] ?? '';
                if ($key === $stageKey) {
                    return $stage;
                }
                if (!empty($stage['outcomes']) && is_array($stage['outcomes'])) {
                    foreach ($stage['outcomes'] as $outcome) {
                        if (!empty($outcome['stages']) && is_array($outcome['stages'])) {
                            $found = static::searchStageTemplateRecursive($outcome['stages'], $stageKey);
                            if ($found) {
                                return $found;
                            }
                        }
                    }
                }
            }
            return null;
        }

        public static function getLaboratoryCategoryName(string $typeId, string $categoryId): ?string
        {
            $cat = static::findLaboratoryCategory($typeId, $categoryId);
            return $cat['name'] ?? null;
        }

        /**
         * Reusable multi-layer category templates for the Settings UI ("افزودن از قالب آماده").
         * Not included in defaultLaboratorySettings() so fresh installs stay clean.
         */
        public static function getLaboratoryCategoryTemplates(): array
        {
            $buildRevisionBranch = static function (string $prefix, string $decisionTitle, string $scanDesignTitle): array {
                return [
                    'key'        => $prefix . '_revision_method',
                    'title'      => $decisionTitle,
                    'stage_type' => 'decision',
                    'offset'     => 0,
                    'unit'       => 'days',
                    'is_receive' => false,
                    'outcomes'   => [
                        [
                            'key'    => 'second_scan',
                            'label'  => 'دریافت اسکن دوم',
                            'effect' => 'spawn_stages',
                            'stages' => [
                                ['key' => $prefix . '_rev_design', 'title' => $scanDesignTitle, 'stage_type' => 'standard', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                                ['key' => $prefix . '_rev_qc', 'title' => 'بررسی QC', 'stage_type' => 'standard', 'offset' => 48, 'unit' => 'hours', 'is_receive' => false],
                                [
                                    'key'                => $prefix . '_rev_approval',
                                    'title'              => 'تایید طراحی اصلاحیه',
                                    'stage_type'         => 'selection',
                                    'offset'             => 24,
                                    'unit'               => 'hours',
                                    'is_receive'         => false,
                                    'options_source'     => 'custom',
                                    'sync_order_partner' => false,
                                    'options'            => [
                                        ['key' => 'doctor', 'label' => 'تایید پزشک'],
                                        ['key' => 'prosthesis_manager', 'label' => 'تایید مسئول پروتز (بدون تایید پزشک)'],
                                    ],
                                ],
                                [
                                    'key'                => $prefix . '_rev_milling',
                                    'title'              => 'ارسال به میلینگ سنتر',
                                    'stage_type'         => 'selection',
                                    'offset'             => 0,
                                    'unit'               => 'days',
                                    'is_receive'         => false,
                                    'options_source'     => 'partners',
                                    'sync_order_partner' => true,
                                    'options'            => [],
                                ],
                                [
                                    'key'        => $prefix . '_rev_receive',
                                    'title'      => 'دریافت از میلینگ سنتر',
                                    'stage_type' => 'decision',
                                    'offset'     => 3,
                                    'unit'       => 'days',
                                    'is_receive' => false,
                                    'outcomes'   => [
                                        ['key' => 'deliver', 'label' => 'تحویل', 'effect' => 'finish', 'stages' => []],
                                        ['key' => 'revision_again', 'label' => 'اصلاحیه مجدد', 'effect' => 'loop_to_stage', 'target_stage_key' => $prefix . '_revision_method', 'stages' => []],
                                    ],
                                ],
                            ],
                        ],
                        [
                            'key'    => 'impression',
                            'label'  => 'دریافت قالب',
                            'effect' => 'spawn_stages',
                            'stages' => [
                                ['key' => $prefix . '_plaster', 'title' => 'گچ ریزی', 'stage_type' => 'standard', 'offset' => 1, 'unit' => 'days', 'is_receive' => false],
                                ['key' => $prefix . '_imp_rev', 'title' => 'اصلاحیه', 'stage_type' => 'standard', 'offset' => 1, 'unit' => 'days', 'is_receive' => false],
                                ['key' => $prefix . '_imp_deliver', 'title' => 'تحویل', 'stage_type' => 'standard', 'offset' => 1, 'unit' => 'days', 'is_receive' => true],
                            ],
                        ],
                    ],
                ];
            };

            return [
                [
                    'id'           => 'overlay',
                    'name'         => 'اورلی',
                    'description'  => 'طراحی کست و دریافت کست خروجی گرفته شده',
                    'badge'        => '۲ مرحله ساده',
                    'has_variants' => false,
                    'variants'     => [],
                    'stages'       => [
                        ['key' => 'overlay_cast_design', 'title' => 'طراحی کست', 'stage_type' => 'standard', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                        ['key' => 'overlay_cast_receive', 'title' => 'دریافت کست خروجی گرفته شده', 'stage_type' => 'standard', 'offset' => 2, 'unit' => 'days', 'is_receive' => true],
                    ],
                ],
                [
                    'id'           => 'base_wax',
                    'name'         => 'بیس وکس',
                    'description'  => 'دارای دو متد اجرایی معمولی و TBT',
                    'badge'        => '۲ متد (معمولی / TBT)',
                    'has_variants' => true,
                    'variants'     => [
                        [
                            'id'     => 'normal',
                            'name'   => 'معمولی',
                            'stages' => [
                                ['key' => 'bw_n_cast', 'title' => 'طراحی کست', 'stage_type' => 'standard', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                                ['key' => 'bw_n_rim', 'title' => 'ساخت بیس ریم', 'stage_type' => 'standard', 'offset' => 2, 'unit' => 'days', 'is_receive' => false],
                                ['key' => 'bw_n_deliver', 'title' => 'تحویل', 'stage_type' => 'standard', 'offset' => 1, 'unit' => 'days', 'is_receive' => true],
                            ],
                        ],
                        [
                            'id'     => 'tbt',
                            'name'   => 'TBT',
                            'stages' => [
                                ['key' => 'bw_t_cast', 'title' => 'طراحی کست', 'stage_type' => 'standard', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                                ['key' => 'bw_t_tbt', 'title' => 'طراحی TBT', 'stage_type' => 'standard', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                                ['key' => 'bw_t_rim', 'title' => 'ساخت بیس ریم', 'stage_type' => 'standard', 'offset' => 2, 'unit' => 'days', 'is_receive' => false],
                                ['key' => 'bw_t_deliver', 'title' => 'تحویل', 'stage_type' => 'standard', 'offset' => 1, 'unit' => 'days', 'is_receive' => true],
                            ],
                        ],
                    ],
                    'stages' => [],
                ],
                [
                    'id'           => 'final_crown',
                    'name'         => 'روکش نهایی',
                    'description'  => 'فرآیند چندلایه روکش نهایی با شاخه اصلاحیه (اسکن دوم / قالب) و حلقه تکرار',
                    'badge'        => 'چندلایه + اصلاحیه',
                    'has_variants' => false,
                    'variants'     => [],
                    'stages'       => [
                        ['key' => 'fc_initial_design', 'title' => 'طراحی اولیه', 'stage_type' => 'standard', 'offset' => 48, 'unit' => 'hours', 'is_receive' => false],
                        ['key' => 'fc_qc', 'title' => 'بررسی QC', 'stage_type' => 'standard', 'offset' => 48, 'unit' => 'hours', 'is_receive' => false],
                        ['key' => 'fc_design_rev', 'title' => 'اصلاحیه طراحی', 'stage_type' => 'standard', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                        [
                            'key'                => 'fc_approval',
                            'title'              => 'تایید طراحی',
                            'stage_type'         => 'selection',
                            'offset'             => 24,
                            'unit'               => 'hours',
                            'is_receive'         => false,
                            'options_source'     => 'custom',
                            'sync_order_partner' => false,
                            'options'            => [
                                ['key' => 'doctor', 'label' => 'تایید پزشک'],
                                ['key' => 'prosthesis_manager', 'label' => 'تایید مسئول پروتز (بدون تایید پزشک)'],
                            ],
                        ],
                        [
                            'key'                => 'fc_milling',
                            'title'              => 'ارسال جهت میلینگ',
                            'stage_type'         => 'selection',
                            'offset'             => 0,
                            'unit'               => 'days',
                            'is_receive'         => false,
                            'options_source'     => 'partners',
                            'sync_order_partner' => true,
                            'options'            => [],
                        ],
                        [
                            'key'        => 'fc_receive',
                            'title'      => 'دریافت از میلینگ سنتر',
                            'stage_type' => 'decision',
                            'offset'     => 3,
                            'unit'       => 'days',
                            'is_receive' => false,
                            'outcomes'   => [
                                ['key' => 'final_delivery', 'label' => 'تحویل نهایی', 'effect' => 'finish', 'stages' => []],
                                ['key' => 'revision', 'label' => 'اصلاحیه', 'effect' => 'spawn_stages', 'stages' => [$buildRevisionBranch('fc', 'نوع دریافت برای اصلاحیه', 'طراحی اصلاحیه')]],
                            ],
                        ],
                    ],
                ],
                [
                    'id'           => 'pmma',
                    'name'         => 'PMMA',
                    'description'  => 'فرآیند چندلایه PMMA (تحویل یا امتحان و اصلاحیه تکرارپذیر)',
                    'badge'        => 'چندلایه + امتحان/اصلاحیه',
                    'has_variants' => false,
                    'variants'     => [],
                    'stages'       => [
                        ['key' => 'pmma_initial_design', 'title' => 'طراحی اولیه', 'stage_type' => 'standard', 'offset' => 48, 'unit' => 'hours', 'is_receive' => false],
                        ['key' => 'pmma_qc', 'title' => 'بررسی QC', 'stage_type' => 'standard', 'offset' => 48, 'unit' => 'hours', 'is_receive' => false],
                        ['key' => 'pmma_design_rev', 'title' => 'اصلاحیه طراحی', 'stage_type' => 'standard', 'offset' => 24, 'unit' => 'hours', 'is_receive' => false],
                        [
                            'key'                => 'pmma_approval',
                            'title'              => 'تایید طراحی',
                            'stage_type'         => 'selection',
                            'offset'             => 24,
                            'unit'               => 'hours',
                            'is_receive'         => false,
                            'options_source'     => 'custom',
                            'sync_order_partner' => false,
                            'options'            => [
                                ['key' => 'doctor', 'label' => 'تایید پزشک'],
                                ['key' => 'prosthesis_manager', 'label' => 'تایید مسئول پروتز (بدون تایید پزشک)'],
                            ],
                        ],
                        [
                            'key'                => 'pmma_milling',
                            'title'              => 'ارسال جهت میلینگ',
                            'stage_type'         => 'selection',
                            'offset'             => 0,
                            'unit'               => 'days',
                            'is_receive'         => false,
                            'options_source'     => 'partners',
                            'sync_order_partner' => true,
                            'options'            => [],
                        ],
                        [
                            'key'        => 'pmma_receive',
                            'title'      => 'دریافت از میلینگ سنتر',
                            'stage_type' => 'decision',
                            'offset'     => 3,
                            'unit'       => 'days',
                            'is_receive' => false,
                            'outcomes'   => [
                                ['key' => 'pmma_delivery', 'label' => 'هدف از ساخت PMMA تحویل آن بود', 'effect' => 'finish', 'stages' => []],
                                ['key' => 'pmma_try_in', 'label' => 'هدف از ساخت PMMA امتحان آن بود', 'effect' => 'spawn_stages', 'stages' => [$buildRevisionBranch('pmma', 'دریافت اسکن دوم یا قالب', 'اصلاحیه طراحی')]],
                            ],
                        ],
                    ],
                ],
            ];
        }

        public function getAdsAttribute($value): array
        {
            $defaults = [
                'doctor_page' => [
                    'enabled'         => false,
                    'desktop_image'   => null,
                    'mobile_image'    => null,
                    'link'            => null,
                    'open_in_new_tab' => true,
                    'alt_text'        => null,
                ],
            ];

            if (empty($value)) {
                return $defaults;
            }

            $decoded = is_string($value) ? json_decode($value, true) : $value;
            if (!is_array($decoded)) {
                return $defaults;
            }

            return array_replace_recursive($defaults, $decoded);
        }

        public function isDoctorBannerEnabled(): bool
        {
            return (bool) ($this->ads['doctor_page']['enabled'] ?? false);
        }

        public function getDoctorBannerDesktopUrlAttribute(): ?string
        {
            $path = $this->ads['doctor_page']['desktop_image'] ?? null;
            return $path ? asset('storage/' . $path) : null;
        }

        public function getDoctorBannerMobileUrlAttribute(): ?string
        {
            $path = $this->ads['doctor_page']['mobile_image'] ?? null;
            return $path ? asset('storage/' . $path) : null;
        }

        public function getDoctorBannerLinkAttribute(): ?string
        {
            return $this->ads['doctor_page']['link'] ?? null;
        }

        public function getDoctorBannerOpenNewTabAttribute(): bool
        {
            return (bool) ($this->ads['doctor_page']['open_in_new_tab'] ?? true);
        }

        public function getDoctorBannerAltAttribute(): ?string
        {
            return $this->ads['doctor_page']['alt_text'] ?? null;
        }

        public static function defaultAppointmentStatuses(): array
        {
            return [
                [
                    'id' => 'CONFIRMED',
                    'name' => 'تایید شده',
                    'color' => '#10b981',
                    'order' => 1,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'PENDING',
                    'name' => 'در انتظار تایید',
                    'color' => '#f59e0b',
                    'order' => 2,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'PENDING_PAYMENT',
                    'name' => 'در انتظار پرداخت',
                    'color' => '#f97316',
                    'order' => 3,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'IN_PROGRESS',
                    'name' => 'در حال انجام',
                    'color' => '#06b6d4',
                    'order' => 4,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'DONE',
                    'name' => 'انجام شده',
                    'color' => '#3b82f6',
                    'order' => 5,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'CANCELED_BY_CLIENT',
                    'name' => 'لغو توسط مشتری',
                    'color' => '#ef4444',
                    'order' => 6,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'CANCELED_BY_ADMIN',
                    'name' => 'لغو توسط ادمین',
                    'color' => '#dc2626',
                    'order' => 7,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'NO_SHOW',
                    'name' => 'عدم حضور',
                    'color' => '#64748b',
                    'order' => 8,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'RESCHEDULED',
                    'name' => 'جابجا شده',
                    'color' => '#8b5cf6',
                    'order' => 9,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => true,
                ],
                [
                    'id' => 'DRAFT',
                    'name' => 'پیش‌نویس',
                    'color' => '#6b7280',
                    'order' => 10,
                    'step_booking_enabled' => true,
                    'schedule_booking_enabled' => true,
                    'widget_enabled' => false,
                ],
            ];
        }

        public function getAppointmentStatusesAttribute($value): array
        {
            $defaults = static::defaultAppointmentStatuses();
            if (empty($value)) {
                return $defaults;
            }

            $saved = is_string($value) ? json_decode($value, true) : $value;
            if (!is_array($saved) || empty($saved)) {
                return $defaults;
            }

            $savedMap = [];
            foreach ($saved as $item) {
                if (!empty($item['id'])) {
                    $savedMap[$item['id']] = $item;
                }
            }

            $result = [];
            foreach ($defaults as $def) {
                $id = $def['id'];
                if (isset($savedMap[$id])) {
                    $merged = array_merge($def, $savedMap[$id]);
                    $merged['step_booking_enabled'] = (bool)($merged['step_booking_enabled'] ?? true);
                    $merged['schedule_booking_enabled'] = (bool)($merged['schedule_booking_enabled'] ?? true);
                    $merged['widget_enabled'] = (bool)($merged['widget_enabled'] ?? ($def['widget_enabled'] ?? true));
                    $result[] = $merged;
                    unset($savedMap[$id]);
                } else {
                    $result[] = $def;
                }
            }

            foreach ($savedMap as $extra) {
                $extra['step_booking_enabled'] = (bool)($extra['step_booking_enabled'] ?? true);
                $extra['schedule_booking_enabled'] = (bool)($extra['schedule_booking_enabled'] ?? true);
                $extra['widget_enabled'] = (bool)($extra['widget_enabled'] ?? true);
                $result[] = $extra;
            }

            usort($result, fn($a, $b) => ($a['order'] ?? 99) <=> ($b['order'] ?? 99));

            return $result;
        }

        public static function current(): self
        {
            $row = static::query()->whereNull('key')->first()
                ?: static::query()->where('key', '')->first()
                ?: static::query()->first();
            if ($row) return $row;

            $defaults = (array) config('booking.defaults', []);

            try {
                return static::query()->create([
                    'currency_unit' => $defaults['currency_unit'] ?? 'IRR',
                    'global_online_booking_enabled' => $defaults['global_online_booking_enabled'] ?? true,
                    'default_slot_duration_minutes' => $defaults['slot_duration_minutes'] ?? 30,
                    'default_capacity_per_slot' => $defaults['capacity_per_slot'] ?? 1,
                    'default_capacity_per_day' => $defaults['capacity_per_day'] ?? null,
                    'allow_role_service_creation' => false,
                    'allowed_roles' => static::defaultAllowedRoleIds(),
                    'statement_roles' => [],
                    'category_management_scope' => 'ALL',
                    'form_management_scope' => 'ALL',
                    'service_category_selection_scope' => 'ALL',
                    'service_form_selection_scope' => 'ALL',
                    'operator_appointment_flow' => 'PROVIDER_FIRST',
                    'user_appointment_flow' => 'SERVICE_FIRST',
                    'allow_appointment_entry_exit_times' => false,
                    'allow_manual_time_override' => false,
                    'tax_enabled' => false,
                    'tax_type' => 'PERCENT',
                    'tax_amount' => null,

                    'cure_default_status' => 'draft',
                    'cure_allow_edit_confirmed' => false,
                    'cure_allow_discount' => true,
                    'cure_max_discount_percent' => 100,
                    'cure_discount_type' => 'amount',
                    'cure_auto_tax' => false,
                    'cure_warranty_enabled' => false,
                    'cure_default_warranty_months' => 6,
                    'cure_default_warranty_text' => null,
                    'cure_default_notes' => null,
                    'cure_require_notes' => false,
                    'cure_tooth_numbering_system' => 'universal',
                    'cure_auto_highlight_teeth' => true,
                    'cure_show_tooth_filter' => true,
                    'cure_dental_chart_enabled' => true,
                    'cure_allowed_categories' => [],
                    'cure_statuses' => [
                        [ 'id' => 'draft',     'name' => 'پیش‌نویس',       'color' => '#6b7280', 'order' => 1, 'allowed_roles' => [], 'allowed_from' => [] ],
                        [ 'id' => 'pricing',   'name' => 'محاسبه هزینه',   'color' => '#f59e0b', 'order' => 2, 'allowed_roles' => [], 'allowed_from' => ['draft'] ],
                        [ 'id' => 'approved1', 'name' => 'تایید اولیه',     'color' => '#3b82f6', 'order' => 3, 'allowed_roles' => [], 'allowed_from' => ['draft','pricing'] ],
                        [ 'id' => 'approved2', 'name' => 'تایید نهایی',     'color' => '#10b981', 'order' => 4, 'allowed_roles' => [], 'allowed_from' => ['approved1'] ]
                    ],
                    'cure_assignable_roles' => [],
                    'show_service_description' => true,
                    'show_supplementary_info' => true,
                    'show_provider_info' => true,
                    'monitoring_quick_status_enabled' => false,
                    'monitoring_refresh_interval_seconds' => 15,
                    'client_schedule_enabled' => true,
                    'appointment_statuses' => static::defaultAppointmentStatuses(),
                ]);
            } catch (\Throwable) {
                return static::query()->first() ?: new static();
            }
        }

    public function isMonitoringQuickStatusEnabled(): bool
    {
        return (bool) ($this->monitoring_quick_status_enabled ?? false);
    }

    public function getMonitoringRefreshInterval(): int
    {
        $interval = (int) ($this->monitoring_refresh_interval_seconds ?? 15);
        return max(5, $interval);
    }

    public static function isQueueEnabled(): bool
    {
        $setting = static::current();
        return (bool) ($setting->queue_enabled ?? false);
    }

    public static function isClientScheduleEnabled(): bool
    {
        $setting = static::current();
        return (bool) ($setting->client_schedule_enabled ?? true);
    }

    public static function getValue(string $key, $default = null)
    {
        $row = static::query()->where('key', $key)->first();
        return $row ? $row->value : $default;
    }

    public static function setValue(string $key, $value)
    {
        return static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }
}
