@php
    $labSubTabs = [
        [
            'key'   => 'workflows',
            'label' => '۱. مراحل و جریان‌های کاری',
            'short' => 'مراحل کاری',
            'badge' => $faNum(count($settings->laboratory_settings['types'] ?? [])),
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>',
        ],
        [
            'key'   => 'partners',
            'label' => '۲. مراکز همکار و میلینگ',
            'short' => 'مراکز همکار',
            'badge' => $faNum(count($settings->laboratory_settings['partners'] ?? [])),
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
        ],
        [
            'key'   => 'integrations',
            'label' => '۳. یادآورها و انتساب خودکار',
            'short' => 'یادآورها',
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>',
        ],
        [
            'key'   => 'general',
            'label' => '۴. تنظیمات پایه و همگام‌سازی',
            'short' => 'تنظیمات پایه',
            'icon'  => '<svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>',
        ],
    ];

    $labRoleOptions = ($roles ?? collect())->map(fn ($r) => [
        'value' => (string) $r->name,
        'label' => $r->name,
    ])->values()->toArray();

    $labUserOptions = ($allUsers ?? collect())->map(fn ($u) => [
        'value'    => (string) $u->id,
        'label'    => $u->name,
        'subtitle' => $u->email ?? null,
    ])->values()->toArray();

    $labPartnerTypeOptions = [
        'in_house' => 'داخلی (In-House)',
        'external' => 'خارجی (External)',
    ];
@endphp

