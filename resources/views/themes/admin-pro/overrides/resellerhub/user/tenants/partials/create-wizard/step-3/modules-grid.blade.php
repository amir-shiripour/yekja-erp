{{-- Modules & Capabilities: x-ui accordion (closed by default) --}}
<x-ui.accordion-card title="فهرست ماژول‌ها و دسترسی‌ها" body-class="p-3 sm:p-4" header-class="px-4! sm:px-5! hover:bg-transparent!" class="border-gray-100! dark:border-gray-700/50! shadow-none! bg-gray-50/70! dark:bg-gray-900/30!">
    <x-slot:icon class="bg-transparent! p-0! rounded-0!">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
        </svg>
    </x-slot:icon>
<div class="flex flex-wrap justify-end items-center gap-2 mb-3 sm:mb-4">
    <x-ui.link-button tone="indigo" :arrow="false" x-on:click="selectAllAllowedModules()" x-show="selectedModules.length < allowedModulesCount()"
                   :class="$lbIcon . ' max-sm:px-2.5 max-sm:text-[10px]'">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            انتخاب همه مجازها
                        </x-ui.link-button>
                        <x-ui.link-button tone="rose" :arrow="false" x-on:click="deselectAllModules()" x-show="selectedModules.length > 0"
                   :class="$lbIcon . ' max-sm:px-2.5 max-sm:text-[10px]'">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            لغو انتخاب
                        </x-ui.link-button>
