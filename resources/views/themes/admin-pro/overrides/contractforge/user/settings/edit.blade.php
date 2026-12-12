@extends('layouts.user')

@section('title', 'تنظیمات قراردادساز')

@php
    $patternTokens = [
        '{PREFIX}' => 'پیشوند قرارداد',
        '{YEAR}' => 'سال جلالی جاری',
        '{MONTH}' => 'ماه جلالی جاری',
        '{DAY}' => 'روز جلالی جاری',
        '{COUNTER}' => 'شمارشگر خودکار',
    ];

    $settingsTabs = [
        ['key' => 'numbering', 'label' => 'شماره‌گذاری', 'short' => 'شماره', 'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>'],
        ['key' => 'signing', 'label' => 'امضا و تأیید', 'short' => 'امضا', 'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>'],
        ['key' => 'workflows', 'label' => 'گردش‌کارها', 'short' => 'گردش‌کار', 'badge' => isset($workflows) ? $workflows->count() : null, 'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h7"/></svg>'],
    ];

    $quickAccessItems = [
        [
            'label' => 'قراردادهای صادر شده',
            'description' => 'مشاهده، چاپ و پیگیری قراردادها',
            'href' => route('user.contracts.index'),
            'variant' => 'indigo',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        ],
        [
            'label' => 'قالب‌های قرارداد',
            'description' => 'طراحی و ویرایش قالب‌ها',
            'href' => route('user.contracts.templates.index'),
            'variant' => 'emerald',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>',
        ],
        [
            'label' => 'پیوست‌های قرارداد',
            'description' => 'مهر، لوگو، فایل و متن پیوست',
            'href' => route('user.contracts.attachments.index'),
            'variant' => 'purple',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>',
        ],
        [
            'label' => 'قوانین تولید خودکار',
            'description' => 'شرط‌های صدور اتوماتیک',
            'href' => route('user.contracts.rules.index'),
            'variant' => 'sky',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
        ],
        [
            'label' => 'تنظیمات شماره‌گذاری',
            'description' => 'الگو و شمارشگر قراردادها',
            'href' => route('user.contracts.settings.edit'),
            'variant' => 'amber',
            'active' => true,
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        ],
    ];
@endphp

