<?php

/**
 * Idempotent fixture for the sub-account KYC contract signing flow.
 *
 * - Creates (or resets) a reseller sub-account + tenant that does NOT own the
 *   optional ContractForge module (same situation as real KYC-only tenants).
 * - Creates a dedicated KYC contract template and attaches it to tier 3.
 * - Configures the tenant signing settings so checkbox + hand signature + OTP
 *   are all enabled and required.
 * - Switches the local SMS driver to the Null driver so OTP codes can be
 *   verified end-to-end without an external SMS provider.
 *
 * Prints a JSON payload consumed by the Playwright spec.
 */

require __DIR__ . '/../../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractSetting;
use Modules\ContractForge\App\Models\ContractSignatureLog;
use Modules\ContractForge\App\Models\ContractSignatureOtp;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerKycTier;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Modules\ResellerHub\App\Services\TenantProvisioningService;
use Modules\Sms\Entities\SmsGatewaySetting;

$reseller = Reseller::query()->findOrFail(2);

$subdomain = 'kyc-sign-e2e';
$mobile = '09125550199';
$email = $mobile . '@sub.crm';
$name = 'زیرمجموعه تست قرارداد';
$password = 'E2ePass!2345';

// 1) Local test SMS driver: NullDriver marks the OTP SMS as sent and stores
//    the message body (with the code) in sms_messages.
//    NOTE: sms_gateway_settings is tenant-scoped by TenantScope, so the row
//    must belong to the test tenant (a global tenant_id = null row is ignored
//    inside a tenant context). It is written right after the tenant exists.
$enableNullSmsForTenant = static function (int $tenantId): void {
    // Remove any legacy global null-driver row so the test proves the
    // tenant-scoped gateway row is picked up first.
    SmsGatewaySetting::withoutGlobalScopes()
        ->whereNull('tenant_id')
        ->whereNull('user_id')
        ->where('driver', 'null')
        ->delete();

    SmsGatewaySetting::withoutGlobalScopes()->updateOrCreate(
        ['tenant_id' => $tenantId, 'user_id' => null],
        ['driver' => 'null', 'sender' => null, 'config' => ['debug' => true]]
    );
};

// 2) Sub-account (reseller 2 owns the KYC tiers used by the okokok tenant).
$subAccount = ResellerSubAccount::withTrashed()
    ->where('reseller_id', $reseller->id)
    ->where('mobile', $mobile)
    ->first();

if (! $subAccount) {
    $subAccount = ResellerSubAccount::create([
        'reseller_id' => $reseller->id,
        'name' => $name,
        'email' => $email,
        'mobile' => $mobile,
        'company_name' => $name,
        'password' => Hash::make($password),
        'status' => ResellerSubAccount::STATUS_ACTIVE,
        'settings' => ['auto_generated' => true],
    ]);
} else {
    if (method_exists($subAccount, 'trashed') && $subAccount->trashed()) {
        $subAccount->restore();
    }
    $subAccount->update([
        'name' => $name,
        'email' => $email,
        'company_name' => $name,
        'status' => ResellerSubAccount::STATUS_ACTIVE,
        'password' => Hash::make($password),
    ]);
}

// 3) Tenant provisioned under package 4 (booking/clients only, no contractforge)
//    to reproduce the real KYC-only tenant module boundary.
$tenant = Tenant::withTrashed()->where('subdomain', $subdomain)->first();

if (! $tenant) {
    $tenant = app(TenantProvisioningService::class)->provision($reseller, [
        'name' => $name,
        'subdomain' => $subdomain,
        'package_id' => 4,
        'sub_account_id' => $subAccount->id,
        'admin_name' => $name,
        'admin_email' => $email,
        'admin_mobile' => $mobile,
        'password' => $password,
        'status' => Tenant::STATUS_ACTIVE,
        'modules' => ['booking', 'clients'],
        'modules_active' => true,
        'expires_in_months' => 2,
    ]);
} else {
    if (method_exists($tenant, 'trashed') && $tenant->trashed()) {
        $tenant->restore();
    }
    $tenant->update([
        'reseller_id' => $reseller->id,
        'package_id' => 4,
        'sub_account_id' => $subAccount->id,
        'name' => $name,
        'status' => Tenant::STATUS_ACTIVE,
    ]);
    $subAccount->update(['tenant_id' => $tenant->id]);
}

