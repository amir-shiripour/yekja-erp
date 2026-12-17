@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Livewire\Portal\Checkout;
    use Modules\ResellerHub\App\Models\ResellerPackage;

    $currencyLabel = $currencyLabel ?? reseller_currency_label();
    $urlScheme = $urlScheme ?? (request()?->getScheme() ? request()?->getScheme() . '://' : 'https://');
    $colorPresets = $colorPresets ?? ResellerHelper::getColorPresets();
@endphp
<div class="yk-checkout yk-dots min-h-screen bg-gray-50 dark:bg-gray-950 font-sans antialiased">
    <x-ui.leave-confirm />

    @include('themes.yekja-website.partials.portal-topbar', ['leaveGuard' => true])

    <main class="max-w-6xl mx-auto px-4 sm:px-6 pb-10 space-y-4 sm:space-y-6" data-leave-guard>
        @include('resellerhub::livewire.portal.checkout-partials.header-stepper')

        @if($step === 1)
            @include('resellerhub::livewire.portal.checkout-partials.step-1-package')
            @include('resellerhub::livewire.portal.checkout-partials.step-2-domain')
            @include('resellerhub::livewire.portal.checkout-partials.step-3-branding')
        @endif

        @if($step === 2 && $selectedPackage)
            @include('resellerhub::livewire.portal.checkout-partials.step-4-payment')
        @endif
    </main>

    <style>
        [x-cloak] { display: none !important; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    @include('resellerhub::user.packages.partials.icons-script')
</div>
