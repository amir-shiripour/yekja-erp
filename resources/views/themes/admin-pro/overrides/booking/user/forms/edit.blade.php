@extends('layouts.user')

@section('title', 'ویرایش فرم: ' . $form->name)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8" dir="rtl">
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-3 sm:space-y-4">

            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            ویرایش فرم: {{ $form->name }}
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                            مشخصات، وضعیت و فیلدهای این فرم اختصاصی را بروزرسانی کنید.
                        </p>
                    </div>
                </div>

                <a href="{{ route('user.booking.forms.index') }}"
                   title="بازگشت به لیست"
                   aria-label="بازگشت به لیست"
                   class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                    <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span class="hidden sm:inline">بازگشت به لیست</span>
                </a>
            </div>
        </header>

        @if($errors->any())
            <x-ui.alert variant="danger" title="خطا در اعتبارسنجی اطلاعات" :dismissible="true">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form method="POST"
              action="{{ route('user.booking.forms.update', $form) }}"
              x-data="{ submitting: false }"
              @submit="submitting = true; window.toast?.info('در حال ذخیره تغییرات فرم...', 'بروزرسانی اطلاعات')"
              @invalid.capture="submitting = false; window.toast?.error('لطفاً فیلدهای الزامی فرم را تکمیل کنید.', 'خطای اعتبارسنجی')"
              class="space-y-6">
            @csrf
            @method('PUT')
            @include('booking::user.forms._form', ['form' => $form])

            <x-ui.submit-bar
                submit-label="ذخیره تغییرات"
                alpine-loading="submitting"
                :cancel-href="route('user.booking.forms.index')"
            />
        </form>
    </div>
@endsection
