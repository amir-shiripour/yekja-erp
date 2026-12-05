@php use Modules\Booking\Entities\BookingForm; @endphp
@extends('layouts.user')

@php
    $faNum = function ($str) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $str);
    };

    $user = auth()->user();
    $canCreate = $user?->can('booking.forms.create');
    $canEdit = $user?->can('booking.forms.edit') || $user?->can('booking.forms.manage');
    $canDelete = $user?->can('booking.forms.delete') || $user?->can('booking.forms.manage');

    $pageCollection = method_exists($forms, 'getCollection') ? $forms->getCollection() : collect($forms);
    $totalFormsCount = method_exists($forms, 'total') ? $forms->total() : $pageCollection->count();
    $activeOnPageCount = $pageCollection->where('status', BookingForm::STATUS_ACTIVE)->count();
    $customOnPageCount = $pageCollection->where('form_type', '!=', BookingForm::TYPE_TOOTH_NUMBER)->count();
    $toothOnPageCount = $pageCollection->where('form_type', BookingForm::TYPE_TOOTH_NUMBER)->count();

    $activeFiltersCount = count(array_filter(
        request()->only(['search', 'form_type', 'status', 'creator_id']),
        fn ($v) => !empty($v)
    ));

    $formTypeFilterOptions = [
        ['value' => '', 'label' => 'همه نوع‌های فرم'],
        ['value' => BookingForm::TYPE_CUSTOM, 'label' => 'شخصی‌سازی'],
        ['value' => BookingForm::TYPE_TOOTH_NUMBER, 'label' => 'شماره دندان'],
    ];

    $statusFilterOptions = [
        ['value' => '', 'label' => 'همه وضعیت‌ها'],
        ['value' => BookingForm::STATUS_ACTIVE, 'label' => 'فعال'],
        ['value' => BookingForm::STATUS_INACTIVE, 'label' => 'غیرفعال'],
    ];

    $creatorFilterOptions = collect([['value' => '', 'label' => 'همه سازندگان']])
        ->merge(collect($creators ?? [])->map(fn ($u) => ['value' => (string) $u->id, 'label' => (string) $u->name]))
        ->values()
        ->all();
@endphp

