<x-ui.modal show="savePackageModalOpen" close="savePackageModalOpen = false" max-width="max-w-lg">
    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-center gap-1.5 min-w-0">
            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">ذخیره ترکیب ماژول‌ها به عنوان پکیج جدید</h3>
            <x-ui.info-tip class="[&>[role=tooltip]]:bottom-auto [&>[role=tooltip]]:top-full [&>[role=tooltip]]:mb-0 [&>[role=tooltip]]:mt-1.5" title="پکیج جدید" text-expr="'شامل ' + faNum(selectedModules.length) + ' ماژول انتخاب‌شده فعلی'"/>
        </div>
        <button type="button" @click="savePackageModalOpen = false" aria-label="بستن"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <form @submit.prevent="saveCurrentAsPackage()" class="pt-4 space-y-4 text-start">
        <div>
            <x-resellerhub::label>نام پکیج <span class="text-red-500 font-bold">*</span></x-resellerhub::label>
            <x-resellerhub::input type="text" x-model="newPackageName" required placeholder="مثلاً: کلینیک دندانپزشکی یا مشاور املاک"/>
        </div>

        <x-ui.color-picker label="رنگ پکیج" x-model="newPackageColor" :swatches="collect(\Modules\ResellerHub\App\Helpers\ResellerHelper::packageColors())->pluck('hex')->filter()->values()->all()"/>

        <div>
            <x-resellerhub::label>توضیحات کوتاه (اختیاری)</x-resellerhub::label>
            <x-resellerhub::textarea class="resize-none" x-model="newPackageDescription" rows="2"
                                     placeholder="توضیح دهید این پکیج برای چه صنفی است..."></x-resellerhub::textarea>
        </div>

        {{-- Pricing Section --}}
        <x-ui.accordion-card title="قیمت‌گذاری پکیج" variant="indigo" :open="true"
                             body-class="p-4 space-y-4" class="shadow-none!">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-black text-gray-900 dark:text-white">نوع قیمت‌گذاری</span>
                    <x-ui.info-tip title="قیمت‌گذاری پکیج"
                                   text="نوع پرداخت، تعرفه دوره‌ها، هزینه راه‌اندازی و تخفیف را برای پکیج جدید مشخص کنید."/>
                </div>
                <x-ui.segmented-button model="newPackagePriceType" size="xs" x-show="!newPackageFreeMode"
                                       :options="[
                                           ['value' => \Modules\ResellerHub\App\Enums\PackagePriceType::SUBSCRIPTION->value, 'label' => 'اشتراکی'],
                                           ['value' => \Modules\ResellerHub\App\Enums\PackagePriceType::ONE_TIME->value, 'label' => 'یک‌باره'],
                                       ]"/>
            </div>

            {{-- Free package toggle --}}
            <div class="p-3 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">پکیج رایگان</span>
                    <x-ui.info-tip title="پکیج رایگان"
                                   text="با فعال‌سازی، پکیج بدون هزینه دوره‌ای یا یک‌باره ثبت می‌شود و بخش تعرفه‌گذاری پنهان خواهد شد."/>
                </div>
                <x-ui.toggle x-model="newPackageFreeMode" color="emerald" size="sm" aria-label="پکیج رایگان"/>
            </div>

            <div x-show="!newPackageFreeMode" class="space-y-4">
                {{-- Subscription: Dynamic Period Prices --}}
                <template x-if="newPackagePriceType === 'subscription'">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <label class="block text-xs font-black text-gray-800 dark:text-gray-200">دوره‌های زمانی و تعرفه</label>
                                <p class="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5">
                                    دوره انتخاب‌شده در ویزارد به‌صورت خودکار اضافه شده است.
                                </p>
                            </div>
                            <template x-if="newPackageAvailablePeriodOptions.length > 0">
                                <div class="w-44">
                                    <x-ui.searchable-select x-model="newPackagePeriodToAdd"
                                                            dynamic-options="newPackageAvailablePeriodOptions"
                                                            placeholder="+ افزودن دوره"
                                                            size="sm"
                                                            :searchable="false"
                                                            :clearable="false" />
                                </div>
                            </template>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <template x-for="m in newPackagePeriodMonths" :key="m">
                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <label class="block text-[11px] font-bold text-gray-600 dark:text-gray-400"
                                               x-text="getNewPackagePeriodLabel(m)"></label>
                                        <button type="button" @click="removeNewPackagePeriod(m)"
                                                class="text-[10px] font-bold text-rose-500 hover:text-rose-600 cursor-pointer">
                                            حذف
                                        </button>
                                    </div>
                                    <x-ui.price-input x-model="newPackagePeriodPrices[m]"
                                                      currency="{{ $currencyLabel }}" placeholder="۰"/>
                                </div>
                            </template>
                        </div>

                        <template x-if="newPackagePeriodMonths.length === 0">
                            <div class="p-3 rounded-xl border border-dashed border-gray-200 dark:border-gray-700 text-center text-[11px] font-bold text-gray-400 dark:text-gray-500">
                                هیچ دوره‌ای انتخاب نشده است؛ از گزینه «افزودن دوره» یک بازه زمانی اضافه کنید.
                            </div>
                        </template>
                    </div>
                </template>

                {{-- One-time price --}}
                <template x-if="newPackagePriceType === 'one_time'">
                    <div>
                        <div class="flex items-center gap-1.5 mb-1">
                            <label class="text-[11px] font-bold text-gray-600 dark:text-gray-400">تعرفه خرید یک‌باره</label>
                            <x-ui.badge variant="indigo" class="max-sm:text-[10px]!">مادام‌العمر</x-ui.badge>
                        </div>
                        <x-ui.price-input x-model="newPackageOneTimePrice"
                                          currency="{{ $currencyLabel }}" placeholder="۰"/>
                    </div>
                </template>
            </div>

            {{-- Setup Fee & Discount --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <div class="flex items-center gap-1.5 mb-1">
                        <label class="text-[11px] font-bold text-amber-900 dark:text-amber-200">هزینه راه‌اندازی اولیه</label>
                        <x-ui.badge variant="amber" class="max-sm:text-[10px]!">یک‌بار</x-ui.badge>
                    </div>
                    <x-ui.price-input x-model="newPackageSetupFee"
                                      currency="{{ $currencyLabel }}" placeholder="۰"/>
                </div>
                <div x-show="!newPackageFreeMode">
                    <div class="flex items-center gap-1.5 mb-1">
                        <label class="text-[11px] font-bold text-emerald-900 dark:text-emerald-200">تخفیف عمومی پکیج</label>
                        <x-ui.badge variant="emerald" class="max-sm:text-[10px]!">مبلغی</x-ui.badge>
                    </div>
                    <x-ui.price-input x-model="newPackageDiscountValue"
                                      currency="{{ $currencyLabel }}" placeholder="۰"/>
                </div>
            </div>

            {{-- Discount Validity Dates --}}
            <div x-show="!newPackageFreeMode" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="space-y-1">
                    <label class="block text-[11px] font-bold text-emerald-900 dark:text-emerald-200">شروع تخفیف از تاریخ:</label>
                    <div class="relative flex items-center rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 overflow-hidden focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20 transition shadow-2xs">
                        <span class="px-2.5 text-emerald-600 dark:text-emerald-400 select-none">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <input type="text" data-jdp data-jdp-only-date
                               x-model="newPackageDiscountStartsAt"
                               @focus="if(window.jalaliDatepicker) window.jalaliDatepicker.startWatch({selector: '[data-jdp]'});"
                               placeholder="۱۴۰۵/۰۱/۰۱" autocomplete="off"
                               class="w-full text-xs font-bold py-2 px-2 border-0 bg-transparent text-gray-900 dark:text-white placeholder-gray-400 focus:ring-0">
                        <button type="button" x-show="newPackageDiscountStartsAt" @click="newPackageDiscountStartsAt = ''"
                                aria-label="پاک کردن تاریخ" title="پاک کردن تاریخ"
                                class="px-2.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="block text-[11px] font-bold text-emerald-900 dark:text-emerald-200">اعتبار تخفیف تا تاریخ:</label>
                    <div class="relative flex items-center rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 overflow-hidden focus-within:border-emerald-500 focus-within:ring-2 focus-within:ring-emerald-500/20 transition shadow-2xs">
                        <span class="px-2.5 text-emerald-600 dark:text-emerald-400 select-none">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </span>
                        <input type="text" data-jdp data-jdp-only-date
                               x-model="newPackageDiscountExpiresAt"
                               @focus="if(window.jalaliDatepicker) window.jalaliDatepicker.startWatch({selector: '[data-jdp]'});"
                               placeholder="۱۴۰۵/۰۲/۰۱" autocomplete="off"
                               class="w-full text-xs font-bold py-2 px-2 border-0 bg-transparent text-gray-900 dark:text-white placeholder-gray-400 focus:ring-0">
                        <button type="button" x-show="newPackageDiscountExpiresAt" @click="newPackageDiscountExpiresAt = ''"
                                aria-label="پاک کردن تاریخ" title="پاک کردن تاریخ"
                                class="px-2.5 text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </x-ui.accordion-card>

        <x-ui.accordion-card title="ماژول‌های داخل این پکیج" variant="emerald" :open="true"
                             body-class="p-4" class="shadow-none!">
            <div class="flex flex-wrap gap-1.5" x-show="selectedModules.length > 0">
                <template x-for="slug in selectedModules" :key="slug">
                    <x-ui.badge variant="indigo" size="sm">
                        <span x-text="getModuleTitle(slug)"></span>
                    </x-ui.badge>
                </template>
            </div>
            <p x-show="selectedModules.length === 0" class="text-xs text-gray-400 dark:text-gray-500">
                هیچ ماژولی انتخاب نشده است.
            </p>
        </x-ui.accordion-card>

        <div class="pt-2 flex items-center justify-end gap-3">
            <button type="button" @click="savePackageModalOpen = false"
                    class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer">
                انصراف
            </button>
            <button type="submit" :disabled="savingPackage"
                    class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-xs font-black shadow-md transition cursor-pointer flex items-center gap-2">
                <svg x-show="savingPackage" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>ذخیره و اضافه شدن به لیست</span>
            </button>
        </div>
    </form>
</x-ui.modal>
