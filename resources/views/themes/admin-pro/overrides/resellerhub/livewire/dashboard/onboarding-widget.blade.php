@php
    use Modules\ResellerHub\App\Enums\OnboardingStep;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Models\TenantOnboardingState;
    use Modules\ResellerHub\App\Models\ResellerPackage;
    use Modules\ResellerHub\App\Models\ResellerSetting;

    $percentage = $progress['percentage'] ?? 0;
    $completedCount = $progress['completed'] ?? 0;
    $totalCount = $progress['total'] ?? 0;
    $nextStep = $progress['next_step'] ?? null;

    $journeyData = $progress['journeys'][0] ?? null;
    $steps = $journeyData['steps'] ?? [];

    $tourConfig = $tourConfig ?? ResellerSetting::getOnboardingTourConfig($tenant->reseller_id);
    $celebrationTitle = !empty($tourConfig['celebration_title']) ? $tourConfig['celebration_title'] : 'تبریک! سامانه شما ۱۰۰٪ پیکربندی و فعال شد';
    $celebrationMessage = !empty($tourConfig['celebration_message']) ? $tourConfig['celebration_message'] : 'احراز هویت، دامنه اختصاصی، برند وایت‌لیبل و پکیج شما فعال هستند. تمامی ماژول‌ها در سایدبار در دسترس شما قرار دارند.';
    $displayMode = $tourConfig['display_mode'] ?? 'bento';
@endphp

