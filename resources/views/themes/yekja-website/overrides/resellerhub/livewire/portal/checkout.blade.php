@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Livewire\Portal\Checkout;
    use Modules\ResellerHub\App\Models\ResellerPackage;

    $currencyLabel = $currencyLabel ?? reseller_currency_label();
    $urlScheme = $urlScheme ?? (request()?->getScheme() ? request()?->getScheme() . '://' : 'https://');
    $colorPresets = $colorPresets ?? ResellerHelper::getColorPresets();
    // Formatted price with a smaller currency label (تومان/ریال)
    $money = fn ($amount) => new \Illuminate\Support\HtmlString(str_replace(e($currencyLabel), '<span class="text-[0.75em] font-medium">' . e($currencyLabel) . '</span>', e(ResellerHelper::formatPrice($amount, $currencyLabel))));
@endphp
<div class="yk-checkout yk-dots min-h-screen bg-gray-50 dark:bg-gray-950 font-sans antialiased"
     x-data="{ cur: $wire.entangle('step') }">
    <x-ui.leave-confirm />
    <x-ui.toast />

    @include('themes.yekja-website.partials.portal-topbar', ['leaveGuard' => true])

    <main class="max-w-6xl mx-auto px-4 sm:px-6 pb-10 space-y-4 sm:space-y-6" data-leave-guard>
        @include('resellerhub::livewire.portal.checkout-partials.header-stepper')

        @if(!auth()->check())
            {{-- Same x-show as the authed step wrapper: Livewire morph reuses this
                 element when the guest logs in mid-checkout, and Alpine only keeps
                 directives that were present since initialisation. --}}
            <div class="space-y-4 sm:space-y-6" x-show="cur == 1">
                @include('resellerhub::livewire.portal.checkout-partials.step-1-package')
                @include('resellerhub::livewire.portal.checkout-partials.step-0-identity')
            </div>
        @else
            {{-- Both steps stay in the DOM so step switching is instant on the
                 client; the entangled `cur` mirrors `step` to Livewire. --}}
            <div class="space-y-4 sm:space-y-6" x-show="cur == 1" @if($step !== 1) style="display:none" @endif>
                @include('resellerhub::livewire.portal.checkout-partials.step-1-buyer')
                @include('resellerhub::livewire.portal.checkout-partials.step-1-package')
            </div>
            @if($selectedPackage)
                <div x-show="cur == 2" @if($step !== 2) style="display:none" @endif>
                    @include('resellerhub::livewire.portal.checkout-partials.step-4-payment')
                </div>
            @endif
        @endif
    </main>

    <style>
        [x-cloak] { display: none !important; }
        .hide-scrollbar::-webkit-scrollbar { display: none; }
        .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
    @include('resellerhub::user.packages.partials.icons-script')
    @script
    <script>
        // failed step submit: toast + bring the first invalid field into view
        Livewire.hook('commit', ({ component, commit, succeed }) => {
            if (component.id !== $wire.$id || !commit.calls.some(c => c.method === 'nextStep')) return;
            succeed(() => setTimeout(() => {
                const bad = $wire.$el.querySelector('[data-invalid]');
                if (!bad) return;
                const field = bad.matches('input, textarea') ? bad : (bad.querySelector('input, textarea') || bad.parentElement.querySelector('input:not([type=file]), textarea') || bad);
                bad.scrollIntoView({ behavior: 'smooth', block: 'center' });
                field.focus?.({ preventScroll: true });
            }, 60));
        });
    </script>
    @endscript
</div>
