@extends('layouts.user')

@php
    $title = 'تنظیم برچسب‌های ماژول نوبت‌دهی';
    $authUser = auth()->user();

    $quickAccessGroups = [
        [
            'title' => 'مدیریت نوبت‌دهی',
            'items' => array_values(array_filter([
                Route::has('user.booking.dashboard') ? [
                    'label' => 'داشبورد نوبت‌دهی',
                    'description' => 'نمای کلی آمار، درآمد و وضعیت نوبت‌ها',
                    'href' => route('user.booking.dashboard'),
                    'variant' => 'indigo',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
                ] : null,
                Route::has('user.booking.schedule.index') ? [
                    'label' => 'برنامه زمانی',
                    'description' => 'تقویم نوبت‌ها و زمان‌بندی روزانه',
                    'href' => route('user.booking.schedule.index'),
                    'variant' => 'emerald',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
                ] : null,
                Route::has('user.booking.appointments.index') ? [
                    'label' => 'لیست نوبت‌ها',
                    'description' => 'مشاهده و مدیریت تمامی نوبت‌ها',
                    'href' => route('user.booking.appointments.index'),
                    'variant' => 'sky',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>',
                ] : null,
                Route::has('user.booking.services.index') ? [
                    'label' => $labelServices ?? 'سرویس‌ها',
                    'description' => 'مدیریت خدمات، تعرفه‌ها و فرم‌های اختصاصی',
                    'href' => route('user.booking.services.index'),
                    'variant' => 'amber',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
                ] : null,
                Route::has('user.booking.settings.edit') ? [
                    'label' => 'تنظیمات نوبت‌دهی',
                    'description' => 'تنظیمات عمومی، وضعیت‌ها و پیامک‌ها',
                    'href' => route('user.booking.settings.edit'),
                    'variant' => 'slate',
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
                ] : null,
            ])),
        ],
    ];

    $presets = [
        [
            'title' => 'زیبایی و سالن',
            'provider' => 'متخصص',
            'providers' => 'متخصصین',
            'service' => 'لاین',
            'services' => 'لاین‌ها',
            'client' => 'مشتری',
            'clients' => 'مشتریان',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879M12 12L9.121 9.121m0 5.758a3 3 0 10-4.243 4.243 3 3 0 004.243-4.243zm0-5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243z"/>',
        ],
        [
            'title' => 'پزشکی و کلینیک',
            'provider' => 'پزشک',
            'providers' => 'پزشکان',
            'service' => 'خدمت',
            'services' => 'خدمات',
            'client' => 'بیمار',
            'clients' => 'بیماران',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>',
        ],
        [
            'title' => 'آزمایشگاه',
            'provider' => 'کارشناس',
            'providers' => 'کارشناسان',
            'service' => 'آزمایش',
            'services' => 'آزمایش‌ها',
            'client' => 'بیمار',
            'clients' => 'بیماران',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>',
        ],
        [
            'title' => 'مشاوره و روانشناسی',
            'provider' => 'مشاور',
            'providers' => 'مشاوران',
            'service' => 'جلسه',
            'services' => 'جلسات',
            'client' => 'مراجع',
            'clients' => 'مراجعین',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>',
        ],
        [
            'title' => 'حقوقی و وکالت',
            'provider' => 'وکیل',
            'providers' => 'وکلا',
            'service' => 'پرونده',
            'services' => 'پرونده‌ها',
            'client' => 'موکل',
            'clients' => 'موکلین',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>',
        ],
        [
            'title' => 'آموزش و تدریس',
            'provider' => 'استاد',
            'providers' => 'اساتید',
            'service' => 'کلاس',
            'services' => 'کلاس‌ها',
            'client' => 'دانش‌پذیر',
            'clients' => 'دانش‌پذیران',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>',
        ],
        [
            'title' => 'عمومی سیستم',
            'provider' => 'ارائه‌دهنده',
            'providers' => 'ارائه‌دهندگان',
            'service' => 'سرویس',
            'services' => 'سرویس‌ها',
            'client' => 'مراجع',
            'clients' => 'مراجعین',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>',
        ],
    ];
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
         x-data="{
             provider: @js(old('label_provider', $labelProvider ?? 'ارائه‌دهنده')),
             providers: @js(old('label_providers', $labelProviders ?? 'ارائه‌دهندگان')),
             service: @js(old('label_service', $labelService ?? 'سرویس')),
             services: @js(old('label_services', $labelServices ?? 'سرویس‌ها')),
             client: @js(old('label_client', $labelClient ?? 'مراجع')),
             clients: @js(old('label_clients', $labelClients ?? 'مراجعین')),
             setPreset(p, ps, s, ss, c, cs) {
                 this.provider = p;
                 this.providers = ps;
                 this.service = s;
                 this.services = ss;
                 this.client = c;
                 this.clients = cs;
                 window.toast?.info('الگوی «' + p + ' / ' + s + ' / ' + c + '» در پیش‌نمایش اعمال شد.', 'تغییر الگو');
             },
             resetDefaults() {
                 this.provider = 'ارائه‌دهنده';
                 this.providers = 'ارائه‌دهندگان';
                 this.service = 'سرویس';
                 this.services = 'سرویس‌ها';
                 this.client = 'مراجع';
                 this.clients = 'مراجعین';
                 window.toast?.info('مقادیر به حالت پیش‌فرض سیستم بازگردانده شدند.', 'بازنشانی');
             }
         }">

        {{-- مسیر راهنما و هدر صفحه --}}
        <header class="space-y-2.5 sm:space-y-3">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            {{ $title }}
                        </h1>
                        <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                            شخصی‌سازی عناوین ارائه‌دهندگان، خدمات و مراجعین در کل ماژول نوبت‌دهی
                        </p>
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

        {{-- هشدارها --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                        :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- الگوهای آماده بر اساس صنف --}}
        <section
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs p-4 sm:p-6 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span
                        class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/40 shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">الگوهای پیشنهادی بر اساس
                            نوع کسب‌وکار</h2>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">با انتخاب هر الگو، عناوین
                            ارائه‌دهنده، سرویس و مراجع بلافاصله در فرم و پیش‌نمایش جایگذاری می‌شوند.</p>
                    </div>
                </div>
                <x-ui.badge variant="indigo" size="xs">انتخاب سریع</x-ui.badge>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-2.5 sm:gap-3">
                @foreach($presets as $preset)
                    <button type="button"
                            @click="setPreset(@js($preset['provider']), @js($preset['providers']), @js($preset['service']), @js($preset['services']), @js($preset['client']), @js($preset['clients']))"
                            class="group text-right p-3 rounded-2xl border transition-all duration-150 cursor-pointer flex flex-col gap-2 active:scale-[0.98]"
                            :class="(provider === @js($preset['provider']) && providers === @js($preset['providers']) && service === @js($preset['service']) && services === @js($preset['services']) && client === @js($preset['client']) && clients === @js($preset['clients']))
                                ? 'bg-indigo-50/80 dark:bg-indigo-950/40 border-indigo-300 dark:border-indigo-700 ring-2 ring-indigo-500/15 shadow-xs'
                                : 'bg-gray-50/70 dark:bg-gray-900/40 border-gray-200/80 dark:border-gray-700/60 hover:border-indigo-300 dark:hover:border-indigo-700 hover:bg-white dark:hover:bg-gray-800'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="w-8 h-8 rounded-xl flex items-center justify-center transition-colors shrink-0"
                                  :class="(provider === @js($preset['provider']) && providers === @js($preset['providers']) && service === @js($preset['service']) && services === @js($preset['services']) && client === @js($preset['client']) && clients === @js($preset['clients']))
                                      ? 'bg-indigo-600 text-white'
                                      : 'bg-white dark:bg-gray-800 text-gray-500 dark:text-gray-400 border border-gray-200/70 dark:border-gray-700 group-hover:text-indigo-600'">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="1.9">
                                    {!! $preset['icon'] !!}
                                </svg>
                            </span>
                            <span
                                x-show="provider === @js($preset['provider']) && providers === @js($preset['providers']) && service === @js($preset['service']) && services === @js($preset['services']) && client === @js($preset['client']) && clients === @js($preset['clients'])"
                                x-cloak
                                class="w-5 h-5 rounded-full bg-indigo-600 text-white flex items-center justify-center shrink-0">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        </div>
                        <div>
                            <div
                                class="text-xs font-black text-gray-900 dark:text-white truncate">{{ $preset['title'] }}</div>
                            <div class="text-[11px] font-medium text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                {{ $preset['provider'] }} / {{ $preset['service'] }} / {{ $preset['client'] }}
                            </div>
                        </div>
                    </button>
                @endforeach
            </div>
        </section>

        {{-- فرم تنظیمات و پیش‌نمایش زنده --}}
        <form method="POST" action="{{ route('admin.booking.settings.label.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                {{-- ستون فرم --}}
                <div
                    class="lg:col-span-7 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 rounded-2xl shadow-xs space-y-6">
                    <div
                        class="flex items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-9 h-9 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 flex items-center justify-center shrink-0">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="1.9">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-gray-900 dark:text-white">عناوین نمایشی ماژول
                                    نوبت‌دهی</h2>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">این عبارات در تقویم،
                                    فرم‌های رزرو، فیلترها و گزارش‌ها جایگزین می‌شوند.</p>
                            </div>
                        </div>

                        <button type="button"
                                @click="resetDefaults()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold text-gray-600 dark:text-gray-300 bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5"/>
                            </svg>
                            <span>پیش‌فرض</span>
                        </button>
                    </div>

                    {{-- بخش ۱: ارائه‌دهندگان --}}
                    <div class="space-y-3">
                        <div class="flex items-center gap-2 text-xs font-black text-indigo-700 dark:text-indigo-300">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            <span>عناوین ارائه‌دهندگان خدمات</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="label_provider"
                                       class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    برچسب مفرد ارائه‌دهنده <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input id="label_provider"
                                           type="text"
                                           name="label_provider"
                                           x-model="provider"
                                           required
                                           class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 pr-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all"
                                           placeholder="مثلاً: پزشک، متخصص، مشاور">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                        </svg>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                    نمونه: <span class="text-indigo-600 dark:text-indigo-400 font-bold"
                                                 x-text="'انتخاب ' + (provider || 'ارائه‌دهنده')"></span>
                                </p>
                                @error('label_provider')
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-1.5">
                                <label for="label_providers"
                                       class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    برچسب جمع ارائه‌دهندگان <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input id="label_providers"
                                           type="text"
                                           name="label_providers"
                                           x-model="providers"
                                           required
                                           class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 pr-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all"
                                           placeholder="مثلاً: پزشکان، متخصصین، مشاوران">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                    نمونه: <span class="text-indigo-600 dark:text-indigo-400 font-bold"
                                                 x-text="'لیست ' + (providers || 'ارائه‌دهندگان')"></span>
                                </p>
                                @error('label_providers')
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- بخش ۲: سرویس‌ها و خدمات --}}
                    <div class="space-y-3 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2 text-xs font-black text-sky-700 dark:text-sky-300">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            <span>عناوین سرویس‌ها و خدمات</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="label_service"
                                       class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    برچسب مفرد سرویس <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input id="label_service"
                                           type="text"
                                           name="label_service"
                                           x-model="service"
                                           required
                                           class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 pr-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all"
                                           placeholder="مثلاً: خدمت، لاین، آزمایش، جلسه">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                        </svg>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                    نمونه: <span class="text-indigo-600 dark:text-indigo-400 font-bold"
                                                 x-text="'ایجاد ' + (service || 'سرویس') + ' جدید'"></span>
                                </p>
                                @error('label_service')
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-1.5">
                                <label for="label_services"
                                       class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    برچسب جمع سرویس‌ها <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input id="label_services"
                                           type="text"
                                           name="label_services"
                                           x-model="services"
                                           required
                                           class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 pr-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all"
                                           placeholder="مثلاً: خدمات، لاین‌ها، آزمایش‌ها، جلسات">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                                        </svg>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                    نمونه: <span class="text-indigo-600 dark:text-indigo-400 font-bold"
                                                 x-text="'لیست ' + (services || 'سرویس‌ها')"></span>
                                </p>
                                @error('label_services')
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    {{-- بخش ۳: مراجعین --}}
                    <div class="space-y-3 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2 text-xs font-black text-emerald-700 dark:text-emerald-300">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>عناوین مراجعین و بیماران</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="space-y-1.5">
                                <label for="label_client"
                                       class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    برچسب مفرد مراجع <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input id="label_client"
                                           type="text"
                                           name="label_client"
                                           x-model="client"
                                           required
                                           class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 pr-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all"
                                           placeholder="مثلاً: بیمار، مراجع، مشتری، موکل">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        </svg>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                    نمونه: <span class="text-indigo-600 dark:text-indigo-400 font-bold"
                                                 x-text="'پرونده ' + (client || 'مراجع')"></span>
                                </p>
                                @error('label_client')
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>

                            <div class="space-y-1.5">
                                <label for="label_clients"
                                       class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                    برچسب جمع مراجعین <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative flex items-center">
                                    <input id="label_clients"
                                           type="text"
                                           name="label_clients"
                                           x-model="clients"
                                           required
                                           class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 pr-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:bg-white dark:focus:bg-gray-900 focus:ring-2 focus:ring-indigo-500/20 outline-hidden transition-all"
                                           placeholder="مثلاً: بیماران، مراجعین، مشتریان، موکلین">
                                    <span
                                        class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                        </svg>
                                    </span>
                                </div>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500">
                                    نمونه: <span class="text-indigo-600 dark:text-indigo-400 font-bold"
                                                 x-text="'لیست ' + (clients || 'مراجعین')"></span>
                                </p>
                                @error('label_clients')
                                <p class="text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl bg-gray-50/80 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 p-3.5 flex items-start gap-2.5 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        <svg class="w-4 h-4 text-indigo-500 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>تغییرات بلافاصله پس از ذخیره در تمام بخش‌های نوبت‌دهی، تقویم زمان‌بندی، فرم‌های رزرو آنلاین و گزارش‌ها اعمال خواهند شد.</span>
                    </div>
                </div>

                {{-- ستون پیش‌نمایش زنده --}}
                <div
                    class="lg:col-span-5 lg:sticky lg:top-6 bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/60 p-5 sm:p-6 rounded-2xl shadow-xs space-y-4">
                    <div
                        class="flex items-center justify-between gap-2 pb-3.5 border-b border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2">
                            <span
                                class="w-8 h-8 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800/40 flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">پیش‌نمایش زنده
                                    در رابط کاربری</h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">نمای واقعی در تقویم و ویزارد
                                    نوبت</p>
                            </div>
                        </div>
                        <x-ui.badge variant="emerald" size="xs" dot>زنده</x-ui.badge>
                    </div>

                    <div class="space-y-2.5">
                        <div
                            class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">عنوان منوی خدمات</span>
                            <span class="text-xs font-black text-gray-900 dark:text-white"
                                  x-text="'مدیریت ' + (services || 'سرویس‌ها')"></span>
                        </div>

                        <div
                            class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">دکمه ثبت سرویس</span>
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-600 text-white text-[11px] font-bold">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span x-text="'ایجاد ' + (service || 'سرویس') + ' جدید'"></span>
                            </span>
                        </div>

                        <div
                            class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">بخش برنامه کاری</span>
                            <span class="text-xs font-bold text-gray-800 dark:text-gray-200"
                                  x-text="'برنامه کاری ' + (providers || 'ارائه‌دهندگان')"></span>
                        </div>

                        <div
                            class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">انتخاب در ویزارد نوبت</span>
                            <span class="text-xs font-black text-indigo-600 dark:text-indigo-400"
                                  x-text="'انتخاب ' + (provider || 'ارائه‌دهنده') + ' و ' + (service || 'سرویس')"></span>
                        </div>

                        <div
                            class="p-3 rounded-xl bg-gray-50/90 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-2">
                            <span class="text-[11px] text-gray-500 dark:text-gray-400">خلاصه کارت پذیرش</span>
                            <span class="text-[11px] font-bold text-gray-600 dark:text-gray-300"
                                  x-text="'پرونده ' + (client || 'مراجع') + ' • لیست ' + (clients || 'مراجعین')"></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- نوار ذخیره چسبان --}}
            <x-ui.submit-bar
                :cancel-href="Route::has('user.booking.schedule.index') ? route('user.booking.schedule.index') : route('admin.dashboard')"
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
