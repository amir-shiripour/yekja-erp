<?php

namespace Modules\Clients\App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Modules\Clients\App\Services\ClientFormService;
use Modules\Clients\App\Services\ClientPortalConfigService;
use Modules\Clients\Entities\ClientSetting;

class ClientProfileController extends Controller
{
    protected $clientFormService;

    public function __construct(ClientFormService $clientFormService)
    {
        $this->clientFormService = $clientFormService;
    }

    /**
     * Display the client's profile editing form.
     */
    public function show(ClientPortalConfigService $portalConfig)
    {
        $client = auth('client')->user();
        $formFields = $this->clientFormService->getFormFields();

        // 1. منطق استراتژی نام کاربری برای قفل کردن فیلدها
        $usernameStrategy = ClientSetting::getValue('username.strategy') ?? ClientSetting::getValue('username_strategy', 'email_local');

        $lockedFields = [];
        if ($usernameStrategy === 'email' || $usernameStrategy === 'email_local') {
            $lockedFields[] = 'email';
        } elseif ($usernameStrategy === 'mobile') {
            $lockedFields[] = 'phone';
        } elseif ($usernameStrategy === 'national_code') {
            $lockedFields[] = 'national_code';
        }

        // 2. منطق بررسی اینکه آیا شماره تماس به صورت موقت قابل ویرایش است (نیاز به OTP دارد)
        $authMode = ClientSetting::getValue('auth.mode', 'password');
        $smsModuleAvailable = class_exists(\Modules\Sms\Entities\SmsOtp::class)
            && \Illuminate\Support\Facades\Schema::hasTable('sms_otps');

        if (in_array($authMode, ['otp', 'both']) && $smsModuleAvailable && !in_array('phone', $lockedFields)) {
            $lockedFields[] = 'phone';
            $phoneRequiresOtp = true;
        } else {
            $phoneRequiresOtp = false;
        }

        // 3. گروه‌بندی فیلدها برای نمایش در تب‌ها
        $groupedFields = [];
        $unauthFields = [];

        foreach ($formFields as $field) {
            // حذف فیلدهای وضعیت و رمز عبور از فرم پروفایل عمومی
            if (in_array($field['id'], ['password', 'status_id'])) continue;

            // اگر فیلدی از نوع status هست هم نادیده بگیر
            if (($field['type'] ?? '') === 'status') continue;

            // بررسی تنظیم نمایش در پروفایل پورتال کلاینت (show_in_profile)
            $showInProfile = array_key_exists('show_in_profile', $field)
                ? (bool)$field['show_in_profile']
                : !in_array($field['id'], ['notes', 'booking_waitlist'], true);

            if (!$showInProfile) {
                continue;
            }

            // بررسی احراز هویت کاربری (client_auth)
            $isClientAuth = $field['client_auth'] ?? false;

            if (!$isClientAuth) {
                // اگر فیلد دارای تیک احراز هویت نیست، قفل می‌شود و الزامی بودن آن برداشته می‌شود
                $lockedFields[] = $field['id'];
                $unauthFields[] = $field['id'];
                $field['required'] = false;
            }

            $groupName = !empty($field['group']) ? $field['group'] : 'اطلاعات کاربری';
            if (!isset($groupedFields[$groupName])) {
                $groupedFields[$groupName] = [];
            }
            $groupedFields[$groupName][] = $field;
        }

        $access              = $portalConfig->access();
        $allowProfileEdit    = $access['allow_profile_edit'];
        $allowPasswordChange = $access['allow_password_change'];

        return view('clients::portal.profile.edit', compact('client', 'groupedFields', 'lockedFields', 'unauthFields', 'phoneRequiresOtp', 'allowProfileEdit', 'allowPasswordChange'));
    }