</div>
<div
     class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 items-start">
    <template x-for="mod in allModules" :key="mod.slug">
        <div
            class="rounded-2xl border transition-all duration-200 overflow-hidden bg-white dark:bg-gray-800"
            :class="!isModuleAllowed(mod.slug)
                             ? 'opacity-40 border-gray-200 dark:border-gray-800 cursor-not-allowed'
                             : (selectedModules.includes(mod.slug)
                                 ? 'border-transparent bg-indigo-50/60! dark:bg-indigo-950/25! shadow-xs'
                                 : 'border-gray-100 dark:border-gray-700/50 hover:border-gray-300')">

            {{-- Module Card Top Header --}}
            <div class="p-3.5 flex items-start justify-between gap-3 bg-gray-50/50 dark:bg-gray-900/30">
                <div class="min-w-0 flex-1 [&>label]:flex [&>label]:max-w-full">
                    <div class="flex items-center gap-2">
                        <span class="text-xs sm:text-sm font-bold block truncate"
                              :class="!isModuleAllowed(mod.slug)
                                              ? 'text-gray-400 dark:text-gray-500'
                                              : (selectedModules.includes(mod.slug) ? 'text-indigo-900 dark:text-indigo-200 font-black' : 'text-gray-800 dark:text-gray-200')"
                              x-text="mod.title"></span>
                        <template
                            x-if="isModuleAllowed(mod.slug) && selectedModules.includes(mod.slug)">
                            <div class="flex items-center gap-1">
                                <template x-if="isModuleInActivePackage(mod.slug)">
                                    <x-ui.badge variant="amber">موجود در پکیج</x-ui.badge>
                                </template>
                                <template x-if="activePackageId && !isModuleInActivePackage(mod.slug)">
                                                <x-ui.badge variant="purple">الحاقی (سفارشی)</x-ui.badge>
                                </template>
                                <template x-if="!activePackageId">
                                                <x-ui.badge>فعال</x-ui.badge>
                                </template>
                            </div>
                        </template>
                    </div>
                    <span
                        class="text-xs text-gray-400 block mt-0.5 dir-ltr text-right truncate"
                        x-text="mod.slug"></span>
                    <template x-if="mod.is_platform">
                        <span
                            class="inline-flex items-center gap-1 text-xs text-amber-600 dark:text-amber-400 mt-1 font-bold">
                            <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor"
                                 viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round"
                                           stroke-width="2"
                                           d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-4a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            ماژول زیرساخت پلتفرم (غیرقابل انتخاب)
                        </span>
                    </template>
                    <template x-if="!mod.is_platform && !isModuleAllowed(mod.slug)">
                        <span
                            class="inline-flex items-center gap-1 text-xs text-red-500 dark:text-red-400 mt-1 font-bold">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round"
                                                                       stroke-width="2"
                                                                       d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-4a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        خارج از سهمیه نماینده
                                    </span>
                    </template>
                </div>

                <label
                    class="relative shrink-0 w-9 h-5 rounded-full transition-colors duration-200 ease-in-out select-none"
                    :class="(!isModuleAllowed(mod.slug) || mod.is_platform)
                                      ? 'hidden'
                                       : (selectedModules.includes(mod.slug) ? 'bg-indigo-600 cursor-pointer' : 'bg-gray-300 dark:bg-gray-600 cursor-pointer')">
                    <input type="checkbox"
                           name="modules[]"
                           :value="mod.slug"
                           x-model="selectedModules"
                           :disabled="!isModuleAllowed(mod.slug)"
                           @change="if (selectedModules.includes(mod.slug) && (!selectedFeatures[mod.slug] || selectedFeatures[mod.slug].length === 0)) { selectAllFeatures(mod.slug); } syncInvoiceItemsFromModules();"
                           class="sr-only">
                    <div
                        class="absolute top-0.5 right-0.5 w-4 h-4 bg-white rounded-full shadow-xs transition-transform duration-200 ease-in-out"
                        :class="(isModuleAllowed(mod.slug) && selectedModules.includes(mod.slug)) ? '-translate-x-4' : 'translate-x-0'"></div>
                </label>
            </div>

            <div x-show="getModuleFeatures(mod.slug).length > 0"
                class="px-3.5 py-2 border-t border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800 flex items-center justify-between">
                <button type="button" @click="toggleModuleAccordion(mod.slug)"
                        class="flex items-center gap-1.5 text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 transition cursor-pointer select-none">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                    <span>قابلیت‌ها و دسترسی‌ها:</span>
                    <span
                        class="px-1.5 py-0.2 rounded-md bg-indigo-50 dark:bg-indigo-950/60 text-xs"
                        x-text="faNum(getSelectedFeaturesCount(mod.slug)) + ' از ' + faNum(getModuleFeaturesCount(mod.slug))"></span>
                </button>

                <button type="button" @click="toggleModuleAccordion(mod.slug)"
                        class="p-1 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition cursor-pointer">
                    <svg class="w-4 h-4 transform transition-transform duration-200"
                         :class="isModuleExpanded(mod.slug) ? 'rotate-180 text-indigo-600' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>
            </div>

            <div x-show="isModuleExpanded(mod.slug) && getModuleFeatures(mod.slug).length > 0" x-cloak
                 class="p-3 bg-gray-50/70 dark:bg-gray-900/50 border-t border-gray-100 dark:border-gray-700/50 space-y-2">
                <div
                    class="flex max-sm:flex-col sm:items-center justify-between gap-2 text-xs pb-2 border-b border-gray-100 dark:border-gray-700/50">
                    <span class="text-gray-500 font-bold">انتخاب دسترسی‌های ماژول:</span>
                    <div class="flex items-center gap-1.5 max-sm:justify-end">
                        <button type="button" @click="selectAllFeatures(mod.slug)"
                                x-show="getSelectedFeaturesCount(mod.slug) < getModuleFeaturesCount(mod.slug)"
                                :disabled="!selectedModules.includes(mod.slug)"
                                class="px-2.5 py-1 max-sm:px-2 max-sm:text-[10px] rounded-lg bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 font-bold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap">
                            انتخاب همه
                        </button>
                        <button type="button" @click="deselectAllFeatures(mod.slug)"
                                x-show="getSelectedFeaturesCount(mod.slug) > 0"
                                :disabled="!selectedModules.includes(mod.slug)"
                                class="px-2.5 py-1 max-sm:px-2 max-sm:text-[10px] rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 font-bold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap">
                            لغو همه
                        </button>
                    </div>
                </div>

                <template x-if="getModuleFeatures(mod.slug).length === 0">
                    <div class="py-2 text-center text-xs text-gray-400">
                        دسترسی اختصاصی جداگانه‌ای برای این ماژول تعریف نشده (تمام امکانات فعال خواهند
                        بود).
                    </div>
                </template>

                <template x-if="getModuleFeatures(mod.slug).length > 0">
                    <div class="max-h-48 overflow-y-auto custom-scrollbar space-y-1.5 pe-0.5">
                        <template x-for="feat in getModuleFeatures(mod.slug)" :key="feat.key">
                            <div
                                class="flex max-sm:flex-col sm:items-center justify-between gap-2 p-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 transition text-xs hover:border-indigo-200 dark:hover:border-indigo-800">
                                <div class="min-w-0 flex-1 [&>label]:flex [&>label]:max-w-full">
                                    <x-ui.checkbox size="sm"
                                                   checked-expr="isFeatureSelected(mod.slug, feat.key)"
                                                   @change="toggleFeature(mod.slug, feat.key)"
                                                   x-bind:disabled="!selectedModules.includes(mod.slug)">
                                        <span class="block sm:truncate font-medium text-gray-800 dark:text-gray-200"
                                              :class="!selectedModules.includes(mod.slug) ? 'opacity-60' : ''"
                                              x-text="feat.title"></span>
                                    </x-ui.checkbox>
                                </div>
                                <div class="flex items-center gap-1.5 shrink-0 max-sm:w-full">
                                    <div class="flex items-center gap-1 max-sm:w-full"
                                         x-show="isFeatureSelected(mod.slug, feat.key) && selectedModules.includes(mod.slug)">
                                        <input type="number"
                                               min="0"
                                               :name="'limits[' + feat.key + ']'"
                                               x-model="moduleLimits[feat.key]"
                                               @input.debounce.250ms="syncInvoiceItemsFromModules()"
                                               placeholder="سقف"
                                               title="سقف مجاز این قابلیت"
                                               class="w-full sm:w-16 text-center rounded-md border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-1 py-0.5 text-xs font-bold text-gray-800 dark:text-gray-200 focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20">
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </template>
</div>
</x-ui.accordion-card>
<div
    class="bg-gray-50 dark:bg-gray-900/60 rounded-2xl p-5 space-y-3 max-sm:rounded-none max-sm:border-x-0 border-b-0 max-sm:bg-transparent! max-sm:px-0 max-sm:pb-0 max-sm:pt-6">
    <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 flex items-center gap-2">
        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>خلاصه مشخصات جهت راه‌اندازی:</span>
    </h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
        <div
            class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
            <span class="text-gray-400 block mb-1.5">عنوان سامانه:</span>
            <span class="font-bold text-gray-900 dark:text-white truncate block"
                  x-text="whiteLabelBrandTitle || (selectedSubAccount ? (selectedSubAccount.company_name || selectedSubAccount.name) : '') || form.subdomain || '—'"></span>
        </div>
        <div
            class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
            <span class="text-gray-400 block mb-0.5"
                  x-text="domainType === 'custom' ? 'دامنه اختصاصی CRM:' : 'آدرس اختصاصی CRM:'"></span>
            <span class="font-bold text-indigo-600 dark:text-indigo-400 truncate block dir-ltr"
                  x-text="domainType === 'custom' ? (form.custom_domain || '-') : ('{{ request()->getHttpHost() }}/' + (form.subdomain || '-'))"></span>
        </div>
        <div
            class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
            <span class="text-gray-400 block mb-1.5">کاربران (زیرمجموعه):</span>
            <span class="font-bold text-gray-900 dark:text-white truncate block"
                  x-text="form.admin_name || '-'"></span>
        </div>
        <div
            class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
            <span class="text-gray-400 block mb-1.5">مدت اعتبار:</span>
            <span class="font-bold text-gray-900 dark:text-white block" x-text="durationLabel"></span>
        </div>
    </div>
</div>
