@php
    $syncProviderOptions = collect([
        ['value' => '', 'label' => 'همه ' . $providersLabel . ' (سراسری)'],
    ])->merge(
        ($providers ?? collect())->map(fn ($p) => [
            'value'    => (string) $p->id,
            'label'    => $p->name,
            'subtitle' => $p->email ?? null,
        ])
    )->values()->toArray();
@endphp

<div x-data="serviceSyncComponent()" class="space-y-6">
    <input type="hidden" name="sync_groups" :value="JSON.stringify(groups)">

    <x-ui.alert variant="info" title="هماهنگ‌سازی هوشمند ظرفیت {{ $servicesLabel }}">
        {{ $servicesLabel }}یی که در یک ردیف هماهنگی قرار می‌گیرند، زمان و ظرفیت خود را با یکدیگر به اشتراک می‌گذارند.
        به محض ثبت نوبت برای یکی از اعضای ردیف، همان بازه زمانی برای سایر {{ $servicesLabel }}ی هم‌ردیف به صورت خودکار
        مسدود می‌شود تا تداخلی در اتاق، دستگاه یا زمان {{ $providerLabel }} ایجاد نشود.
    </x-ui.alert>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="{{ $cardClass }} p-4 flex items-center justify-between gap-3">
            <div>
                <span
                    class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block">کل {{ $servicesLabel }}</span>
                <span class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white mt-1 block tabular-nums"
                      x-text="services.length"></span>
            </div>
            <div
                class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-100 dark:border-indigo-800/50 shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
        </div>

        <div class="{{ $cardClass }} p-4 flex items-center justify-between gap-3">
            <div>
                <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block">هماهنگ‌شده</span>
                <span
                    class="text-xl sm:text-2xl font-black text-emerald-600 dark:text-emerald-400 mt-1 block tabular-nums"
                    x-text="syncedServicesCount"></span>
            </div>
            <div
                class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center border border-emerald-100 dark:border-emerald-800/50 shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>
                </svg>
            </div>
        </div>

        <div class="{{ $cardClass }} p-4 flex items-center justify-between gap-3">
            <div>
                <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block">مستقل (عادی)</span>
                <span class="text-xl sm:text-2xl font-black text-gray-700 dark:text-gray-200 mt-1 block tabular-nums"
                      x-text="unsyncedServicesCount"></span>
            </div>
            <div
                class="w-10 h-10 rounded-xl bg-gray-100 dark:bg-gray-900 text-gray-500 dark:text-gray-400 flex items-center justify-center border border-gray-200 dark:border-gray-700 shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
        </div>

        <div class="{{ $cardClass }} p-4 flex items-center justify-between gap-3">
            <div>
                <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block">ردیف‌های هماهنگی</span>
                <span
                    class="text-xl sm:text-2xl font-black text-indigo-600 dark:text-indigo-400 mt-1 block tabular-nums"
                    x-text="groups.length"></span>
            </div>
            <div
                class="w-10 h-10 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center border border-sky-100 dark:border-sky-800/50 shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <x-ui.accordion-card
            title="وضعیت {{ $servicesLabel }}"
            subtitle="نمای زنده عضویت در گروه‌ها"
            variant="indigo"
            :open="true"
            bodyClass="p-4 sm:p-5 space-y-4"
            class="lg:col-span-4">
            <x-slot:icon>
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                </svg>
            </x-slot:icon>
            <div class="space-y-2">
                <div class="relative">
                    <input type="text" x-model="serviceSearch"
                           class="{{ $inputClass }} h-10 text-xs pr-9"
                           placeholder="جستجوی {{ $serviceLabel }}...">
                    <svg class="w-4 h-4 text-gray-400 absolute right-3 top-3 pointer-events-none" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>

                <div
                    class="grid grid-cols-3 gap-1 p-1 rounded-xl bg-gray-100 dark:bg-gray-900/60 border border-gray-200/70 dark:border-gray-700/60">
                    <button type="button" @click="serviceFilter = 'all'"
                            :class="serviceFilter === 'all' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-300 shadow-2xs font-black' : 'text-gray-500 dark:text-gray-400 font-bold'"
                            class="py-1.5 rounded-lg text-[11px] transition-all cursor-pointer">همه
                    </button>
                    <button type="button" @click="serviceFilter = 'synced'"
                            :class="serviceFilter === 'synced' ? 'bg-white dark:bg-gray-800 text-emerald-600 dark:text-emerald-300 shadow-2xs font-black' : 'text-gray-500 dark:text-gray-400 font-bold'"
                            class="py-1.5 rounded-lg text-[11px] transition-all cursor-pointer">هماهنگ
                    </button>
                    <button type="button" @click="serviceFilter = 'unsynced'"
                            :class="serviceFilter === 'unsynced' ? 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 shadow-2xs font-black' : 'text-gray-500 dark:text-gray-400 font-bold'"
                            class="py-1.5 rounded-lg text-[11px] transition-all cursor-pointer">مستقل
                    </button>
                </div>
            </div>

            <div class="space-y-2 max-h-96 overflow-y-auto pl-1">
                <template x-for="service in filteredServices" :key="service.id">
                    <div class="p-3 rounded-xl border transition-all flex items-center justify-between gap-2.5"
                         :class="getServiceGroupNames(service.id).length > 0
                                ? 'border-indigo-200/80 bg-indigo-50/40 dark:bg-indigo-950/20 dark:border-indigo-800/40'
                                : 'border-gray-200/70 bg-gray-50/50 dark:bg-gray-900/30 dark:border-gray-700/60'">
                        <div class="flex items-center gap-2.5 min-w-0">
                                <span class="w-2 h-2 rounded-full shrink-0"
                                      :class="getServiceGroupNames(service.id).length > 0 ? 'bg-indigo-600' : 'bg-gray-300 dark:bg-gray-600'"></span>
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-gray-900 dark:text-white truncate block"
                                      x-text="service.name"></span>
                                <template x-if="getServiceGroupNames(service.id).length > 0">
                                    <div class="flex flex-wrap gap-1 mt-1">
                                        <template x-for="gName in getServiceGroupNames(service.id)" :key="gName">
                                            <x-ui.badge variant="indigo" size="sm" x-text="gName"></x-ui.badge>
                                        </template>
                                    </div>
                                </template>
                                <template x-if="getServiceGroupNames(service.id).length === 0">
                                    <span class="text-[10px] text-gray-400 mt-0.5 block">بدون گروه هماهنگی</span>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>

                <template x-if="filteredServices.length === 0">
                    <div
                        class="py-8 text-center text-xs text-gray-400 border border-dashed border-gray-200 dark:border-gray-700 rounded-xl">
                        {{ $serviceLabel }}ی با این فیلتر یافت نشد.
                    </div>
                </template>
            </div>
        </x-ui.accordion-card>

        <x-ui.accordion-card
            title="ردیف‌های هماهنگ‌سازی {{ $servicesLabel }}"
            subtitle="ایجاد ردیف، تعیین محدوده {{ $providerLabel }} و انتخاب {{ $servicesLabel }}ی هم‌ظرفیت"
            variant="emerald"
            :open="true"
            bodyClass="p-4 sm:p-6 space-y-5"
            class="lg:col-span-8">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                </svg>
            </x-slot:icon>
            <x-slot:badge>
                <x-ui.badge variant="emerald" size="sm" x-text="(groups ? groups.length : 0) + ' ردیف'"></x-ui.badge>
            </x-slot:badge>
            <x-slot:actions>
                <button type="button"
                        @click="addGroup()"
                        title="افزودن ردیف"
                        aria-label="افزودن ردیف"
                        class="inline-flex items-center justify-center gap-1.5 h-8 w-8 sm:w-auto sm:px-3 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:border-indigo-200 text-xs font-bold shadow-2xs transition-all active:scale-95 cursor-pointer shrink-0">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span class="hidden sm:inline">افزودن ردیف</span>
                </button>
            </x-slot:actions>
            <template x-if="groups.length === 0">
                <x-ui.empty-state
                    title="هیچ ردیف هماهنگی تعریف نشده است"
                    description="با کلیک روی دکمه «افزودن ردیف» می‌توانید {{ $servicesLabel }} را برای اشتراک ظرفیت به یکدیگر متصل کنید."
                >
                    <x-slot name="actions">
                        <x-ui.action-button type="button" @click="addGroup()" variant="indigo" size="md"
                                            label="ایجاد اولین ردیف">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                        </x-ui.action-button>
                    </x-slot>
                </x-ui.empty-state>
            </template>

            <template x-for="(group, gIdx) in groups" :key="group.id">
                <div
                    class="p-4 sm:p-5 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/40 dark:bg-gray-900/30 space-y-4 transition-all hover:border-indigo-300 dark:hover:border-indigo-700/70">
                    <div
                        class="grid grid-cols-12 gap-2 sm:gap-3 items-center pb-4 border-b border-gray-200/70 dark:border-gray-700/60">
                        <div class="col-span-10 sm:col-span-5 sm:order-1 flex items-center gap-2 sm:gap-3 min-w-0">
                                <span
                                    class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 text-xs font-black flex items-center justify-center shrink-0 tabular-nums"
                                    x-text="gIdx + 1"></span>
                            <input type="text"
                                   x-model="group.name"
                                   class="{{ $inputClass }} h-10 text-xs sm:text-sm font-bold min-w-0 flex-1"
                                   placeholder="عنوان ردیف (مثلاً: اتاق لیزر)">
                        </div>

                        <div class="col-span-2 sm:col-span-2 sm:order-3 flex items-center justify-end shrink-0">
                            <x-ui.delete-button size="sm" @confirmed="removeGroup(gIdx)"/>
                        </div>

                        <div class="col-span-12 sm:col-span-5 sm:order-2">
                            <x-ui.select
                                :options="$syncProviderOptions"
                                x-model="group.provider_user_id"
                                placeholder="همه {{ $providersLabel }} (سراسری)"
                                searchPlaceholder="جستجوی {{ $providerLabel }}..."
                                :clearable="false"
                                size="sm"
                            />
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                    انتخاب {{ $servicesLabel }}ی عضو این ردیف:
                                    <span class="text-[11px] font-normal text-gray-400">(هر {{ $serviceLabel }} فقط عضو یک ردیف است)</span>
                                </span>
                            <x-ui.badge variant="indigo" size="sm"
                                        x-text="(group.service_ids ? group.service_ids.length : 0) + ' مورد انتخاب شده'"></x-ui.badge>
                        </div>

                        <div
                            class="grid grid-cols-1 sm:flex sm:flex-wrap gap-2 p-3 sm:p-4 rounded-xl bg-white dark:bg-gray-800/70 border border-gray-200/80 dark:border-gray-700/70 min-h-[52px]">
                            <template x-for="service in services" :key="service.id">
                                <button type="button"
                                        @click="toggleServiceInGroup(gIdx, service.id)"
                                        :class="group.service_ids.includes(service.id)
                                                ? 'bg-indigo-600 text-white shadow-xs shadow-indigo-500/25 font-bold border-indigo-600'
                                                : 'bg-gray-50 dark:bg-gray-900/50 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-600'"
                                        class="w-full sm:w-auto inline-flex items-center justify-between sm:justify-start gap-2 px-3 py-2 rounded-xl border text-xs transition-all active:scale-95 cursor-pointer">
                                    <span class="truncate" x-text="service.name"></span>
                                    <template x-if="group.service_ids.includes(service.id)">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </template>
                                    <template x-if="!group.service_ids.includes(service.id)">
                                        <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </template>
                                </button>
                            </template>
                        </div>

                        <template x-if="group.service_ids.length === 1">
                            <x-ui.alert variant="warning">
                                برای عملکرد صحیح هماهنگ‌سازی، حداقل ۲ {{ $serviceLabel }} باید در این ردیف انتخاب شوند.
                            </x-ui.alert>
                        </template>
                    </div>
                </div>
            </template>
        </x-ui.accordion-card>
    </div>
</div>
