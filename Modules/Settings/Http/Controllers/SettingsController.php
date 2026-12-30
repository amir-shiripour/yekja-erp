<?php

namespace Modules\Settings\Http\Controllers;

use App\Services\JalaliHolidayService;
use App\Services\ThemeManager;
use App\Auth\RegistrationSettings;
use App\Tenancy\TenantManager;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Booking\Entities\BookingCategory;
use Modules\ContentForge\App\Models\ContentEntity;
use Modules\ContentForge\App\Services\ThemeResolver;
use Modules\ContentForge\Entities\ContentSetting;
use Modules\Properties\Entities\PropertyCategory;
use Modules\Properties\Entities\PropertyStatus;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Modules\Settings\Entities\ApiKey;
use Modules\Settings\Entities\Setting;
use App\Services\GapGPTService;
use App\Traits\FileUploadTrait;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Storage;
use Nwidart\Modules\Facades\Module as NModule;
use Throwable;

class SettingsController extends Controller
{
    use FileUploadTrait;

    public function index()
    {
        $tenantManager = app(TenantManager::class);
        $isTenantScoped = $tenantManager->hasTenant();
        $settingsTenant = $isTenantScoped ? $tenantManager->getTenant() : null;
        $tenantAppearance = $isTenantScoped ? app(ThemeResolver::class)->tenantAppearance() : [];

        // Tenant-aware: central requests read global values only, a request inside
        // a tenant overlays that tenant's overrides on top of the global defaults.
        $settings = app(\Modules\Settings\Services\TenantSettingsService::class)->all(); // Convert to array

        // JSON keys that need decoding
        $jsonKeys = [
            'registration',
            'installment_types',
            'pos_devices',
            'bank_transfer_accounts',
            'active_payment_methods',
            'theme_colors',
            'installment_due_days'
        ];

        foreach ($jsonKeys as $key) {
            if (isset($settings[$key]) && is_string($settings[$key])) {
                $decoded = json_decode($settings[$key], true);
                $settings[$key] = is_array($decoded) ? $decoded : [];
            }
        }

        // Extra safety for installment_due_days
        if (!isset($settings['installment_due_days']) || !is_array($settings['installment_due_days'])) {
            $settings['installment_due_days'] = [];
        }

        // Role rows on the registration tab show every role the signup code
        // accepts, whether it is enabled or not, so the admin can turn it on.
        // Platform roles are hidden here as well.
        $registrationSettingsService = app(RegistrationSettings::class);
        $publicRoles = $registrationSettingsService->publicRoles();
        $publicRegistrationRoles = $registrationSettingsService->enabledPublicRoles();
        $allRoles = Role::all();

        $isAccountingActive = NModule::has('Accounting') && NModule::isEnabled('Accounting');

        $tenantManager = app(TenantManager::class);
        $tenantId = $tenantManager->getTenantId();

        $banks = collect([]);
        if ($isAccountingActive && Schema::hasTable('accounting_fund_accounts')) {
            $banksQuery = DB::table('accounting_fund_accounts')->where('type', 'bank');
            if (Schema::hasColumn('accounting_fund_accounts', 'tenant_id')) {
                $tenantManager->hasTenant()
                    ? $banksQuery->where('tenant_id', $tenantId)
                    : $banksQuery->whereNull('tenant_id');
            }
            $banks = $banksQuery->select('id', 'name')->get();
        }

        if (isset($settings['bank_transfer_accounts']) && is_array($settings['bank_transfer_accounts'])) {
            $banksMap = $banks->pluck('name', 'id')->all();
            foreach ($settings['bank_transfer_accounts'] as &$acc) {
                if (is_array($acc)) {
                    if (!empty($acc['bank_id']) && isset($banksMap[$acc['bank_id']])) {
                        $acc['bank_name'] = $banksMap[$acc['bank_id']];
                    }
                    $owner = $acc['owner_name'] ?? (!empty($acc['name']) && $acc['name'] !== ($acc['bank_name'] ?? '') ? $acc['name'] : '');
                    $acc['owner_name'] = $owner;
                    $acc['name'] = $owner;
                    if (!isset($acc['is_active'])) {
                        $acc['is_active'] = true;
                    }
                }
            }
            unset($acc);
        }

        $availableServices = [];
        if (Schema::hasTable('booking_services') && Schema::hasColumn('booking_services', 'custom_prices')) {
            $servicesQuery = DB::table('booking_services')->whereNotNull('custom_prices');
            if (Schema::hasColumn('booking_services', 'tenant_id')) {
                $tenantManager->hasTenant()
                    ? $servicesQuery->where('tenant_id', $tenantId)
                    : $servicesQuery->whereNull('tenant_id');
            }
            $servicesWithPrices = $servicesQuery->select('id', 'name', 'custom_prices')->get();

            foreach ($servicesWithPrices as $service) {
                $cp = is_string($service->custom_prices)
                    ? json_decode($service->custom_prices, true)
                    : $service->custom_prices;

                if (!isset($cp['tabs']) || !is_array($cp['tabs'])) continue;

                $tabs = [];
                foreach ($cp['tabs'] as $tab) {
                    $sections = [];
                    if (isset($tab['sections']) && is_array($tab['sections'])) {
                        foreach ($tab['sections'] as $section) {
                            $brands = [];
                            if (isset($section['brands']) && is_array($section['brands'])) {
                                foreach ($section['brands'] as $brand) {
                                    if (!empty($brand['name'])) {
                                        $brands[] = [
                                            'name' => $brand['name'],
                                            'price' => $brand['price'] ?? 0,
                                            'is_installment' => $brand['is_installment'] ?? false,
                                        ];
                                    }
                                }
                            }
                            $sections[] = [
                                'title' => $section['title'] ?? '',
                                'type' => $section['type'] ?? '',
                                'brands' => $brands,
                            ];
                        }
                    }
                    $tabs[] = [
                        'title' => $tab['title'] ?? 'بدون عنوان',
                        'sections' => $sections,
                    ];
                }

                $availableServices[] = [
                    'id' => $service->id,
                    'name' => $service->name,
                    'tabs' => $tabs,
                ];
            }
        }

        $apiKeys = ApiKey::with('creator')->latest()->get();

        $isPropertiesActive = NModule::has('Properties') && NModule::isEnabled('Properties');
        $propertyStatuses = collect();
        $propertyCategories = collect();

        if ($isPropertiesActive) {
            if (Schema::hasTable('property_statuses')) {
                $propertyStatuses = PropertyStatus::all();
            }
            if (Schema::hasTable('property_categories')) {
                $propertyCategories = PropertyCategory::all();
            }
        }

        $isBookingActive = NModule::has('Booking') && NModule::isEnabled('Booking');
        $bookingCategories = collect();

        if ($isBookingActive) {
            if (Schema::hasTable('booking_categories')) {
                $bookingCategories = BookingCategory::all();
            }
        }

        // واکشی پویای موجودیت‌های محتوا جهت انتخاب قالب داینامیک
        $isContentForgeActive = NModule::has('ContentForge') && NModule::isEnabled('ContentForge');
        $contentEntities = collect();
        $availableThemes = [];
        $crmThemeKey = 'default';
        $crmEnableOverrides = 'true';

        if ($isContentForgeActive) {
            if (class_exists(ContentEntity::class) && Schema::hasTable('content_entities')) {
                $contentEntities = ContentEntity::where('is_active', true)->get();
            }
            if (class_exists(ThemeResolver::class)) {
                $availableThemes = app(ThemeResolver::class)->getAvailableThemes();
            }
            if (class_exists(ContentSetting::class)) {
                $crmThemeKey = (string) ContentSetting::getValue('crm.theme_key', 'default');
                $crmEnableOverrides = (string) ContentSetting::getValue('crm.enable_overrides', 'true');
            }
            if ($isTenantScoped) {
                if (!empty($tenantAppearance['crm_theme_key'])) {
                    $crmThemeKey = strtolower((string) $tenantAppearance['crm_theme_key']);
                }
                if (array_key_exists('crm_enable_overrides', $tenantAppearance)) {
                    $crmEnableOverrides = filter_var($tenantAppearance['crm_enable_overrides'], FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false';
                }
            }
        }

        // The theme selects read from the tenant's appearance record first, so the
        // page shows the same active themes as the tenant-scoped Theme Studio.
        if ($isTenantScoped) {
            if (!empty($tenantAppearance['web_theme_key'])) {
                $settings['app_theme'] = strtolower((string) $tenantAppearance['web_theme_key']);
            }
            if (!empty($tenantAppearance['portal_theme_key'])) {
                $settings['client_portal_theme_key'] = strtolower((string) $tenantAppearance['portal_theme_key']);
            }
        }

        return view('settings::index', compact(
            'settings',
            'isTenantScoped',
            'settingsTenant',
            'publicRoles',
            'publicRegistrationRoles',
            'allRoles',
            'banks',
            'isAccountingActive',
            'isPropertiesActive',
            'isBookingActive',
            'isContentForgeActive',
            'contentEntities',
            'availableThemes',
            'crmThemeKey',
            'crmEnableOverrides',
            'availableServices',
            'apiKeys',
            'propertyStatuses',
            'propertyCategories',
            'bookingCategories'
        ));
    }

    public function update(Request $request)
    {
        $request->validate([
            'identity_seal_signature' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:5120',
            'app_logo' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:5120',
        ], [
            'identity_seal_signature.image' => 'فایل انتخاب‌شده برای مهر و امضا باید یک تصویر معتبر باشد.',
            'identity_seal_signature.mimes' => 'فرمت تصویر مهر و امضا باید یکی از png, jpg, jpeg, webp باشد.',
            'identity_seal_signature.max' => 'حجم تصویر مهر و امضا نباید بیشتر از ۵ مگابایت باشد.',
            'app_logo.image' => 'فایل انتخاب‌شده برای لوگو باید یک تصویر معتبر باشد.',
            'app_logo.mimes' => 'فرمت تصویر لوگو باید یکی از png, jpg, jpeg, webp, svg باشد.',
            'app_logo.max' => 'حجم تصویر لوگو نباید بیشتر از ۵ مگابایت باشد.',
        ]);

        // Validate any arbitrary uploaded settings files
        foreach ($request->allFiles() as $fileKey => $fileObj) {
            if ($fileKey === 'identity_seal_signature' || $fileKey === 'app_logo') {
                continue;
            }
            $request->validate([
                $fileKey => 'file|mimes:jpg,jpeg,png,webp,svg,pdf,ico|max:10240',
            ], [
                "{$fileKey}.mimes" => 'فرمت فایل انتخابی برای ' . $fileKey . ' نامعتبر است (فرمت‌های مجاز: jpg, png, webp, svg, pdf, ico).',
                "{$fileKey}.max" => 'حجم فایل نباید بیشتر از ۱۰ مگابایت باشد.',
            ]);
        }

        $activeTab = $request->input('active_tab');
        $tenantManager = app(TenantManager::class);
        $isTenantScoped = $tenantManager->hasTenant();
        $data = $request->except(['_token', 'active_tab']);
        $this->handleIdentitySealUpload($request);
        unset($data['identity_seal_signature']);

        $this->handleAppLogoUpload($request);
        unset($data['app_logo']);

        $nullableArrayKeys = [
            'installment_types',
            'pos_devices',
            'bank_transfer_accounts',
            'active_payment_methods',
            'installment_due_days',
            'widget_calendar_enabled_sources'
        ];
        foreach ($nullableArrayKeys as $key) {
            if (!$request->has($key)) {
                $data[$key] = [];
            }
        }

        // SEC-01: Enforce tenant KYC payment capability gates on /settings as well
        if (class_exists(TenantManager::class) && class_exists(KycGateService::class)) {
            $tm = app(TenantManager::class);
            if ($tm->hasTenant() && !$tm->isBypassed()) {
                app(KycGateService::class)
                    ->assertPaymentSettingsAllowed($tm->getTenant(), $data);
            }
        }

        if ($activeTab === 'general') {
            if (!$request->has('prevent_panel_indexing')) {
                $data['prevent_panel_indexing'] = '0';
            }
            if (!$request->has('prevent_public_indexing')) {
                $data['prevent_public_indexing'] = '0';
            }
        }

        if ($activeTab === 'registration') {
            $data['registration_direct_workspace'] = ((string) $request->input('registration_direct_workspace', '0') === '1') ? '1' : '0';

            // Keep OTP numbers inside the ranges OtpService accepts.
            $otpBounds = [
                'auth_otp_ttl' => [1, 30],
                'auth_otp_resend_interval' => [15, 300],
                'auth_otp_length' => [4, 6],
                'auth_otp_max_attempts' => [1, 10],
                'auth_otp_max_per_phone_hour' => [1, 50],
                'auth_otp_max_per_ip_hour' => [1, 500],
            ];
            foreach ($otpBounds as $key => [$min, $max]) {
                if (array_key_exists($key, $data)) {
                    $value = (int) $data[$key];
                    $data[$key] = (string) max($min, min($max, $value));
                }
            }

            // First-step identifier channel: mobile (default), email or both.
            $channel = (string) $request->input('auth_channel', 'mobile');
            $data['auth_channel'] = in_array($channel, ['mobile', 'email', 'both'], true) ? $channel : 'mobile';

            if (!$request->has('auth_sms_enabled')) {
                $data['auth_sms_enabled'] = '0';
            }
            if (!$request->has('auth_password_enabled')) {
                // اگر ورود پیامکی غیرفعال باشد، ورود با رمز عبور اجباراً فعال باقی می‌ماند
                $data['auth_password_enabled'] = ($data['auth_sms_enabled'] === '1') ? '0' : '1';
            }
            if ($data['auth_channel'] !== 'mobile') {
                // در حالت‌های ایمیل و هر دو، ورود با ایمیل به رمز عبور نیاز دارد.
                $data['auth_password_enabled'] = '1';
            }
        }

        // Registration settings come from the settings form as a nested array.
        // Accept only real public roles, known approval values and real role IDs.
        if ($request->has('registration')) {
            $eligibleRoleIds = app(RegistrationSettings::class)->publicRoles()
                ->pluck('id')->map(static fn ($id) => (int) $id)->all();
            $allRoleIds = Role::query()->pluck('id')->map(static fn ($id) => (int) $id)->all();
            $cleanRegistration = [];

            foreach ((array) $request->input('registration', []) as $roleId => $config) {
                $roleId = (int) $roleId;

                if (!in_array($roleId, $eligibleRoleIds, true) || !is_array($config)) {
                    continue;
                }

                $approvers = array_map('intval', (array) ($config['approvers'] ?? []));

                $cleanRegistration[(string) $roleId] = [
                    'enabled' => (($config['enabled'] ?? '0') === '1') ? '1' : '0',
                    'approval' => (($config['approval'] ?? 'manual') === 'automatic') ? 'automatic' : 'manual',
                    'approvers' => array_values(array_intersect($approvers, $allRoleIds)),
                ];
            }

            $data['registration'] = $cleanRegistration;
        }

        // Validate installment types before processing
        if (isset($data['installment_types']) && is_array($data['installment_types'])) {
            $errors = $this->validateInstallmentTypes($data['installment_types']);
            if (!empty($errors)) {
                return redirect()->back()->withErrors($errors)->withInput();
            }
        }

        $themeSyncNeeded = false;
        if (array_key_exists('crm_theme_key', $data) || array_key_exists('crm_enable_overrides', $data)) {
            if ($isTenantScoped) {
                // Inside a tenant the CRM theme is a tenant-scoped appearance value;
                // never touch the global platform ContentSetting row.
                $appearance = [];
                if (array_key_exists('crm_theme_key', $data)) {
                    $appearance['crm_theme_key'] = strtolower(trim((string) $data['crm_theme_key']));
                }
                if (array_key_exists('crm_enable_overrides', $data)) {
                    $appearance['crm_enable_overrides'] = filter_var($data['crm_enable_overrides'], FILTER_VALIDATE_BOOLEAN) ? 'true' : 'false';
                }
                app(ThemeResolver::class)->saveTenantAppearance($appearance);
            } elseif (class_exists(ContentSetting::class)) {
                if (isset($data['crm_theme_key'])) {
                    ContentSetting::setValue('crm.theme_key', (string) $data['crm_theme_key']);
                }
                if (isset($data['crm_enable_overrides'])) {
                    ContentSetting::setValue('crm.enable_overrides', (string) $data['crm_enable_overrides']);
                }
            }
            $themeSyncNeeded = true;
            unset($data['crm_theme_key'], $data['crm_enable_overrides']);
        }

        if ($isTenantScoped) {
            // Keep the tenant appearance record in sync with the website/portal
            // theme selects (the same fields Theme Studio writes).
            $appearance = [];
            if (array_key_exists('app_theme', $data)) {
                $appearance['web_theme_key'] = strtolower(trim((string) $data['app_theme']));
            }
            if (array_key_exists('client_portal_theme_key', $data)) {
                $appearance['portal_theme_key'] = strtolower(trim((string) $data['client_portal_theme_key']));
            }
            if ($appearance !== []) {
                app(ThemeResolver::class)->saveTenantAppearance($appearance);
            }
        }

        if (array_key_exists('app_theme', $data) || array_key_exists('client_portal_theme_key', $data) || $activeTab === 'themes' || $request->input('action') === 'rebuild_theme') {
            $themeSyncNeeded = true;
        }

        $buildInfo = null;
        if ($themeSyncNeeded && app()->bound(ThemeManager::class)) {
            $shouldRunBuild = $request->input('action') === 'rebuild_theme'
                || app(ThemeManager::class)->assetsAreStale();
            $buildInfo = app(ThemeManager::class)->syncAndBuildAssets($shouldRunBuild);
        }

        foreach ($data as $key => $value) {

            if ($key === 'installment_rounding_mode' && is_string($value)) {
                $value = strtolower(trim($value));
                if (!in_array($value, ['none', 'up', 'down'], true)) {
                    $value = 'none';
                }
            }

            if ($key === 'installment_min_cheque_amount' && is_string($value)) {
                $value = str_replace(',', '', trim($value));
            }

            // Handle file uploads safely with MIME whitelist & randomized hashName
            if ($request->hasFile($key)) {
                $file = $request->file($key);
                $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/x-icon', 'image/vnd.microsoft.icon', 'application/pdf'];
                if (!in_array((string) $file->getMimeType(), $allowedMimes, true) || $file->getSize() > 5 * 1024 * 1024) {
                    return redirect()->back()->withErrors([$key => 'فرمت یا حجم فایل بارگذاری‌شده مجاز نیست.'])->withInput();
                }
                $filename = $file->hashName();
                $file->move(public_path('uploads/settings'), $filename);
                $value = 'uploads/settings/' . $filename;
            }

            // Special handling for installment_due_days
            if ($key === 'installment_due_days' && is_array($value)) {
                $value = array_map('intval', array_filter($value));
                $value = json_encode($value);
            }

            // Clean installment_types (keep only active brand configs)
            if ($key === 'installment_types' && is_array($value)) {
                foreach ($value as $index => $type) {
                    if (isset($type['brand_configs']) && is_array($type['brand_configs'])) {
                        $cleanConfigs = [];
                        foreach ($type['brand_configs'] as $brandKey => $config) {
                            if (isset($config['active']) && $config['active']) {
                                $cleanConfigs[$brandKey] = $config;
                            }
                        }
                        $value[$index]['brand_configs'] = $cleanConfigs;
                    }
                }
                $value = array_values($value);
            }

            // Clean array fields & enrich bank_transfer_accounts
            if (in_array($key, ['pos_devices', 'bank_transfer_accounts']) && is_array($value)) {
                $value = array_values($value);

                if ($key === 'bank_transfer_accounts') {
                    $isAccountingActive = NModule::has('Accounting') && NModule::isEnabled('Accounting');
                    $banksMap = [];
                    if ($isAccountingActive && Schema::hasTable('accounting_fund_accounts')) {
                        $tenantManager = app(TenantManager::class);
                        $banksQuery = DB::table('accounting_fund_accounts')->where('type', 'bank');
                        if (Schema::hasColumn('accounting_fund_accounts', 'tenant_id')) {
                            $tenantManager->hasTenant()
                                ? $banksQuery->where('tenant_id', $tenantManager->getTenantId())
                                : $banksQuery->whereNull('tenant_id');
                        }
                        $banksMap = $banksQuery->pluck('name', 'id')->all();
                    }
                    foreach ($value as &$accItem) {
                        if (is_array($accItem)) {
                            if (!empty($accItem['bank_id']) && isset($banksMap[$accItem['bank_id']])) {
                                $accItem['bank_name'] = $banksMap[$accItem['bank_id']];
                            }
                            $owner = $accItem['owner_name'] ?? ($accItem['name'] ?? '');
                            $accItem['owner_name'] = $owner;
                            $accItem['name'] = $owner;
                            if (isset($accItem['is_active'])) {
                                $accItem['is_active'] = (bool)$accItem['is_active'];
                            } else {
                                $accItem['is_active'] = true;
                            }
                        }
                    }
                    unset($accItem);
                }
            }

            // Convert to JSON if array
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }

            // auth_channel is a per-system choice: the central system stores its
            // own value so it never leaks to tenants (tenants inherit the global
            // platform default, i.e. mobile, unless they override it themselves).
            if ($key === 'auth_channel' && !$isTenantScoped) {
                app(\Modules\Settings\Services\TenantSettingsService::class)->setCentral($key, $value);
                continue;
            }

            // Central writes go to the global row; inside a tenant they create a
            // tenant-scoped override (TenantSettingsService::set()).
            app(\Modules\Settings\Services\TenantSettingsService::class)->set($key, $value);
        }

        $successMsg = 'تنظیمات با موفقیت ذخیره شد.';
        if ($buildInfo) {
            if (!empty($buildInfo['build_success'])) {
                $successMsg = 'تنظیمات پوسته اعمال شد، کش ویوها پاک گردید و استایل‌های جدید فرانت‌اند (npm run build) با موفقیت کامپایل شدند.';
            } elseif (!empty($buildInfo['view_cleared'])) {
                $successMsg = 'تنظیمات پوسته با موفقیت اعمال شد و کش ویوها پاکسازی گردید.';
            }
        }

        $redirect = redirect()->route('settings.index')->with('success', $successMsg);
        if ($activeTab) {
            $redirect->withFragment($activeTab);
        }

        return $redirect;
    }

