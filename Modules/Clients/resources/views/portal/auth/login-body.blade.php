@php
    use Illuminate\Support\Facades\Route;
    use Modules\Clients\App\Services\PortalAuthMethod;
    use Modules\Clients\Entities\ClientSetting;

    $title = 'ورود به پنل مشتریان';

    $registerEnabled = PortalAuthMethod::registerEnabled();
    $smsAvailable    = PortalAuthMethod::smsAvailable();
    $mode            = PortalAuthMethod::mode();          // password | otp | both
    $defaultMethod   = PortalAuthMethod::defaultMethod(); // password | otp
    $enabledMethods  = PortalAuthMethod::enabledMethods();
    $otpLength       = max(3, min(10, (int) ($otpLength ?? ClientSetting::getValue('auth.otp_length', 5))));

    // مسیرهای OTP اگر وجود داشته باشند
    $otpSendUrl   = Route::has('client.otp.send') ? route('client.otp.send') : null;
    $otpVerifyUrl = Route::has('client.otp.verify') ? route('client.otp.verify') : null;

    // متغیرهای ثبت‌نام (از کنترلر و فرم فعال همین مستاجر تامین می‌شوند)
    $regFields = isset($regFields) ? collect($regFields) : collect();
    $signupFields = $signupFields ?? [];
    $allRegistrationFields = $regFields->concat($signupFields);

    $hasProvinceCityField = $allRegistrationFields->contains(fn($f) => ($f['type'] ?? '') === 'select-province-city');
    $provincesData = [];
    $provinces = [];
    if ($hasProvinceCityField) {
        $jsonPath = base_path('Modules/Clients/resources/data/iran-provinces-cities.json');
        if (file_exists($jsonPath)) {
            $provincesData = json_decode(file_get_contents($jsonPath), true) ?? [];
            $provinces = array_keys($provincesData);
        }
    }
    $hasDateField = $allRegistrationFields->contains(fn($f) => ($f['type'] ?? '') === 'date');

    $isRegisterMode = session('register_mode') || request()->query('register') == '1' || old('via_otp') !== null || $errors->has('full_name') || $errors->has('email') || $errors->has('phone') || $errors->has('national_code');
    $registerUsername = session('register_username') ?: request()->query('username') ?: old('username');
    $registerPassword = session('register_password') ?: old('password');
    $registerAlert = session('register_alert');
    $viaOtp = session('via_otp') || old('via_otp') || request()->query('via_otp') == '1';

    // بومی‌سازی عنوان نام کاربری بر اساس تنظیمات
    $usernameStrategy = ClientSetting::getValue('username_strategy')
        ?? ClientSetting::getValue('username.strategy', 'email_local');

    // تنظیمات تب ورود با رمز عبور
    $usernameLabelPassword = 'نام کاربری';
    $usernamePlaceholderPassword = 'Username';
    $usernameInputTypePassword = 'text';

    if ($usernameStrategy === 'mobile') {
        $usernameLabelPassword = 'شماره موبایل';
        $usernamePlaceholderPassword = 'مثلاً: 09123456789';
        $usernameInputTypePassword = 'tel';
    } elseif ($usernameStrategy === 'email_local' || $usernameStrategy === 'email') {
        $usernameLabelPassword = 'ایمیل';
        $usernamePlaceholderPassword = 'مثلاً: info@domain.com';
        $usernameInputTypePassword = 'email';
    } elseif ($usernameStrategy === 'national_code') {
        $usernameLabelPassword = 'کد ملی';
        $usernamePlaceholderPassword = 'مثلاً: 0012345678';
        $usernameInputTypePassword = 'text';
    }

    // تنظیمات تب ورود با کد تایید (OTP)
    $usernameLabelOtp = 'شماره موبایل (یا نام کاربری)';
    $usernamePlaceholderOtp = 'مثلاً: 09123456789 یا نام کاربری';
    $usernameInputTypeOtp = 'text';

    if ($usernameStrategy === 'mobile') {
        $usernameLabelOtp = 'شماره موبایل';
        $usernamePlaceholderOtp = 'مثلاً: 09123456789';
        $usernameInputTypeOtp = 'tel';
    }
