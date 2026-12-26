@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;use Modules\ResellerHub\App\Models\ResellerSetting;
    use Modules\ResellerHub\App\Services\DomainVerificationService;
    use Morilog\Jalali\Jalalian;
@endphp

@extends('layouts.user')

@section('title', 'ساخت سامانه جدید')

@php
    $resellersListForJs = collect($resellersList ?? [])->values();
    $modulesListForJs = collect($allModulesJson ?? [])->values();
    $defaultDuration = $defaultDuration ?? 12;
    $isSuperAdmin = $isSuperAdmin ?? false;

    $resellerSettings = ResellerSetting::allForReseller($reseller->id);
    $financialSettings = $financialSettings ?? $resellerSettings;
    $currency = $financialSettings['currency'] ?? ($resellerSettings['currency'] ?? ($currency ?? 'toman'));
    $currencyLabel = reseller_currency_label($currency);
    $defaultTaxRate = $defaultTaxRate ?? ($resellerSettings['default_tax_rate'] ?? 10);
    $defaultTaxMode = $defaultTaxMode ?? ($resellerSettings['tax_mode'] ?? 'invoice');
    $modulePricings = $modulePricings ?? [];
    $catalog = $catalog ?? collect([]);
    $invoiceNumbering = [
        'prefix'   => (string)($resellerSettings['invoice_prefix'] ?? 'INV-'),
        'middle'   => (string)($resellerSettings['invoice_middle_prefix'] ?? Jalalian::now()->getYear()),
        'suffix'   => (string)($resellerSettings['invoice_suffix'] ?? ''),
        'padding'  => (int)($resellerSettings['invoice_padding'] ?? 4),
        'auto'     => !empty($resellerSettings['invoice_auto']),
        'tax_mode' => (string)($resellerSettings['tax_mode'] ?? 'invoice'),
        'tax_rate' => (float)($resellerSettings['default_tax_rate'] ?? 10),
        'terms'    => (string)($resellerSettings['invoice_terms'] ?? ''),
        'footer'   => (string)($resellerSettings['invoice_footer_note'] ?? ''),
    ];

    $currentResellerData = [
        'id' => $reseller->id,
        'name' => $reseller->company_name ?: ($reseller->user?->name ?? 'نماینده #' . $reseller->id),
        'brand_title' => $reseller->brand_title ?: ($reseller->user?->name ?? ''),
        'user_email' => $reseller->user?->email ?? '',
        'user_mobile' => $reseller->user?->mobile ?? '',
        'allowed_slugs' => $reseller->allowedModuleSlugs(),
    ];

    $tenantCreatorConfigPayload = [
        'currentReseller' => $currentResellerData,
        'allModules' => $modulesListForJs,
        'defaultDuration' => $defaultDuration,
        'isSuperAdmin' => $isSuperAdmin,
        'packages' => $packages ?? [],
        // فقط کاربر از پیش انتخاب‌شده ارسال می‌شود؛ بقیه با جستجوی سمت سرور (sub-accounts.search) دریافت می‌شوند
        'subAccounts' => collect($subAccounts ?? [])->filter(fn ($sa) => (string) ($sa['id'] ?? '') === (string) (request('sub_account_id') ?: old('sub_account_id')))->values(),
        'packageStoreUrl' => route('reseller.packages.store'),
        'selectedPackageId' => request('package') ? (int)request('package') : null,
        'selectedSubAccountId' => request('sub_account_id') ? (int)request('sub_account_id') : (old('sub_account_id') ? (int)old('sub_account_id') : null),
        'oldLimits' => old('limits', []),
        'catalog' => $catalog ?? [],
        'modulePricings' => $modulePricings ?? [],
        'financialSettings' => $financialSettings ?? [],
        'enableModuleItemizedPricing' => !empty($financialSettings['enable_module_itemized_pricing']),
        'invoiceNumbering' => $invoiceNumbering ?? [],
        'currencyLabel' => $currencyLabel,
        'defaultTaxRate' => $defaultTaxRate ?? 10,
        'defaultTaxMode' => $defaultTaxMode ?? "invoice",
        'allowsCustomDomains' => ($reseller && method_exists($reseller, 'allowsCustomDomains') && $reseller->allowsCustomDomains()),
        'cnameTarget' => app(DomainVerificationService::class)->getTargetCname(),
        'durationOptions' => ResellerHelper::durationOptions(),
        'colorPresets' => ResellerHelper::whiteLabelColorPresets(),
    ];
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:gap-1.5';
@endphp

@section('content')
    @include('resellerhub::user.packages.partials.icons-script')
    @include('partials.jalali-date-picker')

    <div x-data="tenantCreator(window.tenantCreatorConfig)"
         class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8 relative">

        @include('resellerhub::partials.toast')

        {{-- failed step: the wizard already toasts the reason; bring the first error line into view and focus its field --}}
        <div class="hidden" x-effect="Object.keys(errors || {}).length && $nextTick(() => {
                const bad = [...$root.querySelectorAll('[data-invalid]')].find(e => e.offsetParent !== null);
                if (!bad) return;
                bad.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => bad.closest('div:has(input:not([type=hidden]), select, textarea)')?.querySelector('input:not([type=hidden]), select, textarea')?.focus({ preventScroll: true }), 350);
            })"></div>


        {{-- Header (admin-pro) + Stepper --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
            <div class="flex items-center justify-between gap-3 sm:gap-6">
                <div class="flex items-center gap-2 sm:gap-2 min-w-0">
                    <x-ui.back-button :href="route('reseller.dashboard')" label="بازگشت به داشبورد"
                                       x-on:click.prevent="$dispatch('confirm-leave', { url: $el.href, force: createdTenant !== null })" />
                    <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                    </span>
                    <h1 class="min-w-0 text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                        ساخت و راه‌اندازی سامانه جدید
                    </h1>
                </div>
            </div>

            <div x-show="createdTenant === null" class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                <x-ui.stepper
                    model="currentStep"
                    onStepClick="goToStep"
                    :steps="[
                        ['key' => 'identity', 'label' => 'آدرس و ظاهر سامانه', 'short' => 'آدرس و ظاهر'],
                        ['key' => 'user', 'label' => 'اطلاعات کاربری سامانه', 'short' => 'کاربر'],
                        ['key' => 'package', 'label' => 'پکیج و فاکتور', 'short' => 'پکیج و فاکتور'],
                    ]"
                />
            </div>
        </header>

        {{-- Success Screen --}}
        @include('resellerhub::user.tenants.partials.create-wizard.success-screen')

        {{-- Main Wizard Form --}}
        <x-ui.leave-confirm />

        <form data-leave-guard x-show="createdTenant === null"
              @submit.prevent="submitForm($el)"
              class="space-y-4 sm:space-y-6">
            @csrf

            @include('resellerhub::user.tenants.partials.create-wizard.error-alert')
            @include('resellerhub::user.tenants.partials.create-wizard.step-1-identity')
            @include('resellerhub::user.tenants.partials.create-wizard.step-2-packages')
            @include('resellerhub::user.tenants.partials.create-wizard.step-3-financial')
        </form>

        {{-- Modals --}}
        @include('resellerhub::user.tenants.partials.create-wizard.modals.save-package-modal')
        @include('resellerhub::user.tenants.partials.create-wizard.modals.quick-subaccount-modal')
    </div>

    {{-- Alpine Component Logic --}}
    @include('resellerhub::user.tenants.partials.create-wizard.wizard-script')

    @include('partials.jalali-date-picker')
    @include('resellerhub::partials.prevent-double-submit')
@endsection
