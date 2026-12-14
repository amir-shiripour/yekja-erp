@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    $discoveredList = $discoveredModels ?? [];
    $healthList = $tenancyHealth ?? [];
    $discoveredOptions = collect($discoveredList)->map(fn ($o) => [
        'value' => $o['class'],
        'label' => $o['model'],
        'subtitle' => $o['class'],
        'badge' => $o['module_label'] ?? $o['module'],
    ])->values()->all();
    $tenancyModuleOptions = ['all' => 'همه (' . reseller_fa_num(count($healthList)) . ')']
        + collect($healthList)->filter(fn ($i) => !empty($i['module']))
            ->mapWithKeys(fn ($i) => [$i['module'] => $i['module_label'] ?? $i['module']])
            ->all();
    $tenancyAddModeShort = [
        ['value' => 'select', 'label' => 'انتخاب از ماژول‌ها'],
        ['value' => 'manual', 'label' => 'ورود دستی کلاس'],
    ];
@endphp

{{-- Tab: Tenancy & Zero-Touch Dynamic Models --}}
<div x-show="activeTab === 'tenancy'"
     x-cloak
     x-transition:enter="transition ease-out duration-300 transform opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     id="tabpanel-tenancy"
     role="tabpanel"
     aria-labelledby="tab-tenancy"
     x-data="tenancyTabManager({
        items: {{ Js::from($healthList) }},
        discovered: {{ Js::from($discoveredList) }},
        perPage: 8
     })"
     class="space-y-6">

    {{-- Overview Stats --}}
    @php
        $tenancyKpis = [
            ['title' => 'ایزولاسیون داده‌ها', 'tip' => 'اسکوپ‌گذاری داده‌ها به تفکیک سامانه', 'value' => 'تفکیک خودکار چندمستاجری',
             'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z'],
            ['title' => 'مدل‌های محافظت‌شده', 'tip' => 'موجودیت‌های مقید به مستاجر', 'valueExpr' => 'toPersianDigits(items.length)',
             'icon' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
            ['title' => 'ماژول‌های متصل', 'tipExpr' => "availableModules.map(m => m.label).join('، ')", 'valueExpr' => "toPersianDigits(availableModules.length) + ' ماژول'",
             'icon' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
            ['title' => 'کنترل دسترسی مستاجر', 'tip' => 'جلوگیری از دستکاری شناسه سامانه', 'value' => 'حفاظت از تغییر شناسه', 'accent' => true,
             'icon' => 'M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z'],
        ];
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
        @foreach($tenancyKpis as $kpi)
            {{-- RTL: text on the right, icon on the left; stacked + centred on mobile --}}
            <div class="bg-white dark:bg-gray-800/90 p-4 sm:p-5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs flex max-sm:flex-col-reverse items-center sm:justify-between gap-3 max-sm:text-center">
                <div class="min-w-0">
                    <div class="flex items-center gap-1.5 max-sm:justify-center">
                        <h4 class="text-xs font-bold text-gray-500 dark:text-gray-400">{{ $kpi['title'] }}</h4>
                        @isset($kpi['tipExpr'])
                            <x-ui.info-tip :title="$kpi['title']" :text-expr="$kpi['tipExpr']"/>
                        @else
                            <x-ui.info-tip :title="$kpi['title']" :text="$kpi['tip']"/>
                        @endisset
                    </div>
                    <div class="text-base font-black text-gray-900 dark:text-white mt-1"
                         @isset($kpi['valueExpr']) x-text="{{ $kpi['valueExpr'] }}" @endisset>{{ $kpi['value'] ?? '' }}</div>
                </div>
                <span class="p-2.5 rounded-xl shrink-0 border {{ !empty($kpi['accent']) ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border-indigo-200/50 dark:border-indigo-800/40' : 'bg-gray-100/90 dark:bg-gray-700/60 text-gray-600 dark:text-gray-300 border-gray-200/70 dark:border-gray-600/50' }}">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="{{ $kpi['icon'] }}"/>
                    </svg>
                </span>
            </div>
        @endforeach
    </div>

    {{-- Controls & Actions Bar --}}
    <div
        class="bg-white dark:bg-gray-800/80 p-4 sm:p-5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3 flex-1 min-w-0">
            {{-- Search Input --}}
            <div class="relative flex-1 max-w-md">
                <input type="text"
                       x-model="searchQuery"
                       @input="currentPage = 1"
                       placeholder="جستجوی موجودیت، ماژول یا عنوان..."
                       class="w-full ps-10 pe-4 py-2.5 text-xs sm:text-sm rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/50 text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all">
                <span class="absolute inset-y-0 start-0 ps-3.5 flex items-center pointer-events-none text-gray-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </span>
            </div>
            {{-- Module Filter --}}
            <div class="flex items-center gap-2 shrink-0">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 shrink-0">فیلتر دامنه</label>
                <div class="flex-1 sm:w-56 sm:flex-none [&_.truncate]:text-[11px]!" x-init="$watch('selectedModule', () => currentPage = 1)">
                    <x-ui.select x-model="selectedModule" size="sm" :clearable="false" value="all"
                                 :options="$tenancyModuleOptions" searchPlaceholder="جستجوی ماژول..."/>
                </div>
            </div>
            </div>

            {{-- Action Buttons --}}
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 shrink-0">
                <button type="button"
                        @click="showAddForm = !showAddForm"
                        class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700/60 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-bold transition-all active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>افزودن مدل جدید</span>
                </button>

                {{-- Open Sync Modal Button --}}
                <button type="button"
                        @click="openSyncModal()"
                        class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3 sm:px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:scale-95 text-white text-xs sm:text-sm font-bold shadow-xs transition-all cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                    <span>همگام‌سازی سلامت</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Expandable Add Model Card (With Auto-Discovery Dropdown & Manual Input) --}}
    <div x-show="showAddForm"
         x-cloak
         x-transition:enter="transition ease-out duration-200 transform opacity-0 -translate-y-2"
         x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-150 transform opacity-100 translate-y-0"
         x-transition:leave-end="opacity-0 -translate-y-2"
         class="bg-slate-50/80 dark:bg-gray-800/90 rounded-2xl p-4 sm:p-5 border border-indigo-200/80 dark:border-indigo-800/60 shadow-xs space-y-4">
        <div class="flex items-center justify-between">
            <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white flex items-center gap-2">
                <span class="p-1 rounded-md bg-indigo-500/10 text-indigo-600 dark:text-indigo-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                </span>
                <span>ثبت موجودیت جدید در سامانه چندمستاجری</span>
            </h4>
            <button type="button" @click="showAddForm = false"
                    class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="{{ route('reseller.settings.tenancy.add-model') }}" class="space-y-3">
            @csrf

            {{-- Hidden input containing the chosen class for submission --}}
            <input type="hidden" name="model_class"
                   :value="addMode === 'select' ? selectedDiscoveredClass : manualModelClass" required>

            {{-- MODE 1: Quick Select from Discovered Models (Accounting-style Custom Searchable Dropdown) --}}
            <div x-show="addMode === 'select'" class="space-y-2">
                <div class="flex items-center gap-1.5">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">موجودیت مورد نظر را انتخاب کنید</label>
                    <x-ui.info-tip title="انتخاب موجودیت"
                                   text="سیستم به صورت خودکار تمام مدل‌های موجود در ماژول‌های نصب‌شده را شناسایی کرده و نیازی به دانش کدنویسی ندارد."/>
                    {{-- Mode Switch: Quick Select vs Manual Input (top-left of the field; dropdown on mobile) --}}
                    <x-ui.segmented-button model="addMode" size="xs" class="max-sm:hidden! ms-auto sm:w-auto!" :options="$tenancyAddModeShort"/>
                    <div class="sm:hidden ms-auto w-40 [&_.truncate]:text-[11px]!">
                        <x-ui.select x-model="addMode" size="sm" :searchable="false" :clearable="false" value="select"
                                     :options="collect($tenancyAddModeShort)->pluck('label', 'value')->all()"/>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-2.5 items-stretch sm:items-center">
                    {{-- x-ui.select bound to selectedDiscoveredClass; mirrors the choice into manualModelClass like the old select() did --}}
                    <div class="flex-1 min-w-0 [&_.truncate]:text-[11px]!" x-init="$watch('selectedDiscoveredClass', v => manualModelClass = v)">
                        <x-ui.select x-model="selectedDiscoveredClass"
                                     :options="$discoveredOptions"
                                     placeholder="یک مدل از ماژول‌های موجود را انتخاب کنید..."
                                     searchPlaceholder="جستجوی نام مدل، ماژول یا کلاس..."
                                     emptyText="هیچ مدلی یافت نشد"/>
                    </div>

                    <button type="submit"
                            :disabled="!selectedDiscoveredClass"
                            class="px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white font-bold text-xs sm:text-sm transition-all active:scale-95 shrink-0 cursor-pointer w-full sm:w-auto">
                        اتصال و ایزوله‌سازی مدل
                    </button>
                </div>
            </div>

            {{-- MODE 2: Manual Input --}}
            <div x-show="addMode === 'manual'" class="space-y-2">
                <div class="flex items-center gap-1.5">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">نام کامل کلاس PHP مدل</label>
                    {{-- Mode Switch: Quick Select vs Manual Input (top-left of the field; dropdown on mobile) --}}
                    <x-ui.segmented-button model="addMode" size="xs" class="max-sm:hidden! ms-auto sm:w-auto!" :options="$tenancyAddModeShort"/>
                    <div class="sm:hidden ms-auto w-40 [&_.truncate]:text-[11px]!">
                        <x-ui.select x-model="addMode" size="sm" :searchable="false" :clearable="false" value="select"
                                     :options="collect($tenancyAddModeShort)->pluck('label', 'value')->all()"/>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row gap-2.5">
                    <div class="flex-1">
                        <input type="text"
                               name="model_class_manual"
                               x-model="manualModelClass"
                               placeholder="مثال: Modules\Booking\Entities\CustomAppointment"
                               dir="ltr"
                               class="w-full px-4 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 text-xs sm:text-sm focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all">
                    </div>
                    <button type="submit"
                            :disabled="!manualModelClass"
                            class="px-5 py-2.5 rounded-xl bg-gray-900 hover:bg-black dark:bg-indigo-600 dark:hover:bg-indigo-700 disabled:opacity-50 text-white font-bold text-xs sm:text-sm transition-all active:scale-95 shrink-0 cursor-pointer">
                        ثبت و فعال‌سازی
                    </button>
                </div>
            </div>
        </form>
    </div>

    {{-- Entities Table & Mobile Cards --}}
    <div
        class="bg-white dark:bg-gray-800/80 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-gray-100 dark:border-gray-700/60 flex flex-wrap items-center justify-between gap-2.5">
            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white min-w-0">
                موجودیت‌های تجاری تحت پایش چندمستاجری
            </h3>
            <x-ui.badge size="md" class="shrink-0"><span x-text="toPersianDigits(filteredItems.length)"></span> مورد</x-ui.badge>
        </div>

        {{-- Mobile Stacked Cards --}}
        <div class="lg:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
            <template x-for="item in paginatedItems" :key="'m-' + item.raw_class">
                <div class="p-4 space-y-3">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span
                                class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-xs shrink-0"
                                :class="getModuleAvatarClass(item.module)">
                                <span
                                    x-text="item.entity_label ? item.entity_label.substring(0, 1) : item.model.substring(0, 1)"></span>
                            </span>
                            <div class="min-w-0">
                                <div class="font-bold text-sm text-gray-900 dark:text-white truncate"
                                     x-text="item.entity_label || item.model"></div>
                                <div class="text-[11px] font-mono text-gray-400 dark:text-gray-500 mt-0.5 truncate text-right"
                                     dir="ltr" x-text="item.raw_class"></div>
                            </div>
                        </div>

                        <template x-if="!item.is_system">
                            <form method="POST" action="{{ route('reseller.settings.tenancy.remove-model') }}" class="inline-flex m-0">
                                @csrf
                                <input type="hidden" name="model_class" :value="item.raw_class">
                                <x-ui.delete-button size="sm"/>
                            </form>
                        </template>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.badge variant="gray"><span x-text="item.module_label || item.module"></span></x-ui.badge>

                        <template x-if="item.is_system">
                                <x-ui.badge variant="gray"><span class="inline-flex items-center gap-1"><svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>پیش‌فرض هسته</span></x-ui.badge>
                            </template>
                        <template x-if="!item.is_system">
                                <x-ui.badge variant="outline">سفارشی</x-ui.badge>
                            </template>

                        <template x-if="item.status === 'active'">
                                <x-ui.badge variant="emerald" dot>ایزوله و فعال</x-ui.badge>
                            </template>
                        <template x-if="item.status !== 'active'">
                                <x-ui.badge variant="amber" dot>نیاز به بررسی</x-ui.badge>
                            </template>
                    </div>

                    <div class="pt-2 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-[11px] text-gray-500 dark:text-gray-400">
                        <x-ui.badge variant="gray"><span class="inline-flex items-center gap-1"><svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>اسکوپ خودکار + گارد ضد دستکاری</span></x-ui.badge>
                    </div>
                </div>
            </template>

        </div>

        {{-- Desktop Table --}}
        <div class="hidden lg:block overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                <tr class="bg-gray-50/70 dark:bg-gray-900/40 text-gray-500 dark:text-gray-400 text-xs font-bold border-b border-gray-100 dark:border-gray-700/60">
                    <th scope="col" class="px-5 py-3.5">موجودیت تجاری</th>
                    <th scope="col" class="px-5 py-3.5">دامنه ماژول</th>
                    <th scope="col" class="px-5 py-3.5">سطح حفاظت و گارد امنیتی</th>
                    <th scope="col" class="px-5 py-3.5 text-center">نوع موجودیت</th>
                    <th scope="col" class="px-5 py-3.5 text-center">وضعیت پایش</th>
                    <th scope="col" class="px-5 py-3.5 text-center">مدیریت</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-xs sm:text-sm">
                <template x-for="item in paginatedItems" :key="item.raw_class">
                    <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition-colors">
                        {{-- Entity & Friendly Title --}}
                        <td class="px-5 py-3.5">
                            <div class="flex items-center gap-3">
                                    <span
                                        class="w-8 h-8 rounded-lg flex items-center justify-center font-bold text-xs shrink-0"
                                        :class="getModuleAvatarClass(item.module)">
                                        <span
                                            x-text="item.entity_label ? item.entity_label.substring(0, 1) : item.model.substring(0, 1)"></span>
                                    </span>
                                <div>
                                    <div class="font-bold text-gray-900 dark:text-white"
                                         x-text="item.entity_label || item.model"></div>
                                    <div class="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5 tracking-tight"
                                         dir="ltr" x-text="item.raw_class"></div>
                                </div>
                            </div>
                        </td>

                        {{-- Module Domain --}}
                        <td class="px-5 py-3.5">
                                <x-ui.badge variant="gray"><span x-text="item.module_label || item.module"></span></x-ui.badge>
                        </td>

                        {{-- Protection Mechanism & Guards (No DB Column Leaks) --}}
                        <td class="px-5 py-3.5">
                            <x-ui.badge variant="gray"><span class="inline-flex items-center gap-1"><svg class="w-3 h-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>اسکوپ خودکار + گارد ضد دستکاری</span></x-ui.badge>
                        </td>

                        {{-- Entity Type (Core System vs Custom) --}}
                        <td class="px-5 py-3.5 text-center">
                            <template x-if="item.is_system">
                                <x-ui.badge variant="gray"
                                        title="موجودیت الزامی و پیش‌فرض هسته سامانه CRM"><span class="inline-flex items-center gap-1"><svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>پیش‌فرض هسته</span></x-ui.badge>
                            </template>
                            <template x-if="!item.is_system">
                                <x-ui.badge variant="outline">سفارشی</x-ui.badge>
                            </template>
                        </td>

                        {{-- Monitoring Status --}}
                        <td class="px-5 py-3.5 text-center">
                            <template x-if="item.status === 'active'">
                                <x-ui.badge variant="emerald" dot>ایزوله و فعال</x-ui.badge>
                            </template>
                            <template x-if="item.status !== 'active'">
                                <x-ui.badge variant="amber" dot>نیاز به بررسی</x-ui.badge>
                            </template>
                        </td>

                        {{-- Actions (Protected Core vs Deletable Custom) --}}
                        <td class="px-5 py-3.5 text-center">
                            <template x-if="item.is_system">
                                    <span class="text-xs text-gray-400 dark:text-gray-500 font-bold select-none"
                                          title="این موجودیت پیش‌فرض هسته CRM است و برای حفظ یکپارچگی داده‌ها قابل حذف نیست">
                                        غیرقابل حذف
                                    </span>
                            </template>
                            <template x-if="!item.is_system">
                                <form method="POST" action="{{ route('reseller.settings.tenancy.remove-model') }}" class="inline-flex m-0">
                                    @csrf
                                    <input type="hidden" name="model_class" :value="item.raw_class">
                                    <x-ui.delete-button size="sm"/>
                                </form>
                            </template>
                        </td>
                    </tr>
                </template>
                </tbody>
            </table>
        </div>

        <template x-if="filteredItems.length === 0">
            <div class="p-4 sm:p-5">
                <x-ui.empty-state title="هیچ موجودیتی مطابق با فیلتر یا جستجوی شما یافت نشد." :description="null"/>
            </div>
        </template>

        <x-ui.pagination alpine totalExpr="filteredItems.length" pageVar="currentPage" perPageVar="perPage"
                         totalPagesExpr="totalPages" itemLabel="موجودیت" :alpinePerPageOptions="[8, 15, 25, 50]"/>
    </div>

    {{-- MODAL 2: Health Sync & Diagnostic --}}
    <x-ui.modal show="syncModalOpen" close="closeSyncModal()" panel-class="text-center"
                x-on:keydown.escape.window="closeSyncModal()" role="dialog" aria-modal="true" dir="rtl">
        <div
            class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-100 dark:border-indigo-900/40">
            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
            </svg>
        </div>

        <div class="space-y-2">
            <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white">تحلیل و همگام‌سازی سلامت
                چندمستاجری</h3>
            <p class="text-xs sm:text-sm text-gray-500 dark:text-gray-400 leading-relaxed">
                این فرآیند سلامت اتصال تمام موجودیت‌های ماژول‌ها به موتور چندمستاجری را به طور کامل بازبینی و
                بهینه‌سازی می‌کند.
            </p>
        </div>

        {{-- Checklist --}}
        <x-ui.alert title="عملیات‌هایی که در این گام انجام می‌شوند:" class="text-start">
            <ul class="space-y-1.5 list-disc list-inside ps-1 text-[11px] leading-relaxed">
                <li>بررسی اتصال پویای اسکوپ TenantScope به تمام مدل‌های الکوئنت</li>
                <li>بازخوانی و اعتبارسنجی کاتالوگ فایل کانفیگ <code>config/tenancy.php</code></li>
                <li>تست عملکرد هوک‌های خودکار <code>creating</code> و گارد ضد دستکاری</li>
            </ul>
        </x-ui.alert>

        <form method="POST" action="{{ route('reseller.settings.tenancy.sync') }}"
              @submit="isSyncingInProgress = true" class="pt-1">
            @csrf
            <div class="grid grid-cols-2 gap-2.5">
                <button type="button" @click="closeSyncModal()"
                        class="py-2.5 px-4 rounded-xl border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer">
                    انصراف
                </button>
                <button type="submit"
                        :disabled="isSyncingInProgress"
                        class="py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-xs font-bold shadow-xs transition cursor-pointer flex items-center justify-center gap-2">
                    <template x-if="isSyncingInProgress">
                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <span x-text="isSyncingInProgress ? 'در حال همگام‌سازی...' : 'شروع همگام‌سازی'"></span>
                </button>
            </div>
        </form>
    </x-ui.modal>
