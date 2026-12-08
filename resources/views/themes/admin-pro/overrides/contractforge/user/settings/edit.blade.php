@extends('layouts.user')

@php
    $patternTokens = [
        '{PREFIX}' => 'پیشوند قرارداد',
        '{YEAR}' => 'سال جلالی جاری',
        '{MONTH}' => 'ماه جلالی جاری',
        '{DAY}' => 'روز جلالی جاری',
        '{COUNTER}' => 'شمارشگر خودکار',
    ];
@endphp

@section('content')
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-28 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">تنظیمات قراردادساز</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">پیکربندی فرمت شماره‌گذاری قراردادها و مقادیر اولیه شمارشگر</p>
            </div>
            <div>
                <x-ui.action-button :href="route('user.contracts.index')" variant="secondary" size="md">
                    مشاهده قراردادها
                </x-ui.action-button>
            </div>
        </div>

        {{-- Quick Access --}}
        <x-ui.quick-access
            title="دسترسی سریع قراردادساز"
            :items="[
                [
                    'title' => 'قراردادهای صادر شده',
                    'subtitle' => 'مشاهده و چاپ قراردادها',
                    'href' => route('user.contracts.index'),
                    'color' => 'indigo',
                    'icon' => '<svg class=\'w-4 h-4\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z\'/></svg>',
                ],
                [
                    'title' => 'قالب‌های قرارداد',
                    'subtitle' => 'طراحی و ویرایش قالب‌ها',
                    'href' => route('user.contracts.templates.index'),
                    'color' => 'emerald',
                    'icon' => '<svg class=\'w-4 h-4\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z\'/></svg>',
                ],
                [
                    'title' => 'قوانین تولید خودکار',
                    'subtitle' => 'شرط‌های صدور اتوماتیک',
                    'href' => route('user.contracts.rules.index'),
                    'color' => 'amber',
                    'icon' => '<svg class=\'w-4 h-4\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M13 10V3L4 14h7v7l9-11h-7z\'/></svg>',
                ],
            ]"
        />

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert type="success" dismissible>{{ session('success') }}</x-ui.alert>
        @endif

        <form action="{{ route('user.contracts.settings.update') }}" method="POST">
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
                :cancel-url="route('user.contracts.index')"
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
