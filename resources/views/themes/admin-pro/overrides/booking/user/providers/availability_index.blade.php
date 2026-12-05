@extends('layouts.user')

@php
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');
    $title = 'برنامه زمانی ' . $providersLabel;

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $searchVal = (string) ($q ?? request('q', ''));
    $sortVal = (string) ($sort ?? request('sort', 'name_asc'));

    $sortOptions = [
        ['value' => 'name_asc', 'label' => 'مرتب‌سازی: الفبایی (الف تا ی)'],
        ['value' => 'name_desc', 'label' => 'مرتب‌سازی: الفبایی (ی تا الف)'],
        ['value' => 'newest', 'label' => 'جدیدترین عضو'],
        ['value' => 'oldest', 'label' => 'قدیمی‌ترین عضو'],
    ];

    $hasActiveFilters = ($searchVal !== '') || ($sortVal !== 'name_asc') || request()->filled('per_page');
    $activeFiltersCount = ($searchVal !== '' ? 1 : 0) + ($sortVal !== 'name_asc' ? 1 : 0);

    $pageCount = method_exists($providers, 'getCollection') ? $providers->getCollection()->count() : $providers->count();
    $totalCount = method_exists($providers, 'total') ? $providers->total() : $providers->count();
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">

        {{-- مسیر راهنما و هدر استاندارد admin-pro --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-3 sm:space-y-4">

            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            برنامه زمانی {{ $providersLabel }}
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-ui.filter-trigger target="booking-providers-filter" :active-count="$activeFiltersCount" />

                    <a href="{{ route('user.booking.dashboard') }}"
                       title="بازگشت به نوبت‌دهی"
                       aria-label="بازگشت به نوبت‌دهی"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت به نوبت‌دهی</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- کارت‌های آماری --}}
        <div class="grid grid-cols-2 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل {{ $providersLabel }}" :value="$faNum($totalCount)" :unit="$providerLabel" variant="indigo">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="تعداد در این صفحه" :value="$faNum($pageCount)" :unit="$providerLabel" variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- نوار فیلتر مشابه سایر صفحات admin-pro --}}
        <form method="GET" action="{{ route('user.booking.providers.index') }}">
            @if(request()->filled('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif

            <x-ui.filter-bar id="booking-providers-filter"
                             title="جستجو و مرتب‌سازی {{ $providersLabel }}"
                             grid-class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                <div class="sm:col-span-6 lg:col-span-6 relative">
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="q"
                           value="{{ $searchVal }}"
                           placeholder="جستجو در نام، ایمیل یا موبایل {{ $providerLabel }} (مثلاً دکتر احمدی)..."
                           class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 ps-10 pe-3.5 py-2.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all outline-hidden">
                </div>

                <div class="sm:col-span-3 lg:col-span-3">
                    <x-ui.select
                        name="sort"
                        :options="$sortOptions"
                        :value="$sortVal"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                <div class="sm:col-span-3 lg:col-span-3 flex items-center gap-1.5 justify-end">
                    <button type="submit"
                            class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/20 transition-all cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>اعمال فیلتر</span>
                    </button>

                    @if($hasActiveFilters)
                        <a href="{{ route('user.booking.providers.index') }}"
                           title="پاکسازی فیلترها"
                           aria-label="پاکسازی فیلترها"
                           class="inline-flex items-center justify-center p-2.5 rounded-xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 text-xs font-bold hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- کانتینر یکپارچه جدول، موبایل و پیجینیشن --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">لیست {{ $providersLabel }}</h2>
                </div>
                <x-ui.badge variant="indigo" size="xs">{{ $faNum($totalCount) }} {{ $providerLabel }}</x-ui.badge>
            </div>

            @if($providers->isEmpty())
                <div class="p-8">
                    <x-ui.empty-state
                        :title="'هیچ ' . $providerLabel . 'ی یافت نشد'"
                        :description="$searchVal !== '' ? 'با عبارت جستجوی واردشده موردی یافت نشد.' : 'هنوز هیچ کاربری به عنوان ' . $providerLabel . ' ثبت نشده است.'"
                        :action-label="$searchVal !== '' ? 'پاکسازی فیلترها' : null"
                        :action-url="$searchVal !== '' ? route('user.booking.providers.index') : null"
                    />
                </div>
            @else
                {{-- جدول دسکتاپ --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full whitespace-nowrap text-sm text-right">
                        <thead class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                            <tr>
                                <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 w-16">#</th>
                                <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">نام {{ $providerLabel }}</th>
                                <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ایمیل</th>
                                <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">موبایل</th>
                                <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                            @foreach($providers as $user)
                                <tr class="group hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                    <td class="px-5 py-4 text-xs font-bold text-gray-400 dark:text-gray-500 tabular-nums">
                                        {{ $faNum($user->id) }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-3">
                                            <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center font-black text-xs shrink-0">
                                                {{ mb_substr($user->name ?? '؟', 0, 1) }}
                                            </span>
                                            <span class="font-bold text-gray-900 dark:text-white">{{ $user->name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-xs font-medium text-gray-600 dark:text-gray-300 dir-ltr text-right">
                                        {{ $user->email ?: '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-xs font-bold text-gray-700 dark:text-gray-200 tabular-nums dir-ltr text-right">
                                        {{ $user->phone ?: ($user->mobile ?: '—') }}
                                    </td>
                                    <td class="px-5 py-4 text-left">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <x-ui.action-button :href="route('user.booking.providers.availability.edit', $user)"
                                                                variant="indigo"
                                                                label="برنامه زمانی"
                                                                title="تنظیم برنامه زمانی هفتگی">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </x-ui.action-button>

                                            <x-ui.action-button :href="route('user.booking.providers.exceptions.index', $user)"
                                                                variant="rose"
                                                                label="استثناها و تعطیلات"
                                                                title="مدیریت استثناها و تعطیلات">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- کارت‌های موبایل --}}
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($providers as $user)
                        <div class="p-4 space-y-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-3 min-w-0">
                                    <span class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center font-black text-sm shrink-0">
                                        {{ mb_substr($user->name ?? '؟', 0, 1) }}
                                    </span>
                                    <div class="min-w-0">
                                        <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $user->name }}</h3>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 truncate dir-ltr text-right mt-0.5">
                                            {{ $user->phone ?: ($user->mobile ?: ($user->email ?: '—')) }}
                                        </p>
                                    </div>
                                </div>
                                <x-ui.badge variant="neutral" size="xs">#{{ $faNum($user->id) }}</x-ui.badge>
                            </div>

                            <div class="pt-2.5 border-t border-gray-100 dark:border-gray-700/50 flex items-center justify-end gap-2 flex-wrap">
                                <x-ui.action-button :href="route('user.booking.providers.availability.edit', $user)"
                                                    variant="indigo"
                                                    label="برنامه زمانی"
                                                    title="برنامه زمانی">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </x-ui.action-button>

                                <x-ui.action-button :href="route('user.booking.providers.exceptions.index', $user)"
                                                    variant="rose"
                                                    label="استثناها"
                                                    title="استثناها و تعطیلات">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </x-ui.action-button>
                            </div>
                        </div>
                    @endforeach
                </div>

                @if($providers instanceof \Illuminate\Pagination\AbstractPaginator)
                    <x-ui.pagination
                        :paginator="$providers"
                        :item-label="$providerLabel"
                        storage-key="booking_providers_per_page"
                        :compact-when-single-page="true"
                    />
                @endif
            @endif
        </div>
    </div>
@endsection
