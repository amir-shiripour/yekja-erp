@extends('layouts.user')

@section('title', 'ایجاد پیوست قرارداد')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 pb-32 md:pb-12 space-y-6 sm:space-y-8">
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 border border-purple-100 dark:border-purple-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            ایجاد پیوست جدید
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1">
                            چند تصویر (مهر/لوگو)، متن و فایل ضمیمه را در یک پیوست گروه‌بندی کنید و نحوه نمایش در PDF را تنظیم کنید
                        </p>
                    </div>
                </div>

                <x-ui.action-button :href="route('user.contracts.attachments.index')" variant="neutral" size="md" label="بازگشت به لیست">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                </x-ui.action-button>
            </div>
        </header>

        @if($errors->any())
            <x-ui.alert variant="error" title="خطا در اطلاعات واردشده" :dismissible="true">
                <ul class="list-disc list-inside space-y-1">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form action="{{ route('user.contracts.attachments.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @include('contractforge::user.attachments._builder')
            <x-ui.submit-bar
                submit-label="ذخیره پیوست"
                :cancel-href="route('user.contracts.attachments.index')"
                cancel-label="انصراف و بازگشت"
            />
        </form>
    </div>
@endsection
