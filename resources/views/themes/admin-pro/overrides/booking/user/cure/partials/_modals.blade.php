@php
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
    $currencyUnit = is_object($settings) ? ($settings->currency_unit ?? 'IRT') : ($settings['currency_unit'] ?? 'IRT');
    $currencyLabel = ($currencyUnit === 'IRR') ? 'ریال' : 'تومان';
@endphp

{{-- Modal 1: Workflow Binding (Bottom-sheet on mobile + <x-ui.price-input> / <x-ui.select> / <x-ui.checkbox>) --}}
<div x-show="bindingModalOpen"
     class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-slate-900/60 backdrop-blur-xs"
     x-cloak
     @click.self="bindingModalOpen = false">
    <div class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl border border-gray-200 dark:border-gray-700 shadow-2xl max-w-lg w-full max-h-[85vh] overflow-hidden flex flex-col">
        <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mt-3 sm:hidden"></div>
        <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between shrink-0">
            <h3 class="font-black text-gray-900 dark:text-white text-sm sm:text-base" x-text="editingBinding ? 'ویرایش اتصال گردش‌کار' : 'اتصال گردش‌کار جدید'"></h3>
            <button type="button" @click="bindingModalOpen = false" class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <div class="px-5 py-4 overflow-y-auto space-y-4 sc-thin flex-1" dir="rtl">
            <x-ui.select
                label="انتخاب گردش‌کار"
                :required="true"
                :searchable="true"
                :clearable="false"
                placeholder="انتخاب گردش‌کار..."
                searchPlaceholder="جستجوی گردش‌کار..."
                dynamicOptions="getWorkflowSelectOptions()"
                dynamicValue="String(bindingForm.workflow_id || '')"
                @change="bindingForm.workflow_id = $event.detail"
            />

            <div>
                <label class="{{ $labelClass }}">سطح اتصال <span class="text-rose-500">*</span></label>
                <div class="grid grid-cols-3 gap-2">
                    <label class="flex flex-col items-center justify-center p-3 rounded-xl border-2 cursor-pointer transition-colors"
                           :class="bindingForm.scope === 'plan' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300' : 'border-gray-200 dark:border-gray-700 text-gray-500'">
                        <input type="radio" x-model="bindingForm.scope" value="plan" class="sr-only">
                        <span class="text-xs font-black">طرح درمان</span>
                        <span class="text-[11px] mt-0.5">کل طرح</span>
                    </label>
                    <label class="flex flex-col items-center justify-center p-3 rounded-xl border-2 cursor-pointer transition-colors"
                           :class="bindingForm.scope === 'item' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300' : 'border-gray-200 dark:border-gray-700 text-gray-500'">
                        <input type="radio" x-model="bindingForm.scope" value="item" class="sr-only">
                        <span class="text-xs font-black">آیتم خاص</span>
                        <span class="text-[11px] mt-0.5">یک ردیف</span>
                    </label>
                    <label class="flex flex-col items-center justify-center p-3 rounded-xl border-2 cursor-pointer transition-colors"
                           :class="bindingForm.scope === 'tooth' ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300' : 'border-gray-200 dark:border-gray-700 text-gray-500'">
                        <input type="radio" x-model="bindingForm.scope" value="tooth" class="sr-only">
                        <span class="text-xs font-black">دندان خاص</span>
                        <span class="text-[11px] mt-0.5">هر دندان</span>
                    </label>
                </div>
            </div>

            <div x-show="bindingForm.scope === 'item'">
                <x-ui.select
                    label="انتخاب آیتم طرح درمان"
                    :searchable="false"
                    :clearable="true"
                    placeholder="کل طرح درمان (عمومی)"
                    dynamicOptions="getBindingItemSelectOptions(true)"
                    dynamicValue="String(bindingForm.item_key || '')"
                    @change="bindingForm.item_key = $event.detail"
                />
            </div>

            <div x-show="bindingForm.scope === 'tooth'" class="space-y-3">
                <x-ui.select
                    label="انتخاب آیتم مربوطه"
                    :required="true"
                    :searchable="false"
                    :clearable="true"
                    placeholder="انتخاب آیتم طرح درمان..."
                    dynamicOptions="getBindingItemSelectOptions(false)"
                    dynamicValue="String(bindingForm.item_key || '')"
                    @change="bindingForm.item_key = $event.detail"
                />

                <div x-show="bindingForm.item_key" class="space-y-2.5 bg-gray-50 dark:bg-gray-900/50 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700">
                    <x-ui.checkbox
                        :card="true"
                        size="sm"
                        color="indigo"
                        value="all"
                        x-model="selectedTeethForBinding"
                        @change="if (selectedTeethForBinding.includes('all')) selectedTeethForBinding = ['all']"
                        label="کل دندان‌های این آیتم (اجرا برای همه)"
                    />
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <template x-for="t in (planItems.find(i => i.item_uuid === bindingForm.item_key)?.teeth || [])" :key="t">
                            <x-ui.checkbox
                                :card="true"
                                size="sm"
                                color="indigo"
                                x-bind:value="String(t)"
                                x-model="selectedTeethForBinding"
                                @change="selectedTeethForBinding = selectedTeethForBinding.filter(val => val !== 'all')"
                            >
                                <span class="text-xs font-bold text-gray-800 dark:text-gray-200 tabular-nums" x-text="'دندان ' + getToothLabel(t).num"></span>
                            </x-ui.checkbox>
                        </template>
                    </div>
                </div>
            </div>

            <div>
                <label class="{{ $labelClass }}">وضعیت‌های هدف برای اجرای خودکار</label>
                <div class="grid grid-cols-2 gap-2 max-h-44 overflow-y-auto sc-thin p-0.5">
                    <template x-for="st in cureStatuses" :key="st.id">
                        <x-ui.checkbox
                            :card="true"
                            size="sm"
                            color="indigo"
                            x-bind:value="st.id"
                            x-model="bindingForm.trigger_statuses"
                        >
                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300 truncate block" x-text="st.name"></span>
                        </x-ui.checkbox>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-start">
                <x-ui.select
                    label="وضعیت قبلی (اختیاری)"
                    :searchable="false"
                    :clearable="true"
                    placeholder="مهم نیست"
                    dynamicOptions="getAllStatusSelectOptions()"
                    dynamicValue="String(bindingForm.previous_status || '')"
                    @change="bindingForm.previous_status = $event.detail"
                />
                <x-ui.price-input
                    label="حداقل مبلغ طرح درمان"
                    x-model="bindingForm.min_amount"
                    :currency="$currencyLabel"
                    :showWords="true"
                    placeholder="5,000,000"
                />
            </div>

            <div class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200/70 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/30">
                <div>
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300 block">اجرای خودکار هنگام تغییر وضعیت</span>
                    <span class="text-[11px] text-gray-400">در صورت غیرفعال بودن، فقط دستی اجرا می‌شود</span>
                </div>
                <x-ui.toggle x-model="bindingForm.auto_trigger" size="sm" color="indigo" />
            </div>

            <div class="flex items-center justify-between p-3.5 rounded-xl border border-gray-200/70 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/30">
                <div>
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300 block">وضعیت اتصال</span>
                    <span class="text-[11px] text-gray-400">فعال یا غیرفعال بودن این اتصال</span>
                </div>
                <x-ui.toggle x-model="bindingForm.is_active" size="sm" color="indigo" />
            </div>
        </div>

        <div class="px-5 py-3.5 bg-gray-50 dark:bg-gray-900/40 border-t border-gray-100 dark:border-gray-700 flex items-center justify-end gap-2 shrink-0">
            <button type="button" @click="bindingModalOpen = false" class="h-10 px-4 rounded-xl text-xs sm:text-sm font-bold text-gray-500 hover:bg-gray-200/60 dark:hover:bg-gray-700 cursor-pointer">انصراف</button>
            <button type="button" @click="saveWorkflowBinding()" :disabled="isSubmittingBinding"
                    class="h-10 px-5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs sm:text-sm font-bold transition-colors disabled:opacity-50 cursor-pointer">
                <span x-text="isSubmittingBinding ? 'در حال ثبت...' : 'ثبت اتصال'"></span>
            </button>
        </div>
    </div>
