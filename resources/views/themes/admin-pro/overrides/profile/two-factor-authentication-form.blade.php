@php
    $cardClass = "bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm mb-6";
    $headerClass = "px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30";
    $titleClass = "text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2";
    $labelClass = "block leading-6 text-xs font-bold text-gray-700 dark:text-gray-300 mb-2";
    $btnBase = "h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap";
    $btnPrimaryClass = "$btnBase bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm shadow-indigo-600/20";
    $btnDangerClass = "$btnBase bg-rose-800 hover:bg-rose-700 text-white shadow-sm shadow-rose-600/20";
    $btnSecondaryClass = "$btnBase bg-white border border-gray-200 text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-white";
    $footerClass = "px-6 py-4 border-t border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 flex flex-wrap items-center justify-end gap-3 rounded-b-2xl";
    $tfaStatus = ! $this->enabled
        ? ['label' => __('غیرفعال'), 'variant' => 'gray']
        : ($showingConfirmation ? ['label' => __('در انتظار تأیید'), 'variant' => 'amber'] : ['label' => __('فعال'), 'variant' => 'emerald']);
@endphp

{{-- tfaStep/tfaMethod drive the 3-step activation (install app → connect → enter code) --}}
<div class="{{ $cardClass }}" x-data="{ tfaStep: 1, tfaMethod: 'qr' }">
    {{-- هدر --}}
    <div class="{{ $headerClass }}">
        <div class="flex items-center justify-between gap-3">
            <h2 class="{{ $titleClass }}">{{ __('احراز هویت دو مرحله‌ای') }}</h2>
            <x-ui.badge :variant="$tfaStatus['variant']" size="md" dot class="shrink-0 max-sm:px-2! max-sm:py-0.5! max-sm:text-[10px]!">{{ $tfaStatus['label'] }}</x-ui.badge>
        </div>
        <p class="mt-3 text-xs leading-5 text-gray-500 dark:text-gray-400">{{ __('با استفاده از احراز هویت دو مرحله‌ای، امنیت حساب خود را افزایش دهید.') }}</p>
    </div>

    {{-- محتوا --}}
    <div class="p-6 space-y-6">
        <div class="space-y-1.5 text-center">
            <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100">
                @if ($this->enabled)
                    @if ($showingConfirmation)
                        {{ __('تکمیل فعال‌سازی احراز هویت دو مرحله‌ای.') }}
                    @else
                        {{ __('شما احراز هویت دو مرحله‌ای را فعال کرده‌اید.') }}
                    @endif
                @else
                    {{ __('شما احراز هویت دو مرحله‌ای را فعال نکرده‌اید.') }}
                @endif
            </h3>
            <p class="text-xs leading-6 text-gray-500 dark:text-gray-400">
                {{ __('هنگامی که احراز هویت دو مرحله‌ای فعال باشد، در حین ورود، یک کد تصادفی و امن از شما خواسته می‌شود. شما می‌توانید این کد را از اپلیکیشن Google Authenticator در گوشی خود دریافت کنید.') }}
            </p>
        </div>

        @if ($this->enabled)
            @if ($showingQrCode && $showingConfirmation)
                {{-- activation wizard (x-init: a fresh activation always starts at step 1) --}}
                <div class="space-y-6" x-init="tfaStep = 1; tfaMethod = 'qr'">
                    <x-ui.stepper :steps="[
                                      ['key' => 'install', 'label' => 'نصب اپلیکیشن', 'short' => 'نصب'],
                                      ['key' => 'connect', 'label' => 'اتصال به اپلیکیشن', 'short' => 'اتصال'],
                                      ['key' => 'verify', 'label' => 'وارد کردن کد تأیید', 'short' => 'کد تأیید'],
                                  ]"
                                  model="tfaStep" max-unlocked-expr="tfaStep" on-step-click="if (n < tfaStep) tfaStep = n"/>

                    {{-- 1: install the app --}}
                    <div x-show="tfaStep === 1" class="space-y-4 text-center">
                        <h4 class="text-sm font-bold text-gray-900 dark:text-gray-100">ابتدا اپلیکیشن Google Authenticator را نصب کنید.</h4>
                        <div class="flex flex-wrap justify-center items-center gap-2.5">
                            <a href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2&hl=en" target="_blank" rel="noopener" class="{{ $btnSecondaryClass }}">
                                <svg class="size-4 text-emerald-600" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M17.6 9.48l1.84-3.18c.16-.31.04-.69-.26-.85-.29-.15-.65-.06-.83.22l-1.88 3.24c-2.86-1.21-6.08-1.21-8.94 0L5.65 5.67c-.19-.29-.58-.38-.87-.2-.28.18-.37.54-.22.83L6.4 9.48C3.3 11.25 1.28 14.44 1 18h22c-.28-3.56-2.3-6.75-5.4-8.52zM7 15.25c-.69 0-1.25-.56-1.25-1.25s.56-1.25 1.25-1.25 1.25.56 1.25 1.25-.56 1.25-1.25 1.25zm10 0c-.69 0-1.25-.56-1.25-1.25s.56-1.25 1.25-1.25 1.25.56 1.25 1.25-.56 1.25-1.25 1.25z"/></svg>
                                دانلود برای Android
                            </a>
                            <a href="https://apps.apple.com/us/app/google-authenticator/id388497605" target="_blank" rel="noopener" class="{{ $btnSecondaryClass }}">
                                <svg class="size-4 text-gray-900 dark:text-white" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.71 19.5c-.83 1.24-1.71 2.45-3.05 2.47-1.34.03-1.77-.79-3.29-.79-1.53 0-2 .77-3.27.82-1.31.05-2.3-1.32-3.14-2.53C4.25 17 2.94 12.45 4.7 9.39c.87-1.52 2.43-2.48 4.12-2.51 1.28-.02 2.5.87 3.29.87.78 0 2.26-1.07 3.81-.91.65.03 2.47.26 3.64 1.98-.09.06-2.17 1.28-2.15 3.81.03 3.02 2.65 4.03 2.68 4.04-.03.07-.42 1.44-1.38 2.83M13 3.5c.73-.83 1.94-1.46 2.94-1.5.13 1.17-.34 2.35-1.04 3.19-.69.85-1.83 1.51-2.95 1.42-.15-1.15.41-2.35 1.05-3.11z"/></svg>
                                دانلود برای iOS
                            </a>
                        </div>
                    </div>

                    {{-- 2: connect by QR or setup key --}}
                    <div x-show="tfaStep === 2" x-cloak class="space-y-6 text-center">
                        <h4 class="text-sm leading-6 font-bold text-gray-900 dark:text-gray-100">از کدام روش برای اتصال به اپلیکیشن Authenticator استفاده می‌کنید؟</h4>
                        <x-ui.segmented-button model="tfaMethod" :options="['qr' => 'بارکد', 'key' => 'کلید راه‌اندازی (Setup Key)']" class="mb-"/>
                        <div x-show="tfaMethod === 'qr'" class="space-y-3">
                            <p class="{{ $labelClass }} mb-4">در Authenticator روی دکمه + بزنید و از طریق دوربین گوشی خود، کد زیر را اسکن کنید.</p>
                            <div class="p-4 bg-white border border-gray-200 dark:border-gray-700 rounded-2xl shadow-sm inline-block">
                        {!! $this->user->twoFactorQrCodeSvg() !!}
                    </div>
                        </div>
                        <div x-show="tfaMethod === 'key'" x-cloak class="space-y-3 max-w-xl mx-auto">
                            <p class="{{ $labelClass }} mb-4">در Authenticator روی دکمه + بزنید و کد زیر را در برنامه وارد کنید.</p>
                            <div class="flex items-center gap-2">
                            <div class="flex-1 min-w-0 font-mono text-xs font-bold dir-ltr text-left tracking-wider bg-gray-50/70 dark:bg-gray-900/60 px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 select-all break-all">
                                {{ decrypt($this->user->two_factor_secret) }}
                            </div>
                            <x-ui.copy-button :text="decrypt($this->user->two_factor_secret)" size="md"/>
                        </div>
                        </div>
                    </div>

                    {{-- 3: confirm with the generated code --}}
                    <div x-show="tfaStep === 3" x-cloak class="space-y-4 text-center">
                        <h4 class="text-sm font-bold text-gray-900 dark:text-gray-100">کد تأییدی که در Authenticator به شما نمایش داده شده است را وارد کنید.</h4>
                        <div class="w-full sm:w-fit mx-auto text-center">
                            <x-ui.otp-input :length="6" wire:model="code" wire:keydown.enter="confirmTwoFactorAuthentication"/>
                            {{-- Fortify's only error for this field is the invalid-code one (English in the lang files) --}}
                            @error('code')
                                <p class="mt-4 text-xs text-red-500 font-bold text-center">کد دو مرحله‌ای شما اشتباه است.</p>
                            @enderror
                        </div>
                    </div>
                </div>
            @elseif ($showingQrCode)
                <x-ui.alert variant="info" class="max-w-xl">
                    {{ __('احراز هویت دو مرحله‌ای اکنون فعال است. بارکد زیر را با اپلیکیشن خود اسکن کنید یا کلید راه‌اندازی را وارد نمایید.') }}
                </x-ui.alert>

                <div class="flex flex-col sm:flex-row gap-6 items-start">
                    <div class="p-4 bg-white border border-gray-200 dark:border-gray-700 rounded-2xl shadow-sm inline-block">
                        {!! $this->user->twoFactorQrCodeSvg() !!}
                    </div>

                    <div class="flex-1 w-full min-w-0">
                        <p class="{{ $labelClass }}">{{ __('کلید راه‌اندازی (Setup Key):') }}</p>
                        <div class="flex items-center gap-2">
                            <div class="flex-1 min-w-0 font-mono text-xs font-bold dir-ltr text-left tracking-wider bg-gray-50/70 dark:bg-gray-900/60 px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 select-all break-all">
                                {{ decrypt($this->user->two_factor_secret) }}
                            </div>
                            <x-ui.copy-button :text="decrypt($this->user->two_factor_secret)" size="md"/>
                        </div>
                    </div>
                </div>

            @endif

            @if ($showingRecoveryCodes)
                @php $recoveryCodes = json_decode(decrypt($this->user->two_factor_recovery_codes), true); @endphp
                <x-ui.alert variant="warning" class="max-w-xl mx-auto text-center items-center! flex-col">
                    {{ __('این کدهای بازیابی را در یک مکان امن ذخیره کنید. در صورتی که دستگاه احراز هویت خود را گم کنید، می‌توانید از این کدها برای بازیابی دسترسی به حساب خود استفاده کنید.') }}
                </x-ui.alert>

                <div class="max-w-xl space-y-4 mx-auto">
                    <div class="flex items-center justify-between">
                        <span class="block text-xs font-bold text-gray-700 dark:text-gray-300">{{ __('کدهای بازیابی') }}</span>
                        <x-ui.copy-button :text="implode(PHP_EOL, $recoveryCodes)" :label="__('کپی همه')"/>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-4 font-mono text-xs font-bold bg-gray-50/70 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700 rounded-xl text-center dir-ltr">
                        @foreach ($recoveryCodes as $code)
                            <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-600 py-2 rounded-lg text-gray-800 dark:text-gray-200 tracking-widest select-all shadow-2xs">
                                {{ $code }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    </div>

    {{-- فوتر - دکمه‌ها --}}
    <div class="{{ $footerClass }}">
        @if (! $this->enabled)
            {{-- mobile: full-width, like the password card's save button --}}
            <div class="max-sm:w-full max-sm:[&>span]:block max-sm:[&>span>button]:w-full">
                <x-confirms-password wire:then="enableTwoFactorAuthentication">
                    <button type="button" wire:loading.attr="disabled" class="{{ $btnPrimaryClass }}">
                        {{ __('فعال‌سازی') }}
                    </button>
                </x-confirms-password>
            </div>
        @else
            @if ($showingRecoveryCodes)
                <x-confirms-password wire:then="regenerateRecoveryCodes">
                    <button type="button" class="{{ $btnSecondaryClass }}">
                        {{ __('تولید مجدد کدهای بازیابی') }}
                    </button>
                </x-confirms-password>
            @elseif ($showingConfirmation)
                {{-- back on the right; the step's own button sits next to cancel on the left --}}
                    <button type="button" x-show="tfaStep > 1" x-cloak x-on:click="tfaStep--" class="{{ $btnSecondaryClass }} me-auto max-sm:flex-1">
                        <svg class="size-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                        مرحله قبل
                    </button>
                    <button type="button" x-show="tfaStep === 1" x-on:click="tfaStep = 2" class="{{ $btnPrimaryClass }} max-sm:flex-1">نصب کردم</button>
                    <button type="button" x-show="tfaStep === 2" x-cloak x-on:click="tfaStep = 3" class="{{ $btnPrimaryClass }} max-sm:flex-1">انجام دادم</button>
                    <span x-show="tfaStep === 3" x-cloak class="max-sm:flex-1 max-sm:[&>span]:block max-sm:[&>span>button]:w-full">
                    <x-confirms-password wire:then="confirmTwoFactorAuthentication">
                        <button type="button" wire:loading.attr="disabled" x-bind:disabled="($wire.code || '').length < 6" class="{{ $btnPrimaryClass }}">
                            {{ __('تأیید و ذخیره') }}
                        </button>
                    </x-confirms-password>
                </span>
            @else
                <x-confirms-password wire:then="showRecoveryCodes">
                    <button type="button" class="{{ $btnSecondaryClass }}">
                        {{ __('نمایش کدهای بازیابی') }}
                    </button>
                </x-confirms-password>
            @endif

            @if ($showingConfirmation)
                {{-- mobile: beside the button in step 1, its own full-width row under back/next in steps 2-3 --}}
                <div x-bind:class="tfaStep > 1 ? 'max-sm:w-full' : 'max-sm:flex-1'" class="max-sm:[&>span]:block max-sm:[&>span>button]:w-full">
                    <x-confirms-password wire:then="disableTwoFactorAuthentication">
                        <button type="button" wire:loading.attr="disabled" class="{{ $btnSecondaryClass }}">
                            {{ __('انصراف') }}
                        </button>
                    </x-confirms-password>
                </div>
            @else
                <x-confirms-password wire:then="disableTwoFactorAuthentication">
                    <button type="button" wire:loading.attr="disabled" class="{{ $btnDangerClass }}">
                        {{ __('غیرفعال‌سازی') }}
                    </button>
                </x-confirms-password>
            @endif
        @endif
    </div>
</div>
