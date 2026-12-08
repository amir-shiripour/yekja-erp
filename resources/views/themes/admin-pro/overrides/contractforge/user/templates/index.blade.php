@extends('layouts.user')

@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };

    $activeCount = $templates->where('is_active', true)->count();
@endphp

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">قالب‌های قرارداد</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">مدیریت و طراحی قالب‌های استاندارد جهت تولید خودکار و دستی اسناد</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <x-ui.action-button :href="route('user.contracts.templates.create')" variant="primary" size="md">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </x-slot:icon>
                    ایجاد قالب جدید
                </x-ui.action-button>
            </div>
        </div>

        {{-- Quick Access --}}
        <x-ui.quick-access
            title="دسترسی سریع قراردادساز"
            :items="[
                [
                    'title' => 'قراردادهای صادر شده',
                    'subtitle' => 'مشاهده و چاپ قراردادها',
                    'href' => route('user.contracts.index'),
                    'color' => 'indigo',
                    'icon' => '<svg class=\'w-4 h-4\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z\'/></svg>',
                ],
                [
                    'title' => 'قوانین تولید خودکار',
                    'subtitle' => 'شرط‌های صدور اتوماتیک',
                    'href' => route('user.contracts.rules.index'),
                    'color' => 'emerald',
                    'icon' => '<svg class=\'w-4 h-4\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M13 10V3L4 14h7v7l9-11h-7z\'/></svg>',
                ],
                [
                    'title' => 'تنظیمات شماره‌گذاری',
                    'subtitle' => 'الگو و شمارنده قراردادها',
                    'href' => route('user.contracts.settings.edit'),
                    'color' => 'amber',
                    'icon' => '<svg class=\'w-4 h-4\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z\'/><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M15 12a3 3 0 11-6 0 3 3 0 016 0z\'/></svg>',
                ],
            ]"
        />

        {{-- KPI Summary --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-ui.kpi-card
                title="تعداد کل قالب‌ها"
                :value="$toFa($templates->count())"
                color="indigo"
                icon='<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>'
            />
            <x-ui.kpi-card
                title="قالب‌های فعال"
                :value="$toFa($activeCount)"
                color="emerald"
                icon='<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
            />
        </div>

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert type="success" dismissible>{{ session('success') }}</x-ui.alert>
        @endif

        {{-- Templates Table --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 overflow-hidden">
            @if($templates->isEmpty())
                <div class="p-10">
                    <x-ui.empty-state
                        title="هیچ قالبی یافت نشد"
                        description="اولین قالب قرارداد خود را بسازید تا بتوانید قراردادها را به‌صورت خودکار یا دستی صادر کنید."
                    >
                        <x-slot:action>
                            <x-ui.action-button :href="route('user.contracts.templates.create')" variant="primary" size="md">
                                ایجاد قالب جدید
                            </x-ui.action-button>
                        </x-slot:action>
                    </x-ui.empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-right border-collapse">
                        <thead>
                            <tr class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-200/80 dark:border-gray-700/60 text-gray-500 dark:text-gray-400 text-xs font-semibold">
                                <th class="px-5 py-3.5">نام قالب</th>
                                <th class="px-5 py-3.5">موجودیت مرتبط</th>
                                <th class="px-5 py-3.5">نسخه</th>
                                <th class="px-5 py-3.5">وضعیت</th>
                                <th class="px-5 py-3.5">تاریخ ایجاد</th>
                                <th class="px-5 py-3.5 text-center">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
                            @foreach($templates as $template)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                    <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $template->name }}
                                    </td>
                                    <td class="px-5 py-4 text-gray-600 dark:text-gray-300">
                                        @if($template->entity_type === 'treatment_plan')
                                            طرح درمان (Booking)
                                        @elseif($template->entity_type === 'technician_onboarding')
                                            قرارداد تکنسین (FieldService)
                                        @else
                                            {{ $template->entity_type }}
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-ui.badge color="indigo" size="sm">نسخه {{ $toFa($template->version) }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($template->is_active)
                                            <x-ui.badge color="emerald" dot>فعال</x-ui.badge>
                                        @else
                                            <x-ui.badge color="slate" dot>غیرفعال</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">
                                        {{ $toFa(verta($template->created_at)->format('Y/m/d')) }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <x-ui.action-button :href="route('user.contracts.templates.create', ['duplicate' => $template->id])" variant="ghost" size="sm" title="کپی گرفتن (ساخت نسخه جدید)">
                                                <x-slot:icon>
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/>
                                                    </svg>
                                                </x-slot:icon>
                                            </x-ui.action-button>

                                            <x-ui.action-button :href="route('user.contracts.templates.edit', $template->id)" variant="ghost" size="sm" title="ویرایش">
                                                <x-slot:icon>
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </x-slot:icon>
                                            </x-ui.action-button>

                                            <form action="{{ route('user.contracts.templates.destroy', $template->id) }}" method="POST" class="inline-flex">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.delete-button size="sm" />
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
