@php use Illuminate\Pagination\AbstractPaginator; @endphp
@extends('layouts.user')

@php
    $serviceLabel = config('booking.labels.service', 'سرویس');
    $servicesLabel = config('booking.labels.services', 'سرویس‌ها');
    $title = 'مدیریت ' . $servicesLabel . ' نوبت‌دهی';
    $user = auth()->user();

    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $canCreateService = $user && (
        $user->can('booking.services.create')
        || (($isProvider ?? false) && ($settings->allow_role_service_creation ?? false))
    );

    $pageCollection = method_exists($services, 'getCollection') ? $services->getCollection() : collect($services);

    $currencyMap = ['IRR' => 'ریال', 'IRT' => 'تومان', 'rial' => 'ریال', 'toman' => 'تومان'];
    $currencyUnit = $settings->currency_unit ?? 'IRT';
    $currencyLabel = $currencyMap[$currencyUnit] ?? ($currencyUnit === 'IRR' ? 'ریال' : 'تومان');

    $activeFiltersCount = count(array_filter(
        request()->only(['search', 'category_id', 'status']),
        fn ($v) => !empty($v)
    ));
    if (request()->filled('per_page') && (string) request('per_page') !== '20') {
        $activeFiltersCount++;
    }

    $categoryFilterOptions = collect(['' => 'همه دسته‌بندی‌ها'])
        ->merge($categories->mapWithKeys(fn ($c) => [(string) $c->id => $c->name]))
        ->map(fn ($label, $val) => ['value' => (string) $val, 'label' => $label])
        ->values()
        ->all();

    $statusFilterOptions = [
        ['value' => '', 'label' => 'همه وضعیت‌ها'],
        ['value' => 'ACTIVE', 'label' => 'فعال'],
        ['value' => 'INACTIVE', 'label' => 'غیرفعال'],
    ];

    $perPageFilterOptions = [
        ['value' => '20', 'label' => $faNum('20') . ' مورد در صفحه'],
        ['value' => '50', 'label' => $faNum('50') . ' مورد در صفحه'],
        ['value' => '100', 'label' => $faNum('100') . ' مورد در صفحه'],
    ];

    $totalServicesCount = method_exists($services, 'total') ? $services->total() : $pageCollection->count();
    $activeOnPageCount = $pageCollection->where('status', 'ACTIVE')->count();
    $onlineEnabledOnPageCount = $pageCollection->where('online_booking_mode', '!=', 'FORCE_OFF')->count();
@endphp

