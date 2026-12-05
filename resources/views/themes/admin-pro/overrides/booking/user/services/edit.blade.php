@extends('layouts.user')

@php
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');
    $title = 'ویرایش ' . $serviceLabel . ': ' . $service->name;
    $indexUrl = session('services_index_url', route('user.booking.services.index'));
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">
        <header class="space-y-2.5 sm:space-y-3">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            ویرایش {{ $serviceLabel }}: {{ $service->name }}
                        </h1>
                        <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                            تغییر اطلاعات پایه، تعرفه‌ها، فرم اختصاصی و سیاست‌های رزرو {{ $serviceLabel }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0 flex-wrap">
                    <a href="{{ route('user.booking.services.availability.edit', $service) }}"
                       title="برنامه زمانی هفتگی"
                       aria-label="برنامه زمانی هفتگی"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800/60 text-sky-700 dark:text-sky-300 hover:bg-sky-100 dark:hover:bg-sky-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="hidden sm:inline">برنامه هفتگی</span>
                    </a>

                    <a href="{{ route('user.booking.services.exceptions.index', $service) }}"
                       title="روزهای خاص و استثناها"
                       aria-label="روزهای خاص و استثناها"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 hover:bg-rose-100 dark:hover:bg-rose-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="hidden sm:inline">استثناها</span>
                    </a>

                    <a href="{{ route('user.booking.services.custom-prices', $service->id) }}"
                       title="قیمت‌گذاری پیشرفته و برند"
                       aria-label="قیمت‌گذاری پیشرفته و برند"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200/80 dark:border-amber-800/60 text-amber-700 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-900/50 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="hidden sm:inline">قیمت‌گذاری پیشرفته</span>
                    </a>

                    <a href="{{ $indexUrl }}"
                       title="بازگشت به لیست"
                       aria-label="بازگشت به لیست"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت به لیست</span>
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
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('user.booking.services.update', $service) }}" class="space-y-6">
            @csrf
            @method('PUT')

            @include('booking::user.services._form', ['service' => $service])

            <x-ui.submit-bar
                :submit-label="'ذخیره تغییرات ' . $serviceLabel"
                :cancel-href="$indexUrl"
            />
        </form>
    </div>
@endsection
