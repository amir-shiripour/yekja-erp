<div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-0 space-y-5 sm:space-y-0">
    <div
        class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 sm:px-6 sm:py-4 sm:border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-center gap-3">
            <div>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">انتخاب ماژول‌ها، قابلیت‌ها و
                    تعرفه‌های تفکیکی</h2>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2 text-xs">
            <div class="flex grow items-center gap-1.5">
                <button type="button" @click="selectAllAllowed()" x-show="!allModules.filter(m => m.is_allowed).every(m => isModuleSelected(m.slug))"
                        class="grow px-2.5 py-1 max-sm:px-2 max-sm:text-[10px] rounded-lg font-bold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300">انتخاب
                    همه
                </button>
                <button type="button" @click="deselectAll()" x-show="selectedModules.length > 0"
                        class="grow px-2.5 py-1 max-sm:px-2 max-sm:text-[10px] rounded-lg font-bold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300">{{ __('resellerhub::messages.packages.form.deselect_all') }}
                </button>
            </div>
            <span
                class="grow text-center px-3 py-1.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-gray-200 dark:border-gray-700 font-black whitespace-nowrap text-indigo-600 dark:text-indigo-400"
                x-text="'منتخب: ' + faNum(selectedModules.length) + ' ماژول • ' + faNum(selectedFeatures.length) + ' قابلیت'"></span>
        </div>
    </div>

    {{-- Modules & Capabilities Grid (Exactly like CRM Creation Step 3) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-start sm:p-6">
        <template x-for="mod in allModules" :key="mod.slug">
            <div
                class="rounded-2xl border border-gray-100 dark:border-gray-700/60 transition-all duration-200 overflow-hidden bg-white dark:bg-gray-800"
                :class="!mod.is_allowed
                              ? 'opacity-40'
                              : (isModuleSelected(mod.slug)
                                  ? 'bg-indigo-50/40 dark:bg-indigo-950/15'
                                  : '')">

                {{-- Card Top Header --}}
                <div class="p-3.5 flex items-start justify-between gap-3 bg-gray-50/50 dark:bg-gray-900/30">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                                    <span class="text-xs sm:text-sm font-bold block truncate"
                                          :class="!mod.is_allowed
                                              ? 'text-gray-400 dark:text-gray-500'
                                              : (isModuleSelected(mod.slug) ? 'text-indigo-900 dark:text-indigo-200 font-black' : 'text-gray-800 dark:text-gray-200')"
                                          x-text="mod.title"></span>
                            <span class="size-1.5 rounded-full shrink-0 transition-colors" :class="mod.is_allowed && isModuleSelected(mod.slug) ? 'bg-indigo-500' : 'bg-gray-300 dark:bg-gray-600'"></span>
                        </div>
                        <span class="text-xs text-gray-400 block mt-0.5 dir-ltr text-right truncate"
                              x-text="mod.slug"></span>
                        <div class="flex flex-wrap items-center gap-1 mt-1.5">
                            <x-ui.badge variant="gray" x-show="getModuleQuotas(mod.slug).length === 0 && getModuleBooleanFeatures(mod.slug).length === 0">بدون قابلیت تفکیکی</x-ui.badge>
                            <x-ui.badge variant="indigo" x-show="getModuleBooleanFeatures(mod.slug).length > 0"><span x-text="faNum(getSelectedModuleFeaturesCount(mod.slug)) + ' از ' + faNum(getModuleBooleanFeatures(mod.slug).length) + ' قابلیت فعال'"></span></x-ui.badge>
                            <x-ui.badge variant="amber" x-show="getModuleQuotas(mod.slug).length > 0"><span x-text="faNum(getModuleQuotas(mod.slug).length) + ' سهمیه عددی'"></span></x-ui.badge>
                        </div>
                        <template x-if="!mod.is_allowed">
                                    <span
                                        class="inline-flex items-center gap-1 text-xs text-red-500 dark:text-red-400 mt-1 font-bold">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-4a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        {{ __('resellerhub::messages.packages.form.disallowed_reseller') }}
                                    </span>
                        </template>
                    </div>

                    {{-- Main Module Switch Toggle --}}
                    <x-ui.toggle size="sm" name="modules[]"
                                 x-bind:value="mod.slug"
                                 x-bind:checked="isModuleSelected(mod.slug)"
                                 x-bind:disabled="!mod.is_allowed"
                                 @change="toggleModule(mod.slug)"
                                 x-bind:aria-label="mod.title" />
                </div>

                {{-- Capabilities & Quotas Accordion Bar --}}
                <div
                    class="px-3.5 py-2 border-t border-gray-100 dark:border-gray-700/60 bg-white dark:bg-gray-800 flex items-center justify-between gap-2">
                    <button type="button" @click="toggleModuleAccordion(mod.slug)"
                            class="flex flex-wrap items-center gap-x-1.5 gap-y-1 min-w-0 flex-1 text-start text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition cursor-pointer select-none">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                        </svg>
                        <span>{{ __('resellerhub::messages.packages.form.module_features_quotas_label') }}</span>
                    </button>

                    <button type="button" @click="toggleModuleAccordion(mod.slug)"
                            class="p-1 shrink-0 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition cursor-pointer">
                        <svg class="w-4 h-4 transform transition-transform duration-200"
                             :class="isModuleExpanded(mod.slug) ? 'rotate-180 text-indigo-600' : ''"
                             fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>

                {{-- Collapsible Capabilities & Limits Panel --}}
                <div x-show="isModuleExpanded(mod.slug)" x-cloak
                     class="p-3 bg-gray-50/80 dark:bg-gray-900/60 border-t border-gray-100 dark:border-gray-700/60 space-y-3">

                    {{-- Empty State: If module has neither quotas nor boolean features --}}
                    <template
                        x-if="getModuleQuotas(mod.slug).length === 0 && getModuleBooleanFeatures(mod.slug).length === 0">
                        <x-ui.empty-state class="py-5! px-3! space-y-2! rounded-xl! [&>div:first-child]:size-10 [&>div:first-child_svg]:size-5" title="بدون قابلیت تفکیکی" description="این ماژول فاقد قابلیت تفکیک‌پذیر یا سهمیه عددی است (با فعال‌سازی ماژول، تمامی امکانات آن در پکیج لحاظ می‌گردند)."/>
                    </template>

                    {{-- SECTION 1: NUMERIC QUOTAS (سهمیه‌ها و سقف‌های عددی) --}}
                    <template x-if="getModuleQuotas(mod.slug).length > 0">
                        <div class="space-y-1.5">
                            <div
                                class="flex items-center justify-between text-xs font-bold text-amber-700 dark:text-amber-400 pb-1 border-b border-gray-200/60 dark:border-gray-700/60">
                                            <span class="flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5 text-amber-500" fill="none"
                                                     stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                                                </svg>
                                                <span>سهمیه‌های عددی</span>
                                                <x-ui.info-tip title="سهمیه‌های عددی" text="خالی گذاشتن ورودی به معنای نامحدود می‌باشد."/>
                                            </span>
                            </div>

                            <div class="space-y-1.5">
                                <template x-for="q in getModuleQuotas(mod.slug)" :key="q.key">
                                    <div
                                        class="flex flex-wrap sm:flex-nowrap items-center sm:justify-between gap-2 px-2.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700/80 transition">
                                        <span class="max-w-full text-xs font-bold text-gray-800 dark:text-gray-200 leading-snug"
                                              x-text="q.title" :title="q.description || q.title"></span>
                                        <div class="flex-1 basis-24 min-w-24 sm:flex-none sm:w-32">
                                            <input type="number" min="0"
                                                   :name="`limits[${q.key}]`"
                                                   x-model="moduleLimits[q.key]"
                                                   :disabled="!isModuleSelected(mod.slug)"
                                                   placeholder="{{ __('resellerhub::messages.packages.form.unlimited_placeholder') }}"
                                                   dir="ltr"
                                                   class="w-full h-9 text-center rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50 dark:bg-gray-900/70 px-2 text-xs font-bold text-gray-800 dark:text-gray-100 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-none transition disabled:opacity-40">
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{-- SECTION 2: BOOLEAN FEATURES (امکانات و قابلیت‌های روشن/خاموش) --}}
                    <template x-if="getModuleBooleanFeatures(mod.slug).length > 0">
                        <div class="space-y-1.5"
                             :class="getModuleQuotas(mod.slug).length > 0 ? 'pt-2 border-t border-gray-200/70 dark:border-gray-700/60' : ''">
                            <div
                                class="flex flex-wrap items-center justify-between gap-2 text-xs pb-1.5 border-b border-gray-200/60 dark:border-gray-700/60">
                                            <span
                                                class="font-bold text-indigo-700 dark:text-indigo-400 flex items-center gap-1">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                     viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          stroke-width="2"
                                                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                                </svg>
                                                <span>امکانات پکیج:</span>
                                            </span>
                                <div class="flex items-center gap-1.5 text-xs">
                                    <button type="button" @click="selectAllModuleFeatures(mod.slug)" x-show="getSelectedModuleFeaturesCount(mod.slug) < getModuleBooleanFeatures(mod.slug).length"
                                            :disabled="!isModuleSelected(mod.slug)"
                                            class="px-2.5 py-1 max-sm:px-2 max-sm:text-[10px] rounded-lg font-bold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300">
                                        {{ __('resellerhub::messages.packages.form.select_all') }}
                                    </button>
                                    <button type="button" @click="deselectAllModuleFeatures(mod.slug)" x-show="getSelectedModuleFeaturesCount(mod.slug) > 0"
                                            :disabled="!isModuleSelected(mod.slug)"
                                            class="px-2.5 py-1 max-sm:px-2 max-sm:text-[10px] rounded-lg font-bold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300">
                                        {{ __('resellerhub::messages.packages.form.deselect_all_short') }}
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-1.5 max-h-56 overflow-y-auto scrollbar-thin pe-0.5">
                                <template x-for="feat in getModuleBooleanFeatures(mod.slug)"
                                          :key="feat.key">
                                    <div
                                        class="flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/60 transition"
                                        :class="!isModuleSelected(mod.slug) ? 'opacity-60' : ''"
                                        :title="feat.description || feat.title">
                                        <div class="min-w-0 flex-1 flex items-center gap-1.5">
                                            <x-ui.checkbox size="sm" label-expr="feat.title"
                                                           x-bind:checked="isFeatureSelected(feat.key)"
                                                           @change="toggleFeature(feat.key, mod.slug)"
                                                           x-bind:disabled="!isModuleSelected(mod.slug)" />
                                            <span class="size-1.5 rounded-full shrink-0 transition-colors" :class="isModuleSelected(mod.slug) && isFeatureSelected(feat.key) ? 'bg-emerald-500' : 'bg-gray-300 dark:bg-gray-600'"></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>