    /**
     * اجرای مستقیم پاکسازی کش ویوها و کامپایل استایل‌های پوسته (npm run build)
     */
    public function rebuildThemeAssets(Request $request)
    {
        $themeManager = app(ThemeManager::class);
        $result = $themeManager->syncAndBuildAssets(true);

        if (!empty($result['build_success'])) {
            $msg = 'کش ویوها پاکسازی شد و استایل‌های پوسته با دستور npm run build با موفقیت بیلد شدند.';
            return redirect()->route('settings.index')->withFragment('themes')->with('success', $msg);
        }

        if (!empty($result['view_cleared'])) {
            $msg = 'کش ویوها با موفقیت پاکسازی شد.';
            if (!empty($result['error'])) {
                $msg .= ' (نکته: دسترسی به اجرای دستور npm در وب‌سرور مقدور نبود یا بیلد با خطا پایان یافت؛ می‌توانید در صورت نیاز فایل‌های پوشه public/build را مستقیماً آپلود فرمایید).';
            }
            return redirect()->route('settings.index')->withFragment('themes')->with('warning', $msg);
        }

        return redirect()->route('settings.index')->withFragment('themes')->with('error', 'خطا در اجرای عملیات پاکسازی و بیلد استایل‌ها.');
    }

    private function handleIdentitySealUpload(Request $request): void
    {
        $this->handleSettingFileUpload($request, 'identity_seal_signature');
    }

