@extends('layouts.user')

@section('title', 'قالب‌های قرارداد')

@php
    $toFa = static function ($value): string {
        return str_replace(['0','1','2','3','4','5','6','7','8','9'], ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'], (string) $value);
    };

    $activeCount = $activeTemplatesCount ?? $templates->where('is_active', true)->count();

    $entityLabelFor = static fn ($template): string => match ($template->entity_type) {
        'treatment_plan' => 'طرح درمان (Booking)',
        'technician_onboarding', 'field_service_technician' => 'قرارداد تکنسین (FieldService)',
        'user' => 'کاربر سیستم',
        'sub_account' => 'زیرمجموعه نمایندگی',
        default => \Modules\ContractForge\Services\ContractModuleHelper::getEntityTypeLabel((string) $template->entity_type),
    };
    $purposeLabelFor = static fn ($template): string => ($template->purpose ?? 'general') === 'kyc'
        ? 'ویژه احراز هویت (KYC)'
        : 'عمومی';
    $createdAtFaFor = static fn ($template): string => $template->created_at
        ? $toFa(\Morilog\Jalali\Jalalian::fromDateTime($template->created_at)->format('Y/m/d'))
        : '—';
    $signingModes = $templates->getCollection()->mapWithKeys(
        fn ($template) => [$template->id => \Modules\ContractForge\Support\SigningMode::fromConfig($template->signing_config)]
    );

    $entityFilterOptions = collect([['value' => '', 'label' => 'همه موجودیت‌ها']])
        ->merge(collect($entityTypes ?? [])->map(fn ($label, $value) => ['value' => (string) $value, 'label' => (string) $label])->values())
        ->all();

    $statusFilterOptions = [
        ['value' => '', 'label' => 'همه وضعیت‌ها'],
        ['value' => 'active', 'label' => 'فعال'],
        ['value' => 'inactive', 'label' => 'غیرفعال'],
    ];

    $activeFiltersCount = count(array_filter(request()->only(['search', 'entity_type', 'status']), fn ($v) => $v !== null && $v !== ''));

    $quickAccessItems = \Modules\ContractForge\Support\ContractAdminNavigation::quickAccessItems('templates');
@endphp

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
        {{-- Header --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            قالب‌های قرارداد
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-ui.filter-trigger target="templates-filter" :active-count="$activeFiltersCount" />
                    <x-ui.quick-access label="دسترسی سریع" :items="$quickAccessItems" />
                    <a href="{{ route('user.contracts.templates.create') }}"
                       class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">ایجاد قالب جدید</span>
                        <span class="sm:hidden">قالب جدید</span>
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

        {{-- KPI Summary --}}
        <div class="grid grid-cols-2 gap-4">
            <x-ui.kpi-card label="تعداد کل قالب‌ها" :value="$toFa(method_exists($templates, 'total') ? $templates->total() : $templates->count())" variant="indigo">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="قالب‌های فعال" :value="$toFa($activeCount)" variant="emerald">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Filter Bar (Desktop inline + Mobile bottom-sheet) --}}
        <form method="GET" action="{{ route('user.contracts.templates.index') }}">
            <x-ui.filter-bar id="templates-filter" title="فیلتر و جستجوی قالب‌های قرارداد" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-center">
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
                        placeholder="جستجو در نام قالب..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/50 ps-10 pe-3.5 py-2.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all outline-hidden"
                    >
                </div>

                <div class="lg:col-span-3">
                    <x-ui.searchable-select
                        name="entity_type"
                        :options="$entityFilterOptions"
                        :value="request('entity_type', '')"
                        placeholder="همه موجودیت‌ها"
                    />
                </div>

                <div class="lg:col-span-2">
                    <x-ui.searchable-select
                        name="status"
                        :options="$statusFilterOptions"
                        :value="request('status', '')"
                        placeholder="همه وضعیت‌ها"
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
                        <a href="{{ route('user.contracts.templates.index') }}"
                           class="h-10 inline-flex items-center justify-center px-3.5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors whitespace-nowrap">
                            پاک کردن
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- Templates List --}}
        <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            @if($templates->isEmpty())
                <div class="p-6 sm:p-10">
                    <x-ui.empty-state
                        title="هیچ قالبی یافت نشد"
                        description="اولین قالب قرارداد خود را بسازید تا بتوانید قراردادها را به‌صورت خودکار یا دستی صادر کنید."
                        action-label="ایجاد قالب جدید"
                        :action-url="route('user.contracts.templates.create')"
                    />
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-right border-collapse">
                        <thead>
                            <tr class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60 text-gray-500 dark:text-gray-400 text-xs font-bold">
                                <th class="px-5 py-3.5">نام قالب</th>
                                <th class="px-5 py-3.5">موجودیت مرتبط</th>
                                <th class="px-5 py-3.5">نسخه</th>
                                <th class="px-5 py-3.5">وضعیت</th>
                                <th class="px-5 py-3.5">حالت امضا</th>
                                <th class="px-5 py-3.5">تاریخ ایجاد</th>
                                <th class="px-5 py-3.5 text-center">عملیات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
                            @foreach($templates as $template)
                                @php
                                    $entityLabel = $entityLabelFor($template);
                                    $purposeLabel = $purposeLabelFor($template);
                                    $createdAtFa = $createdAtFaFor($template);
                                    $signingMode = $signingModes[$template->id];
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                    <td class="px-5 py-4 font-bold text-gray-900 dark:text-gray-100">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span>{{ $template->name }}</span>
                                            <x-ui.badge :variant="($template->purpose ?? 'general') === 'kyc' ? 'amber' : 'slate'" size="sm">
                                                {{ $purposeLabel }}
                                            </x-ui.badge>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $entityLabel }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-ui.badge variant="indigo" size="sm">نسخه {{ $toFa($template->version ?? 1) }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($template->is_active)
                                            <x-ui.badge variant="emerald" :dot="true">فعال</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="slate" :dot="true">غیرفعال</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <x-ui.badge :variant="$signingMode->badgeVariant()" size="sm">{{ $signingMode->label() }}</x-ui.badge>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400 tabular-nums">
                                        {{ $createdAtFa }}
                                    </td>
                                    <td class="px-5 py-4">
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
                                            <x-ui.action-button :href="route('user.contracts.templates.create', ['duplicate_id' => $template->id])" variant="sky" size="sm" title="کپی گرفتن (ساخت نسخه جدید)">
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
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                    @foreach($templates as $template)
                        @php
                            $entityLabel = $entityLabelFor($template);
                            $purposeLabel = $purposeLabelFor($template);
                            $createdAtFa = $createdAtFaFor($template);
                            $signingMode = $signingModes[$template->id];
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $template->name }}</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $entityLabel }} · {{ $purposeLabel }}</p>
                                </div>
                                @if($template->is_active)
                                    <x-ui.badge variant="emerald" :dot="true">فعال</x-ui.badge>
                                @else
                                    <x-ui.badge variant="slate" :dot="true">غیرفعال</x-ui.badge>
                                @endif
                            </div>

                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400 flex-wrap">
                                    <x-ui.badge variant="indigo" size="sm">نسخه {{ $toFa($template->version ?? 1) }}</x-ui.badge>
                                    <x-ui.badge :variant="$signingMode->badgeVariant()" size="sm">{{ $signingMode->label() }}</x-ui.badge>
                                    <span class="tabular-nums">{{ $createdAtFa }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <form action="{{ route('user.contracts.templates.toggle_active', $template->id) }}" method="POST" class="inline-flex">
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.action-button type="submit" :variant="$template->is_active ? 'amber' : 'emerald'" size="sm" :title="$template->is_active ? 'غیرفعال کردن قالب' : 'فعال کردن قالب'">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v9M18.364 6.636a9 9 0 11-12.728 0"/>
                                            </svg>
                                        </x-ui.action-button>
                                    </form>
                                    <x-ui.action-button :href="route('user.contracts.templates.create', ['duplicate_id' => $template->id])" variant="sky" size="sm" title="کپی گرفتن">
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
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$templates" item-label="قالب ثبت‌شده" />
            @endif
        </div>
    </div>
@endsection
