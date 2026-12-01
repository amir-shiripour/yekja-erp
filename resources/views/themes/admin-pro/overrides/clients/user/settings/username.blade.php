@php
    $labelSingular = config('clients.labels.singular', 'مشتری');
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $inputClass = "w-full h-11 rounded-xl border border-gray-200 bg-gray-50/70 px-4 pl-10 text-xs sm:text-sm font-bold text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-100 dark:focus:bg-gray-900 dir-ltr text-left";
    $labelClass = "block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5";
    $strategyOptions = [
        ['value' => 'email_local', 'label' => 'بخش اول ایمیل (قبل از @)'],
        ['value' => 'mobile', 'label' => 'شماره موبایل'],
        ['value' => 'national_code', 'label' => 'کد ملی'],
        ['value' => 'name_rand', 'label' => 'نام لاتین + عدد تصادفی'],
        ['value' => 'prefix_incremental', 'label' => 'پیشوند دلخواه + شماره ترتیبی'],
    ];
@endphp

<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
    <header class="space-y-2.5 sm:space-y-3">
        <x-ui.breadcrumb :items="[
            ['label' => $labelPlural, 'href' => route('user.clients.index')],
            ['label' => 'تنظیمات نام کاربری'],
        ]"/>

        <div class="flex items-center justify-between gap-2.5 sm:gap-6">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <span
                    class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                    <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                        ساختار نام کاربری {{ $labelPlural }}
                    </h1>
                </div>
            </div>

            <a href="{{ route('user.clients.index') }}"
               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors shrink-0">
                <svg class="w-4 h-4 rtl:rotate-180 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>بازگشت</span>
            </a>
        </div>
    </header>

    @if (session('success'))
        <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
    @endif

    <div class="space-y-6">
        <section
            class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-6">
            <div class="flex items-center gap-2.5 pb-3.5 border-b border-gray-100 dark:border-gray-800">
                <span
                    class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">الگوی تولید نام کاربری</h2>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
                <div>
                    <x-ui.select
                        label="روش تولید نام کاربری"
                        wire:model.live="strategy"
                        :value="$strategy"
                        :options="$strategyOptions"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                @if($strategy === 'prefix_incremental')
                    <div>
                        <label class="{{ $labelClass }}">پیشوند دلخواه (Prefix)</label>
                        <div class="relative flex items-center">
                            <input type="text" wire:model.live="prefix" class="{{ $inputClass }}" placeholder="CLIENT">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <span class="text-sm font-mono font-bold">#</span>
                            </span>
                        </div>
                        <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400">این عبارت قبل از شماره
                            سریال {{ $labelSingular }} قرار می‌گیرد.</p>
                    </div>
                @endif
            </div>

            {{-- Live Example Info Box --}}
            <div
                class="p-4 rounded-xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-800 flex items-start gap-3">
                <span
                    class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div class="space-y-1 text-xs text-gray-600 dark:text-gray-300">
                    <div class="font-bold text-gray-900 dark:text-white">نمونه خروجی با تنظیمات فعلی:</div>
                    @if($strategy === 'email_local')
                        <p>اگر ایمیل <code
                                class="font-mono px-1.5 py-0.5 rounded bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700">user@example.com</code>
                            باشد، نام کاربری
                            <x-ui.badge color="indigo" size="xs"><span class="font-mono">user</span></x-ui.badge>
                            خواهد بود.
                        </p>
                    @elseif($strategy === 'mobile')
                        <p>نام کاربری دقیقاً برابر با شماره موبایل واردشده خواهد بود (مثلاً
                            <x-ui.badge color="indigo" size="xs"><span class="font-mono">09123456789</span></x-ui.badge>
                            ).
                        </p>
                    @elseif($strategy === 'national_code')
                        <p>نام کاربری دقیقاً برابر با کد ملی ۱۰ رقمی واردشده خواهد بود (مثلاً
                            <x-ui.badge color="indigo" size="xs"><span class="font-mono">0012345678</span></x-ui.badge>
                            ).
                        </p>
                    @elseif($strategy === 'name_rand')
                        <p>برای «علی رضایی»، نام کاربری به صورت خودکار ترکیبی مثل
                            <x-ui.badge color="indigo" size="xs"><span class="font-mono">ali_rezaei_482</span>
                            </x-ui.badge>
                            ساخته می‌شود.
                        </p>
                    @elseif($strategy === 'prefix_incremental')
                        <p>پیشوند ثابت با یک عدد ترتیبی یکتا ترکیب می‌شود. مثال:
                            <x-ui.badge color="indigo" size="xs"><span class="font-mono">{{ ($prefix ?? 'C') ?: 'C' }}-1001</span>
                            </x-ui.badge>
                        </p>
                    @endif
                </div>
            </div>
        </section>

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
