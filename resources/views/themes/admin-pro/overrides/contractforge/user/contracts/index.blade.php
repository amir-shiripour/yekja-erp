@extends('layouts.user')

@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };

    $statusOptions = [
        ['value' => '', 'label' => 'همه وضعیت‌ها'],
        ['value' => 'draft', 'label' => 'پیش‌نویس'],
        ['value' => 'pending_signature', 'label' => 'در انتظار امضا'],
        ['value' => 'signed', 'label' => 'امضا شده'],
        ['value' => 'cancelled', 'label' => 'لغو شده'],
    ];

    $totalContracts = method_exists($contracts, 'total') ? $contracts->total() : $contracts->count();
    $signedCount = $contracts->where('status', 'signed')->count();
    $pendingCount = $contracts->where('status', 'pending_signature')->count();
    $draftCount = $contracts->where('status', 'draft')->count();
@endphp

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">قراردادهای صادر شده</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">مدیریت، مشاهده، چاپ و پیگیری وضعیت قراردادهای ایجاد شده در سیستم</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <x-ui.action-button :href="route('user.contracts.templates.create')" variant="primary" size="md">
                    <x-slot:icon>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </x-slot:icon>
                    قالب جدید
                </x-ui.action-button>
            </div>
        </div>

        {{-- Quick Access --}}
        <x-ui.quick-access
            title="دسترسی سریع قراردادساز"
            :items="[
                [
                    'title' => 'قالب‌های قرارداد',
                    'subtitle' => 'طراحی و ویرایش قالب‌ها',
                    'href' => route('user.contracts.templates.index'),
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
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-ui.kpi-card
                title="کل قراردادها"
                :value="$toFa($totalContracts)"
                color="indigo"
                icon='<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>'
            />
            <x-ui.kpi-card
                title="امضا شده (این صفحه)"
                :value="$toFa($signedCount)"
                color="emerald"
                icon='<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
            />
            <x-ui.kpi-card
                title="در انتظار امضا (این صفحه)"
                :value="$toFa($pendingCount)"
                color="amber"
                icon='<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>'
            />
            <x-ui.kpi-card
                title="پیش‌نویس (این صفحه)"
                :value="$toFa($draftCount)"
                color="slate"
                icon='<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>'
            />
        </div>

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert type="success" dismissible>{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert type="error" dismissible>{{ session('error') }}</x-ui.alert>
        @endif

        {{-- Filters --}}
        <form method="GET" action="{{ route('user.contracts.index') }}" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-5">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-end">
                <div class="md:col-span-5">
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">جستجو</label>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="شماره قرارداد یا عنوان..."
                        class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3.5 text-sm text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition-all"
                    >
                </div>

                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">وضعیت قرارداد</label>
                    <x-ui.searchable-select
                        name="status"
                        :options="$statusOptions"
                        :value="request('status', '')"
                        placeholder="همه وضعیت‌ها"
                        size="lg"
                    />
                </div>

                <div class="md:col-span-3 flex items-center gap-2">
                    <x-ui.action-button type="submit" variant="primary" size="md" class="flex-1 justify-center h-11">
                        فیلتر کردن
                    </x-ui.action-button>
                    @if(request('search') || request('status'))
                        <x-ui.action-button :href="route('user.contracts.index')" variant="secondary" size="md" class="h-11">
                            پاک کردن
                        </x-ui.action-button>
                    @endif
                </div>
            </div>
        </form>

        {{-- Contracts Table --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 overflow-hidden">
            @if($contracts->isEmpty())
                <div class="p-10">
                    <x-ui.empty-state
                        title="هیچ قراردادی یافت نشد"
                        description="هنوز قراردادی با این مشخصات صادر نشده است. می‌توانید قالب‌ها و قوانین تولید خودکار را بررسی کنید."
                    >
                        <x-slot:action>
                            <x-ui.action-button :href="route('user.contracts.templates.index')" variant="primary" size="md">
                                مشاهده قالب‌ها
                            </x-ui.action-button>
                        </x-slot:action>
                    </x-ui.empty-state>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-right border-collapse">
                        <thead>
                            <tr class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-200/80 dark:border-gray-700/60 text-gray-500 dark:text-gray-400 text-xs font-semibold">
                                <th class="px-5 py-3.5">شماره قرارداد</th>
                                <th class="px-5 py-3.5">قالب</th>
                                <th class="px-5 py-3.5">موجودیت مرتبط</th>
                                <th class="px-5 py-3.5">وضعیت</th>
                                <th class="px-5 py-3.5">تاریخ صدور</th>
                                <th class="px-5 py-3.5 text-center">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
                            @foreach($contracts as $contract)
                                @php
                                    $statusConfig = match($contract->status) {
                                        'signed' => ['label' => 'امضا شده', 'color' => 'emerald'],
                                        'pending_signature' => ['label' => 'در انتظار امضا', 'color' => 'amber'],
                                        'cancelled' => ['label' => 'لغو شده', 'color' => 'rose'],
                                        default => ['label' => 'پیش‌نویس', 'color' => 'slate'],
                                    };
                                    $createdAtFa = $toFa(verta($contract->created_at)->format('Y/m/d H:i'));
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                    <td class="px-5 py-4 font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $toFa($contract->contract_number) }}
                                    </td>
                                    <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                        {{ $contract->template->name ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="text-xs text-gray-600 dark:text-gray-400">
                                            {{ class_basename($contract->entity_type) }} #{{ $toFa($contract->entity_id) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-ui.badge :color="$statusConfig['color']" dot>
                                            {{ $statusConfig['label'] }}
                                        </x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400">
                                        {{ $createdAtFa }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <x-ui.action-button :href="route('user.contracts.show', $contract->id)" variant="ghost" size="sm" title="مشاهده">
                                                <x-slot:icon>
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                </x-slot:icon>
                                            </x-ui.action-button>

                                            <x-ui.action-button :href="route('user.contracts.print', $contract->id)" target="_blank" variant="ghost" size="sm" title="چاپ">
                                                <x-slot:icon>
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                                    </svg>
                                                </x-slot:icon>
                                            </x-ui.action-button>

                                            <x-ui.action-button :href="route('user.contracts.pdf', $contract->id)" target="_blank" variant="ghost" size="sm" title="دانلود PDF">
                                                <x-slot:icon>
                                                    <svg class="w-4 h-4 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                                    </svg>
                                                </x-slot:icon>
                                            </x-ui.action-button>

                                            <form action="{{ route('user.contracts.destroy', $contract->id) }}" method="POST" class="inline-flex">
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

                @if($contracts->hasPages())
                    <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700/60">
                        {{ $contracts->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