@section('title', 'فرم‌های سرویس')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8" dir="rtl">

        {{-- مسیر راهنما و هدر صفحه --}}
        <header class="space-y-2.5 sm:space-y-3">

            <div class="flex flex-row items-center justify-between gap-2 sm:gap-4">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            فرم‌های سرویس
                        </h1>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-1.5 sm:gap-2 shrink-0">
                    <x-ui.filter-trigger target="booking-forms-filter" :active-count="$activeFiltersCount"/>

                    <x-ui.quick-access
                        label="دسترسی سریع"
                        :items="[
                            ['label' => 'مدیریت سرویس‌ها', 'href' => Route::has('user.booking.services.index') ? route('user.booking.services.index') : '#', 'variant' => 'indigo'],
                            ['label' => 'داشبورد نوبت‌دهی', 'href' => Route::has('user.booking.dashboard') ? route('user.booking.dashboard') : '#', 'variant' => 'emerald'],
                        ]"
                    />

                    @if($canCreate)
                        <a href="{{ route('user.booking.forms.create') }}"
                           title="ایجاد فرم جدید"
                           aria-label="ایجاد فرم جدید"
                           class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-4 sm:py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs shadow-indigo-600/20 transition-all active:scale-95 whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">ایجاد فرم جدید</span>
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
            <x-ui.kpi-card label="کل فرم‌ها" :value="$faNum(number_format($totalFormsCount))" unit="فرم"
                           variant="indigo">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="فعال (صفحه فعلی)" :value="$faNum(number_format($activeOnPageCount))" unit="فرم"
                           variant="emerald">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="شخصی‌سازی (صفحه)" :value="$faNum(number_format($customOnPageCount))" unit="فرم"
                           variant="sky">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="شماره دندان (صفحه)" :value="$faNum(number_format($toothOnPageCount))" unit="فرم"
                           variant="amber">
                <x-slot:icon>
                    <svg class="w-5.5 h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        <form method="GET" action="{{ route('user.booking.forms.index') }}">
            <x-ui.filter-bar id="booking-forms-filter"
                             title="فیلتر و جستجوی فرم‌های سرویس"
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
                               placeholder="جستجوی نام فرم..."
                               class="w-full h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 pr-10 pl-3 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all">
                    </div>
                </div>

                <div class="sm:col-span-1 lg:col-span-2">
                    <x-ui.select
                        name="form_type"
                        :options="$formTypeFilterOptions"
                        :value="(string) request('form_type', '')"
                        placeholder="همه نوع‌های فرم"
                        :searchable="false"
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

                <div class="sm:col-span-1 lg:col-span-2">
                    <x-ui.select
                        name="creator_id"
                        :options="$creatorFilterOptions"
                        :value="(string) request('creator_id', '')"
                        placeholder="همه سازندگان"
                        searchPlaceholder="جستجوی سازنده..."
                        :searchable="true"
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

                    @if($activeFiltersCount > 0 || request()->hasAny(['search', 'form_type', 'status', 'creator_id']))
                        <a href="{{ route('user.booking.forms.index') }}"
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
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">نام فرم</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">نوع فرم</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">وضعیت</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">تعداد فیلد</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400">سازنده</th>
                            <th class="px-5 py-3.5 text-xs font-bold text-gray-500 dark:text-gray-400 text-left">
                                عملیات
                            </th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                        @foreach($pageCollection as $form)
                            @php
                                $fieldCount = is_array($form->schema_json['fields'] ?? null)
                                    ? count($form->schema_json['fields'])
                                    : 0;
                                $isToothForm = $form->form_type === BookingForm::TYPE_TOOTH_NUMBER;
                            @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                <td class="px-5 py-4 text-xs font-bold text-gray-400 dark:text-gray-500 tabular-nums">
                                    {{ $faNum($form->id) }}
                                </td>
                                <td class="px-5 py-4 font-bold text-gray-900 dark:text-white">
                                    {{ $form->name }}
                                </td>
                                <td class="px-5 py-4">
                                    @if($isToothForm)
                                        <x-ui.badge variant="amber" size="xs">شماره دندان</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="indigo" size="xs">شخصی‌سازی</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    @if($form->status === BookingForm::STATUS_ACTIVE)
                                        <x-ui.badge variant="emerald" :dot="true">فعال</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="secondary" :dot="true">غیرفعال</x-ui.badge>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <x-ui.badge variant="sky" size="xs">{{ $faNum($fieldCount) }} فیلد</x-ui.badge>
                                </td>
                                <td class="px-5 py-4 text-xs font-bold text-gray-700 dark:text-gray-200">
                                    {{ optional($form->creator)->name ?? '—' }}
                                </td>
                                <td class="px-5 py-4 text-left">
                                    <div class="flex items-center justify-end gap-1.5">
                                        @if($canEdit)
                                            <x-ui.action-button :href="route('user.booking.forms.edit', $form)"
                                                                variant="indigo" title="ویرایش فرم">
                                                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                     stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </x-ui.action-button>
                                        @endif

                                        @if($canDelete)
                                            <form method="POST"
                                                  action="{{ route('user.booking.forms.destroy', $form) }}"
                                                  class="inline-flex">
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.delete-button size="sm"/>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
                <x-ui.pagination :paginator="$forms" item-label="فرم"/>
            </div>

            <div class="md:hidden space-y-3">
                @foreach($pageCollection as $form)
                    @php
                        $fieldCount = is_array($form->schema_json['fields'] ?? null)
                            ? count($form->schema_json['fields'])
                            : 0;
                        $isToothForm = $form->form_type === BookingForm::TYPE_TOOTH_NUMBER;
                    @endphp
                    <div
                        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-gray-900 dark:text-white truncate">{{ $form->name }}</h3>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                                        #{{ $faNum($form->id) }} · سازنده: {{ optional($form->creator)->name ?? '—' }}
                                    </p>
                                </div>
                                @if($form->status === BookingForm::STATUS_ACTIVE)
                                    <x-ui.badge variant="emerald" :dot="true" size="xs">فعال</x-ui.badge>
                                @else
                                    <x-ui.badge variant="secondary" :dot="true" size="xs">غیرفعال</x-ui.badge>
                                @endif
                            </div>

                            <div
                                class="flex items-center gap-1.5 flex-wrap pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                @if($isToothForm)
                                    <x-ui.badge variant="amber" size="xs">شماره دندان</x-ui.badge>
                                @else
                                    <x-ui.badge variant="indigo" size="xs">شخصی‌سازی</x-ui.badge>
                                @endif
                                <x-ui.badge variant="sky" size="xs">{{ $faNum($fieldCount) }} فیلد</x-ui.badge>
                            </div>
                        </div>

                        @if($canEdit || $canDelete)
                            <div
                                class="flex items-center justify-end gap-1.5 px-4 py-2.5 border-t border-gray-100 dark:border-gray-700/50 bg-gray-50/50 dark:bg-gray-900/20">
                                @if($canEdit)
                                    <x-ui.action-button :href="route('user.booking.forms.edit', $form)" variant="indigo"
                                                        title="ویرایش فرم">
                                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                        </svg>
                                    </x-ui.action-button>
                                @endif

                                @if($canDelete)
                                    <form method="POST" action="{{ route('user.booking.forms.destroy', $form) }}"
                                          class="inline-flex">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.delete-button size="sm"/>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="md:hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
                <x-ui.pagination :paginator="$forms" item-label="فرم"/>
            </div>
        @else
            <x-ui.empty-state
                title="هیچ فرمی ثبت نشده است"
                description="برای دریافت اطلاعات اختصاصی از مشتریان هنگام ثبت نوبت، اولین فرم خود را ایجاد کنید."
                :action-label="$canCreate ? 'ایجاد فرم جدید' : null"
                :action-url="$canCreate ? route('user.booking.forms.create') : null"
            />
        @endif

    </div>
@endsection