<div x-data="labTabManager" class="space-y-6">
    <input type="hidden" name="laboratory_settings_json"
           :value="JSON.stringify({ partners: partners, types: types, integrations: integrations })">

    <div class="{{ $cardClass }}">
        <div
            class="p-4 sm:p-6 flex items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-700/60">
            <div class="flex items-center gap-3 min-w-0 flex-1">
                <div
                    class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-md shadow-indigo-500/20">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">مدیریت ماژول
                            لابراتوار و پروتز</h2>
                        <x-ui.badge x-show="labEnabled" variant="emerald" size="sm">فعال</x-ui.badge>
                        <x-ui.badge x-show="!labEnabled" x-cloak variant="neutral" size="sm">غیرفعال</x-ui.badge>
                    </div>
                    <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">طراحی جریان‌های
                        کاری با قابلیت چیدمان کشیدن و رها کردن (SortableJS)، مراکز همکار و ارجاع خودکار</p>
                </div>
            </div>

            <div
                class="flex items-center gap-2 sm:gap-3 px-2.5 py-2 sm:px-4 sm:py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 shrink-0">
                <span class="hidden sm:inline text-xs font-bold text-gray-800 dark:text-gray-200"
                      x-text="labEnabled ? 'ماژول فعال است' : 'ماژول غیرفعال است'"></span>
                <input type="hidden" name="laboratory_enabled" value="0">
                <x-ui.toggle name="laboratory_enabled" value="1" x-model="labEnabled" color="indigo"/>
            </div>
        </div>

        <div x-show="labEnabled" x-transition>
            <x-ui.responsive-tabs
                :tabs="$labSubTabs"
                activeVar="labSubTab"
                :primaryCount="2"
                moreLabel="سایر بخش‌ها"
            />
        </div>
    </div>

    <div x-show="!labEnabled" x-cloak>
        <x-ui.alert variant="info" title="ماژول لابراتوار غیرفعال است">
            برای طراحی مراحل، مراکز همکار و قوانین انتساب خودکار، ابتدا کلید «فعال‌سازی ماژول لابراتوار» در بالا را روشن
            کنید.
        </x-ui.alert>
    </div>

    <div class="space-y-5" x-show="labEnabled && labSubTab === 'workflows'">
        <x-ui.accordion-card title="انتخاب و مدیریت انواع لابراتوار" variant="indigo" :open="true"
                             bodyClass="p-4 sm:p-5 space-y-4">
            <x-slot:actions>
                <button type="button"
                        @click="showTypeSettings = !showTypeSettings"
                        title="مشخصات نوع"
                        aria-label="مشخصات نوع"
                        class="inline-flex items-center justify-center gap-1.5 h-8 w-8 sm:w-auto sm:px-3 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 text-xs font-bold shadow-2xs transition-all active:scale-95 cursor-pointer shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                    <span class="hidden sm:inline">مشخصات نوع</span>
                </button>
                <button type="button"
                        @click="addType()"
                        title="نوع جدید"
                        aria-label="نوع جدید"
                        class="inline-flex items-center justify-center gap-1.5 h-8 w-8 sm:w-auto sm:px-3 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:border-indigo-200 text-xs font-bold shadow-2xs transition-all active:scale-95 cursor-pointer shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span class="hidden sm:inline">نوع جدید</span>
                </button>
            </x-slot:actions>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                <template x-for="(type, tIndex) in types" :key="type.id">
                    <button type="button"
                            @click="selectLabType(tIndex)"
                            :class="activeTypeIndex === tIndex
                                ? 'bg-indigo-600 text-white shadow-xs'
                                : 'bg-gray-100 dark:bg-gray-900/60 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'"
                            class="px-3.5 py-2 rounded-xl text-xs font-bold transition-all flex items-center justify-between sm:justify-start gap-2 cursor-pointer">
                        <span class="truncate" x-text="type.name || 'نوع بدون نام'"></span>
                        <span class="text-[10px] opacity-80 tabular-nums shrink-0"
                              x-text="'(' + (type.categories ? type.categories.length : 0) + ')'"></span>
                    </button>
                </template>
            </div>

            <template x-if="types[activeTypeIndex]">
                <div x-show="showTypeSettings" x-transition
                     class="pt-4 border-t border-gray-100 dark:border-gray-700/60 grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">عنوان نمایشی
                            نوع</label>
                        <input type="text" x-model="types[activeTypeIndex].name" class="{{ $inputClass }} h-10 text-xs"
                               required>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">مرکز همکار
                            پیش‌فرض</label>
                        <input type="text" x-model="types[activeTypeIndex].default_partner"
                               class="{{ $inputClass }} h-10 text-xs">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">شناسه سیستمی
                            (انگلیسی)</label>
                        <input type="text" x-model="types[activeTypeIndex].id"
                               class="{{ $inputClass }} h-10 text-xs dir-ltr" required>
                    </div>
                    <div class="flex justify-end" x-show="types.length > 1">
                        <x-ui.delete-button size="sm" label="حذف این نوع" @confirmed="removeType(activeTypeIndex)"/>
                    </div>
                </div>
            </template>
        </x-ui.accordion-card>

        <template x-if="types[activeTypeIndex]">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <x-ui.accordion-card title="دسته‌بندی‌ها" subtitle="با کشیدن جابجا کنید" variant="indigo" :open="true"
                                     bodyClass="p-3 sm:p-4 space-y-1.5" class="lg:col-span-3">
                    <x-slot:actions>
                        <div class="relative" x-data="{ openTplMenu: false }" @click.outside="openTplMenu = false">
                            <button type="button" @click="openTplMenu = !openTplMenu"
                                    title="افزودن از قالب"
                                    class="h-8 px-2.5 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/50 dark:hover:bg-amber-900/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-700/60 text-[11px] font-bold transition-colors flex items-center gap-1 cursor-pointer">
                                <span>از قالب</span>
                                <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div x-show="openTplMenu" x-cloak x-transition
                                 class="absolute left-0 lg:right-0 lg:left-auto top-full mt-1.5 w-64 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xl z-50 p-2 space-y-1">
                                <div
                                    class="px-2.5 py-1.5 text-[10px] font-bold text-gray-400 border-b border-gray-100 dark:border-gray-700">
                                    افزودن دسته از قالب‌های آماده:
                                </div>
                                <template x-for="tpl in categoryTemplates" :key="tpl.id">
                                    <button type="button"
                                            @click="addCategoryFromTemplate(activeTypeIndex, tpl); openTplMenu = false"
                                            class="w-full text-right px-2.5 py-2 rounded-xl hover:bg-indigo-50 dark:hover:bg-indigo-500/15 transition-colors flex items-center justify-between gap-2 cursor-pointer">
                                        <span class="text-xs font-bold text-gray-900 dark:text-slate-100"
                                              x-text="tpl.name"></span>
                                        <span
                                            class="text-[10px] px-1.5 py-0.5 rounded-md bg-indigo-50 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300 font-bold shrink-0"
                                            x-text="tpl.badge || ''"></span>
                                    </button>
                                </template>
                                <div class="pt-1 border-t border-gray-100 dark:border-gray-700">
                                    <button type="button"
                                            @click="addAllTemplatesToType(activeTypeIndex); openTplMenu = false"
                                            class="w-full text-center px-2.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-bold transition-colors cursor-pointer">
                                        + افزودن یکجا همه قالب‌ها
                                    </button>
                                </div>
                            </div>
                        </div>

                        <button type="button"
                                @click="addCategory(activeTypeIndex)"
                                title="دسته جدید"
                                aria-label="دسته جدید"
                                class="inline-flex items-center justify-center gap-1 h-8 w-8 sm:w-auto sm:px-2.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 text-[11px] font-bold shadow-2xs transition-all active:scale-95 cursor-pointer shrink-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span class="hidden sm:inline">جدید</span>
                        </button>
                    </x-slot:actions>

                    <div class="space-y-1.5" x-init="$nextTick(() => initCategorySortable($el))">
                        <template x-for="(catItem, cIdx) in (types[activeTypeIndex].categories || [])"
                                  :key="catItem.id || cIdx">
                            <div data-sortable-item
                                 @click="selectCategory(cIdx)"
                                 class="w-full text-right p-2.5 rounded-xl border transition-all flex items-center justify-between gap-2 cursor-pointer"
                                 :class="activeCategoryIndex === cIdx
                                     ? 'bg-indigo-600 text-white border-indigo-600 shadow-xs'
                                     : 'bg-gray-50/70 dark:bg-gray-900/40 border-gray-200/80 dark:border-gray-700 text-gray-800 dark:text-slate-200 hover:border-indigo-300 dark:hover:border-indigo-500/40'">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span @click.stop title="کشیدن برای مرتب‌سازی"
                                          class="cat-drag-handle cursor-grab active:cursor-grabbing p-1 rounded-lg transition-colors shrink-0"
                                          :class="activeCategoryIndex === cIdx ? 'text-indigo-100 hover:bg-white/15' : 'text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700'">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                             stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/>
                                        </svg>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold truncate"
                                             x-text="catItem.name || 'بدون نام'"></div>
                                        <div class="text-[10px] mt-0.5 truncate tabular-nums"
                                             :class="activeCategoryIndex === cIdx ? 'text-indigo-100' : 'text-gray-500 dark:text-gray-400'"
                                             x-text="getCategoryTotalTime(catItem)"></div>
                                    </div>
                                </div>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold shrink-0 tabular-nums"
                                      :class="activeCategoryIndex === cIdx ? 'bg-white/20 text-white' : 'bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200 dark:border-gray-700'"
                                      x-text="catItem.has_variants ? ((catItem.variants ? catItem.variants.length : 0) + ' متد') : ((catItem.stages ? catItem.stages.length : 0) + ' مرحله')"></span>
                            </div>
                        </template>

                        <div
                            x-show="!types[activeTypeIndex].categories || types[activeTypeIndex].categories.length === 0">
                            <x-ui.empty-state
                                title="دسته‌بندی ثبت نشده"
                                description="از قالب‌های آماده یا دکمه «+ جدید» استفاده کنید."
                            />
                        </div>
                    </div>
                </x-ui.accordion-card>

                <div class="lg:col-span-9">
                    <template
                        x-if="types[activeTypeIndex].categories && types[activeTypeIndex].categories[activeCategoryIndex]">
                        <div
                            x-data="{ get category() { return types[activeTypeIndex].categories[activeCategoryIndex]; }, get cIndex() { return activeCategoryIndex; } }">
                            <x-ui.accordion-card title="ویرایش مشخصات و مراحل دسته"
                                                 subtitle="پیکربندی عنوان، ساختار متدها و زنجیره مراحل" variant="indigo"
                                                 :open="true" bodyClass="p-4 sm:p-6 space-y-5">
                                <x-slot:actions>
                                    <button type="button"
                                            @click="showCatTechnical = !showCatTechnical"
                                            title="شناسه فنی"
                                            aria-label="شناسه فنی"
                                            class="inline-flex items-center justify-center gap-1.5 h-8 w-8 sm:w-auto sm:px-3 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 text-xs font-bold shadow-2xs transition-all active:scale-95 cursor-pointer shrink-0">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>
                                        </svg>
                                        <span class="hidden sm:inline">شناسه فنی</span>
                                    </button>
                                    <x-ui.delete-button size="sm"
                                                        @confirmed="removeCategory(activeTypeIndex, activeCategoryIndex)"/>
                                </x-slot:actions>

                                <div
                                    class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
                                    <div>
                                        <label
                                            class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">عنوان
                                            دسته‌بندی</label>
                                        <input type="text" x-model="category.name"
                                               class="{{ $inputClass }} h-10 text-xs font-bold" required>
                                    </div>
                                    <div>
                                        <label
                                            class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">توضیح
                                            کوتاه (اختیاری)</label>
                                        <input type="text" x-model="category.description"
                                               class="{{ $inputClass }} h-10 text-xs"
                                               placeholder="نمایش در فرم ثبت سفارش">
                                    </div>
                                </div>

                                <div x-show="showCatTechnical" x-transition
                                     class="p-3 sm:p-4 rounded-xl bg-gray-50 dark:bg-gray-900/50 border border-gray-200 dark:border-gray-700">
                                    <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-300 mb-1">شناسه
                                        یکتای سیستمی (انگلیسی - برای حفظ اتصال سفارشات)</label>
                                    <input type="text" x-model="category.id"
                                           class="{{ $inputClass }} h-10 text-xs max-w-xs dir-ltr" required>
                                </div>

                                <div
                                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 px-3 sm:px-4 py-3 rounded-xl bg-gray-50/80 dark:bg-gray-900/40 border border-gray-200/80 dark:border-gray-700">
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300 shrink-0">نوع ساختار مراحل:</span>
                                    <div
                                        class="grid grid-cols-2 sm:inline-flex items-center gap-1 p-1 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 w-full sm:w-auto">
                                        <button type="button"
                                                @click="category.has_variants = false"
                                                :class="!category.has_variants ? 'bg-indigo-600 text-white shadow-2xs' : 'text-gray-600 dark:text-gray-300'"
                                                class="px-3 py-2 rounded-lg text-[11px] font-bold transition-all cursor-pointer text-center truncate">
                                            تک‌مسیره / چندلایه
                                        </button>
                                        <button type="button"
                                                @click="category.has_variants = true; toggleCategoryVariants(category)"
                                                :class="category.has_variants ? 'bg-indigo-600 text-white shadow-2xs' : 'text-gray-600 dark:text-gray-300'"
                                                class="px-3 py-2 rounded-lg text-[11px] font-bold transition-all cursor-pointer text-center truncate">
                                            دارای متد در شروع
                                        </button>
                                    </div>
                                </div>

                                <template x-if="category.has_variants">
                                    <div class="space-y-4">
                                        <div class="flex items-start sm:items-center justify-between gap-2">
                                            <div class="flex flex-wrap items-center gap-1.5 flex-1 min-w-0">
                                                <template x-for="(variant, vIdx) in (category.variants || [])"
                                                          :key="variant.id || vIdx">
                                                    <button type="button"
                                                            @click="setActiveVariantIndex(cIndex, vIdx)"
                                                            :class="getActiveVariantIndex(cIndex) === vIdx
                                                                ? 'bg-indigo-600 text-white shadow-2xs'
                                                                : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300'"
                                                            class="px-3 py-2 rounded-xl text-xs font-bold transition-all cursor-pointer">
                                                        <span x-text="variant.name || ('متد ' + (vIdx + 1))"></span>
                                                    </button>
                                                </template>
                                            </div>
                                            <x-ui.action-button type="button" @click="addVariant(category, cIndex)"
                                                                variant="indigo" size="sm" label="+ متد جدید"/>
                                        </div>

                                        <template
                                            x-if="category.variants && category.variants[getActiveVariantIndex(cIndex)]">
                                            <div class="space-y-3">
                                                <div
                                                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-gray-50/70 dark:bg-gray-900/40 p-3 sm:p-4 rounded-xl border border-gray-200/80 dark:border-gray-700">
                                                    <div class="flex items-center gap-2 flex-1 min-w-0">
                                                        <span
                                                            class="text-xs font-bold text-gray-600 dark:text-gray-300 shrink-0">نام متد:</span>
                                                        <input type="text"
                                                               x-model="category.variants[getActiveVariantIndex(cIndex)].name"
                                                               class="flex-1 sm:w-48 sm:flex-none rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3 py-2 text-xs font-bold text-gray-900 dark:text-gray-100 min-w-0">
                                                    </div>
                                                    <div class="flex items-center justify-end gap-2 shrink-0">
                                                        <div x-show="category.variants.length > 1">
                                                            <x-ui.delete-button size="sm" label="حذف متد"
                                                                                @confirmed="removeVariant(category, cIndex, getActiveVariantIndex(cIndex))"/>
                                                        </div>
                                                        <x-ui.action-button type="button"
                                                                            @click="addStageToList(category.variants[getActiveVariantIndex(cIndex)].stages)"
                                                                            variant="emerald" size="sm"
                                                                            label="+ مرحله جدید"/>
                                                    </div>
                                                </div>

                                                @include('booking::user.settings.partials.lab-stage-tree', [
                                                    'stagesExpr' => 'category.variants[getActiveVariantIndex(cIndex)].stages',
                                                    'depth' => 0,
                                                    'maxDepth' => 3,
                                                ])
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="!category.has_variants">
                                    <div class="space-y-3">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">مراحل پیگیری و انشعاب‌ها</span>
                                            <x-ui.action-button type="button" @click="addStage(activeTypeIndex, cIndex)"
                                                                variant="emerald" size="sm" label="+ مرحله جدید"/>
                                        </div>

                                        @include('booking::user.settings.partials.lab-stage-tree', [
                                            'stagesExpr' => 'category.stages',
                                            'depth' => 0,
                                            'maxDepth' => 3,
                                        ])

                                        <div x-show="!category.stages || category.stages.length === 0">
                                            <x-ui.empty-state
                                                title="هنوز مرحله‌ای تعریف نشده است"
                                                description="از دکمه «+ مرحله جدید» در بالا استفاده کنید."
                                            />
                                        </div>
                                    </div>
                                </template>
                            </x-ui.accordion-card>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    <x-ui.accordion-card
        x-show="labEnabled && labSubTab === 'partners'"
        title="مراکز همکار و میلینگ سنترها"
        subtitle="لیست مراکزی که در مراحل انتخاب‌گر «ارسال جهت میلینگ» نمایش داده می‌شوند (قابل مرتب‌سازی با کشیدن)."
        variant="indigo"
        :open="true"
        bodyClass="p-4 sm:p-6">
        <x-slot:badge>
            <x-ui.badge variant="indigo" size="sm" x-text="(partners ? partners.length : 0) + ' مرکز'"></x-ui.badge>
        </x-slot:badge>
        <x-slot:actions>
            <button type="button"
                    @click="addPartner()"
                    title="افزودن مرکز"
                    aria-label="افزودن مرکز"
                    class="inline-flex items-center justify-center gap-1.5 h-8 w-8 sm:w-auto sm:px-3 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:border-indigo-200 text-xs font-bold shadow-2xs transition-all active:scale-95 cursor-pointer shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span class="hidden sm:inline">افزودن مرکز</span>
            </button>
        </x-slot:actions>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4"
             x-show="partners && partners.length > 0"
             x-init="$nextTick(() => initPartnerSortable($el))">
            <template x-for="(partner, pIdx) in partners" :key="partner.id || pIdx">
                <div data-sortable-item
                     class="p-4 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200 dark:border-gray-700 space-y-3 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span
                                class="partner-drag-handle cursor-grab active:cursor-grabbing p-1 rounded-lg text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors"
                                title="کشیدن برای مرتب‌سازی">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/>
                                </svg>
                            </span>
                            <x-ui.badge variant="indigo" size="sm" x-text="'مرکز #' + (pIdx + 1)"></x-ui.badge>
                        </div>

                        <x-ui.delete-button size="sm" @confirmed="removePartner(pIdx)"/>
                    </div>

                    <div class="space-y-2">
                        <input type="text" x-model="partner.name" placeholder="نام مرکز"
                               class="{{ $inputClass }} h-10 text-xs font-bold">
                        <x-ui.select
                            :options="$labPartnerTypeOptions"
                            x-model="partner.lab_type"
                            :searchable="false"
                            :clearable="false"
                            size="sm"
                        />
                    </div>
                </div>
            </template>
        </div>

        <div x-show="!partners || partners.length === 0">
            <x-ui.empty-state
                title="هنوز مرکزی تعریف نشده است"
                description="مراکز همکار یا میلینگ سنترهای داخلی و خارجی را از دکمه «افزودن مرکز» اضافه کنید."
            />
        </div>
    </x-ui.accordion-card>

    <x-ui.accordion-card
        x-show="labEnabled && labSubTab === 'integrations'"
        title="انتساب خودکار و هماهنگی ماژول‌ها"
        subtitle="تعیین نقش‌ها یا کاربران مسئول برای ثبت خودکار یادآورها، پیگیری‌ها و وظایف"
        variant="amber"
        :open="true"
        bodyClass="p-4 sm:p-6 space-y-6 divide-y divide-gray-200/70 dark:divide-gray-700/60">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
            </svg>
        </x-slot:icon>

        <div class="space-y-4">
            <div class="flex items-start sm:items-center justify-between gap-3">
                <div class="space-y-1 flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                        <h4 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">یادآورهای موعد مراحل
                            سفارش (Reminders)</h4>
                    </div>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                        ایجاد خودکار نوتیفیکیشن و یادآور در ساعت ۹ صبح روز موعد هر مرحله و زمان تحویل فیزیکی کار.
                    </p>
                </div>
                <div class="shrink-0">
                    <x-ui.toggle x-model="integrations.reminders.enabled" color="amber"/>
                </div>
            </div>

            <div x-show="integrations.reminders.enabled" x-transition
                 class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40">
                <div>
                    <label class="{{ $labelClass }}">شیوه انتساب یادآوری</label>
                    <x-ui.segmented-button
                        model="integrations.reminders.assign_type"
                        :options="[
                            'role' => 'کاربران یک نقش خاص',
                            'user' => 'یک کاربر مشخص',
                        ]"
                        size="md"
                        :fullWidth="true"
                    />
                </div>
                <div>
                    <div x-show="integrations.reminders.assign_type === 'role'">
                        <x-ui.select
                            label="انتخاب نقش هدف"
                            :options="$labRoleOptions"
                            x-model="integrations.reminders.target_role"
                            placeholder="-- انتخاب نقش --"
                            searchPlaceholder="جستجوی نقش..."
                            color="amber"
                        />
                    </div>
                    <div x-show="integrations.reminders.assign_type === 'user'" x-cloak>
                        <x-ui.select
                            label="انتخاب کاربر هدف"
                            :options="$labUserOptions"
                            x-model="integrations.reminders.target_user_id"
                            placeholder="-- انتخاب کاربر --"
                            searchPlaceholder="جستجوی کاربر..."
                            color="amber"
                        />
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-6 space-y-4">
            <div class="flex items-start sm:items-center justify-between gap-3">
                <div class="space-y-1 flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 shrink-0"></span>
                        <h4 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">پیگیری تماس و نوبت‌دهی
                            تحویل پروتز (FollowUps)</h4>
                    </div>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                        پس از تحویل فیزیکی پروتز از لابراتوار، یک پیگیری در کارتابل پیگیری‌ها جهت تماس با بیمار ثبت
                        می‌شود.
                    </p>
                </div>
                <div class="shrink-0">
                    <x-ui.toggle x-model="integrations.followups.enabled" color="indigo"/>
                </div>
            </div>

            <div x-show="integrations.followups.enabled" x-transition
                 class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40">
                <div>
                    <label class="{{ $labelClass }}">مسئول پیگیری نوبت تحویل</label>
                    <x-ui.segmented-button
                        model="integrations.followups.assign_type"
                        :options="[
                            'role' => 'کاربران یک نقش خاص',
                            'user' => 'یک کاربر مشخص',
                        ]"
                        size="md"
                        :fullWidth="true"
                    />
                </div>
                <div>
                    <div x-show="integrations.followups.assign_type === 'role'">
                        <x-ui.select
                            label="انتخاب نقش مسئول پیگیری"
                            :options="$labRoleOptions"
                            x-model="integrations.followups.target_role"
                            placeholder="-- انتخاب نقش --"
                            searchPlaceholder="جستجوی نقش..."
                            color="indigo"
                        />
                    </div>
                    <div x-show="integrations.followups.assign_type === 'user'" x-cloak>
                        <x-ui.select
                            label="انتخاب کاربر مسئول پیگیری"
                            :options="$labUserOptions"
                            x-model="integrations.followups.target_user_id"
                            placeholder="-- انتخاب کاربر --"
                            searchPlaceholder="جستجوی کاربر..."
                            color="indigo"
                        />
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-6 space-y-4">
            <div class="flex items-start sm:items-center justify-between gap-3">
                <div class="space-y-1 flex-1 min-w-0">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                        <h4 class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">وظایف لابراتوار دیجیتال
                            مطب (In-House Tasks)</h4>
                    </div>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                        برای سفارش‌های دیجیتال داخل مطب، تسک طراحی و بررسی اسکن دیجیتال به این مسئول ارجاع خواهد شد.
                    </p>
                </div>
                <div class="shrink-0">
                    <x-ui.toggle x-model="integrations.tasks.enabled" color="emerald"/>
                </div>
            </div>

            <div x-show="integrations.tasks.enabled" x-transition
                 class="grid grid-cols-1 md:grid-cols-2 gap-4 p-4 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/40">
                <div>
                    <label class="{{ $labelClass }}">مسئول وظیفه طراحی دیجیتال</label>
                    <x-ui.segmented-button
                        model="integrations.tasks.assign_type"
                        :options="[
                            'role' => 'کاربران یک نقش خاص',
                            'user' => 'یک کاربر مشخص',
                        ]"
                        size="md"
                        :fullWidth="true"
                    />
                </div>
                <div>
                    <div x-show="integrations.tasks.assign_type === 'role'">
                        <x-ui.select
                            label="انتخاب نقش تکنسین / طراح"
                            :options="$labRoleOptions"
                            x-model="integrations.tasks.target_role"
                            placeholder="-- انتخاب نقش --"
                            searchPlaceholder="جستجوی نقش..."
                            placement="top"
                            color="emerald"
                        />
                    </div>
                    <div x-show="integrations.tasks.assign_type === 'user'" x-cloak>
                        <x-ui.select
                            label="انتخاب کاربر تکنسین / طراح"
                            :options="$labUserOptions"
                            x-model="integrations.tasks.target_user_id"
                            placeholder="-- انتخاب کاربر --"
                            searchPlaceholder="جستجوی کاربر..."
                            placement="top"
                            color="emerald"
                        />
                    </div>
                </div>
            </div>
        </div>
    </x-ui.accordion-card>

    <x-ui.accordion-card
        x-show="labEnabled && labSubTab === 'general'"
        title="تنظیمات پایه و همگام‌سازی سفارشات"
        subtitle="نام همکار پیش‌فرض و بروزرسانی سفارشات فعال با تغییرات جدید"
        variant="teal"
        :open="true"
        bodyClass="p-4 sm:p-6 space-y-5">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-end">
            <div>
                <label class="{{ $labelClass }}">نام پیش‌فرض لابراتوار اصلی / طرف قرارداد</label>
                <input type="text" name="laboratory_default_partner" x-model="defaultPartner"
                       placeholder="مثلاً: آرمان سلامت" class="{{ $inputClass }}">
            </div>

            <x-ui.alert variant="success" title="راهنمای رنگ کارتابل">
                ردیف‌های دارای تأخیر به رنگ <strong>قرمز</strong> و سفارشات تحویل‌گرفته‌شده به رنگ <strong>سبز</strong>
                نمایش داده می‌شوند.
            </x-ui.alert>
        </div>

        <div
            class="flex items-center justify-between gap-3 p-4 rounded-2xl border border-amber-200/80 dark:border-amber-800/50 bg-amber-50/50 dark:bg-amber-950/20">
            <div class="space-y-1 flex-1 min-w-0">
                <span class="block text-xs sm:text-sm font-bold text-gray-900 dark:text-white">همگام‌سازی سفارشات فعال هنگام ذخیره</span>
                <span class="block text-[11px] text-gray-600 dark:text-gray-300">مراحل تکمیل‌شده قبلی و شاخه‌های بازشده دست‌نخورده باقی می‌مانند.</span>
            </div>
            <div class="shrink-0">
                <x-ui.toggle name="sync_laboratory_active_orders" value="1" color="amber"/>
            </div>
        </div>
    </x-ui.accordion-card>
</div>
