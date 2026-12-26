            <x-ui.card x-show="currentStep === 3" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0" header-class="max-sm:flex-col! max-sm:items-stretch! sm:gap-4" body-class="p-4 sm:p-6 space-y-6 sm:space-y-8 flex-1">
<x-slot:header>
                    <div class="flex items-center gap-3">
                    <span
                        class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-sm flex items-center justify-center">۳</span>
                        <div>
                            <h2 class="text-base font-black text-gray-900 dark:text-white">انتخاب ماژول‌های فعال</h2>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        
                        <x-ui.badge variant="gray"><span x-text="'مجاز: ' + faNum(allowedModulesCount()) + ' ماژول'"></span></x-ui.badge>
                    </div>
                </x-slot:header>
                



    @include('resellerhub::user.tenants.partials.create-wizard.step-3.packages-showcase')
    @include('resellerhub::user.tenants.partials.create-wizard.step-3.modules-grid')
    @include('resellerhub::user.tenants.partials.create-wizard.step-3.invoice-calculation')
</x-ui.card>