$tenant = Tenant::query()->findOrFail($tenant->id);

// Tenant-scoped Null SMS driver so OTP dispatch succeeds locally.
$enableNullSmsForTenant((int) $tenant->id);

$user = User::withoutGlobalScopes()
    ->where('tenant_id', $tenant->id)
    ->where('email', $email)
    ->first();

if (! $user) {
    $user = User::create([
        'name' => $name,
        'email' => $email,
        'mobile' => $mobile,
        'password' => Hash::make($password),
        'tenant_id' => $tenant->id,
    ]);
} else {
    $user->forceFill([
        'name' => $name,
        'mobile' => $mobile,
        'password' => Hash::make($password),
    ])->save();
}

if (! $user->hasRole('admin')) {
    $user->assignRole('admin');
}

$subAccount->update(['tenant_id' => $tenant->id, 'user_id' => $user->id]);

// 4) Reset previous KYC/contract state for this tenant (repeatable runs).
$oldContractIds = Contract::withoutGlobalScopes()
    ->where('tenant_id', $tenant->id)
    ->pluck('id')
    ->all();

if ($oldContractIds !== []) {
    ContractSignatureLog::query()->whereIn('contract_id', $oldContractIds)->delete();
    ContractSignatureOtp::query()->whereIn('contract_id', $oldContractIds)->delete();
    Contract::withoutGlobalScopes()->whereIn('id', $oldContractIds)->delete();
}

DB::table('reseller_kyc_submissions')->where('tenant_id', $tenant->id)->delete();
DB::table('user_custom_values')->where('tenant_id', $tenant->id)->delete();

// Start the tenant right before the contract stage (tiers 1 & 2 approved).
$tenant->forceFill([
    'kyc_level' => 2,
    'kyc_verified_at' => now(),
])->save();

// 5) Dedicated KYC contract template (platform-wide, visible to every tenant).
$blocks = [
    [
        'type' => 'header',
        'align' => 'center',
        'title' => 'قرارداد احراز هویت زیرمجموعه',
        'subtitle' => 'شماره قرارداد: {contract_number} | تاریخ تنظیم: {today_jalali}',
        'show_border' => true,
    ],
    [
        'type' => 'heading',
        'align' => 'right',
        'level' => 'h2',
        'title' => 'طرفین قرارداد',
        'show_border' => true,
    ],
    [
        'type' => 'text',
        'align' => 'right',
        'content' => "نام زیرمجموعه: {sub_account_name}\nایمیل: {sub_account_email}\nموبایل: {sub_account_mobile}\nتاریخ تنظیم: {today_jalali}",
    ],
    [
        'type' => 'heading',
        'align' => 'right',
        'level' => 'h3',
        'title' => 'ماده ۱ — موضوع قرارداد',
        'show_border' => true,
    ],
    [
        'type' => 'text',
        'align' => 'justify',
        'content' => 'این قرارداد به منظور احراز هویت زیرمجموعه و تکمیل مراحل سطح ۳ احراز هویت سامانه منعقد می‌شود. زیرمجموعه تأیید می‌کند که اطلاعات هویتی و مدارک ارائه‌شده در مراحل پیشین صحیح و متعلق به خود اوست.',
    ],
    [
        'type' => 'heading',
        'align' => 'right',
        'level' => 'h3',
        'title' => 'ماده ۲ — روش‌های تأیید و امضای الکترونیکی',
        'show_border' => true,
    ],
    [
        'type' => 'text',
        'align' => 'justify',
        'content' => "امضای این قرارداد از طریق سه روش زیر انجام می‌شود و هر سه مرحله الزامی است:\n۱) تأیید مطالعه مفاد قرارداد با فعال‌سازی چک‌باکس پذیرش شرایط؛\n۲) ثبت امضای دستی دیجیتال داخل کادر مشخص‌شده؛\n۳) تأیید هویت از طریق کد یک‌بارمصرف پیامکی (OTP) ارسال‌شده به شماره موبایل ثبت‌شده در پروفایل.",
    ],
    [
        'type' => 'heading',
        'align' => 'right',
        'level' => 'h3',
        'title' => 'ماده ۳ — تعهدات زیرمجموعه',
        'show_border' => true,
    ],
    [
        'type' => 'text',
        'align' => 'justify',
        'content' => 'زیرمجموعه متعهد می‌شود اطلاعات حساب کاربری خود را در اختیار اشخاص ثالث قرار ندهد و در صورت تغییر اطلاعات هویتی یا شماره تماس، موضوع را بلافاصله به نمایندگی اطلاع دهد.',
    ],
    [
        'type' => 'heading',
        'align' => 'right',
        'level' => 'h3',
        'title' => 'ماده ۴ — اعتبار امضای الکترونیکی',
        'show_border' => true,
    ],
    [
        'type' => 'text',
        'align' => 'justify',
        'content' => 'امضای الکترونیکی ثبت‌شده در این سامانه همراه با مهر زمانی، هش سند و گزارش مراحل تأیید معتبر است و طرفین از حق اعتراض به اعتبار آن صرف‌نظر می‌کنند.',
    ],
    [
        'type' => 'footer',
        'align' => 'center',
        'content' => "نام و نام خانوادگی: {sub_account_name}\nتاریخ امضا: {today_jalali}\nامضای کاربر: ........................................",
    ],
];

