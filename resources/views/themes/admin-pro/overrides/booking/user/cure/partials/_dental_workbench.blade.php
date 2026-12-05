@php
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
@endphp

<div x-show="settings.cure.dental_chart_enabled">
    <x-ui.accordion-card
        title="نقشه دندانی"
        subtitle="برای انتخاب یا حذف هر دندان روی تصویر کلیک کنید"
        variant="rose"
        :open="true"
        bodyClass="p-0"
    >
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </x-slot:icon>

        <x-slot:badge>
            <span
                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-300 border border-rose-200/70 dark:border-rose-800/40 tabular-nums">
                <span x-text="selectedTeeth.length"></span>
                <span>انتخابی</span>
            </span>
        </x-slot:badge>

        <x-slot:actions>
            <div x-show="!isReadOnly" class="flex items-center gap-1.5 flex-wrap">
                <button type="button" @click="selectJaw('upper')"
                        :class="preset==='upper' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer">فک بالا
                </button>
                <button type="button" @click="selectJaw('lower')"
                        :class="preset==='lower' ? 'bg-indigo-600 text-white shadow-xs' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer">فک پایین
                </button>
                <button type="button" @click="selectAllTeeth()"
                        :class="preset==='all' ? 'bg-violet-600 text-white shadow-xs' : 'bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-200'"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold transition-colors cursor-pointer">همه
                </button>
                <button type="button" @click="resetTeeth()"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-400 transition-colors cursor-pointer">
                    پاک‌سازی
                </button>
            </div>
        </x-slot:actions>

        <div class="px-3 sm:px-5 pt-4 pb-2 relative max-w-4xl mx-auto">
            <div
                class="hidden sm:block absolute top-5 left-5 z-10 bg-white/95 dark:bg-gray-800/95 backdrop-blur px-3 py-1.5 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xs text-center">
                <span class="text-[11px] text-gray-400 font-bold block">دندان‌های فعال</span>
                <span class="text-lg font-black text-indigo-600 dark:text-indigo-400 tabular-nums"
                      x-text="selectedTeeth.length"></span>
            </div>
            <x-booking::dental-chart/>
        </div>

        <div
            class="px-4 sm:px-6 py-3 flex items-center gap-3 min-h-[52px] border-t border-gray-100 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/30">
            <template x-if="selectedTeeth.length > 0">
                <div class="flex items-center gap-3 flex-wrap">
                    <span class="text-xs text-gray-500 dark:text-gray-400 font-bold shrink-0">دندان‌های انتخابی:</span>
                    <div class="inline-grid grid-cols-2 select-none">
                        <div
                            class="border-l-2 border-b-2 border-slate-300 dark:border-slate-700 pb-1 pl-2 flex items-center justify-end gap-1 min-w-[32px] min-h-[30px]">
                            <template x-for="t in getQuadrantTeeth(selectedTeeth, 'UR')" :key="t">
                                <div role="button" @click="toggle(t)"
                                     class="inline-flex items-center justify-center w-7 h-7 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-xs font-black transition-all border-0 border-solid rounded-none cursor-pointer tabular-nums"
                                     :class="[getQuadrantClasses(t)]"
                                     x-text="getToothLabel(t).num"></div>
                            </template>
                        </div>
                        <div
                            class="border-b-2 border-slate-300 dark:border-slate-700 pb-1 pr-2 flex items-center justify-start gap-1 min-w-[32px] min-h-[30px]">
                            <template x-for="t in getQuadrantTeeth(selectedTeeth, 'UL')" :key="t">
                                <div role="button" @click="toggle(t)"
                                     class="inline-flex items-center justify-center w-7 h-7 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-xs font-black transition-all border-0 border-solid rounded-none cursor-pointer tabular-nums"
                                     :class="[getQuadrantClasses(t)]"
                                     x-text="getToothLabel(t).num"></div>
                            </template>
                        </div>
                        <div
                            class="border-l-2 border-slate-300 dark:border-slate-700 pt-1 pl-2 flex items-center justify-end gap-1 min-w-[32px] min-h-[30px]">
                            <template x-for="t in getQuadrantTeeth(selectedTeeth, 'LR')" :key="t">
                                <div role="button" @click="toggle(t)"
                                     class="inline-flex items-center justify-center w-7 h-7 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-xs font-black transition-all border-0 border-solid rounded-none cursor-pointer tabular-nums"
                                     :class="[getQuadrantClasses(t)]"
                                     x-text="getToothLabel(t).num"></div>
                            </template>
                        </div>
                        <div class="pt-1 pr-2 flex items-center justify-start gap-1 min-w-[32px] min-h-[30px]">
                            <template x-for="t in getQuadrantTeeth(selectedTeeth, 'LL')" :key="t">
                                <div role="button" @click="toggle(t)"
                                     class="inline-flex items-center justify-center w-7 h-7 m-0.5 bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 text-xs font-black transition-all border-0 border-solid rounded-none cursor-pointer tabular-nums"
                                     :class="[getQuadrantClasses(t)]"
                                     x-text="getToothLabel(t).num"></div>
                            </template>
                        </div>
                    </div>
                </div>
            </template>
            <template x-if="selectedTeeth.length === 0">
                <span class="text-xs text-gray-400 dark:text-gray-500"
                      x-text="isReadOnly ? 'هیچ دندانی انتخاب نشده است' : 'روی دندان‌های نقشه بالا کلیک کنید تا انتخاب شوند، سپس سرویس مورد نظر را برگزینید.'"></span>
            </template>
        </div>
    </x-ui.accordion-card>
