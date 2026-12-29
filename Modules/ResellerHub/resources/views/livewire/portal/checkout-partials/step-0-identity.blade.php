@php
    $loginUrl = route('login', array_filter([
        'intent' => 'signup',
        'package' => $selectedPackageId,
        'period' => $billingPeriod,
    ]));
@endphp
<div class="mx-auto max-w-5xl sm:max-w-6xl rounded-3xl border border-indigo-100 dark:border-indigo-900/40 bg-white dark:bg-gray-900 p-5 sm:p-8 shadow-xl shadow-indigo-600/5 space-y-5">
    <div class="text-center">
        <h2 class="text-base sm:text-lg font-black text-gray-900 dark:text-white">اطلاعات خریدار</h2>
        <p class="mt-1 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
            @if($identityStage === 'mobile')
                برای ادامه، شماره موبایل خود را وارد کنید.
            @elseif($identityStage === 'code')
                کد تایید پیامک‌شده به شماره شما را وارد کنید.
            @else
                شماره موبایل شما تایید شد. نام و نام خانوادگی خود را وارد کنید.
            @endif
        </p>
    </div>

    @if($identityStage === 'mobile')
        @include('partials.mobile-validation')
        <div x-data="{
                val: @js($mobile),
                attempted: false,
                mobileState() {
                    const v = (this.val || '').trim();
                    if (v === '') return 'neutral';
                    if (window.IrMobile.isValid(v)) return 'valid';
                    if (this.attempted) return 'invalid';
                    return 'neutral';
                },
                validateSubmit(e) {
                    this.val = this.$refs.checkoutMobile.value;
                    if (!window.IrMobile.isValid(this.val)) {
                        this.attempted = true;
                        e.preventDefault();
                        e.stopPropagation();
                    }
                }
             }"
             @submit.capture="validateSubmit($event)">
        <form wire:submit.prevent="nextStep" class="space-y-4">
            <div>
                <label for="checkout-mobile" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">شماره موبایل <span class="text-red-500">*</span></label>
                <div dir="ltr" @if($errors->has('mobile')) data-invalid @endif
                     @class([
                         'flex items-center rounded-xl bg-gray-50 dark:bg-gray-800 border overflow-hidden',
                         'border-red-500 ring-1 ring-red-500/30' => $errors->has('mobile'),
                         'border-gray-200 dark:border-gray-700' => !$errors->has('mobile'),
                     ])>
                    <input id="checkout-mobile" type="tel" inputmode="numeric" autocomplete="tel"
                           x-ref="checkoutMobile"
                           wire:model="mobile" placeholder="09xxxxxxxxx"
                           @input="val = $event.target.value"
                           :style="mobileState() === 'invalid' ? 'box-shadow: inset 0 0 0 1px #fb7185;' : ''"
                           class="flex-1 min-w-0 px-4 py-3 bg-transparent border-0 text-sm text-left focus:ring-0 text-gray-900 dark:text-white placeholder-gray-400">
                </div>
                <p x-show="mobileState() === 'invalid'" x-cloak class="mt-2 text-xs font-semibold text-rose-600 dark:text-rose-400">
                    فرمت شماره موبایل صحیح نیست. شماره باید ۱۱ رقمی و با ۰۹ شروع شود (مثلاً 09123456789).
                </p>
                @error('mobile')
                    <div data-invalid class="mt-2 rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200 flex flex-wrap items-center gap-2">
                        <span>{{ $message }}</span>
                        @if($mobileExists)
                            <a href="{{ $loginUrl }}" class="underline">ورود به حساب کاربری</a>
                        @endif
                    </div>
                @enderror
            </div>
            @error('identity')
                <div data-invalid class="rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200">{{ $message }}</div>
            @enderror
            <button type="submit" id="checkout-mobile-submit" wire:loading.attr="disabled"
                    class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-500 py-3.5 text-sm font-black text-white transition-colors disabled:opacity-60 cursor-pointer">
                ادامه
            </button>
        </form>
        <script>
            (function () {
                var els = ['checkout-mobile', 'checkout-mobile-submit'];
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
    @elseif($identityStage === 'code')
        @if($otpDevHint)
            <div class="rounded-xl bg-amber-50 p-3 text-center text-xs font-bold text-amber-700 border border-amber-200">
                کد تست (فقط محیط توسعه): <span class="font-mono dir-ltr inline-block">{{ $otpDevHint }}</span>
            </div>
        @endif
        <form wire:submit.prevent="nextStep" class="space-y-4">
            <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-100 dark:border-gray-700 px-4 py-3">
                <div class="text-xs text-gray-500 dark:text-gray-400">شماره موبایل: <bdi dir="ltr" class="font-black text-gray-800 dark:text-gray-200">{{ $mobile }}</bdi></div>
                <button type="button" wire:click="editMobile" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">ویرایش شماره</button>
            </div>
            <div>
                <label for="checkout-otp" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">کد تایید {{ $otpCodeLength }} رقمی <span class="text-red-500">*</span></label>
                {{-- One real input behind N slots (input-otp pattern): paste and SMS autofill keep working --}}
                <div class="relative flex gap-2 w-fit mx-auto" dir="ltr"
                     x-data="{ v: @js($otpCode), focused: false, sent: false }"
                     @click="$refs.otp.focus()">
                    <input id="checkout-otp" x-ref="otp" type="text" inputmode="numeric" maxlength="{{ $otpCodeLength }}"
                           autocomplete="one-time-code" autofocus spellcheck="false"
                           class="absolute inset-0 w-full h-full opacity-0 cursor-text text-base"
                           :value="v"
                           @focus="focused = true" @blur="focused = false"
                           @input="v = $el.value = $el.value.replace(/\D/g, '').slice(0, {{ $otpCodeLength }}); $wire.otpCode = v; if (v.length === {{ $otpCodeLength }} && !sent) { sent = true; $wire.submitOtp().then(() => { if ($wire.identityStage === 'code') { sent = false; v = ''; $el.value = ''; $el.focus(); } }); } else if (v.length < {{ $otpCodeLength }}) { sent = false; }" />
                    @for ($i = 0; $i < $otpCodeLength; $i++)
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl border-[1.5px] border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 flex items-center justify-center relative text-lg font-black text-gray-900 dark:text-white transition-all"
                             :class="{ 'border-indigo-500 ring-4 ring-indigo-500/20 bg-white dark:bg-gray-900': focused && Math.min(v.length, {{ $otpCodeLength - 1 }}) === {{ $i }}, 'border-indigo-400/70 dark:border-indigo-500': v.length > {{ $i }} }">
                            <span x-text="v[{{ $i }}] ?? ''"></span>
                            <i x-show="focused && v.length === {{ $i }}" x-cloak class="absolute bottom-1.5 left-1/2 -ml-px w-0.5 h-4 bg-indigo-500 rounded animate-pulse"></i>
                        </div>
                    @endfor
                </div>
                @error('otpCode')
                    <div data-invalid class="mt-2 rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200">{{ $message }}</div>
                @enderror
            </div>
            @error('identity')
                <div data-invalid class="rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200">{{ $message }}</div>
            @enderror
            <button type="submit" id="checkout-otp-submit" wire:loading.attr="disabled"
                    class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-500 py-3.5 text-sm font-black text-white transition-colors disabled:opacity-60 cursor-pointer">
                تایید و ادامه
            </button>
            {{-- Countdown from the OTP resend interval; the button returns when it ends --}}
            <div class="text-center text-xs text-gray-500 dark:text-gray-400" wire:key="otp-resend-{{ $otpSentCount }}"
                 x-data="{ left: {{ (int) $otpResendIn }}, t: null,
                           init() { this.t = setInterval(() => { if (--this.left <= 0) clearInterval(this.t) }, 1000) },
                           destroy() { clearInterval(this.t) } }">
                <span x-show="left > 0">ارسال مجدد کد تا <b class="num" x-text="Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0')"></b> دیگر</span>
                <button type="button" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 disabled:opacity-40 cursor-pointer" x-show="left <= 0" x-cloak wire:click="resendOtp" wire:loading.attr="disabled">ارسال مجدد کد</button>
            </div>
        </form>
        <script>
            (function () {
                var els = ['checkout-otp', 'checkout-otp-submit'];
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
    @else
        <form wire:submit.prevent="nextStep" class="space-y-4">
            <div class="flex items-center justify-between gap-3 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-100 dark:border-gray-700 px-4 py-3">
                <div class="text-xs text-gray-500 dark:text-gray-400">شماره موبایل: <bdi dir="ltr" class="font-black text-gray-800 dark:text-gray-200">{{ $mobile }}</bdi></div>
                <button type="button" wire:click="editMobile" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">ویرایش شماره</button>
            </div>
            <div>
                <label for="checkout-name" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">نام و نام خانوادگی <span class="text-red-500">*</span></label>
                <div dir="rtl" @if($errors->has('name')) data-invalid @endif
                     @class([
                         'flex items-center rounded-xl bg-gray-50 dark:bg-gray-800 border overflow-hidden',
                         'border-red-500 ring-1 ring-red-500/30' => $errors->has('name'),
                         'border-gray-200 dark:border-gray-700' => !$errors->has('name'),
                     ])>
                    <input id="checkout-name" type="text" autocomplete="name" wire:model="name" placeholder="مثلاً علی رضایی"
                           class="flex-1 min-w-0 px-4 py-3 bg-transparent border-0 text-sm focus:ring-0 text-gray-900 dark:text-white placeholder-gray-400">
                </div>
                @error('name')
                    <div data-invalid class="mt-2 rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200">{{ $message }}</div>
                @enderror
            </div>
            @error('identity')
                <div data-invalid class="rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200">{{ $message }}</div>
            @enderror
            <button type="submit" wire:loading.attr="disabled"
                    class="w-full rounded-xl bg-indigo-600 hover:bg-indigo-500 py-3.5 text-sm font-black text-white transition-colors disabled:opacity-60 cursor-pointer">
                ادامه و مشاهده فاکتور
            </button>
        </form>
    @endif
</div>
