@php use Modules\Booking\Entities\BookingCategory; @endphp
@extends('layouts.user')

@php
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $searchVal = (string) ($q ?? request('q', ''));
    $statusVal = (string) ($status ?? request('status', ''));
    $sortVal = (string) ($sort ?? request('sort', 'order_asc'));

    $statusOptions = [
        ['value' => '', 'label' => 'همه وضعیت‌ها'],
        ['value' => BookingCategory::STATUS_ACTIVE, 'label' => 'فعال'],
        ['value' => BookingCategory::STATUS_INACTIVE, 'label' => 'غیرفعال'],
    ];

    $sortOptions = [
        ['value' => 'order_asc', 'label' => 'اولویت نمایش (کم به زیاد)'],
        ['value' => 'name_asc', 'label' => 'الفبایی (الف تا ی)'],
        ['value' => 'name_desc', 'label' => 'الفبایی (ی تا الف)'],
        ['value' => 'services_desc', 'label' => 'بیشترین تعداد ' . $serviceLabel],
        ['value' => 'newest', 'label' => 'جدیدترین'],
    ];

    $hasActiveFilters = ($searchVal !== '') || ($statusVal !== '') || ($sortVal !== 'order_asc') || request()->filled('per_page');
    $activeFiltersCount = ($searchVal !== '' ? 1 : 0) + ($statusVal !== '' ? 1 : 0) + ($sortVal !== 'order_asc' ? 1 : 0);

    $categoriesCollection = method_exists($categories, 'getCollection') ? $categories->getCollection() : $categories;
    $totalCount = method_exists($categories, 'total') ? $categories->total() : $categoriesCollection->count();
    $activeOnPageCount = $categoriesCollection->where('status', BookingCategory::STATUS_ACTIVE)->count();
    $servicesOnPageCount = (int) $categoriesCollection->sum(fn ($cat) => (int) ($cat->services_count ?? 0));
@endphp

