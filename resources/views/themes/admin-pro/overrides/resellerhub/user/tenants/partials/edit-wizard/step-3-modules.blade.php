        <div x-show="currentStep === 3" x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="p-4 sm:p-6 space-y-6 sm:space-y-8">

            <div
                class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 pb-4 border-b border-gray-100 dark:border-gray-700/50">
                <div class="flex items-center gap-3">
                    <span
                        class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-sm flex items-center justify-center">۳</span>
                    <div>
                        <h2 class="text-base font-black text-gray-900 dark:text-white">انتخاب ماژول‌های فعال</h2>
                    </div>
                </div>
                <div class="flex flex-wrap items-center max-sm:justify-end gap-2 text-xs">
                    <button type="button" @click="selectAllAllowedModules()"
                            x-show="selectedModules.length < {{ collect($availableModules)->where('is_allowed', true)->count() }}"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 max-sm:px-2.5 max-sm:text-[10px] rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 font-bold transition-colors cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                        انتخاب همه مجازها
                    </button>
                    <button type="button" @click="deselectAllModules()"
                            x-show="selectedModules.length > 0"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 max-sm:px-2.5 max-sm:text-[10px] rounded-xl bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 font-bold transition-colors cursor-pointer whitespace-nowrap">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        لغو انتخاب
                    </button>
                    <x-ui.badge variant="gray">{{ $faNum(count($availableModules)) }} ماژول</x-ui.badge>
                </div>
            </div>
            {{-- Modules & Capabilities: x-ui accordion (closed by default) --}}
            <x-ui.accordion-card title="فهرست ماژول‌ها و دسترسی‌ها" body-class="p-0" header-class="px-0! sm:px-0! border-b-0! rounded-none! hover:bg-transparent!" class="border-0! shadow-none! bg-transparent! rounded-none!">
                <x-slot:icon class="bg-transparent! p-0! rounded-0!">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                </x-slot:icon>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @forelse($availableModules as $mod)
                    <div
                        class="rounded-2xl border transition-all duration-200 overflow-hidden bg-white dark:bg-gray-800"
                        :class="selectedModules.includes('{{ $mod->slug }}')
                            ? 'border-transparent bg-indigo-50/60! dark:bg-indigo-950/25! shadow-xs'
                            : 'border-gray-100 dark:border-gray-700/50 opacity-80'">
                        {{-- Card Header: Module Title + Status + Switch --}}
                        <div class="p-4 flex items-center justify-between gap-3 bg-gray-50/50 dark:bg-gray-800/50">
                            <div class="min-w-0 pe-1 flex-1">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="text-xs sm:text-sm font-bold truncate text-gray-900 dark:text-white">{{ $mod->title }}</span>
                                    <template x-if="selectedModules.includes('{{ $mod->slug }}')">
                                        <x-ui.badge class="shrink-0">فعال</x-ui.badge>
                                    </template>
                                </div>
                                <span
                                    class="text-xs text-gray-400 block mt-0.5 dir-ltr text-right truncate">{{ $mod->slug }}</span>
                                @if($mod->is_platform ?? false)
                                    <span
                                        class="inline-flex items-center gap-1 text-xs text-amber-600 dark:text-amber-400 mt-1 font-bold">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round"
                                                                       stroke-width="2"
                                                                       d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-4a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        ماژول زیرساخت پلتفرم (غیرقابل انتخاب)
                                    </span>
                                @elseif(!$mod->is_allowed)
                                    <span
                                        class="inline-flex items-center gap-1 text-xs text-red-500 dark:text-red-400 mt-1 font-bold">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round"
                                                                       stroke-width="2"
                                                                       d="M12 15v2m0 0v2m0-2h2m-2 0H10m11-4a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        در سهمیه شما فعال نیست
                                    </span>
                                @endif
                            </div>

                            {{-- Switch toggle --}}
                            <label
                                class="relative shrink-0 w-10 h-6 rounded-full transition-colors duration-200 ease-in-out {{ $mod->is_allowed ? 'cursor-pointer' : 'cursor-not-allowed bg-gray-200 dark:bg-gray-700' }}"
                                @if($mod->is_allowed)
                                    :class="selectedModules.includes('{{ $mod->slug }}') ? 'bg-indigo-600' : 'bg-gray-300 dark:bg-gray-600'"
                                @endif>
                                <input type="checkbox"
                                       name="modules[]"
                                       value="{{ $mod->slug }}"
                                       x-model="selectedModules"
                                       @change="if (selectedModules.includes('{{ $mod->slug }}') && (!selectedFeatures['{{ $mod->slug }}'] || selectedFeatures['{{ $mod->slug }}'].length === 0)) { selectAllFeatures('{{ $mod->slug }}'); } syncInvoiceItemsFromEditModules();"
                                       {{ (!$mod->is_allowed || ($mod->is_platform ?? false)) ? 'disabled' : '' }}
                                       class="sr-only">
                                <div
                                    class="absolute top-1 right-1 w-4 h-4 bg-white rounded-full shadow-xs transition-transform duration-200 ease-in-out"
                                    @if($mod->is_allowed && !($mod->is_platform ?? false))
                                        :class="selectedModules.includes('{{ $mod->slug }}') ? '-translate-x-4' : 'translate-x-0'"
                                    @else
                                        class="translate-x-0"
                                    @endif></div>
                            </label>
                        </div>

                        {{-- Accordion for Capabilities & Quotas (if module has features) --}}
                        <template x-if="getModuleFeatures('{{ $mod->slug }}').length > 0">
                            <div class="border-t border-gray-100 dark:border-gray-700/50">
                                <button type="button"
                                        @click="toggleModuleExpand('{{ $mod->slug }}')"
                                        class="w-full px-4 py-2.5 bg-gray-50/80 hover:bg-gray-100 dark:bg-gray-800/80 dark:hover:bg-gray-750 flex items-center justify-between text-xs font-bold text-gray-700 dark:text-gray-300 transition cursor-pointer">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                                        </svg>
                                        <span>قابلیت‌ها و سقف‌ها:</span>
                                        <span
                                            class="px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-950/70 text-indigo-600 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-800/50"
                                            x-text="faNum(getSelectedFeaturesCount('{{ $mod->slug }}')) + ' از ' + faNum(getModuleFeaturesCount('{{ $mod->slug }}')) + ' فعال'"></span>
                                    </div>
                                    <svg class="w-4 h-4 text-gray-400 transform transition-transform duration-200"
                                         :class="isModuleExpanded('{{ $mod->slug }}') ? 'rotate-180 text-indigo-600' : ''"
                                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>

                                {{-- Capabilities Content --}}
                                <div x-show="isModuleExpanded('{{ $mod->slug }}')" x-cloak
                                     class="p-3.5 bg-gray-50/40 dark:bg-gray-900/40 space-y-2 border-t border-gray-100 dark:border-gray-700/50">
                                    <div
                                        class="flex max-sm:flex-col sm:items-center justify-between gap-2 text-xs pb-1.5 border-b border-gray-100 dark:border-gray-700/50">
                                        <span
                                            class="text-gray-500 dark:text-gray-400 font-bold">دسترسی‌ها و سقف منابع:</span>
                                        <div class="flex items-center gap-1.5 max-sm:justify-end">
                                            <button type="button" @click="selectAllFeatures('{{ $mod->slug }}')"
                                                    x-show="getSelectedFeaturesCount('{{ $mod->slug }}') < getModuleFeaturesCount('{{ $mod->slug }}')"
                                                    :disabled="!selectedModules.includes('{{ $mod->slug }}')"
                                                    class="px-2.5 py-1 max-sm:px-2 max-sm:text-[10px] rounded-lg bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:hover:bg-indigo-900/50 border border-indigo-200/80 dark:border-indigo-800/60 text-indigo-700 dark:text-indigo-300 font-bold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap">
                                                انتخاب همه
                                            </button>
                                            <button type="button" @click="deselectAllFeatures('{{ $mod->slug }}')"
                                                    x-show="getSelectedFeaturesCount('{{ $mod->slug }}') > 0"
                                                    :disabled="!selectedModules.includes('{{ $mod->slug }}')"
                                                    class="px-2.5 py-1 max-sm:px-2 max-sm:text-[10px] rounded-lg bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 border border-rose-200/80 dark:border-rose-800/60 text-rose-700 dark:text-rose-300 font-bold transition-colors cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed whitespace-nowrap">
                                                لغو همه
                                            </button>
                                        </div>
                                    </div>

                                    <div class="space-y-1.5 pt-1">
                                        <template x-for="feat in getModuleFeatures('{{ $mod->slug }}')" :key="feat.key">
                                            <div
                                                class="flex max-sm:flex-col sm:items-center justify-between gap-2 p-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 transition text-xs hover:border-indigo-300 dark:hover:border-indigo-700">
                                                {{-- Feature Checkbox & Title --}}
                                                <div class="min-w-0 flex-1 flex items-center gap-1.5 [&>label]:flex [&>label]:min-w-0">
                                                    <x-ui.checkbox size="sm"
                                                                   checked-expr="isFeatureSelected('{{ $mod->slug }}', feat.key)"
                                                                   @change="toggleFeature('{{ $mod->slug }}', feat.key)"
                                                                   x-bind:disabled="!selectedModules.includes('{{ $mod->slug }}')">
                                                        <span class="font-bold text-gray-900 dark:text-white block sm:truncate"
                                                              :class="!selectedModules.includes('{{ $mod->slug }}') ? 'opacity-50' : ''"
                                                              x-text="feat.title"></span>
                                                    </x-ui.checkbox>
                                                    <template x-if="feat.description"><x-ui.info-tip title-expr="feat.title" text-expr="feat.description"/></template>
                                                </div>

                                                {{-- Quota / Limit Input --}}
                                                <div class="flex items-center gap-1.5 shrink-0 max-sm:w-full">
                                                    <template
                                                        x-if="feat.type === 'quota' || moduleLimits[feat.key] !== undefined">
                                                        <div class="flex items-center gap-1 max-sm:w-full"
                                                             x-show="isFeatureSelected('{{ $mod->slug }}', feat.key) && selectedModules.includes('{{ $mod->slug }}')">
                                                            <input type="number"
                                                                   min="0"
                                                                   :name="'limits[' + feat.key + ']'"
                                                                   x-model="moduleLimits[feat.key]"
                                                                   placeholder="سقف"
                                                                   title="سقف مجاز (خالی = نامحدود)"
                                                                   class="w-full sm:w-16 text-center rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-1 py-0.5 text-xs font-bold text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20">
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
                @empty
                    <div
                        class="col-span-full p-4 bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-200 rounded-xl text-xs">
                        هیچ ماژول فعالی برای واگذاری در سیستم یافت نشد.
                    </div>
                @endforelse
            </div>
            </x-ui.accordion-card>

            {{-- Unified Resource Quotas Management Panel --}}
            <div
                class="pt-6 border-t border-gray-100 dark:border-gray-700/50 space-y-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span
                            class="text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-black text-sm">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path
                                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                        </span>
                        <div class="flex items-center gap-1.5 min-w-0">
                            <h3 class="text-sm font-bold text-gray-900 dark:text-white">سقف‌ مجاز مصرف منابع</h3>
                            <x-ui.info-tip title="سقف‌های مجاز مصرف منابع"
                                           text="سقف‌های عددی مجاز این سامانه را برای ماژول‌های فعال تعیین یا ویرایش فرمایید. (خالی گذاشتن فیلد = بدون محدودیت / نامحدود)"/>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3 text-xs">
                    @php
                        $trackedQuotas = [
                            ['key' => 'invoices', 'title' => 'سقف صدور فاکتور', 'module' => 'accounting', 'unit' => 'عدد'],
                            ['key' => 'clients', 'title' => 'سقف ثبت مشتریان / پرونده‌ها', 'module' => 'clients', 'unit' => 'نفر'],
                            ['key' => 'appointments', 'title' => 'سقف ثبت نوبت‌ها', 'module' => 'booking', 'unit' => 'نوبت'],
                            ['key' => 'booking_providers', 'title' => 'سقف پرسنل نوبت‌دهی', 'module' => 'booking', 'unit' => 'پرسنل'],
                            ['key' => 'products', 'title' => 'سقف کالاها و خدمات', 'module' => 'market', 'unit' => 'کالا'],
                            ['key' => 'warehouses', 'title' => 'سقف انبارها', 'module' => 'market', 'unit' => 'انبار'],
                            ['key' => 'stores', 'title' => 'سقف شعب / فروشگاه‌ها', 'module' => 'market', 'unit' => 'شعبه'],
                            ['key' => 'orders', 'title' => 'سقف سفارشات ثبت‌شده', 'module' => 'market', 'unit' => 'سفارش'],
                        ];
                    @endphp

                    @foreach($trackedQuotas as $tq)
                        <div class="p-3.5 rounded-xl border transition-all"
                             x-show="selectedModules.includes('{{ $tq['module'] }}')"
                             :class="selectedModules.includes('{{ $tq['module'] }}')
                                ? 'bg-gray-50/70 dark:bg-gray-900/50 border-gray-200 dark:border-gray-700'
                                : 'bg-gray-100/40 dark:bg-gray-900/20 border-gray-100 dark:border-gray-800 opacity-50'">
                            <div class="flex items-center justify-between mb-2">
                                <span
                                    class="font-bold text-gray-800 dark:text-gray-200 truncate">{{ $tq['title'] }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <input type="number"
                                       min="0"
                                       name="limits[{{ $tq['key'] }}]"
                                       x-model="moduleLimits['{{ $tq['key'] }}']"
                                       :disabled="!selectedModules.includes('{{ $tq['module'] }}')"
                                       placeholder="نامحدود"
                                       class="w-full text-center rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-1.5 text-xs font-bold text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500/20 disabled:opacity-40 disabled:cursor-not-allowed">
                                <button type="button"
                                        @click="moduleLimits['{{ $tq['key'] }}'] = ''"
                                        :disabled="!selectedModules.includes('{{ $tq['module'] }}')"
                                        title="تنظیم به نامحدود"
                                        class="px-2 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-100 dark:hover:bg-gray-700 text-xs font-bold text-gray-600 dark:text-gray-300 disabled:opacity-40 cursor-pointer">
                                    نامحدود
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div
                class="bg-gray-50 dark:bg-gray-900/60 rounded-2xl p-5 border border-gray-100 dark:border-gray-700/50 space-y-3 max-sm:rounded-none max-sm:border-x-0 max-sm:border-b-0 max-sm:bg-transparent! max-sm:px-0 max-sm:pb-0 max-sm:pt-6">
                <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 flex items-center gap-2">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>خلاصه مشخصات جهت ذخیره و همگام‌سازی:</span>
                </h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs">
                    <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
                        <span class="text-gray-400 block mb-1.5">نام سازمان:</span>
                        <span class="font-bold text-gray-900 dark:text-white truncate block"
                              x-text="form.name || '-'"></span>
                    </div>
                    <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
                        <span class="text-gray-400 block mb-1.5">آدرس اختصاصی CRM:</span>
                        <span class="font-bold text-indigo-600 dark:text-indigo-400 truncate block dir-ltr"
                              x-text="'{{ request()->getHttpHost() }}/' + (form.subdomain || '-')"></span>
                    </div>
                    <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
                        <span class="text-gray-400 block mb-1.5">مدیر سامانه (خریدار):</span>
                        <span class="font-bold text-gray-900 dark:text-white truncate block"
                              x-text="form.admin_name || '-'"></span>
                    </div>
                    <div class="p-3 bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700">
                        <span class="text-gray-400 block mb-1.5">وضعیت سامانه:</span>
                        <span class="font-bold block"
                              :class="{
                                  'text-emerald-600 dark:text-emerald-400': form.status === 'active',
                                  'text-amber-600 dark:text-amber-400': form.status === 'suspended',
                                  'text-red-600 dark:text-red-400': form.status === 'expired'
                              }"
                              x-text="form.status === 'active' ? 'فعال' : (form.status === 'suspended' ? 'معلق شده' : 'منقضی شده')"></span>
                    </div>
                </div>
            </div>
            <x-resellerhub::card class="space-y-6 p-0! pt-6! rounded-none! border-x-0! border-b-0! shadow-none! bg-transparent!"
                                 x-data="{ rowToDelete: null }" x-effect="onIssueInvoiceToggle()">
                <div
                    class="flex flex-row items-center justify-between gap-3 sm:gap-4">
                    <div class="flex items-center gap-2 min-w-0">
                        <span
                            class="text-amber-600 dark:text-amber-400 shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5"><h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">صدور فاکتور تغییرات سامانه</h2><x-ui.info-tip title="صدور فاکتور" text="شماره‌گذاری و مالیات بر اساس تنظیمات مالی سامانه نمایندگی (اختیاری)"/></div>
                        </div>
                    </div>

                    <label class="flex items-center gap-3 cursor-pointer select-none group shrink-0">
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" x-model="issueInvoice" aria-label="صدور فاکتور" class="sr-only peer">
                <div class="w-11 h-6 bg-gray-200 dark:bg-gray-700 rounded-full peer peer-checked:bg-emerald-500 transition-colors duration-200 ease-in-out shadow-xs"></div>
                <div class="absolute right-0.5 top-0.5 w-5 h-5 bg-white rounded-full shadow-sm transition-transform duration-200 ease-in-out peer-checked:-translate-x-5 flex items-center justify-center">
                    <svg class="w-3 h-3 text-emerald-600 opacity-0 peer-checked:opacity-100 transition-opacity" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>
                    </label>
                </div>

                <div x-show="issueInvoice" x-transition class="space-y-8">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between mb-1">
                                <div class="flex items-center gap-1.5"><x-resellerhub::label class="!mb-0">شماره فاکتور
                                    <span class="text-rose-500 font-black">*</span>
                                </x-resellerhub::label><x-ui.info-tip title="شماره فاکتور" text-expr="invoiceNumberAuto ? 'تولید خودکار (از تنظیمات): شماره‌گذاری طبق قالب تعریف‌شده در «تنظیمات / مالی و فاکتور» انجام می‌شود.' : 'ورود دستی: یکتا بودن شماره به عهده شما خواهد بود.'"/></div>
                            </div>

                            <x-resellerhub::input
                                class="text-start font-medium tabular-nums transition-all duration-300" type="text"
                                dir="ltr" x-bind:class="invoiceNumberAuto
                                           ? 'bg-gray-100/80 border-gray-300/50 text-gray-500 cursor-not-allowed shadow-inner dark:bg-gray-800/50 dark:border-gray-700 dark:text-gray-400 focus:ring-0 focus:border-gray-300 dark:focus:border-gray-700'
                                           : ''"
                                placeholder="مثال: INV-14040001"
                                x-model="invoiceNumberAuto ? invoiceNumberPreview : invoiceNumberOverride"
                                x-bind:readonly="invoiceNumberAuto"/>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between mb-1">
                                <div class="flex items-center gap-1.5"><x-resellerhub::label class="!mb-0">نرخ و روش محاسبه مالیات</x-resellerhub::label><x-ui.info-tip title="نرخ و روش محاسبه مالیات" text="نرخ و روش مالیات از «تنظیمات / مالی و فاکتور» خوانده می‌شود."/></div>
                                </span>
                            </div>

                            {{-- قفل (پیش‌فرض): متن ساده؛ قابل ویرایش: ورودی نرخ + x-ui.select --}}
                            <p x-show="taxRateLocked && taxModeLocked" class="py-2.5 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-200"
                               x-text="faNum(invoiceTaxRate || 0) + ' درصد و ' + (invoiceTaxMode === 'item' ? 'مالیات روی هر ردیف' : 'مالیات روی کل فاکتور') + ' اعمال می‌شود.'"></p>
                            <div x-show="!(taxRateLocked && taxModeLocked)" class="grid grid-cols-3 gap-2">
                                <x-resellerhub::input
                                    class="!px-3 text-center font-bold tabular-nums col-span-1"
                                    type="text" inputmode="numeric" dir="ltr"
                                    x-model="invoiceTaxRate" x-bind:readonly="taxRateLocked"/>
                                <div class="col-span-2">
                                    <x-ui.select x-model="invoiceTaxMode" :searchable="false" :clearable="false"
                                                 @option-selected="$nextTick(() => applyTaxToItems())"
                                                 :options="[['value' => 'invoice', 'label' => 'مالیات روی کل فاکتور'], ['value' => 'item', 'label' => 'مالیات روی هر ردیف']]"/>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <x-resellerhub::label class="!mb-2">تاریخ صدور <span
                                    class="text-rose-500 font-black">*</span></x-resellerhub::label>
                            <div class="relative">
                                <x-resellerhub::input
                                    class="cursor-pointer focus:ring-amber-500/20 focus:border-amber-500" type="text"
                                    x-model="invoiceIssueDate" data-jdp data-jdp-only-date

                                    placeholder="انتخاب تاریخ صدور" autocomplete="off" readonly/>
                                <svg
                                    class="w-5 h-5 absolute end-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <x-resellerhub::label class="!mb-2">تاریخ سررسید</x-resellerhub::label>
                            <div class="relative">
                                <x-resellerhub::input
                                    class="cursor-pointer focus:ring-amber-500/20 focus:border-amber-500" type="text"
                                    x-model="invoiceDueDate" data-jdp data-jdp-only-date
                                    x-bind:data-jdp-min-date="invoiceIssueDate || 'today'"

                                    placeholder="انتخاب تاریخ سررسید" autocomplete="off" readonly/>
                                <svg
                                    class="w-5 h-5 absolute end-4 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div class="flex items-center gap-2 mt-2">
                                <button type="button" @click="invoiceDueDate = addDaysToJalaliToday(7)"
                                        class="flex-1 py-1.5 text-xs font-bold rounded-xl bg-indigo-50 text-indigo-600 hover:bg-indigo-600 hover:text-white border border-indigo-100 transition-all shadow-sm dark:bg-indigo-500/10 dark:text-indigo-400 dark:border-indigo-500/20 active:scale-95">
                                    ۱ هفته بعد
                                </button>
                                <button type="button" @click="invoiceDueDate = addDaysToJalaliToday(30)"
                                        class="flex-1 py-1.5 text-xs font-bold rounded-xl bg-violet-50 text-violet-600 hover:bg-violet-600 hover:text-white border border-violet-100 transition-all shadow-sm dark:bg-violet-500/10 dark:text-violet-400 dark:border-violet-500/20 active:scale-95">
                                    ۱ ماه بعد
                                </button>
                                <button type="button" @click="invoiceDueDate = addDaysToJalaliToday(365)"
                                        class="flex-1 py-1.5 text-xs font-bold rounded-xl bg-fuchsia-50 text-fuchsia-600 hover:bg-fuchsia-600 hover:text-white border border-fuchsia-100 transition-all shadow-sm dark:bg-fuchsia-500/10 dark:text-fuchsia-400 dark:border-fuchsia-500/20 active:scale-95">
                                    ۱ سال بعد
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="space-y-3">
                        <x-ui.accordion-card title="اقلام فاکتور" variant="purple" body-class="p-0" header-class="px-0! sm:px-0! border-b-0! rounded-none! hover:bg-transparent!" class="border-0! shadow-none! bg-transparent! rounded-none!">
                            <x-slot:icon>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                                </svg>
                            </x-slot:icon>
                            <x-slot:heading>
                                اقلام فاکتور
                                <span class="flex mt-1.5"><x-ui.badge variant="gray"><span x-text="faNum(selectedModules.length) + ' ماژول فعال'"></span></x-ui.badge></span>
                            </x-slot:heading>
                            <x-slot:actions>
                                <button type="button" @click="addCustomInvoiceItem(); if (!accordionOpen) toggleAccordion()" title="افزودن ردیف" aria-label="افزودن ردیف"
                                        class="inline-flex items-center justify-center gap-1.5 h-8 px-2 sm:px-3.5 rounded-xl bg-violet-600 hover:bg-violet-700 active:scale-95 text-white text-xs font-bold shadow-sm transition-all cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span class="max-sm:hidden">افزودن ردیف</span>
                                </button>
                            </x-slot:actions>
                        <div>

                        <div x-show="invoiceItems.length > 0" class="hidden sm:block overflow-x-auto">
                            <table class="w-full text-sm min-w-[720px]">
                                <thead>
                                <tr class="text-xs text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700/50 bg-gray-50/30 dark:bg-gray-900/10">
                                    <th scope="col" class="text-start font-black px-4 py-3 w-[40%]">شرح خدمت</th>
                                    <th scope="col" class="text-center font-black px-2 py-3 w-16">تعداد</th>
                                    <th scope="col" class="text-center font-black px-2 py-3 w-28">مبلغ واحد</th>
                                    <th scope="col" class="text-center font-black px-2 py-3 w-28">تخفیف</th>
                                    <th scope="col" class="text-center font-black px-2 py-3 w-32">مبلغ کل</th>
                                    <th scope="col" class="text-center font-black px-2 py-3 w-12"></th>
                                </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/50">
                                <template x-for="(item, idx) in invoiceItems"
                                          :key="idx + '-' + (item.item_id || 'custom')">
                                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40 transition-colors">
                                        <td class="px-4 py-3">
                                            <template x-if="item.item_type === 'custom'">
                                                <input type="text" x-model="item.description"
                                                       class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-3 py-2 text-xs font-medium text-gray-900 dark:text-white focus:border-violet-500 focus:ring-4 focus:ring-violet-500/15 transition-all"
                                                       placeholder="شرح ردیف دلخواه...">
                                            </template>
                                            <template x-if="item.item_type !== 'custom'">
                                                <div class="flex items-center gap-2">
                                                        <span
                                                            class="shrink-0 w-6 h-6 flex items-center justify-center rounded-lg text-xs font-black"
                                                            :class="{
                                                                  'bg-violet-100 text-violet-600 dark:bg-violet-500/20 dark:text-violet-400': item.item_type === 'module',
                                                                  'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400': item.item_type === 'setup_fee',
                                                              }">
                                                            <span x-text="faNum(idx + 1)"></span>
                                                        </span>
                                                    <p class="text-xs font-bold text-gray-800 dark:text-gray-200 leading-5"
                                                       x-text="item.description"></p>
                                                </div>
                                            </template>
                                        </td>
                                        <td class="px-2 py-3 text-center">
                                            <input type="text" inputmode="numeric" x-model="item.quantity"
                                                   @change="updateItemQty(item)"
                                                   class="w-14 mx-auto rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-2 py-1.5 text-center text-xs font-bold text-gray-900 dark:text-white focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 transition-all tabular-nums">
                                        </td>
                                        <td class="px-2 py-3 text-center">
                                            <input type="text" inputmode="numeric" x-model="item.display_price"
                                                   @change="updateItemPrice(item)"
                                                   class="w-28 mx-auto rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-2 py-1.5 text-center text-xs font-bold text-gray-900 dark:text-white focus:border-violet-500 focus:ring-2 focus:ring-violet-500/15 transition-all tabular-nums"
                                                   placeholder="رایگان">
                                        </td>
                                        <td class="px-2 py-3 text-center">
                                            <input type="text" inputmode="numeric" x-model="item.display_discount"
                                                   @change="updateItemDiscount(item)"
                                                   class="w-24 mx-auto rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-2 py-1.5 text-center text-xs font-bold text-gray-900 dark:text-white focus:border-rose-500 focus:ring-2 focus:ring-rose-500/15 transition-all tabular-nums"
                                                   placeholder="—">
                                        </td>
                                        <td class="px-2 py-3 text-center">
                                                <span
                                                    class="text-xs font-black text-gray-900 dark:text-white tabular-nums"
                                                    x-text="formatAmount(getItemRowTotal(item))"></span>
                                            <span
                                                class="text-xs text-gray-400">{{ $currencyLabel ?? 'تومان' }}</span>
                                        </td>
                                        <td class="px-2 py-3 text-center">
                                            <x-ui.action-button variant="rose" title="حذف ردیف" @click="rowToDelete = idx">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </x-ui.action-button>
                                        </td>
                                    </tr>
                                </template>
                                </tbody>
                            </table>
                        </div>

                        {{-- Mobile Cards for Invoice Items --}}
                        <div class="sm:hidden space-y-3" x-show="invoiceItems.length > 0">
                            <template x-for="(item, idx) in invoiceItems" :key="'mob-' + idx + '-' + (item.item_id || 'custom')">
                                <div class="p-3.5 rounded-xl bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700/50 shadow-xs space-y-3">
                                    <div class="flex items-start justify-between gap-2.5">
                                        <div class="flex items-start gap-2 min-w-0 flex-1">
                                            <span
                                                class="shrink-0 w-6 h-6 mt-0.5 flex items-center justify-center rounded-lg text-xs font-black"
                                                :class="{
                                                    'bg-violet-100 text-violet-600 dark:bg-violet-500/20 dark:text-violet-400': item.item_type === 'module',
                                                    'bg-amber-100 text-amber-600 dark:bg-amber-500/20 dark:text-amber-400': item.item_type === 'setup_fee',
                                                    'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300': item.item_type === 'custom',
                                                }">
                                                <span x-text="faNum(idx + 1)"></span>
                                            </span>
                                            <div class="min-w-0 flex-1 flex items-center gap-1.5 [&>label]:flex [&>label]:min-w-0">
                                                <template x-if="item.item_type === 'custom'">
                                                    <input type="text" x-model="item.description"
                                                           class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-2.5 py-1.5 text-xs font-bold text-gray-900 dark:text-white focus:border-violet-500 focus:outline-none"
                                                           placeholder="شرح ردیف دلخواه...">
                                                </template>
                                                <template x-if="item.item_type !== 'custom'">
                                                    <p class="text-xs font-black text-gray-800 dark:text-gray-100 leading-snug"
                                                       x-text="item.description"></p>
                                                </template>
                                            </div>
                                        </div>

                                        <x-ui.action-button variant="rose" title="حذف ردیف" @click="rowToDelete = idx">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </x-ui.action-button>
                                    </div>

                                    <div class="grid grid-cols-3 gap-2 pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                        <div>
                                            <span class="text-[10px] text-gray-400 font-bold block mb-1">تعداد:</span>
                                            <input type="text" inputmode="numeric" x-model="item.quantity"
                                                   @change="updateItemQty(item)"
                                                   class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-2 py-1 text-center text-xs font-bold text-gray-900 dark:text-white">
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-gray-400 font-bold block mb-1">مبلغ واحد:</span>
                                            <input type="text" inputmode="numeric" x-model="item.display_price"
                                                   @change="updateItemPrice(item)"
                                                   class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-2 py-1 text-center text-xs font-bold text-gray-900 dark:text-white"
                                                   placeholder="رایگان">
                                        </div>
                                        <div>
                                            <span class="text-[10px] text-gray-400 font-bold block mb-1">تخفیف:</span>
                                            <input type="text" inputmode="numeric" x-model="item.display_discount"
                                                   @change="updateItemDiscount(item)"
                                                   class="w-full rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-2 py-1 text-center text-xs font-bold text-gray-900 dark:text-white"
                                                   placeholder="—">
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-700/50">
                                        <span class="text-xs font-bold text-gray-500 dark:text-gray-400">مبلغ کل این ردیف:</span>
                                        <div class="text-xs font-black text-gray-900 dark:text-white tabular-nums">
                                            <span x-text="formatAmount(getItemRowTotal(item))"></span>
                                            <span class="text-[10px] text-gray-400 ms-0.5">{{ $currencyLabel ?? 'تومان' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>


                        <x-ui.empty-state x-show="invoiceItems.length === 0" class="py-8!"
                                          title="هنوز ردیفی به فاکتور اضافه نشده"
                                          description="ماژول‌ها را فعال کنید یا با دکمه افزودن، ردیف دلخواه بسازید."/>
                        </div>
                        </x-ui.accordion-card>

                        {{-- خلاصه مالی فاکتور (هم‌شکل صفحه ساخت سامانه) --}}
                        <div x-show="invoiceItems.length > 0 && getInvoiceSubtotal() > 0" x-transition
                             class="p-4 sm:p-6 space-y-4 rounded-2xl bg-gray-50 dark:bg-gray-800/80 flex flex-col justify-between">
        <div>
            <div
                class="flex items-center justify-between">
                <h3 class="text-sm font-black text-gray-800 dark:text-gray-100 flex items-center gap-1">
                    <span
                        class="text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M9 7h6m-6 4h6m-6 4h6M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/>
                                        </svg>
                                    </span>
                    خلاصه مالی فاکتور
                </h3>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3 pt-3 text-xs">
                <div
                    class="p-3 rounded-2xl bg-indigo-50/70 dark:bg-indigo-500/10 flex flex-wrap items-center justify-between gap-3 shadow-xs transition-all">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-8 h-8 rounded-xl bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                                            </svg>
                                        </span>
                        <div>
                            <div class="text-xs font-bold text-indigo-900 dark:text-indigo-200">جمع کل
                                اقلام
                            </div>
                            <div
                                class="text-xs text-indigo-500/80 dark:text-indigo-400 font-medium mt-0.5"
                                x-text="faNum(invoiceItems.length) + ' ردیف قلم فاکتور'"></div>
                        </div>
                    </div>
                    <div class="text-end">
                                        <span
                                            class="text-sm font-black text-indigo-900 dark:text-indigo-100 tabular-nums"
                                            x-text="formatAmount(getInvoiceSubtotal())"></span>
                        <span
                            class="text-xs font-bold text-indigo-500/80 dark:text-indigo-400 ms-1">{{ $currencyLabel ?? 'تومان' }}</span>
                    </div>
                </div>

                <div
                    class="p-3 rounded-2xl bg-amber-50/70 dark:bg-amber-500/10 flex flex-wrap items-center justify-between gap-3 shadow-xs transition-all">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-8 h-8 rounded-xl bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </span>
                        <div>
                            <div class="text-xs font-bold text-amber-900 dark:text-amber-200">مالیات بر
                                ارزش افزوده
                            </div>
                            <div
                                class="text-xs font-black text-amber-600 dark:text-amber-400 tabular-nums mt-0.5">
                                <span>+ </span>
                                <span x-text="formatAmount(getInvoiceTax())"></span>
                                <span
                                    class="text-[9px] font-bold text-amber-500/80 ms-0.5">{{ $currencyLabel ?? 'تومان' }}</span>
                            </div>
                        </div>
                    </div>
                    <span class="text-xs font-black text-amber-700 dark:text-amber-400 tabular-nums" x-text="'٪' + faNum(invoiceTaxRate || 0)"></span>
                </div>

                <div
                    class="p-3 rounded-2xl bg-rose-50/70 dark:bg-rose-500/10 flex flex-wrap items-center justify-between gap-3 shadow-xs transition-all">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="w-8 h-8 rounded-xl bg-rose-100 dark:bg-rose-900/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                                            </svg>
                                        </span>
                        <div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span
                                    class="text-xs font-bold text-rose-900 dark:text-rose-200">تخفیف نماینده</span>
                                <template x-if="getInvoiceDiscount() > 0 && getInvoiceSubtotal() > 0">
                                    <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-md bg-rose-600 text-white text-[10px] font-black font-sans shadow-2xs">
                                        ٪<span x-text="faNum(Math.min(100, Math.round((getInvoiceDiscount() / getInvoiceSubtotal()) * 100)))"></span> تخفیف
                                    </span>
                                </template>
                            </div>
                            <template x-if="!getInvoiceDiscount() || getInvoiceDiscount() === 0">
                                <div class="text-xs text-rose-400/80 font-medium mt-0.5">بدون
                                    تخفیف
                                </div>
                            </template>
                        </div>
                    </div>
                    <div class="max-sm:basis-full sm:w-44 sm:ms-auto">
                        <x-ui.price-input x-model="invoiceDiscountAmount" max-expr="getInvoiceSubtotal()" :show-words="true"
                                          placeholder="۰" currency="{{ $currencyLabel ?? 'تومان' }}"
/>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-3">
            <div
                class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-500/10 text-emerald-900 dark:text-emerald-100 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3">
                    <span
                        class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-900/50 flex items-center justify-center text-emerald-600 dark:text-emerald-400 shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                    </span>
                    <div>
                        <div
                            class="text-xs font-bold text-emerald-900 dark:text-emerald-200">مبلغ نهایی قابل پرداخت:</div>
                        <div class="text-xs text-emerald-600/80 dark:text-emerald-400/80 font-medium mt-0.5">شامل مالیات و
                            اعمال تخفیف
                        </div>
                    </div>
                </div>
                <div class="text-end ms-auto">
                                    <span class="text-xl sm:text-2xl font-black text-emerald-700 dark:text-emerald-300 tabular-nums tracking-tight"
                                          x-text="formatAmount(getInvoiceTotal())"></span>
                    <span class="text-xs font-bold text-emerald-600/80 dark:text-emerald-400 ms-1">{{ $currencyLabel ?? 'تومان' }}</span>
                </div>
            </div>
        </div>
                        </div>
                    </div>
                </div>
                {{-- تایید حذف ردیف فاکتور --}}
                <x-ui.modal show="rowToDelete !== null" close="rowToDelete = null" panel-class="text-center">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 flex items-center justify-center">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    </div>
                    <div>
                        <h3 class="text-sm font-black text-gray-900 dark:text-white">حذف ردیف فاکتور</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">این ردیف از اقلام فاکتور حذف می‌شود.</p>
                    </div>
                    <div class="flex items-center justify-center gap-2.5 pt-2">
                        <button type="button" @click="rowToDelete = null" class="px-5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/60 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">انصراف</button>
                        <button type="button" @click="removeInvoiceItem(rowToDelete); rowToDelete = null" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black cursor-pointer">بله، حذف شود</button>
                    </div>
                </x-ui.modal>
            </x-resellerhub::card>
            <div class="pt-6 border-t border-gray-100 dark:border-gray-700/50 flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
                <button type="button" @click="prevStep()"
                        class="h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap w-full sm:w-auto shrink-0 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/60 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200">
                    <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>مرحله قبلی: انتخاب کاربر</span>
                </button>

                <button type="submit"
                        :disabled="submitting || subdomainStatus === 'unavailable'"
                        class="h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap w-full sm:w-auto shrink-0 bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm shadow-emerald-600/20">
                    <template x-if="submitting">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>در حال ذخیره...</span>
                        </span>
                    </template>
                    <template x-if="!submitting">
                        <span class="flex items-center gap-2">
                            <svg class="w-4 sm:w-5 h-4 sm:h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>تایید نهایی و ذخیره تغییرات CRM</span>
                        </span>
                    </template>
                </button>
            </div>
        </div>
