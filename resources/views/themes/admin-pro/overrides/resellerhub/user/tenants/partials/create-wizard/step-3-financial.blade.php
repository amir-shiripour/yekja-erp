            <div x-show="currentStep === 3" x-cloak
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-6 sm:space-y-8">

                <div
                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 pb-4 border-b border-gray-100 dark:border-gray-700/50">
                    <div class="flex items-center gap-3">
                    <span
                        class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-sm flex items-center justify-center">۳</span>
                        <div>
                            <h2 class="text-base font-black text-gray-900 dark:text-white">انتخاب ماژول‌های فعال</h2>
                        </div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <button type="button" @click="selectAllAllowedModules()" x-show="selectedModules.length < allowedModulesCount()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 max-sm:px-2.5 max-sm:text-[10px] rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 font-bold transition-colors cursor-pointer whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            انتخاب همه مجازها
                        </button>
                        <button type="button" @click="deselectAllModules()" x-show="selectedModules.length > 0"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 max-sm:px-2.5 max-sm:text-[10px] rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 font-bold transition-colors cursor-pointer whitespace-nowrap">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            لغو انتخاب
                        </button>
                        <x-ui.badge variant="gray"><span x-text="'مجاز: ' + faNum(allowedModulesCount()) + ' ماژول'"></span></x-ui.badge>
                    </div>
                </div>


    @include('resellerhub::user.tenants.partials.create-wizard.step-3.packages-showcase')
    @include('resellerhub::user.tenants.partials.create-wizard.step-3.modules-grid')
    @include('resellerhub::user.tenants.partials.create-wizard.step-3.invoice-calculation')
</div>
