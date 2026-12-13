@php use Morilog\Jalali\Jalalian; @endphp
@extends('layouts.user')

@section('title', 'قراردادهای صادر شده')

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
    $activeFiltersCount = count(array_filter(request()->only(['search', 'status']), fn ($v) => $v !== null && $v !== ''));

    $quickAccessItems = [
        [
            'label' => 'قراردادهای صادر شده',
            'description' => 'مشاهده، چاپ و پیگیری قراردادها',
            'href' => route('user.contracts.index'),
            'variant' => 'indigo',
            'active' => true,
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
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8"
         x-data="{
            issueSubOpen: false,
            issueSubSaving: false,
            issueSubErrors: {},
            issueSubForm: { template_id: '', entity_id: '', initial_status: 'active' },
            openIssueSub() {
                this.issueSubErrors = {};
                this.issueSubForm = { template_id: '', entity_id: '', initial_status: 'active' };
                this.issueSubOpen = true;
            },
            submitIssueSub(event) {
                if (! this.issueSubForm.template_id || ! this.issueSubForm.entity_id) {
                    this.issueSubErrors = {
                        template_id: this.issueSubForm.template_id ? null : 'انتخاب قالب الزامی است.',
                        entity_id: this.issueSubForm.entity_id ? null : 'انتخاب زیرمجموعه الزامی است.',
                    };
                    return;
                }
                this.issueSubErrors = {};
                this.issueSubSaving = true;
                event.target.submit();
            }
         }">
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            قراردادهای صادر شده
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-ui.filter-trigger target="contracts-filter" :active-count="$activeFiltersCount"/>
                    <x-ui.quick-access label="دسترسی سریع" :items="$quickAccessItems"/>

                    {{-- Reseller-only: issue a contract for one of your own sub-accounts --}}
                    @if(($canIssueSubAccountContracts ?? false) && ($subAccountTemplates ?? collect())->isNotEmpty())
                        <button type="button"
                                @click="openIssueSub()"
                                class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                      d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">قرارداد زیرمجموعه</span>
                            <span class="sm:hidden">زیرمجموعه</span>
                        </button>
                    @endif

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
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <x-ui.kpi-card label="کل قراردادها" :value="$toFa($totalContracts)" variant="indigo">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="امضا شده" :value="$toFa($signedCount)" variant="emerald">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="در انتظار امضا" :value="$toFa($pendingCount)" variant="amber">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>

            <x-ui.kpi-card label="پیش‌نویس" :value="$toFa($draftCount)" variant="default">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                    </svg>
                </x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Filter Bar (Desktop inline + Mobile bottom-sheet) --}}
        <form method="GET" action="{{ route('user.contracts.index') }}">
            <x-ui.filter-bar id="contracts-filter" title="فیلتر و جستجوی قراردادها"
                             grid-class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-center">
                <div class="relative lg:col-span-5">
                    <div class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="جستجو بر اساس شماره قرارداد یا عنوان..."
                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/50 ps-10 pe-3.5 py-2.5 text-xs text-gray-900 dark:text-white placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all outline-hidden"
                    >
                </div>

                <div class="lg:col-span-4">
                    <x-ui.searchable-select
                        name="status"
                        :options="$statusOptions"
                        :value="request('status', '')"
                        placeholder="همه وضعیت‌ها"
                    />
                </div>

                <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-2">
                    <button type="submit"
                            class="flex-1 h-10 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                        <span>اعمال فیلتر</span>
                    </button>
                    @if($activeFiltersCount > 0)
                        <a href="{{ route('user.contracts.index') }}"
                           class="h-10 inline-flex items-center justify-center px-3.5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors whitespace-nowrap">
                            پاک کردن
                        </a>
                    @endif
                </div>
            </x-ui.filter-bar>
        </form>

        {{-- Contracts List --}}
        <div
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs overflow-hidden">
            @if($contracts->isEmpty())
                <div class="p-6 sm:p-10">
                    <x-ui.empty-state
                        title="هیچ قراردادی یافت نشد"
                        description="هنوز قراردادی با این مشخصات صادر نشده است. می‌توانید قالب‌ها و قوانین تولید خودکار را بررسی کنید."
                        action-label="مشاهده قالب‌ها"
                        :action-url="route('user.contracts.templates.index')"
                    />
                </div>
            @else
                {{-- Desktop Table --}}
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-right border-collapse">
                        <thead>
                        <tr class="bg-gray-50/80 dark:bg-gray-900/40 border-b border-gray-100 dark:border-gray-700/60 text-gray-500 dark:text-gray-400 text-xs font-bold">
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
                                    'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
                                    'active' => ['label' => 'فعال', 'variant' => 'indigo'],
                                    'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
                                    'cancelled' => ['label' => 'لغو شده', 'variant' => 'rose'],
                                    default => ['label' => 'پیش‌نویس', 'variant' => 'slate'],
                                };
                                $createdAtFa = $contract->created_at ? $toFa(Jalalian::fromDateTime($contract->created_at)->format('Y/m/d H:i')) : '—';
                                $rawEntity = strtolower(class_basename($contract->contractable_type ?? $contract->entity_type ?? ''));
                                $entityTypeLabel = match($rawEntity) {
                                    'treatmentplan', 'treatment_plan' => 'طرح درمان',
                                    'technician', 'fieldservicetechnician', 'field_service_technician', 'technician_onboarding' => 'تکنسین خدمات میدانی',
                                    'client' => 'مراجع / مشتری',
                                    'user' => 'کاربر سیستم',
                                    'appointment' => 'نوبت',
                                    'order' => 'سفارش',
                                    'invoice' => 'فاکتور',
                                    'project' => 'پروژه',
                                    'lead' => 'سرنخ فروش',
                                    '' => '—',
                                    default => 'موجودیت سیستمی',
                                };
                                $entityIdVal = $contract->contractable_id ?? $contract->entity_id ?? '';
                            @endphp
                            <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-900/30 transition-colors">
                                <td class="px-5 py-4 font-bold text-gray-900 dark:text-gray-100 tabular-nums">
                                    {{ $toFa($contract->contract_number) }}
                                </td>
                                <td class="px-5 py-4 text-gray-700 dark:text-gray-300">
                                    {{ $contract->template->name ?? '—' }}
                                </td>
                                <td class="px-5 py-4">
                                        <span class="text-xs text-gray-600 dark:text-gray-400">
                                            {{ $entityTypeLabel ?: '—' }} @if($entityIdVal !== '')
                                                #{{ $toFa($entityIdVal) }}
                                            @endif
                                        </span>
                                </td>
                                <td class="px-5 py-4">
                                    <x-ui.badge :variant="$statusConfig['variant']" :dot="true">
                                        {{ $statusConfig['label'] }}
                                    </x-ui.badge>
                                </td>
                                <td class="px-5 py-4 text-xs text-gray-500 dark:text-gray-400 tabular-nums">
                                    {{ $createdAtFa }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <x-ui.action-button :href="route('user.contracts.show', $contract->id)"
                                                            variant="indigo" size="sm" title="مشاهده">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        </x-ui.action-button>

                                        <x-ui.action-button :href="route('user.contracts.print', $contract->id)"
                                                            target="_blank" variant="neutral" size="sm" title="چاپ">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                            </svg>
                                        </x-ui.action-button>

                                        <x-ui.action-button :href="route('user.contracts.pdf', $contract->id)"
                                                            target="_blank" variant="rose" size="sm" title="دانلود PDF">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                            </svg>
                                        </x-ui.action-button>

                                        <form action="{{ route('user.contracts.destroy', $contract->id) }}"
                                              method="POST" class="inline-flex">
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.delete-button size="sm"/>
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
                    @foreach($contracts as $contract)
                        @php
                            $statusConfig = match($contract->status) {
                                'signed' => ['label' => 'امضا شده', 'variant' => 'emerald'],
                                'active' => ['label' => 'فعال', 'variant' => 'indigo'],
                                'pending_signature' => ['label' => 'در انتظار امضا', 'variant' => 'amber'],
                                'cancelled' => ['label' => 'لغو شده', 'variant' => 'rose'],
                                default => ['label' => 'پیش‌نویس', 'variant' => 'slate'],
                            };
                            $createdAtFa = $contract->created_at ? $toFa(Jalalian::fromDateTime($contract->created_at)->format('Y/m/d H:i')) : '—';
                            $rawEntity = strtolower(class_basename($contract->contractable_type ?? $contract->entity_type ?? ''));
                            $entityTypeLabel = match($rawEntity) {
                                'treatmentplan', 'treatment_plan' => 'طرح درمان',
                                'technician', 'fieldservicetechnician', 'field_service_technician', 'technician_onboarding' => 'تکنسین خدمات میدانی',
                                'client' => 'مراجع / مشتری',
                                'user' => 'کاربر سیستم',
                                'appointment' => 'نوبت',
                                'order' => 'سفارش',
                                'invoice' => 'فاکتور',
                                'project' => 'پروژه',
                                'lead' => 'سرنخ فروش',
                                '' => '—',
                                default => 'موجودیت سیستمی',
                            };
                            $entityIdVal = $contract->contractable_id ?? $contract->entity_id ?? '';
                        @endphp
                        <div class="p-4 space-y-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="text-sm font-black text-gray-900 dark:text-white tabular-nums truncate">
                                        {{ $toFa($contract->contract_number) }}
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                        {{ $contract->template->name ?? '—' }}
                                    </p>
                                </div>
                                <x-ui.badge :variant="$statusConfig['variant']" :dot="true">
                                    {{ $statusConfig['label'] }}
                                </x-ui.badge>
                            </div>

                            <div
                                class="flex items-center justify-between gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                                <span>{{ $entityTypeLabel ?: '—' }} @if($entityIdVal !== '')
                                        #{{ $toFa($entityIdVal) }}
                                    @endif</span>
                                <span class="tabular-nums">{{ $createdAtFa }}</span>
                            </div>

                            <div
                                class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                <x-ui.action-button :href="route('user.contracts.show', $contract->id)" variant="indigo"
                                                    size="sm" label="مشاهده">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                    </svg>
                                </x-ui.action-button>
                                <x-ui.action-button :href="route('user.contracts.print', $contract->id)" target="_blank"
                                                    variant="neutral" size="sm" title="چاپ">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                    </svg>
                                </x-ui.action-button>
                                <x-ui.action-button :href="route('user.contracts.pdf', $contract->id)" target="_blank"
                                                    variant="rose" size="sm" title="دانلود PDF">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                    </svg>
                                </x-ui.action-button>
                                <form action="{{ route('user.contracts.destroy', $contract->id) }}" method="POST"
                                      class="inline-flex">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.delete-button size="sm"/>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>

                <x-ui.pagination :paginator="$contracts" item-label="قرارداد ثبت‌شده"/>
            @endif
        </div>

        {{-- Issue a contract for one of the reseller's own sub-accounts --}}
        @if(($canIssueSubAccountContracts ?? false) && ($subAccountTemplates ?? collect())->isNotEmpty())
            <x-ui.modal show="issueSubOpen" close="issueSubOpen = false" max-width="max-w-lg">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                            صدور قرارداد برای زیرمجموعه
                        </h3>
                        <p class="mt-1 text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                            فقط زیرمجموعه‌های همین نمایندگی قابل انتخاب هستند. قرارداد جدا از کاربران سیستم و طرح درمان صادر می‌شود.
                        </p>
                    </div>
                    <button type="button" @click="issueSubOpen = false"
                            class="shrink-0 p-1.5 rounded-lg text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form action="{{ route('user.contracts.generate_manual') }}" method="POST"
                      class="space-y-4" @submit.prevent="submitIssueSub($event)">
                    @csrf
                    <input type="hidden" name="entity_type" value="sub_account">

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">قالب قرارداد</label>
                        <x-ui.searchable-select
                            name="sub_template"
                            :options="$subAccountTemplates->map(fn ($t) => ['value' => (string) $t->id, 'label' => (string) $t->name])->values()->all()"
                            placeholder="قالب قرارداد زیرمجموعه را انتخاب کنید"
                            search-placeholder="جستجوی قالب..."
                            size="lg"
                            x-on:sub_template-changed="issueSubForm.template_id = $event.detail"
                        />
                        <input type="hidden" name="template_id" :value="issueSubForm.template_id">
                        <p class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold"
                           x-show="issueSubErrors.template_id" x-text="issueSubErrors.template_id" x-cloak></p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">زیرمجموعه</label>
                        <x-ui.searchable-select
                            name="sub_account"
                            :options="[]"
                            :search-url="route('user.contracts.sub_accounts.search')"
                            placeholder="زیرمجموعه را انتخاب کنید"
                            search-placeholder="حداقل ۲ حرف از نام، ایمیل یا موبایل..."
                            size="lg"
                            x-on:sub_account-changed="issueSubForm.entity_id = $event.detail"
                        />
                        <input type="hidden" name="entity_id" :value="issueSubForm.entity_id">
                        <p class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold"
                           x-show="issueSubErrors.entity_id" x-text="issueSubErrors.entity_id" x-cloak></p>
                    </div>

                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">وضعیت اولیه</label>
                        <x-ui.searchable-select
                            name="initial_status"
                            :options="[
                                ['value' => 'active', 'label' => 'فعال (قابل امضا توسط زیرمجموعه)'],
                                ['value' => 'draft', 'label' => 'پیش‌نویس'],
                            ]"
                            placeholder="وضعیت اولیه قرارداد"
                            :searchable="false"
                            size="lg"
                            x-on:initial_status-changed="issueSubForm.initial_status = $event.detail"
                        />
                        <input type="hidden" name="initial_status" :value="issueSubForm.initial_status">
                    </div>

                    <div class="flex items-center gap-2 pt-1">
                        <button type="submit"
                                :disabled="issueSubSaving"
                                class="flex-1 h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-bold transition-colors cursor-pointer">
                            <svg x-show="issueSubSaving" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="issueSubSaving ? 'در حال صدور...' : 'صدور قرارداد'">صدور قرارداد</span>
                        </button>
                        <button type="button" @click="issueSubOpen = false"
                                class="h-11 px-4 rounded-xl bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-bold transition-colors cursor-pointer">
                            انصراف
                        </button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    </div>
@endsection
