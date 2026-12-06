@extends('layouts.user')

@php
    $title = 'تنظیمات داک موبایل';

    $quickAccessGroups = [
        [
            'title' => 'تنظیمات و ظاهر',
            'items' => array_values(array_filter([
                Route::has('settings.index') ? [
                    'label' => 'تنظیمات عمومی سیستم',
                    'description' => 'پیکربندی کلی، برندینگ و پوسته‌ها',
                    'href' => route('settings.index'),
                    'variant' => 'indigo',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
                ] : null,
                Route::has('user.dashboard') ? [
                    'label' => 'داشبورد کاربری',
                    'description' => 'مشاهده صفحه اصلی پنل CRM',
                    'href' => route('user.dashboard'),
                    'variant' => 'emerald',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
                ] : null,
            ])),
        ],
    ];

    $actionTypeOptions = [
        ['value' => 'route', 'label' => 'مسیر سیستم (Route)'],
        ['value' => 'url', 'label' => 'لینک دلخواه (URL)'],
        ['value' => 'command_palette', 'label' => 'پالت دستورات (جستجو)'],
        ['value' => 'mobile_sidebar', 'label' => 'باز کردن منوی موبایل'],
    ];

    $routeSelectOptions = collect($routePresets ?? [])->map(fn ($p) => [
        'value' => $p['route'],
        'label' => $p['label'],
        'subtitle' => $p['route'],
        'icon' => $icons[$p['icon']]['path'] ?? null,
    ])->values()->all();

    $iconSelectOptions = collect($icons ?? [])->map(fn ($meta, $key) => [
        'value' => $key,
        'label' => $meta['label'],
        'subtitle' => $key,
        'icon' => $meta['path'] ?? null,
    ])->values()->all();

    $sectionOptions = [
        'main'  => 'نوار اصلی داک',
        'quick' => 'منوی دسترسی سریع',
    ];

    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/60 px-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
         x-data="mobileDockEditor(@js($config), @js($icons), @js($routePresets))">

        <header class="space-y-2.5 sm:space-y-3">
            <div class="flex flex-row items-center justify-between gap-2 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            {{ $title }}
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                    <x-ui.quick-access :groups="$quickAccessGroups"/>
                    @if(Route::has('admin.dashboard'))
                        <a href="{{ route('admin.dashboard') }}"
                           title="بازگشت به داشبورد"
                           aria-label="بازگشت به داشبورد"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold shadow-2xs transition-colors whitespace-nowrap">
                            <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor"
                                 viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            <span class="hidden sm:inline">داشبورد ادمین</span>
                        </a>
                    @endif
                </div>
            </div>
        </header>

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                        :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        <form x-ref="resetForm" method="POST" action="{{ route('user.settings.mobile-dock.reset') }}" class="hidden">
            @csrf
        </form>

        <form method="POST" action="{{ route('user.settings.mobile-dock.update') }}" class="space-y-6">
            @csrf
            <input type="hidden" name="config_json" :value="JSON.stringify(config)">

            <section
                class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 rounded-2xl shadow-xs space-y-5">
                <div
                    class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/40 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="1.9">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-gray-900 dark:text-white">پیکربندی دکمه‌های داک</h2>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button"
                                @click="addItem(activeSection === 'main' ? 'items' : 'quick_items')"
                                :title="activeSection === 'main' ? 'افزودن دکمه جدید' : 'افزودن اقدام سریع'"
                                :aria-label="activeSection === 'main' ? 'افزودن دکمه جدید' : 'افزودن اقدام سریع'"
                                class="w-9 h-9 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white inline-flex items-center justify-center shadow-xs transition-all active:scale-95 cursor-pointer">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                        </button>

                        <button type="button"
                                @click="triggerReset()"
                                class="inline-flex items-center gap-1.5 h-9 px-3 rounded-xl text-[11px] font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5"/>
                            </svg>
                            <span>پیش‌فرض</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div
                        class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40">
                        <div>
                            <div class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">نمایش داک در
                                موبایل
                            </div>
                        </div>
                        <x-ui.toggle x-model="config.enabled"/>
                    </div>

                    <div
                        class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40">
                        <div>
                            <div class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">دکمه دسترسی سریع
                            </div>
                        </div>
                        <x-ui.toggle x-model="config.show_quick_button"/>
                    </div>
                </div>

                <div class="pt-1">
                    <x-ui.segmented-button
                        model="activeSection"
                        :options="$sectionOptions"
                        size="md"
                    />
                </div>

                <div x-show="activeSection === 'main'" x-ref="mainSortable" class="space-y-3.5">
                    <template x-for="(item, index) in config.items" :key="item.id || index">
                        <div data-sortable-item
                             class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 p-4 sm:p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <button type="button" data-drag-handle title="جابه‌جایی ترتیب"
                                            class="w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 flex items-center justify-center cursor-grab active:cursor-grabbing shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01"/>
                                        </svg>
                                    </button>
                                    <span
                                        class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 text-xs font-black text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  :d="iconPath(item.icon)"/>
                                        </svg>
                                    </span>
                                    <span class="text-xs font-black text-gray-800 dark:text-gray-200"
                                          x-text="(index + 1) + '. ' + (item.label || 'دکمه جدید')"></span>
                                    <x-ui.toggle x-model="item.enabled" size="sm"/>
                                </div>

                                <div class="flex items-center gap-2">
                                    <x-ui.delete-button size="sm" @confirmed="removeItem('items', index)"/>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div>
                                    <label class="{{ $labelClass }}">عنوان دکمه</label>
                                    <input type="text" x-model="item.label" placeholder="مثلاً: خانه"
                                           class="{{ $inputClass }}">
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">آیکون</label>
                                    <x-ui.searchable-select
                                        x-model="item.icon"
                                        :options="$iconSelectOptions"
                                        :clearable="false"
                                        placeholder="انتخاب آیکون..."
                                        search-placeholder="جستجو در آیکون‌ها..."
                                    />
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">نوع عملکرد</label>
                                    <x-ui.select
                                        x-model="item.type"
                                        :options="$actionTypeOptions"
                                        :searchable="false"
                                        :clearable="false"
                                        placeholder="انتخاب نوع..."
                                    />
                                </div>

                                <div x-show="item.type === 'route'">
                                    <label class="{{ $labelClass }}">مسیر سیستم (Route)</label>
                                    <x-ui.searchable-select
                                        x-model="item.route"
                                        @change="applyPresetMeta(item)"
                                        :options="$routeSelectOptions"
                                        :clearable="false"
                                        placeholder="جستجو و انتخاب مسیر..."
                                        search-placeholder="جستجو در مسیرها..."
                                    />
                                </div>

                                <div x-show="item.type === 'url'">
                                    <label class="{{ $labelClass }}">آدرس لینک (URL)</label>
                                    <input type="text" x-model="item.url" dir="ltr" placeholder="/user/clients"
                                           class="{{ $inputClass }}">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div x-show="activeSection === 'quick'" x-ref="quickSortable" x-cloak class="space-y-3.5">
                    <template x-for="(qItem, index) in config.quick_items" :key="qItem.id || index">
                        <div data-sortable-item
                             class="rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 p-4 sm:p-5 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <button type="button" data-drag-handle title="جابه‌جایی ترتیب"
                                            class="w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 flex items-center justify-center cursor-grab active:cursor-grabbing shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01"/>
                                        </svg>
                                    </button>
                                    <span
                                        class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 text-xs font-black text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  :d="iconPath(qItem.icon)"/>
                                        </svg>
                                    </span>
                                    <span class="text-xs font-black text-gray-800 dark:text-gray-200"
                                          x-text="(index + 1) + '. ' + (qItem.label || 'اقدام جدید')"></span>
                                    <x-ui.toggle x-model="qItem.enabled" size="sm"/>
                                </div>

                                <div class="flex items-center gap-2">
                                    <x-ui.delete-button size="sm" @confirmed="removeItem('quick_items', index)"/>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                                <div>
                                    <label class="{{ $labelClass }}">عنوان اقدام</label>
                                    <input type="text" x-model="qItem.label" placeholder="مثلاً: ثبت مشتری جدید"
                                           class="{{ $inputClass }}">
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">توضیح کوتاه (اختیاری)</label>
                                    <input type="text" x-model="qItem.description" placeholder="مثلاً: ایجاد پرونده"
                                           class="{{ $inputClass }}">
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">آیکون</label>
                                    <x-ui.searchable-select
                                        x-model="qItem.icon"
                                        :options="$iconSelectOptions"
                                        :clearable="false"
                                        placeholder="انتخاب آیکون..."
                                        search-placeholder="جستجو در آیکون‌ها..."
                                    />
                                </div>

                                <div>
                                    <label class="{{ $labelClass }}">نوع عملکرد</label>
                                    <x-ui.select
                                        x-model="qItem.type"
                                        :options="$actionTypeOptions"
                                        :searchable="false"
                                        :clearable="false"
                                        placeholder="انتخاب نوع..."
                                    />
                                </div>

                                <div x-show="qItem.type === 'route'">
                                    <label class="{{ $labelClass }}">مسیر سیستم (Route)</label>
                                    <x-ui.searchable-select
                                        x-model="qItem.route"
                                        @change="applyPresetMeta(qItem)"
                                        :options="$routeSelectOptions"
                                        :clearable="false"
                                        placeholder="جستجو و انتخاب مسیر..."
                                        search-placeholder="جستجو در مسیرها..."
                                    />
                                </div>

                                <div x-show="qItem.type === 'url'">
                                    <label class="{{ $labelClass }}">آدرس لینک (URL)</label>
                                    <input type="text" x-model="qItem.url" dir="ltr" placeholder="/user/clients/create"
                                           class="{{ $inputClass }}">
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </section>

            <section
                class="bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 rounded-2xl shadow-xs space-y-4">
                <div
                    class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-700/60">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">پیش‌نمایش زنده داک موبایل</h3>
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-3xl bg-gradient-to-b from-gray-100 to-gray-200/70 dark:from-gray-900 dark:to-gray-950 border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 min-h-[190px] flex flex-col justify-end items-center relative overflow-visible">
                    <template x-if="!config.enabled">
                        <div class="text-xs font-bold text-gray-400 dark:text-gray-500 py-8">
                            داک موبایل غیرفعال است
                        </div>
                    </template>

                    <template x-if="config.enabled">
                        <div class="relative flex items-center gap-2 max-w-full">
                            <div
                                class="flex min-w-0 items-center gap-1 rounded-full p-1.5 bg-white/85 dark:bg-gray-900/85 backdrop-blur-xl border border-white/80 dark:border-gray-700/80 shadow-[inset_0_0_0_1px_rgba(255,255,255,0.4),0_6px_16px_rgba(0,0,0,0.08)] overflow-x-auto">
                                <template x-for="(item, idx) in enabledMainItems()" :key="item.id || idx">
                                    <button type="button"
                                            @click="previewActiveIdx = idx"
                                            class="flex h-10 shrink-0 items-center gap-1.5 rounded-full px-3 transition-all cursor-pointer"
                                            :class="previewActiveIdx === idx
                                                ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-white font-bold shadow-[inset_0_1px_0_rgba(255,255,255,0.85),0_3px_8px_rgba(79,70,229,0.14)]'
                                                : 'text-gray-600 dark:text-gray-300 hover:bg-gray-950/5 dark:hover:bg-white/10'">
                                        <svg class="size-5 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  :d="iconPath(item.icon)"/>
                                        </svg>
                                        <span x-show="previewActiveIdx === idx"
                                              class="whitespace-nowrap text-xs font-bold"
                                              x-text="item.label || 'لینک'"></span>
                                    </button>
                                </template>
                            </div>

                            <template x-if="config.show_quick_button && enabledQuickItems().length > 0">
                                <div class="relative shrink-0">
                                    <button type="button"
                                            @click="previewQuickOpen = !previewQuickOpen"
                                            class="relative grid size-14 place-items-center rounded-full bg-indigo-600 hover:bg-indigo-700 text-white shadow-[0_10px_28px_-8px_rgba(var(--brand-primary-rgb,79,70,229),0.55)] transition-transform active:scale-95 cursor-pointer">
                                        <svg x-show="!previewQuickOpen" class="size-6" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M13 10V3L4 14h7v7l9-11h-7z"/>
                                        </svg>
                                        <svg x-show="previewQuickOpen" x-cloak class="size-6" fill="none"
                                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>

                                    <div x-show="previewQuickOpen"
                                         x-cloak
                                         @click.outside="previewQuickOpen = false"
                                         class="absolute bottom-full end-0 mb-3 w-72 rounded-3xl bg-white/95 dark:bg-gray-900/95 backdrop-blur-2xl border border-white/70 dark:border-gray-700/60 p-2 shadow-2xl z-20">
                                        <template x-for="(qItem, qIdx) in enabledQuickItems()" :key="qItem.id || qIdx">
                                            <div
                                                class="flex items-center gap-2.5 rounded-2xl px-3 py-2 text-start hover:bg-indigo-50/80 dark:hover:bg-indigo-950/40">
                                                <span
                                                    class="grid size-8 shrink-0 place-items-center rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100/80 dark:border-indigo-800/40">
                                                    <svg class="size-4" fill="none" viewBox="0 0 24 24"
                                                         stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              :d="iconPath(qItem.icon)"/>
                                                    </svg>
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <div
                                                        class="truncate text-xs font-bold text-gray-900 dark:text-gray-100"
                                                        x-text="qItem.label"></div>
                                                    <div x-show="qItem.description"
                                                         class="truncate text-[10px] text-gray-500 dark:text-gray-400"
                                                         x-text="qItem.description"></div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>

                <p class="text-[11px] text-gray-500 dark:text-gray-400">
                    روی هر آیکون در پیش‌نمایش کلیک کنید تا حالت فعال آن را ببینید، یا دکمه دسترسی سریع را بزنید تا منوی
                    بازشونده نمایش داده شود.
                </p>
            </section>

            <x-ui.submit-bar
                :cancel-href="Route::has('admin.dashboard') ? route('admin.dashboard') : route('user.dashboard')"
                cancel-label="انصراف و بازگشت"
                submit-label="ذخیره تغییرات داک موبایل"
            >
            </x-ui.submit-bar>
        </form>
    </div>

    <script>
        function mobileDockEditor(initialConfig, icons, routePresets) {
            return {
                config: initialConfig,
                icons: icons,
                routePresets: routePresets,
                activeSection: 'main',
                previewActiveIdx: 0,
                previewQuickOpen: false,

                init() {
                    this.$nextTick(() => {
                        this.initSortable(this.$refs.mainSortable, 'items');
                        this.initSortable(this.$refs.quickSortable, 'quick_items');
                    });
                },

                initSortable(container, listKey) {
                    if (!container || typeof window.Sortable === 'undefined') return;
                    window.Sortable.create(container, {
                        animation: 180,
                        draggable: '[data-sortable-item]',
                        handle: '[data-drag-handle]',
                        ghostClass: 'opacity-50',
                        onEnd: (evt) => {
                            const {oldIndex, newIndex} = evt;
                            if (oldIndex === undefined || newIndex === undefined || oldIndex === newIndex) return;
                            const parent = evt.from;
                            const itemEl = evt.item;
                            const items = Array.from(parent.querySelectorAll(':scope > [data-sortable-item]'));
                            const refNode = oldIndex < newIndex
                                ? items[oldIndex]
                                : items[oldIndex + 1];
                            parent.insertBefore(itemEl, refNode || null);

                            const list = this.config[listKey];
                            const [moved] = list.splice(oldIndex, 1);
                            list.splice(newIndex, 0, moved);
                            window.toast?.info('ترتیب دکمه‌ها به‌روزرسانی شد.', 'چیدمان');
                        }
                    });
                },

                iconPath(key) {
                    return (this.icons[key] && this.icons[key].path) || this.icons['home'].path;
                },

                enabledMainItems() {
                    return (this.config.items || []).filter(i => i.enabled);
                },

                enabledQuickItems() {
                    return (this.config.quick_items || []).filter(i => i.enabled);
                },

                addItem(listKey) {
                    const defaultPreset = this.routePresets[0] || {route: '', label: 'دکمه جدید', icon: 'home'};
                    const newItem = {
                        id: listKey + '_' + Date.now(),
                        label: listKey === 'items' ? 'دکمه جدید' : 'اقدام جدید',
                        type: defaultPreset.route ? 'route' : 'url',
                        route: defaultPreset.route || '',
                        url: defaultPreset.route ? '' : '/',
                        icon: defaultPreset.icon || 'home',
                        enabled: true,
                    };
                    if (listKey === 'quick_items') {
                        newItem.description = '';
                    }
                    this.config[listKey].push(newItem);
                    window.toast?.info('آیتم جدید به لیست اضافه شد.', 'ویرایش داک');
                },

                removeItem(listKey, index) {
                    this.config[listKey].splice(index, 1);
                    if (this.previewActiveIdx >= this.enabledMainItems().length) {
                        this.previewActiveIdx = 0;
                    }
                    window.toast?.success('آیتم مورد نظر حذف شد.', 'حذف شد');
                },

                applyPresetMeta(item) {
                    const preset = this.routePresets.find(p => p.route === item.route);
                    if (preset) {
                        if (!item.label || item.label === 'دکمه جدید' || item.label === 'اقدام جدید') {
                            item.label = preset.label;
                        }
                        if (preset.icon) {
                            item.icon = preset.icon;
                        }
                    }
                },

                triggerReset() {
                    window.toast?.info('در حال بازگردانی تنظیمات به حالت پیش‌فرض...', 'بازنشانی');
                    this.$refs.resetForm.submit();
                }
            };
        }
    </script>
@endsection
