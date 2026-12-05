@extends('layouts.user')
@php
    $fixedProviderPayload = (isset($fixedProvider) && $fixedProvider)
    ? ['id' => $fixedProvider->id, 'name' => $fixedProvider->name]
    : null;
    $clientLabel = config('clients.labels.singular', 'مشتری');

    $settingStatuses = $settings->appointment_statuses ?? [];
    if (empty($settingStatuses) || !is_array($settingStatuses)) {
        $settingStatuses = \Modules\Booking\Entities\BookingSetting::defaultAppointmentStatuses();
    }
    $statusOptions = [];
    foreach ($settingStatuses as $st) {
        if (!empty($st['step_booking_enabled']) && !empty($st['id'])) {
            $statusOptions[$st['id']] = $st['name'] ?? $st['id'];
        }
    }
    if (empty($statusOptions)) {
        $statusOptions = [
            \Modules\Booking\Entities\Appointment::STATUS_DRAFT => 'پیش‌نویس',
            \Modules\Booking\Entities\Appointment::STATUS_PENDING => 'در انتظار تایید',
            \Modules\Booking\Entities\Appointment::STATUS_PENDING_PAYMENT => 'در انتظار پرداخت',
            \Modules\Booking\Entities\Appointment::STATUS_CONFIRMED => 'تایید شده',
            \Modules\Booking\Entities\Appointment::STATUS_IN_PROGRESS => 'در حال انجام',
        ];
    }

    $currencyMap = ['IRR' => 'ریال', 'IRT' => 'تومان', 'rial' => 'ریال', 'toman' => 'تومان'];
    $currencyUnit = $settings->currency_unit ?? 'IRT';
    $currencyLabel = $currencyMap[$currencyUnit] ?? ($currencyUnit === 'IRR' ? 'ریال' : 'تومان');
@endphp

@section('title', 'ثبت نوبت جدید')

