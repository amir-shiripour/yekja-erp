@php
    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
    $currencyUnit = is_object($settings) ? ($settings->currency_unit ?? 'IRT') : ($settings['currency_unit'] ?? 'IRT');
    $currencyLabel = ($currencyUnit === 'IRR') ? 'ریال' : 'تومان';
@endphp

<x-ui.accordion-card
    title="خلاصه مالی و تسویه"
    subtitle="تعیین روش پرداخت، تخفیف، طرح اقساطی و چک‌ها"
    variant="indigo"
    :open="true"
    bodyClass="p-4 sm:p-6 space-y-6"
>
    <x-slot:icon>
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round"
                  d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
        </svg>
    </x-slot:icon>

    <x-slot:badge>
        <span
            class="hidden sm:inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-black bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/40 tabular-nums">
            <span x-text="formatPrice(finalPayable)"></span>
            <span class="font-bold text-[11px]" x-text="currencyLabel"></span>
        </span>
    </x-slot:badge>

    <div class="space-y-4 pb-5 border-b border-gray-100 dark:border-gray-700/70">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span
                        class="block text-sm sm:text-base font-black text-gray-900 dark:text-white">روش تسویه حساب</span>
                    <span x-show="installmentTypes.length > 0"
                          class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-300 border border-indigo-200/60 dark:border-indigo-800/50 tabular-nums"
                          x-text="installmentTypes.length + ' طرح اقساطی'"></span>
                </div>
                <span
                    class="text-xs text-gray-500 dark:text-gray-400">بین پرداخت نقدی یکجا یا تقسیط مبلغ انتخاب کنید</span>
            </div>

            <div class="w-full sm:w-80">
                <x-ui.segmented-button
                    model="paymentMode"
                    size="default"
                    :fullWidth="true"
                    :options="[
                        ['value' => 'cash', 'label' => 'پرداخت نقدی'],
                        ['value' => 'installment', 'label' => 'پرداخت اقساطی'],
                    ]"
                />
            </div>
        </div>

        <div x-show="useInstallment" x-transition class="space-y-3 pt-1">
            <div class="flex items-center justify-between">
                <span class="text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round"
                                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>انتخاب طرح اقساطی</span>
                </span>
                <span x-show="eligibleInstallmentOptions.length > 0"
                      class="text-xs text-indigo-600 dark:text-indigo-400 font-bold tabular-nums">
                    <span x-text="eligibleInstallmentOptions.length"></span> طرح واجد شرایط
                </span>
            </div>

            <template x-if="planItems.length === 0">
                <div
                    class="p-4 rounded-2xl bg-slate-50 dark:bg-gray-900/40 border border-slate-200 dark:border-gray-700 text-xs sm:text-sm text-slate-600 dark:text-slate-300 text-center flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>ابتدا دندان‌ها و سرویس‌ها را در مرحله قبل به طرح درمان اضافه کنید.</span>
                </div>
            </template>

            <template x-if="planItems.length > 0 && eligibleInstallmentOptions.length === 0">
                <div
                    class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 text-xs sm:text-sm text-amber-800 dark:text-amber-300 flex items-center gap-2">
                    <svg class="w-4 h-4 text-amber-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <span>برندهای انتخاب‌شده مشمول اقساط نمی‌شوند یا مبلغ طرح در بازه مجاز طرح‌های اقساطی قرار ندارد.</span>
                </div>
            </template>

            <template x-if="eligibleInstallmentOptions.length > 0">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
                    <template x-for="option in eligibleInstallmentOptions" :key="option.id">
                        <div @click="!isReadOnly && (selectedInstallmentOptionId = option.id)"
                             class="relative p-4 rounded-2xl border-2 transition-all flex flex-col justify-between gap-3"
                             :class="[
                                 isReadOnly ? 'cursor-default' : 'cursor-pointer hover:shadow-sm',
                                 selectedInstallmentOptionId === option.id
                                     ? 'border-indigo-600 bg-indigo-50/40 dark:bg-indigo-950/25 shadow-xs'
                                     : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300 bg-white dark:bg-gray-800/60'
                             ]">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0 flex-1">
                                    <p class="font-black text-gray-900 dark:text-white text-sm truncate"
                                       x-text="option.title || 'طرح بدون نام'"></p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 line-clamp-2"
                                       x-show="option.description" x-text="option.description"></p>
                                </div>
                                <div
                                    class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0 transition-colors"
                                    :class="selectedInstallmentOptionId === option.id ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 dark:border-gray-600'">
                                    <svg x-show="selectedInstallmentOptionId === option.id" class="w-3 h-3 text-white"
                                         fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </div>
                            </div>

                            <div
                                class="flex flex-wrap gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-700/60 tabular-nums">
                                <span
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-xl bg-gray-100 dark:bg-gray-700/70 text-slate-700 dark:text-slate-200">
                                    پیش‌پرداخت: <b class="font-black text-gray-900 dark:text-white"
                                                   x-text="getPlanSummaryInfo(option).dp + '%'"></b>
                                </span>
                                <span
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-xl bg-gray-100 dark:bg-gray-700/70 text-slate-700 dark:text-slate-200">
                                    مدت: <b class="font-black text-gray-900 dark:text-white"
                                            x-text="getPlanSummaryInfo(option).months + ' ماه'"></b>
                                </span>
                                <span
                                    class="text-[11px] font-bold px-2.5 py-1 rounded-xl bg-gray-100 dark:bg-gray-700/70 text-slate-700 dark:text-slate-200">
                                    تقسیط: <b class="font-black text-gray-900 dark:text-white"
                                              x-text="getPlanSummaryInfo(option).stages + ' مرحله'"></b>
                                </span>
                            </div>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    <template x-if="!useInstallment">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div x-show="settings.cure.allow_discount"
                 class="lg:col-span-7 h-full flex flex-col justify-between p-4 sm:p-5 rounded-2xl border border-gray-200/80 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 space-y-4">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div>
                        <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-gray-100 block">اعمال تخفیف نقدی</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">حداکثر تا سقف مبلغ خدمات (<span
                                class="tabular-nums"
                                x-text="formatPrice(totalPrice) + ' ' + currencyLabel"></span>)</span>
                    </div>
                    <div x-show="settings.cure.discount_type === 'both' && !isReadOnly">
                        <x-ui.segmented-button
                            model="discountType"
                            size="xs"
                            :options="[
                                ['value' => 'amount', 'label' => 'مبلغ'],
                                ['value' => 'percent', 'label' => 'درصد'],
                            ]"
                        />
                    </div>
                </div>

                <template x-if="!isReadOnly">
                    <div class="mt-auto">
                        <div x-show="discountType === 'percent'">
                            <div class="relative">
                                <input type="number" min="0" :max="settings.cure.max_discount_percent"
                                       x-model.number="discountAmount"
                                       @input="if (discountAmount > settings.cure.max_discount_percent) discountAmount = settings.cure.max_discount_percent; if (discountAmount < 0) discountAmount = 0;"
                                       class="{{ $inputClass }} dir-ltr text-left font-black pl-12 tabular-nums"
                                       placeholder="0">
                                <div
                                    class="absolute inset-y-0 left-3.5 flex items-center pointer-events-none text-slate-500 text-xs font-bold">
                                    %
                                </div>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 flex items-center gap-1 tabular-nums">
                                <span>حداکثر تخفیف مجاز:</span>
                                <span class="font-black text-rose-500"
                                      x-text="settings.cure.max_discount_percent"></span>%
                            </p>
                        </div>

                        <div x-show="discountType !== 'percent'">
                            <x-ui.price-input
                                x-model="discountPriceInput"
                                :currency="$currencyLabel"
                                :showWords="true"
                                maxExpr="totalPrice"
                                placeholder="مثال: 500,000"
                            />
                        </div>
                    </div>
                </template>

                <div x-show="isReadOnly"
                     class="text-sm text-slate-800 dark:text-slate-100 font-black tabular-nums mt-auto">
                    <span
                        x-text="discountType === 'percent' ? discountAmount + '%' : formatPrice(discountAmount) + ' ' + currencyLabel"></span>
                </div>
            </div>

            <div :class="settings.cure.allow_discount ? 'lg:col-span-5' : 'lg:col-span-12 max-w-xl'"
                 class="h-full flex flex-col justify-between rounded-2xl border border-gray-200/80 dark:border-gray-700 overflow-hidden bg-white dark:bg-gray-900/40 divide-y divide-gray-100 dark:divide-gray-800">
                <div class="flex-1 flex flex-col justify-center divide-y divide-gray-100 dark:divide-gray-800">
                    <div class="flex items-center justify-between px-4 sm:px-5 py-3.5 text-xs sm:text-sm">
                        <span class="font-bold text-gray-600 dark:text-gray-300">جمع کل خدمات</span>
                        <span class="font-black text-gray-900 dark:text-white tabular-nums"
                              x-text="formatPrice(totalPrice) + ' ' + currencyLabel"></span>
                    </div>

                    <div class="flex items-center justify-between px-4 sm:px-5 py-3.5 text-xs sm:text-sm">
                        <span class="text-gray-500 dark:text-gray-400 font-bold">تخفیف اعمال‌شده</span>
                        <span class="font-black tabular-nums"
                              :class="discountValue > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-400'"
                              x-text="discountValue > 0 ? ('−' + formatPrice(discountValue) + ' ' + currencyLabel) : '۰ ' + currencyLabel"></span>
                    </div>
                </div>

                <div class="p-4 sm:px-5 bg-gray-50/80 dark:bg-gray-900/60 flex items-center justify-between gap-2">
                    <div>
                        <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">مبلغ نهایی قابل پرداخت</span>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400">تسویه یکجای نقدی</span>
                    </div>
                    <span
                        class="text-lg sm:text-xl font-black text-emerald-600 dark:text-emerald-400 tabular-nums shrink-0"
                        x-text="formatPrice(finalPayable) + ' ' + currencyLabel"></span>
                </div>
            </div>
        </div>
    </template>

    <template x-if="useInstallment && !selectedInstallmentOption">
        <div
            class="py-8 px-4 flex flex-col items-center justify-center text-center gap-2.5 bg-slate-50/60 dark:bg-gray-900/30 rounded-2xl border border-dashed border-gray-200 dark:border-gray-700">
            <p class="text-xs sm:text-sm font-bold text-slate-600 dark:text-slate-300">لطفاً از لیست بالا یک طرح اقساطی
                را برای مشاهده محاسبات و صدور چک‌ها انتخاب کنید.</p>
        </div>
    </template>

    <template x-if="useInstallment && selectedInstallmentOption">
        <div class="space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-5 gap-5 items-start">
                <div
                    class="lg:col-span-2 space-y-4 bg-gray-50/60 dark:bg-gray-900/35 rounded-2xl border border-gray-200 dark:border-gray-700 p-4 sm:p-5">
                    <div
                        class="flex items-center justify-between pb-3 border-b border-gray-200/80 dark:border-gray-700">
                        <div>
                            <span class="text-sm sm:text-base font-black block text-gray-900 dark:text-white truncate"
                                  x-text="selectedInstallmentOption.title || 'صورت‌حساب اقساطی'"></span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">جزئیات محاسبات اقساط</span>
                        </div>
                    </div>

                    <div x-show="availableInstallmentMonths.length > 0"
                         class="bg-white dark:bg-gray-800 rounded-xl p-3.5 border border-gray-200 dark:border-gray-700">
                        <span class="text-xs font-bold text-gray-700 dark:text-gray-200 block mb-2.5">مدت بازپرداخت (ماه)</span>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="m in availableInstallmentMonths" :key="m">
                                <button type="button" @click="!isReadOnly && (selectedInstallmentMonths = m)"
                                        class="px-3.5 py-1.5 rounded-xl border text-xs font-bold transition-colors cursor-pointer"
                                        :class="selectedInstallmentMonths === m ? 'border-indigo-600 bg-indigo-50/40 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-400 hover:border-gray-300'">
                                    <span x-text="toFa(m) + ' ماه'"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div x-show="mixedPaymentBreakdown.covered.length > 0 || mixedPaymentBreakdown.uncovered.length > 0"
                         class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700/60">
                        <div x-show="mixedPaymentBreakdown.covered.length > 0" class="p-3.5 space-y-2">
                            <div class="flex items-center gap-2 text-xs font-bold text-gray-800 dark:text-gray-200">
                                <span class="w-2 h-2 rounded-full bg-indigo-500 shrink-0"></span>
                                <span>اقلام مشمول اقساط</span>
                            </div>
                            <div class="space-y-1.5">
                                <template x-for="item in mixedPaymentBreakdown.covered" :key="'c-'+item.brandName">
                                    <div
                                        class="flex items-center justify-between text-xs px-2.5 py-1.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60">
                                        <span class="font-bold text-gray-700 dark:text-gray-300"
                                              x-text="item.brandName"></span>
                                        <span class="font-black text-gray-900 dark:text-white tabular-nums"
                                              x-text="formatPrice(item.price) + ' ' + currencyLabel"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div x-show="mixedPaymentBreakdown.uncovered.length > 0" class="p-3.5 space-y-2">
                            <div class="flex items-center gap-2 text-xs font-bold text-gray-800 dark:text-gray-200">
                                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>
                                <span>اقلام غیرمشمول (نقدی)</span>
                            </div>
                            <div class="space-y-1.5">
                                <template x-for="item in mixedPaymentBreakdown.uncovered" :key="'u-'+item.brandName">
                                    <div
                                        class="flex items-center justify-between text-xs px-2.5 py-1.5 rounded-lg bg-gray-50 dark:bg-gray-900/50 border border-gray-100 dark:border-gray-700/60">
                                        <span class="font-bold text-gray-700 dark:text-gray-300"
                                              x-text="item.brandName"></span>
                                        <span class="font-black text-gray-900 dark:text-white tabular-nums"
                                              x-text="formatPrice(item.price) + ' ' + currencyLabel"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    <div
                        class="rounded-2xl border border-gray-200 dark:border-gray-700 overflow-hidden bg-white dark:bg-gray-800 divide-y divide-gray-100 dark:divide-gray-700/60 tabular-nums">
                        <div x-show="uncoveredTotal > 0"
                             class="flex items-center justify-between text-xs sm:text-sm py-3 px-4">
                            <span class="text-gray-600 dark:text-gray-300 font-bold">بخش نقدی (غیرمشمول)</span>
                            <span class="font-black text-amber-600 dark:text-amber-400"
                                  x-text="formatPrice(uncoveredTotal) + ' ' + currencyLabel"></span>
                        </div>
                        <div class="flex items-center justify-between text-xs sm:text-sm py-3 px-4">
                            <span class="text-gray-600 dark:text-gray-300 font-bold">مبلغ مشمول اقساط</span>
                            <span class="font-black text-gray-900 dark:text-white"
                                  x-text="formatPrice(installmentTotalAmount) + ' ' + currencyLabel"></span>
                        </div>
                        <div class="flex items-center justify-between text-xs sm:text-sm py-3 px-4">
                            <span class="text-gray-600 dark:text-gray-300 font-bold">پیش‌پرداخت (<span
                                    x-text="effectiveDownPaymentPct + '%'"></span>)</span>
                            <span class="font-black text-gray-900 dark:text-white"
                                  x-text="formatPrice(downPaymentAmount) + ' ' + currencyLabel"></span>
                        </div>
                        <div class="flex items-center justify-between text-xs sm:text-sm py-3 px-4">
                            <span class="text-gray-600 dark:text-gray-300 font-bold">مانده اصل</span>
                            <span class="font-black text-gray-900 dark:text-white"
                                  x-text="formatPrice(installmentTotalAmount - downPaymentAmount) + ' ' + currencyLabel"></span>
                        </div>
                        <div x-show="effectiveFeePct > 0 || annualFeePct > 0"
                             class="flex items-center justify-between text-xs sm:text-sm py-3 px-4">
                            <span class="text-gray-600 dark:text-gray-300 font-bold">
                                <template x-if="effectiveMonths >= 12 && annualFeePct > 0">
                                    <span>کارمزد سالانه (<span x-text="annualFeePct"></span>% × <span
                                            x-text="(effectiveMonths / 12).toFixed(1)"></span> سال)</span>
                                </template>
                                <template x-if="!(effectiveMonths >= 12 && annualFeePct > 0)">
                                    <span>سود اقساط (<span x-text="effectiveFeePct"></span>% × <span
                                            x-text="effectiveMonths"></span> ماه)</span>
                                </template>
                            </span>
                            <span class="font-black text-rose-600 dark:text-rose-400"
                                  x-text="formatPrice(installmentFeeValue) + ' ' + currencyLabel"></span>
                        </div>
                        <div class="p-4 bg-gray-50/80 dark:bg-gray-900/60 flex justify-between items-center gap-2">
                            <div>
                                <span class="text-gray-900 dark:text-white font-black text-xs sm:text-sm block">جمع کل اقساط (چک‌ها)</span>
                                <span class="text-xs text-gray-500 dark:text-gray-400"
                                      x-text="'طرح ' + toFa(selectedInstallmentMonths) + ' ماهه'"></span>
                            </div>
                            <span class="text-emerald-600 dark:text-emerald-400 font-black text-lg sm:text-xl shrink-0"
                                  x-text="formatPrice(targetChequesTotal) + ' ' + currencyLabel"></span>
                        </div>
                    </div>
                </div>

                <div
                    class="lg:col-span-3 space-y-4 bg-gray-50/60 dark:bg-gray-900/35 rounded-2xl border border-gray-200 dark:border-gray-700 p-4 sm:p-5">
                    <div
                        class="flex items-center justify-between pb-3 border-b border-gray-200/80 dark:border-gray-700">
                        <div>
                            <span class="text-sm sm:text-base font-black block text-gray-900 dark:text-white">پیکربندی و صدور چک‌ها</span>
                            <span class="text-xs text-gray-500 dark:text-gray-400">تعیین فاصله چک‌ها، سررسید شروع و تولید خودکار یا دستی</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 items-end">
                        <div x-show="selectedInstallmentMonths > 0">
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-gray-700 dark:text-gray-300">فاصله چک‌ها</label>
                                <span
                                    class="text-[11px] font-bold text-gray-500 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 px-2 py-0.5 rounded-full tabular-nums">
                                    ۱ تا <span x-text="toFa(maxChequeInterval)"></span> ماه
                                </span>
                            </div>
                            <x-ui.select
                                :searchable="false"
                                :clearable="false"
                                :disabled="$isReadOnly"
                                placeholder="انتخاب فاصله..."
                                dynamicOptions="getChequeIntervalSelectOptions()"
                                dynamicValue="String(chequeIntervalMonths || '')"
                                @change="chequeIntervalMonths = Number($event.detail) || 1; onChequeIntervalChange()"
                            />
                        </div>

                        <div>
                            <label class="{{ $labelClass }}">سررسید اولین قسط</label>
                            <button type="button" @click="!isReadOnly && openInstCal()" :disabled="isReadOnly"
                                    class="{{ $inputClass }} flex items-center justify-between gap-2 cursor-pointer text-right">
                                <span class="tabular-nums font-bold text-gray-900 dark:text-white"
                                      x-text="installmentStartDate ? toFaDigits(installmentStartDate) : 'انتخاب تاریخ...'"></span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                     stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </button>
                        </div>

                        <div>
                            <label class="{{ $labelClass }}">بانک پیش‌فرض</label>
                            <input type="text" x-model="chequeBankName" :disabled="isReadOnly"
                                   class="{{ $inputClass }}"
                                   placeholder="مثال: ملت، ملی...">
                        </div>
                    </div>


                    <div
                        class="p-4 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 space-y-3">
                        <div class="flex items-center justify-between flex-wrap gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-indigo-500 shrink-0"></span>
                                <span
                                    class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">محاسبه هر قسط</span>
                            </div>
                            <span
                                class="text-xs font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200/70 dark:border-indigo-800/40 px-2.5 py-0.5 rounded-full tabular-nums"
                                x-text="toFa(numberOfCheques) + ' قسط (هر ' + toFa(realIntervalMonths) + ' ماه)'"></span>
                        </div>

                        <div
                            class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-3.5 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-200/70 dark:border-gray-700">
                            <span class="text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-200">مبلغ هر برگ چک / قسط:</span>
                            <span
                                class="text-lg sm:text-xl font-black text-emerald-600 dark:text-emerald-400 tabular-nums"
                                x-text="formatPrice(monthlyPaymentAmount) + ' ' + currencyLabel"></span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs pt-1 tabular-nums">
                            <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-300 font-bold">
                                <span>جمع کل چک‌ها:</span>
                                <b class="font-black text-gray-900 dark:text-white"
                                   x-text="formatPrice(targetChequesTotal) + ' ' + currencyLabel"></b>
                            </div>
                            <template x-if="settings.min_cheque_amount > 0">
                                <div class="flex items-center gap-1 font-bold text-xs"
                                     :class="monthlyPaymentAmount >= settings.min_cheque_amount ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                                    <svg x-show="monthlyPaymentAmount >= settings.min_cheque_amount"
                                         class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                                    </svg>
                                    <svg x-show="monthlyPaymentAmount < settings.min_cheque_amount"
                                         class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
                                    </svg>
                                    <span>حداقل مبلغ چک: <b
                                            x-text="formatPrice(settings.min_cheque_amount) + ' ' + currencyLabel"></b></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div x-show="!isReadOnly" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button" @click="generateCheques()"
                                class="w-full h-11 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-2 transition-colors cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <span>تولید خودکار <span x-text="toFa(numberOfCheques)"></span> چک</span>
                        </button>
                        <button type="button" @click="showManualChequeForm = !showManualChequeForm"
                                class="w-full h-11 px-4 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 text-gray-700 dark:text-gray-200 font-bold text-xs sm:text-sm flex items-center justify-center gap-2 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                 stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                            </svg>
                            <span x-text="showManualChequeForm ? 'بستن فرم چک دستی' : 'افزودن چک دستی'"></span>
                        </button>
                    </div>

                    <div x-show="showManualChequeForm && !isReadOnly" x-transition
                         class="bg-white dark:bg-gray-800 rounded-2xl p-4 sm:p-5 border-2 border-dashed border-indigo-200 dark:border-indigo-800/50 space-y-4">
                        <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white"
                            x-text="editingManualChequeIndex === null ? 'ثبت چک دستی جدید' : 'ویرایش چک دستی'"></h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-start">
                            <div>
                                <label class="{{ $labelClass }}">شماره چک</label>
                                <input type="text" x-model="manualChequeNumber"
                                       class="{{ $inputClass }} dir-ltr text-left font-bold tabular-nums"
                                       placeholder="123456">
                            </div>
                            <div>
                                <x-ui.price-input
                                    label="مبلغ چک"
                                    x-model="manualChequePriceInput"
                                    :currency="$currencyLabel"
                                    :showWords="true"
                                    placeholder="500,000"
                                />
                            </div>
                            <div>
                                <label class="{{ $labelClass }}">نام بانک</label>
                                <input type="text" x-model="manualChequeBankName" class="{{ $inputClass }} font-bold"
                                       placeholder="ملت">
                            </div>
                            <div>
                                <label class="{{ $labelClass }}">تاریخ سررسید</label>
                                <button type="button" @click="openManualCal()"
                                        class="{{ $inputClass }} flex items-center justify-between cursor-pointer text-right font-bold">
                                    <span class="tabular-nums"
                                          x-text="manualChequeDate ? toFaDigits(manualChequeDate) : 'انتخاب تاریخ...'"></span>
                                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24"
                                         stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 pt-1">
                            <button type="button"
                                    @click="editingManualChequeIndex === null ? addManualCheque() : saveManualChequeEdit()"
                                    class="flex-1 h-10 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                <span
                                    x-text="editingManualChequeIndex === null ? 'افزودن به لیست چک‌ها' : 'ذخیره ویرایش'"></span>
                            </button>
                            <button x-show="editingManualChequeIndex !== null" type="button"
                                    @click="cancelManualChequeEdit()"
                                    class="h-10 px-4 rounded-xl bg-slate-200 dark:bg-gray-700 text-slate-700 dark:text-slate-200 font-bold text-xs cursor-pointer">
                                انصراف
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="generatedCheques.length > 0">
                <x-ui.accordion-card
                    title="لیست چک‌های ثبت‌شده"
                    subtitle="مدیریت سررسید، کد صیادی و تطبیق مبالغ چک‌ها"
                    variant="indigo"
                    :open="true"
                    bodyClass="p-4 sm:p-5 space-y-3"
                >
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </x-slot:icon>

                    <x-slot:badge>
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-black bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/40 tabular-nums"
                            x-text="toFa(generatedCheques.length) + ' برگ · ' + formatPrice(totalChequesAmount) + ' ' + currencyLabel"></span>
                    </x-slot:badge>

                    <x-slot:actions>
                        <div x-show="!isReadOnly">
                            <x-ui.delete-button size="sm" @confirmed="clearAllCheques()"/>
                        </div>
                    </x-slot:actions>

                    <div class="space-y-2.5">
                        <template x-for="(cheque, index) in generatedCheques" :key="cheque.id || index">
                            <div
                                class="grid grid-cols-1 md:grid-cols-12 gap-3 items-center p-3.5 rounded-2xl border border-gray-200/80 dark:border-gray-700 bg-gray-50/40 dark:bg-gray-900/30">
                                <div class="md:col-span-5 flex items-center gap-3 min-w-0">
                                    <div
                                        class="w-9 h-9 rounded-xl flex items-center justify-center font-black text-xs shrink-0 tabular-nums"
                                        :class="cheque.isManual ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/50' : 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/50'">
                                        <span x-text="cheque.isManual ? 'دستی' : toFaDigits(cheque.number)"></span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white"
                                                  x-text="cheque.isManual ? ('چک شماره ' + cheque.number) : ('قسط ' + toFaDigits(cheque.number) + ' از ' + toFaDigits(cheque.total))"></span>
                                            <span x-show="cheque.bankName"
                                                  class="px-2 py-0.5 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 font-bold text-[11px]"
                                                  x-text="'بانک ' + cheque.bankName"></span>
                                        </div>
                                        <div
                                            class="flex items-center gap-1.5 text-xs text-gray-500 dark:text-gray-400 mt-1 tabular-nums">
                                            <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none"
                                                 viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                            </svg>
                                            <span>سررسید:</span>
                                            <b class="text-gray-800 dark:text-gray-200"
                                               x-text="cheque.display_date || cheque.date"></b>
                                        </div>
                                    </div>
                                </div>

                                <div class="md:col-span-4">
                                    <template x-if="!cheque.isManual">
                                        <div class="flex items-center gap-2">
                                            <label class="text-xs font-bold text-gray-500 dark:text-gray-400 shrink-0">شناسه
                                                صیادی:</label>
                                            <input type="text" x-model="cheque.chequeNumber" :disabled="isReadOnly"
                                                   placeholder="مثلاً ۱۶ رقم صیادی..."
                                                   class="flex-1 h-9 px-3 text-xs rounded-xl border border-gray-200 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 dir-ltr text-left font-bold focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 transition-all tabular-nums disabled:opacity-60">
                                        </div>
                                    </template>
                                    <template x-if="cheque.isManual">
                                        <span class="text-xs text-gray-400">ثبت‌شده به‌صورت دستی</span>
                                    </template>
                                </div>

                                <div
                                    class="md:col-span-3 flex items-center justify-between md:justify-end gap-3 pt-2 md:pt-0 border-t md:border-t-0 border-gray-200/70 dark:border-gray-700/60">
                                    <div class="text-left tabular-nums">
                                        <span
                                            class="text-sm sm:text-base font-black text-emerald-600 dark:text-emerald-400"
                                            x-text="formatPrice(cheque.amount)"></span>
                                        <span class="text-xs text-gray-400 mr-0.5" x-text="currencyLabel"></span>
                                    </div>
                                    <div class="flex items-center gap-1" @click.stop>
                                        <button x-show="!isReadOnly && cheque.isManual" @click="editManualCheque(index)"
                                                type="button" title="ویرایش"
                                                class="p-1.5 rounded-lg text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 transition-colors cursor-pointer">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                 stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                            </svg>
                                        </button>
                                        <div x-show="!isReadOnly">
                                            <x-ui.delete-button size="sm" @confirmed="removeCheque(index)"/>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div
                        class="p-3.5 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/40 flex items-center justify-between text-xs font-bold gap-2 text-gray-700 dark:text-gray-200">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full shrink-0"
                                  :class="Math.abs(targetChequesTotal - totalChequesAmount) <= 1 ? 'bg-emerald-500' : ((targetChequesTotal - totalChequesAmount) > 1 ? 'bg-rose-500' : 'bg-amber-500')"></span>
                            <span x-show="Math.abs(targetChequesTotal - totalChequesAmount) <= 1">مجموع مبالغ چک‌ها دقیقاً با مبلغ کل اقساط تراز است.</span>
                            <span x-show="(targetChequesTotal - totalChequesAmount) > 1"
                                  class="text-rose-700 dark:text-rose-300">
                                کسری مبلغ: <b class="font-black tabular-nums"
                                              x-text="formatPrice(targetChequesTotal - totalChequesAmount) + ' ' + currencyLabel"></b> دیگر برای تکمیل اقساط لازم است.
                            </span>
                            <span x-show="(totalChequesAmount - targetChequesTotal) > 1"
                                  class="text-amber-700 dark:text-amber-300">
                                اضافه مبلغ: مجموع چک‌ها <b class="font-black tabular-nums"
                                                           x-text="formatPrice(totalChequesAmount - targetChequesTotal) + ' ' + currencyLabel"></b> از سقف اقساط بیشتر است.
                            </span>
                        </div>
                        <span class="text-xs font-black tabular-nums shrink-0 hidden sm:inline"
                              x-text="Math.round((totalChequesAmount / (targetChequesTotal || 1)) * 100) + '%'"></span>
                    </div>
                </x-ui.accordion-card>
            </div>
        </div>
    </template>

    <div x-show="showInstDateModal"
         x-transition.opacity
         class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="showInstDateModal = false"
         style="display: none;">
        <div
            class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-3xl p-5 border border-gray-200 dark:border-gray-700 shadow-2xl w-full sm:max-w-xs"
            x-transition>
            <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3 sm:hidden"></div>
            <div class="flex items-center justify-between mb-4">
                <button type="button" @click="!isReadOnly && prevInstMonth()"
                        class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-slate-600 dark:text-slate-300 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
                <div class="text-sm font-black text-indigo-600 dark:text-indigo-400"
                     x-text="jalaliMonthNames[instCalMonth - 1] + ' ' + toFaDigits(instCalYear)"></div>
                <button type="button" @click="!isReadOnly && nextInstMonth()"
                        class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-slate-600 dark:text-slate-300 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7 -7 7-7"/>
                    </svg>
                </button>
            </div>
            <div class="grid grid-cols-7 gap-1 mb-2 text-center" dir="rtl">
                <template x-for="w in ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج']" :key="w">
                    <div class="text-[11px] font-bold text-slate-400 dark:text-slate-500 py-1" x-text="w"></div>
                </template>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center">
                <template x-for="(dayObj, idx) in instCalDays" :key="idx">
                    <div class="aspect-square w-full">
                        <div x-show="dayObj.empty" class="w-full h-full"></div>
                        <button x-show="!dayObj.empty" type="button" @click="!isReadOnly && selectInstDate(dayObj)"
                                class="w-full h-full flex items-center justify-center rounded-lg text-xs font-bold transition-colors tabular-nums"
                                :class="dayObj.selected ? 'bg-indigo-600 text-white' : (dayObj.valid ? 'text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 cursor-pointer' : 'text-slate-300 dark:text-gray-600 cursor-not-allowed')"
                                :disabled="!dayObj.valid || isReadOnly" x-text="toFaDigits(dayObj.day)"></button>
                    </div>
                </template>
            </div>
            <button type="button" @click="showInstDateModal = false"
                    class="w-full mt-4 py-2.5 rounded-xl bg-slate-100 dark:bg-gray-700 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-200 dark:hover:bg-gray-600 transition cursor-pointer">
                بستن تقویم
            </button>
        </div>
    </div>

    <div x-show="showManualChequeCalendar"
         x-transition.opacity
         class="fixed inset-0 z-[100] bg-slate-900/60 backdrop-blur-xs flex items-end sm:items-center justify-center p-0 sm:p-4"
         @click.self="showManualChequeCalendar = false"
         style="display: none;">
        <div
            class="bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-3xl p-5 border border-gray-200 dark:border-gray-700 shadow-2xl w-full sm:max-w-xs"
            x-transition>
            <div class="w-10 h-1 rounded-full bg-gray-300 dark:bg-gray-600 mx-auto mb-3 sm:hidden"></div>
            <div class="flex items-center justify-between mb-4">
                <button type="button" @click="changeManualMonth(-1)"
                        class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-slate-600 dark:text-slate-300 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
                <div class="text-sm font-black text-indigo-600 dark:text-indigo-400"
                     x-text="jalaliMonthNames[manualChequeCalMonth - 1] + ' ' + toFaDigits(manualChequeCalYear)"></div>
                <button type="button" @click="changeManualMonth(1)"
                        class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-slate-600 dark:text-slate-300 cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7 -7 7-7"/>
                    </svg>
                </button>
            </div>
            <div class="grid grid-cols-7 gap-1 mb-2 text-center">
                <template x-for="w in ['ش', 'ی', 'د', 'س', 'چ', 'پ', 'ج']" :key="w">
                    <div class="text-[11px] font-bold text-slate-400 dark:text-slate-500 py-1" x-text="w"></div>
                </template>
            </div>
            <div class="grid grid-cols-7 gap-1 text-center">
                <template x-for="(dayObj, idx) in manualChequeCalDays" :key="idx">
                    <div class="aspect-square w-full">
                        <div x-show="dayObj.empty" class="w-full h-full"></div>
                        <button x-show="!dayObj.empty" type="button" @click="pickManualDate(dayObj)"
                                class="w-full h-full flex items-center justify-center rounded-lg text-xs font-bold transition-colors tabular-nums"
                                :class="dayObj.selected ? 'bg-indigo-600 text-white' : (dayObj.valid ? 'text-slate-700 dark:text-slate-200 hover:bg-indigo-50 dark:hover:bg-indigo-950/40 cursor-pointer' : 'text-slate-300 dark:text-gray-600 cursor-not-allowed')"
                                :disabled="!dayObj.valid" x-text="toFaDigits(dayObj.day)"></button>
                    </div>
                </template>
            </div>
            <button type="button" @click="showManualChequeCalendar = false"
                    class="w-full mt-4 py-2.5 rounded-xl bg-slate-100 dark:bg-gray-700 text-slate-700 dark:text-slate-200 text-xs font-bold hover:bg-slate-200 dark:hover:bg-gray-600 transition cursor-pointer">
                بستن تقویم
            </button>
        </div>
    </div>
</x-ui.accordion-card>
