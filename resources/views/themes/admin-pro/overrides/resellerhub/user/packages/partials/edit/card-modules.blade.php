<div class="flex items-center gap-3 min-w-0">
    <span class="{{ $stepNumberClass }}">۲</span>
    <h2 class="text-base font-black text-gray-900 dark:text-white">ماژول‌ها، قابلیت‌ها و تعرفه‌ها</h2>
</div>

<x-ui.card body-class="p-3 sm:px-5 flex items-center justify-between gap-2">
    <x-ui.badge variant="gray" class="whitespace-nowrap max-sm:text-[10px]! max-sm:px-2!"><span x-text="'منتخب: ' + faNum(selectedModules.length) + ' ماژول • ' + faNum(selectedFeatures.length) + ' قابلیت'"></span></x-ui.badge>
    <div class="flex items-center gap-1.5 sm:gap-2 shrink-0 max-sm:[&>button]:px-2! max-sm:[&>button]:text-[11px]!">
        <x-ui.link-button tone="indigo" :arrow="false" x-on:click="selectAllAllowed()" :class="$lbIcon"
                          x-show="!allModules.filter(m => isModuleAllowed(m.slug)).every(m => isModuleSelected(m.slug))">
            <svg class="max-sm:hidden w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            {{ __('resellerhub::messages.packages.form.select_all') }}
        </x-ui.link-button>
        <x-ui.link-button tone="rose" :arrow="false" x-on:click="deselectAll()" :class="$lbIcon" x-show="selectedModules.length > 0">
            <svg class="max-sm:hidden w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            {{ __('resellerhub::messages.packages.form.deselect_all') }}
        </x-ui.link-button>
    </div>
</x-ui.card>

