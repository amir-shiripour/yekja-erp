@php use Modules\ResellerHub\App\Services\DomainVerificationService; @endphp
@extends('layouts.user')

@section('title', 'تنظیمات سامانه نمایندگی')

@php
    $defaultDuration = $settings['default_plan_duration_months'] ?? 12;
    $autoSuspend = !empty($settings['auto_suspend_expired']);
    $gracePeriod = $settings['grace_period_days'] ?? 7;
    $notifyDays = $settings['notify_days_before_expiry'] ?? 14;
    $notifyEmail = $settings['notification_email'] ?? ($reseller->support_email ?? '');
    $notifyMobile = $settings['notification_mobile'] ?? ($reseller->support_phone ?? '');
    $allowCustomDomain = isset($settings['allow_custom_domains']) ? (bool)$settings['allow_custom_domains'] : true;
    $enableDefaultPackageRegistration = !empty($settings['enable_default_package_registration']);
    $defaultPackageId = $settings['default_package_id'] ?? null;
    $resellerPackages = $resellerPackages ?? collect([]);
    $customDomainYearlyPrice = (int)($settings['custom_domain_yearly_price'] ?? 0);
    $customDomainMonthlyPrice = (int)($settings['custom_domain_monthly_price'] ?? 0);
    $customDomainSetupFee = (int)($settings['custom_domain_setup_fee'] ?? 0);
    $brandPrimaryColor = $settings['brand_primary_color'] ?? '#4f46e5';
    $whiteLabelYearlyPrice = (int)($settings['white_label_yearly_price'] ?? 0);
    $whiteLabelMonthlyPrice = (int)($settings['white_label_monthly_price'] ?? 0);
    $whiteLabelSetupFee = (int)($settings['white_label_setup_fee'] ?? 0);

    $domainService = app(DomainVerificationService::class);
    $cnameTarget = $domainService->getTargetCname();

    $currency = $currency ?? ($settings['currency'] ?? 'toman');
    $currencyLabel = $currencyLabel ?? reseller_currency_label($currency);
    $catalog = $catalog ?? collect([]);

    $tabs = [
        'general'       => ['label' => 'عمومی', 'icon' => 'clock'],
        'tour'          => ['label' => 'تور راه‌اندازی', 'icon' => 'flag'],
        'branding'      => ['label' => 'برند و ظاهر', 'icon' => 'sparkles'],
        'finance'       => ['label' => 'مالی و فاکتور', 'icon' => 'coin'],
        'portal'        => ['label' => 'پرتال و تعرفه‌ها', 'icon' => 'globe'],
        'kyc'           => ['label' => 'احراز هویت', 'icon' => 'identification'],
        'automation'    => ['label' => 'اتوماسیون', 'icon' => 'bolt'],
        'tenancy'       => ['label' => 'چندمستاجری', 'icon' => 'shield-check'],
    ];

    $isSuperAdmin = $isSuperAdmin ?? (auth()->user() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super-admin'));
    if ($isSuperAdmin) {
        $tabs['database'] = ['label' => 'استخراج دیتابیس', 'icon' => 'database'];
    }

    $initialTab = request('tab', session('active_tab', 'general'));
    if ($initialTab === 'pricing') {
        $initialTab = 'finance';
    }
    if ($initialTab === 'database' && !$isSuperAdmin) {
        $initialTab = 'general';
    }
@endphp

@section('content')
    <div x-data="resellerSettingsManager(window.resellerSettingsConfig)"
         class="max-sm:[&_input::placeholder]:text-xs max-sm:[&_textarea::placeholder]:text-xs max-w-screen-2xl mx-auto space-y-4 sm:space-y-6 relative w-full max-w-full min-w-0"
         style="overflow-x: clip;">

        @include('resellerhub::partials.toast')

        {{-- Hero Header --}}
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
            <div class="flex items-center justify-between gap-3 sm:gap-x-6">
                <div class="flex items-center gap-2 sm:gap-3 min-w-0 flex-1">
                    <a href="{{ \Illuminate\Support\Facades\Route::has('reseller.dashboard') ? route('reseller.dashboard') : url('/') }}"
                       title="بازگشت به داشبورد" aria-label="بازگشت به داشبورد"
                       class="inline-flex items-center justify-center shrink-0 text-gray-500 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                        <svg class="w-4 h-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                    </a>
                    <span
                        class="hidden sm:flex shrink-0 items-center justify-center w-12 h-12 rounded-xl bg-indigo-600 text-white shadow-xs">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="3"></circle>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>
                        </svg>
                    </span>
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                        تنظیمات سامانه نمایندگی
                    </h1>
                </div>

                <div class="flex items-center justify-end gap-2 shrink-0">
                    @include('resellerhub::partials.quick-access')
                </div>
            </div>
        </header>

        {{-- Main Settings Form with Tabs --}}
        <form @submit.prevent="saveSettings($el)"
              method="POST"
              action="{{ route('reseller.settings.update') }}"
              enctype="multipart/form-data"
              data-no-spinner="true"
              class="space-y-4 sm:space-y-6 w-full max-w-full min-w-0">
            @csrf

            {{-- Sticky Tab Navigation Bar --}}
            <input type="hidden" name="active_tab" x-model="activeTab">
            <input type="hidden" name="allow_custom_domains" :value="allowCustomDomains ? '1' : '0'">
            @php
                $tabIconPaths = [
                    'clock' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
                    'flag' => 'M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9',
                    'sparkles' => 'M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01',
                    'coin' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
                    'globe' => 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9',
                    'identification' => 'M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2',
                    'bolt' => 'M13 10V3L4 14h7v7l9-11h-7z',
                    'shield-check' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
                    'database' => 'M4 7v10c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3V7M4 7c0-2 1.5-3 3.5-3h9c2 0 3.5 1 3.5 3M4 7c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3m0 5c0 2 1.5 3 3.5 3h9c2 0 3.5-1 3.5-3',
                ];
                $settingsTabs = collect($tabs)->map(fn ($t, $key) => [
                    'key' => $key,
                    'label' => $t['label'],
                    'icon' => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="' . ($tabIconPaths[$t['icon']] ?? '') . '"/></svg>',
                ])->values()->all();
            @endphp
            <div class="sticky top-20 z-30">
                <div class="hidden md:block bg-white dark:bg-gray-800 backdrop-blur-md rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs [&>div]:border-b-0 [&>div]:rounded-2xl">
                    <x-ui.responsive-tabs :tabs="$settingsTabs" active-var="activeTab" :primary-count="2"/>
                </div>
                {{-- Mobile: tabs as a dropdown --}}
                <div class="md:hidden">
                    <x-ui.select x-model="activeTab" :searchable="false" :clearable="false" value="general"
                                 :options="array_map(fn ($t) => ['value' => $t['key'], 'label' => $t['label']], $settingsTabs)"/>
                </div>
            </div>

            {{-- Tab 1: General --}}
            @include('resellerhub::user.settings.tabs.tab-general')

            {{-- Tab: Onboarding Tour --}}
            @include('resellerhub::user.settings.tabs.tab-tour')

            {{-- Tab 2: Branding & White-label --}}
            @include('resellerhub::user.settings.tabs.tab-branding')

            {{-- Tab 3: Finance & Invoicing --}}
            @include('resellerhub::user.settings.tabs.tab-finance')

            {{-- Tab: Portal & Public Pricing Customization --}}
            @include('resellerhub::user.settings.tabs.tab-portal')

            {{-- Tab 5: Automation & Workflows --}}
            @include('resellerhub::user.settings.tabs.tab-automation')

            {{-- Sticky Save Action Bar --}}
            <div class="sticky bottom-24 md:bottom-4 mt-6 max-w-full min-w-0 transition-all duration-200"
                 :class="{ 'z-10': defaultPackageDropdownOpen, 'z-30': !defaultPackageDropdownOpen }"
                 x-show="activeTab !== 'automation' && activeTab !== 'kyc' && activeTab !== 'tenancy' && activeTab !== 'database'">
                <x-ui.submit-bar :sticky="false" :show-cancel="false" alpine-loading="saving"
                                 submit-label="ذخیره تنظیمات" loading-label="در حال ذخیره‌سازی..."
                                 class="max-w-full min-w-0" />
            </div>
        </form>

        @include('resellerhub::user.settings.tabs.tab-kyc')

        @include('resellerhub::user.settings.tabs.tab-tenancy')

        @if($isSuperAdmin)
            @include('resellerhub::user.settings.tabs.tab-database')
        @endif

        @include('resellerhub::user.settings.modals.confirm-seed-modal')
    </div>

    @include('resellerhub::user.packages.partials.icons-script')

    @include('resellerhub::user.settings.partials.settings-script')
@endsection