@section('content')
    <style>
        .tooth-path {
            cursor: pointer;
            transition: fill .14s ease, stroke .14s ease;
            stroke-width: 1.5px;
            vector-effect: non-scaling-stroke;
        }
        .tooth-selected {
            fill: #3b82f6 !important;
            stroke: #2563eb !important;
            stroke-width: 2.5px !important;
        }
        .dark .tooth-selected {
            fill: #1d4ed8 !important;
            stroke: #3b82f6 !important;
        }
        .tooth-unselected {
            fill: #ffffff !important;
            stroke: #cbd5e1;
        }
        .dark .tooth-unselected {
            fill: #334155 !important;
            stroke: #475569;
        }
        .tooth-unselected:hover {
            fill: #f8fafc !important;
            stroke: #3b82f6;
        }
        .dark .tooth-unselected:hover {
            fill: #1e293b !important;
            stroke: #60a5fa;
        }
    </style>
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-28 md:pb-8" dir="rtl"
         data-fixed-provider='@json($fixedProviderPayload)'
         data-preselected-client='@json($preselectedClient ?? null)'
         x-data="operatorWizard({ fixedProvider: null, preselectedClient: null })" x-init="
    const raw = $el.dataset.fixedProvider;
    try { fixedProvider = raw ? JSON.parse(raw) : null } catch(e) { fixedProvider = null }
    const rawClient = $el.dataset.preselectedClient;
    try { preselectedClient = rawClient ? JSON.parse(rawClient) : null } catch(e) { preselectedClient = null }
    init();
  ">

        {{-- هدر استاندارد admin-pro و استپر --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs space-y-4">

            <div class="flex flex-row items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                            ثبت نوبت جدید
                        </h1>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-1 truncate">
                            جریان مرحله‌ای اپراتوری برای انتخاب {{ $clientLabel }}، {{ config('booking.labels.service', 'سرویس') }}، {{ config('booking.labels.provider') }} و زمان‌بندی دقیق
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                    <a href="{{ route('user.booking.schedule.index') }}"
                       title="برنامه زمانی"
                       aria-label="برنامه زمانی"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="hidden sm:inline">برنامه زمانی</span>
                    </a>

                    <a href="{{ route('user.booking.appointments.index') }}"
                       title="بازگشت به لیست"
                       aria-label="بازگشت به لیست"
                       class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 text-xs font-bold shadow-2xs transition-colors whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="hidden sm:inline">بازگشت</span>
                    </a>
                </div>
            </div>

            {{-- استپر استاندارد --}}
            <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60">
                <x-ui.stepper
                    :dynamic="true"
                    steps-expr="stepLabels"
                    model="step"
                    max-unlocked-expr="step"
                />
            </div>
        </header>

        @if(session('success'))
            <x-ui.alert variant="success" title="عملیات موفقیت‌آمیز" :dismissible="true">{{ session('success') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="danger" title="خطا در ثبت نوبت" :dismissible="true">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        @includeIf('partials.jalali-date-picker')

        {{-- Main Wizard Container (Changed from FORM to DIV to avoid nesting issues with client widget) --}}
        <div class="space-y-5">

            {{-- The Actual Form for Submission (Hidden) --}}
            <form method="POST" action="{{ route('user.booking.appointments.store') }}" x-ref="realForm" class="hidden">
                @csrf
                <input type="hidden" name="service_id" x-model="serviceId">
                <input type="hidden" name="provider_user_id" x-model="providerId">
                <input type="hidden" name="client_id" x-model="clientId">
                <input type="hidden" name="waitlist_id" x-model="waitlistId">
                <input type="hidden" name="start_at_utc" x-ref="startUtcInput">
                <input type="hidden" name="end_at_utc" x-ref="endUtcInput">
                <input type="hidden" name="date_local" x-model="dateLocal">
                <input type="hidden" name="start_time_local" x-model="manualStartTime">
                <input type="hidden" name="end_time_local" x-model="manualEndTime">
                <input type="hidden" name="appointment_form_response_json" x-ref="formJsonInput">
                <input type="hidden" name="notes" x-model="notes">
                <input type="hidden" name="status" x-model="status">
            </form>

            {{-- STEP 1: Client --}}
            <div x-show="step===1" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2.5 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">انتخاب {{ $clientLabel }}</h2>
                            <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ $clientLabel }} را از لیست بازشونده جستجو یا ثبت جدید کنید</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <div x-show="isQueueEnabled" x-cloak class="inline-flex items-center p-0.5 bg-gray-100 dark:bg-gray-900/60 rounded-xl border border-gray-200/80 dark:border-gray-700 text-xs font-bold">
                            <button type="button"
                                    @click="clientTab = 'search'"
                                    class="px-3 py-1.5 rounded-lg transition-colors cursor-pointer"
                                    :class="clientTab === 'search' ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-2xs' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'">
                                جستجو
                            </button>
                            <button type="button"
                                    @click="clientTab = 'waitlist'"
                                    class="px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1.5 cursor-pointer"
                                    :class="clientTab === 'waitlist' ? 'bg-white dark:bg-gray-700 text-amber-600 dark:text-amber-400 shadow-2xs' : 'text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200'">
                                <span>صف انتظار</span>
                                <span x-show="waitlist.length > 0" class="px-1.5 py-0.5 rounded-md text-[10px] font-black tabular-nums"
                                      :class="clientTab === 'waitlist' ? 'bg-amber-500 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300'"
                                      x-text="waitlist.length"></span>
                            </button>
                        </div>

                        <button type="button"
                                @click="showQuickClientModal = true"
                                class="h-9 inline-flex items-center gap-1.5 px-3 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 dark:hover:bg-indigo-900/50 text-xs font-bold transition-colors cursor-pointer whitespace-nowrap">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>{{ $clientLabel }} جدید</span>
                        </button>
                    </div>
                </div>

                {{-- Tab 1: Direct Search Combobox for Client --}}
                <div x-show="!isQueueEnabled || clientTab === 'search'" class="space-y-3">
                    {{-- Selected Client Card --}}
                    <div x-show="clientId" x-cloak class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/60">
                        <div class="flex items-center justify-between gap-3 flex-wrap sm:flex-nowrap">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center font-black text-sm shrink-0">
                                    <span x-text="selectedClientName ? selectedClientName.charAt(0) : ''"></span>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-black text-sm text-gray-900 dark:text-white flex items-center flex-wrap gap-2">
                                        <span x-text="selectedClientName"></span>
                                        <x-ui.badge variant="emerald" :dot="true" size="xs">انتخاب شد</x-ui.badge>
                                        <template x-if="waitlistId && selectedWaitlistObject">
                                            <span class="inline-flex items-center gap-1 text-[10px] px-2 py-0.5 rounded-md font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200/70">
                                                صف انتظار (نفر <span x-text="selectedWaitlistObject.global_queue_rank || selectedWaitlistObject.queue_rank || 1"></span>)
                                                <template x-if="selectedWaitlistObject.duration_minutes">
                                                    <span class="tabular-nums" x-text="`· ${selectedWaitlistObject.duration_minutes} دقیقه`"></span>
                                                </template>
                                            </span>
                                        </template>
                                    </div>
                                    <div class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">
                                        <span x-show="selectedClientPhone" x-text="selectedClientPhone"></span>
                                        <span x-show="selectedClientEmail" x-text="selectedClientEmail"></span>
                                    </div>
                                </div>
                            </div>
                            <button type="button"
                                    class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0"
                                    @click="clearSelectedClient(); $nextTick(() => $refs.clientSearchInput && $refs.clientSearchInput.focus())">
                                تغییر {{ $clientLabel }}
                            </button>
                        </div>
                    </div>

                    {{-- Direct Search Input + Dropdown List --}}
                    <div x-show="!clientId" class="relative" @click.outside="clientDropdownOpen = false">
                        <div class="relative">
                            <input type="text"
                                   x-ref="clientSearchInput"
                                   autocomplete="off"
                                   class="w-full h-11 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl pr-10 pl-10 text-xs sm:text-sm dark:text-gray-100 placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-colors font-medium"
                                   placeholder="جستجو بر اساس نام، موبایل، کد ملی یا شماره پرونده {{ $clientLabel }}..."
                                   x-model="clientSearch"
                                   @focus="clientDropdownOpen = true"
                                   @click="clientDropdownOpen = true"
                                   @input="if (clientSearch.trim().length < 2) { if (_clientsAbort) _clientsAbort.abort(); clients = []; clientLoading = false; }"
                                   @input.debounce.300ms="clientDropdownOpen = true; fetchClients()">
                            <svg class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <div class="absolute left-3 top-1/2 -translate-y-1/2 flex items-center gap-1">
                                <svg x-show="clientLoading" x-cloak class="animate-spin h-4 w-4 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <button type="button"
                                        x-show="clientSearch && !clientLoading"
                                        x-cloak
                                        @click="clientSearch = ''; clients = []; $refs.clientSearchInput && $refs.clientSearchInput.focus()"
                                        class="p-1 rounded-md text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer"
                                        title="پاک کردن">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>

                        {{-- Dropdown Results Panel --}}
                        <div x-show="clientDropdownOpen"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 translate-y-1"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="absolute right-0 top-full z-50 mt-1.5 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                            <div class="max-h-64 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-700/40 py-1">
                                <template x-if="clientSearch.trim().length < 2">
                                    <div class="px-4 py-4 text-center text-xs font-medium text-gray-400 dark:text-gray-500">
                                        برای جستجو حداقل ۲ کاراکتر تایپ کنید...
                                    </div>
                                </template>

                                <template x-if="clientSearch.trim().length >= 2 && clientLoading">
                                    <div class="px-4 py-4 text-center text-xs text-gray-500 dark:text-gray-400 font-bold">
                                        در حال جستجو...
                                    </div>
                                </template>

                                <template x-for="c in clients" :key="c.id">
                                    <button type="button"
                                            class="w-full text-right px-3.5 py-2.5 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2.5 transition-colors cursor-pointer"
                                            @click="selectClient(c); clientDropdownOpen = false">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <span class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 flex items-center justify-center font-bold text-xs shrink-0"
                                                  x-text="c.full_name ? c.full_name.trim().charAt(0) : '•'"></span>
                                            <div class="min-w-0">
                                                <div class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white truncate" x-text="c.full_name"></div>
                                                <div class="flex flex-wrap gap-x-2.5 text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums truncate">
                                                    <span x-show="c.phone" dir="ltr" x-text="c.phone"></span>
                                                    <span x-show="c.national_code" x-text="`کد ملی: ${c.national_code}`"></span>
                                                    <span x-show="c.case_number" x-text="`پرونده: ${c.case_number}`"></span>
                                                </div>
                                            </div>
                                        </div>
                                        <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 shrink-0">انتخاب</span>
                                    </button>
                                </template>

                                <template x-if="clientSearch.trim().length >= 2 && !clientLoading && clients.length === 0">
                                    <div class="px-4 py-4 text-center text-xs font-bold text-gray-400 dark:text-gray-500">
                                        {{ $clientLabel }}ی با این مشخصات یافت نشد.
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tab 2: Select from Waitlist Queue (Shown if Queue is enabled) --}}
                <template x-if="isQueueEnabled">
                    <div x-show="clientTab === 'waitlist'" class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-gray-600 dark:text-gray-300">لیست انتظار فعال (اولویت‌بندی خودکار)</span>
                            <button type="button" @click="fetchWaitlist()" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer" title="به‌روزرسانی صف">
                                <svg class="w-4 h-4" :class="waitlistLoading ? 'animate-spin' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            </button>
                        </div>

                        <template x-if="waitlistLoading">
                            <div class="flex items-center justify-center py-6 text-gray-500 dark:text-gray-400 text-xs font-bold gap-2">
                                <svg class="animate-spin h-4 w-4 text-amber-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>در حال بارگذاری صف انتظار...</span>
                            </div>
                        </template>

                        <template x-if="!waitlistLoading && waitlist.length > 0">
                            <div class="space-y-2 max-h-72 overflow-y-auto">
                                <template x-for="item in waitlist" :key="item.id">
                                    <div @click="selectWaitlistEntry(item); clientTab = 'search'"
                                         class="p-2.5 rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-amber-400 dark:hover:border-amber-500 transition-colors cursor-pointer space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold text-[11px]"
                                                      :class="(item.global_queue_rank || item.queue_rank) === 1 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' : 'bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300'">
                                                    نفر <span x-text="item.global_queue_rank || item.queue_rank"></span>
                                                </span>
                                                <span class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white" x-text="item.client_name"></span>
                                                <span x-show="item.client_phone" class="text-[11px] text-gray-500 dark:text-gray-400 tabular-nums" dir="ltr" x-text="item.client_phone"></span>
                                            </div>
                                            <span class="text-[11px] font-bold px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-900/40 text-amber-700 dark:text-amber-300">
                                                تخصیص
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-3 text-[11px] text-gray-500 dark:text-gray-400 flex-wrap">
                                            <span x-text="`{{ config('booking.labels.service', 'سرویس') }}: ${item.service_name || 'عمومی'}`"></span>
                                            <span x-show="item.provider_name" x-text="`• {{ config('booking.labels.provider') }}: ${item.provider_name}`"></span>
                                            <span x-show="item.preferred_date" x-text="`• تاریخ: ${item.preferred_date}`"></span>
                                            <span x-show="item.duration_minutes" x-text="`• مدت: ${item.duration_minutes} دقیقه`"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="!waitlistLoading && waitlist.length === 0">
                            <div class="p-6 bg-gray-50/50 dark:bg-gray-900/30 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl text-center space-y-1">
                                <div class="text-xs font-bold text-gray-700 dark:text-gray-300">صف انتظار خالی است</div>
                                <div class="text-[11px] text-gray-400">مراجعی در صف انتظار فعال ثبت نشده است.</div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            {{-- STEP 2 (Provider when PROVIDER_FIRST) --}}
            <div x-show="step===2 && flow==='PROVIDER_FIRST'" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-5 space-y-4">
                <template x-if="!fixedProvider">
                    <div class="space-y-4">
                        <div class="pb-3 border-b border-gray-100 dark:border-gray-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </span>
                                <div>
                                    <h2 class="font-black text-sm sm:text-base text-gray-900 dark:text-white">انتخاب {{ config('booking.labels.provider') }}</h2>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ config('booking.labels.provider') }} مورد نظر را انتخاب کنید</p>
                                </div>
                            </div>

                            <div class="relative w-full sm:w-64">
                                <input type="text"
                                       class="w-full h-10 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl pr-9 pl-3 text-xs sm:text-sm dark:text-gray-100 placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all font-medium"
                                       placeholder="جستجوی {{ config('booking.labels.provider') }}..."
                                       x-model="providerSearch"
                                       @input.debounce.300ms="fetchProviders()">
                                <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                        </div>

                        <template x-if="providerLoading">
                            <div class="flex items-center justify-center py-6 gap-2 text-gray-500 dark:text-gray-400 text-xs font-bold">
                                <svg class="animate-spin h-4 w-4 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>در حال دریافت {{ config('booking.labels.providers') }}...</span>
                            </div>
                        </template>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5" x-show="!providerLoading">
                            <template x-for="p in providers" :key="p.id">
                                <button type="button"
                                        class="group text-right border rounded-xl p-3 transition-all cursor-pointer flex items-center justify-between gap-2.5"
                                        :class="String(providerId)===String(p.id)
                                            ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/40 text-indigo-950 dark:text-indigo-100 ring-1 ring-indigo-500/30'
                                            : 'border-gray-200/80 dark:border-gray-700/70 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 hover:border-indigo-300 dark:hover:border-indigo-600 hover:bg-gray-50/60 dark:hover:bg-gray-700/40'"
                                        @click="selectProvider(p, true)">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 transition-colors"
                                             :class="String(providerId)===String(p.id)
                                                 ? 'bg-indigo-600 text-white'
                                                 : 'bg-gray-100 dark:bg-gray-700 text-gray-500 dark:text-gray-400 group-hover:bg-indigo-50 dark:group-hover:bg-indigo-900/40'">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path x-show="String(providerId)===String(p.id)" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                                                <path x-show="String(providerId)!==String(p.id)" stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs sm:text-sm truncate flex items-center gap-1.5">
                                                <span x-text="p.name"></span>
                                                <span x-show="providers && providers.length === 1" class="text-[10px] px-1.5 py-0.5 rounded bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-bold">خودکار</span>
                                            </div>
                                            <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5" x-show="p.subtitle" x-text="p.subtitle"></div>
                                        </div>
                                    </div>
                                </button>
                            </template>
                        </div>

                        <template x-if="!providerLoading && (!providers || providers.length===0)">
                            <div class="bg-amber-50/70 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 text-center text-xs font-bold text-amber-800 dark:text-amber-200">
                                موردی یافت نشد
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="fixedProvider">
                    <div class="space-y-3">
                        <div class="p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50/50 dark:bg-indigo-950/30 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </span>
                                <div>
                                    <div class="font-bold text-sm text-gray-900 dark:text-white" x-text="fixedProvider.name"></div>
                                    <div class="text-xs text-indigo-600 dark:text-indigo-400 mt-0.5">{{ config('booking.labels.provider') }} به صورت خودکار انتخاب شده است</div>
                                </div>
                            </div>
                            <x-ui.badge variant="indigo" size="xs">انتخاب خودکار</x-ui.badge>
                        </div>
                    </div>
                </template>
            </div>

            {{-- SERVICE PICKER (Shared for SERVICE_FIRST step 2 & PROVIDER_FIRST step 3 - matches Client combobox) --}}
            <div x-show="(step===2 && flow==='SERVICE_FIRST') || (step===3 && flow==='PROVIDER_FIRST')" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2.5 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">انتخاب {{ config('booking.labels.service', 'سرویس') }}</h2>
                            <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-0.5">{{ config('booking.labels.service', 'سرویس') }} را جستجو کرده یا از دسته‌بندی‌ها انتخاب کنید</p>
                        </div>
                    </div>
                </div>

                {{-- Category Filter Pills (Optional quick narrow-down) --}}
                <div x-show="!serviceId && categories && categories.length > 0" class="flex items-center gap-1.5 overflow-x-auto pb-1 scrollbar-thin">
                    <button type="button"
                            class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors shrink-0 cursor-pointer"
                            :class="!categoryId
                                ? 'bg-indigo-600 text-white shadow-2xs'
                                : 'bg-gray-100 dark:bg-gray-700/60 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'"
                            @click="selectCategoryFilter('')">
                        همه دسته‌ها
                    </button>

                    <template x-for="c in categories" :key="c.id">
                        <button type="button"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors shrink-0 cursor-pointer"
                                :class="String(categoryId) === String(c.id)
                                    ? 'bg-indigo-600 text-white shadow-2xs'
                                    : 'bg-gray-100 dark:bg-gray-700/60 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'"
                                @click="selectCategoryFilter(c.id)"
                                x-text="c.name">
                        </button>
                    </template>
                </div>

                {{-- Selected Service Card --}}
                <div x-show="serviceId && selectedService" x-cloak class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/60">
                    <div class="flex items-center justify-between gap-3 flex-wrap sm:flex-nowrap">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center font-black text-sm shrink-0">
                                <span x-text="selectedService?.name ? selectedService.name.trim().charAt(0) : 'س'"></span>
                            </div>
                            <div class="min-w-0">
                                <div class="font-black text-sm text-gray-900 dark:text-white flex items-center flex-wrap gap-2">
                                    <span x-text="selectedService?.name"></span>
                                    <x-ui.badge variant="emerald" :dot="true" size="xs">انتخاب شد</x-ui.badge>
                                </div>
                                <div class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">
                                    <span x-show="selectedService?.category_name" x-text="selectedService?.category_name"></span>
                                    <span x-show="selectedService && selectedService.base_price !== null && selectedService.base_price !== undefined"
                                          class="font-bold text-indigo-600 dark:text-indigo-400"
                                          x-text="formatServicePrice(selectedService?.base_price)"></span>
                                </div>
                            </div>
                        </div>
                        <button type="button"
                                class="px-3 py-1.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0"
                                @click="clearSelectedService(); $nextTick(() => $refs.serviceSearchInput && $refs.serviceSearchInput.focus())">
                            تغییر {{ config('booking.labels.service', 'سرویس') }}
                        </button>
                    </div>
                </div>

                {{-- Direct Search Input + Dropdown Panel (Matches Client Combobox) --}}
                <div x-show="!serviceId || !selectedService" class="relative" @click.outside="serviceDropdownOpen = false">
                    <div class="relative">
                        <input type="text"
                               x-ref="serviceSearchInput"
                               autocomplete="off"
                               class="w-full h-11 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl pr-10 pl-10 text-xs sm:text-sm dark:text-gray-100 placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-colors font-medium"
                               placeholder="جستجو بر اساس نام {{ config('booking.labels.service', 'سرویس') }}..."
                               x-model="serviceSearch"
                               @focus="serviceDropdownOpen = true"
                               @click="serviceDropdownOpen = true"
                               @input="if (serviceSearch.trim().length < 2 && !categoryId) { if (_servicesAbort) _servicesAbort.abort(); services = []; serviceLoading = false; }"
                               @input.debounce.300ms="serviceDropdownOpen = true; onServiceSearchInput()">
                        <svg class="absolute right-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        <div class="absolute left-3 top-1/2 -translate-y-1/2 flex items-center gap-1">
                            <svg x-show="serviceLoading" x-cloak class="animate-spin h-4 w-4 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <button type="button"
                                    x-show="serviceSearch && !serviceLoading"
                                    x-cloak
                                    @click="serviceSearch = ''; if (!categoryId) { services = []; } else { onServiceSearchInput(); } $refs.serviceSearchInput && $refs.serviceSearchInput.focus()"
                                    class="p-1 rounded-md text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer"
                                    title="پاک کردن">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    {{-- Dropdown Results Panel --}}
                    <div x-show="serviceDropdownOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 translate-y-1"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         class="absolute right-0 top-full z-50 mt-1.5 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                        <div class="max-h-64 overflow-y-auto divide-y divide-gray-50 dark:divide-gray-700/40 py-1">
                            <template x-if="serviceSearch.trim().length < 2 && !categoryId">
                                <div class="px-4 py-4 text-center text-xs font-medium text-gray-400 dark:text-gray-500">
                                    برای جستجو حداقل ۲ کاراکتر تایپ کنید یا یک دسته‌بندی انتخاب نمایید...
                                </div>
                            </template>

                            <template x-if="(serviceSearch.trim().length >= 2 || categoryId) && serviceLoading">
                                <div class="px-4 py-4 text-center text-xs text-gray-500 dark:text-gray-400 font-bold">
                                    در حال جستجو...
                                </div>
                            </template>

                            <template x-for="s in services" :key="s.id">
                                <button type="button"
                                        class="w-full text-right px-3.5 py-2.5 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2.5 transition-colors cursor-pointer"
                                        @click="selectService(s, false); serviceDropdownOpen = false">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 flex items-center justify-center font-bold text-xs shrink-0"
                                              x-text="s.name ? s.name.trim().charAt(0) : 'س'"></span>
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs sm:text-sm text-gray-900 dark:text-white truncate" x-text="s.name"></div>
                                            <div class="flex flex-wrap gap-x-2.5 text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums truncate">
                                                <span x-show="s.category_name" x-text="s.category_name"></span>
                                                <span x-show="s.base_price !== null && s.base_price !== undefined" x-text="formatServicePrice(s.base_price)"></span>
                                                <span x-show="s.appointment_form_id" class="text-indigo-600 dark:text-indigo-400">فرم اختصاصی</span>
                                            </div>
                                        </div>
                                    </div>
                                    <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 shrink-0">انتخاب</span>
                                </button>
                            </template>

                            <template x-if="(serviceSearch.trim().length >= 2 || categoryId) && !serviceLoading && services.length === 0">
                                <div class="px-4 py-4 text-center text-xs font-bold text-gray-400 dark:text-gray-500">
                                    {{ config('booking.labels.service', 'سرویس') }}ی با این مشخصات یافت نشد.
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- STEP 3 (Provider when SERVICE_FIRST) --}}
            <div x-show="step===3 && flow==='SERVICE_FIRST'" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-5 space-y-4">
                <template x-if="!fixedProvider">
                    <div class="space-y-4">
                        <div class="pb-3 border-b border-gray-100 dark:border-gray-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                                    <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </span>
                                <div>
                                    <h2 class="font-black text-sm sm:text-base text-gray-900 dark:text-white">انتخاب {{ config('booking.labels.provider') }}</h2>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">برای {{ config('booking.labels.service', 'سرویس') }} انتخاب‌شده</p>
                                </div>
                            </div>

                            <div class="relative w-full sm:w-64">
                                <input type="text"
                                       class="w-full h-10 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl pr-9 pl-3 text-xs sm:text-sm dark:text-gray-100 placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all font-medium"
                                       placeholder="جستجوی {{ config('booking.labels.provider') }}..."
                                       x-model="providerSearch"
                                       @input.debounce.300ms="fetchProviders()">
                                <svg class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                        </div>

                        <template x-if="providerLoading">
                            <div class="flex items-center justify-center py-6 gap-2 text-gray-500 dark:text-gray-400 text-xs font-bold">
                                <svg class="animate-spin h-4 w-4 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>در حال دریافت {{ config('booking.labels.providers') }}...</span>
                            </div>
                        </template>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5" x-show="!providerLoading">
                            <template x-for="p in providers" :key="p.id">
                                <button type="button"
                                        class="group text-right border rounded-xl p-3 transition-all cursor-pointer flex items-center justify-between gap-2.5"
                                        :class="String(providerId)===String(p.id)
                                            ? 'border-indigo-500 bg-indigo-50/70 dark:bg-indigo-950/40 text-indigo-950 dark:text-indigo-100 ring-1 ring-indigo-500/30'
                                            : 'border-gray-200/80 dark:border-gray-700/70 bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 hover:border-indigo-300 dark:hover:border-indigo-600 hover:bg-gray-50/60 dark:hover:bg-gray-700/40'"
                                        @click="selectProvider(p, true)">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0"
                                             :class="String(providerId)===String(p.id) ? 'bg-indigo-600 text-white' : 'bg-gray-100 dark:bg-gray-700 text-gray-500'">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                                                <path x-show="String(providerId)===String(p.id)" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                                                <path x-show="String(providerId)!==String(p.id)" stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                            </svg>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-bold text-xs sm:text-sm truncate" x-text="p.name"></div>
                                            <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate mt-0.5" x-show="p.subtitle" x-text="p.subtitle"></div>
                                        </div>
                                    </div>
                                </button>
                            </template>
                        </div>

                        <template x-if="!providerLoading && (!providers || providers.length===0)">
                            <div class="bg-amber-50/70 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 text-center text-xs font-bold text-amber-800 dark:text-amber-200">
                                موردی یافت نشد.
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="flow==='SERVICE_FIRST' && fixedProvider">
                    <div class="p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-800 bg-indigo-50/50 dark:bg-indigo-950/30 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-bold text-sm text-gray-900 dark:text-white" x-text="fixedProvider.name"></div>
                            <div class="text-xs text-indigo-600 dark:text-indigo-400 mt-0.5">{{ config('booking.labels.provider') }} به صورت خودکار انتخاب شد و قابل تغییر نیست.</div>
                        </div>
                        <x-ui.badge variant="indigo" size="xs">انتخاب خودکار</x-ui.badge>
                    </div>
                </template>
            </div>

            {{-- STEP 4: Date & Time Merged (Minimal 2-column layout) --}}
            <div x-show="step===4" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-5 space-y-4">
                <div class="pb-3 border-b border-gray-100 dark:border-gray-700/60 flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2.5">
                        <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </span>
                        <div>
                            <h2 class="font-black text-sm sm:text-base text-gray-900 dark:text-white">انتخاب روز و زمان</h2>
                            <p class="text-xs text-gray-500 dark:text-gray-400">روز مورد نظر را از تقویم انتخاب و ساعت را مشخص کنید</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2" x-show="dateLocal" x-cloak>
                        <template x-if="allowManualTimeOverride && !(selectedService && selectedService.custom_schedule_enabled)">
                            <div class="inline-flex items-center p-0.5 bg-gray-100 dark:bg-gray-900/60 rounded-xl border border-gray-200/80 dark:border-gray-700 text-xs font-bold">
                                <button type="button"
                                        @click="if(manualModeActive) { manualModeActive = false; fetchSlots(); }"
                                        class="px-2.5 py-1.5 rounded-lg transition-all cursor-pointer"
                                        :class="!manualModeActive ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-2xs' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200'">
                                    اسلات‌ها
                                </button>
                                <button type="button"
                                        @click="manualModeActive = true"
                                        class="px-2.5 py-1.5 rounded-lg transition-all cursor-pointer"
                                        :class="manualModeActive ? 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-300 shadow-2xs' : 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200'">
                                    تنظیم دستی
                                </button>
                            </div>
                        </template>

                        <button type="button"
                                class="h-8 inline-flex items-center gap-1.5 px-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer"
                                @click="fetchSlots()" x-show="!isCustomScheduleEnabled()">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                            <span>بروزرسانی</span>
                        </button>
                    </div>
                </div>

                {{-- Compact Waitlist & Client Schedule Notices --}}
                <template x-if="selectedWaitlistObject && (selectedWaitlistObject.preferred_date || selectedWaitlistObject.duration_minutes)">
                    <div class="px-3.5 py-2.5 bg-amber-50/70 dark:bg-amber-950/25 border border-amber-200/80 dark:border-amber-800/60 rounded-xl flex items-center justify-between gap-2 flex-wrap text-xs">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-amber-900 dark:text-amber-200">ترجیحات صف انتظار:</span>
                            <span x-show="selectedWaitlistObject.preferred_date" class="px-2 py-0.5 rounded bg-white/80 dark:bg-gray-800 text-amber-700 dark:text-amber-300 font-bold" x-text="'تاریخ: ' + selectedWaitlistObject.preferred_date"></span>
                            <span x-show="selectedWaitlistObject.duration_minutes" class="px-2 py-0.5 rounded bg-white/80 dark:bg-gray-800 text-indigo-700 dark:text-indigo-300 font-bold tabular-nums" x-text="'مدت: ' + selectedWaitlistObject.duration_minutes + ' دقیقه'"></span>
                        </div>
                    </div>
                </template>

                <template x-if="clientSchedule && (clientSchedule.has_custom_schedule || (clientSchedule.temp_absence_active && clientSchedule.temporary_absence))">
                    <div class="space-y-2">
                        <template x-if="clientSchedule.temp_absence_active && clientSchedule.temporary_absence">
                            <div class="px-3.5 py-2 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/60 rounded-xl flex items-center justify-between gap-2 text-xs">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span class="font-bold text-rose-800 dark:text-rose-200">عدم حضور موقت:</span>
                                    <span class="text-rose-700 dark:text-rose-300 font-medium" x-text="'از ' + (clientSchedule.temporary_absence.start_jalali || clientSchedule.temporary_absence.start_date) + ' تا ' + (clientSchedule.temporary_absence.end_jalali || clientSchedule.temporary_absence.end_date)"></span>
                                </div>
                            </div>
                        </template>

                        <template x-if="clientSchedule.has_custom_schedule">
                            <div class="bg-gray-50/80 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/70 rounded-xl p-3">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="min-w-0 text-xs">
                                        <span class="font-bold text-gray-800 dark:text-gray-100">ترجیحات زمانی مراجع:</span>
                                        <span class="text-gray-500 dark:text-gray-400 mr-1" x-text="clientSchedule.summary_text"></span>
                                    </div>
                                    <button type="button" @click="clientScheduleExpanded = !clientScheduleExpanded"
                                            class="text-[11px] text-indigo-600 dark:text-indigo-400 font-bold px-2.5 py-1 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shrink-0 cursor-pointer">
                                        <span x-text="clientScheduleExpanded ? 'بستن' : 'برنامه هفتگی'"></span>
                                    </button>
                                </div>
                                <div x-show="clientScheduleExpanded" x-collapse class="mt-2.5 pt-2.5 border-t border-gray-200/70 dark:border-gray-700/70 grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-1.5">
                                    <template x-for="(day, idx) in (clientSchedule.weekly_schedule || [])" :key="idx">
                                        <div class="p-2 rounded-lg border text-center text-[11px]"
                                             :class="['all_day_busy', 'busy'].includes(day.status) ? 'bg-gray-100 dark:bg-gray-800/40 border-gray-200 dark:border-gray-700 opacity-70' : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700'">
                                            <div class="font-bold text-gray-800 dark:text-gray-200" x-text="day.day_name"></div>
                                            <div class="mt-0.5 text-gray-500 dark:text-gray-400">
                                                <template x-if="['all_day_free', 'free'].includes(day.status)"><span class="text-emerald-600">آزاد</span></template>
                                                <template x-if="['all_day_busy', 'busy'].includes(day.status)"><span>عدم امکان</span></template>
                                                <template x-if="['custom', 'specific_hours'].includes(day.status)">
                                                    <div x-text="(day.slots || []).map(s => s.start + '-' + s.end).join(' / ')"></div>
                                                </template>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>

                {{-- Main Split Grid: Calendar Right | Time Slots Left --}}
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                    {{-- Calendar Column --}}
                    <div class="lg:col-span-6 bg-gray-50/40 dark:bg-gray-900/30 rounded-xl border border-gray-200/80 dark:border-gray-700/70 p-3.5 space-y-3">
                        <div class="flex items-center justify-between">
                            <button type="button"
                                    class="flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer"
                                    @click="prevMonth()">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </button>
                            <div class="text-sm font-black text-gray-900 dark:text-white" x-text="monthLabel"></div>
                            <button type="button"
                                    class="flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors cursor-pointer"
                                    @click="nextMonth()">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                            </button>
                        </div>

                        <template x-if="calendarLoading">
                            <div class="flex items-center justify-center py-8 gap-2 text-gray-500 dark:text-gray-400 text-xs font-bold">
                                <svg class="animate-spin h-4 w-4 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>در حال بارگذاری تقویم...</span>
                            </div>
                        </template>

                        <div class="grid grid-cols-7 gap-1.5 text-xs" dir="rtl" x-show="!calendarLoading">
                            <template x-for="w in weekDays" :key="w">
                                <div class="text-center text-[11px] font-bold text-gray-400 dark:text-gray-500 py-1" x-text="w"></div>
                            </template>

                            <template x-for="cell in calendarCells" :key="cell.key">
                                <div>
                                    <template x-if="cell.is_placeholder">
                                        <div class="h-11 border border-transparent"></div>
                                    </template>

                                    <template x-if="!cell.is_placeholder">
                                        <button type="button"
                                                class="w-full h-11 border rounded-lg p-1 text-center relative transition-all flex flex-col items-center justify-center tabular-nums cursor-pointer"
                                                :class="dayBtnClass(cell.day)"
                                                @click="selectDay(cell.day)"
                                                @contextmenu.prevent="openHistoryModal(cell.day.local_date)"
                                                :disabled="cell.day.is_closed || !cell.day.has_available_slots">
                                            <span class="font-bold text-xs leading-none" x-text="toPersianDayNumber(cell.day.local_date)"></span>
                                            <span class="text-[9px] mt-0.5 leading-none opacity-75" x-show="cell.day.is_closed">تعطیل</span>
                                            <span class="text-[9px] mt-0.5 leading-none opacity-75" x-show="!cell.day.is_closed && !cell.day.has_available_slots">پر</span>

                                            <template x-if="isPreferredDay(cell.day.local_date)">
                                                <span class="absolute top-1 left-1 w-1.5 h-1.5 rounded-full bg-amber-500" title="روز ترجیحی مراجع در صف"></span>
                                            </template>
                                            <template x-if="!isPreferredDay(cell.day.local_date) && isClientPreferredDay(cell.day.local_date)">
                                                <span class="absolute top-1 left-1 w-1.5 h-1.5 rounded-full bg-emerald-500" title="روز ترجیحی مراجع طبق برنامه"></span>
                                            </template>
                                            <template x-if="isClientAbsentOnDate(cell.day.local_date)">
                                                <span class="absolute top-1 right-1 w-1.5 h-1.5 rounded-full bg-rose-500" title="عدم حضور مراجع"></span>
                                            </template>
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>

                        <p class="text-[11px] text-gray-400 dark:text-gray-500 text-center">
                            با کلیک راست روی هر روز، تاریخچه نوبت‌های آن روز نمایش داده می‌شود
                        </p>
                    </div>

                    {{-- Time Slots / Manual Time Column --}}
                    <div class="lg:col-span-6 bg-gray-50/40 dark:bg-gray-900/30 rounded-xl border border-gray-200/80 dark:border-gray-700/70 p-3.5 space-y-3">
                        <template x-if="!dateLocal">
                            <div class="py-12 text-center space-y-2 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl bg-white/50 dark:bg-gray-800/40">
                                <svg class="w-8 h-8 mx-auto text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <div class="text-xs font-bold text-gray-500 dark:text-gray-400">ابتدا یک روز قابل رزرو از تقویم انتخاب کنید</div>
                            </div>
                        </template>

                        <template x-if="dateLocal">
                            <div class="space-y-3">
                                <div class="flex items-center justify-between gap-2 pb-2.5 border-b border-gray-200/70 dark:border-gray-700/70">
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="font-bold text-gray-500 dark:text-gray-400">تاریخ انتخابی:</span>
                                        <span class="px-2 py-0.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-black tabular-nums" x-text="toPersianDate(dateLocal)"></span>
                                    </div>
                                    <span x-show="selectedTimeSummary" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 tabular-nums" x-text="selectedTimeSummary"></span>
                                </div>

                                {{-- Client Day Availability Notice --}}
                                <template x-if="clientSchedule">
                                    <div class="space-y-1.5">
                                        <template x-if="isClientAbsentOnDate(dateLocal)">
                                            <div class="px-3 py-2 rounded-lg bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/60 text-xs text-rose-700 dark:text-rose-300 font-bold">
                                                عدم حضور مراجع در این تاریخ ثبت شده است
                                            </div>
                                        </template>
                                        <template x-if="['custom', 'specific_hours'].includes(getClientDaySchedule(dateLocal)?.status)">
                                            <div class="px-3 py-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-[11px] flex items-center gap-1.5 flex-wrap">
                                                <span class="text-gray-500 dark:text-gray-400 font-bold">ساعات آزاد مراجع:</span>
                                                <template x-for="(s, sI) in (getClientDaySchedule(dateLocal)?.slots || [])" :key="sI">
                                                    <span class="px-1.5 py-0.5 rounded border font-medium"
                                                          :class="s.type === 'preferred' ? 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-gray-50 text-gray-700 border-gray-200 dark:bg-gray-700 dark:text-gray-200'"
                                                          x-text="s.start + '-' + s.end"></span>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="slotsLoading && !isCustomScheduleEnabled()">
                                    <div class="flex items-center justify-center py-8 gap-2 text-gray-500 dark:text-gray-400 text-xs font-bold">
                                        <svg class="animate-spin h-4 w-4 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        <span>در حال دریافت اسلات‌ها...</span>
                                    </div>
                                </template>

                                <template x-if="slotsError && !isCustomScheduleEnabled()">
                                    <div class="bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800/50 rounded-xl p-3 text-center text-xs font-bold text-rose-700 dark:text-rose-300" x-text="slotsError"></div>
                                </template>

                                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 max-h-72 overflow-y-auto" x-show="slots.length && !slotsLoading && !isCustomScheduleEnabled()">
                                    <template x-for="slot in slots" :key="slot.start_at_utc">
                                        <button type="button"
                                                :disabled="isSlotDisabled(slot)"
                                                class="group relative border rounded-xl p-2 text-center transition-all cursor-pointer"
                                                :class="selectedSlotKey === slot.start_at_utc
                                                    ? 'border-indigo-600 bg-indigo-50/80 dark:bg-indigo-950/60 text-indigo-900 dark:text-indigo-100 ring-1 ring-indigo-500/30'
                                                    : (isSlotDisabled(slot)
                                                        ? 'border-gray-200 dark:border-gray-800 text-gray-400 dark:text-gray-500 bg-gray-100 dark:bg-gray-800/40 cursor-not-allowed opacity-60'
                                                        : (isSlotPreferredForClient(slot)
                                                            ? 'border-emerald-300 dark:border-emerald-700 text-emerald-950 dark:text-emerald-100 bg-emerald-50/40 dark:bg-emerald-950/20 hover:border-emerald-500'
                                                            : 'border-gray-200 dark:border-gray-700 text-gray-800 dark:text-gray-200 bg-white dark:bg-gray-800 hover:border-indigo-300 dark:hover:border-indigo-600'))"
                                                @click="selectSlot(slot)">
                                            <div class="font-bold text-xs sm:text-sm tabular-nums" x-text="formatTime(slot.start_at_view)"></div>
                                            <div class="text-[10px] mt-0.5 tabular-nums" :class="isSlotDisabled(slot) ? 'text-rose-500 font-semibold' : 'text-gray-500 dark:text-gray-400'">
                                                <template x-if="slot.sync_blocked"><span>تکمیل (همگام)</span></template>
                                                <template x-if="!slot.sync_blocked && isSlotDisabled(slot)"><span>تکمیل</span></template>
                                                <template x-if="!isSlotDisabled(slot)"><span>ظرفیت: <strong x-text="slotCapacityDisplay(slot)"></strong></span></template>
                                            </div>
                                        </button>
                                    </template>
                                </div>

                                <template x-if="!slotsLoading && dateLocal && slots.length === 0 && !slotsError && !isCustomScheduleEnabled()">
                                    <div class="p-4 rounded-xl bg-amber-50/70 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 text-center text-xs font-bold text-amber-800 dark:text-amber-300">
                                        اسلات خالی برای این روز یافت نشد.
                                    </div>
                                </template>

                                <div x-show="isCustomScheduleEnabled()" class="space-y-3 bg-white dark:bg-gray-800 rounded-xl p-3 border border-gray-200/80 dark:border-gray-700">
                                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                                        ساعت شروع و پایان نوبت را به صورت دستی وارد کنید.
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                        <div>
                                            <label class="block text-[11px] font-bold mb-1 text-gray-600 dark:text-gray-300">ساعت شروع</label>
                                            <input type="text" data-jdp-only-time
                                                   class="w-full h-10 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl px-3 text-sm dark:text-gray-100 outline-hidden focus:border-indigo-500"
                                                   x-model="manualStartTime" @input="calculateEndTime()">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold mb-1 text-gray-600 dark:text-gray-300">مدت (دقیقه)</label>
                                            <input type="number" min="1"
                                                   class="w-full h-10 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl px-3 text-sm dark:text-gray-100 outline-hidden focus:border-indigo-500"
                                                   x-model="manualDuration" @input="calculateEndTime()" placeholder="مثلاً 30">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-bold mb-1 text-gray-600 dark:text-gray-300">ساعت پایان</label>
                                            <input type="text" data-jdp-only-time
                                                   class="w-full h-10 border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 rounded-xl px-3 text-sm dark:text-gray-100 outline-hidden focus:border-indigo-500"
                                                   x-model="manualEndTime" @input="clearSlotSelection()">
                                        </div>
                                    </div>

                                    <template x-if="clientSchedule && dateLocal && ['custom', 'specific_hours'].includes(getClientDaySchedule(dateLocal)?.status)">
                                        <div class="flex items-center gap-2 flex-wrap pt-1 text-xs">
                                            <span class="text-gray-500 dark:text-gray-400">ساعات پیشنهادی:</span>
                                            <template x-for="(s, sI) in (getClientDaySchedule(dateLocal)?.slots || [])" :key="sI">
                                                <template x-if="s.type !== 'busy'">
                                                    <button type="button" @click="applyManualSlotTime(s.start, s.end)"
                                                            class="px-2.5 py-1 rounded-lg text-[11px] font-bold border bg-gray-50 hover:bg-indigo-50 dark:bg-gray-700 text-gray-700 dark:text-gray-200 border-gray-200 dark:border-gray-600 cursor-pointer"
                                                            x-text="s.start + ' - ' + s.end"></button>
                                                </template>
                                            </template>
                                        </div>
                                    </template>

                                    <template x-if="getManualTimeStatus() && getManualTimeStatus()?.type === 'danger'">
                                        <div class="text-xs text-rose-600 dark:text-rose-400 font-bold" x-text="getManualTimeStatus()?.message"></div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- STEP 5: Appointment Form --}}
            <div x-show="step===5 && hasAppointmentForm" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-5 space-y-4">
                <div class="pb-3 border-b border-gray-100 dark:border-gray-700/60 flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    </span>
                    <div>
                        <h2 class="font-black text-sm sm:text-base text-gray-900 dark:text-white">فرم اطلاعات نوبت</h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">اطلاعات تکمیلی مربوط به سرویس را وارد کنید</p>
                    </div>
                </div>

                <div class="bg-gray-50/40 dark:bg-gray-900/30 rounded-xl border border-gray-200/80 dark:border-gray-700/70 p-4">

                    <template x-if="selectedService && selectedService.appointment_form_id">
                        <div class="space-y-3">
                            <div class="text-xs text-gray-500 dark:text-gray-400" x-show="!appointmentFormSchema">
                                در حال دریافت فرم...
                            </div>

                            <template x-if="appointmentFormSchema && appointmentFormSchema.fields && appointmentFormSchema.fields.length">
                                <div class="space-y-4">
                                    <template x-for="field in appointmentFormSchema.fields" :key="field.name">
                                        <div class="space-y-1.5">
                                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300" x-text="field.label"></label>

                                            <template x-if="field.type === 'textarea'">
                                                <textarea
                                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-sm dark:text-gray-100 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"
                                                    rows="3"
                                                    :placeholder="field.placeholder || ''" :required="field.required"
                                                    x-model="appointmentFormValues[field.name]"></textarea>
                                            </template>

                                            <template x-if="field.type === 'select'">
                                                <div>
                                                    <x-ui.select
                                                        :searchable="true"
                                                        :clearable="true"
                                                        placeholder="انتخاب کنید..."
                                                        dynamic-options="getFormSelectOptions(field)"
                                                        dynamic-value="String(appointmentFormValues[field.name] ?? '')"
                                                        @change="appointmentFormValues[field.name] = $event.detail"
                                                    />
                                                </div>
                                            </template>

                                            <template x-if="field.type === 'radio'">
                                                <div class="flex flex-wrap gap-3">
                                                    <template x-for="opt in (field.options || [])" :key="opt">
                                                        <label
                                                            class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-200">
                                                            <input type="radio" :name="`form_${field.name}`" :value="opt"
                                                                   :required="field.required"
                                                                   x-model="appointmentFormValues[field.name]">
                                                            <span x-text="opt"></span>
                                                        </label>
                                                    </template>
                                                </div>
                                            </template>

                                            <template x-if="field.type === 'checkbox'">
                                                <div class="flex flex-wrap gap-3">
                                                    <template x-for="opt in (field.options || [])" :key="opt">
                                                        <label
                                                            class="inline-flex items-center gap-2 text-xs text-gray-700 dark:text-gray-200">
                                                            <input type="checkbox" :value="opt"
                                                                   x-model="appointmentFormValues[field.name]">
                                                            <span x-text="opt"></span>
                                                        </label>
                                                    </template>
                                                </div>
                                            </template>

                                            <template x-if="field.type === 'tooth_number'">
                                                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden mx-auto">
                                                    <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex-wrap gap-3">
                                                        <div class="flex items-center gap-2">
                                                            <span class="w-2 h-5 rounded-full bg-rose-500 shrink-0"></span>
                                                            <h2 class="font-semibold text-gray-800 dark:text-gray-100 text-sm">نقشه دندانی</h2>
                                                        </div>
                                                        <div class="flex items-center gap-2">
                                                            <button type="button" @click="selectJaw('upper')"
                                                                    :class="preset==='upper' ? 'bg-indigo-600 text-white shadow-md' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                                                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">فک بالا</button>
                                                            <button type="button" @click="selectJaw('lower')"
                                                                    :class="preset==='lower' ? 'bg-indigo-600 text-white shadow-md' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                                                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">فک پایین</button>
                                                            <button type="button" @click="selectAllTeeth()"
                                                                    :class="preset==='all' ? 'bg-violet-600 text-white shadow-md' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300'"
                                                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all">همه</button>
                                                            <button type="button" @click="resetTeeth()"
                                                                    class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-50 text-rose-600
                                                                           hover:bg-rose-100 dark:bg-rose-900/20 dark:text-rose-400 transition-all">
                                                                پاک‌سازی
                                                            </button>
                                                        </div>
                                                    </div>
                                                    <div class="px-4 pt-4 pb-1 relative">
                                                        <div class="absolute top-6 left-6 z-10 bg-white/90 dark:bg-gray-800/90 backdrop-blur
                                                                    px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm text-center">
                                                            <span class="text-[10px] text-gray-400 uppercase font-bold block">انتخاب</span>
                                                            <span class="text-xl font-black text-indigo-600 dark:text-indigo-400"
                                                                  x-text="appointmentFormValues[field.name]?.length || 0"></span>
                                                        </div>
                                                        <x-booking::dental-chart/>
                                                    </div>
                                                    <div class="px-5 py-3.5 flex items-center gap-3 min-h-14 border-t border-gray-150 dark:border-gray-700/50 bg-gray-50/60 dark:bg-gray-900/20">
                                                        <template x-if="appointmentFormValues[field.name] && appointmentFormValues[field.name].length > 0">
                                                            <div class="flex items-center gap-2">
                                                                <span class="text-xs text-gray-400 dark:text-gray-500 font-bold shrink-0">دندان‌های انتخابی:</span>
                                                                <div class="inline-grid grid-cols-2 select-none">
                                                                    <!-- Row 1: UR | UL -->
                                                                    <!-- UR -->
                                                                    <div class="border-l-2 border-b-2 border-slate-300 dark:border-slate-700 pb-1 pl-2 flex items-center justify-end gap-1 min-w-[36px] min-h-[36px]">
                                                                        <template x-for="t in getQuadrantTeeth(appointmentFormValues[field.name], 'UR')" :key="t">
                                                                            <div role="button" @click="toggle(t)"
                                                                                 class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black transition-all border-0 border-solid rounded-none cursor-pointer"
                                                                                 :class="[getQuadrantClasses(t)]"
                                                                                 x-text="getToothLabel(t).num">
                                                                            </div>
                                                                        </template>
                                                                    </div>
                                                                    <!-- UL -->
                                                                    <div class="border-b-2 border-slate-300 dark:border-slate-700 pb-1 pr-2 flex items-center justify-start gap-1 min-w-[36px] min-h-[36px]">
                                                                        <template x-for="t in getQuadrantTeeth(appointmentFormValues[field.name], 'UL')" :key="t">
                                                                            <div role="button" @click="toggle(t)"
                                                                                 class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black transition-all border-0 border-solid rounded-none cursor-pointer"
                                                                                 :class="[getQuadrantClasses(t)]"
                                                                                 x-text="getToothLabel(t).num">
                                                                            </div>
                                                                        </template>
                                                                    </div>

                                                                    <!-- Row 2: LR | LL -->
                                                                    <!-- LR -->
                                                                    <div class="border-l-2 border-slate-300 dark:border-slate-700 pt-1 pl-2 flex items-center justify-end gap-1 min-w-[36px] min-h-[36px]">
                                                                        <template x-for="t in getQuadrantTeeth(appointmentFormValues[field.name], 'LR')" :key="t">
                                                                            <div role="button" @click="toggle(t)"
                                                                                 class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black transition-all border-0 border-solid rounded-none cursor-pointer"
                                                                                 :class="[getQuadrantClasses(t)]"
                                                                                 x-text="getToothLabel(t).num">
                                                                            </div>
                                                                        </template>
                                                                    </div>
                                                                    <!-- LL -->
                                                                    <div class="pt-1 pr-2 flex items-center justify-start gap-1 min-w-[36px] min-h-[36px]">
                                                                        <template x-for="t in getQuadrantTeeth(appointmentFormValues[field.name], 'LL')" :key="t">
                                                                            <div role="button" @click="toggle(t)"
                                                                                 class="inline-flex items-center justify-center w-8 h-8 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-sm font-black transition-all border-0 border-solid rounded-none cursor-pointer"
                                                                                 :class="[getQuadrantClasses(t)]"
                                                                                 x-text="getToothLabel(t).num">
                                                                            </div>
                                                                        </template>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </template>
                                                        <template x-if="!appointmentFormValues[field.name] || appointmentFormValues[field.name].length === 0">
                                                            <span class="text-xs text-gray-400 dark:text-gray-500 self-center">
                                                                روی دندان کلیک کنید تا انتخاب شود
                                                            </span>
                                                        </template>
                                                    </div>
                                                    {{-- Client Treatment Plan Helper --}}
                                                    <template x-if="Object.keys(clientToothPlans || {}).length > 0">
                                                        <div class="px-5 py-4 border-t border-gray-100 dark:border-gray-700 bg-indigo-50/30 dark:bg-indigo-950/10 space-y-3">
                                                            <div class="flex items-center gap-2 text-indigo-850 dark:text-indigo-300">
                                                                <span class="text-sm"><svg class="w-4 h-4 inline-block shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
                                                                <span class="text-xs font-bold">طرح درمان‌های فعال کلاینت (برای انتخاب سریع کلیک کنید):</span>
                                                            </div>
                                                            <div class="flex flex-wrap gap-2">
                                                                <template x-for="(treatments, toothId) in clientToothPlans" :key="toothId">
                                                                    <button type="button"
                                                                            @click="toggle(Number(toothId))"
                                                                            :class="(appointmentFormValues[field.name] || []).includes(Number(toothId)) ? 'bg-indigo-600 text-white shadow-sm ring-2 ring-indigo-300 dark:ring-indigo-800' : 'bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700'"
                                                                            class="inline-flex flex-col items-start p-2.5 rounded-xl text-right transition-all hover:scale-[1.02] active:scale-[0.98] min-w-[140px] border border-transparent shadow-sm">
                                                                        <div class="flex items-center justify-between w-full">
                                                                            <span class="text-xs font-black" x-text="`دندان ${getToothLabel(Number(toothId)).num} (${getToothLabel(Number(toothId)).pos})`"></span>
                                                                            <span class="w-2 h-2 rounded-full" :class="treatments[0].status === 'confirmed' ? 'bg-emerald-500' : 'bg-amber-500'"></span>
                                                                        </div>
                                                                        <div class="mt-1 text-[10px] opacity-90 line-clamp-1 text-gray-500 dark:text-gray-400" :class="(appointmentFormValues[field.name] || []).includes(Number(toothId)) ? '!text-indigo-100' : ''" x-text="treatments.map(t => t.service_name).join('، ')"></div>
                                                                    </button>
                                                                </template>
                                                            </div>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>

                                            <template x-if="field.type === 'select-user-by-role' && field.multiple">
                                                <div>
                                                    <x-ui.select
                                                        :multiple="true"
                                                        :searchable="true"
                                                        :clearable="true"
                                                        placeholder="انتخاب کاربران..."
                                                        dynamic-options="getFormUserOptions(field)"
                                                        dynamic-value="Array.isArray(appointmentFormValues[field.name]) ? appointmentFormValues[field.name].map(String) : []"
                                                        @change="appointmentFormValues[field.name] = Array.isArray($event.detail) ? $event.detail : []"
                                                    />
                                                </div>
                                            </template>

                                            <template x-if="field.type === 'select-user-by-role' && !field.multiple">
                                                <div>
                                                    <x-ui.select
                                                        :multiple="false"
                                                        :searchable="true"
                                                        :clearable="true"
                                                        placeholder="انتخاب کاربر..."
                                                        dynamic-options="getFormUserOptions(field)"
                                                        dynamic-value="String(appointmentFormValues[field.name] ?? '')"
                                                        @change="appointmentFormValues[field.name] = $event.detail"
                                                    />
                                                </div>
                                            </template>

                                            <template x-if="!['textarea','select','radio','checkbox','tooth_number','select-user-by-role'].includes(field.type)">
                                                <input
                                                    class="w-full h-10 border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 rounded-xl px-3 text-sm dark:text-gray-100 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all"
                                                    :type="field.type || 'text'" :placeholder="field.placeholder || ''"
                                                    :required="field.required" x-model="appointmentFormValues[field.name]">
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    <template x-if="!selectedService || !selectedService.appointment_form_id">
                        <div class="text-xs text-gray-500 dark:text-gray-400">برای این سرویس فرم اختصاصی تعریف نشده است.</div>
                    </template>
                </div>
            </div>

            {{-- Final Step: Compact Comprehensive Summary + Status & Notes --}}
            <div x-show="step === totalSteps" class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-5 space-y-4">
                <div class="flex items-center gap-2.5 pb-3 border-b border-gray-100 dark:border-gray-700/60">
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                        <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </span>
                    <div>
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">بازبینی و ثبت نهایی نوبت</h2>
                        <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400">خلاصه اطلاعات نوبت را بررسی کرده و ثبت را تکمیل کنید</p>
                    </div>
                </div>

                {{-- Compact Multi-Column Final Summary --}}
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 p-3 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700/60 text-xs">
                    <div class="p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 min-w-0">
                        <div class="text-[11px] text-gray-400 dark:text-gray-500 font-medium">{{ $clientLabel }}</div>
                        <div class="font-black text-gray-900 dark:text-white truncate mt-0.5" x-text="selectedClientName || '—'"></div>
                        <div class="text-[11px] text-gray-500 dark:text-gray-400 truncate tabular-nums" dir="ltr" x-show="selectedClient?.phone" x-text="selectedClient?.phone"></div>
                    </div>

                    <div class="p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 min-w-0">
                        <div class="text-[11px] text-gray-400 dark:text-gray-500 font-medium">{{ config('booking.labels.service', 'سرویس') }}</div>
                        <div class="font-black text-gray-900 dark:text-white truncate mt-0.5" x-text="selectedService?.name || '—'"></div>
                        <div class="text-[11px] text-indigo-600 dark:text-indigo-400 font-bold tabular-nums" x-show="selectedService && selectedService.base_price !== null && selectedService.base_price !== undefined" x-text="formatServicePrice(selectedService?.base_price)"></div>
                    </div>

                    <div class="p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 min-w-0">
                        <div class="text-[11px] text-gray-400 dark:text-gray-500 font-medium">{{ config('booking.labels.provider') }}</div>
                        <div class="font-black text-gray-900 dark:text-white truncate mt-0.5" x-text="selectedProviderName || '—'"></div>
                    </div>

                    <div class="p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 min-w-0">
                        <div class="text-[11px] text-gray-400 dark:text-gray-500 font-medium">تاریخ نوبت</div>
                        <div class="font-black text-gray-900 dark:text-white truncate mt-0.5 tabular-nums" x-text="dateLocal ? toPersianDate(dateLocal) : '—'"></div>
                    </div>

                    <div class="p-2 rounded-lg bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 min-w-0 col-span-2 sm:col-span-1">
                        <div class="text-[11px] text-gray-400 dark:text-gray-500 font-medium">زمان و مدت</div>
                        <div class="font-black text-indigo-600 dark:text-indigo-400 truncate mt-0.5 tabular-nums" x-text="selectedTimeSummary || '—'"></div>
                    </div>
                </div>

                {{-- Compact Custom Form Values Strip (Only if filled) --}}
                <template x-if="filledFormSummary.length > 0">
                    <div class="flex flex-wrap items-center gap-1.5 px-3 py-2 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60 text-[11px]">
                        <span class="font-bold text-gray-500 dark:text-gray-400 ml-1">اطلاعات فرم:</span>
                        <template x-for="item in filledFormSummary" :key="item.label">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white dark:bg-gray-800 border border-gray-200/70 dark:border-gray-700 text-gray-700 dark:text-gray-200">
                                <span class="text-gray-400" x-text="item.label + ':'"></span>
                                <strong class="font-bold" x-text="item.value"></strong>
                            </span>
                        </template>
                    </div>
                </template>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">وضعیت نوبت</label>
                        <x-ui.select
                            :options="$statusOptions"
                            value="CONFIRMED"
                            :searchable="false"
                            :clearable="false"
                            placement="top"
                            placeholder="وضعیت نوبت..."
                            x-model="status"
                            @change="status = $event.detail"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">یادداشت (اختیاری)</label>
                        <input type="text"
                               name="notes"
                               class="w-full min-h-[38px] sm:min-h-[42px] rounded-xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/50 px-3 sm:px-3.5 py-1.5 sm:py-2 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-colors"
                               placeholder="یادداشت یا توضیحات اضافی..."
                               x-model="notes" />
                    </div>
                </div>
            </div>

            {{-- نوار ناوبری چسبان پایین --}}
            <div class="sticky bottom-4 z-20 bg-white/95 dark:bg-gray-800/95 backdrop-blur-md p-3 sm:p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-lg flex items-center justify-between gap-3">
                <button type="button"
                        class="h-10 inline-flex items-center gap-1.5 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
                        @click="prev()" :disabled="step === 1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                    <span>مرحله قبل</span>
                </button>

                <div class="flex items-center gap-2 text-xs font-bold text-gray-500 dark:text-gray-400 tabular-nums">
                    <span class="px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-700/60 text-gray-700 dark:text-gray-200">
                        مرحله <span x-text="step"></span> از <span x-text="totalSteps"></span>
                    </span>
                    <span x-show="selectedClientName" class="hidden sm:inline truncate max-w-[160px] text-indigo-600 dark:text-indigo-400" x-text="selectedClientName"></span>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button"
                            class="h-10 inline-flex items-center gap-1.5 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                            @click="next()"
                            x-show="step < totalSteps"
                            :disabled="!canProceedCurrentStep()">
                        <span>مرحله بعد</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>

                    <button type="button"
                            class="h-10 inline-flex items-center gap-1.5 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all cursor-pointer disabled:opacity-50"
                            x-show="step === totalSteps"
                            :disabled="isSubmitting"
                            @click.stop="handleSubmit($event)">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        <span>ثبت نهایی نوبت</span>
                    </button>
                </div>
            </div>

            {{-- Quick Client Modal (Bottom Sheet در موبایل، مشابه لیست مشتریان / طرح درمان) --}}
            <div x-show="showQuickClientModal" x-cloak
                 class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-gray-900/60 backdrop-blur-xs"
                 x-transition.opacity>
                <div class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[90vh]"
                     @click.outside="showQuickClientModal = false">
                    <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex justify-between items-center bg-gray-50/70 dark:bg-gray-900/30">
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2">
                            <span class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            </span>
                            <span>ثبت سریع {{ $clientLabel }} جدید</span>
                        </h3>
                        <button type="button" @click="showQuickClientModal = false" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="p-4 sm:p-5 overflow-y-auto flex-1">
                        @includeIf('clients::widgets.client-quick-create')
                    </div>
                </div>
            </div>

            {{-- History Modal (Bottom Sheet در موبایل، طراحی admin-pro) --}}
            <div x-show="showHistoryModal" x-cloak
                 class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-gray-900/60 backdrop-blur-xs"
                 x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="transition ease-in duration-150"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0">

                <div class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-700/60 w-full max-w-lg overflow-hidden flex flex-col max-h-[88vh] sm:max-h-[82vh]"
                     @click.outside="closeHistoryModal">
                    {{-- Header --}}
                    <div class="px-4 py-3.5 border-b border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3 bg-gray-50/60 dark:bg-gray-900/30">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center shrink-0">
                                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">
                                    تاریخچه نوبت‌های <span class="tabular-nums text-indigo-600 dark:text-indigo-400" x-text="historyModalDate ? toPersianDate(historyModalDate) : ''"></span>
                                </h3>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">نمای کلی نوبت‌های ثبت‌شده و اولین زمان خالی</p>
                            </div>
                        </div>
                        <button type="button"
                                class="p-1.5 rounded-lg text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0"
                                @click="closeHistoryModal">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    {{-- Body --}}
                    <div class="p-4 overflow-y-auto flex-1 space-y-4">
                        <template x-if="historyModalLoading">
                            <div class="flex flex-col items-center justify-center py-10 gap-2 text-gray-500 dark:text-gray-400 text-xs font-bold">
                                <svg class="animate-spin h-6 w-6 text-indigo-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>در حال دریافت تاریخچه...</span>
                            </div>
                        </template>

                        <template x-if="!historyModalLoading">
                            <div class="space-y-4">
                                {{-- Suggested Time Banner --}}
                                <div x-show="historyModalSuggestedTime" class="bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200/80 dark:border-emerald-800/60 rounded-xl p-3 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        </span>
                                        <div>
                                            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400">اولین زمان خالی پیشنهادی</div>
                                            <div class="text-xs sm:text-sm font-black text-emerald-900 dark:text-emerald-200 tabular-nums" x-text="historyModalSuggestedTime"></div>
                                        </div>
                                    </div>
                                </div>

                                {{-- Minimal KPI Stats --}}
                                <div class="grid grid-cols-4 gap-2 text-center text-xs">
                                    <div class="bg-gray-50/80 dark:bg-gray-900/40 p-2.5 rounded-xl border border-gray-200/70 dark:border-gray-700/60">
                                        <div class="font-black text-gray-900 dark:text-white text-base tabular-nums" x-text="historyModalStats.total || 0"></div>
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 font-semibold mt-0.5">کل</div>
                                    </div>
                                    <div class="bg-emerald-50/60 dark:bg-emerald-950/25 p-2.5 rounded-xl border border-emerald-200/70 dark:border-emerald-800/50">
                                        <div class="font-black text-emerald-700 dark:text-emerald-300 text-base tabular-nums" x-text="historyModalStats.confirmed || 0"></div>
                                        <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold mt-0.5">قطعی</div>
                                    </div>
                                    <div class="bg-amber-50/60 dark:bg-amber-950/25 p-2.5 rounded-xl border border-amber-200/70 dark:border-amber-800/50">
                                        <div class="font-black text-amber-700 dark:text-amber-300 text-base tabular-nums" x-text="historyModalStats.pending || 0"></div>
                                        <div class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold mt-0.5">انتظار</div>
                                    </div>
                                    <div class="bg-rose-50/60 dark:bg-rose-950/25 p-2.5 rounded-xl border border-rose-200/70 dark:border-rose-800/50">
                                        <div class="font-black text-rose-700 dark:text-rose-300 text-base tabular-nums" x-text="historyModalStats.canceled || 0"></div>
                                        <div class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold mt-0.5">لغو</div>
                                    </div>
                                </div>

                                {{-- Empty State --}}
                                <template x-if="historyModalItems.length === 0">
                                    <div class="text-center py-8 text-gray-500 dark:text-gray-400 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl bg-gray-50/40 dark:bg-gray-900/20 space-y-2">
                                        <svg class="w-8 h-8 mx-auto text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        <div class="text-xs font-bold">هیچ نوبتی برای این روز ثبت نشده است.</div>
                                    </div>
                                </template>

                                {{-- Appointment Rows --}}
                                <div class="space-y-2" x-show="historyModalItems.length > 0">
                                    <template x-for="item in historyModalItems" :key="item.id">
                                        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-200/80 dark:border-gray-700/70 bg-white dark:bg-gray-800 hover:border-indigo-200 dark:hover:border-indigo-800 transition-colors">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-11 h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-100 dark:border-indigo-800/50 flex items-center justify-center text-indigo-700 dark:text-indigo-300 font-black text-xs tabular-nums shrink-0" x-text="item.start_time"></div>
                                                <div class="min-w-0">
                                                    <div class="font-bold text-gray-900 dark:text-white text-xs sm:text-sm truncate" x-text="item.client_name"></div>
                                                    <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 tabular-nums">
                                                        مدت <span x-text="item.duration_minutes"></span> دقیقه • پایان <span x-text="item.end_time"></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <span class="px-2.5 py-1 rounded-lg text-[11px] font-bold shrink-0"
                                                  :class="{
                                                      'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300': ['pending', 'pending_payment'].includes((item.status || '').toLowerCase()),
                                                      'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300': ['confirmed', 'done'].includes((item.status || '').toLowerCase()),
                                                      'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300': ['canceled_by_admin', 'canceled_by_client', 'no_show'].includes((item.status || '').toLowerCase()),
                                                      'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300': !['pending', 'pending_payment', 'confirmed', 'done', 'canceled_by_admin', 'canceled_by_client', 'no_show'].includes((item.status || '').toLowerCase())
                                                  }"
                                                  x-text="item.status_label"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    {{-- Footer --}}
                    <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30 flex justify-end">
                        <button type="button"
                                class="h-9 px-4 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer"
                                @click="closeHistoryModal">
                            بستن
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.jalaliDatepicker) {
                window.jalaliDatepicker.startWatch({
                    selector: '[data-jdp-only-time]',
                    hasSecond: false
                });
            }
        });

        window._bookingCurrency = @json($currencyLabel);

        function operatorWizard(options = {}) {
            return {
                flow: @json($flow ?? 'PROVIDER_FIRST'),
                step: 1,

                defaultSlotCapacity: @json($settings -> default_capacity_per_slot ?? 1),
                fixedProvider: options.fixedProvider || null,
                preselectedClient: options.preselectedClient || null,
                providerId: '',
                serviceId: '',

                categoryId: '',
                dateLocal: '',
                manualStartTime: '',
                manualEndTime: '',
                manualDuration: '',
                notes: '',
                status: 'CONFIRMED',

                manualModeActive: false,
                allowManualTimeOverride: {{ \Modules\Booking\Entities\BookingSetting::current()->allow_manual_time_override ? 'true' : 'false' }},

                providers: [],
                services: [],
                categories: [],
                clientDropdownOptions: [],
                serviceDropdownOptions: [],
                currencyLabel: '{{ $currencyLabel }}',
                _servicesAbort: null,
                _providersAbort: null,
                _calendarAbort: null,

                providerLoading: false,
                serviceLoading: false,
                serviceDropdownOpen: false,

                providerSearch: '',
                serviceSearch: '',

                calendarYear: null,
                calendarMonth: null,
                calendarDays: [],
                calendarLoading: false,

                slots: [],
                slotsLoading: false,
                slotsError: '',
                selectedSlotKey: '',
                selectedService: null,

                appointmentFormSchema: null,
                appointmentFormValues: {},
                isQueueEnabled: @json($isQueueEnabled ?? false),
                clientTab: 'search',
                waitlist: [],
                waitlistLoading: false,
                waitlistId: '',
                selectedWaitlistObject: null,
                clients: [],
                clientSearch: '',
                clientId: '',
                selectedClientObject: null,
                clientLoading: false,
                clientDropdownOpen: false,
                _clientsAbort: null,
                clientSearchFocused: false,
                isSubmitting: false,
                clientToothPlans: {},
                clientSchedule: null,
                clientScheduleLoading: false,
                clientScheduleEnabled: @json(\Modules\Booking\Entities\BookingSetting::isClientScheduleEnabled()),
                clientScheduleExpanded: false,

                // Modal State
                showQuickClientModal: false,
                showHistoryModal: false,
                historyModalDate: '',
                historyModalItems: [],
                historyModalStats: {},
                historyModalSuggestedTime: null,
                historyModalLoading: false,

                weekDays: ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج'],
                persianMonths: [
                    'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
                    'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'
                ],
                hasAppointmentForm: false,

                get totalSteps() {
                    return this.hasAppointmentForm ? 6 : 5;
                },

                get clientStep() {
                    return 1;
                },

                get finalStep() {
                    return this.hasAppointmentForm ? 6 : 5;
                },

                get stepLabels() {
                    const labels = [
                        {
                            num: 1,
                            title: 'انتخاب {{ $clientLabel }}',
                        },
                        {
                            num: 2,
                            title: this.flow === 'PROVIDER_FIRST' ? 'انتخاب {{ config('booking.labels.provider') }}' : 'انتخاب {{ config('booking.labels.service', 'سرویس') }}',
                        },
                        {
                            num: 3,
                            title: this.flow === 'PROVIDER_FIRST' ? 'انتخاب {{ config('booking.labels.service', 'سرویس') }}' : 'انتخاب {{ config('booking.labels.provider') }}',
                        },
                        {
                            num: 4,
                            title: 'انتخاب روز و زمان',
                        },
                    ];

                    if (this.hasAppointmentForm) {
                        labels.push({
                            num: 5,
                            title: 'فرم اطلاعات',
                        });
                    }

                    labels.push({
                        num: this.hasAppointmentForm ? 6 : 5,
                        title: 'ثبت نهایی',
                    });

                    return labels;
                },

                get selectedProviderName() {
                    if (this.fixedProvider && String(this.fixedProvider.id) === String(this.providerId)) {
                        return this.fixedProvider.name || '';
                    }
                    const found = (this.providers || []).find(p => String(p.id) === String(this.providerId));
                    return found ? found.name : (this.selectedWaitlistObject?.provider_name || '');
                },

                get selectedTimeSummary() {
                    if (this.isCustomScheduleEnabled()) {
                        if (this.manualStartTime && this.manualEndTime) {
                            return `${this.manualStartTime} تا ${this.manualEndTime}` + (this.manualDuration ? ` (${this.manualDuration} دقیقه)` : '');
                        }
                        return '';
                    }
                    if (!this.selectedSlotKey) return '';
                    const found = (this.slots || []).find(s => s.start_at_utc === this.selectedSlotKey);
                    if (!found) return '';
                    const startText = this.formatTime(found.start_at_view);
                    const dur = this.selectedWaitlistObject?.duration_minutes || this.selectedService?.duration_min;
                    return dur ? `${startText} (${dur} دقیقه)` : startText;
                },

                get filledFormSummary() {
                    if (!this.hasAppointmentForm || !this.appointmentFormSchema || !Array.isArray(this.appointmentFormSchema.fields)) {
                        return [];
                    }
                    const items = [];
                    for (const f of this.appointmentFormSchema.fields) {
                        const raw = this.appointmentFormValues ? this.appointmentFormValues[f.name] : null;
                        if (raw === null || raw === undefined || raw === '' || (Array.isArray(raw) && raw.length === 0)) continue;
                        let display = '';
                        if (f.type === 'select-user-by-role' && Array.isArray(f.user_options)) {
                            const vals = Array.isArray(raw) ? raw.map(String) : [String(raw)];
                            display = vals.map(v => f.user_options.find(u => String(u.id) === v)?.name || v).join('، ');
                        } else if (Array.isArray(raw)) {
                            display = raw.join('، ');
                        } else {
                            display = String(raw);
                        }
                        items.push({ label: f.label || f.name, value: display });
                    }
                    return items;
                },

                getFormSelectOptions(field) {
                    if (!field) return [];
                    if (!Array.isArray(field._uiOptions)) {
                        field._uiOptions = (field.options || []).map(opt => ({ value: String(opt), label: String(opt) }));
                    }
                    return field._uiOptions;
                },

                getFormUserOptions(field) {
                    if (!field) return [];
                    if (!Array.isArray(field._uiUserOptions)) {
                        field._uiUserOptions = (field.user_options || []).map(u => ({ value: String(u.id), label: String(u.name) }));
                    }
                    return field._uiUserOptions;
                },

                rebuildClientDropdownOptions() {
                    const list = [];
                    const seen = new Set();
                    const pushClient = (c) => {
                        if (!c || c.id === undefined || c.id === null) return;
                        const id = String(c.id);
                        if (seen.has(id)) return;
                        seen.add(id);
                        const parts = [];
                        if (c.phone) parts.push(c.phone);
                        if (c.national_code) parts.push('کد ملی: ' + c.national_code);
                        list.push({
                            value: id,
                            label: c.full_name || ('#' + id),
                            initial: (c.full_name || '•').trim().charAt(0),
                            subtitle: parts.join(' • ') || null,
                            badge: c.case_number ? ('پرونده: ' + c.case_number) : null,
                            phone: c.phone || null,
                            email: c.email || null,
                            raw: c,
                        });
                    };
                    if (this.selectedClientObject) pushClient(this.selectedClientObject);
                    (this.clients || []).forEach(pushClient);
                    this.clientDropdownOptions = list;
                },

                rebuildServiceDropdownOptions() {
                    const list = [];
                    const seen = new Set();
                    const pushService = (s) => {
                        if (!s || s.id === undefined || s.id === null) return;
                        const id = String(s.id);
                        if (seen.has(id)) return;
                        seen.add(id);
                        const priceText = this.formatServicePrice(s.base_price);
                        const subParts = [];
                        if (s.category_name) subParts.push(s.category_name);
                        if (s.appointment_form_id) subParts.push('فرم اختصاصی');
                        list.push({
                            value: id,
                            label: s.name || ('#' + id),
                            initial: (s.name || 'س').trim().charAt(0),
                            subtitle: subParts.join(' • ') || null,
                            badge: priceText || null,
                            raw: s,
                        });
                    };
                    if (this.selectedService) pushService(this.selectedService);
                    (this.services || []).forEach(pushService);
                    this.serviceDropdownOptions = list;
                },

                getServiceSearchUrl() {
                    const base = this.flow === 'PROVIDER_FIRST'
                        ? `{{ route('user.booking.appointments.wizard.services') }}`
                        : `{{ route('user.booking.appointments.wizard.all-services') }}`;
                    const params = new URLSearchParams();
                    if (this.flow === 'PROVIDER_FIRST' && this.providerId) {
                        params.set('provider_id', this.providerId);
                    }
                    if (this.categoryId) {
                        params.set('category_id', this.categoryId);
                    }
                    const qs = params.toString();
                    return qs ? `${base}?${qs}` : base;
                },

                onClientDropdownOption(opt) {
                    if (opt && opt.raw) {
                        this.selectClient(opt.raw);
                    }
                },

                onClientDropdownChanged(val) {
                    const nextId = val ? String(val) : '';
                    if (!nextId) {
                        if (this.clientId) this.clearSelectedClient();
                        return;
                    }
                    if (nextId === String(this.clientId)) return;
                    const found = (this.clients || []).find(c => String(c.id) === nextId);
                    if (found) {
                        this.selectClient(found);
                    } else {
                        this.clientId = nextId;
                    }
                },

                onServiceDropdownOption(opt) {
                    if (opt && opt.raw) {
                        if (!this.services.find(s => String(s.id) === String(opt.raw.id))) {
                            this.services = [opt.raw, ...(this.services || [])];
                            this.rebuildServiceDropdownOptions();
                        }
                        this.selectService(opt.raw, false);
                    }
                },

                onServiceDropdownChanged(val) {
                    const nextId = val ? String(val) : '';
                    if (!nextId) {
                        this.serviceId = '';
                        this.selectedService = null;
                        this.hasAppointmentForm = false;
                        this.resetCalendarAndSlots();
                        this.resetAppointmentForm();
                        return;
                    }
                    if (nextId === String(this.serviceId)) return;
                    const found = (this.services || []).find(s => String(s.id) === nextId);
                    this.serviceId = nextId;
                    if (found) {
                        this.selectService(found, false);
                    } else {
                        this.onServiceSelected();
                    }
                },

                canProceedCurrentStep() {
                    if (this.step === 1) return Boolean(this.clientId);
                    if (this.step === 2) {
                        return this.flow === 'PROVIDER_FIRST' ? Boolean(this.providerId) : Boolean(this.serviceId);
                    }
                    if (this.step === 3) {
                        return Boolean(this.providerId && this.serviceId);
                    }
                    if (this.step === 4) {
                        if (!this.dateLocal) return false;
                        if (this.isCustomScheduleEnabled()) {
                            return Boolean(this.manualStartTime && this.manualEndTime);
                        }
                        return Boolean(this.selectedSlotKey && this.$refs.startUtcInput?.value && this.$refs.endUtcInput?.value);
                    }
                    if (this.step === 5 && this.hasAppointmentForm) {
                        return true;
                    }
                    return true;
                },

                isStepCompleted(stepNum) {
                    return this.step > stepNum;
                },

                isStepActive(stepNum) {
                    return this.step === stepNum;
                },

                isStepUpcoming(stepNum) {
                    return this.step < stepNum;
                },

                init() {
                    const now = new Date();
                    const formatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                        year: 'numeric',
                        month: 'numeric'
                    });
                    const parts = formatter.formatToParts(now);
                    const y = parts.find(p => p.type === 'year').value;
                    const m = parts.find(p => p.type === 'month').value;

                    // Convert Persian digits to English digits if necessary
                    this.calendarYear = parseInt(y.replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)));
                    this.calendarMonth = parseInt(m.replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)));

                    // Initialize fixedProvider if available
                    if (this.fixedProvider) {
                        this.providerId = String(this.fixedProvider.id || '');
                        this.providers = [this.fixedProvider];
                        this.onProviderSelected();
                    } else if (this.flow === 'PROVIDER_FIRST') {
                        this.fetchProviders(true);
                    } else {
                        this.fetchCategories();
                    }

                    // Check URL params for preselection
                    const urlParams = new URLSearchParams(window.location.search);
                    const qClientId = urlParams.get('client_id');
                    const qWaitlistId = urlParams.get('waitlist_id');
                    if (qClientId) {
                        this.clientId = String(qClientId);
                    }
                    if (qWaitlistId) {
                        this.waitlistId = String(qWaitlistId);
                    }

                    // Start with client selection (step 1)
                    this.step = 1;

                    if (this.preselectedClient) {
                        this.selectClient(this.preselectedClient);
                    } else if (this.clientId) {
                        this.fetchClientById(this.clientId);
                    }

                    if (this.isQueueEnabled) {
                        this.fetchWaitlist().then(() => {
                            if (this.waitlistId) {
                                const entry = this.waitlist.find(w => String(w.id) === String(this.waitlistId));
                                if (entry) {
                                    this.selectWaitlistEntry(entry);
                                }
                            }
                        });
                    }

                    window.addEventListener('client-quick-saved', (e) => {
                        const newId = e?.detail?.clientId;
                        this.showQuickClientModal = false;
                        if (!newId) return;

                        this.clientSearch = '';
                        this.waitlistId = '';
                        this.selectedWaitlistObject = null;
                        this.fetchClientById(newId);
                    });

                    this.$watch('manualStartTime', () => this.calculateEndTime());
                    this.$watch('clientId', () => {
                        this.fetchClientPlans();
                        this.fetchClientSchedule();
                    });
                    if (this.clientId) {
                        this.fetchClientPlans();
                        this.fetchClientSchedule();
                    }
                },

                // ---------------- providers/services/categories ----------------

                get groupedServices() {
                    const items = Array.isArray(this.services) ? this.services : [];

                    const getCatInfo = (s) => {
                        if (!s) return { name: '', order: 0 };
                        let name = '';
                        let order = Number(s.category_sort_order ?? 0);

                        if (typeof s.category_name === 'string' && s.category_name.trim()) {
                            name = s.category_name.trim();
                        } else if (s.category && typeof s.category.name === 'string' && s.category.name.trim()) {
                            name = s.category.name.trim();
                            if (s.category.sort_order !== undefined && s.category.sort_order !== null) {
                                order = Number(s.category.sort_order);
                            }
                        }

                        const cid = s.category_id ?? null;
                        if (Array.isArray(this.categories) && this.categories.length) {
                            const found = this.categories.find(c => (cid && String(c.id) === String(cid)) || (name && c.name === name));
                            if (found) {
                                if (!name && typeof found.name === 'string') name = found.name.trim();
                                if (found.sort_order !== undefined && found.sort_order !== null) {
                                    order = Number(found.sort_order);
                                }
                            }
                        }
                        return { name, order };
                    };

                    const groups = new Map();
                    for (const s of items) {
                        const { name: cat, order } = getCatInfo(s);
                        const key = cat ? `cat:${cat}` : 'cat:__none__';
                        if (!groups.has(key)) groups.set(key, {
                            key,
                            title: cat || 'بدون دسته',
                            order: cat ? order : 999999,
                            items: []
                        });
                        groups.get(key).items.push(s);
                    }

                    const arr = Array.from(groups.values());
                    arr.sort((a, b) => {
                        if (a.key === 'cat:__none__') return 1;
                        if (b.key === 'cat:__none__') return -1;
                        if (a.order !== b.order) {
                            return (a.order || 0) - (b.order || 0);
                        }
                        return (a.title || '').localeCompare(b.title || '', 'fa');
                    });
                    for (const g of arr) {
                        g.items.sort((x, y) => {
                            const orderX = Number(x.sort_order ?? 0);
                            const orderY = Number(y.sort_order ?? 0);
                            if (orderX !== orderY) {
                                return orderX - orderY;
                            }
                            return (x.name || '').localeCompare(y.name || '', 'fa');
                        });
                    }
                    return arr;
                },

                get totalServicesCount() {
                    return Array.isArray(this.services) ? this.services.length : 0;
                },

                getCategoryServicesCount(cat) {
                    if (!Array.isArray(this.services)) return 0;
                    const cid = String(cat.id);
                    return this.services.filter(s => String(s.category_id) === cid || s.category_name === cat.name).length;
                },

                async selectCategoryFilter(catId) {
                    this.categoryId = catId ? String(catId) : '';
                    if (!this.categoryId && (this.serviceSearch || '').trim().length < 2) {
                        if (this._servicesAbort) this._servicesAbort.abort();
                        this.services = [];
                        this.serviceLoading = false;
                        return;
                    }
                    this.serviceDropdownOpen = true;
                    await this.onServiceSearchInput();
                },

                async onServiceSearchInput() {
                    if (this.flow === 'SERVICE_FIRST') {
                        await this.fetchServicesForServiceFirst();
                    } else {
                        await this.fetchServicesForProvider();
                    }
                },

                clearSelectedService() {
                    this.serviceId = '';
                    this.selectedService = null;
                    this.serviceSearch = '';
                    this.services = [];
                    this.serviceDropdownOpen = false;
                    this.hasAppointmentForm = false;
                    this.resetCalendarAndSlots();
                    this.resetAppointmentForm();
                    this.rebuildServiceDropdownOptions();
                },

                formatServicePrice(val) {
                    if (val === null || val === undefined || val === '') return null;
                    const num = Number(val);
                    if (isNaN(num) || num <= 0) return 'رایگان';
                    return num.toLocaleString('fa-IR') + ' ' + (this.currencyLabel || 'تومان');
                },

                slotCapacityDisplay(slot) {
                    if (!slot) return this.defaultSlotCapacity;
                    if (slot.remaining_capacity !== null && slot.remaining_capacity !== undefined) {
                        return slot.remaining_capacity;
                    }
                    if (slot.capacity_per_slot !== null && slot.capacity_per_slot !== undefined && Number(slot
                        .capacity_per_slot) > 0) {
                        return slot.capacity_per_slot;
                    }
                    return this.defaultSlotCapacity;
                },

                async fetchProviders(autoSelect = true) {
                    if (this._providersAbort) this._providersAbort.abort();
                    this._providersAbort = new AbortController();
                    this.providerLoading = true;
                    const params = new URLSearchParams({
                        q: this.providerSearch || ''
                    });
                    if (this.flow === 'SERVICE_FIRST' && this.serviceId) {
                        params.set('service_id', this.serviceId);
                    }

                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.providers') }}?` + params
                            .toString(), {
                            headers: { 'Accept': 'application/json' },
                            signal: this._providersAbort.signal
                        });
                        const json = await res.json();
                        this.providers = json.data || [];

                        // انتخاب خودکار در صورت وجود تنها ۱ ارائه‌دهنده
                        if (autoSelect && this.providers.length === 1 && !this.providerId) {
                            await this.selectProvider(this.providers[0], false);
                        }
                    } catch (e) {
                        if (e?.name !== 'AbortError') console.error(e);
                    } finally {
                        this.providerLoading = false;
                    }
                },

                async fetchCategories() {
                    const params = new URLSearchParams();
                    if (this.providerId) {
                        params.set('provider_id', this.providerId);
                    }
                    const qs = params.toString();
                    const res = await fetch(`{{ route('user.booking.appointments.wizard.categories') }}` + (qs ? `?${qs}` : ''), {
                        headers: { 'Accept': 'application/json' }
                    });
                    const json = await res.json();
                    this.categories = json.data || [];
                },

                async fetchServicesForProvider(force = false) {
                    if (!this.providerId) return;
                    const q = (this.serviceSearch || '').trim();
                    if (!force && q.length < 2 && !this.categoryId) {
                        if (this._servicesAbort) this._servicesAbort.abort();
                        this.services = [];
                        this.serviceLoading = false;
                        return;
                    }
                    if (this._servicesAbort) this._servicesAbort.abort();
                    const ctrl = new AbortController();
                    this._servicesAbort = ctrl;
                    this.serviceLoading = true;
                    const params = new URLSearchParams({
                        provider_id: this.providerId,
                        q: q,
                    });
                    if (this.categoryId) params.set('category_id', this.categoryId);

                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.services') }}?` + params.toString(), {
                            headers: { 'Accept': 'application/json' },
                            signal: ctrl.signal
                        });
                        const json = await res.json();
                        this.services = json.data || [];
                        this.rebuildServiceDropdownOptions();
                    } catch (e) {
                        if (e?.name === 'AbortError') return;
                        console.error(e);
                    } finally {
                        if (this._servicesAbort === ctrl) {
                            this.serviceLoading = false;
                        }
                    }
                },

                async fetchAllActiveServices(force = false) {
                    const q = (this.serviceSearch || '').trim();
                    if (!force && q.length < 2 && !this.categoryId) {
                        if (this._servicesAbort) this._servicesAbort.abort();
                        this.services = [];
                        this.serviceLoading = false;
                        return;
                    }
                    if (this._servicesAbort) this._servicesAbort.abort();
                    const ctrl = new AbortController();
                    this._servicesAbort = ctrl;
                    this.serviceLoading = true;
                    const params = new URLSearchParams({ q: q });
                    if (this.categoryId) params.set('category_id', this.categoryId);

                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.all-services') }}?` + params.toString(), {
                            headers: { 'Accept': 'application/json' },
                            signal: ctrl.signal
                        });
                        const json = await res.json();
                        this.services = json.data || [];
                        this.rebuildServiceDropdownOptions();
                    } catch (e) {
                        if (e?.name === 'AbortError') return;
                        console.error(e);
                    } finally {
                        if (this._servicesAbort === ctrl) {
                            this.serviceLoading = false;
                        }
                    }
                },

                async fetchServicesForServiceFirst(force = false) {
                    await this.fetchAllActiveServices(force);
                },

                async selectProvider(p, autoGo = false) {
                    this.providerId = String(p?.id ?? '');
                    if (autoGo) {
                        if (this.step === 2 && this.flow === 'PROVIDER_FIRST') {
                            this.step = this.serviceId ? 4 : 3;
                        } else if (this.step === 3 && this.flow === 'SERVICE_FIRST') {
                            this.step = 4;
                        }
                    }
                    await this.onProviderSelected();
                    if (this.step === 4 && this.serviceId && this.providerId) {
                        this.loadCalendar();
                    }
                },

                async onProviderSelected() {
                    if (this.flow === 'PROVIDER_FIRST') {
                        const waitlistServiceId = this.selectedWaitlistObject?.service_id ? String(this.selectedWaitlistObject.service_id) : (this.serviceId ? String(this.serviceId) : '');
                        this.categoryId = '';
                        this.serviceSearch = '';
                        this.serviceDropdownOpen = false;
                        this.serviceId = waitlistServiceId;
                        this.services = [];
                        this.categories = [];
                        this.resetCalendarAndSlots();

                        await this.fetchCategories();

                        if (this.serviceId) {
                            await this.fetchServicesForProvider(true);
                            await this.onServiceSelected();
                        }
                        return;
                    }
                    this.resetCalendarAndSlots();
                },

                async selectService(s, autoGo = false) {
                    this.serviceId = String(s?.id ?? '');
                    this.selectedService = s || this.services.find(item => String(item.id) === String(this.serviceId)) || null;
                    this.rebuildServiceDropdownOptions();
                    if (autoGo) {
                        if (this.step === 2 && this.flow === 'SERVICE_FIRST') {
                            if (this.fixedProvider && this.fixedProvider.id && !this.providerId) {
                                this.providerId = String(this.fixedProvider.id);
                            }
                            this.step = this.providerId ? 4 : 3;
                        } else if (this.step === 3 && this.flow === 'PROVIDER_FIRST') {
                            this.step = 4;
                        }
                    }
                    await this.onServiceSelected();
                    if (this.step === 4 && this.serviceId && this.providerId) {
                        this.loadCalendar();
                    }
                },

                async onServiceSelected() {
                    const matched = this.services.find(s => String(s.id) === String(this.serviceId));
                    if (matched) this.selectedService = matched;
                    this.rebuildServiceDropdownOptions();
                    this.resetCalendarAndSlots();
                    this.resetAppointmentForm();

                    if (this.selectedService && this.selectedService.payment_mode === 'REQUIRED') {
                        this.status = 'PENDING_PAYMENT';
                    } else {
                        this.status = 'CONFIRMED';
                    }

                    const tasks = [];
                    if (this.flow === 'SERVICE_FIRST') {
                        tasks.push(this.fetchProviders());
                    }

                    this.hasAppointmentForm = Boolean(this.selectedService && this.selectedService.appointment_form_id);
                    if (this.hasAppointmentForm) {
                        tasks.push(this.fetchAppointmentForm(this.selectedService.appointment_form_id));
                    }
                    if (tasks.length) {
                        await Promise.all(tasks);
                    }
                },

                syncCategoriesFromServices() {
                    if (this.flow !== 'SERVICE_FIRST') return;
                    const map = new Map();
                    for (const s of (this.services || [])) {
                        const id = s.category_id ?? null;
                        const name = s.category_name ?? null;
                        const sort_order = Number(s.category_sort_order ?? 0);
                        if (!id || !name) continue;
                        if (!map.has(String(id))) {
                            map.set(String(id), {
                                id,
                                name,
                                sort_order
                            });
                        }
                    }
                    this.categories = Array.from(map.values()).sort((a, b) => {
                        if ((a.sort_order || 0) !== (b.sort_order || 0)) {
                            return (a.sort_order || 0) - (b.sort_order || 0);
                        }
                        return (a.name || '').localeCompare(b.name || '', 'fa');
                    });
                },

                resetCalendarAndSlots() {
                    this.dateLocal = '';
                    this.calendarDays = [];
                    this.slots = [];
                    this.selectedSlotKey = '';
                    this.manualStartTime = '';
                    this.manualEndTime = '';
                    this.manualDuration = '';
                    if (this.$refs.startUtcInput) this.$refs.startUtcInput.value = '';
                    if (this.$refs.endUtcInput) this.$refs.endUtcInput.value = '';
                },

                resetAppointmentForm() {
                    this.appointmentFormSchema = null;
                    this.appointmentFormValues = {};
                    this.hasAppointmentForm = false;
                },

                preset: 'none',
                upperJawIds: [1,2,3,4,5,6,7,8,9,10,11,12,13,14],
                lowerJawIds: [15,16,17,18,19,20,21,22,23,24,25,26,27,28],

                selectJaw(type) {
                    const fieldName = this.appointmentFormSchema?.fields?.find(f => f.type === 'tooth_number')?.name || 'tooth_numbers';
                    if (this.preset === type) { this.resetTeeth(); return; }
                    this.preset = type;
                    this.appointmentFormValues[fieldName] = type === 'upper' ? [...this.upperJawIds] : [...this.lowerJawIds];
                },

                selectAllTeeth() {
                    const fieldName = this.appointmentFormSchema?.fields?.find(f => f.type === 'tooth_number')?.name || 'tooth_numbers';
                    if (this.preset === 'all') { this.resetTeeth(); return; }
                    this.preset = 'all';
                    this.appointmentFormValues[fieldName] = [...this.upperJawIds, ...this.lowerJawIds];
                },

                resetTeeth() {
                    const fieldName = this.appointmentFormSchema?.fields?.find(f => f.type === 'tooth_number')?.name || 'tooth_numbers';
                    this.appointmentFormValues[fieldName] = [];
                    this.preset = 'none';
                },

                getToothLabel(id) {
                    const mapping = {
                        1:  { num: 7, pos: 'UR' }, 2:  { num: 6, pos: 'UR' }, 3:  { num: 5, pos: 'UR' }, 4:  { num: 4, pos: 'UR' },
                        5:  { num: 3, pos: 'UR' }, 6:  { num: 2, pos: 'UR' }, 7:  { num: 1, pos: 'UR' },
                        8:  { num: 1, pos: 'UL' }, 9:  { num: 2, pos: 'UL' }, 10: { num: 3, pos: 'UL' }, 11: { num: 4, pos: 'UL' },
                        12: { num: 5, pos: 'UL' }, 13: { num: 6, pos: 'UL' }, 14: { num: 7, pos: 'UL' },
                        15: { num: 7, pos: 'LR' }, 16: { num: 6, pos: 'LR' }, 17: { num: 5, pos: 'LR' }, 18: { num: 4, pos: 'LR' },
                        19: { num: 3, pos: 'LR' }, 20: { num: 2, pos: 'LR' }, 21: { num: 1, pos: 'LR' },
                        22: { num: 1, pos: 'LL' }, 23: { num: 2, pos: 'LL' }, 24: { num: 3, pos: 'LL' }, 25: { num: 4, pos: 'LL' },
                        26: { num: 5, pos: 'LL' }, 27: { num: 6, pos: 'LL' }, 28: { num: 7, pos: 'LL' }
                    };
                    return mapping[id] ?? { num: id, pos: 'UR' };
                },

                getQuadrantClasses(id) {
                    const tooth = this.getToothLabel(id);
                    switch(tooth.pos) {
                        case 'UR': return '!border-l-4 !border-b-4 !border-cyan-600 dark:!border-cyan-600';
                        case 'UL': return '!border-r-4 !border-b-4 !border-cyan-600 dark:!border-cyan-600';
                        case 'LR': return '!border-l-4 !border-t-4 !border-cyan-600 dark:!border-cyan-600';
                        case 'LL': return '!border-r-4 !border-t-4 !border-cyan-600 dark:!border-cyan-600';
                        default:   return '';
                    }
                },

                getQuadrantTeeth(teethArray, pos) {
                    return (teethArray || []).map(Number).filter(t => this.getToothLabel(t).pos === pos).sort((a,b) => a - b);
                },

                get groupedTeeth() {
                    const fieldName = this.appointmentFormSchema?.fields?.find(f => f.type === 'tooth_number')?.name || 'tooth_numbers';
                    const vals = this.appointmentFormValues[fieldName] || [];
                    const sorted = [...vals].sort((a, b) => {
                        const posOrder = { 'UR': 1, 'UL': 2, 'LR': 3, 'LL': 4 };
                        return posOrder[this.getToothLabel(a).pos] - posOrder[this.getToothLabel(b).pos];
                    });
                    const groups = { 'UR': [], 'UL': [], 'LR': [], 'LL': [] };
                    sorted.forEach(t => groups[this.getToothLabel(t).pos].push(t));
                    return Object.entries(groups).filter(([key, val]) => val.length > 0);
                },

                toggle(toothId) {
                    const fieldName = this.appointmentFormSchema?.fields?.find(f => f.type === 'tooth_number')?.name || 'tooth_numbers';
                    if (!Array.isArray(this.appointmentFormValues[fieldName])) {
                        this.appointmentFormValues[fieldName] = [];
                    }
                    const idx = this.appointmentFormValues[fieldName].indexOf(toothId);
                    if (idx > -1) {
                        this.appointmentFormValues[fieldName].splice(idx, 1);
                    } else {
                        this.appointmentFormValues[fieldName].push(toothId);
                    }
                    this.preset = 'none';
                },

                is(toothId) {
                    const fieldName = this.appointmentFormSchema?.fields?.find(f => f.type === 'tooth_number')?.name || 'tooth_numbers';
                    const vals = this.appointmentFormValues[fieldName];
                    const isSelected = Array.isArray(vals) && vals.includes(toothId);
                    let cls = isSelected ? 'tooth-path tooth-selected' : 'tooth-path tooth-unselected';
                    if (this.clientToothPlans && this.clientToothPlans[toothId]) {
                        cls += ' !stroke-emerald-500 !stroke-[2.5px]';
                    }
                    return cls;
                },

                async fetchAppointmentForm(formId) {
                    this.appointmentFormSchema = null;
                    this.appointmentFormValues = {};
                    if (!formId) return;

                    const params = new URLSearchParams({
                        form_id: formId
                    });
                    const res = await fetch(`{{ route('user.booking.appointments.wizard.form') }}?` + params.toString(), {
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    const json = await res.json();
                    const schema = json.data?.schema_json || null;
                    if (!schema || !Array.isArray(schema.fields)) {
                        this.appointmentFormSchema = {
                            fields: []
                        };
                        return;
                    }

                    this.appointmentFormSchema = schema;
                    const authUserId = @json(auth()->id());
                    for (const field of schema.fields) {
                        if (field.type === 'select' && Array.isArray(field.options)) {
                            field._uiOptions = field.options.map(opt => ({ value: String(opt), label: String(opt) }));
                        }
                        if (field.type === 'select-user-by-role' && Array.isArray(field.user_options)) {
                            field._uiUserOptions = field.user_options.map(u => ({ value: String(u.id), label: String(u.name) }));
                        }
                        if (field.type === 'checkbox' || field.type === 'tooth_number' || (field.type === 'select-user-by-role' && field.multiple)) {
                            this.appointmentFormValues[field.name] = [];
                        } else {
                            this.appointmentFormValues[field.name] = '';
                        }

                        if (field.type === 'select-user-by-role' && field.lock_current_if_role && authUserId && Array.isArray(field.user_options)) {
                            const isMatch = field.user_options.some(u => Number(u.id) === Number(authUserId));
                            if (isMatch) {
                                this.appointmentFormValues[field.name] = field.multiple ? [authUserId] : authUserId;
                            }
                        }
                    }

                    if (this.selectedWaitlistObject?.appointment_form_response_json && typeof this.selectedWaitlistObject.appointment_form_response_json === 'object') {
                        for (const [k, v] of Object.entries(this.selectedWaitlistObject.appointment_form_response_json)) {
                            this.appointmentFormValues[k] = v;
                        }
                    }
                },

                // ---------------- calendar ----------------

                get monthLabel() {
                    const monthName = this.persianMonths[this.calendarMonth - 1] || 'نامشخص';
                    return `${monthName} ${this.calendarYear}`;
                },

                get calendarCells() {
                    const days = this.calendarDays || [];
                    if (!days.length) return [];

                    const first = days[0].local_date;
                    const firstDate = new Date(first + 'T00:00:00');
                    const persianWeekdayIndex = (firstDate.getDay() + 1) % 7;

                    const cells = [];
                    for (let i = 0; i < persianWeekdayIndex; i++) {
                        cells.push({
                            key: `ph-${i}`,
                            is_placeholder: true
                        });
                    }

                    for (const d of days) {
                        cells.push({
                            key: d.local_date,
                            is_placeholder: false,
                            day: d
                        });
                    }

                    while (cells.length % 7 !== 0) {
                        cells.push({
                            key: `ph-end-${cells.length}`,
                            is_placeholder: true
                        });
                    }

                    return cells;
                },
                async loadCalendar() {
                    if (!this.serviceId || !this.providerId) return;

                    this.calendarLoading = true;
                    const params = new URLSearchParams({
                        service_id: this.serviceId,
                        provider_id: this.providerId,
                        year: this.calendarYear,
                        month: this.calendarMonth
                    });

                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.calendar') }}?` + params
                            .toString(), {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        const json = await res.json();
                        this.calendarDays = json.data || [];
                    } finally {
                        this.calendarLoading = false;
                    }
                },

                prevMonth() {
                    this.calendarMonth--;
                    if (this.calendarMonth < 1) {
                        this.calendarMonth = 12;
                        this.calendarYear--;
                    }
                    this.loadCalendar();
                },

                nextMonth() {
                    this.calendarMonth++;
                    if (this.calendarMonth > 12) {
                        this.calendarMonth = 1;
                        this.calendarYear++;
                    }
                    this.loadCalendar();
                },

                async selectDay(day) {
                    if (day.is_closed || !day.has_available_slots) return;
                    this.dateLocal = day.local_date;
                    this.slots = [];
                    this.selectedSlotKey = '';
                    this.manualStartTime = '';
                    this.manualEndTime = '';
                    if (this.selectedWaitlistObject?.duration_minutes) {
                        this.manualDuration = this.selectedWaitlistObject.duration_minutes;
                    } else if (this.selectedService?.duration_min) {
                        this.manualDuration = this.selectedService.duration_min;
                    } else {
                        this.manualDuration = '';
                    }
                    if (this.$refs.startUtcInput) this.$refs.startUtcInput.value = '';
                    if (this.$refs.endUtcInput) this.$refs.endUtcInput.value = '';
                    if (this.step === 4 && !this.isCustomScheduleEnabled()) {
                        await this.fetchSlots();
                    }
                },

                isPreferredDay(localDate) {
                    if (!this.selectedWaitlistObject || !this.selectedWaitlistObject.preferred_date || !localDate) return false;
                    try {
                        const dd = new Date(localDate + 'T00:00:00');
                        const formatter = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                            year: 'numeric',
                            month: '2-digit',
                            day: '2-digit'
                        });
                        const parts = formatter.formatToParts(dd);
                        const y = parts.find(p => p.type === 'year').value.replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
                        const m = parts.find(p => p.type === 'month').value.replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
                        const d = parts.find(p => p.type === 'day').value.replace(/[۰-۹]/g, d => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d));
                        const formattedJalali = `${y}/${m.padStart(2, '0')}/${d.padStart(2, '0')}`;
                        
                        const prefClean = String(this.selectedWaitlistObject.preferred_date).replace(/[-\\]/g, '/');
                        return formattedJalali === prefClean || `${y}/${parseInt(m)}/${parseInt(d)}` === prefClean;
                    } catch(e) {
                        return false;
                    }
                },

                dayBtnClass(d) {
                    const isSelected = this.dateLocal && this.dateLocal === d.local_date;
                    const isPref = this.isPreferredDay(d.local_date);
                    const isAbsent = this.clientScheduleEnabled && this.isClientAbsentOnDate(d.local_date);
                    const isClientPref = this.clientScheduleEnabled && this.isClientPreferredDay(d.local_date);

                    if (!d.is_closed && !d.has_available_slots)
                        return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/30 dark:text-amber-200 dark:border-amber-800';
                    if (d.is_closed)
                        return 'bg-gray-100 text-gray-400 border-gray-200 dark:bg-gray-800 dark:text-gray-500 dark:border-gray-700';
                    if (isSelected)
                        return 'bg-indigo-50 text-indigo-700 border-indigo-500 dark:bg-indigo-950/40 dark:text-indigo-200 dark:border-indigo-500 shadow-sm';
                    if (d.capacity_per_day !== null && d.remaining_day_capacity === 0)
                        return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/30 dark:text-amber-200 dark:border-amber-800';
                    if (isPref)
                        return 'bg-amber-50/60 dark:bg-amber-950/20 text-gray-800 dark:text-gray-100 border-amber-400 dark:border-amber-500 ring-2 ring-amber-300/40 hover:bg-amber-50 dark:hover:bg-amber-900/30';
                    if (isAbsent)
                        return 'border-rose-300 dark:border-rose-700/80 bg-rose-50/20 dark:bg-rose-950/10 text-gray-700 dark:text-gray-200 hover:bg-rose-50/50 dark:hover:bg-rose-950/20';
                    return 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/70';
                },

                toPersianDayNumber(localDate) {
                    const dd = new Date(localDate + 'T00:00:00');
                    return dd.toLocaleDateString('fa-IR-u-ca-persian', {
                        day: 'numeric'
                    });
                },

                // ---------------- history ----------------
                async openHistoryModal(localDate) {
                    this.historyModalDate = localDate;
                    this.showHistoryModal = true;
                    this.historyModalItems = [];
                    this.historyModalStats = {};
                    this.historyModalSuggestedTime = null;
                    this.historyModalLoading = true;

                    const params = new URLSearchParams({
                        service_id: this.serviceId,
                        provider_id: this.providerId,
                        date_local: localDate
                    });

                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.history') }}?` + params.toString(), {
                            headers: { 'Accept': 'application/json' }
                        });
                        const json = await res.json();
                        this.historyModalItems = json.data || [];
                        this.historyModalStats = json.stats || {};
                        this.historyModalSuggestedTime = json.suggested_time || null;
                    } catch (e) {
                        console.error('Failed to fetch history', e);
                    } finally {
                        this.historyModalLoading = false;
                    }
                },

                closeHistoryModal() {
                    this.showHistoryModal = false;
                },

                // ---------------- slots ----------------

                async fetchSlots() {
                    if (!this.serviceId || !this.providerId || !this.dateLocal) return;

                    this.slotsLoading = true;
                    this.slotsError = '';
                    this.slots = [];

                    const params = new URLSearchParams({
                        service_id: this.serviceId,
                        provider_id: this.providerId,
                        from_local_date: this.dateLocal,
                        to_local_date: this.dateLocal,
                        viewer_timezone: @json(config('booking.timezones.display_default')),
                    });

                    try {
                        const res = await fetch('{{ url('/api/booking/availability/slots') }}?' + params.toString(), {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) throw new Error('خطا در دریافت اسلات‌ها (کد ' + res.status + ')');
                        const json = await res.json();
                        this.slots = json.data || [];
                    } catch (e) {
                        this.slotsError = e.message || 'خطای ناشناخته در دریافت اسلات‌ها';
                    } finally {
                        this.slotsLoading = false;
                    }
                },

                isSlotDisabled(slot) {
                    if (!slot) return false;
                    if (slot.sync_blocked) return true;
                    if (slot.remaining_capacity !== null && slot.remaining_capacity !== undefined && Number(slot.remaining_capacity) <= 0) {
                        return true;
                    }
                    return false;
                },

                async selectSlot(slot) {
                    if (this.isSlotDisabled(slot)) return;
                    this.selectedSlotKey = slot.start_at_utc;
                    if (this.$refs.startUtcInput) this.$refs.startUtcInput.value = slot.start_at_utc;
                    if (this.$refs.endUtcInput) this.$refs.endUtcInput.value = slot.end_at_utc;
                    if (this.step === 4) {
                        await this.next();
                    }
                },

                clearSlotSelection() {
                    this.selectedSlotKey = '';
                    if (this.$refs.startUtcInput) this.$refs.startUtcInput.value = '';
                    if (this.$refs.endUtcInput) this.$refs.endUtcInput.value = '';
                },

                calculateEndTime() {
                    this.clearSlotSelection();
                    if (!this.manualStartTime || !this.manualDuration) return;

                    const parts = this.manualStartTime.split(':');
                    if (parts.length !== 2) return;

                    const h = parseInt(parts[0]);
                    const m = parseInt(parts[1]);
                    const dur = parseInt(this.manualDuration);

                    if (isNaN(h) || isNaN(m) || isNaN(dur)) return;

                    let totalMinutes = h * 60 + m + dur;
                    totalMinutes = totalMinutes % 1440;

                    const endH = Math.floor(totalMinutes / 60);
                    const endM = totalMinutes % 60;

                    this.manualEndTime = `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`;
                },

                isCustomScheduleEnabled() {
                    const serviceForced = Boolean(this.selectedService && this.selectedService.custom_schedule_enabled);
                    return serviceForced || this.manualModeActive;
                },

                formatTime(isoString) {
                    const d = new Date(isoString);
                    return d.toLocaleTimeString('fa-IR', {
                        hour: '2-digit',
                        minute: '2-digit'
                    });
                },

                // ---------------- clients ----------------

                get selectedClient() {
                    if (!this.clientId) return null;
                    // Return stored client object if available
                    if (this.selectedClientObject && String(this.selectedClientObject.id) === String(this.clientId)) {
                        return this.selectedClientObject;
                    }
                    // Try to find in current clients array
                    if (this.clients && this.clients.length > 0) {
                        const found = this.clients.find(c => String(c.id) === String(this.clientId));
                        if (found) {
                            this.selectedClientObject = found;
                            return found;
                        }
                    }
                    return null;
                },

                get selectedClientName() {
                    const client = this.selectedClient;
                    return client ? client.full_name : '';
                },

                get selectedClientPhone() {
                    const client = this.selectedClient;
                    if (!client) return '';
                    const parts = [];
                    if (client.phone) parts.push(client.phone);
                    if (client.national_code) parts.push(`کد ملی: ${client.national_code}`);
                    if (client.case_number) parts.push(`پرونده: ${client.case_number}`);
                    return parts.join(' • ');
                },

                get selectedClientEmail() {
                    const client = this.selectedClient;
                    return client && client.email ? client.email : '';
                },

                selectClient(client) {
                    this.clientId = String(client.id);
                    this.selectedClientObject = client;
                    this.waitlistId = '';
                    this.selectedWaitlistObject = null;
                    if (!this.clients.find(c => String(c.id) === String(client.id))) {
                        this.clients = [client, ...this.clients];
                    }
                    this.clientSearch = '';
                    this.rebuildClientDropdownOptions();
                },

                async selectWaitlistEntry(item) {
                    this.waitlistId = String(item.id);
                    this.selectedWaitlistObject = item;
                    this.clientId = String(item.client_id);
                    this.selectedClientObject = {
                        id: item.client_id,
                        full_name: item.client_name,
                        phone: item.client_phone,
                        national_code: item.client_national_code,
                        case_number: item.client_case_number,
                        email: item.client_email,
                    };
                    this.rebuildClientDropdownOptions();
                    if (item.service_id) {
                        this.serviceId = String(item.service_id);
                    }
                    if (item.provider_user_id) {
                        this.providerId = String(item.provider_user_id);
                    }
                    if (item.duration_minutes) {
                        this.manualDuration = item.duration_minutes;
                    }
                    if (item.appointment_form_response_json && typeof item.appointment_form_response_json === 'object') {
                        this.appointmentFormValues = { ...item.appointment_form_response_json };
                    }
                    if (item.notes && !this.notes) {
                        this.notes = item.notes;
                    }

                    if (this.flow === 'PROVIDER_FIRST') {
                        if (this.providerId) {
                            await Promise.all([this.fetchCategories(), this.fetchServicesForProvider(Boolean(this.serviceId))]);
                        }
                    } else if (this.flow === 'SERVICE_FIRST') {
                        await Promise.all([this.fetchCategories(), this.fetchAllActiveServices(Boolean(this.serviceId))]);
                        if (this.serviceId) {
                            await this.fetchProviders(false);
                        }
                    }

                    if (this.serviceId) {
                        await this.onServiceSelected();
                    }
                },

                clearSelectedClient() {
                    this.clientId = '';
                    this.selectedClientObject = null;
                    this.waitlistId = '';
                    this.selectedWaitlistObject = null;
                    this.clientSearch = '';
                    this.clients = [];
                    this.clientDropdownOpen = false;
                    this.rebuildClientDropdownOptions();
                },

                async fetchClientById(id) {
                    if (!id) return;
                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.clients') }}?client_id=${encodeURIComponent(id)}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const json = await res.json();
                        if (json.data && json.data.length > 0) {
                            this.selectClient(json.data[0]);
                        }
                    } catch (e) {
                        console.error(e);
                    }
                },

                async fetchWaitlist() {
                    if (!this.isQueueEnabled) return;
                    this.waitlistLoading = true;
                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.waitlist') }}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        const json = await res.json();
                        this.waitlist = json.data || [];
                    } catch(e) {
                        console.error('Failed to fetch waitlist:', e);
                    } finally {
                        this.waitlistLoading = false;
                    }
                },

                async fetchClients() {
                    const q = (this.clientSearch || '').trim();
                    if (q.length < 2) {
                        if (this._clientsAbort) {
                            this._clientsAbort.abort();
                        }
                        this.clients = [];
                        this.clientLoading = false;
                        return;
                    }
                    if (this._clientsAbort) {
                        this._clientsAbort.abort();
                    }
                    const ctrl = new AbortController();
                    this._clientsAbort = ctrl;
                    this.clientLoading = true;
                    const params = new URLSearchParams({ q });
                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.clients') }}?` + params.toString(), {
                            headers: { 'Accept': 'application/json' },
                            signal: ctrl.signal
                        });
                        const json = await res.json();
                        this.clients = json.data || [];
                        this.rebuildClientDropdownOptions();
                    } catch (e) {
                        if (e?.name === 'AbortError') return;
                        console.error(e);
                    } finally {
                        if (this._clientsAbort === ctrl) {
                            this.clientLoading = false;
                        }
                    }
                },

                // ---------------- wizard navigation ----------------

                next() {
                    if (this.step === 1) {
                        if (!this.clientId) return alert('لطفاً {{ $clientLabel }} را انتخاب کنید.');
                        if (this.flow === 'PROVIDER_FIRST') {
                            if (this.providerId) {
                                this.step = this.serviceId ? 4 : 3;
                                if (!this.categories || this.categories.length === 0) {
                                    this.fetchCategories();
                                }
                                if (this.serviceId) {
                                    if (!this.services || this.services.length === 0) {
                                        this.fetchServicesForProvider(true).then(() => {
                                            if (this.step === 4) this.loadCalendar();
                                        });
                                    } else if (this.step === 4) {
                                        this.loadCalendar();
                                    }
                                }
                                return;
                            }
                            this.step = 2;
                            if (!this.fixedProvider && (!this.providers || this.providers.length === 0)) {
                                this.fetchProviders(true);
                            }
                            return;
                        } else {
                            if (this.serviceId) {
                                this.step = (this.fixedProvider || this.providerId) ? 4 : 3;
                                if (!this.services || this.services.length === 0) {
                                    this.fetchAllActiveServices(true).then(() => this.onServiceSelected());
                                }
                                if (!this.fixedProvider && !this.providerId && (!this.providers || this.providers.length === 0)) {
                                    this.fetchProviders(false);
                                }
                                if (this.step === 4) this.loadCalendar();
                                return;
                            }
                            this.step = 2;
                            if (!this.categories || this.categories.length === 0) {
                                this.fetchCategories();
                            }
                            return;
                        }
                    }

                    if (this.step === 2) {
                        if (this.flow === 'PROVIDER_FIRST') {
                            if (!this.providerId) return alert('لطفاً {{ config('booking.labels.provider') }} را انتخاب کنید.');
                            const targetStep = this.serviceId ? 4 : 3;
                            this.step = targetStep;
                            if (!this.categories || this.categories.length === 0) {
                                this.fetchCategories();
                            }
                            if (this.serviceId) {
                                if (!this.services || this.services.length === 0) {
                                    this.fetchServicesForProvider(true).then(() => {
                                        if (this.step === 4) this.loadCalendar();
                                    });
                                } else if (targetStep === 4) {
                                    this.loadCalendar();
                                }
                            }
                            return;
                        }
                        if (this.flow === 'SERVICE_FIRST') {
                            if (!this.serviceId) return alert('لطفاً سرویس را انتخاب کنید.');
                            const targetStep = (this.fixedProvider || this.providerId) ? 4 : 3;
                            this.step = targetStep;
                            if (!this.fixedProvider && (!this.providers || this.providers.length === 0)) {
                                this.fetchProviders(false);
                            }
                            if (targetStep === 4) this.loadCalendar();
                            return;
                        }
                    }

                    if (this.step === 3) {
                        if (!this.providerId) return alert('لطفاً {{ config('booking.labels.provider') }} را انتخاب کنید.');
                        if (!this.serviceId) return alert('لطفاً سرویس را انتخاب کنید.');
                        this.step = 4;
                        if (this.flow === 'PROVIDER_FIRST' && (!this.services || this.services.length === 0)) {
                            this.onProviderSelected().then(() => this.loadCalendar());
                        } else {
                            this.loadCalendar();
                        }
                        return;
                    }

                    if (this.step === 4) {
                        if (!this.dateLocal) return alert('لطفاً یک روز قابل رزرو انتخاب کنید.');
                        if (this.isCustomScheduleEnabled()) {
                            if (!this.manualStartTime || !this.manualEndTime) {
                                return alert('لطفاً ساعت شروع و پایان را وارد کنید.');
                            }
                        } else if (!this.$refs.startUtcInput.value || !this.$refs.endUtcInput.value) {
                            return alert('لطفاً یک اسلات زمانی را انتخاب کنید.');
                        }

                        if (this.hasAppointmentForm) {
                            this.prepareAppointmentFormJson();
                        }
                    }

                    if (this.step === 5 && this.hasAppointmentForm) {
                        this.prepareAppointmentFormJson();
                    }

                    if (this.step < this.totalSteps) {
                        this.step++;
                    }
                },

                prev() {
                    if (this.step > 1) this.step--;
                },

                async initCalendarIfReady() {
                    if (this.serviceId && this.providerId) {
                        await this.loadCalendar();
                    }
                },

                handleSubmit(e) {
                    if (e) {
                        e.preventDefault();
                        e.stopPropagation();
                    }

                    console.log('handleSubmit called', {
                        isSubmitting: this.isSubmitting,
                        serviceId: this.serviceId,
                        providerId: this.providerId,
                        dateLocal: this.dateLocal,
                        clientId: this.clientId,
                        step: this.step,
                        finalStep: this.finalStep
                    });

                    if (this.isSubmitting) {
                        console.log('Already submitting, returning');
                        return false;
                    }

                    if (!this.serviceId || !this.providerId) {
                        alert('سرویس/{{ config('booking.labels.provider') }} ناقص است.');
                        return false;
                    }
                    if (!this.dateLocal) {
                        alert('روز انتخاب نشده است.');
                        return false;
                    }
                    if (this.isCustomScheduleEnabled()) {
                        if (!this.manualStartTime || !this.manualEndTime) {
                            alert('لطفاً ساعت شروع و پایان را وارد کنید.');
                            return false;
                        }
                    } else {
                        if (!this.$refs.startUtcInput || !this.$refs.startUtcInput.value || !this.$refs.endUtcInput || !this
                            .$refs.endUtcInput.value) {
                            alert('لطفاً یک اسلات زمانی را انتخاب کنید.');
                            return false;
                        }
                    }
                    if (!this.clientId) {
                        alert('لطفاً {{ $clientLabel }} را انتخاب کنید.');
                        return false;
                    }

                    console.log('All validations passed, preparing form...');
                    this.prepareAppointmentFormJson();
                    this.isSubmitting = true;

                    if (this.$refs.realForm) {
                        console.log('Submitting form...');
                        this.$refs.realForm.submit();
                    } else {
                        console.error('Form reference not found');
                        this.isSubmitting = false;
                        alert('خطا: فرم یافت نشد. لطفاً صفحه را رفرش کنید.');
                    }

                    return false;
                },

                prepareAppointmentFormJson() {
                    if (this.selectedService && this.selectedService.appointment_form_id && this.appointmentFormSchema) {
                        this.$refs.formJsonInput.value = JSON.stringify(this.appointmentFormValues || {});
                    } else {
                        this.$refs.formJsonInput.value = '';
                    }
                },

                async fetchClientPlans() {
                    if (!this.clientId) {
                        this.clientToothPlans = {};
                        return;
                    }
                    try {
                        const res = await fetch(`/user/booking/cure/client-plans/${this.clientId}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const json = await res.json();
                        if (json.success) {
                            this.clientToothPlans = json.tooth_treatments || {};
                        } else {
                            this.clientToothPlans = {};
                        }
                    } catch(e) {
                        console.error('Failed to fetch client plans:', e);
                        this.clientToothPlans = {};
                    }
                },

                // ---------------- client weekly schedule & availability ----------------
                async fetchClientSchedule() {
                    if (!this.clientScheduleEnabled || !this.clientId) {
                        this.clientSchedule = null;
                        return;
                    }
                    this.clientScheduleLoading = true;
                    try {
                        const res = await fetch(`{{ route('user.booking.appointments.wizard.client-schedule') }}?client_id=${this.clientId}`, {
                            headers: { 'Accept': 'application/json' }
                        });
                        const json = await res.json();
                        if (json.success && json.data) {
                            this.clientSchedule = {
                                ...json.data,
                                has_schedule: true,
                                has_custom_schedule: Boolean(json.has_custom_schedule ?? json.data?.has_custom_schedule ?? false)
                            };
                        } else {
                            this.clientSchedule = null;
                        }
                    } catch(e) {
                        console.error('Failed to fetch client schedule:', e);
                        this.clientSchedule = null;
                    } finally {
                        this.clientScheduleLoading = false;
                    }
                },

                getDayIndexFromLocalDate(localDate) {
                    if (!localDate) return -1;
                    try {
                        const dd = new Date(localDate + 'T00:00:00');
                        const jsDay = dd.getDay(); // 0 is Sun, 6 is Sat
                        // 0: Sat, 1: Sun, 2: Mon, 3: Tue, 4: Wed, 5: Thu, 6: Fri
                        const mapping = { 6: 0, 0: 1, 1: 2, 2: 3, 3: 4, 4: 5, 5: 6 };
                        return mapping[jsDay] ?? -1;
                    } catch(e) {
                        return -1;
                    }
                },

                getClientDaySchedule(localDate) {
                    if (!this.clientSchedule || !this.clientSchedule.weekly_schedule) return null;
                    const idx = this.getDayIndexFromLocalDate(localDate);
                    if (idx < 0) return null;
                    return this.clientSchedule.weekly_schedule[idx] ?? null;
                },

                isClientAbsentOnDate(localDate) {
                    if (!this.clientSchedule || !this.clientSchedule.temporary_absence || !this.clientSchedule.temporary_absence.active) return false;
                    const abs = this.clientSchedule.temporary_absence;
                    if (!localDate) return false;
                    if (abs.start && abs.end) {
                        return localDate >= abs.start && localDate <= abs.end;
                    }
                    if (abs.start && !abs.end) {
                        return localDate >= abs.start;
                    }
                    if (!abs.start && abs.end) {
                        return localDate <= abs.end;
                    }
                    return false;
                },

                isClientPreferredDay(localDate) {
                    if (!this.clientSchedule || !this.clientSchedule.general_preferences) return false;
                    const prefDays = this.clientSchedule.general_preferences.preferred_days || [];
                    const idx = this.getDayIndexFromLocalDate(localDate);
                    return prefDays.includes(idx);
                },

                toPersianDate(localDate) {
                    if (!localDate) return '';
                    try {
                        const dd = new Date(localDate + 'T00:00:00');
                        return dd.toLocaleDateString('fa-IR-u-ca-persian', {
                            year: 'numeric',
                            month: 'long',
                            day: 'numeric'
                        });
                    } catch(e) {
                        return localDate;
                    }
                },

                extractSlotTime(slot) {
                    if (!slot) return null;
                    let t = slot.start_at_view || slot.start_time_local || '';
                    if (t.includes('T')) {
                        t = t.split('T')[1];
                    }
                    const match = t.match(/(\d{2}:\d{2})/);
                    return match ? match[1] : null;
                },

                isSlotPreferredForClient(slot) {
                    if (!slot || !this.dateLocal || !this.clientSchedule) return false;
                    const daySched = this.getClientDaySchedule(this.dateLocal);
                    if (!daySched || daySched.status !== 'custom' || !Array.isArray(daySched.slots)) return false;

                    const slotTime = this.extractSlotTime(slot);
                    if (!slotTime) return false;

                    return daySched.slots.some(cs => {
                        return cs.type === 'preferred' && slotTime >= cs.start && slotTime <= cs.end;
                    });
                },

                isSlotOutsideClientAvailability(slot) {
                    if (!slot || !this.dateLocal || !this.clientSchedule) return false;
                    if (this.isClientAbsentOnDate(this.dateLocal)) return true;

                    const daySched = this.getClientDaySchedule(this.dateLocal);
                    if (!daySched) return false;

                    if (daySched.status === 'all_day_busy') return true;
                    if (daySched.status === 'all_day_free') return false;

                    if (daySched.status === 'custom' && Array.isArray(daySched.slots) && daySched.slots.length > 0) {
                        const slotTime = this.extractSlotTime(slot);
                        if (!slotTime) return false;

                        const isBusy = daySched.slots.some(cs => cs.type === 'busy' && slotTime >= cs.start && slotTime <= cs.end);
                        if (isBusy) return true;

                        const isAvailable = daySched.slots.some(cs => cs.type !== 'busy' && slotTime >= cs.start && slotTime <= cs.end);
                        return !isAvailable;
                    }
                    return false;
                },

                applyManualSlotTime(start, end) {
                    if (start) this.manualStartTime = start;
                    if (end) this.manualEndTime = end;
                    if (start && end) {
                        try {
                            const [sh, sm] = start.split(':').map(Number);
                            const [eh, em] = end.split(':').map(Number);
                            const diff = (eh * 60 + em) - (sh * 60 + sm);
                            if (diff > 0) {
                                this.manualDuration = diff;
                            }
                        } catch(e) {}
                    }
                    this.clearSlotSelection();
                },

                getManualTimeStatus() {
                    if (!this.dateLocal || !this.clientSchedule) return null;
                    if (this.isClientAbsentOnDate(this.dateLocal)) {
                        return { type: 'danger', message: 'هشدار: مراجع در این تاریخ در بازه مرخصی/عدم حضور قرار دارد.' };
                    }
                    const daySched = this.getClientDaySchedule(this.dateLocal);
                    if (!daySched) return null;
                    if (['all_day_busy', 'busy'].includes(daySched.status)) {
                        return { type: 'danger', message: 'هشدار: مراجع در این روز غیرقابل نوبت‌دهی (مشغول) اعلام شده است.' };
                    }
                    if (!this.manualStartTime) return null;

                    if (['custom', 'specific_hours'].includes(daySched.status) && Array.isArray(daySched.slots) && daySched.slots.length > 0) {
                        const mTime = this.manualStartTime.trim();
                        const isBusy = daySched.slots.some(cs => cs.type === 'busy' && mTime >= cs.start && mTime <= cs.end);
                        if (isBusy) {
                            return { type: 'danger', message: 'هشدار: ساعت انتخابی با بازه عدم امکان (مشغول) مراجع همپوشانی دارد!' };
                        }
                        const isPreferred = daySched.slots.some(cs => cs.type === 'preferred' && mTime >= cs.start && mTime <= cs.end);
                        if (isPreferred) {
                            return { type: 'success', message: 'عالی: ساعت وارد شده در بازه ایده‌آل و ترجیحی مراجع قرار دارد.' };
                        }
                        const isAvailable = daySched.slots.some(cs => cs.type !== 'busy' && mTime >= cs.start && mTime <= cs.end);
                        if (isAvailable) {
                            return { type: 'info', message: 'مناسب: ساعت وارد شده در بازه آزاد مراجع است.' };
                        }
                        return { type: 'warning', message: 'توجه: ساعت وارد شده خارج از بازه‌های آزاد اعلام‌شده مراجع است.' };
                    }

                    if (['all_day_free', 'free'].includes(daySched.status)) {
                        return { type: 'info', message: 'مراجع در این روز تمام وقت آزاد است.' };
                    }

                    return null;
                },
            }
        }
    </script>
@endsection