</div>

{{-- Modal 2: Quick Create Client (Bottom-sheet on mobile) --}}
<div x-show="showQuickClientModal"
     x-cloak
     class="fixed inset-0 z-[70]"
     aria-labelledby="modal-quick-client-title" role="dialog" aria-modal="true"
     x-on:keydown.escape.window="showQuickClientModal = false">

    <div x-show="showQuickClientModal"
         x-transition.opacity
         class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"
         @click="showQuickClientModal = false"></div>

    <div class="fixed inset-0 flex items-end sm:items-center justify-center p-0 sm:p-4 pointer-events-none">
        <div x-show="showQuickClientModal"
             x-transition
             class="pointer-events-auto relative transform overflow-hidden rounded-t-3xl sm:rounded-2xl bg-white dark:bg-gray-800 text-right shadow-2xl w-full sm:max-w-xl max-h-[85vh] flex flex-col border border-gray-200 dark:border-gray-700">
            <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mt-3 sm:hidden"></div>
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700/80 bg-gray-50/70 dark:bg-gray-800/80 shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-emerald-100 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                    </div>
                    <div>
                        <h3 id="modal-quick-client-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">ثبت سریع {{ $clientLabel }} جدید</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">پس از ثبت به طور خودکار در این طرح درمان انتخاب می‌شود.</p>
                    </div>
                </div>
                <button type="button" @click="showQuickClientModal = false"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-4 sm:p-5 overflow-y-auto sc-thin flex-1">
                @includeIf('clients::widgets.client-quick-create')
            </div>
        </div>
    </div>
</div>
