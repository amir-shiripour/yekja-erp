@php use Modules\Clients\Entities\Client;use Modules\Settings\Entities\Setting;use Modules\Workflows\Entities\Workflow; @endphp
@extends('layouts.user')
@include('partials.jalali-date-picker')
@php
    $rawDueDaysVal = Setting::where('key', 'installment_due_days')->value('value');
    $decodedDueDays = [];
    if ($rawDueDaysVal) {
        $decoded = json_decode($rawDueDaysVal, true);
        if (is_array($decoded)) {
            $decodedDueDays = array_map('intval', $decoded);
        } elseif (is_string($rawDueDaysVal)) {
            $parts = explode(',', $rawDueDaysVal);
            foreach ($parts as $p) {
                if (is_numeric(trim($p))) $decodedDueDays[] = intval(trim($p));
            }
        }
    }

    $rawRoundingMode = Setting::where('key', 'installment_rounding_mode')->value('value');
    $roundingMode = 'none';
    if ($rawRoundingMode !== null) {
        $decoded = json_decode($rawRoundingMode, true);
        $roundingMode = is_string($decoded) ? $decoded : strval($rawRoundingMode);
    }
    $roundingMode = strtolower(trim($roundingMode));
    if (!in_array($roundingMode, ['none', 'up', 'down'], true)) {
        $roundingMode = 'none';
    }

    $rawRoundingFactor = Setting::where('key', 'installment_rounding_factor')->value('value');
    $roundingFactor = 1000;
    if ($rawRoundingFactor !== null) {
        $decoded = json_decode($rawRoundingFactor, true);
        $roundingFactor = is_numeric($decoded)
            ? intval($decoded)
            : (is_numeric($rawRoundingFactor) ? intval($rawRoundingFactor) : 1000);
    }

    if (is_object($settings)) {
        $settings->installment_due_days = $decodedDueDays;
        $settings->installment_rounding_mode = $roundingMode;
        $settings->installment_rounding_factor = $roundingFactor;
    } elseif (is_array($settings)) {
        $settings['installment_due_days'] = $decodedDueDays;
        $settings['installment_rounding_mode'] = $roundingMode;
        $settings['installment_rounding_factor'] = $roundingFactor;
    }

    $allWorkflows = Workflow::where('is_active', true)->get(['id', 'name']);
    $clientLabel = config('clients.labels.singular', 'مشتری');

    $preloadedClients = $clients ?? [];
    if (empty($preloadedClients) && auth()->check()) {
        $preloadedClients = Client::query()
            ->visibleForUser(auth()->user())
            ->select(['id', 'full_name', 'phone', 'email', 'national_code', 'case_number'])
            ->latest('id')
            ->limit(25)
            ->get()
            ->toArray();
    }
    if (!empty($planJs['client']['id']) && !collect($preloadedClients)->contains(fn ($c) => ($c['id'] ?? null) == $planJs['client']['id'])) {
        array_unshift($preloadedClients, $planJs['client']);
    }

    $pageTitle = $isReadOnly ? 'مشاهده طرح درمان' : ($planJs ? 'ویرایش طرح درمان' : 'ایجاد طرح درمان');
@endphp

@section('title', $pageTitle)

@section('content')
    @include('themes.admin-pro.overrides.booking.user.cure.partials._styles')

    <div
        x-data="treatmentPlanApp(
            @js($servicesJs ?? []),
            @js($planJs ?? null),
            @js($isReadOnly ?? false),
            @js($preloadedClients ?? []),
            @js($settings ?? null),
            @js($installmentTypes ?? []),
            @js($assignableRolesWithUsers ?? []),
            @js($cureStatuses ?? []),
        )"
        x-cloak
        class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 pb-32 md:pb-12"
        dir="rtl"
    >
        @include('themes.admin-pro.overrides.booking.user.cure.partials._header')

        <section x-show="wizardStep === 1" x-transition.opacity.duration.150ms>
            @include('themes.admin-pro.overrides.booking.user.cure.partials._step_patient')
        </section>

        <section x-show="wizardStep === 2" x-transition.opacity.duration.150ms class="space-y-6">
            @include('themes.admin-pro.overrides.booking.user.cure.partials._service_picker')
            @include('themes.admin-pro.overrides.booking.user.cure.partials._dental_workbench')
            @include('themes.admin-pro.overrides.booking.user.cure.partials._plan_items')
        </section>

        <section x-show="wizardStep === 3" x-transition.opacity.duration.150ms>
            @include('themes.admin-pro.overrides.booking.user.cure.partials._financial_settlement')
        </section>

        <section x-show="wizardStep === 4" x-transition.opacity.duration.150ms>
            @include('themes.admin-pro.overrides.booking.user.cure.partials._details_workflows')
        </section>

        <div
            class="sticky bottom-24 md:bottom-6 z-20 bg-white/95 dark:bg-gray-800/95 backdrop-blur-md p-3.5 sm:p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-lg flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button x-show="wizardStep > 1" type="button" @click="prevWizardStep()"
                        class="h-10 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors cursor-pointer shrink-0 whitespace-nowrap">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                    <span>مرحله قبل</span>
                </button>
                <a x-show="wizardStep === 1" href="{{ route('user.booking.cure.index') }}"
                   class="h-10 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors shrink-0 whitespace-nowrap">
                    <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>لیست طرح‌ها</span>
                </a>
            </div>

            <div class="flex items-center gap-2.5 flex-1 sm:flex-initial justify-end">
                <div
                    class="hidden sm:flex items-center gap-2.5 text-xs font-bold text-gray-600 dark:text-gray-300 tabular-nums">
                    <span class="px-2.5 py-1.5 rounded-xl bg-gray-100 dark:bg-gray-700/70">
                        <span x-text="planItems.length"></span> آیتم
                    </span>
                    <span
                        class="px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-black">
                        <span x-text="formatPrice(finalPayable)"></span>
                        <span class="font-bold text-[11px]" x-text="currencyLabel"></span>
                    </span>
                </div>

                <button x-show="wizardStep < 4" type="button" @click="nextWizardStep()"
                        class="flex-1 sm:flex-initial h-10 inline-flex items-center justify-center gap-2 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-black shadow-sm transition-all active:scale-95 cursor-pointer whitespace-nowrap">
                    <span>مرحله بعد</span>
                    <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                         stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>

                @canany(['booking.cure.create', 'booking.cure.edit', 'booking.cure.manage'])
                    @if(!$isReadOnly)
                        <button x-show="wizardStep === 4"
                                type="button"
                                @click="savePlan(status)"
                                :disabled="planItems.length === 0 || !clientId || isSaving || isReadOnly || !hasChanges() || !hasPermissionForCurrentStatus"
                                class="flex-1 sm:flex-initial h-10 inline-flex items-center justify-center gap-2 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-black shadow-sm transition-all active:scale-95 cursor-pointer whitespace-nowrap">
                            <svg x-show="!isSaving" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24"
                                 stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <svg x-show="isSaving" x-cloak class="w-4 h-4 animate-spin shrink-0" fill="none"
                                 viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span
                                x-text="isSaving ? 'در حال ذخیره...' : (existingPlan ? 'بروزرسانی طرح درمان' : 'ذخیره طرح درمان')"></span>
                        </button>
                    @endif
                @endcanany
            </div>
        </div>

        @include('themes.admin-pro.overrides.booking.user.cure.partials._modals')
    </div>

    @include('themes.admin-pro.overrides.booking.user.cure.partials._scripts')
@endsection
