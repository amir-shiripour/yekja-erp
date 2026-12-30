@php
    $isSignupForm = $step === 'profile' || ($step === 'password' && $isNew);
    $signupIntent = request()->query('intent') === 'signup';
    $cardTitle = match (true) {
        $step === 'code' => 'تایید شماره موبایل',
        $isSignupForm => 'ساخت حساب جدید',
        default => 'ورود به حساب',
    };
    $codeLengthDigits = str_replace(array_map('strval', range(0, 9)), ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], (string) $codeLength);
    $brand = \App\Support\TenantBranding::resolve();
    $authBrand = $brand['brandTitle'];
    $authLogo = $brand['brandLogoUrl'];

    $inputClass = 'block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 placeholder-gray-500 transition-all focus:border-(--portal-primary) focus:bg-white focus:ring-2 focus:ring-(--portal-primary)/25 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder-gray-400 dark:focus:bg-gray-900';
    $btnClass = 'flex w-full items-center justify-center gap-2 rounded-xl bg-(--portal-primary) py-3 px-4 text-sm font-semibold text-(--portal-on-primary) shadow-lg shadow-(--portal-primary)/25 transition-all hover:bg-(--portal-primary-strong) focus:outline-none focus:ring-2 focus:ring-(--portal-primary)/40 focus:ring-offset-2 disabled:opacity-50 dark:focus:ring-offset-gray-900';
    $labelClass = 'mb-1.5 block text-sm font-bold text-gray-700 dark:text-gray-300';
    $alertDanger = 'mb-5 flex items-start gap-2 rounded-xl border border-red-100 bg-red-50 p-4 text-sm text-red-600 dark:border-red-900/30 dark:bg-red-900/20 dark:text-red-400';
    $alertSuccess = 'mb-5 rounded-xl border border-emerald-100 bg-emerald-50 p-4 text-sm text-emerald-700 dark:border-emerald-900/30 dark:bg-emerald-900/20 dark:text-emerald-400';
    $alertWarning = 'mb-5 rounded-xl border border-amber-100 bg-amber-50 p-3 text-xs text-amber-700 dark:border-amber-900/30 dark:bg-amber-900/20 dark:text-amber-300';
    $iconBtnClass = 'grid size-11 shrink-0 place-items-center rounded-[10px] border border-gray-200 bg-transparent text-gray-500 transition-colors hover:border-gray-300 hover:bg-gray-50 hover:text-gray-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:border-gray-700 dark:text-gray-400 dark:hover:border-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-100';
@endphp

