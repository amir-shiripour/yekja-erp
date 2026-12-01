@extends('layouts.user')

@php
    $title = 'ویرایش فیلد کاربران: ' . $field->label;
    $cardClass = "bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs transition-all";
    $labelClass = "block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2";
    $inputClass = "w-full rounded-xl border border-gray-200 bg-gray-50/70 px-4 py-2.5 text-xs font-bold text-gray-900 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-100 dark:focus:bg-gray-800 placeholder-gray-400 dark:placeholder-gray-600";

    $roleOptions = collect($roles ?? [])->map(function ($v, $k) {
        return [
            'value' => (string) (is_object($v) ? ($v->name ?? $k) : $k),
            'label' => (string) (is_object($v) ? ($v->display_name ?? $v->name ?? $k) : $v),
        ];
    })->values()->all();

    $fieldTypeOptions = [
        ['value' => 'text', 'label' => 'متن کوتاه (Text)'],
        ['value' => 'number', 'label' => 'عدد (Number)'],
        ['value' => 'file', 'label' => 'تصویر یا مدرک (File)'],
        ['value' => 'textarea', 'label' => 'متن چندخطی (Textarea)'],
        ['value' => 'date', 'label' => 'تاریخ (Date)'],
        ['value' => 'select', 'label' => 'منوی کشویی تک‌انتخابی (Select)'],
        ['value' => 'checkbox', 'label' => 'چک‌باکس چند انتخابی (Checkbox)'],
        ['value' => 'radio', 'label' => 'دکمه رادیویی تک‌انتخابی (Radio)'],
        ['value' => 'email', 'label' => 'پست الکترونیکی (Email)'],
        ['value' => 'tel', 'label' => 'تلفن / شماره تماس (Tel)'],
        ['value' => 'url', 'label' => 'آدرس اینترنتی (URL)'],
        ['value' => 'color', 'label' => 'انتخاب رنگ (Color)'],
    ];
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
         x-data="{
            isSubmitting: false,
            fieldType: '{{ old('field_type', $field->field_type) }}'
         }"
    >

        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all space-y-3 sm:space-y-4">
            <x-ui.breadcrumb :items="[
                ['label' => 'فیلدهای سفارشی و احراز هویت', 'href' => \Illuminate\Support\Facades\Route::has('admin.custom-fields.index') ? route('admin.custom-fields.index', ['tab' => 'user']) : '#'],
                ['label' => 'ویرایش فیلد: ' . $field->label],
            ]" />

            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-amber-500 text-white shadow-md shadow-amber-500/30 shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex items-center gap-2">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            ویرایش فیلد: {{ $field->label }}
                        </h1>
                        <x-ui.badge variant="amber" size="sm" dot class="hidden sm:inline-flex shrink-0">ویرایش تنظیمات</x-ui.badge>
                    </div>
                </div>

                <a href="{{ route('admin.custom-fields.index', ['tab' => 'user']) }}"
                   title="بازگشت به لیست فیلدها"
                   aria-label="بازگشت به لیست فیلدها"
                   class="inline-flex items-center justify-center gap-2 w-9 h-9 sm:w-auto sm:h-auto sm:px-4 sm:py-2.5 text-xs sm:text-sm font-bold rounded-xl border border-gray-200/90 bg-white text-gray-700 hover:bg-gray-50 hover:text-gray-900 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200 dark:hover:bg-gray-700 shadow-2xs transition-colors shrink-0">
                    <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span class="hidden sm:inline">بازگشت به لیست فیلدها</span>
                </a>
            </div>
        </header>

        @if($errors->any())
            <x-ui.alert variant="error" title="خطای اعتبارسنجی فیلد" :dismissible="true">
                <ul class="list-disc list-inside space-y-1 text-xs">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('admin.custom-fields.update', $field) }}" @submit="isSubmitting = true"
              class="space-y-6">
            @csrf
            @method('PUT')
            <input type="hidden" name="entity_type" value="user">

            <div class="{{ $cardClass }}">
                <div
                    class="rounded-t-2xl px-6 py-4 border-b border-gray-100 dark:border-gray-700/80 bg-gray-50/60 dark:bg-gray-900/30 flex items-center justify-between">
                    <h2 class="text-xs font-black text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                        مشخصات فیلد کاربران
                    </h2>
                    <div class="flex items-center gap-2">
                        <span class="text-xs text-gray-400 font-bold dir-ltr">#{{ $field->field_name }}</span>
                        <x-ui.copy-button :text="$field->field_name" size="sm" title="کپی شناسه"/>
                    </div>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <div class="max-w-md">
                            <x-ui.searchable-select
                                name="role_name"
                                label="نقش مرتبط"
                                :options="$roleOptions"
                                :value="old('role_name', $field->role_name)"
                                :required="true"
                                :clearable="false"
                                placeholder="انتخاب نقش مرتبط..."
                                search-placeholder="جستجوی نقش..."
                                color="indigo"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">عنوان فیلد (Label) <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="label"
                            value="{{ old('label', $field->label) }}"
                            class="{{ $inputClass }}"
                            required
                        />
                    </div>

                    <div x-on:field_type-changed="fieldType = $event.detail || '{{ $field->field_type }}'">
                        <x-ui.searchable-select
                            name="field_type"
                            label="نوع ورودی (Input Type)"
                            :options="$fieldTypeOptions"
                            :value="old('field_type', $field->field_type)"
                            :required="true"
                            :clearable="false"
                            placeholder="انتخاب نوع ورودی..."
                            search-placeholder="جستجوی نوع..."
                            color="indigo"
                        />
                    </div>

                    <div class="md:col-span-2" x-show="['select', 'radio', 'checkbox'].includes(fieldType)" x-collapse>
                        <label class="{{ $labelClass }}">گزینه‌های انتخاب (هر گزینه در یک سطر یا با ویرگول
                            لاتین)</label>
                        <textarea
                            name="options"
                            rows="3"
                            class="{{ $inputClass }} resize-none leading-relaxed"
                        >{{ old('options', is_array($field->options) ? implode("\n", $field->options) : $field->options) }}</textarea>
                    </div>

                    <div class="md:col-span-2">
                        <label class="{{ $labelClass }}">متن راهنما برای کاربر (اختیاری)</label>
                        <input
                            type="text"
                            name="help_text"
                            value="{{ old('help_text', $field->help_text ?? '') }}"
                            class="{{ $inputClass }}"
                            placeholder="توضیح مختصری که زیر فیلد به کاربر نمایش داده می‌شود"
                        />
                    </div>

                    <div class="md:col-span-2">
                        <div class="flex items-center justify-between gap-4 p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/70 dark:bg-gray-900/40">
                            <label for="user_field_is_required" class="space-y-0.5 cursor-pointer select-none">
                                <span class="block text-xs font-bold text-gray-800 dark:text-gray-200">
                                    این فیلد اجباری است
                                </span>
                                <span class="block text-[11px] text-gray-500 dark:text-gray-400">
                                    در صورت فعال بودن، تکمیل این فیلد هنگام ثبت و ویرایش کاربر الزامی خواهد بود.
                                </span>
                            </label>
                            <input type="hidden" name="is_required" value="0">
                            <x-ui.toggle
                                id="user_field_is_required"
                                name="is_required"
                                value="1"
                                :checked="(bool) old('is_required', $field->is_required)"
                                color="indigo"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <x-ui.submit-bar
                :cancel-href="route('admin.custom-fields.index', ['tab' => 'user'])"
                cancel-label="انصراف و بازگشت"
                submit-label="ذخیره تغییرات فیلد"
                loading-label="در حال ذخیره..."
                alpine-loading="isSubmitting"
            />
        </form>

        <div class="h-32 md:hidden" style="height: 8rem;" aria-hidden="true"></div>
    </div>
@endsection