@endphp
@include('partials.mobile-validation')

    <div class="flex flex-col items-center justify-center px-4 py-6">

        <div class="w-full max-w-md animate-in fade-in slide-in-from-bottom-4 duration-700">
            {{-- Header (same look & primary token as tenant-landing auth) --}}
            <div class="mb-6 text-center">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-[var(--portal-primary,#4f46e5)] text-[var(--portal-on-primary,#fff)] shadow-[var(--portal-shadow,0_2px_4px_rgba(0,0,0,0.08))]">
                    <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                              d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                </div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white mb-1.5">
                    {{ $isRegisterMode ? 'تکمیل ثبت‌نام' : ($registerEnabled ? 'ورود و ثبت‌نام' : 'ورود به پورتال') }}
                </h1>
                <p class="text-xs text-gray-600 dark:text-gray-400 max-w-xs mx-auto leading-relaxed">
                    {{ $isRegisterMode ? 'لطفاً اطلاعات زیر را برای عضویت وارد کنید.' : 'جهت دسترسی به داشبورد و پیگیری درخواست‌ها وارد شوید.' }}
                </p>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-[var(--portal-radius,16px)] border border-gray-100 dark:border-gray-800 shadow-[var(--portal-shadow,0_4px_16px_rgba(0,0,0,0.06))] overflow-hidden">

                @if($isRegisterMode)
                    {{-- فرم ثبت‌نام --}}
                    @if($hasDateField)
                        @includeIf('partials.jalali-date-picker')
                    @endif

                    <div class="px-6 py-8 space-y-5">
                        @if ($registerAlert)
                            <div class="rounded-xl bg-indigo-50 p-3 text-xs font-medium text-indigo-700 dark:bg-indigo-900/10 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-900/20">
                                {{ $registerAlert }}
                            </div>
                        @endif

                        <form method="POST" action="{{ route('client.register.submit') }}" class="space-y-4" enctype="multipart/form-data">
                            @csrf
                            
                            <input type="hidden" name="username" value="{{ $registerUsername }}">
                            <input type="hidden" name="via_otp" value="{{ $viaOtp ? '1' : '0' }}">
                            
                            @if($viaOtp)
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3.5 dark:border-emerald-800/40 dark:bg-emerald-950/20">
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-600 dark:bg-emerald-900/40 dark:text-emerald-400">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                            </div>
                                            <div>
                                                <span class="block text-xs font-semibold text-emerald-800 dark:text-emerald-300">شماره موبایل تایید شده</span>
                                                <span class="block text-xs font-bold text-gray-700 dark:text-gray-200 dir-ltr text-right">{{ $registerUsername }}</span>
                                            </div>
                                        </div>
                                        <span class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10px] font-medium text-emerald-700 dark:bg-emerald-900/50 dark:text-emerald-300">
                                            احراز شده
                                        </span>
                                    </div>
                                    <input type="hidden" name="phone" value="{{ $registerUsername }}">
                                </div>
                            @endif

                            @if(!$viaOtp)
                                <div>
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                                        رمز عبور
                                        <span class="text-red-500">*</span>
                                    </label>
                                    <div class="relative" x-data="{ show: false }">
                                        <input :type="show ? 'text' : 'password'"
                                               name="password"
                                               required
                                               class="block w-full rounded-xl border-gray-200 bg-gray-50 py-3 pl-10 pr-4 text-sm text-gray-900 focus:border-(--portal-primary) focus:bg-white focus:ring-2 focus:ring-(--portal-primary)/20 dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-100 dir-ltr"
                                               placeholder="رمز عبور خود را انتخاب کنید (حداقل ۶ کاراکتر)">
                                        <button type="button" @click="show = !show"
                                                class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 hover:text-gray-600 focus:outline-none">
                                            <svg x-show="!show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            <svg x-show="show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-cloak>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                            </svg>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="text-xs text-red-500 mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            @endif

                            {{-- رندر پویا فیلدها (از فرم فعال همین مستاجر) --}}
                            @foreach($regFields as $field)
                                @php
                                    $fid = $field['id'] ?? null;
                                    if (!$fid || $fid === 'username' || $fid === 'password') {
                                        continue;
                                    }
                                    if ($viaOtp && $fid === 'phone') {
                                        continue;
                                    }
                                @endphp
                                @include('clients::portal.auth.partials.registration-field', ['field' => $field])
                            @endforeach

                            <button type="submit"
                                    class="group relative flex w-full justify-center rounded-xl bg-[var(--portal-primary,#4f46e5)] py-3 px-4 text-sm font-semibold text-[var(--portal-on-primary,#fff)] shadow-lg hover:bg-[var(--portal-primary-strong,#4338ca)] focus:outline-none focus:ring-2 focus:ring-(--portal-primary)/40 transition-all active:scale-[0.98]">
                                تکمیل ثبت‌نام و ورود
                            </button>

                            <a href="{{ route('client.login') }}"
                               class="block text-center text-xs text-gray-500 hover:text-gray-700 dark:hover:text-gray-300 transition-colors mt-2">
                                بازگشت به صفحه ورود
                            </a>
                        </form>
                    </div>
                @else

                @if($hasDateField)
                    @includeIf('partials.jalali-date-picker')
                @endif

                {{-- Alpine / JS Wrapper: phone-first, account-aware method choice --}}
                <style>[x-cloak]{display:none!important}</style>
                <style>
                    .auth-otp { position: relative; display: flex; gap: 0.5rem; cursor: text; }
                    .auth-otp > input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: text; font-size: 16px; }
                    .auth-otp-slot {
                        flex: 1 1 0%; display: flex; align-items: center; justify-content: center;
                        height: 3.25rem; border-radius: 0.9rem; border: 1.5px solid var(--color-gray-200, #e5e7eb);
                        background: var(--color-gray-50, #f9fafb); font-size: 1.25rem; font-weight: 700;
                        color: var(--color-gray-900, #111827); position: relative; user-select: none;
                        transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
                    }
                    :root.dark .auth-otp-slot { border-color: var(--color-gray-700, #374151); background: var(--color-gray-800, #1f2937); color: var(--color-gray-100, #f3f4f6); }
                    .auth-otp-slot.is-filled { border-color: color-mix(in srgb, var(--portal-primary, #4f46e5) 45%, var(--color-gray-200, #e5e7eb)); }
                    .auth-otp-slot.is-active { border-color: var(--portal-primary, #4f46e5); box-shadow: 0 0 0 3px color-mix(in srgb, var(--portal-primary, #4f46e5) 22%, transparent); background: #fff; }
                    :root.dark .auth-otp-slot.is-active { background: var(--color-gray-900, #111827); }
                    .auth-otp-caret {
                        position: absolute; bottom: 0.45rem; left: 50%; width: 2px; height: 1.1rem; margin-left: -1px;
                        border-radius: 1px; background: var(--portal-primary, #4f46e5); animation: portal-otp-caret 1s steps(1) infinite;
                    }
                    @keyframes portal-otp-caret { 50% { opacity: 0; } }
                </style>

                <div class="px-6 py-8"
                     x-data="clientPortalLogin({
                        defaultMethod: @js($defaultMethod),
                        otpSent: @js(session('otp_sent', false)),
                        otpUsername: @js(session('otp_username', old('username', ''))),
                        otpResendIn: @js(session('otp_resend_in', 60)),
                        otpSendUrl: @js($otpSendUrl),
                        otpVerifyUrl: @js($otpVerifyUrl),
                        otpRegisterUrl: @js(Route::has('client.otp.register') ? route('client.otp.register') : null),
                        checkUsernameUrl: @js(route('client.login.check-username')),
                        loginUrl: @js(route('client.login')),
                        csrf: @js(csrf_token()),
                        dashboardUrl: @js(route('client.dashboard')),
                     })"
                     x-init="init()"
                >
                    {{-- Shared alert --}}
                    <template x-if="alert.message">
                        <div class="mb-4 rounded-xl p-3 text-xs font-medium border flex items-center gap-2"
                             :class="alert.type==='error'
                                ? 'bg-red-50 text-red-600 border-red-100 dark:bg-red-900/10 dark:text-red-400 dark:border-red-900/20'
                                : 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-900/10 dark:text-emerald-400 dark:border-emerald-900/20'">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span x-text="alert.message"></span>
                        </div>
                    </template>

                    {{-- ---------- STEP 1: phone number ---------- --}}
                    <div x-show="step === 'identifier'" class="space-y-5" x-cloak>
                        <div>
                            <label for="portal-identifier" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">شماره موبایل</label>
                            <div class="relative">
                                <input id="portal-identifier" type="tel" dir="ltr" x-model="identifier"
                                       autocomplete="tel" inputmode="tel" maxlength="11"
                                       @input="onMobileInput()" @keyup.enter="submitIdentifier()"
                                       :style="inputBorderStyle(mobileInputState())"
                                       class="block w-full rounded-xl border-gray-200 bg-gray-50 py-3 pl-10 pr-4 text-sm text-gray-900
                                              placeholder-gray-500 focus:border-(--portal-primary) focus:bg-white focus:ring-2 focus:ring-(--portal-primary)/20
                                              transition-all dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-100 dark:focus:bg-gray-900"
                                       placeholder="مثلاً: 09123456789">
                                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                                <div x-show="mobileInputState() === 'valid'" x-cloak class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-emerald-500">
                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                            </div>
                            <p x-show="mobileInputState() === 'invalid'" x-cloak class="mt-1.5 text-[11px] font-bold text-rose-600 dark:text-rose-400">
                                فرمت شماره موبایل صحیح نیست. شماره باید ۱۱ رقمی و با ۰۹ شروع شود (مثلاً 09123456789).
                            </p>
                        </div>

                        <button type="button" id="portal-continue" @click="submitIdentifier()" :disabled="loading"
                                class="group relative flex w-full justify-center rounded-xl bg-[var(--portal-primary,#4f46e5)] py-3 px-4 text-sm font-semibold text-[var(--portal-on-primary,#fff)] shadow-lg hover:bg-[var(--portal-primary-strong,#4338ca)] focus:outline-none focus:ring-2 focus:ring-(--portal-primary)/40 transition-all active:scale-[0.98] disabled:bg-gray-200 disabled:text-gray-600 disabled:shadow-none dark:disabled:bg-gray-700 dark:disabled:text-gray-300 disabled:cursor-not-allowed">
                            <span x-show="!loading">ادامه</span>
                            <span x-show="loading">در حال بررسی...</span>
                            <svg class="mr-2 h-4 w-4 opacity-70 group-hover:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14" />
                            </svg>
                        </button>
                    </div>

                    {{-- ---------- STEP 2: choose sign-in method (registered, both enabled) ---------- --}}
                    <div x-show="step === 'method'" class="space-y-5" x-cloak>
                        <div class="flex items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/30 px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                            <div>
                                <span class="font-medium">شماره موبایل:</span>
                                <span class="font-sans dir-ltr ml-1" x-text="identifier"></span>
                            </div>
                            <button type="button" @click="backToIdentifier()" class="text-xs text-(--portal-tint-ink) hover:underline font-bold transition-colors">تغییر</button>
                        </div>

                        <p class="text-xs text-gray-600 dark:text-gray-400">نحوه ورود خود را انتخاب کنید.</p>

                        <div class="space-y-2.5">
                            <button type="button" id="portal-method-otp" @click="chooseMethod('otp')"
                                    class="w-full rounded-xl border px-4 py-3 text-sm font-semibold transition text-right flex items-center justify-between"
                                    :class="defaultMethod === 'otp'
                                        ? 'border-[var(--portal-primary,#6366f1)] bg-[var(--portal-tint,#eef2ff)] text-[var(--portal-tint-ink,#3730a3)]'
                                        : 'border-gray-200 bg-white text-gray-700 hover:border-gray-300 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-200'">
                                <span>دریافت کد پیامکی</span>
                                <span x-show="defaultMethod === 'otp'" class="text-[10px] font-bold rounded-full bg-[var(--portal-primary,#4f46e5)] text-white px-2 py-0.5">پیشنهادی</span>
                            </button>

                            <button type="button" id="portal-method-password" @click="chooseMethod('password')"
                                    class="w-full rounded-xl border px-4 py-3 text-sm font-semibold transition text-right flex items-center justify-between"
                                    :class="defaultMethod === 'password'
                                        ? 'border-[var(--portal-primary,#6366f1)] bg-[var(--portal-tint,#eef2ff)] text-[var(--portal-tint-ink,#3730a3)]'
                                        : 'border-gray-200 bg-white text-gray-700 hover:border-gray-300 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-200'">
                                <span>ورود با رمز عبور</span>
                                <span x-show="defaultMethod === 'password'" class="text-[10px] font-bold rounded-full bg-[var(--portal-primary,#4f46e5)] text-white px-2 py-0.5">پیشنهادی</span>
                            </button>
                        </div>
                    </div>

                    {{-- ---------- STEP 3: password ---------- --}}
                    <div x-show="step === 'password'" class="space-y-5" x-cloak>
                        <div class="flex items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/30 px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                            <div>
                                <span class="font-medium">شماره موبایل:</span>
                                <span class="font-sans dir-ltr ml-1" x-text="identifier"></span>
                            </div>
                            <button type="button" @click="backToIdentifier()" class="text-xs text-(--portal-tint-ink) hover:underline font-bold transition-colors">تغییر</button>
                        </div>

                        <form method="POST" action="{{ route('client.login.submit') }}" class="space-y-5" @submit="preparePasswordSubmit()">
                            @csrf
                            <input type="hidden" name="username" :value="identifier">

                            @if($errors->has('username') || $errors->has('password'))
                                <div class="rounded-xl bg-red-50 p-3 text-xs font-medium text-red-600 dark:bg-red-900/10 dark:text-red-400 border border-red-100 dark:border-red-900/20 flex items-center gap-2">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ $errors->first('username') ?: $errors->first('password') }}</span>
                                </div>
                            @endif

                            <div>
                                <label for="portal-password" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">رمز عبور</label>
                                <div class="relative">
                                    <input id="portal-password" :type="pwd.show ? 'text' : 'password'" name="password" x-model="pwd.password"
                                           autocomplete="current-password" required
                                           class="block w-full rounded-xl border-gray-200 bg-gray-50 py-3 pl-10 pr-4 text-sm text-gray-900
                                                  placeholder-gray-500 focus:border-(--portal-primary) focus:bg-white focus:ring-2 focus:ring-(--portal-primary)/20
                                                  transition-all dark:border-gray-700 dark:bg-gray-900/50 dark:text-gray-100 dark:focus:bg-gray-900 dir-ltr"
                                           placeholder="••••••••">
                                    <button type="button" @click="pwd.show = !pwd.show"
                                            class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400 hover:text-gray-600 focus:outline-none">
                                        <svg x-show="!pwd.show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-7.523 7-9.542 7z" />
                                        </svg>
                                        <svg x-show="pwd.show" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" x-cloak>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.542-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l18 18" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <label class="flex items-center cursor-pointer group">
                                <input type="checkbox" name="remember" class="peer h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-(--portal-primary) dark:border-gray-600 dark:bg-gray-700 cursor-pointer" />
                                <span class="mr-2 text-xs font-medium text-gray-600 group-hover:text-gray-900 dark:text-gray-400 dark:group-hover:text-gray-300 select-none transition-colors">مرا به خاطر بسپار</span>
                            </label>

                            <button type="submit"
                                    class="group relative flex w-full justify-center rounded-xl bg-[var(--portal-primary,#4f46e5)] py-3 px-4 text-sm font-semibold text-[var(--portal-on-primary,#fff)] shadow-lg hover:bg-[var(--portal-primary-strong,#4338ca)] focus:outline-none focus:ring-2 focus:ring-(--portal-primary)/40 transition-all active:scale-[0.98]">
                                ورود با رمز
                            </button>
                        </form>

                        <div class="pt-4 mt-2 border-t border-dashed border-gray-200 dark:border-gray-700 text-center space-y-1">
                            <p class="text-xs text-gray-600 dark:text-gray-400">در صورت فراموشی رمز عبور، با پشتیبانی تماس بگیرید.</p>
                            <button type="button" id="portal-switch-otp" x-show="methods.includes('otp')" @click="switchToOtp()"
                                    class="text-xs font-bold text-(--portal-tint-ink) hover:underline">
                                ورود با کد پیامکی
                            </button>
                        </div>
                    </div>

                    {{-- ---------- STEP 4: OTP code ---------- --}}
                    <div x-show="step === 'otp'" class="space-y-5" x-cloak>
                        @if(! $otpSendUrl || ! $otpVerifyUrl)
                            <div class="rounded-xl bg-amber-50 p-3 text-xs font-medium text-amber-800 dark:bg-amber-900/10 dark:text-amber-300 border border-amber-100 dark:border-amber-900/20 flex items-center gap-2">
                                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" />
                                </svg>
                                <span>مسیرهای OTP (client.otp.send / client.otp.verify) تعریف نشده‌اند.</span>
                            </div>
                        @endif

                        <div class="flex items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/30 px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                            <div>
                                <span class="font-medium">شماره موبایل:</span>
                                <span class="font-sans dir-ltr ml-1" x-text="identifier"></span>
                            </div>
                            <button type="button" @click="backToIdentifier()" class="text-xs text-(--portal-tint-ink) hover:underline font-bold transition-colors">تغییر</button>
                        </div>

                        {{-- کد به‌صورت خودکار ارسال می‌شود؛ دکمه «ارسال کد پیامکی» در حالت ثبت‌نام نمایش داده نمی‌شود --}}
                        <div class="space-y-5">
                            {{-- کد تست فقط در محیط توسعه (مطابق yekja-website) --}}
                            <template x-if="otp.devHint">
                                <div class="rounded-xl bg-amber-50 p-3 text-xs font-medium text-amber-800 border border-amber-100 dark:bg-amber-900/10 dark:text-amber-300 dark:border-amber-900/20">
                                    کد تست (فقط محیط توسعه): <span class="font-extrabold dir-ltr" x-text="otp.devHint"></span>
                                </div>
                            </template>

                            <div>
                                <label for="portal-otp-code" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">کد تایید {{ $otpLength }} رقمی</label>
                                {{-- One real input behind square slots (input-otp pattern): paste and SMS autofill keep working --}}
                                <div class="auth-otp" dir="ltr"
                                     x-data="{ v: '', focused: false, sent: false }"
                                     @click="$refs.otp.focus()">
                                    <input id="portal-otp-code" x-ref="otp" type="text" inputmode="numeric" maxlength="{{ $otpLength }}"
                                           autocomplete="one-time-code" autofocus spellcheck="false"
                                           :value="v"
                                           @focus="focused = true" @blur="focused = false"
                                           @input="v = $el.value = $el.value.replace(/\D/g, '').slice(0, {{ $otpLength }}); otp.code = v; if (v.length === {{ $otpLength }} && !sent) { sent = true; verifyOtp().then((ok) => { if (!ok || step === 'otp') { sent = false; v = ''; $el.value = ''; otp.code = ''; $el.focus(); } }); } else if (v.length < {{ $otpLength }}) { sent = false; }" />
                                    @for ($i = 0; $i < $otpLength; $i++)
                                        <div class="auth-otp-slot"
                                             :class="{ 'is-active': focused && Math.min(v.length, {{ $otpLength - 1 }}) === {{ $i }}, 'is-filled': v.length > {{ $i }} }">
                                            <span x-text="v[{{ $i }}] ?? ''"></span>
                                            <i class="auth-otp-caret" x-show="focused && v.length === {{ $i }}"></i>
                                        </div>
                                    @endfor
                                </div>
                            </div>

                            <button type="button" id="portal-verify-otp" @click="verifyOtp()" :disabled="loading || !otp.code || !otpVerifyUrl"
                                    class="group relative flex w-full justify-center rounded-xl bg-[var(--portal-primary,#4f46e5)] py-3 px-4 text-sm font-semibold text-[var(--portal-on-primary,#fff)] shadow-lg hover:bg-[var(--portal-primary-strong,#4338ca)] focus:outline-none focus:ring-2 focus:ring-(--portal-primary)/40 transition-all active:scale-[0.98] disabled:bg-gray-200 disabled:text-gray-600 disabled:shadow-none dark:disabled:bg-gray-700 dark:disabled:text-gray-300 disabled:cursor-not-allowed">
                                <span x-show="!loading">تایید و ورود</span>
                                <span x-show="loading">در حال بررسی...</span>
                            </button>

                            <button type="button" @click="resendOtp()" :disabled="loading || otp.resendRemaining > 0 || !otpSendUrl"
                                    class="w-full rounded-xl py-2.5 text-xs font-bold transition border"
                                    :class="otp.resendRemaining > 0
                                        ? 'border-gray-200 bg-gray-100 text-gray-500 cursor-not-allowed dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400'
                                        : 'bg-[var(--portal-primary,#4f46e5)] border-[var(--portal-primary,#4f46e5)] text-[var(--portal-on-primary,#fff)] shadow hover:bg-[var(--portal-primary-strong,#4338ca)]'">
                                <template x-if="otp.resendRemaining <= 0"><span>ارسال مجدد کد</span></template>
                                <template x-if="otp.resendRemaining > 0"><span>ارسال مجدد تا <span x-text="otp.resendRemaining"></span> ثانیه دیگر</span></template>
                            </button>
                        </div>

                        <div class="pt-4 mt-2 border-t border-dashed border-gray-200 dark:border-gray-700 text-center space-y-1">
                            <p class="text-xs text-gray-600 dark:text-gray-400">در صورت مشکل در دریافت پیامک، با پشتیبانی تماس بگیرید.</p>
                            <button type="button" id="portal-switch-password" x-show="canUsePassword" @click="switchToPassword()"
                                    class="text-xs font-bold text-(--portal-tint-ink) hover:underline">
                                ورود با رمز عبور
                            </button>
                        </div>
                    </div>

                    {{-- ---------- STEP 5: sign-up profile (name, surname + tenant custom fields) ---------- --}}
                    <div x-show="step === 'profile'" class="space-y-5" x-cloak>
                        <div class="flex items-center justify-between rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/30 px-4 py-3 text-xs text-gray-600 dark:text-gray-300">
                            <div>
                                <span class="font-medium">شماره تایید شده:</span>
                                <span class="font-sans dir-ltr ml-1" x-text="identifier"></span>
                            </div>
                            <button type="button" @click="backToIdentifier()" class="text-xs text-(--portal-tint-ink) hover:underline font-bold transition-colors">تغییر</button>
                        </div>

                        <form id="portal-signup-form" x-ref="signupForm" method="POST"
                              action="{{ route('client.otp.register') }}" enctype="multipart/form-data"
                              class="space-y-5" @submit.prevent="completeSignup()">
                            @csrf
                            <p class="text-xs text-gray-600 dark:text-gray-400">برای ساخت حساب، نام و نام خانوادگی خود را وارد کنید.</p>

                            <div class="space-y-4">
                                <div>
                                    <label for="portal-first-name" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">نام</label>
                                    <input id="portal-first-name" name="first_name" type="text" autocomplete="given-name"
                                           @keyup.enter="completeSignup()"
                                           class="block w-full rounded-xl border-gray-200 bg-gray-50 py-3 px-4 text-sm text-gray-900 placeholder-gray-500 focus:border-(--portal-primary) focus:bg-white focus:ring-2 focus:ring-(--portal-primary)/20 transition-all dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-100 dark:focus:bg-gray-900"
                                           placeholder="مثلاً: علی">
                                </div>
                                <div>
                                    <label for="portal-last-name" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">نام خانوادگی</label>
                                    <input id="portal-last-name" name="last_name" type="text" autocomplete="family-name"
                                           @keyup.enter="completeSignup()"
                                           class="block w-full rounded-xl border-gray-200 bg-gray-50 py-3 px-4 text-sm text-gray-900 placeholder-gray-500 focus:border-(--portal-primary) focus:bg-white focus:ring-2 focus:ring-(--portal-primary)/20 transition-all dark:border-gray-700 dark:bg-gray-800/70 dark:text-gray-100 dark:focus:bg-gray-900"
                                           placeholder="مثلاً: محمدی">
                                </div>

                                {{-- Public custom fields of the current tenant's active form (e.g. national_code) --}}
                                @foreach($signupFields as $field)
                                    @include('clients::portal.auth.partials.registration-field', ['field' => $field])
                                @endforeach
                            </div>

                            <button type="submit" id="portal-complete-signup" :disabled="loading"
                                    class="group relative flex w-full justify-center rounded-xl bg-[var(--portal-primary,#4f46e5)] py-3 px-4 text-sm font-semibold text-[var(--portal-on-primary,#fff)] shadow-lg hover:bg-[var(--portal-primary-strong,#4338ca)] focus:outline-none focus:ring-2 focus:ring-(--portal-primary)/40 transition-all active:scale-[0.98] disabled:bg-gray-200 disabled:text-gray-600 disabled:shadow-none dark:disabled:bg-gray-700 dark:disabled:text-gray-300 disabled:cursor-not-allowed">
                                <span x-show="!loading">ساخت حساب و ورود</span>
                                <span x-show="loading">در حال ساخت حساب...</span>
                            </button>
                        </form>
                    </div>

                    {{-- اگر Alpine لود نشد، x-cloak را بردار تا چیزی مخفی نماند --}}
                    <script>
                        document.addEventListener('DOMContentLoaded', () => {
                            if (!window.Alpine) {
                                document.querySelectorAll('[x-cloak]').forEach(el => el.removeAttribute('x-cloak'));
                            }
                        });
                    </script>

                    <script>
                        function clientPortalLogin(cfg) {
                            return {
                                step: 'identifier',
                                otpSendUrl: cfg.otpSendUrl,
                                otpVerifyUrl: cfg.otpVerifyUrl,
                                identifier: '',
                                methods: [],
                                defaultMethod: cfg.defaultMethod || 'password',
                                exists: false,
                                canUsePassword: false,
                                registerEnabled: false,
                                loading: false,
                                mobileAttempted: false,
                                alert: { type: null, message: '' },
                                otp: {
                                    code: '',
                                    sent: false,
                                    devHint: '',
                                    resendRemaining: 0,
                                    _timer: null,
                                },
                                pwd: { password: '', show: false },
                                profile: { first_name: '', last_name: '' },

                                init() {
                                    // Restore a pending OTP from the session when present.
                                    if (cfg.otpSent && cfg.otpUsername) {
                                        this.identifier = cfg.otpUsername;
                                        this.otp.sent = true;
                                        this.step = 'otp';
                                        const s = parseInt(cfg.otpResendIn || 0, 10);
                                        if (s > 0) this.startResendTimer(s);
                                    }
                                },

                                clearAlert() {
                                    this.alert.type = null;
                                    this.alert.message = '';
                                },

                                setAlert(type, message) {
                                    this.alert.type = type;
                                    this.alert.message = message || '';
                                },

                                toEnglishDigits(str) {
                                    if (!str) return '';
                                    return str.toString()
                                        .replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d))
                                        .replace(/[٠-٩]/g, d => '٠١٢٣٤٥٦٧٨٩'.indexOf(d));
                                },

                                isValidMobile(val) {
                                    return window.IrMobile.isValid(val);
                                },

                                mobileInputState() {
                                    const v = (this.identifier || '').trim();
                                    if (!window.IrMobile.looksLikePhone(v) && !this.mobileAttempted) return 'neutral';
                                    if (this.isValidMobile(v)) return 'valid';
                                    return this.mobileAttempted ? 'invalid' : 'neutral';
                                },

                                inputBorderStyle(state) {
                                    if (state === 'invalid') return 'border-color: #fb7185; box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.12);';
                                    if (state === 'valid') return 'border-color: #34d399;';
                                    return '';
                                },

                                onMobileInput() {
                                    if (this.isValidMobile(this.identifier)) this.mobileAttempted = false;
                                    if (this.alert.message && this.alert.message.includes('فرمت شماره موبایل')) this.clearAlert();
                                },

                                async submitIdentifier() {
                                    this.clearAlert();
                                    this.identifier = this.toEnglishDigits(this.identifier).trim();

                                    if (!this.identifier) {
                                        this.mobileAttempted = true;
                                        this.setAlert('error', 'لطفاً شماره موبایل خود را وارد کنید.');
                                        return;
                                    }
                                    if (!this.isValidMobile(this.identifier)) {
                                        this.mobileAttempted = true;
                                        return; // inline format hint
                                    }

                                    this.identifier = window.IrMobile.normalize(this.identifier);
                                    this.loading = true;

                                    try {
                                        const res = await fetch(cfg.checkUsernameUrl, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': cfg.csrf,
                                                'Accept': 'application/json',
                                            },
                                            body: JSON.stringify({ username: this.identifier }),
                                        });
                                        const json = await res.json().catch(() => ({}));

                                        if (!res.ok || !json.success) {
                                            this.setAlert('error', json.message || 'خطا در بررسی شماره موبایل');
                                            return;
                                        }

                                        this.exists = !!json.exists;
                                        this.registerEnabled = !!json.register_enabled;
                                        this.canUsePassword = !!json.can_use_password;
                                        this.methods = Array.isArray(json.methods) ? json.methods : [];
                                        this.defaultMethod = json.default_method || this.defaultMethod;

                                        if (this.methods.length === 0) {
                                            // New number with registration open: show the registration form.
                                            if (!this.exists && this.registerEnabled) {
                                                window.location.href = cfg.loginUrl + '?register=1&username=' + encodeURIComponent(this.identifier);
                                            } else {
                                                this.setAlert('error', 'حساب کاربری یافت نشد.');
                                            }
                                            return;
                                        }

                                        if (this.methods.length === 1) {
                                            this.startMethod(this.methods[0]);
                                            return;
                                        }

                                        // Both methods usable for this account: let the visitor pick.
                                        this.step = 'method';
                                    } catch (e) {
                                        this.setAlert('error', 'خطای شبکه در بررسی شماره موبایل');
                                    } finally {
                                        this.loading = false;
                                    }
                                },

                                startMethod(method) {
                                    if (method === 'otp') {
                                        this.step = 'otp';
                                        this.sendOtp();
                                    } else if (method === 'password') {
                                        if (!this.exists && this.registerEnabled) {
                                            window.location.href = cfg.loginUrl + '?register=1&username=' + encodeURIComponent(this.identifier);
                                        } else {
                                            this.step = 'password';
                                        }
                                    }
                                },

                                chooseMethod(method) {
                                    if (!this.methods.includes(method)) return;
                                    this.clearAlert();
                                    this.startMethod(method);
                                },

                                switchToOtp() {
                                    if (!this.methods.includes('otp')) return;
                                    this.clearAlert();
                                    this.step = 'otp';
                                    if (!this.otp.sent) this.sendOtp();
                                },

                                switchToPassword() {
                                    if (!this.canUsePassword) return;
                                    this.clearAlert();
                                    this.step = 'password';
                                },

                                backToIdentifier() {
                                    this.clearAlert();
                                    this.step = 'identifier';
                                    this.otp.code = '';
                                    this.otp.sent = false;
                                    this.otp.devHint = '';
                                    this.stopResendTimer();
                                    this.otp.resendRemaining = 0;
                                    this.pwd.password = '';
                                    this.pwd.show = false;
                                    this.profile.first_name = '';
                                    this.profile.last_name = '';
                                    this.mobileAttempted = false;
                                },

                                startResendTimer(seconds) {
                                    const s = parseInt(seconds || 0, 10);
                                    this.otp.resendRemaining = isNaN(s) ? 0 : s;
                                    this.stopResendTimer();
                                    if (this.otp.resendRemaining > 0) {
                                        this.otp._timer = setInterval(() => {
                                            this.otp.resendRemaining = Math.max(0, this.otp.resendRemaining - 1);
                                            if (this.otp.resendRemaining <= 0) this.stopResendTimer();
                                        }, 1000);
                                    }
                                },

                                stopResendTimer() {
                                    if (this.otp._timer) {
                                        clearInterval(this.otp._timer);
                                        this.otp._timer = null;
                                    }
                                },

                                async sendOtp() {
                                    this.clearAlert();
                                    if (!cfg.otpSendUrl) {
                                        this.setAlert('error', 'مسیر ارسال OTP تنظیم نشده است.');
                                        return;
                                    }

                                    this.loading = true;
                                    try {
                                        const res = await fetch(cfg.otpSendUrl, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': cfg.csrf,
                                                'Accept': 'application/json',
                                            },
                                            body: JSON.stringify({ username: this.identifier }),
                                        });
                                        const json = await res.json().catch(() => ({}));

                                        if (!res.ok || !json.success) {
                                            this.otp.devHint = '';
                                            if (json.resend_in) this.startResendTimer(json.resend_in);
                                            this.setAlert('error', json.message || 'خطا در ارسال کد');
                                            return;
                                        }

                                        this.otp.sent = true;
                                        this.otp.code = '';
                                        this.otp.devHint = json.dev_hint || '';
                                        this.setAlert('success', 'کد ارسال شد. لطفاً کد را وارد کنید.');
                                        this.startResendTimer(json.resend_in || 60);
                                    } catch (e) {
                                        this.setAlert('error', 'خطای شبکه در ارسال کد');
                                    } finally {
                                        this.loading = false;
                                    }
                                },

                                resendOtp() {
                                    return this.sendOtp();
                                },

                                async verifyOtp() {
                                    this.clearAlert();
                                    if (!cfg.otpVerifyUrl) {
                                        this.setAlert('error', 'مسیر تایید OTP تنظیم نشده است.');
                                        return false;
                                    }
                                    this.otp.code = this.toEnglishDigits(this.otp.code).trim();
                                    if (!this.otp.code) {
                                        this.setAlert('error', 'کد پیامکی را وارد کنید.');
                                        return false;
                                    }

                                    this.loading = true;
                                    try {
                                        const res = await fetch(cfg.otpVerifyUrl, {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                'X-CSRF-TOKEN': cfg.csrf,
                                                'Accept': 'application/json',
                                            },
                                            body: JSON.stringify({ username: this.identifier, code: this.otp.code }),
                                        });
                                        const json = await res.json().catch(() => ({}));

                                        if (!res.ok || !json.success) {
                                            this.setAlert('error', json.message || 'کد نامعتبر است یا منقضی شده است.');
                                            return false;
                                        }

                                        if (json.signup_step === 'profile') {
                                            this.step = 'profile';
                                            this.setAlert('success', 'شماره شما تایید شد. برای ساخت حساب، نام و نام خانوادگی خود را وارد کنید.');
                                        } else if (json.register_mode) {
                                            window.location.href = cfg.loginUrl + '?register=1&username=' + encodeURIComponent(json.username) + '&via_otp=1';
                                        } else {
                                            window.location.href = json.redirect || cfg.dashboardUrl;
                                        }
                                    } catch (e) {
                                        this.setAlert('error', 'خطای شبکه در تایید کد');
                                        return false;
                                    } finally {
                                        this.loading = false;
                                    }
                                    return true;
                                },

                                async completeSignup() {
                                    this.clearAlert();
                                    if (!cfg.otpRegisterUrl) {
                                        this.setAlert('error', 'مسیر ثبت‌نام تنظیم نشده است.');
                                        return;
                                    }

                                    const form = this.$refs.signupForm;
                                    if (!form) {
                                        this.setAlert('error', 'فرم ثبت‌نام یافت نشد.');
                                        return;
                                    }

                                    const firstName = (form.querySelector('[name="first_name"]')?.value || '').trim();
                                    const lastName = (form.querySelector('[name="last_name"]')?.value || '').trim();
                                    if (!firstName || !lastName) {
                                        this.setAlert('error', 'نام و نام خانوادگی خود را وارد کنید.');
                                        return;
                                    }

                                    this.loading = true;
                                    try {
                                        // FormData carries first/last name plus the tenant's
                                        // custom fields (including file uploads).
                                        const res = await fetch(cfg.otpRegisterUrl, {
                                            method: 'POST',
                                            headers: {
                                                'X-CSRF-TOKEN': cfg.csrf,
                                                'Accept': 'application/json',
                                            },
                                            body: new FormData(form),
                                        });
                                        const json = await res.json().catch(() => ({}));

                                        if (!res.ok || !json.success) {
                                            this.setAlert('error', json.message || 'ساخت حساب ناموفق بود.');
                                            if (json.message && json.message.includes('پایان رسید')) {
                                                this.backToIdentifier();
                                            }
                                            return;
                                        }

                                        window.location.href = json.redirect || cfg.dashboardUrl;
                                    } catch (e) {
                                        this.setAlert('error', 'خطای شبکه در ساخت حساب');
                                    } finally {
                                        this.loading = false;
                                    }
                                },

                                preparePasswordSubmit() {
                                    this.identifier = this.toEnglishDigits(this.identifier).trim();
                                },
                            };
                        }
                    </script>
                @endif

            </div>
        </div>
    </div>