    /**
     * Update the client's profile information.
     */
    public function update(Request $request, ClientPortalConfigService $portalConfig)
    {
        $access              = $portalConfig->access();
        $allowProfileEdit    = $access['allow_profile_edit'];
        $allowPasswordChange = $access['allow_password_change'];

        if (!$allowProfileEdit) {
            return redirect()->route('client.profile.show')
                ->with('error', 'ویرایش اطلاعات پروفایل توسط مدیریت غیرفعال شده است.');
        }

        $client = auth('client')->user();

        // 1. بررسی استراتژی نام کاربری و قفل بودن فیلدها
        $usernameStrategy = ClientSetting::getValue('username.strategy') ?? ClientSetting::getValue('username_strategy', 'email_local');
        $lockedFields = [];
        if ($usernameStrategy === 'email' || $usernameStrategy === 'email_local') {
            $lockedFields[] = 'email';
        } elseif ($usernameStrategy === 'mobile') {
            $lockedFields[] = 'phone';
        } elseif ($usernameStrategy === 'national_code') {
            $lockedFields[] = 'national_code';
        }

        $authMode = ClientSetting::getValue('auth.mode', 'password');
        $smsModuleAvailable = class_exists(\Modules\Sms\Entities\SmsOtp::class)
            && \Illuminate\Support\Facades\Schema::hasTable('sms_otps');
        if (in_array($authMode, ['otp', 'both']) && $smsModuleAvailable && !in_array('phone', $lockedFields)) {
            $lockedFields[] = 'phone';
        }

        // Get validation rules
        $rules = $this->clientFormService->getValidationRules(true, $client->id);

        // فیلتر کردن فیلدهای قفل شده به دلیل عدم دسترسی client_auth یا تنظیم show_in_profile
        $formFields = $this->clientFormService->getFormFields();
        $hiddenProfileFields = [];
        foreach ($formFields as $field) {
            $showInProfile = array_key_exists('show_in_profile', $field)
                ? (bool)$field['show_in_profile']
                : !in_array($field['id'], ['notes', 'booking_waitlist', 'status_id', 'password'], true);

            // The password is never a generic profile field: it is handled by
            // the dedicated security section below, so it must not be stripped
            // just because it is hidden from the generic field list.
            if (!$showInProfile && $field['id'] !== 'password') {
                $hiddenProfileFields[] = $field['id'];
            }

            $isClientAuth = $field['client_auth'] ?? false;
            if (!$isClientAuth && !in_array($field['id'], $lockedFields)) {
                $lockedFields[] = $field['id'];
            }
        }

        // حذف رول‌های فیلدهای قفل شده و فیلدهایی که نباید توسط کاربر تغییر کنند
        $ignoredFields = array_unique(array_merge($lockedFields, $hiddenProfileFields, ['status_id', 'notes', 'booking_waitlist']));
        foreach ($ignoredFields as $ignoredField) {
            if (isset($rules[$ignoredField])) {
                unset($rules[$ignoredField]);
            }
        }

        $customRules = [
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        // Accounts created with a generated password (OTP sign-up, admin
        // provisioning) never knew their password, so they set the first one
        // without proving the generated value. Everyone else confirms it.
        if (! $client->password_generated) {
            $customRules['current_password'] = ['nullable', 'required_with:password', function ($attribute, $value, $fail) use ($client) {
                if (!Hash::check($value, $client->password)) {
                    $fail('رمز عبور فعلی صحیح نیست.');
                }
            }];
        }

        foreach ($customRules as $field => $fieldRules) {
            if (isset($rules[$field])) {
                $rules[$field] = array_merge((array)$rules[$field], (array)$fieldRules);
            } else {
                $rules[$field] = $fieldRules;
            }
        }

        $validatedData = $request->validate($rules);

        // جلوگیری از تغییر فیلدهای قفل شده و غیر مجاز
        foreach ($ignoredFields as $ignoredField) {
            if (array_key_exists($ignoredField, $validatedData)) {
                unset($validatedData[$ignoredField]);
            }
        }

        if (!$allowPasswordChange || empty($validatedData['password'])) {
            unset($validatedData['password']);
            unset($validatedData['password_confirmation']);
        } else {
            $validatedData['password'] = Hash::make($validatedData['password']);
            $client->password_generated = false;
        }
        unset($validatedData['current_password']);

        // Handle meta fields vs normal columns
        $clientColumns = \Illuminate\Support\Facades\Schema::getColumnListing('clients');
        $metaData = $client->meta ?? [];

        foreach ($validatedData as $key => $value) {
            // مقادیر آرایه‌ای مثل select multiple باید json شوند تا در دیتابیس به صورت رشته ذخیره شوند.
            if (is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
            }

            if ($key === 'password') {
                $client->password = $value;
            } elseif (in_array($key, $clientColumns)) {
                $client->{$key} = $value;
            } else {
                $metaData[$key] = $value;
            }
        }

        $client->meta = $metaData;
        $client->save();

        // Save new dynamic select options globally if configured
        $this->clientFormService->saveNewOptionsFromPayload($metaData);

        return redirect()->route('client.profile.show')->with('success', 'اطلاعات پروفایل با موفقیت به‌روزرسانی شد.');
    }
}