@section('title', $title)

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8">

        {{-- مسیر راهنما و هدر صفحه --}}
        <header class="space-y-2.5 sm:space-y-3">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            {{ $servicesLabel }} نوبت‌دهی
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    <x-ui.filter-trigger target="booking-services-filter" :active-count="$activeFiltersCount"/>

                    @if($canCreateService)
                        <a href="{{ route('user.booking.services.create') }}"
                           title="ایجاد {{ $serviceLabel }} جدید"
                           aria-label="ایجاد {{ $serviceLabel }} جدید"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">ایجاد {{ $serviceLabel }} جدید</span>
                        </a>
                    @endif
                </div>
            </div>
        </header>

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز"
                        :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif
        @if(session('error'))
            <x-ui.alert variant="danger" title="بروز خطا" :dismissible="true">{{ session('error') }}</x-ui.alert>
        @endif

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <x-ui.kpi-card label="کل {{ $servicesLabel }}" :value="$faNum($totalServicesCount)" :unit="$serviceLabel"
                           variant="indigo">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="فعال (صفحه فعلی)" :value="$faNum($activeOnPageCount)" :unit="$serviceLabel"
                           variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="دسته‌بندی‌ها" :value="$faNum($categories->count())" unit="دسته" variant="sky">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="رزرو آنلاین مجاز" :value="$faNum($onlineEnabledOnPageCount)" :unit="$serviceLabel"
                           variant="amber">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        <form method="GET" action="{{ route('user.booking.services.index') }}">
            <x-ui.filter-bar id="booking-services-filter"
                             title="فیلتر و جستجوی {{ $servicesLabel }}"
                             grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
                <div class="sm:col-span-2 lg:col-span-4">
                    <div class="relative">
                        <span
                            class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-gray-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                            </svg>
                        </span>
                        <input type="text"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="جستجوی نام یا کد {{ $serviceLabel }}..."
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                    </div>
                </div>

                <div class="sm:col-span-1 lg:col-span-3">
                    <x-ui.select
                        name="category_id"
                        :options="$categoryFilterOptions"
                        :value="(string) request('category_id', '')"
                        placeholder="همه دسته‌بندی‌ها"
                        searchPlaceholder="جستجوی دسته..."
                        :clearable="false"
                    />
                </div>

                <div class="sm:col-span-1 lg:col-span-2">
                    <x-ui.select
                        name="status"
                        :options="$statusFilterOptions"
                        :value="(string) request('status', '')"
                        placeholder="همه وضعیت‌ها"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                <div class="sm:col-span-1 lg:col-span-1">
                    <x-ui.select
                        name="per_page"
                        :options="$perPageFilterOptions"
                        :value="(string) request('per_page', '20')"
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

                    @if($activeFiltersCount > 0 || request()->hasAny(['search', 'category_id', 'status', 'per_page']))
                        <a href="{{ route('user.booking.services.index') }}"
                           title="پاک کردن فیلترها"
                           aria-label="پاک کردن فیلترها"
                           class="inline-flex items-center justify-center w-[42px] h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-rose-600 hover:border-rose-200 transition-colors cursor-pointer shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        @if($pageCollection->isNotEmpty())
            <div
                class="hidden md:block bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full whitespace-nowrap text-sm text-right">
                        <thead
                            class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60">
                        <tr>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 w-16">#</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">
                                نام {{ $serviceLabel }}</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">دسته‌بندی</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">ترتیب نمایش</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">وضعیت</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">قیمت پایه</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">فرم اختصاصی</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">
                                عملیات
                            </th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @foreach($pageCollection as $srv)
                            @php
                                $isPublic = is_null($srv->owner_user_id) || in_array((int) $srv->owner_user_id, $adminOwnerIds ?? [], true);
                                $spRow = $srv->serviceProviders->first();
                                $isActiveForMe = (bool) ($spRow?->is_active ?? false);
                                $canEditService = in_array($srv->id, $editableServiceIds ?? []);
                                $showToggleForMe = (($isProvider ?? false) && $isPublic);
                                $srvCategoryNames = ($srv->categories && $srv->categories->count() > 0)
                                    ? $srv->categories->pluck('name')->filter()->values()
                                    : ($srv->category ? collect([$srv->category->name]) : collect());
                            @endphp
                            <tr class="group/row hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                <td class="px-5 py-4 text-xs font-bold text-gray-400 dark:text-gray-500 tabular-nums">
                                    {{ $faNum($srv->id) }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ $srv->name }}</span>
                                        @if($srv->online_booking_mode === 'FORCE_OFF')
                                            <span class="mt-1">
                                                    <x-ui.badge variant="rose"
                                                                size="xs">رزرو آنلاین غیرفعال</x-ui.badge>
                                                </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-5 py-4 whitespace-normal">
                                    @if($srvCategoryNames->isNotEmpty())
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @foreach($srvCategoryNames as $catName)
                                                <x-ui.badge variant="indigo" size="xs">{{ $catName }}</x-ui.badge>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-gray-500">بدون دسته‌بندی</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <x-ui.badge variant="secondary"
                                                size="xs">{{ $faNum($srv->sort_order ?? 0) }}</x-ui.badge>
                                </td>
                                <td class="px-5 py-4">
                                    @if($srv->status === 'ACTIVE')
                                        <x-ui.badge variant="emerald" :dot="true">فعال</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="secondary" :dot="true">غیرفعال</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        class="font-black text-gray-900 dark:text-white tabular-nums">{{ $faNum(number_format($srv->base_price)) }}</span>
                                    <span
                                        class="text-[11px] font-bold text-gray-400 dark:text-gray-500 mr-1">{{ $currencyLabel }}</span>
                                </td>
                                <td class="px-5 py-4">
                                    @if($srv->appointmentForm)
                                        <x-ui.badge variant="sky"
                                                    size="sm">{{ $srv->appointmentForm->name }}</x-ui.badge>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-gray-500">—</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4 text-left">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($canEditService)
                                            <x-ui.action-button :href="route('user.booking.services.edit', $srv)"
                                                                variant="indigo" :title="'ویرایش ' . $serviceLabel">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                            <x-ui.action-button
                                                :href="route('user.booking.services.availability.edit', $srv)"
                                                variant="sky" title="برنامه زمانی هفتگی">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </x-ui.action-button>
                                            <x-ui.action-button
                                                :href="route('user.booking.services.exceptions.index', $srv)"
                                                variant="rose" title="روزهای خاص و استثناها">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                                </svg>
                                            </x-ui.action-button>
                                            <x-ui.action-button
                                                :href="route('user.booking.services.custom-prices', $srv->id)"
                                                variant="amber" title="تنظیمات قیمت و برند">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endif

                                        @if($showToggleForMe)
                                            <div class="w-px h-5 bg-gray-200 dark:bg-gray-700 mx-1"></div>
                                            <form method="POST"
                                                  action="{{ route('user.booking.services.toggleForMe', $srv) }}"
                                                  class="inline-flex items-center gap-2">
                                                @csrf
                                                <button type="submit"
                                                        class="relative w-10 h-5.5 rounded-full transition-colors cursor-pointer {{ $isActiveForMe ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600' }}"
                                                        title="{{ $isActiveForMe ? 'غیرفعال برای من' : 'فعال‌سازی برای من' }}">
                                                    <span
                                                        class="absolute top-0.5 {{ $isActiveForMe ? 'left-0.5' : 'right-0.5' }} w-4.5 h-4.5 rounded-full bg-white shadow-2xs transition-transform"></span>
                                                </button>
                                                <span
                                                    class="text-[11px] font-bold {{ $isActiveForMe ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">
                                                        {{ $isActiveForMe ? 'فعال من' : 'غیرفعال من' }}
                                                    </span>
                                            </form>
                                        @endif

                                        @if(!$canEditService && !$showToggleForMe)
                                            <x-ui.badge variant="secondary" size="xs">فقط مشاهده</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                @if($services instanceof AbstractPaginator)
                    <x-ui.pagination :paginator="$services" :item-label="$serviceLabel"/>
                @endif
            </div>

            <div class="md:hidden space-y-3">
                @foreach($pageCollection as $srv)
                    @php
                        $isPublic = is_null($srv->owner_user_id) || in_array((int) $srv->owner_user_id, $adminOwnerIds ?? [], true);
                        $spRow = $srv->serviceProviders->first();
                        $isActiveForMe = (bool) ($spRow?->is_active ?? false);
                        $canEditService = in_array($srv->id, $editableServiceIds ?? []);
                        $showToggleForMe = (($isProvider ?? false) && $isPublic);
                        $srvCategoryNames = ($srv->categories && $srv->categories->count() > 0)
                            ? $srv->categories->pluck('name')->filter()->values()
                            : ($srv->category ? collect([$srv->category->name]) : collect());
                    @endphp
                    <div
                        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $srv->name }}</h3>

                                <div class="flex items-center gap-1.5 flex-wrap">
                                    @forelse($srvCategoryNames as $catName)
                                        <x-ui.badge variant="indigo" size="xs">{{ $catName }}</x-ui.badge>
                                    @empty
                                        <span class="text-[11px] text-gray-400 dark:text-gray-500">بدون دسته‌بندی</span>
                                    @endforelse

                                    <span class="text-xs font-black text-gray-800 dark:text-gray-200 tabular-nums">
                                        {{ $faNum(number_format($srv->base_price)) }} {{ $currencyLabel }}
                                    </span>

                                    @if($srv->appointmentForm)
                                        <x-ui.badge variant="sky"
                                                    size="xs">{{ $srv->appointmentForm->name }}</x-ui.badge>
                                    @endif

                                    @if($srv->online_booking_mode === 'FORCE_OFF')
                                        <x-ui.badge variant="rose" size="xs">رزرو آنلاین غیرفعال</x-ui.badge>
                                    @endif
                                </div>
                            </div>

                            @if($srv->status === 'ACTIVE')
                                <x-ui.badge variant="emerald" :dot="true" size="xs">فعال</x-ui.badge>
                            @else
                                <x-ui.badge variant="secondary" :dot="true" size="xs">غیرفعال</x-ui.badge>
                            @endif
                        </div>

                        @if($canEditService || $showToggleForMe)
                            <div
                                class="pt-3 border-t border-gray-100 dark:border-gray-700/50 flex items-center justify-between gap-2 flex-wrap">
                                @if($showToggleForMe)
                                    <form method="POST" action="{{ route('user.booking.services.toggleForMe', $srv) }}"
                                          class="inline-flex items-center gap-2">
                                        @csrf
                                        <button type="submit"
                                                class="relative w-10 h-5.5 rounded-full transition-colors cursor-pointer {{ $isActiveForMe ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600' }}">
                                            <span
                                                class="absolute top-0.5 {{ $isActiveForMe ? 'left-0.5' : 'right-0.5' }} w-4.5 h-4.5 rounded-full bg-white shadow-2xs transition-transform"></span>
                                        </button>
                                        <span
                                            class="text-[11px] font-bold {{ $isActiveForMe ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }}">
                                            {{ $isActiveForMe ? 'فعال من' : 'غیرفعال من' }}
                                        </span>
                                    </form>
                                @endif

                                @if($canEditService)
                                    <div class="ms-auto flex items-center gap-1.5">
                                        <x-ui.action-button :href="route('user.booking.services.edit', $srv)"
                                                            variant="indigo" :title="'ویرایش ' . $serviceLabel">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </x-ui.action-button>
                                        <x-ui.action-button
                                            :href="route('user.booking.services.availability.edit', $srv)" variant="sky"
                                            title="برنامه زمانی هفتگی">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </x-ui.action-button>
                                        <x-ui.action-button
                                            :href="route('user.booking.services.exceptions.index', $srv)" variant="rose"
                                            title="روزهای خاص و استثناها">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                        </x-ui.action-button>
                                        <x-ui.action-button
                                            :href="route('user.booking.services.custom-prices', $srv->id)"
                                            variant="amber" title="تنظیمات قیمت و برند">
                                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </x-ui.action-button>
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <x-ui.empty-state
                :title="'هیچ ' . $serviceLabel . 'ی یافت نشد'"
                :description="request()->hasAny(['search', 'category_id', 'status']) ? 'با فیلترهای انتخاب‌شده موردی یافت نشد.' : 'هنوز هیچ ' . $serviceLabel . 'ی ثبت نشده است.'"
                :action-label="request()->hasAny(['search', 'category_id', 'status']) ? 'پاک کردن فیلترها' : ($canCreateService ? 'ایجاد ' . $serviceLabel . ' جدید' : null)"
                :action-url="request()->hasAny(['search', 'category_id', 'status']) ? route('user.booking.services.index') : ($canCreateService ? route('user.booking.services.create') : null)"
            />
        @endif

        @if($services instanceof AbstractPaginator)
            <div class="md:hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                <x-ui.pagination :paginator="$services" :item-label="$serviceLabel"/>
            </div>
        @endif
    </div>
@endsection
