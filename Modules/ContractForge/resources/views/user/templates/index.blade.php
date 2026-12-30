@extends('layouts.user')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm p-5">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-gray-100">قالب‌های قرارداد</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">مدیریت قالب‌های چندموجودیتی جهت تولید خودکار و دستی قراردادها</p>
            </div>
            <div>
                <a href="{{ route('user.contracts.templates.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white text-sm font-medium hover:bg-indigo-700 hover:shadow-lg hover:shadow-indigo-500/30 transition-all duration-200">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                    </svg>
                    ایجاد قالب جدید
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400 rounded-xl border border-emerald-200 dark:border-emerald-800 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-900/50 border-b border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 text-xs font-semibold uppercase tracking-wider">
                            <th class="p-4">عنوان قالب</th>
                            <th class="p-4">موجودیت مرتبط</th>
                            <th class="p-4">تعداد بلوک‌ها</th>
                            <th class="p-4">وضعیت</th>
                            <th class="p-4">حالت امضا</th>
                            <th class="p-4">تاریخ ایجاد</th>
                            <th class="p-4 text-center">عملیات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                        @forelse($templates as $template)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-900/10 transition-colors">
                                <td class="p-4 font-medium text-gray-900 dark:text-gray-100">
                                    {{ $template->name }}
                                </td>
                                <td class="p-4 text-gray-600 dark:text-gray-300">
                                    @if($template->entity_type === 'treatment_plan')
                                        <span class="px-2.5 py-1 text-xs font-medium bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg">طرح درمان</span>
                                    @else
                                        {{ $template->entity_type }}
                                    @endif
                                </td>
                                <td class="p-4 text-gray-600 dark:text-gray-300">
                                    {{ is_array($template->blocks) ? count($template->blocks) : 0 }} بلوک
                                </td>
                                <td class="p-4">
                                    @if($template->is_active)
                                        <x-ui.badge variant="emerald" :dot="true">فعال</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="slate" :dot="true">غیرفعال</x-ui.badge>
                                    @endif
                                </td>
                                <td class="p-4">
                                    @php $signingMode = \Modules\ContractForge\Support\SigningMode::fromConfig($template->signing_config); @endphp
                                    <x-ui.badge :variant="$signingMode->badgeVariant()" size="sm">{{ $signingMode->label() }}</x-ui.badge>
                                </td>
                                <td class="p-4 text-gray-500 dark:text-gray-400 text-xs">
                                    {{ \Morilog\Jalali\Jalalian::fromCarbon($template->created_at)->format('Y/m/d H:i') }}
                                </td>
                                <td class="p-4">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <form action="{{ route('user.contracts.templates.toggle_active', $template->id) }}" method="POST" class="inline-flex">
                                            @csrf
                                            @method('PATCH')
                                            <x-ui.action-button type="submit" :variant="$template->is_active ? 'amber' : 'emerald'" size="sm" :title="$template->is_active ? 'غیرفعال کردن قالب' : 'فعال کردن قالب'">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v9M18.364 6.636a9 9 0 11-12.728 0"/>
                                                </svg>
                                            </x-ui.action-button>
                                        </form>
                                        <x-ui.action-button :href="route('user.contracts.templates.create', ['duplicate_id' => $template->id])" variant="sky" size="sm" title="کپی و ساخت قالب جدید از روی این قالب">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/>
                                            </svg>
                                        </x-ui.action-button>
                                        <x-ui.action-button :href="route('user.contracts.templates.edit', $template->id)" variant="indigo" size="sm" title="ویرایش">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </x-ui.action-button>
                                        <form action="{{ route('user.contracts.templates.destroy', $template->id) }}" method="POST" class="inline-flex">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.delete-button size="sm" />
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-8 text-center text-gray-500 dark:text-gray-400">
                                    هیچ قالبی ایجاد نشده است.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
