@php
    $isSignupForm = $step === 'profile' || ($step === 'password' && $isNew);
    $cardTitle = match (true) {
        $step === 'code' => 'تایید شماره موبایل',
        $isSignupForm => 'ساخت حساب جدید',
        default => 'ورود به حساب',
    };
    $codeLengthDigits = str_replace(array_map('strval', range(0, 9)), ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], (string) $codeLength);
    $signupIntent = request()->query('intent') === 'signup';
    $authTenantBrand = '';
    $authTenantLogo = '';
    try {
        $tm = app(\App\Tenancy\TenantManager::class);
        if ($tm->hasTenant()) {
            $t = $tm->getTenant();
            $tb = is_array($t->branding) ? $t->branding : [];
            $authTenantBrand = trim((string) ($tb['brand_title'] ?? '')) ?: (string) ($t->name ?? '');
            $logo = trim((string) ($tb['brand_logo'] ?? ''));
            if ($logo !== '') {
                $authTenantLogo = preg_match('#^https?://#i', $logo) ? $logo : asset('storage/' . ltrim($logo, '/'));
            }
        }
    } catch (\Throwable) {
    }
@endphp

<div class="auth-wrap">
    @include('partials.mobile-validation')
    <div class="auth-head">
        <img class="auth-logo" src="{{ $authTenantLogo !== '' ? $authTenantLogo : asset('themes/yekja-website/images/icon-512x512.webp') }}" alt="{{ $authTenantBrand !== '' ? $authTenantBrand : 'لوگوی یکجا' }}" width="64" height="64" />
        <h1 class="section-h2">{{ $signupIntent ? 'ثبت‌نام' : 'ورود یا ثبت‌نام' }} در {{ $authTenantBrand !== '' ? $authTenantBrand : 'یکجا' }}</h1>
        @if($signupIntent && $step === 'identifier')
            <p class="auth-sub">
                {{ ['email' => 'برای ساخت حساب جدید، ایمیل خود را وارد کنید.', 'mobile' => 'برای ساخت حساب جدید، شماره موبایل خود را وارد کنید.'][$method] ?? 'برای ساخت حساب جدید، شماره موبایل یا ایمیل خود را وارد کنید.' }}
            </p>
        @endif
    </div>

    <div class="auth-card">

        @if ($step !== 'identifier')
            <div class="auth-card-top">
                <button type="button" class="icon-btn" wire:click="backToIdentifier" aria-label="بازگشت">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
                <h2 class="title-md">{{ $cardTitle }}</h2>
            </div>
        @endif

        {{-- Password-step errors sit under the password field instead --}}
        @if ($error && $step !== 'password')
            <div class="auth-alert auth-alert-danger">
                <svg width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ $error }}</span>
            </div>
        @endif

        @if ($notice)
            <div class="auth-alert auth-alert-success">{{ $notice }}</div>
        @endif

        @if ($devHint)
            <div class="auth-alert auth-alert-warning">
                کد تست (فقط محیط توسعه): <span class="en" style="font-weight:800;">{{ $devHint }}</span>
            </div>
        @endif

        {{-- Step 1: identifier --}}
        @if ($step === 'identifier')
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
                <form wire:submit="submitIdentifier" class="yk-form-grid">
                    <div class="yk-field">
                        <label for="identifier">{{ ['mobile' => 'شماره موبایل', 'email' => 'ایمیل'][$method] ?? 'شماره موبایل یا ایمیل' }}</label>
                        <input id="identifier" x-ref="identifierInput" class="yk-input" type="{{ $method === 'email' ? 'email' : 'text' }}" dir="ltr"
                               inputmode="{{ $method === 'mobile' ? 'tel' : ($method === 'email' ? 'email' : 'text') }}"
                               wire:model="identifier" autofocus autocomplete="username"
                               @input="val = $event.target.value"
                               :style="mobileState() === 'invalid' ? 'border-color:#fb7185;box-shadow:0 0 0 3px rgba(244,63,94,.12);' : (mobileState() === 'valid' ? 'border-color:#34d399;' : '')"
                               placeholder="{{ ['mobile' => '09123456789', 'email' => 'you@example.com'][$method] ?? '09123456789 یا you@example.com' }}" />
                        <p x-show="mobileState() === 'invalid'" x-cloak class="auth-error">
                            فرمت شماره موبایل صحیح نیست. شماره باید ۱۱ رقمی و با ۰۹ شروع شود (مثلاً 09123456789).
                        </p>
                        @error('identifier') <p class="auth-error">{{ $message }}</p> @enderror
                    </div>

                    <button type="submit" id="auth-identifier-submit" class="btn btn-gold auth-submit" wire:loading.attr="disabled">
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
            <div class="yk-form-grid">
                <div class="auth-identity">
                    <button type="button" class="auth-edit" wire:click="backToIdentifier" aria-label="ویرایش شماره">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </button>
                    <span class="en">{{ $identifier }}</span>
                </div>

                <p class="auth-center auth-hint">نحوه ورود خود را انتخاب کنید.</p>

                <button type="button" id="auth-method-otp" wire:click="chooseMethod('otp')" wire:loading.attr="disabled"
                        class="{{ $mode === 'otp' ? 'btn btn-gold' : 'btn btn-ghost' }} auth-submit">
                    دریافت کد پیامکی
                </button>
                <button type="button" id="auth-method-password" wire:click="chooseMethod('password')" wire:loading.attr="disabled"
                        class="{{ $mode === 'password' ? 'btn btn-gold' : 'btn btn-ghost' }} auth-submit">
                    ورود با رمز عبور
                </button>
            </div>
        @endif

        {{-- Step 2: OTP code --}}
        @if ($step === 'code')
            <form wire:submit="verifyCode" class="yk-form-grid">
                <div class="auth-identity">
                    <button type="button" class="auth-edit" wire:click="backToIdentifier" aria-label="ویرایش شماره">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </button>
                    <span class="en">{{ $identifier }}</span>
                </div>

                <div class="yk-field">
                    <label for="code">کد تایید {{ $codeLengthDigits }} رقمی</label>
                    {{-- One real input behind six slots (input-otp pattern): paste and SMS autofill keep working --}}
                    <div class="auth-otp" dir="ltr"
                         x-data="{ v: @js($code), focused: false, sent: false }"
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
                    @error('code') <p class="auth-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-gold auth-submit" wire:loading.attr="disabled">
                    <span wire:loading.remove>تایید و ادامه</span>
                    <span wire:loading>در حال بررسی...</span>
                </button>

                {{-- Countdown from the OTP resend interval setting; the button returns when it ends --}}
                <div class="auth-center auth-hint" wire:key="resend-{{ $sentCount }}"
                     x-data="{ left: {{ (int) $resendIn }}, t: null,
                               init() { this.t = setInterval(() => { if (--this.left <= 0) clearInterval(this.t) }, 1000) },
                               destroy() { clearInterval(this.t) } }">
                    <span x-show="left > 0">ارسال مجدد کد تا <b class="num" x-text="Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0')"></b> دیگر</span>
                    <button type="button" class="auth-link" x-show="left <= 0" x-cloak wire:click="resend" wire:loading.attr="disabled">ارسال مجدد کد</button>
                </div>

                @if ($canUsePassword)
                    <p class="auth-center auth-hint">
                        <button type="button" id="auth-switch-password" class="auth-link" wire:click="usePassword">ورود با رمز عبور</button>
                    </p>
                @endif
            </form>
        @endif

        {{-- Step 3: new account profile (mobile sign-up) --}}
        @if ($step === 'profile')
            <form wire:submit="completeSignup" class="yk-form-grid">
                <div class="yk-field">
                    <label for="name">نام و نام خانوادگی</label>
                    <input id="name" class="yk-input" type="text" wire:model="name" autofocus autocomplete="name" />
                    @error('name') <p class="auth-error">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="auth-check">
                        <input type="checkbox" wire:model="terms" />
                        <span>قوانین و شرایط استفاده را خوانده‌ام و می‌پذیرم.</span>
                    </label>
                    @error('terms') <p class="auth-error">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="btn btn-gold auth-submit" wire:loading.attr="disabled">
                    <span wire:loading.remove>ساخت حساب</span>
                    <span wire:loading>در حال ساخت حساب...</span>
                </button>
            </form>
        @endif

        {{-- E-mail, existing account: password login (Fortify) --}}
        @if ($step === 'password' && !$isNew)
            <form method="POST" action="{{ route('login') }}" class="yk-form-grid"
                  onsubmit="this.querySelector('[type=submit]').disabled = true">
                @csrf
                <div class="auth-identity">
                    <button type="button" class="auth-edit" wire:click="backToIdentifier" aria-label="{{ ['email' => 'ویرایش ایمیل', 'mobile' => 'ویرایش شماره موبایل'][$method] ?? 'ویرایش شماره موبایل یا ایمیل' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </button>
                    <span class="en">{{ $identifier }}</span>
                </div>
                <input type="hidden" name="email" value="{{ $identifier }}">

                <div class="yk-field">
                    <label for="password">رمز عبور</label>
                    <input id="password" class="yk-input" type="password" name="password" dir="ltr"
                           required autofocus autocomplete="current-password" />
                    @if ($error) <p class="auth-error">{{ $error }}</p> @endif
                </div>

                <label for="remember" class="auth-check">
                    <input id="remember" type="checkbox" name="remember" />
                    <span>مرا به خاطر بسپار</span>
                </label>

                <button type="submit" class="btn btn-gold auth-submit">ورود به سیستم</button>

                @if ($smsAvailable && $method !== 'email' && \App\Auth\AuthMethod::isMobile($identifier))
                    <p class="auth-center auth-hint">
                        <button type="button" id="auth-switch-otp" class="auth-link" wire:click="useOtp">ورود با کد پیامکی</button>
                    </p>
                @endif
            </form>
        @endif

        {{-- E-mail, no account yet: sign-up (posts to /register) --}}
        @if ($step === 'password' && $isNew)
            <form method="POST" action="{{ route('register') }}" class="yk-form-grid"
                  onsubmit="this.querySelector('[type=submit]').disabled = true">
                @csrf
                <input type="hidden" name="_auth_signup" value="1">
                <input type="hidden" name="role" value="{{ $signupRole }}">
                <div class="auth-identity">
                    <button type="button" class="auth-edit" wire:click="backToIdentifier" aria-label="{{ ['email' => 'ویرایش ایمیل', 'mobile' => 'ویرایش شماره موبایل'][$method] ?? 'ویرایش شماره موبایل یا ایمیل' }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                    </button>
                    <span class="en">{{ $identifier }}</span>
                </div>
                <input type="hidden" name="email" value="{{ $identifier }}">
                @if ($signupErrors['email'] ?? $signupErrors['role'] ?? null)
                    <p class="auth-error" style="margin-top:-6px;">{{ $signupErrors['email'] ?? $signupErrors['role'] }}</p>
                @endif

                <div class="yk-field">
                    <label for="su-name">نام و نام خانوادگی</label>
                    <input id="su-name" class="yk-input" type="text" name="name" value="{{ $name }}" required autofocus autocomplete="name" />
                    @if ($signupErrors['name'] ?? null) <p class="auth-error">{{ $signupErrors['name'] }}</p> @endif
                </div>

                <div class="yk-field">
                    <label for="su-password">رمز عبور</label>
                    <input id="su-password" class="yk-input" type="password" name="password" dir="ltr" required autocomplete="new-password" />
                    @if ($signupErrors['password'] ?? null) <p class="auth-error">{{ $signupErrors['password'] }}</p> @endif
                </div>

                <div class="yk-field">
                    <label for="su-password2">تکرار رمز عبور</label>
                    <input id="su-password2" class="yk-input" type="password" name="password_confirmation" dir="ltr" required autocomplete="new-password" />
                </div>

                <label class="auth-check">
                    <input type="checkbox" required />
                    <span>قوانین و شرایط استفاده را خوانده‌ام و می‌پذیرم.</span>
                </label>

                <button type="submit" class="btn btn-gold auth-submit">ساخت حساب</button>
            </form>
        @endif
    </div>
</div>