$signingConfig = [
    'steps_order' => ['checkbox', 'hand_signature', 'otp'],
    'checkbox_enabled' => true,
    'checkbox_required' => true,
    'checkbox_text' => 'کلیه مفاد قرارداد احراز هویت زیرمجموعه را مطالعه کرده و با تأیید آن موافقم.',
    'require_scroll' => false,
    'hand_enabled' => true,
    'hand_required' => true,
    'hand_embed_in_pdf' => true,
    'otp_enabled' => true,
    'otp_required' => true,
    'otp_pattern_id' => '',
    'otp_message_template' => 'کد تأیید امضای قرارداد {contract_number}: {code}',
    'otp_length' => 5,
    'otp_ttl' => 5,
    'otp_cooldown' => 60,
    'otp_max_resends' => 5,
    'otp_max_attempts' => 5,
];

$template = ContractTemplate::withoutGlobalScopes()
    ->where('name', 'قرارداد احراز هویت زیرمجموعه')
    ->where('purpose', 'kyc')
    ->whereNull('tenant_id')
    ->whereNull('reseller_id')
    ->first();

if (! $template) {
    $template = ContractTemplate::withoutGlobalScopes()->create([
        'name' => 'قرارداد احراز هویت زیرمجموعه',
        'purpose' => 'kyc',
        'entity_type' => 'sub_account',
        'tenant_id' => null,
        'reseller_id' => null,
        'blocks' => $blocks,
        'body' => '<div class="contract-container"><h2>قرارداد احراز هویت زیرمجموعه</h2><p>کاربر: {sub_account_name} — تاریخ: {today_jalali}</p></div>',
        'signing_config' => $signingConfig,
        'is_active' => true,
        'created_by' => 1,
    ]);
} else {
    $template->update([
        'entity_type' => 'sub_account',
        'blocks' => $blocks,
        'body' => '<div class="contract-container"><h2>قرارداد احراز هویت زیرمجموعه</h2><p>کاربر: {sub_account_name} — تاریخ: {today_jalali}</p></div>',
        'signing_config' => $signingConfig,
        'is_active' => true,
    ]);
}

// 6) Attach the template to reseller 2's tier 3 (contract-only stage).
DB::table('reseller_kyc_tiers')
    ->where('reseller_id', $reseller->id)
    ->where('level', 3)
    ->update([
        'required_contract_template_id' => $template->id,
        'requires_manual_review' => 1,
        'is_active' => 1,
        'updated_at' => now(),
    ]);

// 7) Tenant defaults intentionally stay at the platform default (checkbox only).
//    The multi-step requirement for this KYC contract comes exclusively from the
//    template-level signing_config above — this proves per-template configuration.
$tenantManager = app(TenantManager::class);
$tenantManager->setTenant($tenant);

DB::table('contract_settings')->where('tenant_id', $tenant->id)->delete();

$tenantManager->setTenant(null);

echo json_encode([
    'tenant_id' => (int) $tenant->id,
    'sub_account_id' => (int) $subAccount->id,
    'user_id' => (int) $user->id,
    'subdomain' => $subdomain,
    'email' => $email,
    'mobile' => $mobile,
    'password' => $password,
    'template_id' => (int) $template->id,
    'tier' => 3,
], JSON_UNESCAPED_UNICODE);
