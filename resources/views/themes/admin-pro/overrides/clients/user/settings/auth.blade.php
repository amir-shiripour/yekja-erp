@php
    $labelSingular = config('clients.labels.singular', 'مشتری');
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $inputClass = "w-full h-11 rounded-xl border border-gray-200 bg-gray-50/70 px-4 pl-10 text-xs sm:text-sm font-bold text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-100 dark:focus:bg-gray-900 dir-ltr text-left";
    $labelClass = "block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5";
@endphp

<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
    <header class="space-y-2.5 sm:space-y-3">
        <x-ui.breadcrumb :items="[
            ['label' => $labelPlural, 'href' => route('user.clients.index')],
            ['label' => 'تنظیمات ورود و احراز هویت'],
        ]" />

        <div class="flex items-center justify-between gap-2.5 sm:gap-6">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                    <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                        تنظیمات ورود {{ $labelPlural }}
                    </h1>
                </div>
            </div>

            <a href="{{ route('user.clients.index') }}"
               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors shrink-0">
                <svg class="w-4 h-4 rtl:rotate-180 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>بازگشت</span>
            </a>
        </div>
    </header>

    @if (session('success'))
        <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
    @endif

    @if(! $smsModuleAvailable)
        <x-ui.alert type="warning">
            ماژول پیامک فعال نیست؛ در حال حاضر فقط ورود با رمز عبور در دسترس است.
        </x-ui.alert>
    @endif

    <div class="space-y-6">
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2.5">
                    <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">روش‌های مجاز برای ورود {{ $labelSingular }}</h2>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">نحوه احراز هویت کاربران هنگام ورود به پرتال را مشخص کنید</p>
                    </div>
                </div>

                @if($smsModuleAvailable && $smsClientOtpPattern)
                    <x-ui.badge color="emerald" size="sm">پترن OTP تعریف شده (OtpId = {{ $smsClientOtpPattern }})</x-ui.badge>
                @elseif($smsModuleAvailable)
                    <x-ui.badge color="amber" size="sm">پترن OTP در تنظیمات پیامک تعریف نشده است</x-ui.badge>
                @endif
            </div>

            <div class="p-4 rounded-xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">انتخاب روش ورود</h3>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                        تعیین روش مجاز برای احراز هویت {{ $labelSingular }} در پرتال
                    </p>
                </div>
                <x-ui.segmented-button
                    wire:model.live="mode"
                    :value="$mode"
                    :options="$smsModuleAvailable ? [
                        ['value' => 'password', 'label' => 'فقط رمز عبور'],
                        ['value' => 'otp', 'label' => 'فقط کد پیامکی (OTP)'],
                        ['value' => 'both', 'label' => 'هر دو (رمز + OTP)'],
                    ] : [
                        ['value' => 'password', 'label' => 'فقط رمز عبور'],
                    ]"
                />
            </div>

            {{-- Default Login Segmented Control --}}
            @if($mode === 'both')
                <div class="p-4 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-800/40 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">روش پیش‌فرض در فرم ورود</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            مشخص می‌کند فرم ورود در ابتدا روی کدام حالت باز شود.
                        </p>
                    </div>
                    <x-ui.segmented-button
                        wire:model.live="defaultLogin"
                        :value="$defaultLogin"
                        :options="[
                            ['value' => 'password', 'label' => 'رمز عبور'],
                            ['value' => 'otp', 'label' => 'کد پیامکی (OTP)'],
                        ]"
                    />
                </div>
            @endif

            <div class="p-4 rounded-xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-800 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <label for="registerEnabled" class="block text-xs sm:text-sm font-bold text-gray-900 dark:text-white cursor-pointer">
                            امکان ثبت‌نام توسط {{ $labelSingular }}
                        </label>
                    </div>
                </div>
                <x-ui.toggle wire:model="registerEnabled" id="registerEnabled" />
            </div>
        </section>

        @if($mode === 'otp' || $mode === 'both')
            <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-5">
                <div class="flex items-center gap-2.5 pb-3.5 border-b border-gray-100 dark:border-gray-800">
                    <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">تنظیمات کد یک‌بارمصرف (OTP)</h2>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">محدودیت‌ها، طول کد و زمان اعتبار پیامک ورود</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 items-start">
                    <div>
                        <label class="{{ $labelClass }}">تعداد ارقام کد</label>
                        <div class="relative flex items-center">
                            <input type="number" min="3" max="10" wire:model.defer="otpLength" class="{{ $inputClass }}">
                            <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                            </span>
                        </div>
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">مثلاً ۴ یا ۵ رقم (فقط شامل اعداد).</p>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">مدت اعتبار کد (دقیقه)</label>
                        <div class="relative flex items-center">
                            <input type="number" min="1" max="60" wire:model.defer="otpTtl" class="{{ $inputClass }}">
                            <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </span>
                        </div>
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">پس از این مدت کد منقضی می‌شود.</p>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">فاصله ارسال مجدد (ثانیه)</label>
                        <div class="relative flex items-center">
                            <input type="number" min="10" max="600" wire:model.defer="otpResendInterval" class="{{ $inputClass }}">
                            <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            </span>
                        </div>
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">حداقل وقفه بین دو درخواست کد.</p>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">حداکثر درخواست پشت‌سرهم</label>
                        <div class="relative flex items-center">
                            <input type="number" min="1" max="10" wire:model.defer="otpMaxRequests" class="{{ $inputClass }}">
                            <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </span>
                        </div>
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">محدودیت موقت پس از این تعداد.</p>
                    </div>
                </div>
            </section>
        @endif

        {{-- Sticky Submit Section --}}
        <x-ui.submit-bar
            :cancel-href="route('user.clients.index')"
            cancel-label="انصراف و بازگشت"
            wire-click="save"
            wire-target="save"
            submit-label="ذخیره تنظیمات"
        />
    </div>
</div>