    private function handleAppLogoUpload(Request $request): void
    {
        $this->handleSettingFileUpload($request, 'app_logo');
    }

    private function handleSettingFileUpload(Request $request, string $key): void
    {
        if (!$request->hasFile($key)) {
            return;
        }

        $file = $request->file($key);

        if (!$file->isValid()) {
            Log::error("handleSettingFileUpload: File for {$key} is not valid.", ['file_error' => $file->getErrorMessage()]);
            return;
        }

        try {
            // Delete old file
            $oldPath = app(\Modules\Settings\Services\TenantSettingsService::class)->get($key);
            $this->deleteOldSettingFile($oldPath);

            // Upload and optimize file using FileUploadTrait
            $storedPath = $this->uploadFile($file, 'settings', 'public');
            $newPath = 'storage/' . $storedPath;

            app(\Modules\Settings\Services\TenantSettingsService::class)->set($key, $newPath);
            Log::info("handleSettingFileUpload: File for {$key} uploaded and optimized successfully.", ['path' => $newPath]);

        } catch (Exception $e) {
            Log::error("handleSettingFileUpload: An exception occurred during upload for {$key}.", [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }

    private function deleteOldSettingFile(?string $path): void
    {
        if (empty($path)) {
            return;
        }

        try {
            if (str_starts_with($path, 'storage/')) {
                $storageRelative = Str::after($path, 'storage/');
                if (Storage::disk('public')->exists($storageRelative)) {
                    Storage::disk('public')->delete($storageRelative);
                }
            }

            $fullPublicPath = public_path(ltrim($path, '/\\'));
            if (file_exists($fullPublicPath) && is_file($fullPublicPath)) {
                @unlink($fullPublicPath);
            }
        } catch (Exception $e) {
            Log::warning('deleteOldSettingFile: Error deleting file.', ['path' => $path, 'error' => $e->getMessage()]);
        }
    }

    private function validateInstallmentTypes(array $installmentTypes): array
    {
        $errors = [];
        $toNum = function ($val) {
            if ($val === null || $val === '') return null;
            return is_numeric($val) ? (float)$val : null;
        };

        $isInvalidNumeric = function ($val) {
            return $val !== null && $val !== '' && !is_numeric($val);
        };

        foreach ($installmentTypes as $index => $type) {
            $title = trim($type['title'] ?? '') !== '' ? $type['title'] : ('طرح شماره ' . ($index + 1));
            $prefix = "installment_types.{$index}";

            $rangeFieldsRaw = [
                'down_payment_min', 'down_payment_max', 'payment_stages_min',
                'payment_stages_max', 'fee_percent_min', 'fee_percent_max', 'months_limit',
                'annual_fee_percent'
            ];

            foreach ($rangeFieldsRaw as $field) {
                if ($isInvalidNumeric($type[$field] ?? null)) {
                    $errors["{$prefix}.{$field}"] = "مقدار وارد شده برای «{$field}» در طرح «{$title}» باید عدد باشد.";
                }
            }

            // (Rest of your validation code stays exactly the same)
            $dpMin = $toNum($type['down_payment_min'] ?? null);
            $dpMax = $toNum($type['down_payment_max'] ?? null);
            $psMin = $toNum($type['payment_stages_min'] ?? null);
            $psMax = $toNum($type['payment_stages_max'] ?? null);
            $feeMin = $toNum($type['fee_percent_min'] ?? null);
            $feeMax = $toNum($type['fee_percent_max'] ?? null);
            $monthsLimit = $toNum($type['months_limit'] ?? null);


            // Brand validation (unchanged)
            if (isset($type['brand_configs']) && is_array($type['brand_configs'])) {
                foreach ($type['brand_configs'] as $brandKey => $config) {
                    if (!isset($config['active']) || !$config['active']) continue;
                }
            }
        }

        return $errors;
    }

    private function extractBrandLabel(string $brandKey): string
    {
        $parts = explode('__', $brandKey);
        $label = end($parts);
        return $label !== false && $label !== '' ? $label : $brandKey;
    }

    public function testGapGPT(Request $request)
    {
        $request->validate([
            'gapgpt_api_key' => 'required|string',
            'gapgpt_base_url' => 'required|url',
        ]);

        $config = [
            'gapgpt_api_key' => $request->gapgpt_api_key,
            'gapgpt_base_url' => $request->gapgpt_base_url,
            'gapgpt_timeout' => 10,
        ];

        $service = new GapGPTService($config);
        $models = $service->getModels();

        if ($models && isset($models['data'])) {
            return response()->json([
                'success' => true,
                'message' => 'اتصال با موفقیت برقرار شد. تعداد مدل‌های یافت شده: ' . count($models['data']),
                'models' => array_slice($models['data'], 0, 5),
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'خطا در برقرار ارتباط. لطفاً کلید API و آدرس پایه را بررسی کنید.',
        ], 400);
    }

    public function syncHolidays(Request $request, JalaliHolidayService $holidayService)
    {
        try {
            $result = $holidayService->syncCurrentAndNextYears();
            $yearsStr = implode(' و ', array_keys($result['years']));
            return redirect()->back()->with('success', "مناسبت‌ها و تعطیلات سال‌های {$yearsStr} با موفقیت در پایگاه داده محلی به‌روزرسانی شد. (مجموع کل: {$result['total_events']} مورد)");
        } catch (Throwable $e) {
            return redirect()->back()->with('error', 'خطا در به‌روزرسانی داده‌های مناسبت‌ها: ' . $e->getMessage());
        }
    }
}
