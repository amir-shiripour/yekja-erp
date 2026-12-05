@php
    $cureDefaultStatusOptions = [
        'draft'        => 'پیش‌نویس (الزام به ذخیره قبل از تأیید)',
        'draft_direct' => 'پیش‌نویس (با امکان تأیید مستقیم)',
        'confirmed'    => 'تأیید شده',
    ];
    $cureDiscountTypeOptions = [
        'amount'  => 'مبلغ ثابت',
        'percent' => 'درصدی (%)',
        'both'    => 'هر دو (مبلغ و درصد)',
    ];
    $toothNumberingOptions = [
        'universal' => 'یونیورسال (Universal)',
        'palmer'    => 'پالمر (Palmer)',
        'fdi'       => 'FDI (دو رقمی استاندارد)',
    ];

    $categoryOptions = ($categories ?? collect())->map(fn ($c) => [
        'value' => (string) $c->id,
        'label' => $c->name,
    ])->values()->toArray();

    $cureRoleOptions = ($roles ?? collect())->map(fn ($r) => [
        'value' => (string) $r->id,
        'label' => $r->name,
    ])->values()->toArray();

    $cureStatusesData = old('cure_statuses', $settings->cure_statuses ?? []);
    if (!is_array($cureStatusesData)) {
        $cureStatusesData = [];
    }

    $cureAllowEditConfirmed = (bool) ((int) old('cure_allow_edit_confirmed', $settings->cure_allow_edit_confirmed ?? 0) === 1);
    $cureAllowDiscount = (bool) ((int) old('cure_allow_discount', $settings->cure_allow_discount ?? 0) === 1);
    $cureAutoTax = (bool) ((int) old('cure_auto_tax', $settings->cure_auto_tax ?? 0) === 1);
    $cureWarrantyEnabled = (bool) ((int) old('cure_warranty_enabled', $settings->cure_warranty_enabled ?? 0) === 1);
    $cureRequireNotes = (bool) ((int) old('cure_require_notes', $settings->cure_require_notes ?? 0) === 1);
    $cureDentalChartEnabled = (bool) ((int) old('cure_dental_chart_enabled', $settings->cure_dental_chart_enabled ?? 1) === 1);
    $cureAutoHighlightTeeth = (bool) ((int) old('cure_auto_highlight_teeth', $settings->cure_auto_highlight_teeth ?? 0) === 1);
    $cureShowToothFilter = (bool) ((int) old('cure_show_tooth_filter', $settings->cure_show_tooth_filter ?? 0) === 1);
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <div class="lg:col-span-8 space-y-6">
        <div x-data="{
            statuses: @js($cureStatusesData),
            roles: @js(($roles ?? collect())->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values()->toArray()),
            addStatus() {
                const id = 'status_' + Date.now();
                this.statuses.push({
                    id: id,
                    name: 'وضعیت جدید',
                    color: '#4f46e5',
                    order: this.statuses.length + 1,
                    allowed_roles: [],
                    allowed_from: []
                });
            },
            removeStatus(index) {
                this.statuses.splice(index, 1);
            }
        }">
            <x-ui.accordion-card
                title="مدیریت وضعیت‌های طرح درمان"
                subtitle="پیکربندی مراحل گردش کار طرح درمان، نقش‌های مجاز و پیش‌نیازهای تغییر وضعیت"
                variant="indigo"
                :open="true"
                bodyClass="p-4 sm:p-6 space-y-4">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </x-slot:icon>
                <x-slot:badge>
                    <x-ui.badge variant="indigo" size="sm"
                                x-text="(statuses ? statuses.length : 0) + ' وضعیت'"></x-ui.badge>
                </x-slot:badge>
                <x-slot:actions>
                    <button type="button"
                            @click="addStatus()"
                            title="افزودن وضعیت"
                            aria-label="افزودن وضعیت"
                            class="inline-flex items-center justify-center gap-1.5 h-8 w-8 sm:w-auto sm:px-3 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:border-indigo-200 text-xs font-bold shadow-2xs transition-all active:scale-95 cursor-pointer shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                             stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <span class="hidden sm:inline">افزودن وضعیت</span>
                    </button>
                </x-slot:actions>
                <template x-if="statuses.length === 0">
                    <x-ui.empty-state
                        title="وضعیتی برای طرح درمان تعریف نشده است"
                        description="از دکمه «افزودن وضعیت» برای تعریف مراحل گردش کار استفاده کنید."
                    />
                </template>

                <template x-for="(status, index) in statuses" :key="status.id || index">
                    <div
                        class="p-4 sm:p-5 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/50 dark:bg-gray-900/30 space-y-4 relative">
                        <div class="flex items-center justify-between gap-3">
                            <div
                                class="inline-flex items-center gap-2 px-3 py-1 rounded-xl border text-xs font-bold shadow-2xs"
                                :style="`background-color: ${status.color || '#6b7280'}15; color: ${status.color || '#6b7280'}; border-color: ${status.color || '#6b7280'}35;`">
                                <span class="w-2 h-2 rounded-full shrink-0"
                                      :style="`background-color: ${status.color || '#6b7280'}`"></span>
                                <span x-text="status.name || status.id"></span>
                            </div>

                            <div class="flex items-center gap-2">
                                <template x-if="['draft', 'confirmed'].includes(status.id)">
                                    <x-ui.badge variant="neutral" size="sm">وضعیت سیستمی</x-ui.badge>
                                </template>
                                <div x-show="!['draft', 'confirmed'].includes(status.id)">
                                    <x-ui.delete-button size="sm" @confirmed="removeStatus(index)"/>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3.5 items-end">
                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">شناسه
                                    وضعیت</label>
                                <input type="text"
                                       :name="'cure_statuses['+index+'][id]'"
                                       x-model="status.id"
                                       class="{{ $inputClass }} h-10 text-xs dir-ltr"
                                       :readonly="['draft', 'confirmed'].includes(status.id)"
                                       required>
                            </div>

                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">نام
                                    نمایشی</label>
                                <input type="text"
                                       :name="'cure_statuses['+index+'][name]'"
                                       x-model="status.name"
                                       class="{{ $inputClass }} h-10 text-xs font-bold"
                                       required>
                            </div>

                            <div class="sm:col-span-3">
                                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">رنگ
                                    وضعیت</label>
                                <input type="hidden" :name="'cure_statuses['+index+'][color]'"
                                       :value="status.color || '#4f46e5'">
                                <x-ui.color-picker x-model="status.color"/>
                            </div>

                            <div class="sm:col-span-2">
                                <label
                                    class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">ترتیب</label>
                                <input type="number"
                                       :name="'cure_statuses['+index+'][order]'"
                                       x-model.number="status.order"
                                       class="{{ $inputClass }} h-10 text-xs text-center tabular-nums">
                            </div>
                        </div>

                        <div
                            class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2 border-t border-gray-200/60 dark:border-gray-700/60">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                    نقش‌های مجاز برای ثبت یا تغییر به این وضعیت (خالی = همه)
                                </label>
                                <template x-for="rId in (status.allowed_roles || [])" :key="rId">
                                    <input type="hidden" :name="'cure_statuses['+index+'][allowed_roles][]'"
                                           :value="rId">
                                </template>
                                <div
                                    class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2 p-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/70 min-h-[42px]">
                                    <template x-for="role in roles" :key="role.id">
                                        <button type="button" @click="
                                            const rIdNum = Number(role.id);
                                            if (!status.allowed_roles) status.allowed_roles = [];
                                            if (status.allowed_roles.map(Number).includes(rIdNum)) {
                                                status.allowed_roles = status.allowed_roles.map(Number).filter(r => r !== rIdNum);
                                            } else {
                                                status.allowed_roles.push(rIdNum);
                                            }
                                        "
                                                class="px-3 py-2 sm:py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer truncate text-center"
                                                :class="status.allowed_roles && status.allowed_roles.map(Number).includes(Number(role.id)) ? 'bg-indigo-600 text-white shadow-2xs' : 'bg-gray-100 dark:bg-gray-700/60 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'">
                                            <span x-text="role.name"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">
                                    تغییر وضعیت فقط از وضعیت‌های (وابستگی)
                                </label>
                                <template x-for="fId in (status.allowed_from || [])" :key="fId">
                                    <input type="hidden" :name="'cure_statuses['+index+'][allowed_from][]'"
                                           :value="fId">
                                </template>
                                <div
                                    class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2 p-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/70 min-h-[42px]">
                                    <template x-for="otherSt in statuses.filter(s => s.id !== status.id)"
                                              :key="otherSt.id">
                                        <button type="button" @click="
                                            if (!status.allowed_from) status.allowed_from = [];
                                            if (status.allowed_from.includes(otherSt.id)) {
                                                status.allowed_from = status.allowed_from.filter(f => f !== otherSt.id);
                                            } else {
                                                status.allowed_from.push(otherSt.id);
                                            }
                                        "
                                                class="px-3 py-2 sm:py-1 rounded-lg text-[11px] font-bold transition-all cursor-pointer truncate text-center"
                                                :class="status.allowed_from && status.allowed_from.includes(otherSt.id) ? 'bg-teal-600 text-white shadow-2xs' : 'bg-gray-100 dark:bg-gray-700/60 text-gray-600 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700'">
                                            <span x-text="otherSt.name"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </x-ui.accordion-card>
        </div>

        <x-ui.accordion-card
            title="ضمانت و گارانتی خدمات"
            subtitle="مدت و متن پیش‌فرض ضمانت برای آیتم‌های طرح درمان"
            variant="teal"
            :open="false"
            bodyClass="p-4 sm:p-6 space-y-5">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </x-slot:icon>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 items-center">
                <div
                    class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                    <div class="space-y-0.5">
                        <span class="text-xs font-bold text-gray-900 dark:text-white block">فعال‌سازی فیلد ضمانت</span>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400 block">نمایش جزئیات گارانتی هنگام ثبت آیتم</span>
                    </div>
                    <div>
                        <input type="hidden" name="cure_warranty_enabled" value="0">
                        <x-ui.toggle name="cure_warranty_enabled" value="1" :checked="$cureWarrantyEnabled"
                                     color="emerald"/>
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">مدت ضمانت پیش‌فرض (ماه)</label>
                    <div class="relative">
                        <input type="number" name="cure_default_warranty_months" min="0"
                               class="{{ $inputClass }} text-center dir-ltr pl-14 tabular-nums"
                               value="{{ old('cure_default_warranty_months', $settings->cure_default_warranty_months ?? 6) }}">
                        <div
                            class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-gray-400 text-xs font-bold">
                            ماه
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <label class="{{ $labelClass }}">متن ضمانت پیش‌فرض</label>
                <input type="text" name="cure_default_warranty_text"
                       class="{{ $inputClass }}"
                       value="{{ old('cure_default_warranty_text', $settings->cure_default_warranty_text ?? '') }}"
                       placeholder="مثال: گارانتی تعویض رایگان تا ۶ ماه">
            </div>
        </x-ui.accordion-card>
    </div>

    <div class="lg:col-span-4 space-y-6">
        <x-ui.accordion-card
            title="تنظیمات پایه طرح درمان"
            subtitle="رفتار و وضعیت پیش‌فرض طرح‌ها"
            variant="purple"
            :open="true"
            bodyClass="p-4 sm:p-6 space-y-4">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
            </x-slot:icon>

            <x-ui.select
                name="cure_default_status"
                label="وضعیت پیش‌فرض طرح جدید"
                :options="$cureDefaultStatusOptions"
                :value="old('cure_default_status', $settings->cure_default_status ?? 'draft')"
                :searchable="false"
                :clearable="false"
            />

            <div
                class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <div class="space-y-0.5">
                    <span class="text-xs font-bold text-gray-900 dark:text-white block">ویرایش طرح تأیید شده</span>
                    <span
                        class="text-[11px] text-gray-500 dark:text-gray-400 block">امکان تغییر طرح پس از تأیید نهایی</span>
                </div>
                <div>
                    <input type="hidden" name="cure_allow_edit_confirmed" value="0">
                    <x-ui.toggle name="cure_allow_edit_confirmed" value="1" :checked="$cureAllowEditConfirmed"
                                 color="indigo"/>
                </div>
            </div>
        </x-ui.accordion-card>

        <x-ui.accordion-card
            title="تخفیف و مالی طرح درمان"
            subtitle="سقف تخفیف مجاز و مالیات طرح"
            variant="rose"
            :open="false"
            bodyClass="p-4 sm:p-6 space-y-4">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </x-slot:icon>

            <div
                class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <div class="space-y-0.5">
                    <span class="text-xs font-bold text-gray-900 dark:text-white block">اجازه اعمال تخفیف</span>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block">امکان ثبت تخفیف روی طرح‌ها</span>
                </div>
                <div>
                    <input type="hidden" name="cure_allow_discount" value="0">
                    <x-ui.toggle name="cure_allow_discount" value="1" :checked="$cureAllowDiscount" color="rose"/>
                </div>
            </div>

            <div>
                <label class="{{ $labelClass }}">حداکثر درصد تخفیف</label>
                <div class="relative">
                    <input type="number" name="cure_max_discount_percent" min="0" max="100"
                           class="{{ $inputClass }} text-center dir-ltr pl-12 tabular-nums"
                           value="{{ old('cure_max_discount_percent', $settings->cure_max_discount_percent ?? 100) }}">
                    <div
                        class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-gray-400 text-xs font-bold">
                        %
                    </div>
                </div>
                <p class="text-[11px] text-gray-400 mt-1">۱۰۰ = بدون محدودیت سقف</p>
            </div>

            <x-ui.select
                name="cure_discount_type"
                label="نوع تخفیف مجاز"
                :options="$cureDiscountTypeOptions"
                :value="old('cure_discount_type', $settings->cure_discount_type ?? 'amount')"
                :searchable="false"
                :clearable="false"
            />

            <div
                class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <div class="space-y-0.5">
                    <span class="text-xs font-bold text-gray-900 dark:text-white block">محاسبه خودکار مالیات</span>
                    <span
                        class="text-[11px] text-gray-500 dark:text-gray-400 block">اعمال ارزش افزوده عمومی روی طرح</span>
                </div>
                <div>
                    <input type="hidden" name="cure_auto_tax" value="0">
                    <x-ui.toggle name="cure_auto_tax" value="1" :checked="$cureAutoTax" color="indigo"/>
                </div>
            </div>

            <x-ui.alert variant="warning" title="تذکر">
                محدودیت تخفیف علاوه بر رابط کاربری باید در سرور نیز کنترل شود.
            </x-ui.alert>
        </x-ui.accordion-card>

        <x-ui.accordion-card
            title="یادداشت پیش‌فرض"
            subtitle="متن آماده در فرم طرح درمان جدید"
            variant="emerald"
            :open="false"
            bodyClass="p-4 sm:p-6 space-y-4">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            </x-slot:icon>

            <div>
                <label class="{{ $labelClass }}">متن یادداشت پیش‌فرض</label>
                <textarea name="cure_default_notes" rows="4"
                          class="{{ $inputClass }} h-auto py-3 resize-none"
                          placeholder="مثال: لطفاً قبل از شروع درمان تأییدیه بیمار دریافت شود.">{{ old('cure_default_notes', $settings->cure_default_notes ?? '') }}</textarea>
            </div>

            <div
                class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <div class="space-y-0.5">
                    <span class="text-xs font-bold text-gray-900 dark:text-white block">الزام ثبت یادداشت</span>
                    <span
                        class="text-[11px] text-gray-500 dark:text-gray-400 block">اجباری بودن تکمیل یادداشت در طرح</span>
                </div>
                <div>
                    <input type="hidden" name="cure_require_notes" value="0">
                    <x-ui.toggle name="cure_require_notes" value="1" :checked="$cureRequireNotes" color="emerald"/>
                </div>
            </div>
        </x-ui.accordion-card>

        <x-ui.accordion-card
            title="نقشه دندانی و فیلترها"
            subtitle="شماره‌گذاری دندان و محدودیت دسته‌ها"
            variant="sky"
            :open="false"
            bodyClass="p-4 sm:p-6 space-y-4">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zM4 13a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zM16 13a1 1 0 011-1h2a1 1 0 011 1v6a1 1 0 01-1 1h-2a1 1 0 01-1-1v-6z"/>
                </svg>
            </x-slot:icon>

            <div
                class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <div class="space-y-0.5">
                    <span class="text-xs font-bold text-gray-900 dark:text-white block">فعال‌سازی نقشه دندانی</span>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block">نمایش چارت دندان برای کلینیک‌های دندان‌پزشکی</span>
                </div>
                <div>
                    <input type="hidden" name="cure_dental_chart_enabled" value="0">
                    <x-ui.toggle name="cure_dental_chart_enabled" value="1" :checked="$cureDentalChartEnabled"
                                 color="indigo"/>
                </div>
            </div>

            <x-ui.select
                name="cure_tooth_numbering_system"
                label="سیستم شماره‌گذاری دندان"
                :options="$toothNumberingOptions"
                :value="old('cure_tooth_numbering_system', $settings->cure_tooth_numbering_system ?? 'universal')"
                :searchable="false"
                :clearable="false"
            />

            <div
                class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <span class="text-xs font-bold text-gray-800 dark:text-gray-200">برجسته‌سازی خودکار دندان‌ها</span>
                <div>
                    <input type="hidden" name="cure_auto_highlight_teeth" value="0">
                    <x-ui.toggle name="cure_auto_highlight_teeth" value="1" :checked="$cureAutoHighlightTeeth" size="sm"
                                 color="indigo"/>
                </div>
            </div>

            <div
                class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                <span class="text-xs font-bold text-gray-800 dark:text-gray-200">نمایش دکمه فیلتر دندان‌ها</span>
                <div>
                    <input type="hidden" name="cure_show_tooth_filter" value="0">
                    <x-ui.toggle name="cure_show_tooth_filter" value="1" :checked="$cureShowToothFilter" size="sm"
                                 color="indigo"/>
                </div>
            </div>

            <div class="pt-2 border-t border-gray-100 dark:border-gray-700/60 space-y-4">
                <div>
                    <x-ui.select
                        name="cure_allowed_categories"
                        label="دسته‌های مجاز در طرح درمان (چند انتخابی)"
                        :options="$categoryOptions"
                        :value="old('cure_allowed_categories', $settings->cure_allowed_categories ?? [])"
                        :multiple="true"
                        placeholder="همه دسته‌ها (پیش‌فرض)"
                        searchPlaceholder="جستجوی دسته‌بندی..."
                        placement="top"
                        color="indigo"
                    />
                </div>

                <div>
                    <x-ui.select
                        name="cure_assignable_roles"
                        label="نقش‌های قابل انتساب در طرح درمان"
                        :options="$cureRoleOptions"
                        :value="old('cure_assignable_roles', $settings->cure_assignable_roles ?? [])"
                        :multiple="true"
                        placeholder="انتخاب نقش‌ها..."
                        searchPlaceholder="جستجوی نقش..."
                        placement="top"
                        color="emerald"
                    />
                </div>
            </div>
        </x-ui.accordion-card>
    </div>
</div>
