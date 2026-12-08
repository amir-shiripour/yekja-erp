@extends('layouts.user')

@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };
@endphp

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">قوانین تولید خودکار قرارداد</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">تعیین شرط‌های لازم جهت صدور اتوماتیک اسناد قرارداد به محض رخداد رویدادهای مشخص</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <x-ui.action-button :href="route('user.contracts.rules.create')" variant="primary" size="md">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </x-slot:icon>
                    ایجاد قانون جدید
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
                    'title' => 'قالب‌های قرارداد',
                    'subtitle' => 'طراحی و ویرایش قالب‌ها',
                    'href' => route('user.contracts.templates.index'),
                    'color' => 'emerald',
                    'icon' => '<svg class=\'w-4 h-4\' fill=\'none\' stroke=\'currentColor\' viewBox=\'0 0 24 24\'><path stroke-linecap=\'round\' stroke-linejoin=\'round\' stroke-width=\'2\' d=\'M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z\'/></svg>',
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

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert type="success" dismissible>{{ session('success') }}</x-ui.alert>
        @endif

        {{-- Rules Table --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 overflow-hidden">
            @if($rules->isEmpty())
                <div class="p-10">
                    <x-ui.empty-state
                        title="هیچ قانونی تعریف نشده است"
                        description="با تعریف قوانین خودکار، قراردادها پس از رخداد رویدادهای مشخص به‌صورت خودکار تولید می‌شوند."
                    >
                        <x-slot:action>
                            <x-ui.action-button :href="route('user.contracts.rules.create')" variant="primary" size="md">
                                ایجاد قانون جدید
                            </x-ui.action-button>
                        </x-slot:action>
                    </x-ui.empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-right border-collapse">
                        <thead>
                            <tr class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-200/80 dark:border-gray-700/60 text-gray-500 dark:text-gray-400 text-xs font-semibold">
                                <th class="px-5 py-3.5">نام قانون</th>
                                <th class="px-5 py-3.5">قالب متصل</th>
                                <th class="px-5 py-3.5">رویداد تحریک</th>
                                <th class="px-5 py-3.5">وضعیت‌های مجاز</th>
                                <th class="px-5 py-3.5">اولویت</th>
                                <th class="px-5 py-3.5">جلوگیری از تکرار</th>
                                <th class="px-5 py-3.5 text-center">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
                            @foreach($rules as $rule)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                    <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $rule->name }}
                                    </td>
                                    <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                        {{ $rule->template->name ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-gray-600 dark:text-gray-300">
                                        @if($rule->trigger_event === 'created')
                                            ایجاد موجودیت
                                        @elseif($rule->trigger_event === 'status_changed')
                                            تغییر وضعیت
                                        @else
                                            {{ $rule->trigger_event }}
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        @if(is_array($rule->trigger_statuses) && count($rule->trigger_statuses) > 0)
                                            <div class="flex flex-wrap gap-1">
                                                @foreach($rule->trigger_statuses as $st)
                                                    <x-ui.badge color="slate" size="sm">
                                                        {{ $st === 'confirmed' ? 'تأیید شده' : ($st === 'draft' ? 'پیش‌نویس' : $st) }}
                                                    </x-ui.badge>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-xs text-gray-400">همه وضعیت‌ها</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-ui.badge color="indigo" size="sm">{{ $toFa($rule->priority) }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($rule->prevent_duplicate)
                                            <x-ui.badge color="emerald" size="sm" dot>بله</x-ui.badge>
                                        @else
                                            <x-ui.badge color="slate" size="sm">خیر</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <x-ui.action-button :href="route('user.contracts.rules.edit', $rule->id)" variant="ghost" size="sm" title="ویرایش">
                                                <x-slot:icon>
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                    </svg>
                                                </x-slot:icon>
                                            </x-ui.action-button>

                                            <form action="{{ route('user.contracts.rules.destroy', $rule->id) }}" method="POST" class="inline-flex">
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
