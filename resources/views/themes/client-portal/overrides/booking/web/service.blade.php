@extends('themes.client-portal.booking-layout')

@php
    use Modules\Clients\Entities\ClientSetting;

    $currencyLabel = ($settings->currency_unit ?? 'IRT') === 'IRR' ? 'ریال' : 'تومان';
    $fa = fn ($value) => \Morilog\Jalali\CalendarUtils::convertNumbers((string) $value);
    $bookingStatus = $bookingStatus ?? \App\Tenancy\PublicSite\PublicSiteContext::ACTIVE;
    $bookingStatusMessage = $bookingStatusMessage ?? '';
    $bookingActive = $bookingStatus === \App\Tenancy\PublicSite\PublicSiteContext::ACTIVE;
    // EMPTY only means "no online-enabled provider right now"; the service page
    // stays visible so the visitor can still see the service and providers.
    $bookingBlocked = !in_array($bookingStatus, [\App\Tenancy\PublicSite\PublicSiteContext::ACTIVE, \App\Tenancy\PublicSite\PublicSiteContext::EMPTY], true);

    $basePrice = (float) ($service->base_price ?? 0);
    $servicePrice = (float) ($service->final_price ?? $basePrice);
    $taxAmount = ($settings->tax_enabled && $servicePrice > $basePrice) ? ($servicePrice - $basePrice) : 0;

    $paymentContext = $paymentContext ?? [];
    $availablePaymentMethods = $paymentContext['availablePaymentMethods'] ?? [];
    $paymentSubItems = $paymentContext['paymentSubItems'] ?? [];
    $bankAccounts = $paymentContext['bankAccounts'] ?? [];
    $requiresPayment = (bool) ($paymentContext['requiresPayment'] ?? false);
    $providerAmounts = $paymentContext['providerAmounts'] ?? [];
    $defaultAmount = (float) ($paymentContext['amount'] ?? $servicePrice);
    // Hero shows the final payable amount (provider override + active discount + tax).
    if ($defaultAmount > 0) {
        $servicePrice = $defaultAmount;
    }

    $engine = app(\Modules\Booking\Services\BookingEngine::class);
    $providerLabel = config('booking.labels.provider', 'ارائه‌دهنده');
    $providersLabel = config('booking.labels.providers', 'ارائه‌دهندگان');
    $activeProviders = $service->serviceProviders->where('is_active', true)->values();
    $bookableProviders = $activeProviders->filter(function ($sp) use ($engine, $service) {
        return $engine->isOnlineBookingEnabled($service->id, $sp->provider_user_id);
    })->values();
    $isOnlineEnabled = $bookableProviders->isNotEmpty();

    // Solo mode only when the service has exactly one online-bookable provider.
    // A tenant with only one provider never shows the provider list step.
    $isSoloProvider = $bookableProviders->count() === 1 && $isOnlineEnabled;
    $soloProvider = $isSoloProvider ? $bookableProviders->first() : null;

    // Coming from a provider profile page (?provider=ID): skip the provider
    // step and lock the selected provider for this booking.
    $requestedProviderId = isset($requestedProviderId) ? (string) $requestedProviderId : '';
    $requestedProvider = $requestedProviderId !== ''
        ? $bookableProviders->first(fn ($sp) => (string) $sp->provider_user_id === $requestedProviderId)
        : null;
    $lockedProvider = $soloProvider ?: $requestedProvider;
    $providerLocked = (bool) $lockedProvider;
    $soloProviderId = $providerLocked ? (string) $lockedProvider->provider_user_id : '';
    $soloProviderName = $providerLocked
        ? (optional($lockedProvider->provider)->name ?? optional($lockedProvider->provider)->full_name ?? ('ارائه‌دهنده #' . $lockedProvider->provider_user_id))
        : '';

    $onlineFields = [];
    if ($service->appointmentForm && is_array($service->appointmentForm->schema_json) && $isOnlineEnabled) {
        $onlineFields = array_filter($service->appointmentForm->schema_json['fields'] ?? [], function ($field) {
            return !empty($field['name']) && !empty($field['collect_from_online']);
        });
    }

    $formFieldOptions = function (array $field): array {
        $raw = $field['options'] ?? null;
        if (is_string($raw)) {
            return array_values(array_filter(array_map('trim', explode(',', $raw)), fn ($v) => $v !== ''));
        }
        if (is_array($raw)) {
            return array_values(array_map('strval', $raw));
        }
        return [];
    };
    $rangeBounds = function (array $field) use ($formFieldOptions): array {
        $opts = $formFieldOptions($field);
        if (count($opts) >= 2 && is_numeric($opts[0]) && is_numeric($opts[1]) && (float) $opts[1] > (float) $opts[0]) {
            return [(int) $opts[0], (int) $opts[1]];
        }
        return [0, 10];
    };
    $roleUserOptions = function (array $field): array {
        $role = trim((string) ($field['role'] ?? ''));
        try {
            $query = \App\Models\User::query();
            if ($role !== '' && method_exists($query->getModel(), 'scopeRole')) {
                $query->role($role);
            }
            return $query->orderBy('name')->limit(100)->get(['id', 'name'])
                ->map(fn ($u) => ['value' => (string) $u->id, 'label' => (string) $u->name])->all();
        } catch (\Throwable $e) {
            return [];
        }
    };

    $hasForm = count($onlineFields) > 0;
    $providerStep = $providerLocked ? null : 1;
    $dateStep = $providerLocked ? 1 : 2;
    $timeStep = $dateStep + 1;
    $formStep = $hasForm ? $timeStep + 1 : null;
    $infoStep = ($formStep ?? $timeStep) + 1;
    $paymentStep = $requiresPayment ? $infoStep + 1 : null;
    $totalSteps = $requiresPayment ? $paymentStep : $infoStep;
    $lastStep = $totalSteps;

    $errorStep = 1;
    if ($errors->any()) {
        if ($providerStep && $errors->has('provider_user_id')) {
            $errorStep = $providerStep;
        } elseif ($errors->has('date_local')) {
            $errorStep = $dateStep;
        } elseif ($errors->has('start_at_utc') || $errors->has('end_at_utc')) {
            $errorStep = $timeStep;
        } elseif ($formStep && $errors->has('form_data.*')) {
            $errorStep = $formStep;
        } elseif ($requiresPayment && $errors->hasAny(['payment_method', 'sub_item', 'payer_name', 'payer_mobile', 'tracking_code', 'payment_date', 'receipt_file'])) {
            $errorStep = $paymentStep;
        } elseif ($errors->hasAny(['full_name', 'phone', 'otp_code', 'code']) || $errors->any()) {
            $errorStep = $infoStep;
        } else {
            $errorStep = $lastStep;
        }
    }

    $client = auth('client')->user();
    $otpLength = max(3, min(10, (int) ClientSetting::getValue('auth.otp_length', 5)));
    $guestVerifiedPhone = isset($guestVerifiedPhone) ? (string) $guestVerifiedPhone : '';
    $initialPhone = (string) old('phone', $guestVerifiedPhone);
    $clientFields = isset($clientFields) ? $clientFields : [];

    $providerOptions = $bookableProviders->map(function ($sp) {
        return [
            'value' => (string) $sp->provider_user_id,
            'label' => optional($sp->provider)->name ?? optional($sp->provider)->full_name ?? ('ارائه‌دهنده #' . $sp->provider_user_id),
        ];
    })->values()->all();

    $stepLabels = $providerLocked ? ['تاریخ', 'زمان'] : [$providerLabel, 'تاریخ', 'زمان'];
    if ($hasForm) {
        $stepLabels[] = 'فرم';
    }
    $stepLabels[] = 'اطلاعات';
    if ($requiresPayment) {
        $stepLabels[] = 'پرداخت';
    }

    $providerProfiles = $bookableProviders->mapWithKeys(function ($sp) {
        $u = $sp->provider;
        if (! $u) {
            return [];
        }
        $profile = $u->profile;
        $media = $u->doctorMedia ?? collect();
        $photo = $media->where('type', 'photo')->sortBy('sort_order')->first();
        $insurances = collect($profile?->insurances ?? [])->map(fn ($i) => is_array($i) ? ($i['name'] ?? null) : $i)->filter()->values()->all();
        $experience = $profile?->experience_text ?: ($profile?->experience ?? '');

        return [(string) $sp->provider_user_id => [
            'name' => $u->name ?? $u->full_name ?? '',
            'avatar' => $photo ? asset('storage/' . $photo->file_path) : null,
            'specialty' => $profile?->specialty_text ?? '',
            'medical_number' => $profile?->medical_system_number ?? '',
            'clinic' => $profile?->clinic_name ?? '',
            'city' => trim(implode('، ', array_filter([$profile?->province, $profile?->city]))),
            'experience' => (string) $experience,
            'insurances' => $insurances,
            'profile_url' => route('booking.public.provider', $sp->provider_user_id),
            'photos_count' => $media->where('type', 'photo')->count(),
            'videos_count' => $media->where('type', 'video')->count(),
        ]];
    })->all();

    $requiredFields = collect($onlineFields)
        ->filter(fn ($field) => !empty($field['required']))
        ->map(fn ($field) => ['name' => $field['name'], 'label' => $field['label'] ?? $field['name']])
        ->values()
        ->all();

    $initialMethod = old('payment_method', array_key_first($availablePaymentMethods) ?: '');
    $initialSubItem = old('sub_item', '');

    $bookingConfig = [
        'errorStep' => (int) $errorStep,
        'totalSteps' => (int) $totalSteps,
        'infoStep' => (int) $infoStep,
        'paymentStep' => $paymentStep ? (int) $paymentStep : null,
        'requiresPayment' => $requiresPayment,
        'hasForm' => $hasForm,
        'isAuthenticated' => (bool) $client,
        'otpLength' => $otpLength,
        'verifyOtpUrl' => route('booking.public.verify_otp'),
        'clientFields' => $clientFields,
        'guestVerified' => $guestVerifiedPhone !== '',
        'calendarUrl' => route('booking.public.calendar', $service),
        'slotsUrl' => route('booking.public.slots', $service),
        'earliestUrl' => route('booking.public.earliest', $service),
        'sendOtpUrl' => route('booking.public.send_otp'),
        'hasProvider' => !$providerLocked,
        'providerStep' => $providerStep,
        'dateStep' => (int) $dateStep,
        'timeStep' => (int) $timeStep,
        'formStep' => $formStep ? (int) $formStep : null,
        'csrfToken' => csrf_token(),
        'year' => (int) ($currentJalali['year'] ?? date('Y')),
        'month' => (int) ($currentJalali['month'] ?? date('n')),
        'requiredFields' => $requiredFields,
        'initialProvider' => $providerLocked ? $soloProviderId : (string) old('provider_user_id', ''),
        'initialDate' => (string) old('date_local', ''),
        'initialStart' => (string) old('start_at_utc', ''),
        'initialEnd' => (string) old('end_at_utc', ''),
        'initialFullName' => (string) old('full_name', ''),
        'initialPhone' => $initialPhone,
        'initialOtp' => (string) old('otp_code', ''),
        'providerLabels' => collect($providerOptions)->pluck('label', 'value')->all(),
        'providerProfiles' => $providerProfiles,
        'availableMethods' => array_keys($availablePaymentMethods),
        'subItemsMap' => $paymentSubItems,
        'bankAccountsCount' => count($bankAccounts),
        'providerAmounts' => $providerAmounts,
        'baseAmount' => $defaultAmount,
        'initialMethod' => (string) $initialMethod,
        'initialSubItem' => (string) $initialSubItem,
        'initialPayerName' => (string) old('payer_name', $client?->full_name ?? ''),
        'initialPayerMobile' => (string) old('payer_mobile', $client?->phone ?? ''),
        'initialTrackingCode' => (string) old('tracking_code', ''),
    ];