@section('content')
    <div x-data="{ activeTab: 'numbering' }" class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 pb-32 md:pb-12 space-y-6 sm:space-y-8">
        {{-- Header --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            تنظیمات قراردادساز
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1">
                            پیکربندی فرمت شماره‌گذاری قراردادها و مقادیر اولیه شمارشگر
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-ui.quick-access label="دسترسی سریع" :items="$quickAccessItems" />
                    <x-ui.action-button :href="route('user.contracts.index')" variant="neutral" size="md" label="مشاهده قراردادها">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                    </x-ui.action-button>
                </div>
            </div>
        </header>

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">
                {{ session('success') }}
            </x-ui.alert>
        @endif

        @if($errors->any())
            <x-ui.alert variant="error" title="خطا در اعتبارسنجی تنظیمات" :dismissible="true">
                <ul class="list-disc list-inside space-y-1 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div class="space-y-4">
            {{-- Mobile: compact segmented bar (same look as reseller settings) --}}
            <div class="lg:hidden">
                <div class="bg-white/95 dark:bg-gray-800/95 backdrop-blur-md p-1.5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs grid grid-cols-3 gap-1">
                    @foreach($settingsTabs as $tab)
                        <button type="button"
                                @click="activeTab = '{{ $tab['key'] }}'"
                                :class="activeTab === '{{ $tab['key'] }}' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700/50'"
                                class="flex items-center justify-center gap-1.5 px-2 py-2.5 rounded-xl text-[11px] font-bold transition-colors cursor-pointer whitespace-nowrap truncate">
                            {!! $tab['icon'] !!}
                            <span class="truncate">{{ $tab['short'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Desktop: full tab strip --}}
            <div role="tablist" aria-label="تب‌های تنظیمات قرارداد"
                 class="hidden lg:flex bg-white/95 dark:bg-gray-800/95 backdrop-blur-md p-1.5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs items-center gap-1 overflow-x-auto [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none] w-full max-w-full">
                @foreach($settingsTabs as $tab)
                    <button type="button" role="tab"
                            :aria-selected="activeTab === '{{ $tab['key'] }}' ? 'true' : 'false'"
                            @click="activeTab = '{{ $tab['key'] }}'"
                            :class="activeTab === '{{ $tab['key'] }}' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 dark:text-gray-300 hover:bg-slate-50 dark:hover:bg-gray-700/50 hover:text-slate-900 dark:hover:text-white'"
                            class="shrink-0 flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-colors duration-150 cursor-pointer whitespace-nowrap">
                        {!! $tab['icon'] !!}
                        <span>{{ $tab['label'] }}</span>
                        @if(($tab['badge'] ?? null) !== null)
                            <span class="inline-flex items-center justify-center min-w-5 h-4.5 px-1.5 rounded-full text-[10px] font-black tabular-nums"
                                  :class="activeTab === '{{ $tab['key'] }}' ? 'bg-white/20 text-white' : 'bg-gray-200/80 dark:bg-gray-700 text-gray-600 dark:text-gray-300'">{{ $tab['badge'] }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        </div>

        <form action="{{ route('user.contracts.settings.update') }}" method="POST" class="space-y-6">
            @csrf
            <div x-show="activeTab === 'numbering'">
            <x-ui.accordion-card title="شماره‌گذاری اسناد قرارداد" subtitle="الگوی ساخت شماره قرارداد و تنظیمات شمارشگر خودکار" :open="true">
                <div class="space-y-6">
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">فرمت شماره‌گذاری قرارداد</label>
                        <input
                            type="text"
                            id="numberFormatInput"
                            name="number_format"
                            value="{{ old('number_format', $settings['number_format'] ?? 'CON-{YEAR}{MONTH}{DAY}-{COUNTER}') }}"
                            required
                            dir="ltr"
                            class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm text-left focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                            placeholder="CON-{YEAR}{MONTH}{DAY}-{COUNTER}"
                        >

                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <span class="text-xs text-gray-500 dark:text-gray-400">درج سریع متغیر:</span>
                            @foreach($patternTokens as $token => $label)
                                <button
                                    type="button"
                                    onclick="insertPatternToken('{{ $token }}')"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-gray-50 dark:bg-gray-900/50 border border-gray-200/80 dark:border-gray-700 text-gray-700 dark:text-gray-300 hover:border-indigo-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors"
                                >
                                    <span>{{ $label }}</span>
                                    <span class="text-indigo-600 dark:text-indigo-400" dir="ltr">{{ $token }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">شمارشگر بعدی</label>
                            <input
                                type="number"
                                name="number_counter"
                                value="{{ old('number_counter', $settings['number_counter'] ?? 1) }}"
                                required
                                min="1"
                                class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                            >
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">طول شمارشگر (تعداد کاراکتر)</label>
                            <input
                                type="number"
                                name="number_counter_length"
                                value="{{ old('number_counter_length', $settings['number_counter_length'] ?? 5) }}"
                                required
                                min="1"
                                max="10"
                                class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                            >
                            <p class="text-xs text-gray-400 mt-1.5">تعداد صفرهای پیش از عدد (مثال: ۵ کاراکتر = ۰۰۰۰۱)</p>
                        </div>
                    </div>
                </div>
            </x-ui.accordion-card>

            @php
                $signingCfg = $signing ?? [];
                $stepsOrder = old('signing_steps_order', $signingCfg['steps_order'] ?? ['checkbox', 'hand_signature', 'otp']);
                $stepCardsMeta = [
                    'checkbox' => [
                        'title' => 'تأیید مطالعه و پذیرش مفاد (چک‌باکس)',
                        'subtitle' => 'کاربر باید متن تعهدنامه مطالعه قرارداد را تیک بزند',
                        'badge_color' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60',
                        'enabled_name' => 'signing_checkbox_enabled',
                        'required_name' => 'signing_checkbox_required',
                        'enabled_val' => (bool) old('signing_checkbox_enabled', $signingCfg['checkbox_enabled'] ?? true),
                        'required_val' => (bool) old('signing_checkbox_required', $signingCfg['checkbox_required'] ?? true),
                    ],
                    'hand_signature' => [
                        'title' => 'امضای دستی دیجیتال (Canvas)',
                        'subtitle' => 'رسم امضا با موس یا لمس صفحه، ذخیره امن و درج در گواهی PDF',
                        'badge_color' => 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800/60',
                        'enabled_name' => 'signing_hand_enabled',
                        'required_name' => 'signing_hand_required',
                        'enabled_val' => (bool) old('signing_hand_enabled', $signingCfg['hand_enabled'] ?? true),
                        'required_val' => (bool) old('signing_hand_required', $signingCfg['hand_required'] ?? false),
                    ],
                    'otp' => [
                        'title' => 'تأیید پیامکی دو مرحله‌ای (SMS OTP)',
                        'subtitle' => 'ارسال کد یک‌بارمصرف متصل به ماژول SMS و ثبت در لاگ ممیزی',
                        'badge_color' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60',
                        'enabled_name' => 'signing_otp_enabled',
                        'required_name' => 'signing_otp_required',
                        'enabled_val' => (bool) old('signing_otp_enabled', $signingCfg['otp_enabled'] ?? false),
                        'required_val' => (bool) old('signing_otp_required', $signingCfg['otp_required'] ?? false),
                    ],
                ];
            @endphp

            </div>

            <div x-show="activeTab === 'signing'" x-cloak>
            <x-ui.accordion-card title="تنظیمات امضا و تأیید الکترونیکی قرارداد" subtitle="تعیین روش‌های فعال، اجباری بودن و ترتیب مراحل امضا با درگ و دراپ" :open="true">
                <div class="space-y-5">
                    @if(!($smsReady ?? false))
                        <x-ui.alert variant="warning" title="وضعیت ماژول پیامک (SMS)" :dismissible="false">
                            ماژول پیامک (`Modules/Sms`) در حال حاضر غیرفعال است. در صورت فعال کردن روش OTP، ابتدا از فعال بودن ماژول پیامک و درگاه آن اطمینان حاصل کنید.
                        </x-ui.alert>
                    @endif

                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        با کشیدن دستگیره سمت راست هر کارت، <strong class="text-gray-700 dark:text-gray-200">ترتیب اجرای مراحل</strong> را مشخص کنید. حداقل یک روش باید هم فعال و هم اجباری باشد.
                    </p>

                    <div id="signingStepsSortable" class="space-y-4">
                        @foreach($stepsOrder as $idx => $stepKey)
                            @php
                                $meta = $stepCardsMeta[$stepKey] ?? null;
                                if (! $meta) continue;
                            @endphp
                            <div class="signing-step-card p-4 sm:p-5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/60 space-y-4" data-step-key="{{ $stepKey }}">
                                <input type="hidden" name="signing_steps_order[]" value="{{ $stepKey }}">

                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-200/70 dark:border-gray-700/60">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="signing-drag-handle inline-flex items-center justify-center w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-400 hover:text-indigo-600 cursor-grab active:cursor-grabbing shrink-0" title="بکشید و ترتیب را تغییر دهید">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01"/></svg>
                                        </span>
                                        <span class="signing-step-order-badge inline-flex items-center px-2.5 py-1 rounded-xl border text-xs font-black shrink-0 {{ $meta['badge_color'] }}">
                                            مرحله {{ $idx + 1 }}
                                        </span>
                                        <div class="min-w-0">
                                            <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $meta['title'] }}</h3>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate">{{ $meta['subtitle'] }}</p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-4 shrink-0">
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-gray-600 dark:text-gray-300">فعال</span>
                                            <x-ui.toggle :name="$meta['enabled_name']" :checked="$meta['enabled_val']" color="indigo" />
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="text-xs font-bold text-gray-600 dark:text-gray-300">اجباری</span>
                                            <x-ui.toggle :name="$meta['required_name']" :checked="$meta['required_val']" color="emerald" />
                                        </div>
                                    </div>
                                </div>

                                {{-- Method-specific settings --}}
                                @if($stepKey === 'checkbox')
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                                        <div class="md:col-span-2">
                                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">متن چک‌باکس پذیرش مفاد</label>
                                            <input
                                                type="text"
                                                name="signing_checkbox_text"
                                                value="{{ old('signing_checkbox_text', $signingCfg['checkbox_text'] ?? 'کلیه مفاد، شرایط و پیوست‌های این قرارداد را با دقت مطالعه کرده و می‌پذیرم.') }}"
                                                required
                                                class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none"
                                            >
                                        </div>
                                        <div class="h-10 flex items-center justify-between gap-2 px-3.5 rounded-xl border border-gray-200/70 dark:border-gray-700/60 bg-white dark:bg-gray-800/70">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-200">الزام اسکرول تا انتهای متن</span>
                                            <x-ui.toggle name="signing_require_scroll" :checked="(bool) old('signing_require_scroll', $signingCfg['require_scroll'] ?? false)" color="indigo" />
                                        </div>
                                    </div>
                                @elseif($stepKey === 'hand_signature')
                                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-gray-200/70 dark:border-gray-700/60 bg-white dark:bg-gray-800/70">
                                        <div>
                                            <p class="text-xs font-bold text-gray-800 dark:text-gray-100">درج خودکار امضای دستی و گواهی امضا در چاپ و PDF</p>
                                            <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">تصویر امضای دیجیتال به‌همراه هش SHA-256 و زمان امضا در پایین سند چاپی/PDF نمایش داده می‌شود.</p>
                                        </div>
                                        <x-ui.toggle name="signing_hand_embed_in_pdf" :checked="(bool) old('signing_hand_embed_in_pdf', $signingCfg['hand_embed_in_pdf'] ?? true)" color="indigo" />
                                    </div>
                                @elseif($stepKey === 'otp')
                                    <div class="space-y-4">
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">کد پترن پیامک اختصاصی (اختیاری)</label>
                                                <input
                                                    type="text"
                                                    name="signing_otp_pattern_id"
                                                    dir="ltr"
                                                    value="{{ old('signing_otp_pattern_id', $signingCfg['otp_pattern_id'] ?? '') }}"
                                                    placeholder="مثال: contract-otp-pattern"
                                                    class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs text-left font-mono focus:border-indigo-500 focus:outline-none"
                                                >
                                                <p class="text-[11px] text-gray-400 mt-1">در صورت خالی بودن از پترن پیش‌فرض SMS یا متن جایگزین استفاده می‌شود.</p>
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">قالب پیامک متنی جایگزین (متغیرها: <code dir="ltr">{code}</code> و <code dir="ltr">{contract_number}</code>)</label>
                                                <input
                                                    type="text"
                                                    name="signing_otp_message_template"
                                                    value="{{ old('signing_otp_message_template', $signingCfg['otp_message_template'] ?? 'کد تأیید امضای قرارداد {contract_number}: {code}') }}"
                                                    required
                                                    class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none"
                                                >
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">تعداد ارقام</label>
                                                <input type="number" name="signing_otp_length" min="4" max="8" required value="{{ old('signing_otp_length', $signingCfg['otp_length'] ?? 5) }}"
                                                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">اعتبار (دقیقه)</label>
                                                <input type="number" name="signing_otp_ttl" min="1" max="15" required value="{{ old('signing_otp_ttl', $signingCfg['otp_ttl'] ?? 3) }}"
                                                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">وقفه ارسال مجدد (ثانیه)</label>
                                                <input type="number" name="signing_otp_cooldown" min="15" max="300" required value="{{ old('signing_otp_cooldown', $signingCfg['otp_cooldown'] ?? 60) }}"
                                                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">سقف ارسال/ساعت</label>
                                                <input type="number" name="signing_otp_max_resends" min="1" max="10" required value="{{ old('signing_otp_max_resends', $signingCfg['otp_max_resends'] ?? 5) }}"
                                                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                                            </div>
                                            <div class="col-span-2 sm:col-span-1">
                                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">سقف تلاش اشتباه</label>
                                                <input type="number" name="signing_otp_max_attempts" min="3" max="10" required value="{{ old('signing_otp_max_attempts', $signingCfg['otp_max_attempts'] ?? 5) }}"
                                                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-ui.accordion-card>

            </div>

            <x-ui.submit-bar
                x-show="activeTab !== 'workflows'"
                submit-label="ذخیره تنظیمات"
                :cancel-href="route('user.contracts.index')"
                cancel-label="بازگشت"
            />
        </form>

        @if($workflowsAvailable ?? false)
            <div x-show="activeTab === 'workflows'" x-cloak class="mt-6">
                <x-ui.accordion-card title="گردش‌کارهای قرارداد" subtitle="زمان‌بندی و رویدادهای صدور قرارداد در ماژول «گردش کار» مدیریت می‌شود" :open="true">
                    <div class="space-y-2">
                        @forelse($workflows as $wf)
                            <div class="flex flex-wrap items-center justify-between gap-3 p-3 rounded-xl border border-gray-200/70 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30">
                                <div class="min-w-0">
                                    <div class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ $wf->name }}</div>
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 space-x-2 space-x-reverse">
                                        @forelse($wf->triggers as $trigger)
                                            <span>{{ \Modules\ContractForge\Services\ContractWorkflowService::triggerLabel($trigger) }}</span>
                                        @empty
                                            <span>بدون تریگر</span>
                                        @endforelse
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <x-ui.badge :variant="$wf->is_active ? 'emerald' : 'gray'" size="sm">
                                        {{ $wf->is_active ? 'فعال' : 'غیرفعال' }}
                                    </x-ui.badge>
                                    <x-ui.action-button :href="route('user.workflows.index')" variant="neutral" size="sm" label="مدیریت گردش‌کار" />
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                هنوز گردش‌کاری برای قرارداد تعریف نشده است. برای زمان‌بندی صدور قرارداد، یک گردش‌کار با تریگر زمان‌بندی در ماژول گردش کار بساز.
                            </p>
                        @endforelse
                    </div>
                </x-ui.accordion-card>
            </div>
        @endif
    </div>

    <script>
        function insertPatternToken(token) {
            const input = document.getElementById('numberFormatInput');
            if (!input) return;
            const start = input.selectionStart ?? input.value.length;
            const end = input.selectionEnd ?? input.value.length;
            input.value = input.value.substring(0, start) + token + input.value.substring(end);
            input.focus();
            input.selectionStart = input.selectionEnd = start + token.length;
            if (window.toast) {
                window.toast.success('متغیر ' + token + ' به الگو اضافه شد.');
            }
        }

        function refreshSigningOrderBadges() {
            const cards = document.querySelectorAll('#signingStepsSortable .signing-step-card');
            const faDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            cards.forEach((card, index) => {
                const badge = card.querySelector('.signing-step-order-badge');
                if (badge) {
                    const numFa = String(index + 1).replace(/\d/g, d => faDigits[Number(d)]);
                    badge.textContent = 'مرحله ' + numFa;
                }
            });
        }

        window.addEventListener('DOMContentLoaded', () => {
            const list = document.getElementById('signingStepsSortable');
            if (list && typeof window.Sortable !== 'undefined' && !list.dataset.sortableBound) {
                list.dataset.sortableBound = '1';
                window.Sortable.create(list, {
                    handle: '.signing-drag-handle',
                    draggable: '.signing-step-card',
                    animation: 180,
                    ghostClass: 'opacity-40',
                    onEnd: refreshSigningOrderBadges,
                });
            }
            refreshSigningOrderBadges();
        });
    </script>
@endsection