<div class="relative w-full transition-all duration-300 mb-6"
     dir="rtl"
     wire:poll.10s="refreshWidget"
     @onboarding-tour-updated.window="$wire.refreshWidget()"
     x-data="{}"
     x-init="if (window.BroadcastChannel) { const ch = new BroadcastChannel('crm_onboarding_sync'); ch.onmessage = (e) => { if (e.data && e.data.type === 'tour-updated') { $wire.refreshWidget(); } }; }">

    {{-- Alert / Toast Notifications --}}
    @if (!empty($successMessage))
        <x-ui.alert variant="success" class="mb-4">
            <div class="flex items-start justify-between gap-3">
                <span class="font-bold">{{ $successMessage }}</span>
                {{-- Livewire-side close: the alert's own dismiss is client-only and wire:poll would re-show it --}}
                <button type="button" wire:click="$set('successMessage', '')" aria-label="بستن"
                        class="-me-1 -mt-1 p-1 rounded-lg opacity-60 hover:opacity-100 hover:bg-black/5 dark:hover:bg-white/10 transition-all shrink-0 cursor-pointer">
                    <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        </x-ui.alert>
    @endif

    @if (!empty($isCompleted) || !empty($isTourDismissedOrPostponed))

    @elseif ($isDismissed)
        <div
            wire:click="reopen"
            role="button"
            tabindex="0"
            title="کلیک برای نمایش مراحل راه‌اندازی"
            class="group cursor-pointer flex flex-wrap items-center justify-between gap-3 p-4 sm:px-5 bg-white dark:bg-gray-800 hover:bg-indigo-50/40 dark:hover:bg-gray-700/40 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs transition-colors select-none">
            <div class="flex items-center gap-3 min-w-0">
                <span
                    class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </span>
                <span
                    class="text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                    راه‌اندازی گام‌به‌گام سامانه
                    <span class="text-xs font-normal text-gray-500 dark:text-gray-400 ms-1.5">({{ reseller_fa_num($percentage) }}٪ تکمیل شده)</span>
                    @if(!empty($onlyOptionalRemaining))
                        <x-ui.badge variant="success" class="ms-2">مراحل باقیمانده اختیاری است</x-ui.badge>
                    @endif
                </span>
            </div>
            <button
                type="button"
                wire:click.stop="reopen"
                class="inline-flex items-center gap-1.5 h-10 px-4 bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 text-xs font-bold rounded-xl transition-colors cursor-pointer shrink-0"
            >
                <span>نمایش مراحل راه‌اندازی</span>
                <svg class="w-3.5 h-3.5 transform group-hover:translate-x-0.5 transition-transform" fill="none"
                     viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>

        {{-- State 2: Finished Celebratory Banner --}}
    @elseif ($isFinished)
        <div
            class="relative overflow-hidden rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-emerald-50/50 dark:bg-emerald-950/20 p-4 sm:p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                    <div
                        class="flex items-center justify-center w-12 h-12 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 shrink-0">
                        <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-sm sm:text-lg font-black text-gray-900 dark:text-white">
                                {{ $celebrationTitle }}
                            </h3>
                            <x-ui.badge variant="success">
                                ۱۰۰٪
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 leading-relaxed">
                            {{ $celebrationMessage }}
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 self-start sm:self-center">
                    <button type="button"
                            wire:click="openPackageModal"
                            class="h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer"
                    >
                        مدیریت پکیج و تمدید
                    </button>
                    <button type="button"
                            wire:click="dismiss"
                            class="h-10 px-4 text-xs font-bold text-gray-600 dark:text-gray-300 bg-white/70 dark:bg-gray-800/60 hover:bg-gray-100 dark:hover:bg-gray-700/60 rounded-xl transition-colors cursor-pointer"
                    >
                        بستن پیام
                    </button>
                </div>
            </div>
        </div>

        {{-- State 3: Collapsed Compact Bar --}}
    @elseif ($isCollapsed)
        <div
            wire:click="toggleCollapse"
            role="button"
            tabindex="0"
            @keydown.enter="$wire.toggleCollapse()"
            @keydown.space.prevent="$wire.toggleCollapse()"
            title="کلیک برای باز کردن و مشاهده مراحل تور راه‌اندازی"
            class="group cursor-pointer bg-white dark:bg-gray-800 hover:bg-indigo-50/30 dark:hover:bg-gray-700/40 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 shadow-xs transition-colors duration-200 select-none">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                {{-- Left: Icon & Title & Summary --}}
                <div class="flex items-center gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span
                                class="text-sm font-black text-gray-900 dark:text-white group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors">
                                راه‌اندازی سامانه
                            </span>
                            <x-ui.badge variant="indigo" class="shrink-0">
                                {{ reseller_fa_num($percentage) }}٪
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5 leading-relaxed">
                            {{ reseller_fa_num($completedCount) }} از {{ reseller_fa_num($totalCount) }} گام راه‌اندازی
                            انجام شده است — <span class="text-indigo-600 dark:text-indigo-400 font-medium">کلیک برای مشاهده مراحل</span>
                        </p>
                    </div>
                </div>

                {{-- Right: Progress Bar & Next Step Action & Expand Button --}}
                <div class="flex items-center gap-2.5 w-full lg:w-auto shrink-0 flex-wrap">
                    <div
                        wire:click.stop="toggleCollapse"
                        class="flex items-center gap-2 basis-full sm:basis-44 grow sm:grow-0 cursor-pointer hover:opacity-90 transition-opacity"
                        title="پیشرفت کل: {{ $percentage }}٪ (کلیک برای باز کردن تور)">
                        <x-ui.progress :value="(int) $percentage" color="indigo" :show-percent="false" class="flex-1 space-y-0" dir="rtl" />
                        <span class="text-xs font-bold text-gray-600 dark:text-gray-400 shrink-0">{{ reseller_fa_num($percentage) }}٪</span>
                    </div>

                    @if ($nextStep)
                        @php
                            $nSlug = $nextStep->slug;
                        @endphp
                        @if ($nSlug === 'complete_kyc')
                            <button
                                type="button"
                                wire:click.stop="openKycModal"
                                class="inline-flex items-center gap-1.5 h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0">
                                <span>{{ $nextStep->title }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>
                        @elseif ($nSlug === 'configure_domain')
                            <button
                                type="button"
                                wire:click.stop="openDomainModal"
                                class="inline-flex items-center gap-1.5 h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0">
                                <span>{{ $nextStep->title }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>
                        @elseif ($nSlug === 'configure_branding')
                            <button
                                type="button"
                                wire:click.stop="openBrandingModal"
                                class="inline-flex items-center gap-1.5 h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0">
                                <span>{{ $nextStep->title }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>
                        @elseif ($nSlug === 'select_package')
                            <button
                                type="button"
                                wire:click.stop="openPackageModal"
                                class="inline-flex items-center gap-1.5 h-10 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0">
                                <span>{{ $nextStep->title }}</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>
                        @else
                            @php
                                $isNextQuotaLocked = false;
                                if ($journeyData && !empty($journeyData['steps'])) {
                                    foreach ($journeyData['steps'] as $jst) {
                                        if ($jst['step']->slug === $nSlug && !empty($jst['is_quota_locked'])) {
                                            $isNextQuotaLocked = true;
                                            break;
                                        }
                                    }
                                }
                            @endphp
                            @if($isNextQuotaLocked)
                                <button
                                    type="button"
                                    wire:click.stop="handleQuotaLockedStep('{{ $nSlug }}')"
                                    class="inline-flex items-center gap-1.5 h-10 px-4 bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                    </svg>
                                    <span>{{ $nextStep->title }} ({{ __('resellerhub::messages.onboarding.step_quota_locked_badge') }})</span>
                                </button>
                            @else
                                <button
                                    type="button"
                                    @if(in_array($nextStep->actionType, ['custom_fields', 'form'], true)) wire:click.stop="openCustomFieldsModal('{{ $nSlug }}')"
                                    @elseif($nextStep->actionType === 'link' && $nextStep->actionUrl) onclick="window.open('{{ $nextStep->actionUrl }}', '_blank')"
                                    @else wire:click.stop="completeCustomStep('{{ $nSlug }}')" @endif
                                    class="inline-flex items-center gap-1.5 h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0">
                                    <span>{{ $nextStep->title }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 19l-7-7 7-7"/>
                                    </svg>
                                </button>
                            @endif
                        @endif
                    @endif

                    @if(!empty($onlyOptionalRemaining))
                        <button
                            type="button"
                            wire:click.stop="postponeOptionalTour"
                            class="inline-flex items-center gap-1.5 h-10 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0"
                            title="ورود به پیشخوان و تکمیل موارد اختیاری در آینده">
                            <span>پر کردن بعداً</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                    @endif

                    {{-- Explicit Expand Button with Text & Icon --}}
                    <button
                        type="button"
                        wire:click.stop="toggleCollapse"
                        title="مشاهده و باز کردن مراحل راه‌اندازی"
                        class="inline-flex items-center gap-1.5 h-10 px-4 bg-indigo-50 dark:bg-indigo-950/60 hover:bg-indigo-100 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 text-xs font-bold rounded-xl transition-colors cursor-pointer shrink-0">
                        <span>مشاهده مراحل تور</span>
                        <svg class="w-3.5 h-3.5 transform group-hover:translate-x-0.5 transition-transform" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- State 4: Expanded Stepper --}}
    @else
        <div
            class="relative overflow-hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-5 sm:space-y-6">


            {{-- Header Row --}}
            <div class="relative flex flex-wrap items-center justify-between gap-3 sm:gap-4">
                <div class="flex items-start gap-3 min-w-0 grow basis-[20rem]">
                    <span
                        class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                                مراحل راه‌اندازی و فعال‌سازی سامانه
                            </h2>
                            <x-ui.badge variant="indigo" class="shrink-0">
                                {{ reseller_fa_num($percentage) }}٪ تکمیل شده
                            </x-ui.badge>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-5">
                            {{ reseller_fa_num($completedCount) }} از {{ reseller_fa_num($totalCount) }} مرحله تکمیل شده
                            است. @fa(4) مرحله
                            کلیدی زیر را برای آغاز به کار سامانه طی کنید.
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2 ms-auto shrink-0 flex-wrap">
                    @if(!empty($onlyOptionalRemaining))
                        <button
                            type="button"
                            wire:click="postponeOptionalTour"
                            class="inline-flex items-center gap-1.5 h-10 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0"
                            title="ورود به پیشخوان و تکمیل موارد اختیاری در آینده"
                        >
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>پر کردن بعداً و ورود به پیشخوان</span>
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 19l-7-7 7-7"/>
                            </svg>
                        </button>
                    @endif

                    <button type="button"
                            wire:click="toggleCollapse"
                            class="inline-flex items-center gap-1.5 h-10 px-3.5 text-xs font-bold text-gray-700 dark:text-gray-200 bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 rounded-xl transition-colors cursor-pointer"
                    >
                        <span>جمع کردن</span>
                        <svg class="w-3.5 h-3.5 text-gray-500 dark:text-gray-300" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                        </svg>
                    </button>
                    <button type="button"
                            wire:click="dismiss"
                            title="مخفی کردن موقت" aria-label="مخفی کردن موقت"
                            class="w-10 h-10 inline-flex items-center justify-center text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors cursor-pointer"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>
            </div>

            @if(!empty($onlyOptionalRemaining))
                <div
                    class="p-4 sm:p-5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <span
                            class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-xs sm:text-sm font-black text-emerald-950 dark:text-emerald-200">
                                    تمامی مراحل پایه و اجباری راه‌اندازی با موفقیت انجام شدند
                                </h3>
                                <x-ui.badge variant="success">
                                    گام‌های باقیمانده اختیاری هستند
                                </x-ui.badge>
                            </div>
                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 leading-relaxed">
                                بخش‌های باقیمانده برای شخصی‌سازی بیشتر و اختیاری هستند. می‌توانید هم‌اکنون وارد پیشخوان
                                شوید و هر زمان مایل بودید آن‌ها را تکمیل کنید.
                            </p>
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="postponeOptionalTour"
                        class="inline-flex items-center justify-center gap-2 h-11 px-5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer shrink-0"
                    >
                        <span>پر کردن بعداً و ورود به پیشخوان</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                        </svg>
                    </button>
                </div>
            @endif

            {{-- Interactive Enterprise 4-Step Connected Progress Stepper (x-ui.stepper, server-state mode) --}}
            <div class="bg-gray-50/70 dark:bg-gray-900/40 rounded-2xl p-3 sm:p-5 border border-gray-100 dark:border-gray-700/60">
                @php $stepperItems = []; @endphp
                    @foreach($steps as $idx => $item)
                        @php
                            $sData = $item['step'];
                            $sStatus = $item['status'];
                            $isDone = ($sStatus === TenantOnboardingState::STATUS_COMPLETED);
                            $isSkipped = ($sStatus === TenantOnboardingState::STATUS_SKIPPED);
                            $isAccessible = $item['is_accessible'];
                            $isQuotaLocked = !empty($item['is_quota_locked']);
                            $stepNum = $idx + 1;
                        @endphp
                        @php
                            $stepUrl = $this->getStepActionUrl($sData);
                            $isExternal = false;
                            if (!empty($stepUrl) && preg_match('#^https?://#i', $stepUrl)) {
                                $parsedHost = parse_url($stepUrl, PHP_URL_HOST);
                                $requestHost = request()->getHttpHost();
                                $appHost = parse_url(config('app.url'), PHP_URL_HOST);
                                $centralDomains = app()->bound(\App\Tenancy\TenantManager::class) ? app(\App\Tenancy\TenantManager::class)->getCentralDomains() : [];

                                $isInternalHost = false;
                                if ($parsedHost) {
                                    if ($requestHost && strcasecmp($parsedHost, $requestHost) === 0) {
                                        $isInternalHost = true;
                                    } elseif ($appHost && strcasecmp($parsedHost, (string)$appHost) === 0) {
                                        $isInternalHost = true;
                                    } elseif (in_array(strtolower($parsedHost), array_map('strtolower', $centralDomains), true)) {
                                        $isInternalHost = true;
                                    } elseif (str_ends_with(strtolower($parsedHost), 'yekja.app')) {
                                        $isInternalHost = true;
                                    }
                                }
                                if (!$isInternalHost) {
                                    $isExternal = true;
                                }
                            }
                            $stepTitleColor = 'text-gray-400';
                            if ($isDone) {
                                $stepTitleColor = 'text-emerald-600 dark:text-emerald-400';
                            } elseif ($isAccessible) {
                                $stepTitleColor = 'text-indigo-600 dark:text-indigo-400';
                            }
                            $stepBadgeText = $isAccessible ? 'گام جاری' : 'در انتظار';
                            if (!empty($sData->badge)) {
                                $stepBadgeText = $sData->badge;
                            }
                            // same click branches as the original per-step <button>
                            $stepAttrs = [];
                            if ($isAccessible) {
                                if ($isQuotaLocked && !$isDone) {
                                    $stepAttrs = ['wire:click' => "handleQuotaLockedStep('{$sData->slug}')"];
                                } elseif ($sData->slug === 'complete_kyc') {
                                    $stepAttrs = ['wire:click' => 'openKycModal'];
                                } elseif ($sData->slug === 'configure_domain') {
                                    $stepAttrs = ['wire:click' => 'openDomainModal'];
                                } elseif ($sData->slug === 'configure_branding') {
                                    $stepAttrs = ['wire:click' => 'openBrandingModal'];
                                } elseif ($sData->slug === 'select_package') {
                                    $stepAttrs = ['wire:click' => 'openPackageModal'];
                                } elseif (in_array(strtolower($sData->actionType), ['custom_fields', 'form'], true)) {
                                    $stepAttrs = ['wire:click' => "openCustomFieldsModal('{$sData->slug}')"];
                                } elseif ($stepUrl) {
                                    $stepAttrs = ['onclick' => $isExternal ? "window.open('{$stepUrl}', '_blank')" : "window.location.href = '{$stepUrl}'"];
                                } elseif ($sData->canManualComplete && !$isDone) {
                                    $stepAttrs = ['wire:click' => "completeCustomStep('{$sData->slug}')"];
                                }
                            }
                            $stepFaNum = \Modules\ResellerHub\App\Helpers\ResellerHelper::toPersianDigits((string) $stepNum);
                            $stepperItems[] = [
                                'state' => $isDone ? 'done' : ($isSkipped ? 'skipped' : ($isQuotaLocked ? 'locked' : ($isAccessible ? 'current' : 'pending'))),
                                'label' => $stepFaNum . '. ' . $sData->title,
                                'short' => 'گام ' . $stepFaNum,
                                'sub' => $isDone ? 'تکمیل شد' : ($isSkipped ? 'صرف‌نظر شد' : $stepBadgeText),
                                'mark' => 'رد شد',
                                'disabled' => !$isAccessible,
                                'attributes' => $stepAttrs,
                            ];
                        @endphp
                    @endforeach
                <x-ui.stepper :limit="20" :steps="$stepperItems" />
            </div>

            {{-- Dynamic Enterprise Step Bento Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-{{ min(4, max(1, count($steps))) }} gap-4 pt-1">
                @foreach($steps as $idx => $item)
                    @php
                        $sData = $item['step'];
                        $sStatus = $item['status'];
                        $isDone = ($sStatus === TenantOnboardingState::STATUS_COMPLETED);
                        $isSkipped = ($sStatus === TenantOnboardingState::STATUS_SKIPPED);
                        $isAccessible = $item['is_accessible'];
                        $isQuotaLocked = !empty($item['is_quota_locked']);
                        $stepNum = $idx + 1;

                        $badgeText = 'قفل شده';
                        if ($isDone) {
                            $badgeText = 'تکمیل شد';
                        } elseif ($isSkipped) {
                            $badgeText = 'رد شد';
                        } elseif ($isQuotaLocked) {
                            $badgeText = __('resellerhub::messages.onboarding.step_quota_locked_badge');
                        } elseif ($isAccessible) {
                            $badgeText = !empty($sData->badge) ? $sData->badge : ('گام ' . $stepNum);
                        }

                        $btnClass = 'bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500 cursor-not-allowed';
                        if ($isAccessible) {
                            $btnClass = $isDone
                                ? 'bg-gray-100 dark:bg-gray-700/80 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 cursor-pointer'
                                : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs cursor-pointer';
                        }

                        $packageBtnClass = 'bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500 cursor-not-allowed';
                        if ($isAccessible) {
                            $packageBtnClass = $isDone
                                ? 'bg-gray-100 dark:bg-gray-700/80 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600 cursor-pointer'
                                : 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-xs cursor-pointer';
                        }
                    @endphp
                    <div class="group relative rounded-2xl p-4 sm:p-5 border border-gray-100 dark:border-gray-700/50 shadow-xs transition-colors duration-200 flex flex-col justify-between
                        @if ($isDone)
                            bg-emerald-50/50 dark:bg-emerald-950/20
                        @elseif ($isSkipped)
                            bg-gray-50/70 dark:bg-gray-900/40 opacity-70
                        @elseif ($isAccessible)
                            bg-indigo-50/50 dark:bg-indigo-950/20
                        @else
                            bg-gray-50/70 dark:bg-gray-900/40 opacity-60
                        @endif
                    ">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl text-xs font-black shrink-0
                                    @if ($isDone)
                                        bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400
                                    @elseif ($isSkipped)
                                        bg-gray-200 dark:bg-gray-700 text-gray-500 dark:text-gray-400
                                    @elseif ($isAccessible)
                                        bg-indigo-100 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400
                                    @else
                                        bg-gray-100 dark:bg-gray-800 text-gray-400 dark:text-gray-500
                                    @endif
                                ">
                                    @if ($isDone)
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                  d="M5 13l4 4L19 7"/>
                                        </svg>
                                    @elseif ($isSkipped)
                                        -
                                    @else
                                        @fa($stepNum)
                                    @endif
                                </span>

                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if(!$sData->isCore && (!$sData->isRequired || $isQuotaLocked) && !$isDone && !$isSkipped)
                                        <button type="button"
                                                wire:click="skipStep('{{ $sData->slug }}')"
                                                title="{{ $isQuotaLocked ? __('resellerhub::messages.onboarding.skip_quota_locked_step') : 'رد کردن این مرحله اختیاری' }}"
                                                class="text-xs font-bold {{ $isQuotaLocked ? 'text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 hover:bg-amber-100 dark:hover:bg-amber-900/40' : 'text-gray-500 dark:text-gray-400 hover:text-gray-700 dark:hover:text-gray-200 bg-white/70 dark:bg-gray-800/60 hover:bg-gray-100 dark:hover:bg-gray-700' }} px-2 py-1 rounded-lg cursor-pointer transition-colors">
                                            {{ __('رد کردن') }}
                                        </button>
                                    @endif
                                    <x-ui.badge :variant="$isDone ? 'success' : ($isSkipped ? 'secondary' : ($isQuotaLocked ? 'warning' : ($isAccessible ? 'indigo' : 'secondary')))">
                                        {{ $badgeText }}
                                    </x-ui.badge>
                                </div>
                            </div>

                            <div>
                                <h4 class="text-sm font-black text-gray-900 dark:text-white flex flex-wrap items-center gap-1.5">
                                    <span>{{ $sData->title }}</span>
                                </h4>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                                    {{ $sData->description }}
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 mt-2 border-t border-gray-100 dark:border-gray-700/60">
                            @if ($sData->slug === 'complete_kyc')
                                <button type="button" wire:click="openKycModal"
                                        class="w-full inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs font-bold transition-colors cursor-pointer {{ $isDone ? 'bg-gray-100 dark:bg-gray-700/80 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-600' : 'bg-indigo-600 hover:bg-indigo-700 text-white shadow-xs' }}">
                                    <span>{{ $isDone ? 'ویرایش مشخصات هویتی' : 'ثبت و احراز هویت' }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 19l-7-7 7-7"/>
                                    </svg>
                                </button>
                            @elseif ($sData->slug === 'configure_domain')
                                <button type="button" @if($isAccessible) wire:click="openDomainModal" @endif
                                @disabled(!$isAccessible)
                                class="w-full inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs font-bold transition-colors {{ $btnClass }}">
                                    <span>{{ $isDone ? 'تغییر تنظیمات دامنه' : 'تنظیم دامین' }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 19l-7-7 7-7"/>
                                    </svg>
                                </button>
                            @elseif ($sData->slug === 'configure_branding')
                                <button type="button" @if($isAccessible) wire:click="openBrandingModal" @endif
                                @disabled(!$isAccessible)
                                class="w-full inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs font-bold transition-colors {{ $btnClass }}">
                                    <span>{{ $isDone ? 'تغییر وایت‌لیبل' : 'تنظیم وایت‌لیبل' }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 19l-7-7 7-7"/>
                                    </svg>
                                </button>
                            @elseif ($sData->slug === 'select_package')
                                <button type="button" @if($isAccessible) wire:click="openPackageModal" @endif
                                @disabled(!$isAccessible)
                                class="w-full inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs font-bold transition-colors {{ $packageBtnClass }}">
                                    <span>{{ $isDone ? 'مدیریت و ارتقای پکیج' : 'انتخاب پکیج و پرداخت' }}</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M15 19l-7-7 7-7"/>
                                    </svg>
                                </button>
                            @else
                                {{-- Enterprise Custom / Modular Step Actions --}}
                                @php
                                    $stepUrl = $this->getStepActionUrl($sData);
                                    $isExternal = false;
                                    if (!empty($stepUrl) && preg_match('#^https?://#i', $stepUrl)) {
                                        $parsedHost = parse_url($stepUrl, PHP_URL_HOST);
                                        $requestHost = request()->getHttpHost();
                                        $appHost = parse_url(config('app.url'), PHP_URL_HOST);
                                        $centralDomains = app()->bound(\App\Tenancy\TenantManager::class) ? app(\App\Tenancy\TenantManager::class)->getCentralDomains() : [];

                                        $isInternalHost = false;
                                        if ($parsedHost) {
                                            if ($requestHost && strcasecmp($parsedHost, $requestHost) === 0) {
                                                $isInternalHost = true;
                                            } elseif ($appHost && strcasecmp($parsedHost, (string)$appHost) === 0) {
                                                $isInternalHost = true;
                                            } elseif (in_array(strtolower($parsedHost), array_map('strtolower', $centralDomains), true)) {
                                                $isInternalHost = true;
                                            } elseif (str_ends_with(strtolower($parsedHost), 'yekja.app')) {
                                                $isInternalHost = true;
                                            }
                                        }
                                        if (!$isInternalHost) {
                                            $isExternal = true;
                                        }
                                    }
                                    $isQuotaLocked = !empty($item['is_quota_locked']);
                                @endphp

                                <div class="flex flex-wrap sm:flex-nowrap items-center gap-2">
                                    @if($isQuotaLocked && !$isDone)
                                        <div
                                            class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full">
                                            <button type="button"
                                                    wire:click="handleQuotaLockedStep('{{ $sData->slug }}')"
                                                    class="flex-1 inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs font-bold bg-amber-500 hover:bg-amber-600 text-white shadow-xs cursor-pointer transition-all">
                                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2"
                                                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                                </svg>
                                                <span>{{ __('resellerhub::messages.onboarding.step_quota_locked_cta') }}</span>
                                            </button>
                                            @if(!$sData->isCore)
                                                <button type="button"
                                                        wire:click="skipStep('{{ $sData->slug }}')"
                                                        class="inline-flex items-center justify-center gap-1.5 h-10 px-4 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 rounded-xl text-xs font-bold cursor-pointer transition-colors shrink-0">
                                                    <span>{{ __('resellerhub::messages.onboarding.skip_quota_locked_step') }}</span>
                                                </button>
                                            @endif
                                        </div>
                                    @elseif($stepUrl)
                                        @php
                                            $urlBtnText = 'انجام مرحله (ورود به صفحه)';
                                            if ($isDone) {
                                                $urlBtnText = 'ورود به این بخش';
                                            } elseif ($isExternal) {
                                                $urlBtnText = 'مشاهده لینک خارجی';
                                            }
                                        @endphp
                                        <a href="{{ $stepUrl }}"
                                           @if($isExternal) target="_blank" rel="noopener noreferrer" @endif
                                           class="flex-1 inline-flex items-center justify-center gap-2 h-10 px-4 rounded-xl text-xs font-bold transition-colors shadow-xs cursor-pointer {{ $isDone ? 'bg-indigo-50 dark:bg-indigo-950/50 hover:bg-indigo-100 text-indigo-700 dark:text-indigo-300' : 'bg-indigo-600 hover:bg-indigo-700 text-white' }}">
                                            <span>{{ $urlBtnText }}</span>
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor">
                                                @if($isExternal)
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2"
                                                          d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                                @else
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2" d="M15 19l-7-7 7-7"/>
                                                @endif
                                            </svg>
                                        </a>

                                        @if($isDone)
                                            <div
                                                class="inline-flex items-center gap-1.5 h-10 px-3.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 rounded-xl text-xs font-black shrink-0">
                                                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>تکمیل شد</span>
                                            </div>
                                        @elseif($sData->canManualComplete)
                                            <button type="button"
                                                    wire:click="completeCustomStep('{{ $sData->slug }}')"
                                                    class="inline-flex items-center justify-center gap-1.5 h-10 px-3.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-xs transition-all cursor-pointer shrink-0">
                                                <span>تأیید انجام</span>
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </button>
                                        @else
                                            <span
                                                class="text-xs text-gray-400 dark:text-gray-500 font-medium shrink-0 flex items-center gap-1"
                                                title="پس از ثبت اطلاعات در بخش مربوطه، این مرحله به‌صورت خودکار تکمیل می‌شود">
                                                <svg class="w-3.5 h-3.5 text-gray-400" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor"><path stroke-linecap="round"
                                                                                 stroke-linejoin="round"
                                                                                 stroke-width="2"
                                                                                 d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                                <span>تأیید خودکار</span>
                                            </span>
                                        @endif
                                    @elseif(in_array(strtolower($sData->actionType), ['custom_fields', 'form'], true))
                                        {{-- Dynamic Custom Fields Form Modal --}}
                                        @if(!$isDone)
                                            <button type="button"
                                                    wire:click="openCustomFieldsModal('{{ $sData->slug }}')"
                                                    class="w-full inline-flex items-center justify-center gap-2 h-10 px-4 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-xs transition-colors cursor-pointer">
                                                <span>تکمیل و ثبت فیلدهای این مرحله</span>
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                        @else
                                            <button type="button"
                                                    wire:click="openCustomFieldsModal('{{ $sData->slug }}')"
                                                    class="w-full inline-flex items-center justify-center gap-2 h-10 px-3.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 rounded-xl text-xs font-black hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-colors cursor-pointer">
                                                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>تکمیل شد (مشاهده یا ویرایش)</span>
                                            </button>
                                        @endif
                                    @else
                                        {{-- No Action URL: Pure manual checklist step --}}
                                        @if(!$isDone)
                                            <button type="button"
                                                    wire:click="completeCustomStep('{{ $sData->slug }}')"
                                                    class="w-full inline-flex items-center justify-center gap-2 h-10 px-4 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-xl shadow-xs transition-all cursor-pointer">
                                                <span>تأیید و ثبت انجام مرحله</span>
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M5 13l4 4L19 7"/>
                                                </svg>
                                            </button>
                                        @else
                                            <div
                                                class="w-full inline-flex items-center justify-center gap-2 h-10 px-3.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 rounded-xl text-xs font-black">
                                                <svg class="w-4 h-4 text-emerald-500" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M5 13l4 4L19 7"/>
                                                </svg>
                                                <span>این مرحله با موفقیت تأیید شد</span>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Onboarding Step Modals --}}
    @include('resellerhub::livewire.dashboard.modals.kyc-modal')
    @include('resellerhub::livewire.dashboard.modals.domain-modal')
    @include('resellerhub::livewire.dashboard.modals.branding-modal')
    @include('resellerhub::livewire.dashboard.modals.package-modal')

    {{-- Custom Dynamic Fields Modal --}}
    @if ($showCustomFieldsModal)
        <x-ui.modal show="true" close="$wire.closeCustomFieldsModal()" max-width="max-w-xl"
                    aria-labelledby="custom-fields-modal-title" role="dialog" aria-modal="true">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                                    id="custom-fields-modal-title">
                                    {{ $activeCustomStepTitle }}
                                </h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                    {{ $activeCustomStepDescription ?: 'لطفاً فیلدهای زیر را برای تکمیل راه‌اندازی با دقت تکمیل نمایید.' }}
                                </p>
                            </div>
                        </div>
                        <button type="button" wire:click="closeCustomFieldsModal" aria-label="بستن"
                                class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>

                    <form wire:submit.prevent="saveCustomFields" class="space-y-4 m-0 pt-4 border-t border-gray-100 dark:border-gray-700/60">
                        <div class="space-y-4">
                            @if(empty($activeCustomStepFields))
                                <div
                                    class="p-6 text-center text-xs text-gray-500 dark:text-gray-400 bg-gray-50/70 dark:bg-gray-900/40 rounded-xl">
                                    فیلد سفارشی برای این مرحله پیکربندی نشده است. می‌توانید دکمه ثبت را جهت تأیید گام
                                    بزنید.
                                </div>
                            @else
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    @foreach($activeCustomStepFields as $field)
                                        @php
                                            $fName = $field['name'] ?? $field['field_name'] ?? '';
                                            $fLabel = $field['label'] ?? $fName;
                                            $fType = strtolower($field['type'] ?? $field['field_type'] ?? 'text');
                                            $fRequired = !empty($field['required']) || !empty($field['is_required']);
                                            $fPlaceholder = $field['placeholder'] ?? '';
                                            $isFull = ($fType === 'textarea');
                                        @endphp
                                        <div class="{{ $isFull ? 'sm:col-span-2' : 'sm:col-span-1' }} space-y-1.5">
                                            <div class="flex items-center justify-between">
                                                <label class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                                    {{ $fLabel }}
                                                    @if($fRequired)
                                                        <span class="text-rose-500 font-black">*</span>
                                                    @else
                                                        <span
                                                            class="text-[10px] text-gray-400 font-normal">(اختیاری)</span>
                                                    @endif
                                                </label>
                                            </div>

                                            @if($fType === 'textarea')
                                                <textarea wire:model.defer="customFieldsForm.{{ $fName }}"
                                                          rows="3"
                                                          placeholder="{{ $fPlaceholder }}"
                                                          class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 py-2.5 outline-none transition text-xs text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"></textarea>
                                            @elseif($fType === 'select')
                                                @php
                                                    $selectOpts = [];
                                                    if (is_array($field['options'] ?? null)) {
                                                        $selectOpts = $field['options'];
                                                    } elseif (!empty($field['options'])) {
                                                        $selectOpts = array_map('trim', explode(',', $field['options']));
                                                    }
                                                @endphp
                                                <select wire:model.defer="customFieldsForm.{{ $fName }}"
                                                        class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 py-2.5 outline-none transition text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                                    <option value="">انتخاب کنید...</option>
                                                    @foreach($selectOpts as $opt)
                                                        <option value="{{ $opt }}">{{ $opt }}</option>
                                                    @endforeach
                                                </select>
                                            @elseif($fType === 'checkbox')
                                                <div
                                                    class="flex items-center justify-between p-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900">
                                                    <span
                                                        class="text-xs text-gray-700 dark:text-gray-300 font-medium">{{ $fPlaceholder ?: 'فعال‌سازی / تأیید' }}</span>
                                                    <label class="relative inline-flex items-center cursor-pointer">
                                                        <input type="checkbox"
                                                               wire:model.defer="customFieldsForm.{{ $fName }}"
                                                               value="1" class="sr-only peer">
                                                        <div
                                                            class="w-10 h-5 bg-gray-200 peer-focus:outline-none rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-indigo-600"></div>
                                                    </label>
                                                </div>
                                            @elseif($fType === 'currency')
                                                <div class="relative">
                                                    <input type="number"
                                                           wire:model.defer="customFieldsForm.{{ $fName }}"
                                                           placeholder="{{ $fPlaceholder ?: 'مبلغ به تومان' }}"
                                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 py-2.5 outline-none transition pl-14 text-xs font-mono dir-ltr text-left text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                                    <span
                                                        class="absolute inset-y-0 left-0 flex items-center px-3 text-[11px] font-bold text-gray-400 bg-gray-100 dark:bg-gray-800 border-r border-gray-200 dark:border-gray-700 rounded-l-xl">تومان</span>
                                                </div>
                                            @elseif($fType === 'url')
                                                <input type="url" wire:model.defer="customFieldsForm.{{ $fName }}"
                                                       placeholder="{{ $fPlaceholder ?: 'https://...' }}"
                                                       class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 py-2.5 outline-none transition text-xs font-mono dir-ltr text-left text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                            @elseif($fType === 'time')
                                                <input type="time" wire:model.defer="customFieldsForm.{{ $fName }}"
                                                       class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 py-2.5 outline-none transition text-xs font-mono text-center text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                            @elseif($fType === 'mobile')
                                                <input type="tel" wire:model.defer="customFieldsForm.{{ $fName }}"
                                                       placeholder="{{ $fPlaceholder ?: '۰۹xxxxxxxxx' }}"
                                                       class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 py-2.5 outline-none transition text-xs font-mono dir-ltr text-left text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                                            @else
                                                <input
                                                    type="{{ in_array($fType, ['number', 'email', 'date', 'tel']) ? $fType : 'text' }}"
                                                    wire:model.defer="customFieldsForm.{{ $fName }}"
                                                    placeholder="{{ $fPlaceholder }}"
                                                    class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900/50 px-3.5 py-2.5 outline-none transition text-xs text-gray-900 dark:text-white placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 {{ in_array($fType, ['number', 'tel', 'email']) ? 'dir-ltr text-left' : '' }}">
                                            @endif

                                            @error('customFieldsForm.' . $fName)
                                            <p class="text-[11px] text-rose-500 font-bold mt-1">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            <div
                                class="p-3.5 rounded-xl bg-indigo-50/60 dark:bg-indigo-950/20 flex items-start gap-2.5 text-xs leading-relaxed text-indigo-900 dark:text-indigo-300">
                                <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none"
                                     viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                <span>اطلاعات ثبت‌شده در این گام به شکل پایدار در بخش پروفایل و اطلاعات کاربری شما ذخیره می‌شوند و بعد از پایان تور نیز همواره قابل مشاهده و ویرایش هستند.</span>
                            </div>
                        </div>

                        <div
                            class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                            <button
                                type="button"
                                wire:click="closeCustomFieldsModal"
                                class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                                انصراف
                            </button>
                            <button
                                type="submit"
                                class="w-full sm:w-auto h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                </svg>
                                <span>ذخیره اطلاعات و تأیید گام</span>
                            </button>
                        </div>
                    </form>
        </x-ui.modal>
    @endif

    @includeIf('resellerhub::partials.invoice-payment-modal')
    @includeIf('resellerhub::partials.renewal-limit-modal')
</div>
