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
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 pb-32 md:pb-12 space-y-6 sm:space-y-8">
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

        <form action="{{ route('user.contracts.settings.update') }}" method="POST" class="space-y-6">
            @csrf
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

            <x-ui.submit-bar
                submit-label="ذخیره تنظیمات"
                :cancel-href="route('user.contracts.index')"
                cancel-label="بازگشت"
            />
        </form>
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
    </script>
@endsection
