@php use Modules\Booking\Entities\BookingSetting; @endphp
@extends('layouts.user')

@php
    $labelProviders = BookingSetting::getValue('label_providers', config('booking.labels.providers', 'ارائه‌دهندگان'));
    $labelServices = BookingSetting::getValue('label_services', config('booking.labels.services', 'سرویس‌ها'));

    $operationsItems = [];
    if (\Illuminate\Support\Facades\Route::has('user.booking.dashboard')) {
        $operationsItems[] = [
            'variant' => 'indigo',
            'href' => route('user.booking.dashboard'),
            'label' => 'داشبورد نوبت‌دهی',
            'description' => 'نمای کلی آمار، درآمد و وضعیت نوبت‌ها',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
        ];
    }
    if (auth()->user()?->can('booking.appointments.view') && \Illuminate\Support\Facades\Route::has('user.booking.appointments.index')) {
        $operationsItems[] = [
            'variant' => 'emerald',
            'href' => route('user.booking.appointments.index'),
            'label' => 'لیست نوبت‌ها',
            'description' => 'مدیریت کامل، فیلتر، ویرایش و وضعیت تمامی نوبت‌ها',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>',
        ];
    }
    if (auth()->user()?->can('booking.monitoring.access') && \Illuminate\Support\Facades\Route::has('user.booking.monitoring.index')) {
        $operationsItems[] = [
            'variant' => 'rose',
            'href' => route('user.booking.monitoring.index'),
            'label' => 'مانیتورینگ زنده',
            'description' => 'پایش لحظه‌ای اتاق‌ها، صف پذیرش و جریان نوبت‌ها',
            'badge' => 'زنده',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
        ];
    }
    if (BookingSetting::isQueueEnabled() && auth()->user()?->can('booking.queue.access') && \Illuminate\Support\Facades\Route::has('user.booking.waitlist.index')) {
        $operationsItems[] = [
            'variant' => 'amber',
            'href' => route('user.booking.waitlist.index'),
            'label' => 'صف انتظار',
            'description' => 'مدیریت لیست انتظار و تخصیص نوبت‌های آزاد',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        ];
    }

    $structureItems = [];
    if (auth()->user()?->can('booking.services.view') && \Illuminate\Support\Facades\Route::has('user.booking.services.index')) {
        $structureItems[] = [
            'variant' => 'sky',
            'href' => route('user.booking.services.index'),
            'label' => $labelServices,
            'description' => 'مدیریت خدمات، تعرفه‌ها و فرم‌های اختصاصی',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>',
        ];
    }
    if (auth()->user()?->can('booking.categories.view') && \Illuminate\Support\Facades\Route::has('user.booking.categories.index')) {
        $structureItems[] = [
            'variant' => 'purple',
            'href' => route('user.booking.categories.index'),
            'label' => 'دسته‌بندی‌ها',
            'description' => 'گروه‌بندی و مرتب‌سازی ' . $labelServices,
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>',
        ];
    }
    if (auth()->user()?->can('booking.availability.manage') && \Illuminate\Support\Facades\Route::has('user.booking.providers.availability.index')) {
        $structureItems[] = [
            'variant' => 'emerald',
            'href' => route('user.booking.providers.availability.index'),
            'label' => 'برنامه کاری ' . $labelProviders,
            'description' => 'تنظیم ساعات حضور، استراحت و ظرفیت',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        ];
    }
    if (auth()->user()?->can('booking.settings.manage') && \Illuminate\Support\Facades\Route::has('user.booking.settings.edit')) {
        $structureItems[] = [
            'variant' => 'slate',
            'href' => route('user.booking.settings.edit'),
            'label' => 'تنظیمات نوبت‌دهی',
            'description' => 'وضعیت‌ها، پیامک‌ها و قوانین کلی سیستم',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        ];
    }

    $quickAccessGroups = [
        ['title' => 'عملیات روزانه', 'items' => $operationsItems],
        ['title' => 'تنظیمات و ساختار', 'items' => $structureItems],
    ];
@endphp

@section('title', 'مدیریت برنامه زمانی (تقویم نوبت‌ها)')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8" dir="rtl">

        @includeIf('partials.jalali-date-picker')

        <header class="space-y-2.5 sm:space-y-3">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            مدیریت برنامه زمانی (تقویم نوبت‌ها)
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                    <x-ui.filter-trigger target="booking-schedule-filter"/>

                    <x-ui.quick-access label="دسترسی سریع" :groups="$quickAccessGroups"/>

                    <a href="{{ route('user.booking.appointments.create') }}"
                       title="ثبت نوبت جدید"
                       aria-label="ثبت نوبت جدید"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-10 p-0 sm:px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap shrink-0 cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">ثبت نوبت جدید</span>
                    </a>
                </div>
            </div>
        </header>

        <livewire:booking.user.schedule-manager/>

    </div>
@endsection