<div class="font-sans" dir="rtl">
    {{-- Card header: logo + title (like the yekja auth head, portal styled) --}}
    <div class="mb-6 text-center">
        @if($authLogo)
            <img src="{{ $authLogo }}" alt="{{ $authBrand }}" width="64" height="64"
                 class="mx-auto size-16 rounded-2xl object-cover shadow-(--portal-shadow)" />
        @else
            <span class="mx-auto grid size-16 place-items-center rounded-2xl bg-(--portal-primary) text-(--portal-on-primary) shadow-(--portal-shadow)" aria-hidden="true">
                <svg class="size-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                </svg>
            </span>
        @endif
        <h1 class="mt-4 text-xl font-black text-gray-900 dark:text-gray-50">
            {{ $signupIntent ? 'ثبت‌نام' : 'ورود یا ثبت‌نام' }} در {{ $authBrand }}
        </h1>
        @if($signupIntent && $step === 'identifier')
            <p class="mt-1.5 text-xs leading-6 text-gray-600 dark:text-gray-400">
                {{ ['email' => 'برای ساخت حساب جدید، ایمیل خود را وارد کنید.', 'mobile' => 'برای ساخت حساب جدید، شماره موبایل خود را وارد کنید.'][$method] ?? 'برای ساخت حساب جدید، شماره موبایل یا ایمیل خود را وارد کنید.' }}
            </p>
        @endif
    </div>

    <div class="rounded-(--portal-radius) border border-gray-100 bg-white p-5 shadow-(--portal-shadow) sm:p-7 dark:border-gray-800 dark:bg-gray-900">
        @if ($step !== 'identifier')
            <div class="mb-5 flex items-center gap-2 border-b border-gray-100 pb-4 dark:border-gray-800">
                <button type="button" wire:click="backToIdentifier" class="{{ $iconBtnClass }}" aria-label="بازگشت">
                    <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                </button>
                <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">{{ $cardTitle }}</h2>
            </div>
        @endif

        {{-- Password-step errors sit under the password field instead --}}
        @if ($error && $step !== 'password')
            <div class="{{ $alertDanger }}">
                <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ $error }}</span>
            </div>
        @endif

        @if ($notice)
            <div class="{{ $alertSuccess }}">{{ $notice }}</div>
        @endif

        @if ($devHint)
            <div class="{{ $alertWarning }}">
                کد تست (فقط محیط توسعه): <span class="inline-block font-mono font-bold dir-ltr">{{ $devHint }}</span>
            </div>
        @endif

        {{-- Step 1: identifier --}}
        @if ($step === 'identifier')
            @include('partials.mobile-validation')
            {{-- Mobile regex validation via shared window.IrMobile; capture on wrapper beats Livewire's submit listener --}}
            <div x-data="{
                    val: @js($identifier),
                    attempted: false,
                    isMobileInput() {
                        const v = (this.val || '').trim();
                        if (@js($method) === 'mobile') return true;
                        return v !== '' && !v.includes('@');
                    },
                    mobileState() {
                        if (!this.isMobileInput()) return 'neutral';
                        const v = (this.val || '').trim();
                        if (window.IrMobile.isValid(v)) return 'valid';
                        // خطا فقط پس از تلاش برای ارسال فرم نمایش داده شود، نه هنگام تایپ
                        if (this.attempted) return 'invalid';
                        return 'neutral';
                    },
                    validateSubmit(e) {
                        this.val = this.$refs.identifierInput.value;
                        if (this.isMobileInput() && !window.IrMobile.isValid(this.val)) {
                            this.attempted = true;
                            e.preventDefault();
                            e.stopPropagation();
                        }
                    }
                 }"
                 @submit.capture="validateSubmit($event)">
            <form wire:submit="submitIdentifier" class="space-y-5">
                <div>
                    <label for="identifier" class="{{ $labelClass }}">{{ ['mobile' => 'شماره موبایل', 'email' => 'ایمیل'][$method] ?? 'شماره موبایل یا ایمیل' }}</label>
                    <div class="relative">
                        <input id="identifier" x-ref="identifierInput" type="{{ $method === 'email' ? 'email' : 'text' }}" dir="ltr"
                               inputmode="{{ $method === 'mobile' ? 'tel' : ($method === 'email' ? 'email' : 'text') }}"
                               wire:model="identifier" autofocus autocomplete="username"
                               @input="val = $event.target.value"
                               :style="mobileState() === 'invalid' ? 'border-color: #fb7185; box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.12);' : (mobileState() === 'valid' ? 'border-color: #34d399;' : '')"
                               placeholder="{{ ['mobile' => '09123456789', 'email' => 'you@example.com'][$method] ?? '09123456789 یا you@example.com' }}"
                               class="{{ $inputClass }} dir-ltr pr-4 pl-10" />
                        <div x-show="mobileState() === 'valid'" x-cloak class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-emerald-500">
                            <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                    </div>
                    <p x-show="mobileState() === 'invalid'" x-cloak class="mt-2 text-xs font-semibold text-rose-600 dark:text-rose-400">
                        فرمت شماره موبایل صحیح نیست. شماره باید ۱۱ رقمی و با ۰۹ شروع شود (مثلاً 09123456789).
                    </p>
                    @error('identifier')
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" id="auth-identifier-submit" wire:loading.attr="disabled" class="{{ $btnClass }}">
                    <span wire:loading.remove>ادامه</span>
                    <span wire:loading>در حال بررسی...</span>
                </button>
            </form>
            <script>
                (function () {
                    var els = ['identifier', 'auth-identifier-submit'];
                    var setDisabled = function (v) {
                        els.forEach(function (id) {
                            var el = document.getElementById(id);
                            if (el) el.disabled = v;
                        });
                    };
                    setDisabled(true);
                    var enable = function () {
                        setTimeout(function () { setDisabled(false); }, 100);
                    };
                    if (window.Livewire) { enable(); return; }
                    document.addEventListener('livewire:init', enable, { once: true });
                })();
            </script>
            </div>
        @endif

        {{-- Step 1b: choose password or SMS code for a mobile number --}}
        @if ($step === 'method')
            <div class="space-y-4">
                <div class="flex items-center gap-2 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2.5 dark:border-gray-700/60 dark:bg-gray-800/60">
                    <button type="button" wire:click="backToIdentifier" class="{{ $iconBtnClass }} !size-7" aria-label="ویرایش شماره">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </button>
                    <span class="min-w-0 flex-1 truncate font-sans text-sm font-bold text-gray-900 dir-ltr dark:text-white">{{ $identifier }}</span>
                </div>

                <p class="text-center text-xs leading-5 text-gray-600 dark:text-gray-400">
                    نحوه ورود خود را انتخاب کنید.
                </p>

                <button type="button" id="auth-method-otp" wire:click="chooseMethod('otp')" wire:loading.attr="disabled"
                        class="{{ $mode === 'otp' ? $btnClass : 'flex w-full items-center justify-center rounded-xl border border-gray-200 bg-white py-3 px-4 text-sm font-semibold text-gray-700 transition-all hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }}">
                    دریافت کد پیامکی
                </button>

                <button type="button" id="auth-method-password" wire:click="chooseMethod('password')" wire:loading.attr="disabled"
                        class="{{ $mode === 'password' ? $btnClass : 'flex w-full items-center justify-center rounded-xl border border-gray-200 bg-white py-3 px-4 text-sm font-semibold text-gray-700 transition-all hover:bg-gray-50 disabled:opacity-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700' }}">
                    ورود با رمز عبور
                </button>
            </div>
        @endif

        {{-- Step 2: OTP code --}}
        @if ($step === 'code')
            <form wire:submit="verifyCode" class="space-y-5"
                  x-data="{ v: @js($code), focused: false, sent: false }">
                <div class="flex items-center gap-2 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2.5 dark:border-gray-700/60 dark:bg-gray-800/60">
                    <button type="button" wire:click="backToIdentifier" class="{{ $iconBtnClass }} !size-7" aria-label="ویرایش شماره">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </button>
                    <span class="min-w-0 flex-1 truncate font-sans text-sm font-bold text-gray-900 dir-ltr dark:text-white">{{ $identifier }}</span>
                </div>

                <div>
                    <label for="code" class="{{ $labelClass }}">کد تایید {{ $codeLengthDigits }} رقمی</label>
                    {{-- One real input behind the slots (input-otp pattern): paste and SMS autofill keep working --}}
                    <div class="auth-otp" dir="ltr"
                         @click="$refs.otp.focus()">
                        <input id="code" x-ref="otp" type="text" inputmode="numeric" maxlength="{{ $codeLength }}"
                               autocomplete="one-time-code" autofocus spellcheck="false"
                               :value="v"
                               @focus="focused = true" @blur="focused = false"
                               @input="v = $el.value = $el.value.replace(/\D/g, '').slice(0, {{ $codeLength }}); $wire.code = v; if (v.length === {{ $codeLength }} && !sent) { sent = true; $wire.verifyCode().then(() => { if ($wire.step === 'code') { sent = false; v = ''; $el.value = ''; $el.focus(); } }); } else if (v.length < {{ $codeLength }}) { sent = false; }" />
                        @for ($i = 0; $i < $codeLength; $i++)
                            <div class="auth-otp-slot"
                                 :class="{ 'is-active': focused && Math.min(v.length, {{ $codeLength - 1 }}) === {{ $i }}, 'is-filled': v.length > {{ $i }} }">
                                <span x-text="v[{{ $i }}] ?? ''"></span>
                                <i class="auth-otp-caret" x-show="focused && v.length === {{ $i }}"></i>
                            </div>
                        @endfor
                    </div>
                    @error('code')
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" wire:loading.attr="disabled" class="{{ $btnClass }}">
                    <span wire:loading.remove>تایید و ادامه</span>
                    <span wire:loading>در حال بررسی...</span>
                </button>

                {{-- Countdown from the OTP resend interval setting; the button returns when it ends --}}
                <div class="text-center text-xs text-gray-600 dark:text-gray-400"
                     wire:key="resend-{{ $sentCount }}"
                     x-data="{ left: {{ (int) $resendIn }}, t: null,
                               init() { this.t = setInterval(() => { if (--this.left <= 0) clearInterval(this.t) }, 1000) },
                               destroy() { clearInterval(this.t) } }">
                    <span x-show="left > 0">ارسال مجدد کد تا <b class="font-bold text-gray-700 dark:text-gray-200" x-text="Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0')"></b> دیگر</span>
                    <button type="button" class="font-semibold text-(--portal-tint-ink) transition-opacity hover:opacity-80"
                            x-show="left <= 0" x-cloak wire:click="resend" wire:loading.attr="disabled">ارسال مجدد کد</button>
                </div>

                @if ($canUsePassword)
                    <div class="border-t border-gray-100 pt-3 text-center dark:border-gray-800">
                        <button type="button" id="auth-switch-password" wire:click="usePassword"
                                class="text-xs font-medium text-gray-600 transition-colors hover:text-gray-800 dark:text-gray-300 dark:hover:text-white dark:hover:text-gray-200">
                            ورود با رمز عبور
                        </button>
                    </div>
                @endif
            </form>
        @endif

        {{-- Step 3: new account profile (mobile sign-up) --}}
        @if ($step === 'profile')
            <form wire:submit="completeSignup" class="space-y-5">
                <div>
                    <label for="name" class="{{ $labelClass }}">نام و نام خانوادگی</label>
                    <input id="name" type="text" wire:model="name" autofocus autocomplete="name" class="{{ $inputClass }}" />
                    @error('name')
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex cursor-pointer items-start gap-2">
                    <input type="checkbox" wire:model="terms"
                           class="mt-1 h-4 w-4 rounded border-gray-300 text-(--portal-primary) focus:ring-(--portal-primary) dark:border-gray-600 dark:bg-gray-700" />
                    <span class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                        قوانین و شرایط استفاده را خوانده‌ام و می‌پذیرم.
                    </span>
                </label>
                @error('terms')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror

                <button type="submit" wire:loading.attr="disabled" class="{{ $btnClass }}">
                    <span wire:loading.remove>ساخت حساب</span>
                    <span wire:loading>در حال ساخت حساب...</span>
                </button>
            </form>
        @endif

        {{-- E-mail, existing account: password login (Fortify) --}}
        @if ($step === 'password' && !$isNew)
            <form method="POST" action="{{ route('login') }}" class="space-y-5"
                  onsubmit="this.querySelector('[type=submit]').disabled = true">
                @csrf
                <div class="flex items-center gap-2 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2.5 dark:border-gray-700/60 dark:bg-gray-800/60">
                    <button type="button" wire:click="backToIdentifier" class="{{ $iconBtnClass }} !size-7" aria-label="{{ ['email' => 'ویرایش ایمیل', 'mobile' => 'ویرایش شماره موبایل'][$method] ?? 'ویرایش شماره موبایل یا ایمیل' }}">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </button>
                    <span class="min-w-0 flex-1 truncate font-sans text-sm font-bold text-gray-900 dir-ltr dark:text-white">{{ $identifier }}</span>
                </div>
                <input type="hidden" name="email" value="{{ $identifier }}">

                <div>
                    <label for="password" class="{{ $labelClass }}">رمز عبور</label>
                    <input id="password" type="password" name="password" dir="ltr"
                           required autofocus autocomplete="current-password" class="{{ $inputClass }} dir-ltr" />
                    @if ($error) <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $error }}</p> @endif
                </div>

                <label for="remember" class="flex cursor-pointer items-center gap-2">
                    <input id="remember" type="checkbox" name="remember"
                           class="h-4 w-4 rounded border-gray-300 text-(--portal-primary) focus:ring-(--portal-primary) dark:border-gray-600 dark:bg-gray-700" />
                    <span class="text-sm text-gray-600 dark:text-gray-400">مرا به خاطر بسپار</span>
                </label>

                @if (Route::has('password.request'))
                    <div class="-mt-2 text-end">
                        <a class="text-sm font-medium text-(--portal-tint-ink) transition-opacity hover:opacity-80"
                           href="{{ route('password.request') }}">
                            فراموشی رمز عبور؟
                        </a>
                    </div>
                @endif

                <button type="submit" class="{{ $btnClass }}">ورود به سیستم</button>

                <div class="space-y-2 border-t border-gray-100 pt-4 text-center dark:border-gray-800">
                    @if ($smsAvailable && $mode !== 'otp' && $method !== 'email' && \App\Auth\AuthMethod::isMobile($identifier))
                        <button type="button" id="auth-switch-otp" wire:click="useOtp"
                                class="block w-full text-sm font-medium text-(--portal-tint-ink) transition-opacity hover:opacity-80">
                            ورود یا ثبت‌نام با کد پیامکی
                        </button>
                    @endif
                    @if ($passwordAvailable && $mode !== 'password' && $step === 'password')
                        <button type="button" wire:click="usePassword"
                                class="block w-full text-sm font-medium text-(--portal-tint-ink) transition-opacity hover:opacity-80">
                            ورود با رمز عبور
                        </button>
                    @endif
                    <button type="button" wire:click="backToIdentifier"
                            class="block w-full text-xs text-gray-600 transition-colors hover:text-gray-800 dark:text-gray-300 dark:hover:text-white dark:hover:text-gray-200">
                        {{ ['email' => 'تغییر ایمیل', 'mobile' => 'تغییر شماره موبایل'][$method] ?? 'تغییر شماره موبایل یا ایمیل' }}
                    </button>
                </div>
            </form>
        @endif

        {{-- E-mail, no account yet: sign-up (posts to /register) --}}
        @if ($step === 'password' && $isNew)
            <form method="POST" action="{{ route('register') }}" class="space-y-5"
                  onsubmit="this.querySelector('[type=submit]').disabled = true">
                @csrf
                <input type="hidden" name="_auth_signup" value="1">
                <input type="hidden" name="role" value="{{ $signupRole }}">
                <div class="flex items-center gap-2 rounded-xl border border-gray-100 bg-gray-50 px-3 py-2.5 dark:border-gray-700/60 dark:bg-gray-800/60">
                    <button type="button" wire:click="backToIdentifier" class="{{ $iconBtnClass }} !size-7" aria-label="{{ ['email' => 'ویرایش ایمیل', 'mobile' => 'ویرایش شماره موبایل'][$method] ?? 'ویرایش شماره موبایل یا ایمیل' }}">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </button>
                    <span class="min-w-0 flex-1 truncate font-sans text-sm font-bold text-gray-900 dir-ltr dark:text-white">{{ $identifier }}</span>
                </div>
                <input type="hidden" name="email" value="{{ $identifier }}">
                @if ($signupErrors['email'] ?? $signupErrors['role'] ?? null)
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $signupErrors['email'] ?? $signupErrors['role'] }}</p>
                @endif

                <div>
                    <label for="su-name" class="{{ $labelClass }}">نام و نام خانوادگی</label>
                    <input id="su-name" type="text" name="name" value="{{ $name }}" required autofocus autocomplete="name" class="{{ $inputClass }}" />
                    @if ($signupErrors['name'] ?? null) <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $signupErrors['name'] }}</p> @endif
                </div>

                <div>
                    <label for="su-password" class="{{ $labelClass }}">رمز عبور</label>
                    <input id="su-password" type="password" name="password" dir="ltr" required autocomplete="new-password" class="{{ $inputClass }} dir-ltr" />
                    @if ($signupErrors['password'] ?? null) <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $signupErrors['password'] }}</p> @endif
                </div>

                <div>
                    <label for="su-password2" class="{{ $labelClass }}">تکرار رمز عبور</label>
                    <input id="su-password2" type="password" name="password_confirmation" dir="ltr" required autocomplete="new-password" class="{{ $inputClass }} dir-ltr" />
                </div>

                <label class="flex cursor-pointer items-start gap-2">
                    <input type="checkbox" required
                           class="mt-1 h-4 w-4 rounded border-gray-300 text-(--portal-primary) focus:ring-(--portal-primary) dark:border-gray-600 dark:bg-gray-700" />
                    <span class="text-xs leading-relaxed text-gray-600 dark:text-gray-400">قوانین و شرایط استفاده را خوانده‌ام و می‌پذیرم.</span>
                </label>

                <button type="submit" class="{{ $btnClass }}">ساخت حساب</button>
            </form>
        @endif
    </div>
</div>
