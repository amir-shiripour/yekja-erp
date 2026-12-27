@extends('layouts.user')
@section('title', 'فیلدهای سفارشی سرویس‌ها')

@php
    $fieldTypeLabels = [
        'text' => 'متن',
        'textarea' => 'متن چندخطی',
        'number' => 'عدد',
        'select' => 'انتخابی',
        'multiselect' => 'چندانتخابی',
        'checkbox' => 'چک‌باکس',
        'date' => 'تاریخ',
    ];
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h1 class="text-xl font-black text-gray-900 dark:text-white flex items-center gap-2">
                <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-indigo-100 text-indigo-600 dark:bg-indigo-500/20 dark:text-indigo-300">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/>
                    </svg>
                </span>
                فیلدهای سفارشی سرویس‌ها
            </h1>
            <a href="{{ route('services.services.index') }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gray-100 dark:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                بازگشت به کاتالوگ سرویس‌ها
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-2xl bg-emerald-50 p-4 border border-emerald-100 dark:bg-emerald-500/10 dark:border-emerald-500/20 text-emerald-800 dark:text-emerald-400 text-sm font-bold">
                {{ session('success') }}
            </div>
        @endif

        @forelse($services as $service)
            <div class="bg-white dark:bg-gray-800/60 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-sm overflow-hidden">
                <div class="flex items-center justify-between gap-3 px-5 py-3 border-b border-gray-100 dark:border-gray-700/50">
                    <h2 class="text-sm font-bold text-gray-900 dark:text-white">{{ $service->name }}</h2>
                    @can('services.edit')
                        <a href="{{ route('services.services.edit', ['service' => $service, 'tab' => 'custom_fields']) }}"
                           class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline">
                            مدیریت فیلدها
                        </a>
                    @endcan
                </div>

                @if($service->customFields->isEmpty())
                    <p class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">این سرویس فیلد سفارشی ندارد.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-xs">
                            <thead class="bg-gray-50 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400">
                                <tr>
                                    <th class="px-5 py-2.5 text-right font-bold">عنوان</th>
                                    <th class="px-5 py-2.5 text-right font-bold">کلید</th>
                                    <th class="px-5 py-2.5 text-right font-bold">نوع</th>
                                    <th class="px-5 py-2.5 text-right font-bold">الزامی</th>
                                    <th class="px-5 py-2.5 text-right font-bold">قیمت‌گذاری</th>
                                    <th class="px-5 py-2.5 text-right font-bold">نمایش در فاکتور</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                @foreach($service->customFields as $field)
                                    <tr class="text-gray-700 dark:text-gray-300">
                                        <td class="px-5 py-2.5 font-bold text-gray-900 dark:text-white">{{ $field->label }}</td>
                                        <td class="px-5 py-2.5 font-mono text-gray-500 dark:text-gray-400">{{ $field->key }}</td>
                                        <td class="px-5 py-2.5">{{ $fieldTypeLabels[$field->type] ?? $field->type }}</td>
                                        <td class="px-5 py-2.5">{{ $field->is_required ? 'بله' : 'خیر' }}</td>
                                        <td class="px-5 py-2.5">{{ $field->has_pricing ? 'بله' : 'خیر' }}</td>
                                        <td class="px-5 py-2.5">{{ $field->show_in_invoice ? 'بله' : 'خیر' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white dark:bg-gray-800/60 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-10 text-center text-sm text-gray-500 dark:text-gray-400">
                سرویسی ثبت نشده است.
            </div>
        @endforelse

    </div>
@endsection
