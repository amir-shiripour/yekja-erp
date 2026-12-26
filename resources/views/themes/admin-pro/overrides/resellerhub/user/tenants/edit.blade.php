@php
    use Modules\ResellerHub\App\Models\ResellerSetting;
    use Modules\ResellerHub\App\Models\ResellerSubAccount;
    use Morilog\Jalali\Jalalian;
    @endphp

@extends('layouts.user')

@section('title', 'ویرایش سامانه: ' . $tenant->name)

@php
    $subAccount = $subAccount ?? ($tenant->subAccount ?: ResellerSubAccount::where('tenant_id', $tenant->id)->first());
    $initialActiveModules = $tenant->modules->pluck('module_slug')->toArray();

    $tenantBranding = is_array($tenant->branding) ? $tenant->branding : [];
    $isCustom = !empty($tenantBranding['is_custom']);
    $brandTitle = $tenantBranding['brand_title'] ?? '';
    $brandPrimaryColor = $tenantBranding['brand_primary_color'] ?? ($resellerPrimaryColor ?? '#4f46e5');
    $brandLogoUrl = !empty($tenantBranding['brand_logo']) ? \Illuminate\Support\Facades\Storage::url($tenantBranding['brand_logo']) : null;
    $brandFaviconUrl = !empty($tenantBranding['brand_favicon']) ? \Illuminate\Support\Facades\Storage::url($tenantBranding['brand_favicon']) : null;
    $brandFooterText = $tenantBranding['brand_footer_text'] ?? '';
    $supportPhone = $tenantBranding['support_phone'] ?? '';
    $supportEmail = $tenantBranding['support_email'] ?? '';
    $resellerSettings = ResellerSetting::allForReseller($reseller->id);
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
    $currencyLabel = reseller_currency_label($resellerSettings['currency'] ?? 'toman');

    $initialSelectedFeatures = [];
    foreach ($catalog as $cMod) {
        $cSlug = strtolower(trim($cMod['slug']));
        $cFeatKeys = collect($cMod['features'] ?? [])->pluck('key')->toArray();
        if (!empty($tenantFeatures)) {
            $initialSelectedFeatures[$cSlug] = array_values(array_intersect($cFeatKeys, $tenantFeatures));
        } else {
            $initialSelectedFeatures[$cSlug] = in_array($cSlug, $initialActiveModules, true) ? $cFeatKeys : [];
        }
    }
    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:gap-1.5';
@endphp

@section('content')
    @include('resellerhub::user.packages.partials.icons-script')
    @include('resellerhub::user.tenants.partials.edit-wizard.edit-script')

    {{-- module script keeps toasts in local state; forward them to the layout's x-ui.toast --}}
    <div x-data="tenantEditor(window.tenantEditorConfig)"
         x-init="$watch('toast.show', v => { if (v && toast.message) window.showToast?.(toast.message, toast.type) })"
         class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8 relative">

        @include('resellerhub::partials.toast')

        {{-- failed step: the wizard already toasts the reason; bring the first error line into view and focus its field --}}
        <div class="hidden" x-effect="Object.keys(errors || {}).length && $nextTick(() => {
                const bad = [...$root.querySelectorAll('[data-invalid]')].find(e => e.offsetParent !== null);
                if (!bad) return;
                bad.scrollIntoView({ behavior: 'smooth', block: 'center' });
                setTimeout(() => bad.closest('div:has(input:not([type=hidden]), select, textarea)')?.querySelector('input:not([type=hidden]), select, textarea')?.focus({ preventScroll: true }), 350);
            })"></div>


        {{-- Header & Title --}}
        {{-- Header (admin-pro) + Stepper --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs">
            <div class="flex max-sm:flex-col sm:items-center justify-between gap-3 sm:gap-6">
                <div class="flex items-center gap-2 min-w-0">
                    <x-ui.back-button :href="route('reseller.tenants.show', $tenant->id)" label="بازگشت به جزییات سامانه"
                                       x-on:click.prevent="$dispatch('confirm-leave', { url: $el.href, force: updatedTenant !== null })" />
                    <span class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                        <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                    </span>
                    <h1 class="min-w-0 text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate">
                        ویرایش سامانه: {{ $tenant->name }}
                    </h1>
                </div>
            </div>

            <div x-show="updatedTenant === null" class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                <x-ui.stepper
                    model="currentStep"
                    onStepClick="goToStep"
                    :steps="[
                        ['key' => 'identity', 'label' => 'آدرس و ظاهر سامانه', 'short' => 'آدرس و ظاهر'],
                        ['key' => 'user', 'label' => 'اطلاعات کاربری سامانه', 'short' => 'کاربر'],
                        ['key' => 'modules', 'label' => 'ماژول‌ها و امکانات', 'short' => 'ماژول‌ها'],
                    ]"
                />
            </div>
        </header>

        {{-- Success State Screen --}}
        @include('resellerhub::user.tenants.partials.edit-wizard.success-screen')

        {{-- Main 3-Step Edit Form --}}
        <x-ui.leave-confirm />

        <form data-leave-guard x-show="updatedTenant === null"
              @submit.prevent="submitForm($el)"
              method="POST"
              action="{{ route('reseller.tenants.update', $tenant->id) }}"
              class="space-y-4 sm:space-y-6">
            @csrf
            @method('PUT')

            {{-- Marker: the modules step was explicitly submitted, even if all switches are off. --}}
            <input type="hidden" name="modules_present" value="1">

            {{-- General Error Alert --}}
            {{-- خطای کلی فقط در toast نمایش داده می‌شود (showToast در edit-script) --}}

            {{-- Step 1: Business Identity & Domains --}}
            @include('resellerhub::user.tenants.partials.edit-wizard.step-1-identity')

            {{-- Step 2: Manager & SubAccount Selection --}}
            @include('resellerhub::user.tenants.partials.edit-wizard.step-2-admin')

            {{-- Step 3: Modules & Final Submission --}}
            @include('resellerhub::user.tenants.partials.edit-wizard.step-3-modules')
        </form>

        {{-- Quick Create Sub-Account Modal --}}
        @include('resellerhub::user.tenants.partials.edit-wizard.modals.quick-subaccount-modal')
    </div>

    @include('resellerhub::partials.prevent-double-submit')
@endsection
