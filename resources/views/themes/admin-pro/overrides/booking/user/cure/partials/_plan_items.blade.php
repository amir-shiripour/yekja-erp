<x-ui.accordion-card
    title="اقلام ثبت‌شده در طرح درمان"
    subtitle="فهرست تمام خدمات، دندان‌ها و برندهای انتخاب‌شده در این طرح"
    variant="indigo"
    :open="true"
    bodyClass="p-4 sm:p-6 space-y-4"
>
    <x-slot:icon>
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
        </svg>
    </x-slot:icon>

    <x-slot:badge>
        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-black bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/40 tabular-nums"
              x-text="planItems.length + ' آیتم'"></span>
    </x-slot:badge>

    <x-slot:actions>
        <div x-show="planItems.length > 0 && !isReadOnly">
            <x-ui.delete-button size="sm" @confirmed="planItems = []" />
        </div>
    </x-slot:actions>

    {{-- حالت خالی --}}
    <div x-show="planItems.length === 0">
        <x-ui.empty-state
            title="هنوز سرویسی به طرح اضافه نشده است"
            description="ابتدا از بخش بالا سرویس را انتخاب کرده، دندان‌ها یا برندهای مورد نظر را مشخص کنید و دکمه «افزودن به طرح» را بزنید."
        />
    </div>

    {{-- فهرست تمام‌عرض اقلام گروه‌بندی‌شده --}}
    <div x-show="planItems.length > 0" class="space-y-4">
        <template x-for="(group, gIdx) in groupedPlanItems" :key="group.service.id">
            <div class="bg-gray-50/70 dark:bg-gray-900/40 rounded-2xl border border-gray-200/80 dark:border-gray-700 overflow-hidden">
                <div class="px-4 py-3 bg-gray-100/90 dark:bg-gray-800/80 border-b border-gray-200/70 dark:border-gray-700 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                        <span class="font-black text-xs sm:text-sm text-gray-900 dark:text-white truncate" x-text="group.service.name"></span>
                    </div>
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400 tabular-nums shrink-0" x-text="group.items.length + ' ردیف'"></span>
                </div>

                <div class="p-3 sm:p-4 grid grid-cols-1 md:grid-cols-2 gap-3">
                    <template x-for="(item, idx) in group.items" :key="item.id">
                        <div class="plan-row relative bg-white dark:bg-gray-800 rounded-xl p-4 border border-gray-200/70 dark:border-gray-700 transition-colors hover:border-indigo-300 dark:hover:border-indigo-700 space-y-3 flex flex-col justify-between">
                            <div class="space-y-2.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="flex items-center gap-2 flex-wrap min-w-0">
                                        <template x-if="item.teeth && item.teeth.length > 0">
                                            <div class="flex items-center gap-2">
                                                <span class="text-xs text-gray-500 font-bold shrink-0">دندان:</span>
                                                <div class="inline-grid grid-cols-2 select-none">
                                                    <div class="border-l-2 border-b-2 border-slate-300 dark:border-slate-700 pb-0.5 pl-1.5 flex items-center justify-end gap-0.5 min-w-[24px] min-h-[22px]">
                                                        <template x-for="t in getQuadrantTeeth(item.teeth, 'UR')" :key="t">
                                                            <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border-solid tabular-nums" :class="getQuadrantClasses(t)" x-text="getToothLabel(t).num"></span>
                                                        </template>
                                                    </div>
                                                    <div class="border-b-2 border-slate-300 dark:border-slate-700 pb-0.5 pr-1.5 flex items-center justify-start gap-0.5 min-w-[24px] min-h-[22px]">
                                                        <template x-for="t in getQuadrantTeeth(item.teeth, 'UL')" :key="t">
                                                            <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border-solid tabular-nums" :class="getQuadrantClasses(t)" x-text="getToothLabel(t).num"></span>
                                                        </template>
                                                    </div>
                                                    <div class="border-l-2 border-slate-300 dark:border-slate-700 pt-0.5 pl-1.5 flex items-center justify-end gap-0.5 min-w-[24px] min-h-[22px]">
                                                        <template x-for="t in getQuadrantTeeth(item.teeth, 'LR')" :key="t">
                                                            <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border-solid tabular-nums" :class="getQuadrantClasses(t)" x-text="getToothLabel(t).num"></span>
                                                        </template>
                                                    </div>
                                                    <div class="pt-0.5 pr-1.5 flex items-center justify-start gap-0.5 min-w-[24px] min-h-[22px]">
                                                        <template x-for="t in getQuadrantTeeth(item.teeth, 'LL')" :key="t">
                                                            <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border-solid tabular-nums" :class="getQuadrantClasses(t)" x-text="getToothLabel(t).num"></span>
                                                        </template>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                        <template x-if="!item.teeth || item.teeth.length === 0">
                                            <span class="text-xs font-bold px-2.5 py-0.5 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 tabular-nums">
                                                تعداد واحد: <span x-text="item.quantity || 1"></span>
                                            </span>
                                        </template>
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0" @click.stop>
                                        <button x-show="settings.cure.show_tooth_filter" type="button" @click.stop="toggleHighlightItem(item.id)"
                                                title="نمایش روی نقشه دندانی"
                                                :class="highlightedItemId === item.id ? 'bg-emerald-600 text-white' : 'text-emerald-600 bg-emerald-50 dark:bg-emerald-950/40 hover:bg-emerald-100'"
                                                class="p-1.5 rounded-lg transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5 16.477 5 20.268 7.943 21.542 12 20.268 16.057 16.477 19 12 19 7.523 19 3.732 16.057 2.458 12z"/></svg>
                                        </button>
                                        <button x-show="!isReadOnly" type="button" @click.stop="editItem(item.id)"
                                                title="ویرایش"
                                                class="p-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 text-indigo-600 dark:text-indigo-400 transition-colors cursor-pointer">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                        </button>
                                        <div x-show="!isReadOnly">
                                            <x-ui.delete-button size="sm" @confirmed="removeItem(item.id)" />
                                        </div>
                                    </div>
                                </div>

                                <template x-if="item.brands && item.brands.length > 0">
                                    <div class="flex flex-wrap gap-1.5">
                                        <template x-for="(b, bIdx) in item.brands" :key="bIdx">
                                            <span class="text-xs font-bold px-2.5 py-0.5 bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/40 rounded-full">
                                                <span x-text="(b.sectionTitle ? b.sectionTitle + ': ' : '') + b.name"></span>
                                            </span>
                                        </template>
                                    </div>
                                </template>

                                <template x-if="settings.cure.warranty_enabled && item.warranty">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-bold px-2.5 py-0.5 bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-300 border border-teal-200/60 dark:border-teal-800/40 rounded-full inline-flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.950 11.950 0 0112 2.944a11.950 11.950 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                            <span>ضمانت: <span x-text="item.warranty"></span></span>
                                        </span>
                                    </div>
                                </template>
                            </div>

                            <div class="flex justify-between items-end pt-2.5 border-t border-gray-100 dark:border-gray-700/70 tabular-nums">
                                <div>
                                    <span class="text-[11px] text-gray-400 block" x-text="item.base_price > 0 ? 'قیمت واحد / پایه' : 'قیمت واحد'"></span>
                                    <div class="flex gap-1 items-baseline">
                                        <span class="text-sm font-black text-gray-800 dark:text-gray-200" x-text="formatPrice(item.price)"></span>
                                        <span class="text-[11px] text-gray-400" x-text="currencyLabel"></span>
                                    </div>
                                </div>

                                <div class="text-left">
                                    <span class="text-[11px] text-gray-400 block" x-text="useInstallment && selectedInstallmentOption && itemHasInstallmentBrands(item) ? 'جمع (اقساطی)' : 'جمع کل'"></span>

                                    <template x-if="useInstallment && selectedInstallmentOption && itemHasInstallmentBrands(item)">
                                        <div class="flex gap-1 items-baseline justify-end">
                                            <span class="text-base font-black text-indigo-600 dark:text-indigo-400" x-text="formatPrice(getItemInstallmentInfo(item).totalPayable)"></span>
                                            <span class="text-[11px] text-indigo-600" x-text="currencyLabel"></span>
                                        </div>
                                    </template>

                                    <template x-if="!(useInstallment && selectedInstallmentOption && itemHasInstallmentBrands(item))">
                                        <div class="flex gap-1 items-baseline justify-end">
                                            <span class="text-base font-black text-emerald-600 dark:text-emerald-400" x-text="formatPrice(getItemDiscountedTotal(item))"></span>
                                            <span class="text-[11px] text-emerald-600" x-text="currencyLabel"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</x-ui.accordion-card>
