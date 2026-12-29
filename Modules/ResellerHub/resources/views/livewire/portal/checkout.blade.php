@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Livewire\Portal\Checkout;
    use Modules\ResellerHub\App\Models\ResellerPackage;

    $currencyLabel = $currencyLabel ?? reseller_currency_label();
    $urlScheme = $urlScheme ?? (request()?->getScheme() ? request()?->getScheme() . '://' : 'https://');
    $colorPresets = $colorPresets ?? ResellerHelper::getColorPresets();
@endphp
<div
    class="flex min-h-screen flex-col items-center bg-slate-50/70 p-4 sm:p-6 lg:p-8 dark:bg-gray-950 font-sans antialiased"
    x-data="{ cur: $wire.entangle('step') }">
    <div class="mb-8 w-full max-w-6xl pt-2 sm:pt-6">
        {{-- Header & Stepper Indicator --}}
        @include('resellerhub::livewire.portal.checkout-partials.header-stepper')

        @if(!auth()->check())
            {{-- Same x-show as the authed step wrapper: Livewire morph reuses this
                 element when the guest logs in mid-checkout, and Alpine only keeps
                 directives that were present since initialisation. --}}
            <div class="space-y-8" x-show="cur == 1">
                @include('resellerhub::livewire.portal.checkout-partials.step-1-package')
                @include('resellerhub::livewire.portal.checkout-partials.step-0-identity')
            </div>
        @else
            {{-- Both steps stay in the DOM so step switching is instant on the
                 client; the entangled `cur` mirrors `step` to Livewire. --}}
            <div x-show="cur == 1" @if($step !== 1) style="display:none" @endif>
                <div class="space-y-8">
                    @include('resellerhub::livewire.portal.checkout-partials.step-1-buyer')
                    @include('resellerhub::livewire.portal.checkout-partials.step-1-package')
                    @if($selectedPackage)
                        <div class="flex justify-end max-w-6xl mx-auto">
                            <button wire:click="nextStep" type="button" wire:loading.attr="disabled"
                                    class="rounded-xl bg-indigo-600 hover:bg-indigo-500 px-6 py-3 text-sm font-black text-white transition-colors disabled:opacity-60 cursor-pointer">
                                ادامه و مشاهده فاکتور
                            </button>
                        </div>
                    @endif
                </div>
            </div>
            @if($selectedPackage)
                <div x-show="cur == 2" @if($step !== 2) style="display:none" @endif>
                    @include('resellerhub::livewire.portal.checkout-partials.step-4-payment')
                </div>
            @endif
        @endif

        <style>
            /* Fix for x-cloak flash */
            [x-cloak] {
                display: none !important;
            }

            /* Hide scrollbar but keep functionality */
            .hide-scrollbar::-webkit-scrollbar {
                display: none;
            }

            .hide-scrollbar {
                -ms-overflow-style: none;
                scrollbar-width: none;
            }
        </style>
        @include('resellerhub::user.packages.partials.icons-script')
    </div>
</div>
