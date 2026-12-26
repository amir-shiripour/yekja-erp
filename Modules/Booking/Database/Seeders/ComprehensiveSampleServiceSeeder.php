<?php

declare(strict_types=1);

namespace Modules\Booking\Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Booking\Entities\BookingAvailabilityException;
use Modules\Booking\Entities\BookingAvailabilityRule;
use Modules\Booking\Entities\BookingCategory;
use Modules\Booking\Entities\BookingForm;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingServiceProvider;
use Modules\Settings\Services\TenantSettingsService;

/**
 * Builds one comprehensive sample service from scratch that exercises every
 * current booking capability: category, dynamic form, multiple providers with
 * overrides, discount window, deposit/full payment, wallet credit, custom
 * prices, installment plans, tooth selection, buffers and a service-specific
 * schedule with breaks/capacities plus an availability exception.
 *
 * Idempotent: re-running updates the same records.
 */
class ComprehensiveSampleServiceSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::query()->where('subdomain', 'demo-clinic')->first()
            ?: Tenant::query()->where('status', Tenant::STATUS_ACTIVE)->orderBy('id')->first();

        if (!$tenant) {
            $this->command?->warn('No active tenant found; sample service was not created.');
            return;
        }

        $manager = app(TenantManager::class);
        $previousTenant = $manager->getTenant();
        $manager->setTenant($tenant);
        app(TenantSettingsService::class)->flush();

        try {
            $this->seedForTenant($tenant);
        } finally {
            $manager->setTenant($previousTenant);
            app(TenantSettingsService::class)->flush();
        }
    }

    protected function seedForTenant(Tenant $tenant): void
    {
        $providers = User::query()
            ->where('tenant_id', $tenant->id)
            ->whereIn('id', [817, 818])
            ->orderBy('id')
            ->get();

        if ($providers->isEmpty()) {
            $providers = User::query()->where('tenant_id', $tenant->id)->orderBy('id')->take(2)->get();
        }

        if ($providers->isEmpty()) {
            $this->command?->warn("Tenant [{$tenant->id}] has no users to act as providers.");
            return;
        }

        $owner = $providers->first();
        $now = Carbon::now('Asia/Tehran');
        $discountFrom = $now->copy()->subDay();
        $discountTo = $now->copy()->addDays(30);

        // 1) Category
        $category = BookingCategory::query()->updateOrCreate(
            ['slug' => 'comprehensive-dental-care'],
            [
                'name' => 'خدمات جامع دندان‌پزشکی',
                'status' => BookingCategory::STATUS_ACTIVE,
                'sort_order' => 1,
                'creator_id' => $owner->id,
            ]
        );

        // 2) Dynamic appointment form (all field types rendered by the public wizard)
        $form = BookingForm::query()->updateOrCreate(
            ['name' => 'فرم جامع پذیرش و پرونده پزشکی'],
            [
                'form_type' => BookingForm::TYPE_CUSTOM,
                'status' => BookingForm::STATUS_ACTIVE,
                'creator_id' => $owner->id,
                'schema_json' => [
                    'fields' => [
                        [
                            'name' => 'comp_visit_reason',
                            'label' => 'دلیل مراجعه',
                            'type' => 'select',
                            'required' => true,
                            'collect_from_online' => true,
                            'placeholder' => null,
                            'options' => ['معاینه و تشخیص', 'درمان درد', 'زیبایی و ترمیم', 'پیگیری درمان'],
                            'icon' => null,
                            'role' => null,
                            'multiple' => false,
                            'lock_current_if_role' => false,
                        ],
                        [
                            'name' => 'comp_medical_history',
                            'label' => 'سابقه بیماری‌ها و داروهای مصرفی',
                            'type' => 'textarea',
                            'required' => true,
                            'collect_from_online' => true,
                            'placeholder' => 'مثلاً دیابت، فشار خون، مصرف روزانه دارو...',
                            'options' => [],
                            'icon' => null,
                            'role' => null,
                            'multiple' => false,
                            'lock_current_if_role' => false,
                        ],
                        [
                            'name' => 'comp_allergies',
                            'label' => 'حساسیت‌ها (دارویی یا غذایی)',
                            'type' => 'text',
                            'required' => false,
                            'collect_from_online' => true,
                            'placeholder' => 'در صورت نداشتن، «ندارم» بنویسید',
                            'options' => [],
                            'icon' => null,
                            'role' => null,
                            'multiple' => false,
                            'lock_current_if_role' => false,
                        ],
                        [
                            'name' => 'comp_last_dental_visit',
                            'label' => 'تاریخ آخرین مراجعه دندان‌پزشکی',
                            'type' => 'date',
                            'required' => false,
                            'collect_from_online' => true,
                            'placeholder' => null,
                            'options' => [],
                            'icon' => null,
                            'role' => null,
                            'multiple' => false,
                            'lock_current_if_role' => false,
                        ],
                        [
                            'name' => 'comp_pain_level',
                            'label' => 'شدت درد (۰ تا ۱۰)',
                            'type' => 'number',
                            'required' => false,
                            'collect_from_online' => true,
                            'placeholder' => '0',
                            'options' => [],
                            'icon' => null,
                            'role' => null,
                            'multiple' => false,
                            'lock_current_if_role' => false,
                        ],
                        [
                            'name' => 'comp_insurance_name',
                            'label' => 'نوع بیمه',
                            'type' => 'select',
                            'required' => false,
                            'collect_from_online' => true,
                            'placeholder' => null,
                            'options' => ['تامین اجتماعی', 'بیمه سلامت', 'بیمه ایران', 'آزاد'],
                            'icon' => null,
                            'role' => null,
                            'multiple' => false,
                            'lock_current_if_role' => false,
                        ],
                        [
                            'name' => 'comp_emergency_contact',
                            'label' => 'شماره تماس اضطراری',
                            'type' => 'tel',
                            'required' => false,
                            'collect_from_online' => true,
                            'placeholder' => '0912...',
                            'options' => [],
                            'icon' => null,
                            'role' => null,
                            'multiple' => false,
                            'lock_current_if_role' => false,
                        ],
                    ],
                ],
            ]
        );

        $customPrices = [
            'tabs' => [
                [
                    'title' => 'طرح‌های درمانی',
                    'sections' => [
                        [
                            'title' => 'ترمیم و زیبایی',
                            'type' => 'cosmetic',
                            'brands' => [
                                ['name' => 'کامپوزیت ونیر', 'price' => 2500000, 'is_installment' => true, 'brand_uuid' => 'comp-veneer', 'teeth' => []],
                                ['name' => 'بلیچینگ حرفه‌ای', 'price' => 1800000, 'is_installment' => false, 'brand_uuid' => 'comp-bleaching', 'teeth' => []],
                            ],
                        ],
                        [
                            'title' => 'ایمپلنت',
                            'type' => 'implant',
                            'brands' => [
                                ['name' => 'ایمپلنت سوئیسی', 'price' => 12000000, 'is_installment' => true, 'brand_uuid' => 'comp-implant-ch', 'teeth' => []],
                                ['name' => 'ایمپلنت کره‌ای', 'price' => 8000000, 'is_installment' => true, 'brand_uuid' => 'comp-implant-kr', 'teeth' => []],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $installmentPlan = [
            [
                'title' => 'طرح اقساطی درمان',
                'sections' => [
                    [
                        'title' => 'درمان‌های زیبایی',
                        'is_active' => 1,
                        'max_months' => 6,
                        'down_payment_percent' => 30,
                        'fee_percent' => 5,
                        'payment_cycle' => 'monthly',
                        'grace_period_days' => 3,
                        'late_fee_percent' => 2,
                        'brands' => [
                            ['name' => 'کامپوزیت ونیر', 'max_months' => 6, 'down_payment_percent' => 30, 'fee_percent' => 5, 'excluded' => 0],
                        ],
                    ],
                    [
                        'title' => 'ایمپلنت',
                        'is_active' => 1,
                        'max_months' => 12,
                        'down_payment_percent' => 40,
                        'fee_percent' => 7,
                        'payment_cycle' => 'monthly',
                        'grace_period_days' => 5,
                        'late_fee_percent' => 3,
                        'brands' => [
                            ['name' => 'ایمپلنت سوئیسی', 'max_months' => 12, 'down_payment_percent' => 40, 'fee_percent' => 7, 'excluded' => 0],
                        ],
                    ],
                ],
            ],
        ];

        // 3) Comprehensive service
        $service = BookingService::query()->updateOrCreate(
            ['slug' => 'comprehensive-dental-package'],
            [
                'owner_user_id' => $owner->id,
                'name' => 'پکیج جامع درمان و زیبایی دندان (سرویس نمونه کامل)',
                'description' => 'سرویس نمونه جامع شامل معاینه تخصصی، طراحی طرح درمان، مشاوره زیبایی و پیگیری پس از درمان؛ با امکان رزرو آنلاین، فرم پذیرش، پرداخت آنلاین/کارت‌به‌کارت، تخفیف فعال، کیف پول، قیمت‌گذاری اختصاصی و پرداخت قسطی.',
                'status' => BookingService::STATUS_ACTIVE,
                'sort_order' => 10,
                'color' => '#6366f1',
                'base_price' => 1500000,
                'base_price_mode' => 'fixed',
                'discount_price' => 1200000,
                'discount_from' => $discountFrom,
                'discount_to' => $discountTo,
                'category_id' => $category->id,
                'online_booking_mode' => BookingService::ONLINE_MODE_FORCE_ON,
                'auto_confirm_online_booking' => true,
                'credit_client_wallet' => true,
                'payment_mode' => BookingService::PAYMENT_MODE_REQUIRED,
                'payment_amount_type' => BookingService::PAYMENT_AMOUNT_FULL,
                'payment_amount_value' => null,
                'appointment_form_id' => $form->id,
                'client_profile_required_fields' => ['full_name', 'phone'],
                'provider_can_customize' => true,
                'custom_schedule_enabled' => true,
                'requires_tooth_selection' => true,
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 10,
                'custom_prices' => $customPrices,
                'installments' => $installmentPlan,
                'installment_settings' => $installmentPlan,
            ]
        );

        $service->categories()->sync([$category->id]);

        // 4) Providers with different override strategies
        foreach ($providers as $index => $provider) {
            $isPrimary = $index === 0;

            BookingServiceProvider::query()->updateOrCreate(
                [
                    'service_id' => $service->id,
                    'provider_user_id' => $provider->id,
                ],
                [
                    'is_active' => true,
                    'customization_enabled' => true,
                    'override_price_mode' => $isPrimary ? BookingServiceProvider::OVERRIDE_MODE_OVERRIDE : BookingServiceProvider::OVERRIDE_MODE_INHERIT,
                    'override_base_price' => $isPrimary ? 1500000 : null,
                    'override_discount_price' => $isPrimary ? 1150000 : null,
                    'override_discount_from' => $isPrimary ? $discountFrom : null,
                    'override_discount_to' => $isPrimary ? $discountTo : null,
                    'override_online_booking_mode' => $isPrimary ? BookingService::ONLINE_MODE_FORCE_ON : null,
                    'override_auto_confirm' => $isPrimary ? true : null,
                    'override_payment_mode' => $isPrimary ? BookingService::PAYMENT_MODE_REQUIRED : null,
                    'override_payment_amount_type' => $isPrimary ? BookingService::PAYMENT_AMOUNT_FULL : null,
                    'override_payment_amount_value' => null,
                    'override_status_mode' => BookingServiceProvider::OVERRIDE_MODE_INHERIT,
                ]
            );
        }

        // 5) Service-specific availability (intersects with the tenant GLOBAL 09:00-18:00 rules)
        BookingAvailabilityRule::query()
            ->where('scope_type', BookingAvailabilityRule::SCOPE_SERVICE)
            ->where('scope_id', $service->id)
            ->delete();

        $weekdayConfig = [
            0 => ['start' => '09:00', 'end' => '17:00', 'breaks' => [['start_local' => '13:00', 'end_local' => '14:00']], 'closed' => false, 'cap' => 2, 'day_cap' => 12],
            1 => ['start' => '09:00', 'end' => '17:00', 'breaks' => [['start_local' => '13:00', 'end_local' => '14:00']], 'closed' => false, 'cap' => 2, 'day_cap' => 12],
            2 => ['start' => '09:00', 'end' => '17:00', 'breaks' => [['start_local' => '13:00', 'end_local' => '14:00']], 'closed' => false, 'cap' => 2, 'day_cap' => 12],
            3 => ['start' => '09:00', 'end' => '17:00', 'breaks' => [['start_local' => '13:00', 'end_local' => '14:00']], 'closed' => false, 'cap' => 2, 'day_cap' => 12],
            4 => ['start' => '09:00', 'end' => '17:00', 'breaks' => [['start_local' => '13:00', 'end_local' => '14:00']], 'closed' => false, 'cap' => 2, 'day_cap' => 12],
            5 => ['start' => '09:00', 'end' => '13:00', 'breaks' => [], 'closed' => false, 'cap' => 1, 'day_cap' => 6],
            6 => ['start' => null, 'end' => null, 'breaks' => [], 'closed' => true, 'cap' => 1, 'day_cap' => null],
        ];

        foreach ($weekdayConfig as $weekday => $cfg) {
            BookingAvailabilityRule::query()->create([
                'scope_type' => BookingAvailabilityRule::SCOPE_SERVICE,
                'scope_id' => $service->id,
                'weekday' => $weekday,
                'is_closed' => $cfg['closed'],
                'work_start_local' => $cfg['start'],
                'work_end_local' => $cfg['end'],
                'breaks_json' => $cfg['breaks'],
                'slot_duration_minutes' => 20,
                'capacity_per_slot' => $cfg['cap'],
                'capacity_per_day' => $cfg['day_cap'],
                'buffer_before_minutes' => 5,
                'buffer_after_minutes' => 10,
            ]);
        }

        // 6) Availability exception: a maintenance-closed day 10 days ahead
        $closedDate = $now->copy()->addDays(10)->toDateString();
        BookingAvailabilityException::query()->updateOrCreate(
            [
                'scope_type' => BookingAvailabilityException::SCOPE_SERVICE,
                'scope_id' => $service->id,
                'local_date' => $closedDate,
            ],
            [
                'is_closed' => true,
                'override_work_windows_json' => [],
                'override_breaks_json' => [],
                'override_capacity_per_slot' => null,
                'override_capacity_per_day' => null,
                'override_buffer_before_minutes' => null,
                'override_buffer_after_minutes' => null,
            ]
        );

        $this->command?->info("Comprehensive sample service created for tenant [{$tenant->id} {$tenant->name}]: service #{$service->id}");
        $this->command?->info('URL: ' . route('booking.public.service', $service->id));
        $this->command?->info('Providers: ' . $providers->pluck('name', 'id')->map(fn ($n, $id) => "#{$id} {$n}")->implode(', '));
        $this->command?->info("Exception closed date: {$closedDate}");
    }
}