@section('title', 'دسته‌بندی‌های نوبت‌دهی')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">

        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-3 sm:space-y-4">

            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            دسته‌بندی‌های نوبت‌دهی
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-ui.filter-trigger target="booking-categories-filter" :active-count="$activeFiltersCount"/>

                    @if(auth()->user()?->can('booking.categories.create'))
                        <a href="{{ route('user.booking.categories.create') }}"
                           title="ایجاد دسته‌بندی جدید"
                           aria-label="ایجاد دسته‌بندی جدید"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-md shadow-indigo-500/20 transition-all whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">ایجاد دسته‌بندی جدید</span>
                        </a>
                    @endif

                    <a href="{{ route('user.booking.dashboard') }}"
                       title="بازگشت به نوبت‌دهی"
                       aria-label="بازگشت به نوبت‌دهی"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت به نوبت‌دهی</span>
                    </a>
                </div>
            </div>
        </header>

        @if(session('success'))
            <div
                class="flex items-center gap-3 rounded-2xl border border-emerald-200 dark:border-emerald-800/60 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-200 px-4 py-3.5 shadow-2xs text-xs sm:text-sm font-bold">
                <span
                    class="w-7 h-7 rounded-xl bg-emerald-100 dark:bg-emerald-900/60 text-emerald-600 dark:text-emerald-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div
                class="flex items-center gap-3 rounded-2xl border border-rose-200 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-200 px-4 py-3.5 shadow-2xs text-xs sm:text-sm font-bold">
                <span
                    class="w-7 h-7 rounded-xl bg-rose-100 dark:bg-rose-900/60 text-rose-600 dark:text-rose-300 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                    </svg>
                </span>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل دسته‌بندی‌ها" :value="$faNum($totalCount)" unit="دسته‌بندی" variant="indigo">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="دسته‌بندی‌های فعال (این صفحه)" :value="$faNum($activeOnPageCount)" unit="دسته‌بندی"
                           variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card class="col-span-2 lg:col-span-1" :label="'مجموع ' . $servicesLabel . ' (این صفحه)'"
                           :value="$faNum($servicesOnPageCount)" :unit="$serviceLabel" variant="sky">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        <form method="GET" action="{{ route('user.booking.categories.index') }}">
            @if(request()->filled('per_page'))
                <input type="hidden" name="per_page" value="{{ request('per_page') }}">
            @endif

            <x-ui.filter-bar id="booking-categories-filter"
                             title="جستجو و مرتب‌سازی دسته‌بندی‌ها"
                             grid-class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                <div class="sm:col-span-5 relative">
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-gray-400 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </span>
                    <input type="text"
                           name="q"
                           value="{{ $searchVal }}"
                           placeholder="جستجو در نام یا اسلاگ دسته‌بندی..."
                           class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 transition-all outline-hidden">
                </div>

                <div class="sm:col-span-2">
                    <x-ui.select
                        name="status"
                        :options="$statusOptions"
                        :value="$statusVal"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                <div class="sm:col-span-3">
                    <x-ui.select
                        name="sort"
                        :options="$sortOptions"
                        :value="$sortVal"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                <div class="sm:col-span-2 flex items-center gap-1.5 justify-end">
                    <button type="submit"
                            class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-md shadow-indigo-500/20 transition-all cursor-pointer whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>اعمال فیلتر</span>
                    </button>

                    @if($hasActiveFilters)
                        <a href="{{ route('user.booking.categories.index') }}"
                           title="پاکسازی فیلترها"
                           aria-label="پاکسازی فیلترها"
                           class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-400 hover:bg-red-100 dark:hover:bg-red-500/20 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        <div
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            <div
                class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">لیست دسته‌بندی‌ها</h2>
                </div>
                <x-ui.badge variant="indigo" size="xs">{{ $faNum($totalCount) }} دسته‌بندی</x-ui.badge>
            </div>

            @if($categories->isEmpty())
                <div class="p-8">
                    <x-ui.empty-state
                        :title="$hasActiveFilters ? 'دسته‌بندی با این فیلترها یافت نشد' : 'هنوز دسته‌بندی ایجاد نشده است'"
                        :description="$hasActiveFilters ? 'عبارت جستجو یا وضعیت فیلتر را تغییر دهید.' : ('برای سازماندهی، مرتب‌سازی و نمایش بهتر ' . $servicesLabel . '، اولین دسته‌بندی را ایجاد کنید.')"
                        :action-label="$hasActiveFilters ? 'پاکسازی فیلترها' : (auth()->user()?->can('booking.categories.create') ? 'ایجاد اولین دسته‌بندی' : null)"
                        :action-url="$hasActiveFilters ? route('user.booking.categories.index') : (auth()->user()?->can('booking.categories.create') ? route('user.booking.categories.create') : null)"
                    />
                </div>
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-full whitespace-nowrap text-sm text-right">
                        <thead
                            class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 w-16">#</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">نام دسته‌بندی
                            </th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">
                                تعداد {{ $servicesLabel }}</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ترتیب نمایش</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">وضعیت</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">سازنده</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">
                                عملیات
                            </th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @foreach($categories as $category)
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/25 transition-colors">
                                <td class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 tabular-nums">
                                    {{ $faNum($category->id) }}
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                 stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                            </svg>
                                        </div>
                                        <div>
                                            <div
                                                class="font-bold text-gray-900 dark:text-white">{{ $category->name }}</div>
                                            <div
                                                class="text-[11px] font-mono text-gray-400 dark:text-gray-500 mt-0.5">{{ $category->slug }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-ui.badge variant="sky"
                                                size="xs">{{ $faNum($category->services_count ?? 0) }} {{ $serviceLabel }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3.5">
                                    <x-ui.badge variant="neutral"
                                                size="xs">{{ $faNum($category->sort_order ?? 0) }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-3.5">
                                    @if($category->status === BookingCategory::STATUS_ACTIVE)
                                        <x-ui.badge variant="emerald" size="xs" :dot="true">فعال</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral" size="xs" :dot="true">غیرفعال</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-xs font-medium text-gray-600 dark:text-gray-300">
                                    {{ optional($category->creator)->name ?? '—' }}
                                </td>
                                <td class="px-5 py-3.5 text-left">
                                    <div class="flex items-center gap-1.5 justify-end">
                                        @if(auth()->user()?->can('booking.categories.edit') || auth()->user()?->can('booking.categories.manage'))
                                            <x-ui.action-button :href="route('user.booking.categories.edit', $category)"
                                                                variant="indigo" size="sm" title="ویرایش دسته‌بندی">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endif

                                        @if(auth()->user()?->can('booking.categories.delete') || auth()->user()?->can('booking.categories.manage'))
                                            <form method="POST"
                                                  action="{{ route('user.booking.categories.destroy', $category) }}"
                                                  class="inline-flex">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.delete-button size="sm" title="حذف دسته‌بندی"/>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/50">
                    @foreach($categories as $category)
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span
                                        class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div
                                            class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $category->name }}</div>
                                        <div
                                            class="text-[11px] font-mono text-gray-400 truncate">{{ $category->slug }}</div>
                                    </div>
                                </div>
                                @if($category->status === BookingCategory::STATUS_ACTIVE)
                                    <x-ui.badge variant="emerald" size="xs" :dot="true">فعال</x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral" size="xs" :dot="true">غیرفعال</x-ui.badge>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <x-ui.badge variant="sky"
                                            size="xs">{{ $faNum($category->services_count ?? 0) }} {{ $serviceLabel }}</x-ui.badge>
                                <x-ui.badge variant="neutral" size="xs">
                                    ترتیب: {{ $faNum($category->sort_order ?? 0) }}</x-ui.badge>
                                @if(optional($category->creator)->name)
                                    <span
                                        class="text-[11px] text-gray-500 dark:text-gray-400">سازنده: {{ $category->creator->name }}</span>
                                @endif
                            </div>

                            <div class="flex items-center justify-end gap-1.5 pt-1">
                                @if(auth()->user()?->can('booking.categories.edit') || auth()->user()?->can('booking.categories.manage'))
                                    <x-ui.action-button :href="route('user.booking.categories.edit', $category)"
                                                        variant="indigo" size="sm" title="ویرایش دسته‌بندی">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </x-ui.action-button>
                                @endif

                                @if(auth()->user()?->can('booking.categories.delete') || auth()->user()?->can('booking.categories.manage'))
                                    <form method="POST"
                                          action="{{ route('user.booking.categories.destroy', $category) }}"
                                          class="inline-flex">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.delete-button size="sm" title="حذف دسته‌بندی"/>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-ui.pagination
                    :paginator="$categories"
                    item-label="دسته‌بندی"
                    storage-key="booking_categories_per_page"
                    :compact-when-single-page="true"
                />
            @endif
        </div>
    </div>
@endsection
