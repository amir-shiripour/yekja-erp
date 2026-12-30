@php
    $codeLengthDigits = str_replace(array_map('strval', range(0, 9)), ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'], (string) $codeLength);
@endphp
<div class="flex min-h-screen flex-col items-center justify-center bg-gray-50 p-6 dark:bg-gray-950 font-sans" dir="rtl">
    <div class="mb-8 text-center">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-600 text-white shadow-lg shadow-indigo-600/20">
            <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
            </svg>
        </div>
        <h2 class="mt-4 text-2xl font-bold text-gray-900 dark:text-white">ورود یا ساخت حساب</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            @if ($method === 'email')
                با ایمیل و رمز عبور خود وارد شوید. اگر حساب ندارید، همین‌جا ساخته می‌شود.
            @elseif ($method === 'mobile')
                با شماره موبایل خود وارد شوید. اگر حساب ندارید، همین‌جا ساخته می‌شود.
            @else
                با شماره موبایل یا ایمیل خود وارد شوید. اگر حساب ندارید، همین‌جا ساخته می‌شود.
            @endif
        </p>
    </div>

    <div class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl shadow-gray-200/50 dark:bg-gray-900 dark:shadow-none border border-gray-100 dark:border-gray-800">

        @if ($error)
            <div class="mb-6 rounded-xl bg-red-50 p-4 text-sm text-red-600 dark:bg-red-900/20 dark:text-red-400 border border-red-100 dark:border-red-900/30 flex items-start gap-2">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <span>{{ $error }}</span>
            </div>
        @endif

        @if ($notice)
            <div class="mb-6 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/30">
                {{ $notice }}
            </div>
        @endif

        @if ($devHint)
            <div class="mb-6 rounded-xl bg-amber-50 p-3 text-xs text-amber-700 dark:bg-amber-900/20 dark:text-amber-300 border border-amber-100 dark:border-amber-900/30">
                کد تست (فقط محیط توسعه): <span class="font-mono font-bold dir-ltr inline-block">{{ $devHint }}</span>
            </div>
        @endif

        {{-- Step 1: identifier --}}
        @if ($step === 'identifier')
            @include('partials.mobile-validation')
            <div x-data="{
                    val: @js($identifier),
                    attempted: false,
                    isMobileInput() {
                        if (@js($method) === 'email') return false;
                        if (@js($method) === 'mobile') return true;
                        const v = (this.val || '').trim();
                        return v !== '' && !v.includes('@');
                    },
                    mobileState() {
                        if (!this.isMobileInput()) return 'neutral';
                        const v = (this.val || '').trim();
                        if (window.IrMobile.isValid(v)) return 'valid';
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
                    <label for="identifier" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                        {{ ['email' => 'ایمیل', 'mobile' => 'شماره موبایل'][$method] ?? 'شماره موبایل یا ایمیل' }}
                    </label>
                    <div class="relative">
                        <input id="identifier"
                               x-ref="identifierInput"
                               type="{{ $method === 'email' ? 'email' : 'text' }}"
                               dir="ltr"
                               inputmode="{{ ['email' => 'email', 'mobile' => 'tel'][$method] ?? 'text' }}"
                               wire:model="identifier"
                               autofocus
                               autocomplete="username"
                               @input="val = $event.target.value"
                               :style="mobileState() === 'invalid' ? 'border-color: #fb7185; box-shadow: 0 0 0 3px rgba(244, 63, 94, 0.12);' : (mobileState() === 'valid' ? 'border-color: #34d399;' : '')"
                               placeholder="{{ ['email' => 'you@example.com', 'mobile' => '09123456789'][$method] ?? '09123456789 یا you@example.com' }}"
                               class="block w-full rounded-xl border-gray-200 bg-gray-50 py-3 pr-4 pl-10 text-sm text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-800 dark:text-white"/>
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

                <button type="submit" id="auth-identifier-submit"
                        wire:loading.attr="disabled"
                        class="w-full rounded-xl bg-indigo-600 py-3 px-4 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 transition-all disabled:opacity-50">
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
                <div class="rounded-xl bg-gray-50 dark:bg-gray-800/60 p-3 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between">
                    <div class="text-sm font-bold text-gray-900 dark:text-white dir-ltr font-sans">{{ $identifier }}</div>
                    <button type="button" wire:click="backToIdentifier"
                            class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-700">
                        تغییر شماره
                    </button>
                </div>

                <p class="text-sm text-gray-600 dark:text-gray-300">
                    نحوه ورود خود را انتخاب کنید.
                </p>

                <button type="button" id="auth-method-otp" wire:click="chooseMethod('otp')" wire:loading.attr="disabled"
                        class="w-full rounded-xl py-3 px-4 text-sm font-semibold transition-all disabled:opacity-50 {{ $mode === 'otp' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500' : 'border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                    دریافت کد پیامکی
                </button>

                <button type="button" id="auth-method-password" wire:click="chooseMethod('password')" wire:loading.attr="disabled"
                        class="w-full rounded-xl py-3 px-4 text-sm font-semibold transition-all disabled:opacity-50 {{ $mode === 'password' ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500' : 'border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700' }}">
                    ورود با رمز عبور
                </button>
            </div>
        @endif

        {{-- Step 2: OTP code --}}
        @if ($step === 'code')
            <form wire:submit="verifyCode" class="space-y-5" x-data="{ sent: false }">
                <div class="rounded-xl bg-gray-50 dark:bg-gray-800/60 p-3 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between">
                    <div class="text-sm font-bold text-gray-900 dark:text-white dir-ltr font-sans">{{ $identifier }}</div>
                    <button type="button" wire:click="backToIdentifier"
                            class="text-xs font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-700">
                        تغییر شماره
                    </button>
                </div>

                <div>
                    <label for="code" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                        کد تایید {{ $codeLengthDigits }} رقمی
                    </label>
                    <input id="code"
                           type="text"
                           inputmode="numeric"
                           maxlength="{{ $codeLength }}"
                           wire:model="code"
                           x-on:input="const v = $el.value = $el.value.replace(/\D/g, '').slice(0, {{ $codeLength }}); $wire.code = v; if (v.length === {{ $codeLength }} && !sent) { sent = true; $wire.verifyCode().then(() => { if ($wire.step === 'code') { sent = false; $el.value = ''; $wire.code = ''; $el.focus(); } }); } else if (v.length < {{ $codeLength }}) { sent = false; }"
                           autofocus
                           autocomplete="one-time-code"
                           placeholder="{{ str_repeat('•', $codeLength) }}"
                           class="block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-center text-lg font-bold tracking-[0.4em] text-gray-900 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-800 dark:text-white dir-ltr font-sans"/>
                    @error('code')
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full rounded-xl bg-indigo-600 py-3 px-4 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 transition-all disabled:opacity-50">
                    <span wire:loading.remove>تایید و ادامه</span>
                    <span wire:loading>در حال بررسی...</span>
                </button>

                <div class="text-center text-xs text-gray-500 dark:text-gray-400">
                    <button type="button" wire:click="resend" wire:loading.attr="disabled"
                            class="font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 disabled:opacity-40">
                        ارسال مجدد کد
                    </button>
                    @if ($resendIn > 0)
                        <span class="mr-1">(هر {{ $resendIn }} ثانیه یک بار)</span>
                    @endif
                </div>

                @if ($canUsePassword)
                    <div class="border-t border-gray-100 dark:border-gray-800 pt-4 text-center">
                        <button type="button" id="auth-switch-password" wire:click="usePassword"
                                class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">
                            ورود با رمز عبور
                        </button>
                    </div>
                @endif
            </form>
        @endif

        {{-- Step 3: new account profile --}}
        @if ($step === 'profile')
            <form wire:submit="completeSignup" class="space-y-5">
                <div>
                    <label for="name" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                        نام و نام خانوادگی
                    </label>
                    <input id="name"
                           type="text"
                           wire:model="name"
                           autofocus
                           autocomplete="name"
                           class="block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-800 dark:text-white"/>
                    @error('name')
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" wire:model="terms"
                           class="mt-1 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"/>
                    <span class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                        قوانین و شرایط استفاده را خوانده‌ام و می‌پذیرم.
                    </span>
                </label>
                @error('terms')
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror

                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full rounded-xl bg-indigo-600 py-3 px-4 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 transition-all disabled:opacity-50">
                    <span wire:loading.remove>ساخت حساب</span>
                    <span wire:loading>در حال ساخت حساب...</span>
                </button>
            </form>
        @endif

        {{-- E-mail, no account yet: sign-up posts to /register --}}
        @if ($step === 'password' && $isNew)
            <form method="POST" action="{{ route('register') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="_auth_signup" value="1">
                <input type="hidden" name="role" value="{{ $signupRole }}">
                <input type="hidden" name="email" value="{{ $identifier }}">

                @if ($signupErrors['email'] ?? $signupErrors['role'] ?? null)
                    <p class="text-xs text-red-600 dark:text-red-400">{{ $signupErrors['email'] ?? $signupErrors['role'] }}</p>
                @endif

                <div>
                    <label for="su-name" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1.5">نام و نام خانوادگی</label>
                    <input id="su-name" type="text" name="name" value="{{ $name }}" required autofocus autocomplete="name"
                           class="block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-800 dark:text-white"/>
                    @if ($signupErrors['name'] ?? null)
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $signupErrors['name'] }}</p>
                    @endif
                </div>

                <div>
                    <label for="su-password" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1.5">رمز عبور</label>
                    <input id="su-password" type="password" name="password" required autocomplete="new-password" dir="ltr"
                           class="block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-800 dark:text-white"/>
                    @if ($signupErrors['password'] ?? null)
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $signupErrors['password'] }}</p>
                    @endif
                </div>

                <div>
                    <label for="su-password2" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1.5">تکرار رمز عبور</label>
                    <input id="su-password2" type="password" name="password_confirmation" required autocomplete="new-password" dir="ltr"
                           class="block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-800 dark:text-white"/>
                </div>

                <label class="flex items-start gap-2 cursor-pointer">
                    <input type="checkbox" required class="mt-1 h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"/>
                    <span class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">قوانین و شرایط استفاده را خوانده‌ام و می‌پذیرم.</span>
                </label>

                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full rounded-xl bg-indigo-600 py-3 px-4 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 transition-all disabled:opacity-50">
                    ساخت حساب
                </button>
            </form>
        @endif

        {{-- Email: password form (Fortify) --}}
        @if ($step === 'password' && !$isNew)
            <form method="POST" action="{{ route('login') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="email" value="{{ $identifier }}">

                <div>
                    <label for="password" class="block text-sm font-bold text-gray-700 dark:text-gray-300 mb-1.5">
                        رمز عبور
                    </label>
                    <input id="password"
                           type="password"
                           name="password"
                           required
                           autofocus
                           autocomplete="current-password"
                           class="block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-800 dark:text-white dir-ltr font-sans"/>
                    @error('email')
                        <p class="mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between">
                    <label for="remember" class="flex items-center gap-2 cursor-pointer">
                        <input id="remember" type="checkbox" name="remember"
                               class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700"/>
                        <span class="text-sm text-gray-600 dark:text-gray-400">مرا به خاطر بسپار</span>
                    </label>

                    @if (Route::has('password.request'))
                        <a class="text-sm font-medium text-indigo-600 hover:text-indigo-500 dark:text-indigo-400"
                           href="{{ route('password.request') }}">
                            فراموشی رمز عبور؟
                        </a>
                    @endif
                </div>

                <button type="submit"
                        class="w-full rounded-xl bg-indigo-600 py-3 px-4 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 transition-all">
                    ورود به سیستم
                </button>

                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 text-center space-y-2">
                    @if ($smsAvailable && $method !== 'email' && \App\Auth\AuthMethod::isMobile($identifier))
                        <button type="button" id="auth-switch-otp" wire:click="useOtp"
                                class="text-sm font-medium text-indigo-600 hover:text-indigo-700 dark:text-indigo-400">
                            ورود یا ثبت‌نام با کد پیامکی
                        </button>
                    @endif

                    @if ($identifier !== '')
                        <button type="button" wire:click="backToIdentifier"
                                class="block w-full text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400">
                            {{ ['email' => 'تغییر ایمیل', 'mobile' => 'تغییر شماره موبایل'][$method] ?? 'تغییر شماره موبایل یا ایمیل' }}
                        </button>
                    @endif
                </div>
            </form>
        @endif
    </div>

    <p class="mt-6 text-center text-sm text-gray-500 dark:text-gray-400 font-sans">
        &copy; {{ date('Y') }} تمامی حقوق محفوظ است.
    </p>
</div>
