@extends('layouts.user')

@section('title', 'قوانین تولید خودکار قرارداد')

@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };

    $eventFilterOptions = [
        ['value' => '', 'label' => 'همه رویدادها'],
        ['value' => 'created', 'label' => 'ایجاد موجودیت'],
        ['value' => 'status_changed', 'label' => 'تغییر وضعیت'],
    ];

    $duplicateFilterOptions = [
        ['value' => '', 'label' => 'همه حالت‌ها'],
        ['value' => '1', 'label' => 'جلوگیری از تکرار: فعال'],
        ['value' => '0', 'label' => 'جلوگیری از تکرار: غیرفعال'],
    ];

    $activeFiltersCount = count(array_filter(request()->only(['search', 'trigger_event', 'prevent_duplicate']), fn ($v) => $v !== null && $v !== ''));

    $quickAccessItems = [
        [
            'label' => 'قراردادهای صادر شده',
            'description' => 'مشاهده، چاپ و پیگیری قراردادها',
            'href' => route('user.contracts.index'),
            'variant' => 'indigo',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        ],
        [
            'label' => 'قالب‌های قرارداد',
            'description' => 'طراحی و ویرایش قالب‌ها',
            'href' => route('user.contracts.templates.index'),
            'variant' => 'emerald',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/></svg>',
        ],
        [
            'label' => 'پیوست‌های قرارداد',
            'description' => 'مهر، لوگو، فایل و متن پیوست',
            'href' => route('user.contracts.attachments.index'),
            'variant' => 'purple',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>',
        ],
        [
            'label' => 'قوانین تولید خودکار',
            'description' => 'شرط‌های صدور اتوماتیک',
            'href' => route('user.contracts.rules.index'),
            'variant' => 'sky',
            'active' => true,
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
        ],
        [
            'label' => 'تنظیمات شماره‌گذاری',
            'description' => 'الگو و شمارشگر قراردادها',
            'href' => route('user.contracts.settings.edit'),
            'variant' => 'amber',
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        ],
    ];
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
        {{-- Header --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            قوانین تولید خودکار قرارداد
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1">
                            تعیین شرط‌های لازم جهت صدور اتوماتیک اسناد قرارداد به محض رخداد رویدادهای مشخص
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-ui.filter-trigger target="rules-filter" :active-count="$activeFiltersCount" />
                    <x-ui.quick-access label="دسترسی سریع" :items="$quickAccessItems" />
                    <a href="{{ route('user.contracts.rules.create') }}"
                       class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">ایجاد قانون جدید</span>
                        <span class="sm:hidden">قانون جدید</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Alerts --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">
                {{ session('success') }}
            </x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">
                {{ session('error') }}
            </x-ui.alert>
        @endif

        {{-- Filter Bar (Desktop inline + Mobile bottom-sheet) --}}
        <form method="GET" action="{{ route('user.contracts.rules.index') }}">
            <x-ui.filter-bar id="rules-filter" title="فیلتر و جستجوی قوانین خودکار" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-center">
                <div class="relative lg:col-span-4">
                    <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="جستجو در نام قانون..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/50 ps-10 pe-3.5 py-2.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all outline-hidden"
                    >
                </div>

                <div class="lg:col-span-3">
                    <x-ui.searchable-select
                        name="trigger_event"
                        :options="$eventFilterOptions"
                        :value="request('trigger_event', '')"
                        placeholder="همه رویدادها"
                    />
                </div>

                <div class="lg:col-span-2">
                    <x-ui.searchable-select
                        name="prevent_duplicate"
                        :options="$duplicateFilterOptions"
                        :value="request('prevent_duplicate', '')"
                        placeholder="جلوگیری از تکرار"
                    />
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-10 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>اعمال فیلتر</span>
                    </button>
                    @if($activeFiltersCount > 0)
                        <a href="{{ route('user.contracts.rules.index') }}"
                           class="h-10 inline-flex items-center justify-center px-3.5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors whitespace-nowrap">
                            پاک کردن
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- Rules List --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            @if($rules->isEmpty())
                <div class="p-6 sm:p-10">
                    <x-ui.empty-state
                        title="هیچ قانونی تعریف نشده است"
                        description="با تعریف قوانین خودکار، قراردادها پس از رخداد رویدادهای مشخص به‌صورت خودکار تولید می‌شوند."
                        action-label="ایجاد قانون جدید"
                        :action-url="route('user.contracts.rules.create')"
                    />
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-right border-collapse">
                        <thead>
                            <tr class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60 text-gray-500 dark:text-gray-400 text-xs font-bold">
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
                                @php
                                    $eventLabel = match($rule->trigger_event) {
                                        'created' => 'ایجاد موجودیت',
                                        'status_changed' => 'تغییر وضعیت',
                                        default => $rule->trigger_event,
                                    };
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                    <td class="px-5 py-4 font-bold text-gray-900 dark:text-gray-100">
                                        {{ $rule->name }}
                                    </td>
                                    <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                        {{ $rule->template->name ?? '—' }}
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $eventLabel }}
                                    </td>
                                    <td class="px-5 py-4">
                                        @if(is_array($rule->trigger_statuses) && count($rule->trigger_statuses) > 0)
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($rule->trigger_statuses as $st)
                                                    @php
                                                        $stKey = strtolower(trim((string) $st));
                                                        $stMeta = match($stKey) {
                                                            'confirmed' => ['label' => 'تأیید شده', 'variant' => 'emerald'],
                                                            'approved' => ['label' => 'تصویب شده', 'variant' => 'emerald'],
                                                            'active' => ['label' => 'فعال', 'variant' => 'emerald'],
                                                            'verified' => ['label' => 'احراز شده', 'variant' => 'emerald'],
                                                            'completed' => ['label' => 'تکمیل شده', 'variant' => 'emerald'],
                                                            'paid' => ['label' => 'پرداخت شده', 'variant' => 'emerald'],
                                                            'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
                                                            'pending' => ['label' => 'در انتظار', 'variant' => 'amber'],
                                                            'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
                                                            'pending_approval' => ['label' => 'در انتظار تأیید', 'variant' => 'amber'],
                                                            'waiting' => ['label' => 'در صف انتظار', 'variant' => 'amber'],
                                                            'in_progress' => ['label' => 'در حال انجام', 'variant' => 'sky'],
                                                            'onboarding' => ['label' => 'در حال پذیرش', 'variant' => 'sky'],
                                                            'draft' => ['label' => 'پیش‌نویس', 'variant' => 'indigo'],
                                                            'new' => ['label' => 'جدید', 'variant' => 'indigo'],
                                                            'cancelled', 'canceled' => ['label' => 'لغو شده', 'variant' => 'rose'],
                                                            'rejected' => ['label' => 'رد شده', 'variant' => 'rose'],
                                                            'suspended' => ['label' => 'معلق', 'variant' => 'rose'],
                                                            'expired' => ['label' => 'منقضی شده', 'variant' => 'rose'],
                                                            default => [
                                                                'label' => (string) $st,
                                                                'variant' => ['sky', 'indigo', 'purple', 'amber', 'emerald'][abs(crc32($stKey)) % 5],
                                                            ],
                                                        };
                                                    @endphp
                                                    <x-ui.badge :variant="$stMeta['variant']" size="sm" :dot="true">
                                                        {{ $stMeta['label'] }}
                                                    </x-ui.badge>
                                                @endforeach
                                            </div>
                                        @else
                                            <x-ui.badge variant="sky" size="sm">همه وضعیت‌ها</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-ui.badge variant="indigo" size="sm">{{ $toFa($rule->priority) }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($rule->prevent_duplicate)
                                            <x-ui.badge variant="emerald" size="sm" :dot="true">بله</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="slate" size="sm">خیر</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <x-ui.action-button :href="route('user.contracts.rules.edit', $rule->id)" variant="indigo" size="sm" title="ویرایش">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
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

                {{-- Mobile Cards --}}
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach($rules as $rule)
                        @php
                            $eventLabel = match($rule->trigger_event) {
                                'created' => 'ایجاد موجودیت',
                                'status_changed' => 'تغییر وضعیت',
                                default => $rule->trigger_event,
                            };
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $rule->name }}</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                        قالب: {{ $rule->template->name ?? '—' }} · {{ $eventLabel }}
                                    </p>
                                </div>
                                <x-ui.badge variant="indigo" size="sm">اولویت {{ $toFa($rule->priority) }}</x-ui.badge>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if($rule->prevent_duplicate)
                                        <x-ui.badge variant="emerald" size="sm" :dot="true">بدون تکرار</x-ui.badge>
                                    @endif
                                    @if(is_array($rule->trigger_statuses) && count($rule->trigger_statuses) > 0)
                                        @foreach($rule->trigger_statuses as $st)
                                            @php
                                                $stKey = strtolower(trim((string) $st));
                                                $stMeta = match($stKey) {
                                                    'confirmed' => ['label' => 'تأیید شده', 'variant' => 'emerald'],
                                                    'approved' => ['label' => 'تصویب شده', 'variant' => 'emerald'],
                                                    'active' => ['label' => 'فعال', 'variant' => 'emerald'],
                                                    'verified' => ['label' => 'احراز شده', 'variant' => 'emerald'],
                                                    'completed' => ['label' => 'تکمیل شده', 'variant' => 'emerald'],
                                                    'paid' => ['label' => 'پرداخت شده', 'variant' => 'emerald'],
                                                    'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
                                                    'pending' => ['label' => 'در انتظار', 'variant' => 'amber'],
                                                    'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
                                                    'pending_approval' => ['label' => 'در انتظار تأیید', 'variant' => 'amber'],
                                                    'waiting' => ['label' => 'در صف انتظار', 'variant' => 'amber'],
                                                    'in_progress' => ['label' => 'در حال انجام', 'variant' => 'sky'],
                                                    'onboarding' => ['label' => 'در حال پذیرش', 'variant' => 'sky'],
                                                    'draft' => ['label' => 'پیش‌نویس', 'variant' => 'indigo'],
                                                    'new' => ['label' => 'جدید', 'variant' => 'indigo'],
                                                    'cancelled', 'canceled' => ['label' => 'لغو شده', 'variant' => 'rose'],
                                                    'rejected' => ['label' => 'رد شده', 'variant' => 'rose'],
                                                    'suspended' => ['label' => 'معلق', 'variant' => 'rose'],
                                                    'expired' => ['label' => 'منقضی شده', 'variant' => 'rose'],
                                                    default => [
                                                        'label' => (string) $st,
                                                        'variant' => ['sky', 'indigo', 'purple', 'amber', 'emerald'][abs(crc32($stKey)) % 5],
                                                    ],
                                                };
                                            @endphp
                                            <x-ui.badge :variant="$stMeta['variant']" size="sm" :dot="true">
                                                {{ $stMeta['label'] }}
                                            </x-ui.badge>
                                        @endforeach
                                    @else
                                        <x-ui.badge variant="sky" size="sm">همه وضعیت‌ها</x-ui.badge>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <x-ui.action-button :href="route('user.contracts.rules.edit', $rule->id)" variant="indigo" size="sm" title="ویرایش">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </x-ui.action-button>
                                    <form action="{{ route('user.contracts.rules.destroy', $rule->id) }}" method="POST" class="inline-flex">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.delete-button size="sm" />
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$rules" item-label="قانون ثبت‌شده" />
            @endif
        </div>
    </div>
@endsection
