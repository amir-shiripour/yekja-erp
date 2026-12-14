<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Modules\ResellerHub\App\Enums\QuotaKey;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerPackage;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\Installer as ResellerHubInstaller;
use Modules\Settings\Entities\Setting;
use Nwidart\Modules\Facades\Module as NModule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Builds a complete, repeatable platform dataset for local work and E2E tests:
 * platform settings, roles, a super admin, one reseller, three packages and a
 * demo workspace with its own administrator.
 *
 * Safe to run many times. Every record is matched before it is written.
 *
 * Usage: php artisan db:seed --class=DemoPlatformSeeder
 */
class DemoPlatformSeeder extends Seeder
{
    private const PASSWORD = 'Admin@12345';

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seedSettings();
        $this->seedModules();
        $this->seedRoles();

        $superAdmin = $this->seedSuperAdmin();
        $reseller = $this->seedReseller();
        $packages = $this->seedPackages($reseller);
        $this->seedResellerSettings($reseller, $packages);
        $this->seedDemoWorkspace($reseller, $packages['pro']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->command?->info('Demo data ready.');
        $this->command?->table(
            ['Role', 'Email', 'Password', 'Mobile'],
            [
                ['super-admin', $superAdmin->email, self::PASSWORD, $superAdmin->mobile],
                ['reseller', $reseller->user->email, self::PASSWORD, $reseller->user->mobile],
                ['workspace admin', 'tenant-admin@yekja.local', self::PASSWORD, '09120000002'],
            ]
        );
    }

    private function seedSettings(): void
    {
        $settings = [
            'site_display_type' => 'landing',
            'app_theme' => 'yekja-website',
            // Password login stays on by default. SMS is off until a gateway is configured.
            'auth_password_enabled' => '1',
            // Local development shows the OTP code on screen, so the SMS path
            // is testable without a real gateway.
            'auth_sms_enabled' => '1',
            'auth_priority_method' => 'password',
            'auth_otp_length' => '6',
            'auth_otp_ttl' => '5',
            'auth_otp_resend_interval' => '60',
            'site_name' => 'یکجا',
        ];

        foreach ($settings as $key => $value) {
            $existing = Setting::query()->where('key', $key)->whereNull('tenant_id')->first();

            if ($existing) {
                $existing->update(['value' => $value]);
            } else {
                Setting::create(['key' => $key, 'value' => $value, 'tenant_id' => null]);
            }
        }
    }

    /**
     * The modules table drives the admin screens and package module lists.
     * Register every enabled module so a fresh install is complete.
     */
    private function seedModules(): void
    {
        if (!class_exists(NModule::class)) {
            return;
        }

        foreach (NModule::allEnabled() as $module) {
            DB::table('modules')->updateOrInsert(
                ['slug' => Str::lower($module->getName())],
                [
                    'name' => $module->getName(),
                    'description' => $module->get('description') ?: null,
                    'version' => $module->get('version') ?: '1.0.0',
                    'active' => true,
                    'installed' => true,
                    'is_core' => false,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }

    private function seedRoles(): void
    {
        foreach ([
            'super-admin' => 'مدیر ارشد',
            'admin' => 'مدیر',
        ] as $name => $displayName) {
            Role::firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                ['display_name' => $displayName]
            );
        }

        ResellerHubInstaller::syncModulePermissions();
    }

    private function seedSuperAdmin(): User
    {
        $email = env('SEED_ADMIN_EMAIL', 'admin@yekja.local');

        $user = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => $email],
            [
                'name' => 'مدیر ارشد سامانه',
                'mobile' => '09120000000',
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
            ]
        );

        $user->syncRoles(['super-admin']);

        return $user;
    }

