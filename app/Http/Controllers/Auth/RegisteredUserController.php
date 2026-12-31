<?php

namespace App\Http\Controllers\Auth;

use App\Auth\AuthMethod;
use App\Auth\PostAuthRedirector;
use App\Auth\RegistrationSettings;
use App\Auth\SignupService;
use App\Http\Controllers\Controller;
use App\Models\CustomUserField;
use App\Models\RegistrationRequest;
use App\Models\User;
use App\Support\MobileNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Modules\Settings\Entities\Setting;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    private function registrationSettings(): RegistrationSettings
    {
        return app(RegistrationSettings::class);
    }

    private function getRegistrationSettings(): array
    {
        return $this->registrationSettings()->all();
    }

    /**
     * Display the registration view.
     */
    public function create(Request $request)
    {
        // E-mail sign-up only exists when e-mail is an allowed channel.
        if (!AuthMethod::allowsEmailLogin()) {
            abort(404, 'ثبت‌نام با ایمیل در حال حاضر غیرفعال است.');
        }

        $roles = $this->registrationSettings()->enabledPublicRoles();

        if ($roles->isEmpty()) {
            abort(404, 'در حال حاضر ثبت‌نام در سامانه غیرفعال می‌باشد.');
        }

        // اگر نقشی در URL مشخص شده باشد و ثبت‌نام برای آن فعال باشد
        $selectedRole = null;
        if ($request->has('role') && $roles->contains('name', $request->role)) {
            $selectedRole = $roles->firstWhere('name', $request->role);
        } elseif ($roles->count() == 1) {
            $selectedRole = $roles->first();
        }

        $customFields = collect();
        if ($selectedRole) {
            $customFields = CustomUserField::where('role_name', $selectedRole->name)->get();
        }

        return view('auth.register', compact('roles', 'selectedRole', 'customFields'));
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request)
    {
        if (!AuthMethod::allowsEmailLogin()) {
            abort(404, 'ثبت‌نام با ایمیل در حال حاضر غیرفعال است.');
        }

        $rawMobile = trim((string) $request->input('mobile', ''));
        $normalizedMobile = MobileNumber::normalize($rawMobile);

        $request->merge([
            'email' => $request->filled('email') ? Str::lower(trim((string) $request->email)) : null,
            'mobile' => $rawMobile === '' ? null : ($normalizedMobile !== '' ? $normalizedMobile : $rawMobile),
        ]);

        $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'lowercase', 'email', 'max:255',
                'unique:' . User::class,
                // ولیدیشن کاستوم: اگر درخواست فعالی دارد اخطار بده
                function ($attribute, $value, $fail) {
                    $exists = RegistrationRequest::where('email', $value)->where('status', 'pending')->exists();
                    if ($exists) {
                        $fail('شما قبلاً با این ایمیل یک درخواست ثبت‌نام ارسال کرده‌اید که در انتظار بررسی است.');
                    }
                }
            ],
            'mobile' => [
                'nullable', 'string', 'max:20',
                function ($attribute, $value, $fail) {
                    if ($value !== null && $value !== '' && !MobileNumber::isMobile((string) $value)) {
                        $fail('شماره موبایل معتبر نیست.');
                    }
                },
                'unique:' . User::class,
                // ولیدیشن کاستوم: بررسی تکراری بودن موبایل در درخواست‌های در انتظار بررسی
                function ($attribute, $value, $fail) {
                    if (!empty($value)) {
                        $exists = RegistrationRequest::where('mobile', $value)->where('status', 'pending')->exists();
                        if ($exists) {
                            $fail('شما قبلاً با این شماره موبایل یک درخواست ثبت‌نام ارسال کرده‌اید که در انتظار بررسی است.');
                        }
                    }
                }
            ],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            // ترجمه خطاهای متداول مستقیما در کنترلر برای جلوگیری از مشکل زبان سیستم
            'role.required' => 'انتخاب نقش کاربری الزامی است.',
            'role.exists' => 'نقش کاربری انتخاب شده معتبر نمی‌باشد.',
            'email.unique' => 'این ایمیل قبلاً در سیستم ثبت شده است و امکان ثبت‌نام مجدد با آن وجود ندارد.',
            'mobile.unique' => 'این شماره موبایل قبلاً در سیستم ثبت شده است.',
            'email.required' => 'وارد کردن ایمیل الزامی است.',
            'email.email' => 'فرمت ایمیل نامعتبر است.',
            'email.lowercase' => 'نشانی ایمیل باید با حروف کوچک انگلیسی وارد شود.',
            'name.required' => 'نام و نام خانوادگی خود را وارد کنید.',
            'password.required' => 'رمز عبور الزامی است.',
            'password.confirmed' => 'رمز عبور و تکرار آن با هم مطابقت ندارند.',
        ]);

        $role = Role::where('name', $request->role)->first();

        // Guard against a tampered role field: never create a platform admin
        // and never accept a role whose public sign-up is off.
        if (!$role || !$this->registrationSettings()->enabledPublicRoles()->contains('id', $role->id)) {
            abort(403, 'ثبت‌نام با این نقش کاربری مجاز نیست.');
        }

        // اعتبارسنجی فیلدهای سفارشی
        $customFields = CustomUserField::where('role_name', $role->name)->get();
        $customFieldRules = [];
        $customFieldAttributes = []; // آرایه برای پاس دادن لیبل فارسی فیلدها
        $customFieldMessages = []; // آرایه برای پیام‌های خطای فیلدهای سفارشی

        foreach ($customFields as $field) {
            if ($field->is_required) {
                $customFieldRules['custom_fields.' . $field->field_name] = ['required'];
                // ایجاد پیام فارسی داینامیک با استفاده از لیبل همان فیلد
                $fieldLabel = $field->label ?? $field->field_name;
                $customFieldMessages['custom_fields.' . $field->field_name . '.required'] = "تکمیل فیلد «{$fieldLabel}» الزامی است.";
            } else {
                $customFieldRules['custom_fields.' . $field->field_name] = ['nullable'];
            }

            // اگر رول خاصی برای فیلد تعریف شده است (مثلا mimes:jpg,png)، آن را اضافه کنید
            if ($field->rules) {
                $customFieldRules['custom_fields.' . $field->field_name] = array_merge($customFieldRules['custom_fields.' . $field->field_name], $field->rules);
            }

            // اختصاص نام فارسی فیلد به اتریبیوت لاراول برای نمایش در ارورهای استاندارد
            $customFieldAttributes['custom_fields.' . $field->field_name] = $field->label ?? $field->field_name;
        }

        if (!empty($customFieldRules)) {
            // پاس دادن پیام‌ها و اتریبیوت‌ها به صورت دستی برای جلوگیری از مشکل زبان سیستم
            $request->validate($customFieldRules, $customFieldMessages, $customFieldAttributes);
        }

        // =========================================================================
        // پردازش فیلدهای سفارشی و آپلود فایل‌ها
        // =========================================================================
        $processedCustomFields = [];
        if ($request->has('custom_fields')) {
            foreach ($request->custom_fields as $fieldName => $value) {
                // اگر مقدار ارسال شده یک فایل آپلودی باشد
                if ($request->hasFile("custom_fields.$fieldName")) {
                    // ذخیره فایل در پوشه storage/app/public/uploads/custom_fields
                    $filePath = $request->file("custom_fields.$fieldName")->store('uploads/custom_fields', 'public');
                    $processedCustomFields[$fieldName] = $filePath;
                } else {
                    // اگر متن ساده، عدد یا آرایه باشد
                    $processedCustomFields[$fieldName] = $value;
                }
            }
        }

        $approvalType = $this->registrationSettings()->approvalFor($role);

        if ($approvalType === 'automatic') {
            $signup = app(SignupService::class);

            try {
                $user = $signup->createAccount([
                    'name' => $request->name,
                    'email' => $request->email,
                    'mobile' => $request->mobile ?: null,
                    'password' => Hash::make($request->password),
                ], $role, $processedCustomFields);
            } catch (\Throwable $e) {
                Log::error('[register] Account creation failed: ' . $e->getMessage());

                return back()
                    ->withInput($request->except(['password', 'password_confirmation']))
                    ->withErrors(['email' => 'ثبت‌نام با خطا مواجه شد. لطفاً دوباره تلاش کنید.']);
            }

            $this->loginAfterRegister($user);

            return redirect()
                ->to(app(PostAuthRedirector::class)->for($user, $request))
                ->with('success', 'ثبت‌نام شما با موفقیت انجام شد.');
        }

        // ثبت درخواست برای تایید دستی (بررسی همزمان ایمیل و موبایل)
        $existingRequest = RegistrationRequest::where(function ($query) use ($request) {
            $query->where('email', $request->email);
            if ($request->filled('mobile')) {
                $query->orWhere('mobile', $request->mobile);
            }
        })->first();

        $requestPayload = [
            'role_id' => $role->id,
            'name' => $request->name,
            'mobile' => $request->mobile,
            'password' => Hash::make($request->password),
            'custom_fields' => $processedCustomFields, // استفاده از دیتای حاوی مسیر فایل
            'status' => 'pending',
            'rejection_reason' => null, // ریست کردن دلیل رد قبلی
        ];

        if ($existingRequest) {
            $existingRequest->update($requestPayload);
        } else {
            RegistrationRequest::create(array_merge($requestPayload, ['email' => $request->email]));
        }

        $loginRoute = Route::has('login') ? route('login') : url('/login');

        return redirect($loginRoute)->with('status', 'درخواست ثبت‌نام شما با موفقیت ارسال شد و در انتظار بررسی مدیریت است.');
    }

    protected function loginAfterRegister(User $user): void
    {
        Auth::login($user);

        session()->regenerate();

        session([
            'login_method' => 'email',
            'auth_via_mobile' => false,
            'auth_login_method' => 'email',
        ]);
    }
}
