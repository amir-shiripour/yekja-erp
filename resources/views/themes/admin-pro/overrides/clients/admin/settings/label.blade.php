{{-- Admin Pro Override: clients::admin.settings.label --}}
@extends('layouts.user')

@php
    $title = 'تنظیم برچسب‌های ماژول مشتریان';
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $authUser = auth()->user();

    $quickAccessGroups = [
        [
            'title' => 'تنظیمات ماژول',
            'items' => array_values(array_filter([
                Route::has('user.clients.index') ? [
                    'label' => 'لیست ' . $labelPlural,
                    'description' => 'مشاهده و مدیریت پرونده‌های فعال',
                    'href' => route('user.clients.index'),
                    'variant' => 'indigo',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
                ] : null,
                Route::has('user.settings.clients.dashboard') ? [
                    'label' => 'داشبورد و پرتال',
                    'description' => 'تنظیمات برندینگ، ویجت‌ها و قوانین پرتال',
                    'href' => route('user.settings.clients.dashboard'),
                    'variant' => 'emerald',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>',
                ] : null,
                Route::has('user.settings.clients.forms') ? [
                    'label' => 'فرم‌ساز',
                    'description' => 'مدیریت فیلدهای سفارشی و گروهی',
                    'href' => route('user.settings.clients.forms'),
                    'variant' => 'sky',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
                ] : null,
                Route::has('user.settings.clients.statuses') ? [
                    'label' => 'وضعیت‌ها',
                    'description' => 'مدیریت برچسب و رنگ وضعیت پرونده',
                    'href' => route('user.settings.clients.statuses'),
                    'variant' => 'amber',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>',
                ] : null,
            ])),
        ],
    ];

    $presets = [
        [
            'title' => 'عمومی و تجاری',
            'singular' => 'مشتری',
            'plural' => 'مشتریان',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
        ],
        [
            'title' => 'پزشکی و کلینیک',
            'singular' => 'بیمار',
            'plural' => 'بیماران',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>',
        ],
        [
            'title' => 'آموزشی و آکادمی',
            'singular' => 'دانش‌آموز',
            'plural' => 'دانش‌آموزان',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>',
        ],
        [
            'title' => 'وکالت و مشاوره',
            'singular' => 'موکل',
            'plural' => 'موکلین',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>',
        ],
        [
            'title' => 'فروشگاهی و خرده‌فروشی',
            'singular' => 'خریدار',
            'plural' => 'خریداران',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"/>',
        ],
        [
            'title' => 'سازمانی و املاک',
            'singular' => 'متقاضی',
            'plural' => 'متقاضیان',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>',
        ],
    ];
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
         x-data="{
             singular: @js(old('label_singular', $labelSingular ?? 'مشتری')),
             plural: @js(old('label_plural', $labelPlural ?? 'مشتریان')),
             setPreset(s, p) {
                 this.singular = s;
                 this.plural = p;
                 window.toast?.info('الگوی «' + s + ' / ' + p + '» در پیش‌نمایش اعمال شد.', 'تغییر الگو');
             },
             resetDefaults() {
                 this.singular = 'مشتری';
                 this.plural = 'مشتریان';
                 window.toast?.info('مقادیر به حالت پیش‌فرض سیستم بازگردانده شدند.', 'بازنشانی');
             }
         }">

        {{-- مسیر راهنما و هدر صفحه --}}
        <header class="space-y-2.5 sm:space-y-3">
            <x-ui.breadcrumb :items="array_values(array_filter([
                Route::has('user.clients.index') ? ['label' => 'مدیریت ' . $labelPlural, 'href' => route('user.clients.index')] : ['label' => 'پیکربندی ماژول‌ها'],
                ['label' => 'برچسب‌های ماژول'],
            ]))" />

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            {{ $title }}
                        </h1>
                        <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                            شخصی‌سازی نام مفرد و جمع مخاطبان در کل پنل مدیریت و پرتال مشتریان
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                    <x-ui.quick-access :groups="$quickAccessGroups" />
                    @if(Route::has('admin.dashboard'))
                        <a href="{{ route('admin.dashboard') }}"
                           title="بازگشت به داشبورد"
                           aria-label="بازگشت به داشبورد"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold shadow-2xs transition-colors whitespace-nowrap">
                            <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            <span class="hidden sm:inline">داشبورد ادمین</span>
                        </a>
                    @endif
                </div>
            </div>
        </header>

        {{-- هشدارها --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- الگوهای آماده بر اساس صنف --}}
        <section class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs p-4 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/40 shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">الگوهای پیشنهادی بر اساس نوع کسب‌وکار</h2>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">با انتخاب هر الگو، عنوان مفرد و جمع بلافاصله در فرم و پیش‌نمایش جایگذاری می‌شوند.</p>
                    </div>
                </div>
                <x-ui.badge variant="indigo" size="xs">انتخاب سریع</x-ui.badge>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5 sm:gap-3">
                @foreach($presets as $preset)
                    <button type="button"
                            @click="setPreset(@js($preset['singular']), @js($preset['plural']))"
                            class="group text-right p-3 rounded-2xl border transition-all duration-150 cursor-pointer flex flex-col gap-2 active:scale-[0.98]"
                            :class="(singular === @js($preset['singular']) && plural === @js($preset['plural']))
                                ? 'bg-indigo-50/80 dark:bg-indigo-950/40 border-indigo-300 dark:border-indigo-700 ring-2 ring-indigo-500/15 shadow-xs'
                                : 'bg-gray-50/70 dark:bg-gray-900/40 border-gray-200/80 dark:border-gray-700/60 hover:border-indigo-300 dark:hover:border-indigo-700 hover:bg-white dark:hover:bg-gray-800'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="w-8 h-8 rounded-xl flex items-center justify-center transition-colors shrink-0"
                                  :class="(singular === @js($preset['singular']) && plural === @js($preset['plural']))
                                      ? 'bg-indigo-600 text-white'
                                      : 'bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 border border-gray-200/70 dark:border-gray-700 group-hover:text-indigo-600'">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    {!! $preset['icon'] !!}
                                </svg>
                            </span>
                            <span x-show="singular === @js($preset['singular']) && plural === @js($preset['plural'])"
                                  x-cloak
                                  class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        </div>
                        <div>
                            <div class="text-xs font-black text-gray-900 dark:text-white truncate">{{ $preset['title'] }}</div>
                            <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                {{ $preset['singular'] }} / {{ $preset['plural'] }}
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- فرم تنظیمات و پیش‌نمایش زنده --}}
        <form method="POST" action="{{ route('admin.clients.settings.label.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- ستون فرم --}}
                <div class="lg:col-span-7 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 rounded-2xl shadow-xs space-y-5">
                    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 flex items-center justify-center shrink-0">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-gray-900 dark:text-white">عناوین نمایشی ماژول</h2>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">این عبارات در منوها، دکمه‌ها، گزارش‌ها و پرتال مشتریان جایگزین می‌شوند.</p>
                            </div>
                        </div>

                        <button type="button"
                                @click="resetDefaults()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5"/>
                            </svg>
                            <span>پیش‌فرض</span>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                        <div class="space-y-1.5">
                            <label for="label_singular" class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                برچسب مفرد (Singular) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <input id="label_singular"
                                       type="text"
                                       name="label_singular"
                                       x-model="singular"
                                       required
                                       class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 pr-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all"
                                       placeholder="مثلاً: مشتری، بیمار، دانش‌آموز">
                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                    </svg>
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                نمونه: <span class="text-indigo-600 dark:text-indigo-400 font-bold" x-text="'افزودن ' + (singular || 'مشتری') + ' جدید'"></span>
                            </p>
                            @error('label_singular')
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="space-y-1.5">
                            <label for="label_plural" class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                برچسب جمع (Plural) <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative flex items-center">
                                <input id="label_plural"
                                       type="text"
                                       name="label_plural"
                                       x-model="plural"
                                       required
                                       class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 pr-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all"
                                       placeholder="مثلاً: مشتریان، بیماران، دانش‌آموزان">
                                <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </span>
                            </div>
                            <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                نمونه: <span class="text-indigo-600 dark:text-indigo-400 font-bold" x-text="'لیست ' + (plural || 'مشتریان')"></span>
                            </p>
                            @error('label_plural')
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="rounded-2xl bg-gray-50/80 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 p-3.5 flex items-start gap-2.5 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        <svg class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>تغییرات بلافاصله پس از ذخیره روی تمام بخش‌های CRM، عنوان تب مرورگر و هدر پرتال کلاینت اعمال خواهند شد.</span>
                    </div>
                </div>

                {{-- ستون پیش‌نمایش زنده --}}
                <div class="lg:col-span-5 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 rounded-2xl shadow-xs space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2">
                            <span class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">پیش‌نمایش زنده در رابط کاربری</h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">نمای واقعی در پنل مدیریت و پرتال</p>
                            </div>
                        </div>
                        <x-ui.badge variant="emerald" size="xs" dot>زنده</x-ui.badge>
                    </div>

                    <div class="space-y-2.5">
                        <div class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">عنوان منوی سایدبار</span>
                            <span class="text-xs font-black text-gray-900 dark:text-white" x-text="'مدیریت ' + (plural || 'مشتریان')"></span>
                        </div>

                        <div class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">دکمه ثبت رکورد</span>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-[11px] font-bold">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span x-text="'افزودن ' + (singular || 'مشتری') + ' جدید'"></span>
                            </span>
                        </div>

                        <div class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">سربرگ کارت پروفایل</span>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200" x-text="'اطلاعات پرونده ' + (singular || 'مشتری')"></span>
                        </div>

                        <div class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">عنوان پرتال کاربری</span>
                            <span class="text-xs font-black text-indigo-600 dark:text-indigo-400" x-text="'پنل ' + (plural || 'مشتریان')"></span>
                        </div>

                        <div class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">مسیر راهنما (Breadcrumb)</span>
                            <span class="text-[11px] font-bold text-gray-600 dark:text-gray-300" x-text="'داشبورد / ' + (plural || 'مشتریان') + ' / پرونده ' + (singular || 'مشتری')"></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- نوار ذخیره چسبان --}}
            <x-ui.submit-bar
                :cancel-href="Route::has('user.clients.index') ? route('user.clients.index') : route('admin.dashboard')"
                cancel-label="انصراف و بازگشت"
                submit-label="ذخیره تغییرات برچسب‌ها"
            >
                <button type="button"
                        @click="resetDefaults()"
                        class="h-10 px-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                    بازنشانی
                </button>
            </x-ui.submit-bar>
        </form>
    </div>
@endsection