{{-- Module cards sit directly on the page; items-start so an opened card never stretches its neighbours --}}
<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 items-start">
    <template x-for="mod in allModules" :key="mod.slug">
        <div class="min-w-0 rounded-2xl border shadow-xs transition-colors duration-200"
             :class="!isModuleAllowed(mod.slug)
                 ? 'border-gray-200/70 dark:border-gray-700/50 bg-gray-100 dark:bg-gray-800/40 cursor-not-allowed'
                 : (isModuleSelected(mod.slug)
                     ? 'border-indigo-200 dark:border-indigo-800/60 bg-white dark:bg-gray-800'
                     : 'border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800')">

            <div class="p-4 space-y-2">
                <div class="flex items-center justify-between gap-3 min-h-5">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="text-xs sm:text-sm font-bold truncate" :title="mod.title"
                              :class="isModuleAllowed(mod.slug) ? 'text-gray-900 dark:text-white' : 'text-gray-600 dark:text-gray-400'"
                              x-text="mod.title"></span>
                        <span class="size-1.5 rounded-full shrink-0 transition-colors" :class="isModuleAllowed(mod.slug) && isModuleSelected(mod.slug) ? 'bg-indigo-500' : 'bg-gray-300 dark:bg-gray-600'"></span>
                    </div>
                    <span x-show="isModuleAllowed(mod.slug)" class="inline-flex shrink-0">
                        <x-ui.toggle size="sm" name="modules[]"
                                     x-bind:value="mod.slug"
                                     x-bind:checked="isModuleSelected(mod.slug)"
                                     x-bind:disabled="!mod.is_allowed"
                                     @change="toggleModule(mod.slug)"
                                     x-bind:aria-label="mod.title" />
                    </span>
                    <x-ui.badge variant="rose" class="shrink-0 whitespace-nowrap text-[10px]!" x-show="!isModuleAllowed(mod.slug)">
                        <span class="inline-flex items-center gap-1">
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            <span x-text="mod.is_platform ? 'ماژول زیرساخت پلتفرم' : '{{ __('resellerhub::messages.packages.form.disallowed_reseller') }}'"></span>
                        </span>
                    </x-ui.badge>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-2 mt-5">
                    <span class="min-w-0 text-[11px] text-gray-400 truncate" dir="ltr" x-text="mod.slug"></span>
                    <div class="flex flex-wrap items-center justify-end gap-1.5 ms-auto">
                        {{-- the tip button is stretched over the badge, so the whole badge opens it --}}
                        <x-ui.badge variant="gray" class="relative whitespace-nowrap" x-show="getModuleFeatures(mod.slug).length === 0">
                            <span class="inline-flex items-center gap-1">
                                بدون قابلیت تفکیکی
                                <x-ui.info-tip class="static! [&>button]:after:absolute [&>button]:after:inset-0 [&_[role=tooltip]]:start-auto! [&_[role=tooltip]]:-end-2" title="بدون قابلیت تفکیکی" text="این ماژول فاقد قابلیت تفکیک‌پذیر یا سهمیه عددی است (با فعال‌سازی ماژول، تمامی امکانات آن در پکیج لحاظ می‌گردند)."/>
                            </span>
                        </x-ui.badge>
                        <x-ui.badge variant="indigo" class="whitespace-nowrap" x-show="getModuleBooleanFeatures(mod.slug).length > 0"><span x-text="faNum(getSelectedModuleFeaturesCount(mod.slug)) + ' از ' + faNum(getModuleBooleanFeatures(mod.slug).length) + ' قابلیت فعال'"></span></x-ui.badge>
                        <x-ui.badge variant="gray" class="whitespace-nowrap" x-show="getModuleQuotas(mod.slug).length > 0"><span x-text="faNum(getModuleQuotas(mod.slug).length) + ' سهمیه عددی'"></span></x-ui.badge>
                    </div>
                </div>
            </div>

            {{-- Quotas and features of the module (only when it has any) --}}
            <template x-if="getModuleFeatures(mod.slug).length > 0">
                <div class="border-t border-gray-100 dark:border-gray-700/60">
                    <button type="button" @click="toggleModuleAccordion(mod.slug)" :aria-expanded="isModuleExpanded(mod.slug)"
                            class="w-full px-4 py-2.5 flex items-center justify-between gap-2 text-start text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition-colors cursor-pointer select-none">
                        <span class="flex items-center gap-1.5 min-w-0">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/></svg>
                            <span>{{ __('resellerhub::messages.packages.form.module_features_quotas_label') }}</span>
                        </span>
                        <svg class="w-4 h-4 shrink-0 transition-transform duration-200" :class="isModuleExpanded(mod.slug) ? 'rotate-180' : 'text-gray-400'"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>

                    <div x-show="isModuleExpanded(mod.slug)" x-collapse x-cloak>
                        <div class="p-4 flex flex-col gap-4 bg-gray-50/70 dark:bg-gray-900/30 border-t border-gray-100 dark:border-gray-700/60 rounded-b-2xl">
                            {{-- Numeric quotas --}}
                            <template x-if="getModuleQuotas(mod.slug).length > 0">
                                <div class="flex flex-col gap-2">
                                    <div class="flex items-center justify-end gap-2">
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400">خالی = نامحدود</span>
                                    </div>
                                    <template x-for="q in getModuleQuotas(mod.slug)" :key="q.key">
                                        <label class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                                            <span class="min-w-0 text-xs text-gray-700 dark:text-gray-300 leading-snug"
                                                  x-text="q.title" :title="q.description || q.title"></span>
                                            <input type="number" min="0"
                                                   :name="`limits[${q.key}]`"
                                                   x-model="moduleLimits[q.key]"
                                                   :disabled="!isModuleSelected(mod.slug)"
                                                   placeholder="{{ __('resellerhub::messages.packages.form.unlimited_placeholder') }}"
                                                   dir="ltr"
                                                   class="w-28 h-9 mr-auto shrink-0 text-center rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/60 px-2 text-xs font-bold text-gray-900 dark:text-gray-100 placeholder:text-[11px] placeholder:font-normal placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition disabled:opacity-50">
                                        </label>
                                    </template>
                                </div>
                            </template>

                            {{-- On/off features --}}
                            <template x-if="getModuleBooleanFeatures(mod.slug).length > 0">
                                <div class="flex flex-col gap-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="text-sm md:text-xs font-black md:font-bold text-gray-900 md:text-gray-700 dark:text-gray-100 md:dark:text-gray-300">امکانات پکیج:</span>
                                        <div class="flex items-center gap-1.5">
                                            <x-ui.link-button tone="indigo" :arrow="false" class="px-2.5! py-1! text-[11px]!" x-on:click="selectAllModuleFeatures(mod.slug)"
                                                              x-show="getSelectedModuleFeaturesCount(mod.slug) < getModuleBooleanFeatures(mod.slug).length"
                                                              x-bind:disabled="!isModuleSelected(mod.slug)">{{ __('resellerhub::messages.packages.form.select_all') }}</x-ui.link-button>
                                            <x-ui.link-button tone="rose" :arrow="false" class="px-2.5! py-1! text-[11px]!" x-on:click="deselectAllModuleFeatures(mod.slug)"
                                                              x-show="getSelectedModuleFeaturesCount(mod.slug) > 0"
                                                              x-bind:disabled="!isModuleSelected(mod.slug)">{{ __('resellerhub::messages.packages.form.deselect_all_short') }}</x-ui.link-button>
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1.5 max-h-56 overflow-y-auto scrollbar-thin pe-0.5">
                                        <template x-for="feat in getModuleBooleanFeatures(mod.slug)" :key="feat.key">
                                            <div class="shrink-0 flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60"
                                                 :class="!isModuleSelected(mod.slug) ? 'opacity-60' : ''"
                                                 :title="feat.description || feat.title">
                                                <x-ui.checkbox size="sm" label-expr="feat.title"
                                                               x-bind:checked="isFeatureSelected(feat.key)"
                                                               @change="toggleFeature(feat.key, mod.slug)"
                                                               x-bind:disabled="!isModuleSelected(mod.slug)" />
                                                <span class="size-1.5 rounded-full shrink-0 transition-colors" :class="isModuleSelected(mod.slug) && isFeatureSelected(feat.key) ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600'"></span>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>
