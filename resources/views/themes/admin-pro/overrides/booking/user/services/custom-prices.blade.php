@php use Modules\Booking\Entities\BookingSetting; @endphp
@extends('layouts.user')

@php
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');
    $indexUrl = session('services_index_url', route('user.booking.services.index'));
    $settings = BookingSetting::current();
    $currencyLabel = ($settings && $settings->currency_unit === 'IRR') ? 'ریال' : 'تومان';
    $dentalChartEnabled = (bool) ($settings && $settings->cure_dental_chart_enabled);
    $toothNumberingSystem = $settings->cure_tooth_numbering_system ?? 'palmer';
    $title = 'قیمت‌گذاری پیشرفته ' . $serviceLabel . ': ' . $service->name;
@endphp

@section('title', $title)

@section('content')
    <div
        x-data="customPricesApp(@js($customPrices['tabs'] ?? []), {{ $dentalChartEnabled ? 'true' : 'false' }}, '{{ $toothNumberingSystem }}')"
        x-cloak
        class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">

        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-3 sm:space-y-4">

            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 11h.01M12 11h.01M15 11h.01M4 19h16a2 2 0 002-2V7a2 2 0 00-2-2H4a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            قیمت‌گذاری پیشرفته: {{ $service->name }}
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                            ساختاربندی تب‌ها، عناوین محاسبه، برندها و نگاشت نقشه دندانی ({{ $currencyLabel }})
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                    <button type="button"
                            @click="addTab()"
                            title="افزودن تب جدید"
                            aria-label="افزودن تب جدید"
                            class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs shadow-emerald-600/20 transition-all active:scale-95 cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        <span class="hidden sm:inline">تب جدید</span>
                    </button>

                    <a href="{{ route('user.booking.services.edit', $service) }}"
                       title="تنظیمات {{ $serviceLabel }}"
                       aria-label="تنظیمات {{ $serviceLabel }}"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span class="hidden sm:inline">تنظیمات {{ $serviceLabel }}</span>
                    </a>

                    <a href="{{ $indexUrl }}"
                       title="بازگشت به لیست"
                       aria-label="بازگشت به لیست"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت</span>
                    </a>
                </div>
            </div>
        </header>

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                        :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif

        @if($errors->any())
            <x-ui.alert variant="danger" title="خطا در اعتبارسنجی اطلاعات" :dismissible="true">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 shadow-xs flex items-center gap-3.5">
                <span
                    class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-gray-500 dark:text-gray-400">تعداد تب‌ها</p>
                    <p class="text-lg sm:text-xl font-black text-gray-900 dark:text-white tabular-nums mt-0.5">
                        <span x-text="toFaDigits(tabs.length)"></span>
                        <span class="text-xs font-bold text-gray-400 mr-0.5">تب</span>
                    </p>
                </div>
            </div>

            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 shadow-xs flex items-center gap-3.5">
                <span
                    class="w-11 h-11 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-800/50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-gray-500 dark:text-gray-400">عناوین محاسبه</p>
                    <p class="text-lg sm:text-xl font-black text-gray-900 dark:text-white tabular-nums mt-0.5">
                        <span x-text="toFaDigits(totalSectionsCount())"></span>
                        <span class="text-xs font-bold text-gray-400 mr-0.5">عنوان</span>
                    </p>
                </div>
            </div>

            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 shadow-xs flex items-center gap-3.5">
                <span
                    class="w-11 h-11 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800/50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-gray-500 dark:text-gray-400">کل برندها و گزینه‌ها</p>
                    <p class="text-lg sm:text-xl font-black text-gray-900 dark:text-white tabular-nums mt-0.5">
                        <span x-text="toFaDigits(totalBrandsCount())"></span>
                        <span class="text-xs font-bold text-gray-400 mr-0.5">گزینه</span>
                    </p>
                </div>
            </div>

            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 shadow-xs flex items-center gap-3.5">
                <span
                    class="w-11 h-11 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-800/50 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-bold text-gray-500 dark:text-gray-400">نقشه دندانی</p>
                    <p class="text-sm sm:text-base font-black mt-0.5 {{ $dentalChartEnabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400' }}">
                        {{ $dentalChartEnabled ? 'فعال (' . strtoupper($toothNumberingSystem) . ')' : 'غیرفعال' }}
                    </p>
                </div>
            </div>
        </div>

        <form x-ref="form"
              method="POST"
              action="{{ route('user.booking.services.custom-prices.update', $service->id) }}"
              class="space-y-5">
            @csrf

            <div
                class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-3 sm:p-4">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div class="flex items-center gap-2 overflow-x-auto pb-1 flex-1 min-w-0">
                        <template x-for="(tab, tIdx) in tabs" :key="tIdx">
                            <button type="button"
                                    @click="activeTab = tIdx"
                                    :class="activeTab === tIdx
                                        ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-600/25 border-indigo-600'
                                        : 'bg-gray-50 dark:bg-gray-900/50 text-gray-600 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:bg-gray-100 dark:hover:bg-gray-700/60'"
                                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border text-xs sm:text-sm font-bold transition-all cursor-pointer whitespace-nowrap shrink-0">
                                <span x-text="tab.title || 'تب بدون نام'"></span>
                                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black tabular-nums"
                                      :class="activeTab === tIdx ? 'bg-white/20 text-white' : 'bg-gray-200/80 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                                      x-text="toFaDigits((tab.sections || []).length)"></span>
                            </button>
                        </template>

                        <template x-if="tabs.length === 0">
                            <span class="text-xs font-medium text-gray-400 dark:text-gray-500 px-2 py-1.5">
                                هنوز هیچ تبی ایجاد نشده است.
                            </span>
                        </template>
                    </div>

                    <button type="button"
                            @click="addTab()"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/50 text-xs font-bold transition-colors cursor-pointer shrink-0">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        <span>افزودن تب</span>
                    </button>
                </div>
            </div>

            <template x-if="tabs.length === 0">
                <div
                    class="flex flex-col items-center justify-center text-center py-12 px-6 bg-white dark:bg-gray-800 border border-dashed border-gray-200 dark:border-gray-700/80 rounded-2xl space-y-4">
                    <div
                        class="w-16 h-16 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-500 dark:text-amber-400 flex items-center justify-center shadow-xs">
                        <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                        </svg>
                    </div>
                    <div class="space-y-1 max-w-sm">
                        <h3 class="text-sm font-black text-gray-800 dark:text-gray-100">هنوز هیچ تب تعرفه‌ای وجود
                            ندارد</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">برای دسته‌بندی تعرفه‌ها و برندهای
                            این {{ $serviceLabel }} اولین تب را بسازید.</p>
                    </div>
                    <button type="button"
                            @click="addTab()"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-xs shadow-emerald-600/20 transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                        </svg>
                        <span>اولین تب را بساز</span>
                    </button>
                </div>
            </template>

            <template x-for="(tab, tIdx) in tabs" :key="tIdx">
                <div x-show="activeTab === tIdx"
                     class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-5 sm:p-6 space-y-6">
                    <div
                        class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-gray-100 dark:border-gray-700/60">
                        <div class="flex-1 space-y-1.5">
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">عنوان تب
                                فعال</label>
                            <input type="text"
                                   x-model="tab.title"
                                   :name="`tabs[${tIdx}][title]`"
                                   placeholder="مثلاً: ایمپلنت، کامپوزیت، ارتودنسی..."
                                   class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-4 text-sm font-black text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"/>
                        </div>

                        <div class="flex items-center justify-between sm:justify-end gap-2.5 shrink-0">
                            <span
                                class="px-3 py-1.5 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200/80 dark:border-gray-700/60 text-xs font-bold text-gray-600 dark:text-gray-300"
                                x-text="`${toFaDigits(tab.sections.length)} عنوان محاسبه`"></span>
                            <x-ui.delete-button size="sm" @confirmed="removeTab(tIdx)" title="حذف کامل این تب"/>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="w-8 h-8 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                                    </svg>
                                </span>
                                <div>
                                    <h2 class="text-sm font-black text-gray-900 dark:text-white">عنوان‌ها و گزینه‌های
                                        قیمت‌گذاری</h2>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400">برای هر عنوان می‌توانید نوع
                                        محاسبه و برندهای زیرمجموعه تعریف کنید</p>
                                </div>
                            </div>

                            <button type="button"
                                    @click="openSectionModal(tIdx)"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold shadow-xs shadow-amber-500/20 transition-all active:scale-95 cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                                </svg>
                                <span>افزودن عنوان جدید</span>
                            </button>
                        </div>

                        <template x-if="tab.sections.length === 0">
                            <div
                                class="text-center py-8 px-4 rounded-2xl border border-dashed border-gray-200 dark:border-gray-700/70 bg-gray-50/40 dark:bg-gray-900/20">
                                <p class="text-xs font-medium text-gray-400 dark:text-gray-500">هنوز عنوانی به این تب
                                    اضافه نشده است.</p>
                            </div>
                        </template>

                        <template x-for="(section, sIdx) in tab.sections" :key="sIdx">
                            <div
                                class="rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-white dark:bg-gray-800 shadow-2xs transition-colors hover:border-indigo-200 dark:hover:border-indigo-700/60">

                                <input type="hidden" :name="`tabs[${tIdx}][sections][${sIdx}][title]`"
                                       :value="section.title"/>
                                <input type="hidden" :name="`tabs[${tIdx}][sections][${sIdx}][type]`"
                                       :value="section.type"/>

                                <div
                                    class="flex flex-wrap items-center justify-between gap-3 px-4 sm:px-5 py-3.5 bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-200/70 dark:border-gray-700/60 rounded-t-2xl">
                                    <div class="flex items-center gap-2.5 min-w-0 flex-wrap">
                                        <span
                                            class="w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/60 dark:border-indigo-800/50 text-xs font-black flex items-center justify-center shrink-0 tabular-nums"
                                            x-text="toFaDigits(sIdx + 1)"></span>
                                        <span class="text-sm font-black text-gray-900 dark:text-white truncate"
                                              x-text="section.title || 'عنوان بدون نام'"></span>
                                        <span
                                            class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200/80 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800/60 truncate max-w-[240px]"
                                            x-text="section.type"></span>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <span
                                            class="px-2.5 py-1 rounded-full bg-gray-100 dark:bg-gray-800 text-[11px] font-bold text-gray-500 dark:text-gray-400 tabular-nums"
                                            x-text="`${toFaDigits(section.brands.length)} گزینه`"></span>

                                        <x-ui.action-button variant="indigo" size="sm"
                                                            @click="openSectionModal(tIdx, sIdx)" title="ویرایش عنوان">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </x-ui.action-button>

                                        <x-ui.delete-button size="sm" @confirmed="removeSection(tIdx, sIdx)"
                                                            title="حذف عنوان"/>
                                    </div>
                                </div>

                                <div class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                    <template x-if="section.brands.length > 0">
                                        <div
                                            class="hidden md:grid grid-cols-12 gap-3 px-5 py-2.5 bg-gray-50/40 dark:bg-gray-900/20 text-[11px] font-bold text-gray-500 dark:text-gray-400">
                                            <span
                                                :class="section.type === 'براساس نقشه دندانی' ? 'col-span-4' : 'col-span-6'">نام گزینه / تعرفه</span>
                                            <template x-if="section.type === 'براساس نقشه دندانی'">
                                                <span class="col-span-3">دندان‌های منتسب</span>
                                            </template>
                                            <span
                                                :class="section.type === 'براساس نقشه دندانی' ? 'col-span-3' : 'col-span-4'">قیمت ({{ $currencyLabel }})</span>
                                            <span class="col-span-1 text-center">اقساطی</span>
                                            <span class="col-span-1 text-left">حذف</span>
                                        </div>
                                    </template>

                                    <template x-for="(brand, bIdx) in section.brands" :key="bIdx">
                                        <div
                                            class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-center p-4 sm:px-5 hover:bg-gray-50/60 dark:hover:bg-gray-900/20 transition-colors">
                                            <input type="hidden"
                                                   :name="`tabs[${tIdx}][sections][${sIdx}][brands][${bIdx}][brand_uuid]`"
                                                   :value="brand.brand_uuid"/>


                                            <div
                                                :class="section.type === 'براساس نقشه دندانی' ? 'md:col-span-4' : 'md:col-span-6'">
                                                <label
                                                    class="md:hidden block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">نام
                                                    گزینه / تعرفه</label>
                                                <input type="text"
                                                       x-model="brand.name"
                                                       :name="`tabs[${tIdx}][sections][${sIdx}][brands][${bIdx}][name]`"
                                                       placeholder="نام گزینه یا تعرفه..."
                                                       class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"/>
                                            </div>

                                            <template x-if="section.type === 'براساس نقشه دندانی'">
                                                <div class="md:col-span-3">
                                                    <label
                                                        class="md:hidden block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">دندان‌های
                                                        منتسب</label>
                                                    <template x-for="(toothId, toothIdx) in (brand.teeth || [])"
                                                              :key="toothIdx">
                                                        <input type="hidden"
                                                               :name="`tabs[${tIdx}][sections][${sIdx}][brands][${bIdx}][teeth][]`"
                                                               :value="toothId"/>
                                                    </template>

                                                    <button type="button"
                                                            @click="openToothModal(tIdx, sIdx, bIdx)"
                                                            class="w-full h-10 flex items-center justify-between gap-2 px-3 rounded-xl text-xs font-bold border transition-all cursor-pointer"
                                                            :class="(brand.teeth && brand.teeth.length > 0)
                                                                ? 'bg-indigo-50/80 dark:bg-indigo-950/40 border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300'
                                                                : 'bg-gray-50 dark:bg-gray-900/60 border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:border-indigo-300'">
                                                        <span class="truncate"
                                                              x-text="formatTeethSummary(brand.teeth)"></span>
                                                        <span
                                                            class="px-1.5 py-0.5 rounded-md text-[10px] font-black shrink-0 tabular-nums"
                                                            :class="(brand.teeth && brand.teeth.length > 0) ? 'bg-indigo-200/80 dark:bg-indigo-800 text-indigo-800 dark:text-indigo-100' : 'bg-gray-200 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                                                            x-text="toFaDigits((brand.teeth || []).length)"></span>
                                                    </button>
                                                </div>
                                            </template>

                                            <div
                                                :class="section.type === 'براساس نقشه دندانی' ? 'md:col-span-3' : 'md:col-span-4'">
                                                <label
                                                    class="md:hidden block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">قیمت
                                                    ({{ $currencyLabel }})</label>
                                                <input type="hidden"
                                                       :name="`tabs[${tIdx}][sections][${sIdx}][brands][${bIdx}][price]`"
                                                       :value="brand.price"/>
                                                <x-ui.price-input
                                                    x-model="brand.price"
                                                    :currency="$currencyLabel"
                                                    placeholder="0"
                                                    :show-words="true"
                                                />
                                            </div>
                                            <div
                                                class="md:col-span-2 flex items-center justify-between md:justify-end gap-3 pt-1 md:pt-0">
                                                <div class="flex items-center gap-2">
                                                    <span
                                                        class="md:hidden text-xs font-bold text-gray-600 dark:text-gray-300">پرداخت اقساطی:</span>
                                                    <input type="hidden"
                                                           :name="`tabs[${tIdx}][sections][${sIdx}][brands][${bIdx}][is_installment]`"
                                                           value="0">
                                                    <label
                                                        class="relative inline-flex items-center cursor-pointer shrink-0 select-none">
                                                        <input type="checkbox"
                                                               :name="`tabs[${tIdx}][sections][${sIdx}][brands][${bIdx}][is_installment]`"
                                                               value="1"
                                                               x-model="brand.is_installment"
                                                               class="sr-only peer">
                                                        <div
                                                            class="w-11 h-6 bg-gray-200 dark:bg-gray-700 rounded-full peer peer-checked:bg-indigo-600 after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:w-5 after:h-5 after:bg-white after:rounded-full after:shadow-2xs after:transition-all peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full"></div>
                                                    </label>
                                                </div>

                                                <div class="shrink-0">
                                                    <x-ui.delete-button size="sm"
                                                                        @confirmed="removeBrand(tIdx, sIdx, bIdx)"
                                                                        title="حذف گزینه"/>
                                                </div>
                                            </div>
                                        </div>
                                    </template>

                                    <div class="p-3 sm:px-5 bg-gray-50/40 dark:bg-gray-900/20 rounded-b-2xl">
                                        <button type="button"
                                                @click="addBrand(tIdx, sIdx)"
                                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200/70 dark:border-emerald-800/60 text-xs font-bold hover:bg-emerald-100 dark:hover:bg-emerald-900/50 transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M12 4.5v15m7.5-7.5h-15"/>
                                            </svg>
                                            <span>افزودن برند / گزینه</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <x-ui.submit-bar
                submit-label="ذخیره قیمت‌گذاری پیشرفته"
                :cancel-href="$indexUrl"
            />
        </form>

        <template x-if="showModal">
            <div
                class="fixed inset-0 z-50 bg-gray-950/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 overflow-y-auto"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @keydown.escape.window="if (!typeMenuOpen) { showModal = false }"
                @click.self="showModal = false">
                <div
                    class="bg-white dark:bg-gray-800 w-full sm:max-w-md rounded-t-3xl sm:rounded-2xl border-t sm:border border-gray-200 dark:border-gray-700 shadow-2xl max-h-[90dvh] overflow-y-auto sm:overflow-visible p-5 sm:p-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:pb-6 space-y-5"
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                    x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
                    x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0">
                    <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto -mt-1 mb-2"></div>
                    <div
                        class="flex items-center justify-between pb-3.5 border-b border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                            </span>
                            <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                                x-text="modalSectionIdx !== null ? 'ویرایش عنوان محاسبه' : 'افزودن عنوان جدید'"></h2>
                        </div>
                        <button type="button"
                                @click="showModal = false"
                                aria-label="بستن"
                                class="w-8 h-8 rounded-xl inline-flex items-center justify-center text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">عنوان بخش</label>
                            <input type="text"
                                   x-model="modalTitle"
                                   placeholder="مثلاً: متال سرامیک..."
                                   @keydown.enter.prevent="saveSectionModal()"
                                   class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-sm font-medium text-gray-900 dark:text-white focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"/>
                        </div>

                        <div class="space-y-1.5"
                             @click.outside="typeMenuOpen = false"
                             @keydown.escape.stop="typeMenuOpen = false">
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">نوع / روش
                                محاسبه</label>
                            <div class="relative">
                                <button type="button"
                                        @click="typeMenuOpen = !typeMenuOpen"
                                        :aria-expanded="typeMenuOpen.toString()"
                                        class="w-full h-11 rounded-xl border px-3.5 text-right text-sm font-medium flex items-center justify-between gap-2 transition-all cursor-pointer select-none bg-gray-50/70 dark:bg-gray-900/60 border-gray-200 dark:border-gray-700 hover:border-gray-300 dark:hover:border-gray-600"
                                        :class="typeMenuOpen ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-900' : ''">
                                    <span class="truncate"
                                          :class="modalType ? 'text-gray-900 dark:text-white font-bold' : 'text-gray-400 dark:text-gray-500'"
                                          x-text="modalType || 'انتخاب روش محاسبه...'"></span>
                                    <svg class="w-4 h-4 text-gray-400 transition-transform duration-200 shrink-0"
                                         :class="typeMenuOpen ? 'rotate-180 text-indigo-500' : ''"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>

                                <div x-show="typeMenuOpen"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                     class="absolute z-50 mt-1.5 w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-xl py-1.5 max-h-60 overflow-y-auto">
                                    <template x-for="opt in typeOptions" :key="opt">
                                        <button type="button"
                                                @click="modalType = opt; typeMenuOpen = false"
                                                class="w-full px-3.5 py-2 text-right text-xs sm:text-sm font-bold flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                                :class="modalType === opt
                                                    ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400'
                                                    : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60'">
                                            <span x-text="opt"></span>
                                            <svg x-show="modalType === opt"
                                                 class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0"
                                                 fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                 stroke-width="2.5">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M5 13l4 4L19 7"/>
                                            </svg>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                        <button type="button"
                                @click="showModal = false"
                                class="h-10 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            انصراف
                        </button>
                        <button type="button"
                                @click="saveSectionModal()"
                                :disabled="!modalTitle || !modalType"
                                class="h-10 inline-flex items-center gap-1.5 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-black shadow-xs transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span x-text="modalSectionIdx !== null ? 'ذخیره تغییرات' : 'افزودن عنوان'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </template>

        {{-- مودال انتخاب دندان‌های مرتبط (Bottom Sheet در موبایل) --}}
        <template x-if="showToothModal">
            <div
                class="fixed inset-0 z-50 bg-gray-950/50 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4 overflow-y-auto"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @keydown.escape.window="closeToothModal()"
                @click.self="closeToothModal()">
                <div
                    class="bg-white dark:bg-gray-800 w-full sm:max-w-2xl rounded-t-3xl sm:rounded-2xl border-t sm:border border-gray-200 dark:border-gray-700 shadow-2xl max-h-[92dvh] overflow-y-auto p-5 sm:p-6 pb-[calc(1.25rem+env(safe-area-inset-bottom))] sm:pb-6 space-y-4"
                    x-transition:enter="transition ease-out duration-250"
                    x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                    x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="translate-y-0 sm:scale-100 opacity-100"
                    x-transition:leave-end="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0">
                    <div class="sm:hidden w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto -mt-1 mb-2"></div>
                    <div
                        class="flex items-center justify-between pb-3.5 border-b border-gray-100 dark:border-gray-700/60">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                                </svg>
                            </span>
                            <div>
                                <h2 class="text-sm font-black text-gray-900 dark:text-white">
                                    انتخاب دندان‌ها برای:
                                    <span class="text-indigo-600 dark:text-indigo-400"
                                          x-text="getActiveBrandName() || 'بدون عنوان'"></span>
                                </h2>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                    دندان‌های مرتبط را با کلیک روی نقشه یا دکمه‌های انتخاب سریع مشخص کنید.
                                </p>
                            </div>
                        </div>

                        <button type="button"
                                @click="closeToothModal()"
                                aria-label="بستن"
                                class="w-8 h-8 rounded-xl inline-flex items-center justify-center text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    {{-- انتخاب سریع --}}
                    <div
                        class="flex items-center gap-1.5 flex-wrap bg-gray-50 dark:bg-gray-900/50 p-2.5 rounded-xl border border-gray-200/70 dark:border-gray-700/60">
                        <span class="text-[11px] font-bold text-gray-600 dark:text-gray-300 ml-1">انتخاب سریع:</span>
                        <button type="button" @click="selectTeethPreset('all')"
                                class="px-2.5 py-1 text-xs rounded-lg font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-indigo-400 transition-colors cursor-pointer">
                            همه
                        </button>
                        <button type="button" @click="selectTeethPreset('upper')"
                                class="px-2.5 py-1 text-xs rounded-lg font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-indigo-400 transition-colors cursor-pointer">
                            فک بالا
                        </button>
                        <button type="button" @click="selectTeethPreset('lower')"
                                class="px-2.5 py-1 text-xs rounded-lg font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-indigo-400 transition-colors cursor-pointer">
                            فک پایین
                        </button>
                        <button type="button" @click="selectTeethPreset('anterior')"
                                class="px-2.5 py-1 text-xs rounded-lg font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-indigo-400 transition-colors cursor-pointer">
                            قدامی
                        </button>
                        <button type="button" @click="selectTeethPreset('premolar')"
                                class="px-2.5 py-1 text-xs rounded-lg font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-indigo-400 transition-colors cursor-pointer">
                            پره‌مولار
                        </button>
                        <button type="button" @click="selectTeethPreset('molar')"
                                class="px-2.5 py-1 text-xs rounded-lg font-bold border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:border-indigo-400 transition-colors cursor-pointer">
                            مولار و عقل
                        </button>
                        <button type="button" @click="selectTeethPreset('clear')"
                                class="px-2.5 py-1 text-xs rounded-lg font-bold border border-rose-200 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 hover:bg-rose-100 mr-auto transition-colors cursor-pointer">
                            پاکسازی
                        </button>
                    </div>

                    {{-- چارت دندانی --}}
                    <div
                        class="bg-white dark:bg-gray-900/60 p-3 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-inner overflow-hidden max-w-lg mx-auto">
                        <x-booking::dental-chart/>
                    </div>

                    {{-- خلاصه دندان‌های انتخابی --}}
                    <div class="space-y-1.5">
                        <div
                            class="flex items-center justify-between text-xs font-bold text-gray-600 dark:text-gray-300 px-1">
                            <span>دندان‌های انتخاب‌شده:</span>
                            <span class="text-indigo-600 dark:text-indigo-400 tabular-nums"
                                  x-text="`${toFaDigits(tempSelectedTeeth.length)} دندان انتخاب شده`"></span>
                        </div>
                        <div
                            class="flex flex-wrap gap-1.5 p-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/60 max-h-24 overflow-y-auto">
                            <template x-if="tempSelectedTeeth.length === 0">
                                <span class="text-xs text-gray-400 dark:text-gray-500 py-0.5">هیچ دندانی انتخاب نشده است.</span>
                            </template>
                            <template x-for="tId in tempSelectedTeeth" :key="tId">
                                <span
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/60 text-xs font-bold">
                                    <span
                                        x-text="`دندان ${getToothLabel(tId).num} (${getToothQuadrantLabel(tId)})`"></span>
                                    <button type="button" @click.stop="toggleToothInModal(tId)" aria-label="حذف دندان"
                                            class="hover:text-rose-500 cursor-pointer">
                                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </span>
                            </template>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                        <button type="button"
                                @click="closeToothModal()"
                                class="h-10 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            انصراف
                        </button>
                        <button type="button"
                                @click="saveToothModal()"
                                class="h-10 inline-flex items-center gap-1.5 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-xs transition-all cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>تایید و ذخیره دندان‌ها</span>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <script>
        function generateUuid() {
            if (typeof crypto !== 'undefined' && crypto.randomUUID) {
                return crypto.randomUUID();
            }
            return 'bu_' + Date.now().toString(36) + '_' + Math.random().toString(36).substr(2, 9);
        }

        function customPricesApp(initialTabs, dentalChartEnabled = true, toothNumberingSystem = 'palmer') {
            const baseTypeOptions = [
                'چند گزینه‌ای به ازای دندان',
                'دو گزینه‌ای دارد یا ندارد',
                'به ازای هر واحد',
                'به ازای هر دندان',
                'به ازای هر فک',
                'به ازای کوادران',
                'چند گزینه‌ای',
                'به ازای واحد دندان‌دار',
            ];
            if (dentalChartEnabled) {
                baseTypeOptions.unshift('براساس نقشه دندانی');
            }

            return {
                tabs: Array.isArray(initialTabs)
                    ? initialTabs.map(t => ({
                        ...t,
                        sections: Array.isArray(t.sections)
                            ? t.sections.map(s => ({
                                ...s,
                                brands: Array.isArray(s.brands)
                                    ? s.brands.map(b => ({
                                        name: b.name ?? '',
                                        price: b.price ? String(b.price) : '',
                                        is_installment: !!b.is_installment,
                                        brand_uuid: b.brand_uuid || generateUuid(),
                                        teeth: Array.isArray(b.teeth) ? b.teeth.map(Number) : []
                                    }))
                                    : []
                            }))
                            : []
                    }))
                    : [],

                activeTab: 0,
                showModal: false,
                typeMenuOpen: false,
                modalTabIdx: null,
                modalSectionIdx: null,
                modalTitle: '',
                modalType: '',
                dentalChartEnabled: !!dentalChartEnabled,
                toothNumberingSystem: toothNumberingSystem || 'palmer',

                showToothModal: false,
                toothModalTabIdx: null,
                toothModalSectionIdx: null,
                toothModalBrandIdx: null,
                tempSelectedTeeth: [],

                typeOptions: baseTypeOptions,

                toFaDigits(val) {
                    const digits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                    return String(val ?? '').replace(/\d/g, d => digits[d]);
                },

                totalSectionsCount() {
                    return this.tabs.reduce((sum, t) => sum + (Array.isArray(t.sections) ? t.sections.length : 0), 0);
                },

                totalBrandsCount() {
                    return this.tabs.reduce((sum, t) => {
                        const secs = Array.isArray(t.sections) ? t.sections : [];
                        return sum + secs.reduce((sSum, s) => sSum + (Array.isArray(s.brands) ? s.brands.length : 0), 0);
                    }, 0);
                },

                addTab() {
                    this.tabs.push({title: '', sections: []});
                    this.activeTab = this.tabs.length - 1;
                },
                removeTab(idx) {
                    this.tabs.splice(idx, 1);
                    if (this.activeTab >= this.tabs.length) this.activeTab = Math.max(0, this.tabs.length - 1);
                },

                openSectionModal(tabIdx, sectionIdx = null) {
                    this.modalTabIdx = tabIdx;
                    this.modalSectionIdx = sectionIdx;
                    this.typeMenuOpen = false;
                    if (sectionIdx !== null) {
                        const s = this.tabs[tabIdx].sections[sectionIdx];
                        this.modalTitle = s.title;
                        this.modalType = s.type;
                    } else {
                        this.modalTitle = '';
                        this.modalType = '';
                    }
                    this.showModal = true;
                },

                saveSectionModal() {
                    if (!this.modalTitle || !this.modalType) return;
                    const tab = this.tabs[this.modalTabIdx];

                    if (this.modalSectionIdx !== null) {
                        tab.sections[this.modalSectionIdx].title = this.modalTitle;
                        tab.sections[this.modalSectionIdx].type = this.modalType;
                    } else {
                        let defaultBrands = [];
                        switch (this.modalType) {
                            case 'براساس نقشه دندانی':
                                defaultBrands = [
                                    {
                                        name: 'دندان‌های قدامی',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: [6, 7, 8, 9, 20, 21, 22, 23]
                                    },
                                    {
                                        name: 'دندان‌های خلفی و مولار',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: [1, 2, 3, 4, 5, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 24, 25, 26, 27, 28]
                                    }
                                ];
                                break;
                            case 'دو گزینه‌ای دارد یا ندارد':
                                defaultBrands = [
                                    {
                                        name: 'دارد',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    },
                                    {
                                        name: 'ندارد',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    }
                                ];
                                break;
                            case 'به ازای هر واحد':
                                defaultBrands = [{
                                    name: '۱',
                                    price: '',
                                    is_installment: false,
                                    brand_uuid: generateUuid(),
                                    teeth: []
                                }];
                                break;
                            case 'به ازای هر دندان':
                                defaultBrands = Array.from({length: 7}, (_, i) => ({
                                    name: String(i + 1),
                                    price: '',
                                    is_installment: false,
                                    brand_uuid: generateUuid(),
                                    teeth: []
                                }));
                                break;
                            case 'به ازای هر فک':
                                defaultBrands = [
                                    {
                                        name: 'نیم فک بالا',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    },
                                    {
                                        name: 'نیم فک پایین',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    },
                                    {
                                        name: 'هر دو فک',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    }
                                ];
                                break;
                            case 'به ازای کوادران':
                                defaultBrands = [
                                    {
                                        name: 'بالا راست',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    },
                                    {
                                        name: 'بالا چپ',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    },
                                    {
                                        name: 'پایین راست',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    },
                                    {
                                        name: 'پایین چپ',
                                        price: '',
                                        is_installment: false,
                                        brand_uuid: generateUuid(),
                                        teeth: []
                                    }
                                ];
                                break;
                            case 'چند گزینه‌ای به ازای دندان':
                            case 'چند گزینه‌ای':
                                defaultBrands = [
                                    {name: '', price: '', is_installment: false, brand_uuid: generateUuid(), teeth: []},
                                    {name: '', price: '', is_installment: false, brand_uuid: generateUuid(), teeth: []},
                                    {name: '', price: '', is_installment: false, brand_uuid: generateUuid(), teeth: []}
                                ];
                                break;
                            case 'به ازای واحد دندان‌دار':
                                defaultBrands = [{
                                    name: 'هر واحد دندان‌دار',
                                    price: '',
                                    is_installment: false,
                                    brand_uuid: generateUuid(),
                                    teeth: []
                                }];
                                break;
                            default:
                                defaultBrands = [{
                                    name: '',
                                    price: '',
                                    is_installment: false,
                                    brand_uuid: generateUuid(),
                                    teeth: []
                                }];
                        }
                        tab.sections.push({title: this.modalTitle, type: this.modalType, brands: defaultBrands});
                    }
                    this.typeMenuOpen = false;
                    this.showModal = false;
                },

                removeSection(tIdx, sIdx) {
                    this.tabs[tIdx].sections.splice(sIdx, 1);
                },
                addBrand(tIdx, sIdx) {
                    this.tabs[tIdx].sections[sIdx].brands.push({
                        name: '',
                        price: '',
                        is_installment: false,
                        brand_uuid: generateUuid(),
                        teeth: []
                    });
                },
                removeBrand(tIdx, sIdx, bIdx) {
                    this.tabs[tIdx].sections[sIdx].brands.splice(bIdx, 1);
                },

                openToothModal(tIdx, sIdx, bIdx) {
                    this.toothModalTabIdx = tIdx;
                    this.toothModalSectionIdx = sIdx;
                    this.toothModalBrandIdx = bIdx;
                    const tab = this.tabs[tIdx];
                    const sec = tab && tab.sections ? tab.sections[sIdx] : null;
                    const brand = sec && sec.brands ? sec.brands[bIdx] : null;
                    this.tempSelectedTeeth = brand && Array.isArray(brand.teeth) ? [...brand.teeth] : [];
                    this.showToothModal = true;
                },

                closeToothModal() {
                    this.showToothModal = false;
                },

                saveToothModal() {
                    if (this.toothModalTabIdx !== null && this.toothModalSectionIdx !== null && this.toothModalBrandIdx !== null) {
                        const tab = this.tabs[this.toothModalTabIdx];
                        const sec = tab && tab.sections ? tab.sections[this.toothModalSectionIdx] : null;
                        const brand = sec && sec.brands ? sec.brands[this.toothModalBrandIdx] : null;
                        if (brand) {
                            brand.teeth = [...this.tempSelectedTeeth].sort((a, b) => a - b);
                        }
                    }
                    this.showToothModal = false;
                },

                toggleToothInModal(id) {
                    id = Number(id);
                    if (this.tempSelectedTeeth.includes(id)) {
                        this.tempSelectedTeeth = this.tempSelectedTeeth.filter(t => t !== id);
                    } else {
                        this.tempSelectedTeeth.push(id);
                        this.tempSelectedTeeth.sort((a, b) => a - b);
                    }
                },

                isToothSelectedInModal(id) {
                    return this.tempSelectedTeeth.includes(Number(id));
                },

                toggle(id) {
                    this.toggleToothInModal(id);
                },
                is(id) {
                    return this.isToothSelectedInModal(id) ? 'tooth-path tooth-selected' : 'tooth-path tooth-unselected';
                },

                selectTeethPreset(type) {
                    const upper = Array.from({length: 14}, (_, i) => i + 1);
                    const lower = Array.from({length: 14}, (_, i) => i + 15);
                    const anterior = [6, 7, 8, 9, 20, 21, 22, 23];
                    const premolar = [4, 5, 10, 11, 18, 19, 24, 25];
                    const molar = [1, 2, 3, 12, 13, 14, 15, 16, 17, 26, 27, 28];

                    switch (type) {
                        case 'all':
                            this.tempSelectedTeeth = Array.from({length: 28}, (_, i) => i + 1);
                            break;
                        case 'upper':
                            this.tempSelectedTeeth = [...upper];
                            break;
                        case 'lower':
                            this.tempSelectedTeeth = [...lower];
                            break;
                        case 'anterior':
                            this.tempSelectedTeeth = [...anterior];
                            break;
                        case 'premolar':
                            this.tempSelectedTeeth = [...premolar];
                            break;
                        case 'molar':
                            this.tempSelectedTeeth = [...molar];
                            break;
                        case 'clear':
                            this.tempSelectedTeeth = [];
                            break;
                    }
                },

                getActiveBrandName() {
                    if (this.toothModalTabIdx !== null && this.toothModalSectionIdx !== null && this.toothModalBrandIdx !== null) {
                        const tab = this.tabs[this.toothModalTabIdx];
                        const sec = tab && tab.sections ? tab.sections[this.toothModalSectionIdx] : null;
                        const brand = sec && sec.brands ? sec.brands[this.toothModalBrandIdx] : null;
                        return (brand && brand.name) ? brand.name : '';
                    }
                    return '';
                },

                getToothLabel(id) {
                    const system = this.toothNumberingSystem;
                    const palmerMap = {
                        1: {num: 7, pos: 'UR'},
                        2: {num: 6, pos: 'UR'},
                        3: {num: 5, pos: 'UR'},
                        4: {num: 4, pos: 'UR'},
                        5: {num: 3, pos: 'UR'},
                        6: {num: 2, pos: 'UR'},
                        7: {num: 1, pos: 'UR'},
                        8: {num: 1, pos: 'UL'},
                        9: {num: 2, pos: 'UL'},
                        10: {num: 3, pos: 'UL'},
                        11: {num: 4, pos: 'UL'},
                        12: {num: 5, pos: 'UL'},
                        13: {num: 6, pos: 'UL'},
                        14: {num: 7, pos: 'UL'},
                        15: {num: 7, pos: 'LR'},
                        16: {num: 6, pos: 'LR'},
                        17: {num: 5, pos: 'LR'},
                        18: {num: 4, pos: 'LR'},
                        19: {num: 3, pos: 'LR'},
                        20: {num: 2, pos: 'LR'},
                        21: {num: 1, pos: 'LR'},
                        22: {num: 1, pos: 'LL'},
                        23: {num: 2, pos: 'LL'},
                        24: {num: 3, pos: 'LL'},
                        25: {num: 4, pos: 'LL'},
                        26: {num: 5, pos: 'LL'},
                        27: {num: 6, pos: 'LL'},
                        28: {num: 7, pos: 'LL'}
                    };
                    const fdiMap = {
                        1: {num: 17, pos: 'UR'},
                        2: {num: 16, pos: 'UR'},
                        3: {num: 15, pos: 'UR'},
                        4: {num: 14, pos: 'UR'},
                        5: {num: 13, pos: 'UR'},
                        6: {num: 12, pos: 'UR'},
                        7: {num: 11, pos: 'UR'},
                        8: {num: 21, pos: 'UL'},
                        9: {num: 22, pos: 'UL'},
                        10: {num: 23, pos: 'UL'},
                        11: {num: 24, pos: 'UL'},
                        12: {num: 25, pos: 'UL'},
                        13: {num: 26, pos: 'UL'},
                        14: {num: 27, pos: 'UL'},
                        15: {num: 47, pos: 'LR'},
                        16: {num: 46, pos: 'LR'},
                        17: {num: 45, pos: 'LR'},
                        18: {num: 44, pos: 'LR'},
                        19: {num: 43, pos: 'LR'},
                        20: {num: 42, pos: 'LR'},
                        21: {num: 41, pos: 'LR'},
                        22: {num: 31, pos: 'LL'},
                        23: {num: 32, pos: 'LL'},
                        24: {num: 33, pos: 'LL'},
                        25: {num: 34, pos: 'LL'},
                        26: {num: 35, pos: 'LL'},
                        27: {num: 36, pos: 'LL'},
                        28: {num: 37, pos: 'LL'}
                    };
                    const map = system === 'fdi' ? fdiMap : palmerMap;
                    return map[id] || {num: id, pos: 'UR'};
                },

                getToothQuadrantLabel(id) {
                    const pos = this.getToothLabel(id).pos;
                    switch (pos) {
                        case 'UR':
                            return 'بالا راست';
                        case 'UL':
                            return 'بالا چپ';
                        case 'LR':
                            return 'پایین راست';
                        case 'LL':
                            return 'پایین چپ';
                        default:
                            return '';
                    }
                },

                formatTeethSummary(teeth) {
                    if (!teeth || teeth.length === 0) return 'انتخاب دندان...';
                    if (teeth.length === 28) return 'تمام دندان‌ها (۲۸)';
                    const labels = teeth.map(t => this.getToothLabel(t).num);
                    if (labels.length <= 4) {
                        return 'دندان‌های ' + labels.join('، ');
                    }
                    return `${this.toFaDigits(teeth.length)} دندان (${labels.slice(0, 3).join('، ')}...)`;
                },

                formatPriceDisplay(val) {
                    if (!val) return '';
                    let num = String(val).replace(/\D/g, '');
                    if (!num) return '';
                    return num.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                },

                formatPriceInput(e, brand) {
                    let rawValue = e.target.value.replace(/\D/g, '');
                    brand.price = rawValue;
                    e.target.value = this.formatPriceDisplay(rawValue);
                    setTimeout(() => {
                        e.target.setSelectionRange(e.target.value.length, e.target.value.length);
                    }, 0);
                }
            };
        }
    </script>
@endsection
