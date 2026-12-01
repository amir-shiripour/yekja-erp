@extends('layouts.user')

@php
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $labelSingular = config('clients.labels.singular', 'مشتری');
    $title = 'لیست ' . $labelPlural;
    $authUser = auth()->user();

    $faNum = function ($str) {
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $canViewAll      = $authUser?->hasRole('super-admin')
                        || $authUser?->can('clients.view.all')
                        || $authUser?->can('clients.manage');
    $canViewAssigned = $authUser?->can('clients.view.assigned');

    if ($canViewAll) {
        $visibilityLabel = 'مشاهده تمامی ' . $labelPlural . ' سیستم';
    } elseif ($canViewAssigned) {
        $visibilityLabel = 'مشاهده ' . $labelPlural . ' منتسب یا ایجاد شده توسط شما';
    } else {
        $visibilityLabel = 'مشاهده ' . $labelPlural . ' ایجاد شده توسط شما';
    }

    $clientCallsModule = \App\Models\Module::where('slug', 'clientcalls')->first();
    $followUpsModule   = \App\Models\Module::where('slug', 'followups')->first();
    $showCallsCol      = $clientCallsModule && $clientCallsModule->installed && $clientCallsModule->active && $authUser?->can('client-calls.create');
    $showFollowUpsCol  = $followUpsModule && $followUpsModule->installed && $followUpsModule->active && $authUser?->can('followups.create');

    $isTrash = request('trashed') == '1';
    $activeFiltersCount = count(array_filter(request()->only(['search', 'created_by', 'status_id', 'sort']), fn($v) => !empty($v) && $v !== 'newest'));

    $creatorOptions = collect(['' => 'همه کاربران'])
        ->merge(collect($users ?? [])->mapWithKeys(fn($u) => [(string) $u->id => $u->name]))
        ->map(fn($label, $val) => ['value' => (string) $val, 'label' => $label])
        ->values()
        ->all();

    $statusOptions = collect(['' => 'همه وضعیت‌ها'])
        ->merge(collect($statuses ?? [])->mapWithKeys(fn($s) => [(string) $s->id => $s->label]))
        ->map(fn($label, $val) => ['value' => (string) $val, 'label' => $label])
        ->values()
        ->all();

    $bulkStatusOptions = collect($statuses ?? [])->map(fn($s) => [
        'value' => (string) $s->id,
        'label' => $s->label,
    ])->values()->all();

    $sortOptions = [
        ['value' => 'newest',    'label' => 'جدیدترین‌ها'],
        ['value' => 'oldest',    'label' => 'قدیمی‌ترین‌ها'],
        ['value' => 'name_asc',  'label' => 'نام (الف تا ی)'],
        ['value' => 'name_desc', 'label' => 'نام (ی تا الف)'],
    ];

    $pageIds = $clients->pluck('id')->map(fn($id) => (string) $id)->values()->all();

    $quickAccessGroups = [
        [
            'title' => 'مدیریت پرونده‌ها',
            'items' => array_values(array_filter([
                [
                    'label' => 'همه ' . $labelPlural,
                    'description' => 'مشاهده و جستجو در لیست فعال ' . $labelPlural,
                    'href' => route('user.clients.index'),
                    'variant' => 'indigo',
                    'badge' => !$isTrash ? $faNum($clients->total()) : null,
                    'active' => !$isTrash,
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
                ],
                $authUser?->can('clients.delete') ? [
                    'label' => 'سطل زباله',
                    'description' => 'پرونده‌های حذف‌شده و قابل بازیابی',
                    'href' => route('user.clients.index', ['trashed' => 1]),
                    'variant' => 'rose',
                    'badge' => $isTrash ? $faNum($clients->total()) : null,
                    'active' => $isTrash,
                    'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>',
                ] : null,
            ])),
        ],
    ];

    if ($authUser?->can('clients.manage')) {
        $settingsItems = [];
        if (Route::has('user.settings.clients.forms')) {
            $settingsItems[] = [
                'label' => 'فرم‌ساز',
                'description' => 'طراحی و تنظیم فیلدهای سفارشی پرونده',
                'href' => route('user.settings.clients.forms'),
                'variant' => 'indigo',
                'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
            ];
        }
        if (Route::has('user.settings.clients.statuses')) {
            $settingsItems[] = [
                'label' => 'وضعیت‌ها',
                'description' => 'مدیریت برچسب‌ها و رنگ وضعیت پرونده',
                'href' => route('user.settings.clients.statuses'),
                'variant' => 'amber',
                'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>',
            ];
        }
        if (Route::has('user.settings.clients.username')) {
            $settingsItems[] = [
                'label' => 'نام کاربری',
                'description' => 'الگوی ساخت خودکار شناسه کاربری',
                'href' => route('user.settings.clients.username'),
                'variant' => 'sky',
                'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>',
            ];
        }
        if (Route::has('user.settings.clients.auth')) {
            $settingsItems[] = [
                'label' => 'ورود پرتال',
                'description' => 'تنظیمات دسترسی و احراز هویت پرتال',
                'href' => route('user.settings.clients.auth'),
                'variant' => 'purple',
                'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>',
            ];
        }
        if (!empty($settingsItems)) {
            $quickAccessGroups[] = [
                'title' => 'تنظیمات ' . $labelPlural,
                'items' => $settingsItems,
            ];
        }

        $dataItems = [];
        if (Route::has('user.settings.clients.import')) {
            $dataItems[] = [
                'label' => 'ایمپورت CSV',
                'description' => 'درون‌ریزی گروهی از فایل اکسل یا CSV',
                'href' => route('user.settings.clients.import'),
                'variant' => 'emerald',
                'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>',
            ];
        }
        if (Route::has('user.settings.clients.export')) {
            $dataItems[] = [
                'label' => 'خروجی CSV',
                'description' => 'دریافت فایل خروجی از لیست پرونده‌ها',
                'href' => route('user.settings.clients.export'),
                'variant' => 'slate',
                'icon' => '<svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>',
            ];
        }
        if (!empty($dataItems)) {
            $quickAccessGroups[] = [
                'title' => 'ورود و خروج داده',
                'items' => $dataItems,
            ];
        }
    }
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
         x-data="clientsManager(@js($pageIds), {{ $activeFiltersCount > 0 ? 'true' : 'false' }})">

        {{-- مسیر راهنما و هدر صفحه --}}
        <header class="space-y-2.5 sm:space-y-3">
            <x-ui.breadcrumb :items="$isTrash
                ? [['label' => 'مدیریت ' . $labelPlural, 'href' => route('user.clients.index')], ['label' => 'سطل زباله']]
                : [['label' => 'مدیریت ' . $labelPlural]]" />

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            {{ $isTrash ? 'سطل زباله ' . $labelPlural : 'مدیریت ' . $labelPlural }}
                        </h1>
                        <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                            {{ $isTrash ? 'مشاهده و بازیابی پرونده‌های حذف شده' : $visibilityLabel }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0 flex-wrap">
                    @if(!$isTrash)
                        <x-ui.filter-trigger target="clients-filter" :active-count="$activeFiltersCount" />
                    @endif
                    <x-ui.quick-access :groups="$quickAccessGroups" />

                    @if($isTrash)
                        <a href="{{ route('user.clients.index') }}"
                           title="بازگشت به لیست {{ $labelPlural }}"
                           aria-label="بازگشت به لیست {{ $labelPlural }}"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors whitespace-nowrap">
                            <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            <span class="hidden sm:inline">بازگشت به لیست</span>
                        </a>
                    @else
                        @can('clients.create')
                            @livewire('clients.form', ['asQuickWidget' => true], key('clients-quick-widget'))
                            @if(Route::has('user.clients.create'))
                                <a href="{{ route('user.clients.create') }}"
                                   title="افزودن {{ $labelSingular }} جدید"
                                   aria-label="افزودن {{ $labelSingular }} جدید"
                                   class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span class="hidden sm:inline">افزودن {{ $labelSingular }} جدید</span>
                                </a>
                            @endif
                        @endcan
                    @endif
                </div>
            </div>
        </header>

        {{-- هشدارهای سیستمی --}}
        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('status'))
            <x-ui.alert variant="success" title="پیام سیستم" :dismissible="true">{{ session('status') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="error" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        {{-- نوار فیلتر یکپارچه --}}
        @if(!$isTrash)
            <form method="GET" action="{{ route('user.clients.index') }}">
                <x-ui.filter-bar id="clients-filter" title="فیلتر و جستجوی {{ $labelPlural }}" grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                    <div class="sm:col-span-2 lg:col-span-4">
                        <div class="relative">
                            <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                            </span>
                            <input type="text"
                                   name="search"
                                   value="{{ request('search') }}"
                                   placeholder="جستجو (نام، موبایل، کد ملی...)"
                                   class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                        </div>
                    </div>

                    <div class="sm:col-span-1 lg:col-span-2">
                        <x-ui.select
                            name="created_by"
                            :options="$creatorOptions"
                            :value="request('created_by', '')"
                            placeholder="همه کاربران"
                            searchPlaceholder="جستجوی کاربر..."
                            :clearable="false"
                        />
                    </div>

                    <div class="sm:col-span-1 lg:col-span-2">
                        <x-ui.select
                            name="status_id"
                            :options="$statusOptions"
                            :value="request('status_id', '')"
                            placeholder="همه وضعیت‌ها"
                            :searchable="false"
                            :clearable="false"
                        />
                    </div>

                    <div class="sm:col-span-1 lg:col-span-2">
                        <x-ui.select
                            name="sort"
                            :options="$sortOptions"
                            :value="request('sort', 'newest')"
                            :searchable="false"
                            :clearable="false"
                        />
                    </div>

                    <div class="sm:col-span-1 lg:col-span-2 flex items-center gap-2">
                        <button type="submit"
                                class="flex-1 h-[42px] inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                            </svg>
                            <span>اعمال فیلتر</span>
                        </button>

                        @if($activeFiltersCount > 0)
                            <a href="{{ route('user.clients.index') }}"
                               class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors cursor-pointer shrink-0"
                               title="پاک کردن فیلترها"
                               aria-label="پاک کردن فیلترها">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </a>
                        @endif
                    </div>
                </x-ui.filter-bar>
            </form>
        @endif

        {{-- جدول مشتریان در دسکتاپ --}}
        <div class="hidden md:block bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-start border-collapse">
                    <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-700/50 bg-gray-50/75 dark:bg-gray-900/50 text-[11px] font-bold text-gray-400 dark:text-gray-400">
                        <th class="py-3.5 px-4 w-10 text-center">
                            <input type="checkbox"
                                   :checked="isAllChecked"
                                   @change="toggleAll()"
                                   class="rounded-md border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                        </th>
                        <th class="py-3.5 px-3 text-center w-14">#</th>
                        <th class="py-3.5 px-4 text-start">اطلاعات {{ $labelSingular }}</th>
                        <th class="py-3.5 px-4 text-start">راه‌های ارتباطی</th>
                        @if($showCallsCol)
                            <th class="py-3.5 px-4 text-center">تماس‌ها</th>
                        @endif
                        @if($showFollowUpsCol)
                            <th class="py-3.5 px-4 text-center">پیگیری‌ها</th>
                        @endif
                        <th class="py-3.5 px-4 text-center">وضعیت</th>
                        <th class="py-3.5 px-4 text-center">ایجاد کننده</th>
                        <th class="py-3.5 px-4 text-center">عملیات</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50 text-xs">
                    @forelse($clients as $client)
                        <tr class="hover:bg-gray-50/80 dark:hover:bg-gray-700/30 transition-colors">
                            <td class="py-3.5 px-4 text-center">
                                <input type="checkbox"
                                       value="{{ $client->id }}"
                                       x-model="selectedIds"
                                       class="rounded-md border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                            </td>

                            <td class="py-3.5 px-3 text-center text-gray-400 font-bold">
                                {{ $faNum($client->id) }}
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center font-black text-xs shrink-0">
                                        {{ mb_substr($client->full_name ?? 'م', 0, 1) }}
                                    </div>
                                    <div class="min-w-0">
                                        <a href="{{ route('user.clients.show', $client) }}" class="font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors block truncate">
                                            {{ $client->full_name }}
                                        </a>
                                        @if($client->username)
                                            <span class="text-[11px] text-gray-400 dir-ltr inline-block">{{ '@' . $client->username }}</span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="py-3.5 px-4">
                                <div class="space-y-1 text-[11px]">
                                    @if($client->phone)
                                        <div class="font-bold text-gray-700 dark:text-gray-200 dir-ltr text-right">{{ $faNum($client->phone) }}</div>
                                    @endif
                                    @if($client->email)
                                        <div class="text-gray-400 dir-ltr text-right truncate max-w-[180px]">{{ $client->email }}</div>
                                    @endif
                                    @if(!$client->phone && !$client->email)
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </div>
                            </td>

                            @if($showCallsCol)
                                <td class="py-3.5 px-4 text-center">
                                    @include('clientcalls::components.client-call-manager', ['client' => $client])
                                </td>
                            @endif

                            @if($showFollowUpsCol)
                                <td class="py-3.5 px-4 text-center">
                                    @include('followups::components.client-followup-manager', ['client' => $client])
                                </td>
                            @endif

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if($client->status)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold border"
                                          style="background-color: {{ $client->status->color }}15; color: {{ $client->status->color }}; border-color: {{ $client->status->color }}30;">
                                        <span class="w-1.5 h-1.5 rounded-full" style="background-color: {{ $client->status->color }};"></span>
                                        {{ $client->status->label }}
                                    </span>
                                @else
                                    <x-ui.badge variant="gray" size="sm">بدون وضعیت</x-ui.badge>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                @if(optional($client->creator)->name)
                                    <x-ui.badge variant="gray" size="sm">{{ $client->creator->name }}</x-ui.badge>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($isTrash)
                                        @can('clients.delete')
                                            <form action="{{ route('user.clients.restore', $client->id) }}" method="POST" class="inline-flex">
                                                @csrf
                                                <x-ui.restore-button size="sm" />
                                            </form>
                                            <form action="{{ route('user.clients.force-delete', $client->id) }}" method="POST" class="inline-flex">
                                                @csrf @method('DELETE')
                                                <x-ui.delete-button size="sm" />
                                            </form>
                                        @endcan
                                    @else
                                        @can('clients.view')
                                            <x-ui.action-button :href="route('user.clients.show', $client)" variant="indigo" title="مشاهده پرونده">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endcan

                                        @if(isset($isBookingQueueEnabled) && $isBookingQueueEnabled)
                                            <x-ui.action-button @click="$dispatch('open-waitlist-modal', { clientId: {{ $client->id }} })" variant="amber" title="قرار دادن در صف انتظار">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endif

                                        @can('clients.edit')
                                            <x-ui.action-button :href="route('user.clients.edit', $client)" variant="neutral" title="ویرایش">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endcan

                                        @can('clients.delete')
                                            <form action="{{ route('user.clients.destroy', $client) }}" method="POST" class="inline-flex">
                                                @csrf @method('DELETE')
                                                <x-ui.delete-button size="sm" />
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-6">
                                <x-ui.empty-state
                                    title="هیچ موردی یافت نشد"
                                    description="با معیارهای جستجوی فعلی نتیجه‌ای موجود نیست یا هنوز پرونده‌ای ثبت نشده است."
                                    :actionLabel="$activeFiltersCount > 0 ? 'پاک کردن فیلترها' : null"
                                    :actionUrl="route('user.clients.index')"
                                />
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <x-ui.pagination :paginator="$clients" :item-label="$labelSingular . ' ثبت‌شده'" />
        </div>

        {{-- کارت‌های موبایل --}}
        <div class="md:hidden space-y-3">
            @forelse($clients as $client)
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 shadow-xs space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <input type="checkbox"
                                   value="{{ $client->id }}"
                                   x-model="selectedIds"
                                   class="rounded-md border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 cursor-pointer shrink-0">
                            <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-xs shrink-0">
                                {{ mb_substr($client->full_name ?? 'م', 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <a href="{{ route('user.clients.show', $client) }}" class="text-xs font-black text-gray-900 dark:text-white truncate block">
                                    {{ $client->full_name }}
                                </a>
                                @if($client->phone)
                                    <span class="text-[11px] text-gray-500 dir-ltr inline-block">{{ $faNum($client->phone) }}</span>
                                @endif
                            </div>
                        </div>

                        @if($client->status)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0"
                                  style="background-color: {{ $client->status->color }}15; color: {{ $client->status->color }}; border-color: {{ $client->status->color }}30;">
                                {{ $client->status->label }}
                            </span>
                        @endif
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-gray-100 dark:border-gray-700/50">
                        <span class="text-[10px] font-bold text-gray-400">
                            {{ optional($client->creator)->name ?? 'سیستم' }}
                        </span>

                        <div class="flex items-center gap-1.5">
                            @if($isTrash)
                                @can('clients.delete')
                                    <form action="{{ route('user.clients.restore', $client->id) }}" method="POST" class="inline-flex">
                                        @csrf
                                        <x-ui.restore-button size="sm" />
                                    </form>
                                    <form action="{{ route('user.clients.force-delete', $client->id) }}" method="POST" class="inline-flex">
                                        @csrf @method('DELETE')
                                        <x-ui.delete-button size="sm" />
                                    </form>
                                @endcan
                            @else
                                @can('clients.view')
                                    <x-ui.action-button :href="route('user.clients.show', $client)" variant="indigo" title="مشاهده پرونده">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </x-ui.action-button>
                                @endcan
                                @can('clients.edit')
                                    <x-ui.action-button :href="route('user.clients.edit', $client)" variant="neutral" title="ویرایش">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </x-ui.action-button>
                                @endcan
                                @can('clients.delete')
                                    <form action="{{ route('user.clients.destroy', $client) }}" method="POST" class="inline-flex">
                                        @csrf @method('DELETE')
                                        <x-ui.delete-button size="sm" />
                                    </form>
                                @endcan
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <x-ui.empty-state
                    title="هیچ موردی یافت نشد"
                    description="با معیارهای جستجوی فعلی نتیجه‌ای موجود نیست یا هنوز پرونده‌ای ثبت نشده است."
                    :actionLabel="$activeFiltersCount > 0 ? 'پاک کردن فیلترها' : null"
                    :actionUrl="route('user.clients.index')"
                />
            @endforelse

            @if($clients->total() > 0)
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                    <x-ui.pagination :paginator="$clients" :item-label="$labelSingular . ' ثبت‌شده'" />
                </div>
            @endif
        </div>

        {{-- نوار شناور عملیات گروهی --}}
        @if($isTrash ? $authUser?->can('clients.delete') : ($authUser?->can('clients.edit') || $authUser?->can('clients.delete')))
            <div x-show="selectedIds.length > 0"
                 x-cloak
                 x-transition:enter="transition cubic-bezier(0.16, 1, 0.3, 1) duration-300 transform"
                 x-transition:enter-start="opacity-0 translate-y-10 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition cubic-bezier(0.16, 1, 0.3, 1) duration-200 transform"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-10 scale-95"
                 class="fixed bottom-24 md:bottom-6 z-40 inset-x-0 px-8 sm:px-12 md:px-0 pointer-events-none flex justify-center transition-all duration-300"
                 :class="typeof sidebarCollapsed !== 'undefined' && sidebarCollapsed ? 'lg:pr-20' : 'lg:pr-72'">
                <div class="pointer-events-auto {{ $isTrash ? 'w-fit max-w-full' : 'w-full sm:w-auto' }} bg-white/95 dark:bg-gray-800/95 backdrop-blur-2xl border border-gray-200/90 dark:border-gray-700/80 rounded-full px-2 py-1.5 sm:px-4 sm:py-2 shadow-2xl shadow-indigo-950/20 dark:shadow-black/70 ring-1 ring-black/5 dark:ring-white/10">
                    <form x-ref="bulkForm" method="POST" action="{{ route('user.clients.bulk-update') }}" class="flex items-center gap-1.5 sm:gap-3 w-full sm:w-auto">
                        @csrf
                        <input type="hidden" name="action" x-ref="bulkActionInput" x-model="bulkAction">
                        <template x-for="id in selectedIds" :key="id">
                            <input type="hidden" name="ids[]" :value="id">
                        </template>

                        <div class="inline-flex items-center gap-1.5 sm:gap-2 h-9 px-2 sm:px-3 rounded-full bg-indigo-50/90 dark:bg-indigo-950/50 border border-indigo-100/90 dark:border-indigo-800/60 text-indigo-950 dark:text-indigo-100 shadow-2xs shrink-0 select-none">
                            <span class="inline-flex items-center justify-center min-w-5 h-5 px-1.5 rounded-full bg-indigo-600 text-white text-[11px] font-black leading-none shadow-xs"
                                  x-text="toFa(selectedIds.length)"></span>
                            <span class="text-xs font-black whitespace-nowrap">انتخاب</span>
                            <button type="button" @click="selectedIds = []"
                                    class="inline-flex items-center justify-center w-5 h-5 -me-1 rounded-full text-indigo-400 hover:text-indigo-700 dark:hover:text-white transition-colors cursor-pointer"
                                    title="لغو انتخاب">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>

                        @if($isTrash)
                            @can('clients.delete')
                                <div class="h-5 sm:h-6 w-px bg-gray-200/80 dark:bg-gray-700/80 shrink-0"></div>
                                <div class="shrink-0 flex items-center">
                                    <x-ui.restore-button
                                        size="base"
                                        label="بازیابی"
                                        toast-message="در حال بازیابی پرونده‌های انتخاب‌شده..."
                                        x-on:confirmed="submitBulk('restore')"
                                    />
                                </div>
                                <div class="h-5 sm:h-6 w-px bg-gray-200/80 dark:bg-gray-700/80 shrink-0"></div>
                                <div class="shrink-0 flex items-center">
                                    <x-ui.delete-button size="base" confirm-label="تایید حذف دائمی" x-on:confirmed="submitBulk('force_delete')" />
                                </div>
                            @endcan
                        @else
                            <div class="hidden sm:block h-6 w-px bg-gray-200/80 dark:bg-gray-700/80 shrink-0"></div>

                            @can('clients.edit')
                                <div class="flex items-center gap-1.5 flex-1 sm:flex-initial min-w-0"
                                     @status_id-changed.window="bulkStatusId = $event.detail">
                                    <div class="flex-1 sm:flex-initial sm:w-44 min-w-0">
                                        <x-ui.select
                                            name="status_id"
                                            :options="$bulkStatusOptions"
                                            placeholder="وضعیت..."
                                            placement="top"
                                            size="sm"
                                            rounded="full"
                                            :searchable="false"
                                            :clearable="false"
                                        />
                                    </div>
                                    <button type="submit"
                                            @click="bulkAction = 'status'"
                                            :disabled="!bulkStatusId"
                                            class="h-9 px-3 sm:px-4 rounded-full text-xs font-black text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-40 transition-all cursor-pointer shadow-xs shrink-0">
                                        ثبت
                                    </button>
                                </div>
                            @endcan

                            @can('clients.delete')
                                <div class="h-5 sm:h-6 w-px bg-gray-200/80 dark:bg-gray-700/80 shrink-0"></div>
                                <div class="shrink-0 flex items-center">
                                    <x-ui.delete-button size="base" x-on:confirmed="submitBulk('delete')" />
                                </div>
                            @endcan
                        @endif
                    </form>
                </div>
            </div>
        @endif

    </div>

    @if(isset($isBookingQueueEnabled) && $isBookingQueueEnabled)
        @livewire('booking.user.booking-waitlist-modal')
    @endif
@endsection

@push('scripts')
<script>
function clientsManager(pageIds, initialFilterOpen) {
    return {
        pageIds: pageIds || [],
        selectedIds: [],
        bulkStatusId: '',
        bulkAction: 'status',
        filterOpen: Boolean(initialFilterOpen),

        get isAllChecked() {
            return this.pageIds.length > 0 && this.pageIds.every(id => this.selectedIds.includes(id));
        },

        toggleAll() {
            if (this.isAllChecked) {
                this.selectedIds = [];
            } else {
                this.selectedIds = [...this.pageIds];
            }
        },

        submitBulk(action) {
            this.bulkAction = action;
            if (this.$refs.bulkActionInput) {
                this.$refs.bulkActionInput.value = action;
            }
            this.$nextTick(() => {
                this.$refs.bulkForm?.submit();
            });
        },

        toFa(val) {
            const en = ['0','1','2','3','4','5','6','7','8','9'];
            const fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            return String(val).replace(/[0-9]/g, d => fa[en.indexOf(d)]);
        }
    };
}
</script>
@endpush