</div>

{{-- Alpine Manager Script for Tenancy Tab --}}
<script>
    function tenancyTabManager(config) {
        return {
            items: config.items || [],
            discovered: config.discovered || [],
            searchQuery: '',
            selectedModule: 'all',
            showAddForm: false,
            addMode: 'select',
            manualModelClass: '',
            selectedDiscoveredClass: '',
            currentPage: 1,
            perPage: config.perPage || 8,
            syncModalOpen: false,
            isSyncingInProgress: false,

            get availableModules() {
                const map = {};
                this.items.forEach(item => {
                    if (item.module && !map[item.module]) {
                        map[item.module] = {
                            key: item.module,
                            label: item.module_label || item.module
                        };
                    }
                });
                return Object.values(map);
            },

            get filteredItems() {
                return this.items.filter(item => {
                    const q = this.searchQuery.trim().toLowerCase();
                    const matchesSearch = !q ||
                        (item.model && item.model.toLowerCase().includes(q)) ||
                        (item.entity_label && item.entity_label.toLowerCase().includes(q)) ||
                        (item.module_label && item.module_label.toLowerCase().includes(q)) ||
                        (item.raw_class && item.raw_class.toLowerCase().includes(q));
                    const matchesMod = this.selectedModule === 'all' || item.module === this.selectedModule;
                    return matchesSearch && matchesMod;
                });
            },

            get totalPages() {
                const len = this.filteredItems.length;
                return Math.max(1, Math.ceil(len / this.perPage));
            },

            get paginatedItems() {
                const start = (this.currentPage - 1) * this.perPage;
                return this.filteredItems.slice(start, start + this.perPage);
            },

            prevPage() {
                if (this.currentPage > 1) {
                    this.currentPage--;
                }
            },

            nextPage() {
                if (this.currentPage < this.totalPages) {
                    this.currentPage++;
                }
            },

            openSyncModal() {
                this.syncModalOpen = true;
                this.isSyncingInProgress = false;
            },

            closeSyncModal() {
                this.syncModalOpen = false;
                this.isSyncingInProgress = false;
            },

            getModuleBadgeClass(module) {
                return 'bg-gray-100/80 dark:bg-gray-800 text-gray-600 dark:text-gray-300 border border-gray-200/60 dark:border-gray-700/60';
            },

            getModuleAvatarClass(module) {
                return 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-200 border border-gray-200/70 dark:border-gray-700';
            },

            toPersianDigits(num) {
                const faDigits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                return String(num).replace(/[0-9]/g, function (w) {
                    return faDigits[+w];
                });
            }
        };
    }
</script>