    private function seedReseller(): Reseller
    {
        $user = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'reseller@yekja.local'],
            [
                'name' => 'نماینده نمونه',
                'mobile' => '09120000001',
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
            ]
        );

        if (Role::where('name', 'reseller')->exists()) {
            $user->syncRoles(['reseller']);
        }

        return Reseller::firstOrCreate(
            ['user_id' => $user->id],
            [
                'company_name' => 'نمایندگی یکجا',
                'brand_title' => 'یکجا',
                'support_phone' => '02100000000',
                'support_email' => 'support@yekja.local',
                'status' => Reseller::STATUS_ACTIVE,
            ]
        );
    }

    /**
     * @return array{free: ResellerPackage, pro: ResellerPackage, business: ResellerPackage}
     */
    private function seedPackages(Reseller $reseller): array
    {
        $free = ResellerPackage::updateOrCreate(
            ['reseller_id' => $reseller->id, 'name' => 'شروع رایگان'],
            [
                'description' => 'برای شروع و آشنایی با سامانه. همیشگی و بدون هزینه.',
                'icon' => 'star',
                'color' => 'emerald',
                'is_active' => true,
                'price_type' => ResellerPackage::PRICE_TYPE_FREE,
                'modules' => ['clients', 'tasks', 'reminders'],
                'features' => ['clients', 'appointments', 'sms_reminders'],
                'limits' => ['users' => 2, 'clients' => 50, 'appointments' => 20],
                'active_periods' => [],
                'period_prices' => null,
                'monthly_price' => 0,
                'quarterly_price' => 0,
                'semi_annual_price' => 0,
                'yearly_price' => 0,
                'one_time_price' => 0,
                'setup_fee' => 0,
                'discount_type' => 'amount',
                'discount_value' => 0,
                'sort_order' => 1,
            ]
        );

        $pro = ResellerPackage::updateOrCreate(
            ['reseller_id' => $reseller->id, 'name' => 'حرفه‌ای'],
            [
                'description' => 'نوبت‌دهی، پیامک خودکار و حسابداری برای کسب‌وکار در حال رشد.',
                'icon' => 'crown',
                'color' => 'indigo',
                'is_active' => true,
                'price_type' => ResellerPackage::PRICE_TYPE_SUBSCRIPTION,
                'modules' => ['clients', 'tasks', 'reminders', 'booking', 'accounting', 'sms'],
                'features' => ['clients', 'appointments', 'booking_providers', 'sms_reminders', 'invoices', 'online_payment'],
                'limits' => ['users' => 10, 'clients' => 2000, 'appointments' => null],
                'active_periods' => [ResellerPackage::PERIOD_MONTHLY, ResellerPackage::PERIOD_YEARLY],
                'period_prices' => ['1' => 490000, '12' => 4900000],
                'monthly_price' => 490000,
                'quarterly_price' => 0,
                'semi_annual_price' => 0,
                'yearly_price' => 4900000,
                'one_time_price' => 0,
                'setup_fee' => 0,
                'discount_type' => 'amount',
                'discount_value' => 0,
                'sort_order' => 2,
            ]
        );

        $business = ResellerPackage::updateOrCreate(
            ['reseller_id' => $reseller->id, 'name' => 'سازمانی'],
            [
                'description' => 'همه ماژول‌ها، فروشگاه آنلاین و تیم بزرگ بدون محدودیت.',
                'icon' => 'building',
                'color' => 'amber',
                'is_active' => true,
                'price_type' => ResellerPackage::PRICE_TYPE_SUBSCRIPTION,
                'modules' => ['clients', 'tasks', 'reminders', 'booking', 'accounting', 'sms', 'market', 'projects', 'workflows'],
                'features' => array_map(fn (QuotaKey $key) => $key->value, QuotaKey::cases()),
                'limits' => ['users' => null, 'clients' => null, 'appointments' => null],
                'active_periods' => [ResellerPackage::PERIOD_MONTHLY, ResellerPackage::PERIOD_YEARLY],
                'period_prices' => ['1' => 1290000, '12' => 12900000],
                'monthly_price' => 1290000,
                'quarterly_price' => 0,
                'semi_annual_price' => 0,
                'yearly_price' => 12900000,
                'one_time_price' => 0,
                'setup_fee' => 0,
                'discount_type' => 'amount',
                'discount_value' => 0,
                'sort_order' => 3,
            ]
        );

        return ['free' => $free, 'pro' => $pro, 'business' => $business];
    }

    private function seedResellerSettings(Reseller $reseller, array $packages): void
    {
        ResellerSetting::setMany($reseller->id, [
            'default_plan_duration_months' => 12,
            'allow_custom_domains' => true,
            'currency' => 'toman',
            'default_tax_rate' => 10,
            'tax_mode' => 'invoice',
            'enable_default_package_registration' => true,
            'default_package_id' => $packages['free']->id,
            'portal_default_period' => 'yearly_price',
            'portal_allowed_periods' => ['monthly_price', 'yearly_price'],
            'portal_grid_columns' => '3',
            'portal_package_sort' => 'features_desc',
            'portal_featured_package_id' => $packages['pro']->id,
            'portal_show_daily_price' => true,
            'portal_show_setup_fee' => true,
            'portal_cta_text' => 'انتخاب و شروع',
            'portal_enable_filters' => true,
            'portal_enable_module_filter' => true,
            'portal_comparison_mode' => 'collapsible',
            'portal_faq_enabled' => true,
            'portal_checkout_fast_track' => false,
            'kyc_enforcement_enabled' => false,
            'onboarding_tour_enabled' => true,
        ]);
    }

    private function seedDemoWorkspace(Reseller $reseller, ResellerPackage $package): void
    {
        $tenant = Tenant::updateOrCreate(
            ['subdomain' => 'demo'],
            [
                'reseller_id' => $reseller->id,
                'package_id' => $package->id,
                'name' => 'سازمان نمونه',
                'status' => Tenant::STATUS_ACTIVE,
                'plan_expires_at' => now()->addYear(),
                'branding' => [
                    'is_custom' => false,
                    'brand_title' => 'سازمان نمونه',
                    'brand_primary_color' => '#4f46e5',
                ],
                'settings' => ['source' => 'demo_seeder'],
            ]
        );

        $admin = User::withoutGlobalScopes()->firstOrCreate(
            ['email' => 'tenant-admin@yekja.local'],
            [
                'tenant_id' => $tenant->id,
                'name' => 'مدیر سازمان نمونه',
                'mobile' => '09120000002',
                'password' => Hash::make(self::PASSWORD),
                'email_verified_at' => now(),
            ]
        );

        if (empty($admin->tenant_id)) {
            $admin->update(['tenant_id' => $tenant->id]);
        }

        $admin->syncRoles(['admin']);

        foreach ((array) $package->modules as $slug) {
            DB::table('tenant_modules')->updateOrInsert(
                ['tenant_id' => $tenant->id, 'module_slug' => $slug],
                [
                    'is_active' => true,
                    'expires_at' => null,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }
    }
}
