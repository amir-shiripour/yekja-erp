@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Livewire\Portal\Checkout;
    use Modules\ResellerHub\App\Models\ResellerPackage;

    $currencyLabel = $currencyLabel ?? reseller_currency_label();
    $urlScheme = $urlScheme ?? (request()?->getScheme() ? request()?->getScheme() . '://' : 'https://');
    $colorPresets = $colorPresets ?? ResellerHelper::getColorPresets();
@endphp
<div class="yk-checkout yk-dots min-h-screen bg-gray-50 dark:bg-gray-950 font-sans antialiased">
    <link rel="stylesheet" href="{{ asset('themes/yekja-website/css/checkout.css') }}">
    {{-- Follow the website's saved light/dark choice (shared-shell.js stores it as yekja_theme) --}}
    <script>document.documentElement.classList.toggle('dark', localStorage.getItem('yekja_theme') === 'dark');</script>

    <x-ui.leave-confirm />

    {{-- Site bar: same brand lockup and theme button as the website header --}}
    <header class="max-w-6xl mx-auto px-4 sm:px-6 h-16 sm:h-[74px] flex items-center justify-between">
        <a href="{{ url('/') }}" class="inline-flex items-center gap-2.5"
           @click.prevent="$dispatch('confirm-leave', { url: $el.href })">
            <img src="{{ asset('themes/yekja-website/images/icon-512x512.webp') }}" alt="لوگوی یکجا" width="38" height="38"
                 class="size-[38px] rounded-[10px] border border-gray-200 dark:border-gray-700 object-cover">
            <span class="flex flex-col leading-[1.15]">
                <span class="text-[19px] font-black text-gray-900 dark:text-white">یکجا</span>
                <span class="text-[9.5px] font-bold tracking-[0.08em] text-gray-500 dark:text-gray-400" dir="ltr">YEKJA.APP</span>
            </span>
        </a>
        <button type="button" aria-label="تغییر تم"
                onclick="const d = !document.documentElement.classList.contains('dark'); document.documentElement.classList.toggle('dark', d); localStorage.setItem('yekja_theme', d ? 'dark' : 'light');"
                class="size-10 rounded-[10px] border border-gray-200 dark:border-gray-700 text-gray-900 dark:text-white inline-flex items-center justify-center hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors cursor-pointer">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
        </button>
    </header>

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