@endphp

@section('title', 'رزرو ' . $service->name)

@section('content')
    <div class="space-y-4 lg:space-y-6">
        @if($bookingBlocked)
            <x-portal.alert tone="warning" :title="$bookingStatusMessage ?: 'رزرو آنلاین در حال حاضر غیرفعال است.'" role="alert">
                در حال حاضر امکان ثبت نوبت آنلاین برای این سرویس وجود ندارد. لطفاً بعداً تلاش کنید یا با پشتیبانی تماس بگیرید.
            </x-portal.alert>
        @else
            <div x-data="bookingPage(@js($bookingConfig))">
                {{-- Service header + stepper: paired full-width cards with tight spacing --}}
                <div class="space-y-2">
                    <x-portal.detail-hero id="booking-service-title" :title="$service->name" tone="success"
                                          amount-label="هزینه نهایی رزرو"
                                          :amount="$fa(number_format($servicePrice))"
                                          :currency="$currencyLabel"
                                          phone-end phone-amount-end>
                        <x-slot:back>
                            <a href="{{ route('booking.public.index') }}"
                               class="p-2 -m-2 rounded-xl text-gray-400 hover:text-gray-600 hover:bg-gray-100 dark:hover:text-gray-300 dark:hover:bg-gray-800 transition-colors"
                               title="{{ ($settings->user_appointment_flow ?? 'SERVICE_FIRST') === 'PROVIDER_FIRST' && !$providerLocked ? 'بازگشت به لیست ' . $providersLabel : 'بازگشت به لیست خدمات' }}">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                            </a>
                        </x-slot:back>
                        @if($taxAmount > 0)
                            <x-slot:note>
                                شامل {{ $fa(number_format($taxAmount)) }} {{ $currencyLabel }} مالیات بر ارزش افزوده
                            </x-slot:note>
                        @endif
                    </x-portal.detail-hero>

                    <x-portal.card class="p-4">
                        <x-portal.stepper :items="json_encode($stepLabels, JSON_UNESCAPED_UNICODE)" current="step - 1" labeled />
                    </x-portal.card>
                </div>

            @include('partials.mobile-validation')
                <div x-ref="errorSummary" class="mb-4 space-y-3">
                    <div x-show="errors.length > 0" x-cloak>
                        <x-portal.alert tone="danger" title="لطفاً موارد زیر را بررسی کنید" role="alert">
                            <template x-for="(error, index) in errors" :key="index">
                                <span class="block" x-text="error"></span>
                            </template>
                        </x-portal.alert>
                    </div>
                    @if($errors->any())
                        <x-portal.alert tone="danger" title="لطفاً موارد زیر را بررسی کنید" role="alert">
                            @foreach($errors->all() as $error)
                                <span class="block">{{ $error }}</span>
                            @endforeach
                        </x-portal.alert>
                    @endif
                </div>

                @includeIf('partials.jalali-date-picker')
                <form method="POST" action="{{ route('booking.public.book', $service) }}" id="online-booking-form"
                      enctype="multipart/form-data"
                      class="grid gap-4 lg:grid-cols-3 lg:items-start lg:gap-6" x-ref="formTop"
                      @submit="handleSubmit($event)">
                    @csrf
                    <input type="hidden" name="start_at_utc" id="start_at_utc" :value="startAt">
                    <input type="hidden" name="end_at_utc" id="end_at_utc" :value="endAt">
                    <input type="hidden" name="date_local" id="date_local" :value="dateLocal">
                    <input type="hidden" name="payment_method" :value="method">
                    <input type="hidden" name="sub_item" :value="subItem">

                    <div class="space-y-4 lg:col-span-2 lg:space-y-6">
                        @if(! $providerLocked)
                        {{-- Step 1: Provider --}}
                        <x-portal.section :title="'انتخاب ' . $providerLabel" x-show="step === 1">
                            <x-slot:action>
                                <span class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">مرحله ۱</span>
                            </x-slot:action>
                            <p class="mb-4 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                                {{ $providerLabel }} مورد نظر خود را برای این {{ config('booking.labels.service', 'سرویس') }} انتخاب کنید.
                            </p>
                            <label class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">{{ $providerLabel }}</label>
                            <x-portal.combobox name="provider_user_id" id="provider_user_id"
                                               :options="$providerOptions"
                                               :value="(string) old('provider_user_id', '')"
                                               :placeholder="'انتخاب ' . $providerLabel . '...'"
                                               x-model="providerId"
                                               x-on:combo-change="onProviderChange($event.detail)" />

                            <template x-if="providerId && providerProfiles[providerId]">
                                <div class="mt-4 rounded-2xl bg-gray-50 p-4 dark:bg-gray-800">
                                    <div class="flex items-start gap-3">
                                        <template x-if="providerProfiles[providerId].avatar">
                                            <img :src="providerProfiles[providerId].avatar" :alt="providerProfiles[providerId].name"
                                                 class="size-16 shrink-0 rounded-2xl object-cover">
                                        </template>
                                        <template x-if="!providerProfiles[providerId].avatar">
                                            <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-(--portal-tint) text-(--portal-tint-ink)" aria-hidden="true">
                                                <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                            </span>
                                        </template>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <p class="text-sm font-semibold text-gray-900 dark:text-gray-100" x-text="providerProfiles[providerId].name"></p>
                                                <span x-show="providerProfiles[providerId].specialty"
                                                      class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)"
                                                      x-text="providerProfiles[providerId].specialty"></span>
                                            </div>
                                            <div class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-gray-500 dark:text-gray-400">
                                                <span x-show="providerProfiles[providerId].medical_number">شماره نظام پزشکی: <span x-text="providerProfiles[providerId].medical_number"></span></span>
                                                <span x-show="providerProfiles[providerId].clinic" x-text="providerProfiles[providerId].clinic"></span>
                                                <span x-show="providerProfiles[providerId].city" x-text="providerProfiles[providerId].city"></span>
                                                <span x-show="providerProfiles[providerId].experience" x-text="providerProfiles[providerId].experience"></span>
                                            </div>
                                            <div x-show="providerProfiles[providerId].insurances.length" class="mt-2 flex flex-wrap gap-1.5">
                                                <template x-for="ins in providerProfiles[providerId].insurances" :key="ins">
                                                    <span class="rounded-full bg-white px-2.5 py-0.5 text-[10px] text-gray-600 shadow-(--portal-shadow) dark:bg-gray-900 dark:text-gray-300" x-text="ins"></span>
                                                </template>
                                            </div>
                                        </div>
                                        <a :href="providerProfiles[providerId].profile_url"
                                           class="shrink-0 rounded-full bg-white px-3 py-1.5 text-[11px] font-medium text-(--portal-tint-ink) shadow-(--portal-shadow) transition-colors hover:bg-(--portal-tint) dark:bg-gray-900">
                                            پروفایل کامل
                                        </a>
                                    </div>
                                </div>
                            </template>
                        </x-portal.section>
                        @else
                            <input type="hidden" name="provider_user_id" id="provider_user_id" value="{{ $soloProviderId }}">
                            <x-portal.card>
                                <div class="flex items-center gap-3">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-(--portal-tint) text-(--portal-tint-ink)" aria-hidden="true">
                                        <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ $providerLabel }} این {{ config('booking.labels.service', 'سرویس') }}</p>
                                        <p class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $soloProviderName }}</p>
                                    </div>
                                    <a href="{{ route('booking.public.provider', $soloProviderId) }}"
                                       class="shrink-0 rounded-full bg-gray-50 px-3 py-1.5 text-[11px] font-medium text-(--portal-tint-ink) transition-colors hover:bg-(--portal-tint) dark:bg-gray-800">
                                        مشاهده پروفایل
                                    </a>
                                </div>
                            </x-portal.card>
                        @endif

                        {{-- Step 2: Date --}}
                        <x-portal.section title="انتخاب تاریخ" x-show="step === {{ $dateStep }}" x-cloak>
                            <x-slot:action>
                                <span x-show="dateLocal" class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)" x-text="dateLabel"></span>
                            </x-slot:action>
                            <p class="mb-4 text-xs leading-relaxed text-gray-500 dark:text-gray-400">نوع انتخاب زمان را مشخص کنید؛ می‌توانید نزدیک‌ترین زمان خالی را دریافت کنید یا تاریخ دلخواه را از تقویم انتخاب نمایید.</p>

                            <div class="mb-5 flex justify-center">
                                <x-portal.segment class="w-full!" aria-label="نحوه انتخاب زمان">
                                    <x-portal.segment-item active="dateMode === 'earliest'" x-on:click="selectDateMode('earliest')" class="flex-auto!">زودترین زمان خالی</x-portal.segment-item>
                                    <x-portal.segment-item active="dateMode === 'custom'" x-on:click="selectDateMode('custom')" class="flex-auto!">انتخاب تاریخ دلخواه</x-portal.segment-item>
                                </x-portal.segment>
                            </div>

                            {{-- Option 1: nearest available slot --}}
                            <div x-show="dateMode === 'earliest'" class="space-y-3">
                                <div x-show="earliestLoading" class="rounded-2xl bg-gray-50 p-5 text-center text-xs text-gray-500 dark:bg-gray-800 dark:text-gray-400">در حال یافتن زودترین زمان خالی...</div>
                                <div x-show="!earliestLoading && earliestError" x-cloak class="rounded-2xl bg-rose-50 p-5 text-center text-xs font-medium text-rose-600 dark:bg-rose-950/30 dark:text-rose-400" x-text="earliestError"></div>
                                <div x-show="!earliestLoading && !earliestError && earliestSlots.length === 0" x-cloak>
                                    <x-portal.empty-state title="زمان خالی نزدیکی یافت نشد" icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z">
                                        در حال حاضر زمان خالی نزدیکی برای این سرویس وجود ندارد. می‌توانید تاریخ دلخواه را از تقویم انتخاب کنید.
                                    </x-portal.empty-state>
                                </div>
                                <template x-for="slot in earliestSlots" :key="slot.start_at_utc">
                                    <button type="button" @click="pickEarliest(slot)"
                                            class="flex w-full items-center justify-between gap-3 rounded-2xl border border-gray-200 bg-gray-50 p-4 text-start transition-colors hover:border-(--portal-primary) hover:bg-(--portal-tint) focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:border-gray-700 dark:bg-gray-800 dark:hover:bg-gray-700">
                                        <span class="flex min-w-0 flex-col gap-1">
                                            <span class="text-sm font-semibold text-gray-900 dark:text-gray-100" x-text="formatDate(slot.local_date)"></span>
                                            <span class="text-xs text-gray-600 dark:text-gray-300" x-text="buildSlotLabel(slot)"></span>
                                        </span>
                                        <span class="inline-flex h-9 shrink-0 items-center gap-1.5 rounded-full bg-(--portal-primary) px-4 text-[13px] font-semibold text-(--portal-on-primary)">
                                            انتخاب و ادامه
                                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                        </span>
                                    </button>
                                </template>
                            </div>

                            {{-- Option 2: custom date calendar (loaded only after choosing this option) --}}
                            <div x-show="dateMode === 'custom'" x-cloak class="mx-auto max-w-md">
                                <p class="mb-3 text-xs leading-relaxed text-gray-500 dark:text-gray-400">روزهای فعال با رنگ روشن مشخص شده‌اند.</p>
                                <div class="mb-3 flex items-center justify-between rounded-2xl bg-gray-50 p-2 dark:bg-gray-800">
                                    <button type="button" @click="changeMonth(-1)" aria-label="ماه قبل"
                                            class="grid size-10 place-items-center rounded-full bg-white text-gray-700 shadow-(--portal-shadow) transition-colors hover:text-gray-950 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-900 dark:text-gray-200">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                    </button>
                                    <div class="text-sm font-semibold text-gray-900 dark:text-gray-100" x-text="calendarTitle"></div>
                                    <button type="button" @click="changeMonth(1)" aria-label="ماه بعد"
                                            class="grid size-10 place-items-center rounded-full bg-white text-gray-700 shadow-(--portal-shadow) transition-colors hover:text-gray-950 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-900 dark:text-gray-200">
                                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                    </button>
                                </div>

                                <div class="rounded-2xl bg-gray-50 p-3 sm:p-4 dark:bg-gray-800">
                                    <div class="mb-2 grid grid-cols-7 gap-1.5 text-center text-[11px] font-medium text-gray-500 sm:gap-2 dark:text-gray-400">
                                        <span>ش</span><span>ی</span><span>د</span><span>س</span><span>چ</span><span>پ</span><span>ج</span>
                                    </div>
                                    <div class="grid grid-cols-7 gap-1.5 sm:gap-2">
                                        <template x-for="n in calendarLeadingBlanks" :key="'blank-' + n">
                                            <span aria-hidden="true"></span>
                                        </template>
                                        <template x-for="day in calendarDays" :key="day.local_date">
                                            <button type="button" @click="selectDay(day)" :disabled="day.is_closed || !day.has_available_slots"
                                                    class="aspect-square w-full rounded-xl text-sm font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary)"
                                                    :class="dateLocal === day.local_date
                                                        ? 'bg-(--portal-primary) text-(--portal-on-primary) shadow-(--portal-shadow)'
                                                        : (day.is_closed || !day.has_available_slots)
                                                            ? 'cursor-not-allowed bg-white text-gray-300 dark:bg-gray-900 dark:text-gray-600'
                                                            : 'bg-white text-gray-700 hover:bg-(--portal-tint) hover:text-(--portal-tint-ink) dark:bg-gray-900 dark:text-gray-200'"
                                                    x-text="dayNumber(day)"></button>
                                        </template>
                                    </div>
                                    <div x-show="calendarLoading" class="mt-4 text-center text-xs text-gray-500 dark:text-gray-400">در حال دریافت روزهای فعال...</div>
                                    <div x-show="calendarError" class="mt-4 text-center text-xs font-medium text-rose-600 dark:text-rose-400" x-text="calendarError"></div>
                                    <div x-show="!calendarLoading && !calendarError && calendarDays.length === 0" class="mt-4 text-center text-xs text-gray-500 dark:text-gray-400">روز فعالی برای این ماه یافت نشد.</div>
                                </div>
                            </div>
                        </x-portal.section>

                        {{-- Step 3: Time slot --}}
                        <x-portal.section title="انتخاب زمان" x-show="step === {{ $timeStep }}" x-cloak>
                            <x-slot:action>
                                <span x-show="slotLabel" class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)" x-text="slotLabel"></span>
                            </x-slot:action>
                            <p class="mb-4 text-xs leading-relaxed text-gray-500 dark:text-gray-400">زمان‌های خالی برای تاریخ انتخاب‌شده را انتخاب کنید.</p>

                            <div x-show="!dateLocal">
                                <x-portal.empty-state title="ابتدا تاریخ را انتخاب کنید" icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                    برای مشاهده ساعت‌های خالی، از مرحله قبل یک روز را انتخاب کنید.
                                </x-portal.empty-state>
                            </div>
                            <div x-show="dateLocal && slotsLoading" x-cloak class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">در حال یافتن زمان‌های خالی...</div>
                            <div x-show="dateLocal && !slotsLoading && slotsError" x-cloak class="py-6 text-center text-sm font-medium text-rose-600 dark:text-rose-400" x-text="slotsError"></div>
                            <div x-show="dateLocal && !slotsLoading && !slotsError && slots.length === 0" x-cloak>
                                <x-portal.empty-state title="زمان خالی برای این روز یافت نشد" icon="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z">
                                    لطفاً روز دیگری را از مرحله قبل انتخاب کنید.
                                </x-portal.empty-state>
                            </div>
                            <div x-show="dateLocal && !slotsLoading && slots.length > 0" class="grid grid-cols-3 gap-2 sm:grid-cols-4 md:grid-cols-5">
                                <template x-for="slot in slots" :key="slot.start_at_utc">
                                    <button type="button" @click="selectSlot(slot)" :disabled="!isSlotAvailable(slot)"
                                            class="flex min-h-11 flex-col items-center justify-center rounded-2xl border px-2 py-1.5 text-xs font-semibold transition-colors focus-visible:ring-2 focus-visible:ring-(--portal-primary) disabled:cursor-not-allowed disabled:opacity-60 sm:text-sm"
                                            :class="!isSlotAvailable(slot)
                                                ? 'border-gray-200 bg-gray-100 text-gray-400 dark:border-gray-800 dark:bg-gray-900 dark:text-gray-600'
                                                : (isSlotSelected(slot)
                                                    ? 'border-transparent bg-(--portal-primary) text-(--portal-on-primary) shadow-(--portal-shadow)'
                                                    : 'border-gray-200 bg-gray-50 text-gray-700 hover:border-(--portal-primary) dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200')">
                                        <span x-text="formatTime(slot)"></span>
                                        <span x-show="!isSlotAvailable(slot)" class="mt-0.5 block text-[10px] font-normal">تکمیل</span>
                                    </button>
                                </template>
                            </div>
                        </x-portal.section>

                        {{-- Step 4: Dynamic form --}}
                        @if($hasForm)
                            <x-portal.section title="تکمیل فرم اطلاعات" x-show="step === {{ $formStep }}" x-cloak>
                                <x-slot:action>
                                    <span class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">مرحله {{ $fa($formStep) }}</span>
                                </x-slot:action>
                                <p class="mb-4 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                                    موارد درخواستی {{ config('booking.labels.service', 'سرویس') }} را با دقت تکمیل کنید.
                                </p>
                                <div class="space-y-4">
                                    @foreach($onlineFields as $field)
                                        @php
                                            $fName = (string) $field['name'];
                                            $fType = $field['type'] ?? 'text';
                                            $fId = 'form_data_' . $fName;
                                            $fOld = old('form_data.' . $fName);
                                            $fOptions = $formFieldOptions($field);
                                            $fOldMulti = array_map('strval', (array) old('form_data.' . $fName, []));
                                        @endphp
                                        <div>
                                            <label for="{{ $fId }}" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                                {{ $field['label'] ?? $fName }}
                                                @if(!empty($field['required']))<span class="text-rose-500">*</span>@endif
                                            </label>
                                            @if($fType === 'textarea')
                                                <textarea name="form_data[{{ $fName }}]" id="{{ $fId }}" rows="4"
                                                          placeholder="{{ $field['placeholder'] ?? '' }}"
                                                          class="w-full rounded-2xl border-0 bg-gray-100 px-4 py-3 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100">{{ $fOld }}</textarea>
                                            @elseif($fType === 'select')
                                                <x-portal.combobox :name="'form_data[' . $fName . ']'" :id="$fId"
                                                                   :options="$fOptions" :value="(string) $fOld"
                                                                   :placeholder="$field['placeholder'] ?? 'انتخاب کنید...'" />
                                            @elseif($fType === 'radio')
                                                <div class="grid gap-2 sm:grid-cols-2" role="radiogroup">
                                                    @foreach($fOptions as $oi => $opt)
                                                        <label for="{{ $fId }}_{{ $oi }}" class="flex cursor-pointer items-center gap-2.5 rounded-2xl bg-gray-100 px-4 py-3 text-sm text-gray-800 dark:bg-gray-800 dark:text-gray-100">
                                                            <input type="radio" name="form_data[{{ $fName }}]" id="{{ $fId }}_{{ $oi }}" value="{{ $opt }}"
                                                                   class="size-4 shrink-0 accent-(--portal-primary)" @checked((string) $fOld === (string) $opt)>
                                                            <span>{{ $opt }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @elseif($fType === 'checkbox' && !empty($fOptions))
                                                <div class="grid gap-2 sm:grid-cols-2">
                                                    @foreach($fOptions as $oi => $opt)
                                                        <label for="{{ $fId }}_{{ $oi }}" class="flex cursor-pointer items-center gap-2.5 rounded-2xl bg-gray-100 px-4 py-3 text-sm text-gray-800 dark:bg-gray-800 dark:text-gray-100">
                                                            <input type="checkbox" name="form_data[{{ $fName }}][]" id="{{ $fId }}_{{ $oi }}" value="{{ $opt }}"
                                                                   class="size-4 shrink-0 accent-(--portal-primary)" @checked(in_array((string) $opt, $fOldMulti, true))>
                                                            <span>{{ $opt }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @elseif($fType === 'checkbox')
                                                <label for="{{ $fId }}" class="flex cursor-pointer items-center gap-2.5 rounded-2xl bg-gray-100 px-4 py-3 text-sm text-gray-800 dark:bg-gray-800 dark:text-gray-100">
                                                    <input type="checkbox" name="form_data[{{ $fName }}]" id="{{ $fId }}" value="1"
                                                           class="size-4 shrink-0 accent-(--portal-primary)" @checked((string) $fOld === '1')>
                                                    <span>{{ $field['placeholder'] ?? 'بله' }}</span>
                                                </label>
                                            @elseif($fType === 'date')
                                                <x-portal.date-input :name="'form_data[' . $fName . ']'" :id="$fId" :value="(string) $fOld"
                                                                     :placeholder="$field['placeholder'] ?? 'مثلاً: 1403/01/01'" />
                                            @elseif($fType === 'range')
                                                @php [$rMin, $rMax] = $rangeBounds($field); @endphp
                                                <x-portal.slider :name="'form_data[' . $fName . ']'" :id="$fId"
                                                                :value="$fOld !== null && $fOld !== '' ? $fOld : $rMin"
                                                                :min="$rMin" :max="$rMax" />
                                            @elseif($fType === 'select-user-by-role')
                                                <x-portal.combobox :name="'form_data[' . $fName . ']'" :id="$fId"
                                                                   :options="$roleUserOptions($field)" :value="(string) $fOld"
                                                                   :placeholder="$field['placeholder'] ?? 'انتخاب کنید...'" />
                                            @else
                                                <input type="{{ in_array($fType, ['text', 'number', 'email', 'tel', 'time'], true) ? $fType : 'text' }}" name="form_data[{{ $fName }}]" id="{{ $fId }}"
                                                       value="{{ $fOld }}"
                                                       placeholder="{{ $field['placeholder'] ?? '' }}"
                                                       class="h-12 w-full rounded-2xl border-0 bg-gray-100 px-4 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100">
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </x-portal.section>
                        @endif

                        {{-- Client identity step --}}
                        <x-portal.section :title="$requiresPayment ? 'مشخصات و اطلاعات تماس' : 'تایید نهایی و مشخصات'" x-show="step === {{ $infoStep }}" x-cloak>
                            <x-slot:action>
                                <span class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">مرحله {{ $fa($infoStep) }}</span>
                            </x-slot:action>

                            @if($client)
                                <div class="flex flex-col gap-3 rounded-2xl bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:bg-emerald-950/30">
                                    <div class="flex items-center gap-3">
                                        <x-portal.status-icon tone="success" size="tile" />
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $client->full_name }}</p>
                                            <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400" dir="ltr">{{ $client->phone ?? 'بدون شماره' }}</p>
                                        </div>
                                    </div>
                                    <span class="w-fit rounded-full bg-white px-3 py-1 text-[11px] font-medium text-emerald-700 dark:bg-gray-900 dark:text-emerald-300">شما وارد شده‌اید</span>
                                </div>
                            @else
                                <div class="space-y-4">
                                    <div>
                                        <label for="client_phone" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">شماره موبایل <span class="text-rose-500">*</span></label>
                                        <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center">
                                            <div class="relative w-full">
                                                <input type="tel" name="phone" id="client_phone" x-model="phone" @input="onPhoneChange()" autocomplete="tel" inputmode="tel"
                                                       placeholder="09123456789" dir="ltr" :readonly="otpVerified"
                                                       :style="phoneInvalid ? 'box-shadow: 0 0 0 2px #fb7185;' : (window.IrMobile.isValid(phone) ? 'box-shadow: 0 0 0 2px #34d399;' : '')"
                                                       class="h-12 w-full rounded-2xl border-0 bg-gray-100 px-4 pr-10 text-left text-sm font-medium text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) read-only:opacity-70 dark:bg-gray-800 dark:text-gray-100">
                                                <span x-show="window.IrMobile.isValid(phone)" x-cloak class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-emerald-500">
                                                    <svg class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                </span>
                                            </div>
                                            <x-portal.button type="button" variant="secondary" size="md" x-show="!otpSent" x-on:click="sendOtp()" x-bind:disabled="otpSending" class="shrink-0"
                                                             icon="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z">
                                                <span x-text="otpSending ? 'در حال ارسال...' : 'دریافت کد تایید'"></span>
                                            </x-portal.button>
                                        </div>
                                        <p class="mt-2 text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">
                                            کد تایید به این شماره پیامک می‌شود. اگر حساب دارید وارد می‌شوید؛ در غیر این صورت بعد از تایید کد، حساب جدید ساخته می‌شود.
                                        </p>
                                    </div>

                                    <div x-show="otpSent && !otpVerified" x-cloak class="rounded-2xl bg-gray-50 p-4 sm:p-5 dark:bg-gray-800">
                                        <div class="mx-auto w-full max-w-sm space-y-4 text-center">
                                            <div class="space-y-1">
                                                <span class="block text-xs font-semibold text-gray-700 dark:text-gray-300">کد تایید پیامک‌شده <span class="text-rose-500">*</span></span>
                                                <p class="text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">
                                                    کد {{ $fa($otpLength) }} رقمی ارسال‌شده به شماره
                                                    <span dir="ltr" class="font-medium text-gray-700 dark:text-gray-200" x-text="phone"></span>
                                                    را وارد کنید.
                                                </p>
                                            </div>

                                            <div class="space-y-3">
                                                {{-- Rectangular OTP boxes from the shared ui component; x-model syncs with bookingPage.otpCode --}}
                                                <div x-ref="otpInput">
                                                    <x-ui.otp-input :length="$otpLength" :name="'otp_code'" x-model="otpCode"
                                                                    @keydown.enter.prevent="verifyOtp()"
                                                                    class="[&_input]:rounded-lg! [&_input]:h-14! [&_input]:bg-white! dark:[&_input]:bg-gray-900!" />
                                                </div>
                                                <x-portal.button type="button" variant="primary" size="lg" block
                                                                 x-on:click="verifyOtp()" x-bind:disabled="otpVerifying"
                                                                 icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z">
                                                    <span x-text="otpVerifying ? 'در حال بررسی...' : 'تایید کد'"></span>
                                                </x-portal.button>
                                            </div>

                                            <div class="flex items-center justify-center gap-2">
                                                <p x-show="otpCooldown > 0" x-cloak class="text-[11px] text-gray-500 dark:text-gray-400">
                                                    امکان ارسال مجدد کد تا <span class="font-semibold tabular-nums" x-text="otpTimerText"></span> دیگر.
                                                </p>
                                                <button type="button" x-show="otpCooldown <= 0" x-cloak x-on:click="sendOtp()" class="text-[11px] font-medium text-(--portal-tint-ink) hover:underline">ارسال مجدد کد</button>
                                            </div>

                                            @env('local')
                                            <div x-show="devOtp" x-cloak class="flex items-center justify-between gap-2 rounded-2xl border border-dashed border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-700 dark:bg-amber-950/30 dark:text-amber-200">
                                                <span>کد تایید در حالت توسعه:</span>
                                                <span class="font-mono text-base font-bold tracking-widest" dir="ltr" x-text="devOtp"></span>
                                            </div>
                                            @endenv
                                        </div>
                                    </div>

                                    {{-- OTP feedback lives outside the otpSent box so pre-send errors (empty/invalid phone, cooldown, network) are visible.
                                         Plain markup is used instead of x-portal.alert because that component hardcodes x-show="shown" on its root. --}}
                                    <div x-show="otpMessage" x-cloak aria-live="polite" class="space-y-2">
                                        <div x-show="otpMessageType === 'success'" role="status"
                                             class="flex items-start gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs font-medium leading-relaxed text-emerald-700 dark:border-emerald-900/50 dark:bg-emerald-950/30 dark:text-emerald-300">
                                            <svg class="mt-0.5 size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span x-text="otpMessage"></span>
                                        </div>
                                        <div x-show="otpMessageType !== 'success'" role="alert"
                                             class="flex items-start gap-2.5 rounded-2xl border border-rose-200 bg-rose-50 p-3.5 text-xs font-medium leading-relaxed text-rose-700 dark:border-rose-900/50 dark:bg-rose-950/30 dark:text-rose-300">
                                            <svg class="mt-0.5 size-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                            <span x-text="otpMessage"></span>
                                        </div>
                                    </div>

                                    <div x-show="otpVerified && !isNewClient" x-cloak class="flex flex-col gap-3 rounded-2xl bg-emerald-50 p-4 sm:flex-row sm:items-center sm:justify-between dark:bg-emerald-950/30">
                                        <div class="flex items-center gap-3">
                                            <x-portal.status-icon tone="success" size="tile" />
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-semibold text-gray-900 dark:text-gray-100" x-text="verifiedName || 'حساب شما تایید شد'"></p>
                                                <p class="mt-0.5 text-xs text-gray-600 dark:text-gray-400" dir="ltr" x-text="phone"></p>
                                            </div>
                                        </div>
                                        <span class="w-fit rounded-full bg-white px-3 py-1 text-[11px] font-medium text-emerald-700 dark:bg-gray-900 dark:text-emerald-300">شما وارد شده‌اید</span>
                                    </div>

                                    <div x-show="otpVerified && isNewClient" x-cloak class="space-y-4 rounded-2xl bg-gray-50 p-4 dark:bg-gray-800">
                                        <p class="text-xs leading-relaxed text-gray-600 dark:text-gray-300">
                                            این شماره قبلاً ثبت نشده است. با تایید کد، حساب شما ساخته می‌شود؛ لطفاً مشخصات زیر را کامل کنید.
                                        </p>
                                        <div>
                                            <label for="client_full_name" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">نام و نام خانوادگی <span class="text-rose-500">*</span></label>
                                            <input type="text" name="full_name" id="client_full_name" x-model="fullName" autocomplete="name"
                                                   placeholder="مثال: علی محمدی"
                                                   class="h-12 w-full rounded-2xl border-0 bg-white px-4 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-900 dark:text-gray-100">
                                        </div>

                                        @foreach($clientFields as $cf)
                                            @php
                                                $cfId = (string) $cf['id'];
                                                $cfType = $cf['type'] ?? 'text';
                                            @endphp
                                            <div>
                                                <label for="client_data_{{ $cfId }}" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">
                                                    {{ $cf['label'] ?? $cfId }}
                                                    @if(!empty($cf['required']))<span class="text-rose-500">*</span>@endif
                                                </label>
                                                @if($cfType === 'textarea')
                                                    <textarea name="client_data[{{ $cfId }}]" id="client_data_{{ $cfId }}" rows="3" placeholder="{{ $cf['placeholder'] ?? '' }}"
                                                              class="w-full rounded-2xl border-0 bg-white px-4 py-3 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-900 dark:text-gray-100">{{ old('client_data.'.$cfId) }}</textarea>
                                                @elseif($cfType === 'select')
                                                    <x-portal.combobox :name="'client_data[' . $cfId . ']'" :id="'client_data_' . $cfId"
                                                                       :options="$cf['options'] ?? []" :value="(string) old('client_data.'.$cfId, '')" />
                                                @elseif($cfType === 'date')
                                                    <x-portal.date-input :name="'client_data[' . $cfId . ']'" :id="'client_data_' . $cfId" :value="(string) old('client_data.'.$cfId, '')" />
                                                @elseif($cfType === 'radio')
                                                    <div class="grid gap-2 sm:grid-cols-2">
                                                        @foreach($cf['options'] ?? [] as $oi => $opt)
                                                            <label class="flex cursor-pointer items-center gap-2.5 rounded-2xl bg-white px-4 py-3 text-sm text-gray-800 dark:bg-gray-900 dark:text-gray-100">
                                                                <input type="radio" name="client_data[{{ $cfId }}]" value="{{ $opt }}" class="size-4 shrink-0 accent-(--portal-primary)" @checked(old('client_data.'.$cfId) == $opt)>
                                                                <span>{{ $opt }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @elseif($cfType === 'checkbox' && !empty($cf['options']))
                                                    <div class="grid gap-2 sm:grid-cols-2">
                                                        @foreach($cf['options'] as $opt)
                                                            <label class="flex cursor-pointer items-center gap-2.5 rounded-2xl bg-white px-4 py-3 text-sm text-gray-800 dark:bg-gray-900 dark:text-gray-100">
                                                                <input type="checkbox" name="client_data[{{ $cfId }}][]" value="{{ $opt }}" class="size-4 shrink-0 accent-(--portal-primary)" @checked(in_array((string) $opt, array_map('strval', (array) old('client_data.'.$cfId, [])), true))>
                                                                <span>{{ $opt }}</span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                @elseif($cfType === 'checkbox')
                                                    <label class="flex cursor-pointer items-center gap-2.5 rounded-2xl bg-white px-4 py-3 text-sm text-gray-800 dark:bg-gray-900 dark:text-gray-100">
                                                        <input type="checkbox" name="client_data[{{ $cfId }}]" value="1" class="size-4 shrink-0 accent-(--portal-primary)" @checked((string) old('client_data.'.$cfId) === '1')>
                                                        <span>{{ $cf['placeholder'] ?? 'بله' }}</span>
                                                    </label>
                                                @else
                                                    <input type="{{ in_array($cfType, ['text', 'number', 'email', 'tel'], true) ? $cfType : 'text' }}" name="client_data[{{ $cfId }}]" id="client_data_{{ $cfId }}"
                                                           value="{{ old('client_data.'.$cfId) }}" placeholder="{{ $cf['placeholder'] ?? '' }}"
                                                           class="h-12 w-full rounded-2xl border-0 bg-white px-4 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-900 dark:text-gray-100">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </x-portal.section>

                        {{-- Payment step: method selection (gateway / card-to-card / other active methods) --}}
                        @if($requiresPayment)
                            <x-portal.section title="پرداخت" x-show="step === {{ $paymentStep }}" x-cloak>
                                <x-slot:action>
                                    <span class="rounded-full bg-(--portal-tint) px-2.5 py-0.5 text-[11px] font-medium text-(--portal-tint-ink)">مرحله {{ $fa($paymentStep) }}</span>
                                </x-slot:action>

                                <div class="space-y-5">
                                    <div class="rounded-2xl bg-gray-50 p-4 dark:bg-gray-800">
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="text-xs text-gray-500 dark:text-gray-400">مبلغ قابل پرداخت</span>
                                            <span class="flex items-center gap-2">
                                                <button type="button" @click="copyAmount()" aria-label="کپی مبلغ" title="کپی مبلغ"
                                                        class="relative grid size-6 place-items-center rounded-full bg-white text-gray-600 shadow-(--portal-shadow) transition-colors hover:text-gray-900 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-700 dark:text-gray-300">
                                                    <x-portal.copy-icon on="copiedKey === 'amount'" />
                                                </button>
                                                <span class="text-xl font-semibold tabular-nums text-gray-900 dark:text-gray-100" x-text="paymentAmount"></span>
                                                <span class="text-xs text-gray-500 dark:text-gray-400">{{ $currencyLabel }}</span>
                                            </span>
                                        </div>
                                    </div>

                                    <div class="space-y-2.5">
                                        <p id="pay-method-label" class="text-sm font-semibold text-gray-900 dark:text-gray-100">انتخاب روش پرداخت</p>
                                        @if(empty($availablePaymentMethods))
                                            <x-portal.empty-state role="status" title="هیچ روش پرداختی فعال نیست"
                                                                  icon="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636">
                                                پرداخت این نوبت فعلاً ممکن نیست. لطفاً با مجموعه تماس بگیرید.
                                            </x-portal.empty-state>
                                        @else
                                            @include('themes.client-portal.partials.pay-methods', ['availablePaymentMethods' => $availablePaymentMethods])
                                        @endif
                                    </div>

                                    @if(!empty($bankAccounts))
                                        <div x-show="method === 'transfer'" x-cloak class="space-y-4">
                                            @include('themes.client-portal.partials.pay-bank-picker', ['bankAccounts' => $bankAccounts])
                                        </div>
                                    @endif

                                    <div x-show="method !== 'online'" x-cloak class="space-y-4">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">ثبت مشخصات واریز و تصویر رسید</p>
                                        @include('themes.client-portal.partials.pay-amount-row', ['currencyLabel' => $currencyLabel])

                                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                            <div>
                                                <label for="payer_name" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">نام و نام خانوادگی واریزکننده</label>
                                                <input type="text" name="payer_name" id="payer_name" value="{{ old('payer_name', $client?->full_name ?? '') }}"
                                                       placeholder="نام صاحب حساب واریزکننده"
                                                       class="h-12 w-full rounded-2xl border-0 bg-gray-100 px-4 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500">
                                            </div>
                                            <div>
                                                <label for="payer_mobile" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">شماره تماس واریزکننده</label>
                                                <input type="text" name="payer_mobile" id="payer_mobile" value="{{ old('payer_mobile', $client?->phone ?? '') }}"
                                                       dir="ltr" inputmode="tel" placeholder="09123456789"
                                                       class="h-12 w-full rounded-2xl border-0 bg-gray-100 px-4 text-left text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500">
                                            </div>
                                            <div>
                                                <label for="tracking_code" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">شماره پیگیری / کد ارجاع</label>
                                                <input type="text" name="tracking_code" id="tracking_code" value="{{ old('tracking_code') }}"
                                                       dir="ltr" placeholder="مثال: 7654321"
                                                       class="h-12 w-full rounded-2xl border-0 bg-gray-100 px-4 text-sm text-gray-900 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100 dark:placeholder:text-gray-500">
                                            </div>
                                            <div>
                                                <label for="payment_date" class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">تاریخ واریز</label>
                                                <x-portal.date-input name="payment_date" id="payment_date" :value="old('payment_date', jdate()->format('Y/m/d'))" placeholder="1402/05/20" />
                                            </div>
                                            <div class="sm:col-span-2">
                                                <span class="mb-1.5 block text-xs font-medium text-gray-700 dark:text-gray-300">تصویر یا فایل فیش واریزی <span class="text-rose-500">*</span></span>
                                                <x-portal.drop-zone name="receipt_file" id="receipt_file" accept="image/*,.pdf"
                                                                    title="فیش را اینجا رها کنید" hint="فرمت‌های مجاز: JPG, PNG, PDF (حداکثر ۱۰ مگابایت)" />
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </x-portal.section>
                        @endif

                        {{-- Desktop navigation: original button design, no enclosing box --}}
                        <div class="hidden items-center justify-between gap-3 lg:flex">
                            <x-portal.button variant="secondary" size="lg" x-show="step > 1" x-on:click="prev()"
                                             icon="M14 5l7 7m0 0l-7 7m7-7H3">مرحله قبل</x-portal.button>
                            <div class="flex-1"></div>
                            <x-portal.button size="lg" x-show="step < totalSteps" x-on:click="next()"
                                             icon="M10 19l-7-7m0 0l7-7m-7 7h18">مرحله بعدی</x-portal.button>
                            <x-portal.button size="lg" type="submit" x-show="step === totalSteps" x-bind:disabled="submitting || (requiresPayment && !method)"
                                             icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z">
                                <span x-text="submitting ? 'در حال ثبت...' : submitLabel"></span>
                            </x-portal.button>
                        </div>

                        {{-- Phone navigation --}}
                        <x-portal.action-bar>
                            <x-portal.button variant="secondary" size="md" class="flex-1" x-show="step > 1" x-on:click="prev()"
                                             icon="M14 5l7 7m0 0l-7 7m7-7H3">قبلی</x-portal.button>
                            <x-portal.button class="flex-1" size="md" x-show="step < totalSteps" x-on:click="next()"
                                             icon="M10 19l-7-7m0 0l7-7m-7 7h18">مرحله بعدی</x-portal.button>
                            <x-portal.button class="flex-1" size="md" type="submit" x-show="step === totalSteps" x-bind:disabled="submitting || (requiresPayment && !method)">
                                <span x-text="submitting ? 'در حال ثبت...' : submitLabel"></span>
                            </x-portal.button>
                        </x-portal.action-bar>
                    </div>

                    {{-- Summary sidebar --}}
                    <aside class="space-y-4 lg:sticky lg:top-24">
                        <x-portal.section title="خلاصه رزرو">
                            <dl class="space-y-1">
                                <x-portal.fact label="سرویس">{{ $service->name }}</x-portal.fact>
                                <x-portal.fact label="{{ config('booking.labels.provider', 'ارائه‌دهنده') }}"><span x-text="providerLabel"></span></x-portal.fact>
                                <x-portal.fact label="تاریخ"><span x-text="dateLabel || 'انتخاب نشده'"></span></x-portal.fact>
                                <x-portal.fact label="ساعت"><span x-text="slotLabel || 'انتخاب نشده'"></span></x-portal.fact>
                            </dl>
                            <dl class="mt-2 border-t border-gray-100 pt-2 dark:border-gray-800">
                                <x-portal.total-row :label="$requiresPayment ? 'مبلغ قابل پرداخت' : 'هزینه رزرو'" tone="due"><span x-text="paymentAmount"></span> {{ $currencyLabel }}</x-portal.total-row>
                            </dl>
                            @if(!$requiresPayment)
                                <p class="mt-2 text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">
                                    @if($servicePrice > 0)
                                        پرداخت هزینه این {{ config('booking.labels.service', 'سرویس') }} در محل انجام می‌شود و نیازی به پرداخت آنلاین ندارد.
                                    @else
                                        این {{ config('booking.labels.service', 'سرویس') }} نیازی به پرداخت آنلاین ندارد و نوبت پس از ثبت نهایی می‌شود.
                                    @endif
                                </p>
                            @endif
                            @if($taxAmount > 0)
                                <p class="mt-2 text-[11px] leading-relaxed text-gray-500 dark:text-gray-400">
                                    شامل {{ $fa(number_format($taxAmount)) }} {{ $currencyLabel }} مالیات بر ارزش افزوده
                                </p>
                            @endif
                            @if($service->description)
                                <p class="mt-3 text-xs leading-relaxed text-gray-600 dark:text-gray-400">{{ $service->description }}</p>
                            @endif
                        </x-portal.section>
                    </aside>
                </form>

                {{-- Submitting overlay --}}
                <div x-show="submitting" x-cloak class="fixed inset-0 z-[160] flex items-center justify-center bg-white/70 p-4 backdrop-blur-sm dark:bg-gray-950/80">
                    <x-portal.card class="flex max-w-xs flex-col items-center gap-3 text-center">
                        <svg class="size-10 animate-spin text-(--portal-primary)" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <p class="text-sm font-semibold text-gray-900 dark:text-gray-100">در حال ثبت نوبت...</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">لطفاً صفحه را نبندید.</p>
                    </x-portal.card>
                </div>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('bookingPage', (config) => ({
                step: config.errorStep || 1,
                totalSteps: config.totalSteps,
                infoStep: config.infoStep,
                paymentStep: config.paymentStep,
                requiresPayment: !!config.requiresPayment,
                availableMethods: config.availableMethods || [],
                subItemsMap: config.subItemsMap || {},
                bankAccountsCount: config.bankAccountsCount || 0,
                providerProfiles: config.providerProfiles || {},
                providerAmounts: config.providerAmounts || {},
                baseAmount: config.baseAmount || 0,
                method: config.initialMethod || ((config.availableMethods || [])[0] || ''),
                subItem: config.initialSubItem || '',
                activeBankIndex: 0,
                copiedKey: null,
                hasForm: config.hasForm,
                isAuthenticated: config.isAuthenticated,
                guestVerified: !!config.guestVerified,
                clientFields: config.clientFields || [],
                otpLength: config.otpLength,
                csrfToken: config.csrfToken,
                verifyOtpUrl: config.verifyOtpUrl,
                calendarUrl: config.calendarUrl,
                slotsUrl: config.slotsUrl,
                sendOtpUrl: config.sendOtpUrl,
                hasProvider: !!config.hasProvider,
                providerStep: config.providerStep || null,
                dateStep: config.dateStep || 1,
                timeStep: config.timeStep || 2,
                formStep: config.formStep || null,
                dateMode: 'earliest',
                earliestUrl: config.earliestUrl || '',
                earliestSlots: [],
                earliestProviderId: '',
                earliestLoading: false,
                earliestError: '',
                requiredFields: config.requiredFields || [],
                providerId: config.initialProvider || '',
                lastProviderId: config.initialProvider || '',
                providerLabels: config.providerLabels || {},
                dateLocal: config.initialDate || '',
                dateLabel: '',
                startAt: config.initialStart || '',
                endAt: config.initialEnd || '',
                slotLabel: '',
                calendarYear: config.year,
                calendarMonth: config.month,
                calendarDays: [],
                calendarLoading: false,
                calendarError: '',
                slots: [],
                slotsLoading: false,
                slotsError: '',
                fullName: config.initialFullName || '',
                phone: config.initialPhone || '',
                otpCode: config.initialOtp || '',
                otpSent: !!config.guestVerified,
                otpVerified: !!config.guestVerified,
                isNewClient: !!config.guestVerified,
                otpVerifying: false,
                lastOtpPhone: config.guestVerified ? (config.initialPhone || '') : '',
                verifiedName: '',
                otpSending: false,
                phoneInvalid: false,
                otpCooldown: 0,
                otpTimer: null,
                otpMessage: '',
                otpMessageType: 'success',
                devOtp: '',
                submitting: false,
                errors: [],
                persianMonths: ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'],

                init() {
                    if (this.dateLocal) {
                        this.dateLabel = this.formatDate(this.dateLocal);
                    }
                    if (this.providerId) {
                        if (this.dateMode === 'earliest') {
                            this.fetchEarliest();
                        }
                        if (this.dateLocal) {
                            this.fetchSlots();
                        }
                    }
                    if (this.requiresPayment && this.method && !this.subItem) {
                        const items = this.subItemsMap[this.method] || [];
                        this.subItem = items.length > 0 ? items[0].id : '';
                    }

                    // Auto-verify as soon as the full OTP code is entered (typing or paste)
                    this.$watch('otpCode', (value) => {
                        const code = String(value || '').trim();
                        if (this.otpSent && !this.otpVerified && !this.otpVerifying && code.length === Number(this.otpLength)) {
                            this.verifyOtp();
                        }
                    });
                },

                selectDateMode(mode) {
                    if (mode !== 'earliest' && mode !== 'custom') return;
                    if (this.dateMode === mode) return;
                    this.dateMode = mode;
                    this.errors = [];
                    this.dateLocal = '';
                    this.dateLabel = '';
                    this.startAt = '';
                    this.endAt = '';
                    this.slotLabel = '';
                    this.slots = [];
                    this.slotsError = '';
                    if (mode === 'earliest') {
                        this.fetchEarliest();
                    } else {
                        this.ensureCalendarLoaded();
                    }
                },

                ensureCalendarLoaded() {
                    if (!this.providerId) return;
                    if (this.calendarDays.length > 0 || this.calendarLoading) return;
                    this.fetchCalendar();
                },

                get currentSubItems() {
                    return this.subItemsMap[this.method] || [];
                },

                get paymentAmount() {
                    const raw = this.providerAmounts[this.providerId] ?? this.baseAmount ?? 0;
                    return Number(raw || 0).toLocaleString('fa-IR');
                },

                get rawAmountNumber() {
                    const raw = this.providerAmounts[this.providerId] ?? this.baseAmount ?? 0;
                    return String(Math.round(Number(raw || 0)));
                },

                get submitLabel() {
                    if (!this.requiresPayment) return 'ثبت نهایی نوبت';
                    if (this.method === 'online') return 'انتقال به درگاه پرداخت آنلاین';
                    if (this.method === 'transfer') return 'ثبت فیش و ارسال برای تایید';
                    return 'ثبت نهایی و پرداخت';
                },

                selectMethod(m) {
                    this.method = m;
                    const items = this.subItemsMap[m] || [];
                    this.subItem = items.length > 0 ? items[0].id : '';
                    this.activeBankIndex = 0;
                    this.errors = [];
                },

                selectBank(index, id) {
                    this.activeBankIndex = index;
                    this.subItem = id;
                },

                copyAmount() {
                    const text = this.rawAmountNumber;
                    if (!text) return;
                    const done = () => {
                        this.copiedKey = 'amount';
                        this.$dispatch('portal-toast', 'مبلغ کپی شد');
                        setTimeout(() => { if (this.copiedKey === 'amount') this.copiedKey = null; }, 2500);
                    };
                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(text).then(done).catch(() => {});
                    } else {
                        const ta = document.createElement('textarea');
                        ta.value = text;
                        ta.style.position = 'fixed';
                        ta.style.opacity = '0';
                        document.body.appendChild(ta);
                        ta.focus();
                        ta.select();
                        try { document.execCommand('copy'); done(); } catch (e) {}
                        document.body.removeChild(ta);
                    }
                },

                get providerLabel() {
                    return this.providerLabels[this.providerId] || 'انتخاب نشده';
                },

                get calendarTitle() {
                    const month = this.persianMonths[this.calendarMonth - 1] || '';
                    return `${month} ${this.persianDigits(this.calendarYear)}`;
                },

                get calendarLeadingBlanks() {
                    if (!this.calendarDays.length) return 0;
                    const first = new Date(this.calendarDays[0].local_date + 'T00:00:00');
                    if (isNaN(first.getTime())) return 0;
                    return (first.getDay() + 1) % 7;
                },

                get otpTimerText() {
                    const total = Math.max(0, this.otpCooldown);
                    const minutes = String(Math.floor(total / 60)).padStart(2, '0');
                    const seconds = String(total % 60).padStart(2, '0');
                    return `${minutes}:${seconds}`;
                },

                persianDigits(value) {
                    const fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                    return String(value ?? '').replace(/\d/g, (d) => fa[Number(d)]);
                },

                dayNumber(day) {
                    try {
                        return new Date(day.local_date + 'T00:00:00').toLocaleDateString('fa-IR-u-ca-persian', { day: 'numeric' });
                    } catch (e) {
                        return day.local_date;
                    }
                },

                formatDate(localDate) {
                    if (!localDate) return '';
                    try {
                        return new Date(localDate + 'T00:00:00').toLocaleDateString('fa-IR-u-ca-persian', {
                            weekday: 'long',
                            day: 'numeric',
                            month: 'long',
                        });
                    } catch (e) {
                        return localDate;
                    }
                },

                formatTime(slot) {
                    if (slot.start_time) return slot.start_time;
                    if (slot.start_at_view) {
                        const parts = String(slot.start_at_view).split(' ');
                        if (parts[1]) return parts[1].substring(0, 5);
                    }
                    return '---';
                },

                formatEndTime(slot) {
                    if (slot.end_time) return slot.end_time;
                    if (slot.end_at_view) {
                        const parts = String(slot.end_at_view).split(' ');
                        if (parts[1]) return parts[1].substring(0, 5);
                    }
                    return '';
                },

                async fetchEarliest() {
                    if (!this.earliestUrl) return;
                    this.earliestLoading = true;
                    this.earliestError = '';
                    try {
                        const url = new URL(this.earliestUrl, window.location.origin);
                        url.searchParams.set('limit', '1');
                        if (this.providerId) {
                            url.searchParams.set('provider_user_id', this.providerId);
                        }
                        const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                        const data = await res.json();
                        const slots = Array.isArray(data.data) ? data.data : [];
                        slots.sort((a, b) => String(a.start_at_utc).localeCompare(String(b.start_at_utc)));
                        this.earliestSlots = slots.slice(0, 1);
                        this.earliestProviderId = data.provider_user_id ? String(data.provider_user_id) : '';
                    } catch (e) {
                        this.earliestSlots = [];
                        this.earliestError = 'خطا در دریافت زودترین زمان خالی.';
                    } finally {
                        this.earliestLoading = false;
                    }
                },

                pickEarliest(slot) {
                    if (!slot) return;
                    const provider = this.earliestProviderId || (slot.provider_user_id ? String(slot.provider_user_id) : '');
                    if (provider && !this.providerId) {
                        this.providerId = provider;
                    }
                    if (!this.providerId) return;

                    this.dateLocal = slot.local_date || '';
                    this.dateLabel = this.formatDate(this.dateLocal);
                    this.startAt = slot.start_at_utc || '';
                    this.endAt = slot.end_at_utc || '';
                    this.slotLabel = this.buildSlotLabel(slot);
                    this.errors = [];

                    const jalali = this.toJalaliYearMonth(this.dateLocal);
                    if (jalali) {
                        this.calendarYear = jalali.year;
                        this.calendarMonth = jalali.month;
                    }

                    const nextStep = this.hasForm ? (this.formStep || this.infoStep) : this.infoStep;
                    this.step = Math.min(this.totalSteps, nextStep);

                    this.fetchSlots();
                    this.scrollToForm();
                },

                toJalaliYearMonth(localDate) {
                    if (!localDate) return null;
                    try {
                        const parts = new Intl.DateTimeFormat('en-US-u-ca-persian', { year: 'numeric', month: 'numeric' })
                            .formatToParts(new Date(localDate + 'T00:00:00'));
                        const year = parseInt((parts.find((p) => p.type === 'year') || {}).value || '', 10);
                        const month = parseInt((parts.find((p) => p.type === 'month') || {}).value || '', 10);
                        return year && month ? { year, month } : null;
                    } catch (e) {
                        return null;
                    }
                },

                onProviderChange(value) {
                    const next = typeof value === 'string' ? value : (value && value.target ? value.target.value : '');
                    // x-model has already written providerId; compare against the
                    // last handled value so the first real selection is not skipped.
                    if (this.lastProviderId === next) return;
                    this.lastProviderId = next;
                    this.providerId = next || '';
                    this.dateLocal = '';
                    this.dateLabel = '';
                    this.startAt = '';
                    this.endAt = '';
                    this.slotLabel = '';
                    this.slots = [];
                    this.slotsError = '';
                    this.calendarDays = [];
                    this.calendarError = '';
                    this.earliestSlots = [];
                    if (this.providerId) {
                        if (this.dateMode === 'custom') {
                            this.ensureCalendarLoaded();
                        } else {
                            this.fetchEarliest();
                        }
                    }
                },

                async fetchCalendar() {
                    if (!this.providerId) return;
                    this.calendarLoading = true;
                    this.calendarError = '';
                    try {
                        const query = new URLSearchParams({
                            provider_user_id: this.providerId,
                            year: this.calendarYear,
                            month: this.calendarMonth,
                        });
                        const res = await fetch(`${this.calendarUrl}?${query.toString()}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        this.calendarDays = Array.isArray(data.data) ? data.data : [];
                    } catch (e) {
                        this.calendarDays = [];
                        this.calendarError = 'خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.';
                    } finally {
                        this.calendarLoading = false;
                    }
                },

                changeMonth(delta) {
                    this.calendarMonth += delta;
                    if (this.calendarMonth < 1) {
                        this.calendarMonth = 12;
                        this.calendarYear -= 1;
                    } else if (this.calendarMonth > 12) {
                        this.calendarMonth = 1;
                        this.calendarYear += 1;
                    }
                    this.fetchCalendar();
                },

                selectDay(day) {
                    if (!day || day.is_closed || !day.has_available_slots) return;
                    this.dateLocal = day.local_date;
                    this.dateLabel = this.formatDate(day.local_date);
                    this.startAt = '';
                    this.endAt = '';
                    this.slotLabel = '';
                    this.fetchSlots();
                },

                async fetchSlots() {
                    if (!this.providerId || !this.dateLocal) {
                        this.slots = [];
                        return;
                    }
                    this.slotsLoading = true;
                    this.slotsError = '';
                    try {
                        const query = new URLSearchParams({
                            provider_user_id: this.providerId,
                            date_local: this.dateLocal,
                        });
                        const res = await fetch(`${this.slotsUrl}?${query.toString()}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        this.slots = Array.isArray(data.data) ? data.data : [];
                        if (this.startAt && this.endAt) {
                            const current = this.slots.find((slot) => slot.start_at_utc === this.startAt && slot.end_at_utc === this.endAt);
                            if (current && this.isSlotAvailable(current)) {
                                this.slotLabel = this.buildSlotLabel(current);
                            } else {
                                this.startAt = '';
                                this.endAt = '';
                                this.slotLabel = '';
                            }
                        }
                    } catch (e) {
                        this.slots = [];
                        this.slotsError = 'خطا در دریافت زمان‌های خالی. لطفاً دوباره تلاش کنید.';
                    } finally {
                        this.slotsLoading = false;
                    }
                },

                buildSlotLabel(slot) {
                    const start = this.formatTime(slot);
                    const end = this.formatEndTime(slot);
                    return end ? `${start} الی ${end}` : start;
                },

                isSlotAvailable(slot) {
                    if (!slot || slot.sync_blocked) return false;
                    if (slot.remaining_capacity === null || slot.remaining_capacity === undefined) return true;
                    return Number(slot.remaining_capacity) > 0;
                },

                selectSlot(slot) {
                    if (!this.isSlotAvailable(slot)) return;
                    this.startAt = slot.start_at_utc;
                    this.endAt = slot.end_at_utc;
                    this.slotLabel = this.buildSlotLabel(slot);
                },

                isSlotSelected(slot) {
                    return this.startAt === slot.start_at_utc && this.endAt === slot.end_at_utc;
                },

                validateStep(step) {
                    const errors = [];
                    if (this.hasProvider && step === this.providerStep && !this.providerId) {
                        errors.push('لطفاً یک ارائه‌دهنده را انتخاب کنید.');
                    }
                    if (step === this.dateStep) {
                        if (this.dateMode === 'earliest') {
                            if (!this.dateLocal || !this.startAt || !this.endAt) {
                                errors.push('لطفاً زودترین زمان خالی را انتخاب کنید.');
                            }
                        } else if (!this.dateLocal) {
                            errors.push('لطفاً تاریخ را انتخاب کنید.');
                        }
                    }
                    if (step === this.timeStep && (!this.startAt || !this.endAt)) {
                        errors.push('لطفاً زمان موجود را انتخاب کنید.');
                    }
                    if (this.hasForm && step === this.formStep) {
                        const formEl = document.getElementById('online-booking-form');
                        this.requiredFields.forEach((field) => {
                            const names = [`form_data[${field.name}]`, `form_data[${field.name}][]`];
                            let filled = false;
                            names.forEach((nm) => {
                                const els = formEl ? formEl.querySelectorAll(`[name="${nm}"]`) : [];
                                els.forEach((el) => {
                                    if (el.type === 'checkbox' || el.type === 'radio') {
                                        if (el.checked) filled = true;
                                    } else if (String(el.value || '').trim() !== '') {
                                        filled = true;
                                    }
                                });
                            });
                            if (!filled) {
                                errors.push(`فیلد "${field.label}" الزامی است.`);
                            }
                        });
                    }
                    if (!this.isAuthenticated && step === this.infoStep) {
                        if (!this.otpVerified) {
                            errors.push(this.otpSent ? 'لطفاً کد تایید پیامکی را وارد و تایید کنید.' : 'لطفاً شماره موبایل را وارد کرده و کد تایید را دریافت کنید.');
                        } else if (this.isNewClient) {
                            if (!String(this.fullName || '').trim()) {
                                errors.push('نام و نام خانوادگی الزامی است.');
                            }
                            const formEl = document.getElementById('online-booking-form');
                            this.clientFields.forEach((field) => {
                                if (!field.required) return;
                                const names = [`client_data[${field.id}]`, `client_data[${field.id}][]`];
                                let filled = false;
                                names.forEach((nm) => {
                                    const els = formEl ? formEl.querySelectorAll(`[name="${nm}"]`) : [];
                                    els.forEach((el) => {
                                        if (el.type === 'checkbox' || el.type === 'radio') {
                                            if (el.checked) filled = true;
                                        } else if (String(el.value || '').trim() !== '') {
                                            filled = true;
                                        }
                                    });
                                });
                                if (!filled) errors.push(`فیلد "${field.label}" الزامی است.`);
                            });
                        }
                    }
                    if (this.requiresPayment && step === this.paymentStep) {
                        if (!this.method) {
                            errors.push('لطفاً روش پرداخت را انتخاب کنید.');
                        } else if (this.method !== 'online') {
                            // Only the payment receipt is mandatory; payer details are optional.
                            const receipt = document.getElementById('receipt_file');
                            const file = receipt && receipt.files && receipt.files[0];
                            if (!file) {
                                errors.push('لطفاً تصویر یا فایل فیش واریزی را بارگذاری نمایید.');
                            } else {
                                const allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
                                if (file.type && !allowedTypes.includes(file.type)) {
                                    errors.push('فرمت فایل فیش واریزی باید JPG، PNG، WEBP یا PDF باشد.');
                                } else if (file.size > 10 * 1024 * 1024) {
                                    errors.push('حجم فایل فیش واریزی نباید بیشتر از ۱۰ مگابایت باشد.');
                                }
                            }
                        }
                    }
                    this.errors = errors;
                    return errors.length === 0;
                },

                scrollToForm() {
                    this.$nextTick(() => {
                        const target = this.$refs.formTop || this.$refs.errorSummary;
                        if (target && typeof target.scrollIntoView === 'function') {
                            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }
                    });
                },

                prev() {
                    if (this.step > 1) {
                        this.step -= 1;
                        this.errors = [];
                        this.scrollToForm();
                    }
                },

                next() {
                    if (this.validateStep(this.step)) {
                        this.step = Math.min(this.totalSteps, this.step + 1);
                        this.scrollToForm();
                    } else {
                        this.scrollToForm();
                    }
                },

                handleSubmit(event) {
                    this.errors = [];
                    for (let i = 1; i < this.totalSteps; i++) {
                        if (!this.validateStep(i)) {
                            event.preventDefault();
                            this.step = i;
                            this.scrollToForm();
                            return;
                        }
                    }
                    if (this.requiresPayment && this.paymentStep && !this.validateStep(this.paymentStep)) {
                        event.preventDefault();
                        this.step = this.paymentStep;
                        this.scrollToForm();
                        return;
                    }

                    if (!this.isAuthenticated && this.infoStep && !this.validateStep(this.infoStep)) {
                        event.preventDefault();
                        this.step = this.infoStep;
                        this.scrollToForm();
                        return;
                    }

                    this.submitting = true;
                },

                startOtpCooldown(seconds) {
                    if (this.otpTimer) clearInterval(this.otpTimer);
                    this.otpCooldown = Math.max(0, parseInt(seconds, 10) || 60);
                    this.otpTimer = setInterval(() => {
                        this.otpCooldown -= 1;
                        if (this.otpCooldown <= 0) {
                            this.otpCooldown = 0;
                            clearInterval(this.otpTimer);
                            this.otpTimer = null;
                        }
                    }, 1000);
                },

                onPhoneChange() {
                    this.otpMessage = '';
                    this.phoneInvalid = false;
                    const current = String(this.phone || '').trim();
                    if (this.otpSent && current !== this.lastOtpPhone) {
                        this.otpSent = false;
                        this.otpVerified = false;
                        this.isNewClient = false;
                        this.otpCode = '';
                        this.otpMessage = '';
                        this.devOtp = '';
                        this.otpCooldown = 0;
                        if (this.otpTimer) {
                            clearInterval(this.otpTimer);
                            this.otpTimer = null;
                        }
                    }
                },

                async sendOtp() {
                    if (this.otpSending) return;
                    this.otpMessage = '';
                    const phone = String(this.phone || '').trim();
                    if (!phone) {
                        this.otpMessageType = 'error';
                        this.otpMessage = 'لطفاً ابتدا شماره موبایل را وارد کنید.';
                        return;
                    }

                    if (!window.IrMobile.isValid(phone)) {
                        this.phoneInvalid = true;
                        this.otpMessageType = 'error';
                        this.otpMessage = 'فرمت شماره موبایل صحیح نیست. شماره باید ۱۱ رقمی و با ۰۹ شروع شود (مثلاً 09123456789).';
                        return;
                    }
                    this.phoneInvalid = false;

                    this.otpSending = true;
                    try {
                        const res = await fetch(this.sendOtpUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({ phone }),
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.lastOtpPhone = phone;
                            this.otpSent = true;
                            this.otpVerified = false;
                            this.isNewClient = false;
                            this.otpCode = '';
                            this.otpMessageType = 'success';
                            this.otpMessage = data.message || 'کد تایید پیامک شد.';
                            this.devOtp = data.dev_otp || '';
                            this.startOtpCooldown(data.resend_in || 60);
                            this.$nextTick(() => {
                                // Wait for the otpSent box (and its nested Alpine OTP component) to become visible before focusing
                                setTimeout(() => this.$refs.otpInput?.querySelector('input[type="text"]')?.focus(), 50);
                            });
                        } else {
                            const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                            this.otpMessageType = 'error';
                            this.otpMessage = firstError || data.message || 'خطا در ارسال کد تایید.';
                            if (data.resend_in) this.startOtpCooldown(data.resend_in);
                        }
                    } catch (e) {
                        this.otpMessageType = 'error';
                        this.otpMessage = 'خطای شبکه. لطفاً اتصال خود را بررسی کنید.';
                    } finally {
                        this.otpSending = false;
                    }
                },

                async verifyOtp() {
                    if (this.otpVerifying) return;
                    this.otpMessage = '';
                    const phone = String(this.phone || '').trim();
                    const code = String(this.otpCode || '').trim();
                    if (!code) {
                        this.otpMessageType = 'error';
                        this.otpMessage = 'لطفاً کد تایید پیامکی را وارد کنید.';
                        return;
                    }

                    this.otpVerifying = true;
                    try {
                        const res = await fetch(this.verifyOtpUrl, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({ phone, code }),
                        });
                        const data = await res.json();
                        if (res.ok && data.success) {
                            this.otpVerified = true;
                            this.otpMessage = '';
                            this.devOtp = '';
                            this.errors = [];
                            if (data.registered) {
                                this.isAuthenticated = true;
                                this.isNewClient = false;
                                this.verifiedName = (data.client && data.client.full_name) || '';
                                if (this.step === this.infoStep && this.step < this.totalSteps) {
                                    this.step = Math.min(this.totalSteps, this.step + 1);
                                    this.scrollToForm();
                                }
                            } else {
                                this.isNewClient = true;
                                if (data.phone) this.phone = data.phone;
                                this.$nextTick(() => document.getElementById('client_full_name')?.focus());
                            }
                        } else {
                            const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : null;
                            this.otpMessageType = 'error';
                            this.otpMessage = firstError || data.message || 'کد تایید نامعتبر است یا منقضی شده است.';
                            if (res.status === 429 && data.retry_after) this.startOtpCooldown(data.retry_after);
                            this.clearOtpForRetry();
                        }
                    } catch (e) {
                        this.otpMessageType = 'error';
                        this.otpMessage = 'خطای شبکه. لطفاً اتصال خود را بررسی کنید.';
                        this.clearOtpForRetry();
                    } finally {
                        this.otpVerifying = false;
                    }
                },

                // Clear the boxes after a failed verification so the next full code triggers a single auto-verify
                clearOtpForRetry() {
                    this.otpCode = '';
                    this.$nextTick(() => this.$refs.otpInput?.querySelector('input[type="text"]')?.focus());
                },
            }));
        });
    </script>
@endpush