</div>

<div x-show="selectedService !== null"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0">
    <x-ui.accordion-card variant="indigo" :open="true" bodyClass="p-0">
        <x-slot:icon>
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
        </x-slot:icon>
        <x-slot:heading>
            <span x-text="selectedService?.name ?? ''"></span>
        </x-slot:heading>
        <x-slot:badge>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-xs text-indigo-600/80 dark:text-indigo-300 font-bold"
                      x-show="selectedService?.category_name"
                      x-text="'(' + (selectedService?.category_name ?? '') + ')'"></span>
                <template x-if="requiresToothForService(selectedService)">
                    <span
                        class="px-2.5 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 text-xs font-black tabular-nums">
                        <span x-text="selectedTeeth.length"></span> دندان
                    </span>
                </template>
            </div>
        </x-slot:badge>
        <x-slot:actions>
            <template x-if="!requiresToothForService(selectedService)">
                <div
                    class="inline-flex items-center gap-2 px-2.5 py-1 rounded-xl bg-white dark:bg-gray-800 border border-emerald-200 dark:border-emerald-700">
                    <span class="text-xs font-bold text-emerald-700 dark:text-emerald-300">تعداد واحد:</span>
                    <input type="number" min="1" max="1000" x-model.number="generalQuantity"
                           class="w-14 h-7 px-1.5 rounded-lg border border-emerald-300 dark:border-emerald-700 bg-gray-50 dark:bg-gray-900 text-center font-black text-xs text-emerald-700 dark:text-emerald-300 focus:outline-none tabular-nums">
                </div>
            </template>

            <template x-if="requiresToothForService(selectedService)">
                <div
                    class="flex items-center gap-2 px-3 py-1 rounded-xl bg-white dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700">
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200">تنظیم جداگانه هر دندان</span>
                    <x-ui.toggle x-model="showPerToothDetail" size="sm"/>
                </div>
            </template>
        </x-slot:actions>

        <template x-if="requiresToothForService(selectedService) && selectedTeeth.length === 0">
            <div
                class="flex items-center gap-2 px-4 sm:px-5 py-3 bg-rose-50 dark:bg-rose-950/25 border-b border-rose-100 dark:border-rose-900/30">
                <svg class="w-4 h-4 text-rose-500 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd"
                          d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                          clip-rule="evenodd"/>
                </svg>
                <span class="text-xs sm:text-sm text-rose-700 dark:text-rose-300 font-bold">لطفاً ابتدا دندان‌های هدف را از نقشه دندانی بالا انتخاب کنید.</span>
            </div>
        </template>

        <template
            x-if="(!requiresToothForService(selectedService) || selectedTeeth.length > 0) && (selectedService?.custom_prices?.tabs?.length > 0)">
            <div class="p-4 sm:p-5 space-y-4 border-b border-gray-100 dark:border-gray-700/60">
                <template x-for="(tab, tIdx) in (selectedService?.custom_prices?.tabs ?? [])" :key="tIdx">
                    <div class="space-y-3">
                        <div
                            class="flex items-center justify-between gap-2 pb-1.5 border-b border-gray-100 dark:border-gray-700/60">
                            <div
                                class="flex items-center gap-2 text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100">
                                <span class="w-1.5 h-4 rounded-full bg-indigo-500"></span>
                                <span x-text="tab.title || 'تب ' + (tIdx + 1)"></span>
                            </div>
                            <span class="text-[11px] font-bold text-gray-400">اعمال سریع روی همه دندان‌ها</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 items-start">
                            <template x-for="(section, sIdx) in (tab.sections || [])" :key="sIdx">
                                <div
                                    :class="(section.type === 'براساس نقشه دندانی' || sIdx === 0 || (tab.sections || []).filter(s => s.type !== 'براساس نقشه دندانی').length === 1) ? 'md:col-span-2 lg:col-span-3' : ''"
                                    class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/70 space-y-2">
                                    <div x-show="section.title"
                                         class="text-xs font-bold text-gray-700 dark:text-gray-300"
                                         x-text="section.title"></div>

                                    <template x-if="section.type === 'براساس نقشه دندانی'">
                                        <div class="space-y-2">
                                            <div class="flex flex-wrap gap-2">
                                                <template x-for="(brand, bIdx) in (section.brands || [])" :key="bIdx">
                                                    <button type="button"
                                                            @click="selectDentalGroupTeeth(brand)"
                                                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl text-xs font-medium border bg-white dark:bg-slate-800 border-indigo-200 dark:border-indigo-700/60 text-slate-700 dark:text-slate-200 hover:border-indigo-500 transition-colors cursor-pointer">
                                                        <span
                                                            class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                                                        <span class="font-bold" x-text="brand.name"></span>
                                                        <span
                                                            class="text-indigo-600 dark:text-indigo-400 font-black tabular-nums"
                                                            x-text="`(${formatPrice(brand.price)})`"></span>
                                                        <span
                                                            class="text-[11px] bg-slate-100 dark:bg-slate-700 px-1.5 py-0.5 rounded text-slate-500 dark:text-slate-300 font-bold tabular-nums"
                                                            x-text="`${(brand.teeth || []).length} دندان`"></span>
                                                    </button>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="section.type !== 'براساس نقشه دندانی'">
                                        <div class="space-y-1.5">
                                            <x-ui.select
                                                :multiple="true"
                                                :searchable="true"
                                                :clearable="true"
                                                :optionCheckboxes="true"
                                                size="sm"
                                                placeholder="انتخاب برند..."
                                                searchPlaceholder="جستجوی نام برند..."
                                                dynamicOptions="getBatchBrandSelectOptions(tIdx, sIdx)"
                                                dynamicValue="getBatchSelectedStrArray(tIdx, sIdx)"
                                                @change="onBatchBrandSelectChange(tIdx, sIdx, $event.detail)"
                                            />
                                            <template x-for="(brand, bIdx) in (section.brands || [])"
                                                      :key="'inst-'+bIdx">
                                                <template
                                                    x-if="brand.is_installment && isBrandSelectedInBatch(tIdx, sIdx, bIdx)">
                                                    <div class="space-y-1">
                                                        <template
                                                            x-for="instPlan in getInstallmentPlansForBrand(selectedService?.id, tab.title, section.title, brand.name)"
                                                            :key="instPlan.id">
                                                            <div
                                                                class="text-[11px] text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-800/40 px-2.5 py-1 rounded-lg font-medium">
                                                                <span class="font-black" x-text="instPlan.title"></span>
                                                                <span> · </span>
                                                                <span
                                                                    x-text="getEffectiveDownPayment(instPlan, selectedService?.id, tab.title, section.title, brand.name) + '% پیش‌‌پرداخت'"></span>
                                                                <span> · </span>
                                                                <span
                                                                    x-text="getEffectiveMonths(instPlan, selectedService?.id, tab.title, section.title, brand.name) + ' ماه'"></span>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </template>
                                            </template>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="requiresToothForService(selectedService)">
                    <div
                        class="flex items-center justify-between gap-3 pt-2 border-t border-gray-100 dark:border-gray-700/60 flex-wrap">
                        <span class="text-xs text-gray-500 dark:text-gray-400">با زدن دکمه زیر، انتخاب‌های بالا همزمان به تمام دندان‌های انتخاب‌شده اعمال می‌شوند:</span>
                        <button type="button" @click="applyBatchToAll()"
                                class="h-9 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-indigo-50 dark:bg-indigo-950/50 border border-indigo-200 dark:border-indigo-700 text-indigo-700 dark:text-indigo-300 hover:bg-indigo-100 text-xs font-bold transition-colors cursor-pointer shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span>اعمال روی همه دندان‌ها</span>
                        </button>
                    </div>
                </template>
            </div>
        </template>

        <template x-if="selectedTeeth.length > 0 && showPerToothDetail">
            <div
                class="p-4 sm:p-5 bg-gray-50/50 dark:bg-gray-900/20 border-b border-gray-100 dark:border-gray-700/60 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h4 class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100">تنظیم اختصاصی هر
                        دندان</h4>
                    <span class="text-[11px] text-gray-400">برای هر دندان در صورت نیاز برند متفاوت انتخاب کنید</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                    <template x-for="(assignment, aIdx) in perToothAssignments" :key="assignment.toothId">
                        <div class="bg-white dark:bg-gray-800 border rounded-xl p-3 space-y-2.5"
                             :class="assignment.modified ? 'border-violet-300 dark:border-violet-700/60 bg-violet-50/20 dark:bg-violet-950/15' : 'border-gray-200 dark:border-gray-700'">
                            <div
                                class="flex items-center justify-between gap-2 pb-2 border-b border-gray-100 dark:border-gray-700/60">
                                <div class="flex items-center gap-2">
                                    <div
                                        class="w-8 h-8 rounded-none flex items-center justify-center font-black text-sm bg-blue-50 dark:bg-slate-800 text-blue-700 dark:text-blue-300 border-0 relative shrink-0 border-solid tabular-nums"
                                        :class="getQuadrantClasses(assignment.toothId)">
                                        <span x-text="getToothLabel(assignment.toothId).num"></span>
                                        <span x-show="assignment.modified"
                                              class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full bg-violet-500 border-2 border-white dark:border-gray-800"></span>
                                    </div>
                                    <span class="text-xs font-black text-gray-800 dark:text-gray-200 tabular-nums"
                                          x-text="'دندان ' + getToothLabel(assignment.toothId).num"></span>
                                </div>
                                <span
                                    class="text-xs sm:text-sm font-black text-emerald-600 dark:text-emerald-400 tabular-nums"
                                    x-text="formatPrice(assignment.price) + ' ' + currencyLabel"></span>
                            </div>

                            <div class="space-y-2">
                                <template x-for="(tab, tIdx) in (selectedService?.custom_prices?.tabs ?? [])"
                                          :key="tIdx">
                                    <div class="space-y-2">
                                        <template x-for="(section, sIdx) in (tab.sections || [])" :key="sIdx">
                                            <div>
                                                <div x-show="section.title"
                                                     class="text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1"
                                                     x-text="section.title"></div>
                                                <x-ui.select
                                                    :multiple="true"
                                                    :searchable="true"
                                                    :clearable="true"
                                                    :optionCheckboxes="true"
                                                    size="sm"
                                                    placeholder="انتخاب برند..."
                                                    searchPlaceholder="جستجوی برند..."
                                                    dynamicOptions="getToothBrandSelectOptions(aIdx, tIdx, sIdx)"
                                                    dynamicValue="getToothSelectedStrArray(aIdx, tIdx, sIdx)"
                                                    @change="onToothBrandSelectChange(aIdx, tIdx, sIdx, $event.detail)"
                                                />
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <template
            x-if="(!requiresToothForService(selectedService) || selectedTeeth.length > 0) && settings.cure.warranty_enabled">
            <div
                class="px-4 sm:px-5 py-3.5 bg-teal-50/25 dark:bg-teal-950/15 border-b border-gray-100 dark:border-gray-700/60">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="{{ $labelClass }}">مدت ضمانت (ماه)</label>
                        <div class="relative">
                            <input type="number" x-model.number="warrantyMonths"
                                   :min="settings.cure.default_warranty_months || 0"
                                   class="{{ $inputClass }} text-center dir-ltr pl-12 tabular-nums"
                                   placeholder="0">
                            <div
                                class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none text-gray-400 text-xs font-bold">
                                ماه
                            </div>
                        </div>
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">توضیحات ضمانت</label>
                        <input type="text" x-model="warrantyText"
                               class="{{ $inputClass }}"
                               :placeholder="settings.cure.default_warranty_text || 'مثال: گارانتی تعویض رایگان تا ۶ ماه'">
                    </div>
                </div>
            </div>
        </template>

        <template x-if="selectedTeeth.length > 0 && assignmentGroups.length > 1">
            <div
                class="px-4 sm:px-5 py-2.5 bg-gray-50/70 dark:bg-gray-900/30 border-b border-gray-100 dark:border-gray-700/60 flex flex-wrap items-center gap-1.5">
                <span class="text-[11px] font-bold text-gray-500 ml-1">گروه‌بندی خودکار:</span>
                <template x-for="(grp, gIdx) in assignmentGroups" :key="gIdx">
                <span class="group-chip">
                    <span>دندان‌های
                        <template x-for="(t, ti) in grp.teeth" :key="t">
                            <span><span x-text="getToothLabel(t).num"></span><span
                                    x-show="ti < grp.teeth.length - 1">، </span></span>
                        </template>
                        ←
                        <span
                            x-text="grp.brands && grp.brands.length > 0 ? grp.brands.map(b => b.name).join(' + ') : 'قیمت پایه'"></span>
                    </span>
                </span>
                </template>
            </div>
        </template>

        <div
            class="px-4 sm:px-5 py-3.5 bg-gray-50/80 dark:bg-gray-900/40 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 tabular-nums">
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400">جمع این خدمت:</span>
                <span class="text-base sm:text-lg font-black text-emerald-600 dark:text-emerald-400"
                      x-text="formatPrice(assignmentTotal) + ' ' + currencyLabel"></span>
            </div>

            <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                <button type="button" @click="cancelAssignment()"
                        class="h-10 px-4 rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 text-xs sm:text-sm font-bold hover:bg-gray-100 transition-colors cursor-pointer">
                    انصراف
                </button>
                <button type="button" @click="addToPlan()" :disabled="!canAdd"
                        :class="!canAdd ? 'opacity-50 cursor-not-allowed' : 'hover:bg-indigo-700 active:scale-95'"
                        class="flex-1 sm:flex-initial h-10 inline-flex items-center justify-center gap-1.5 px-5 rounded-xl bg-indigo-600 text-white font-bold text-xs sm:text-sm transition-all cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span
                        x-text="assignmentGroups.length > 1 ? 'افزودن ' + assignmentGroups.length + ' آیتم به طرح' : 'افزودن به طرح'"></span>
                </button>
            </div>
        </div>
    </x-ui.accordion-card>
</div>
