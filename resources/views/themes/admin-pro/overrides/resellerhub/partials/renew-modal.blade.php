@php use Modules\ResellerHub\App\Enums\BillingCycle; @endphp
<x-ui.modal show="renewModalOpen" close="!renewLoading && closeRenewModal()" max-width="max-w-xl" panel-class="text-center">

    {{-- Title & Subtitle --}}
    <div class="space-y-1.5 text-start">
        <div class="flex items-center justify-start gap-2">
            <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">تمدید سفارش</h3>
        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
            افزایش مدت اعتبار سامانه
            <strong class="text-gray-900 dark:text-gray-100 font-bold"
                    x-text="selectedRenewTenant.name || ''"></strong>
        </p>
    </div>

    {{-- Tenant Info & Expiry Box --}}
    <div
        class="p-4 rounded-2xl bg-gray-50/60 dark:bg-gray-900/35 border border-gray-200/80 dark:border-gray-700/60 text-xs space-y-2.5 text-start">
        <div class="flex justify-between items-center">
            <span class="text-gray-500 dark:text-gray-400 font-bold">نام کسب‌وکار / سامانه:</span>
            <span class="font-bold text-gray-800 dark:text-gray-200"
                  x-text="selectedRenewTenant.name || '—'"></span>
        </div>
        <div class="flex justify-between items-center">
            <span class="text-gray-500 dark:text-gray-400 font-bold">آدرس سابدامین:</span>
            <span class="font-bold text-gray-800 dark:text-gray-200" dir="ltr"
                  x-text="selectedRenewTenant.subdomain || '—'"></span>
        </div>
        <template x-if="selectedRenewTenant.package_name">
            <div class="flex justify-between items-center">
                <span class="text-gray-500 dark:text-gray-400 font-bold">پکیج / طرح اشتراک:</span>
                <span class="font-bold text-gray-800 dark:text-gray-200"
                      x-text="selectedRenewTenant.package_name"></span>
            </div>
        </template>
        <div class="flex justify-between items-center pt-2.5 border-t border-gray-200/80 dark:border-gray-700/60">
            <span class="text-gray-500 dark:text-gray-400 font-bold">تاریخ انقضای فعلی:</span>
            <span class="font-bold text-gray-800 dark:text-gray-200"
                  x-text="faNum(selectedRenewTenant.current_expires_at) || 'نامحدود'"></span>
        </div>
        <div class="flex justify-between items-center">
            <span class="text-gray-500 dark:text-gray-400 font-bold">تاریخ سررسید جدید پس از تمدید:</span>
            <span class="font-bold text-gray-800 dark:text-gray-200"
                  x-text="calculateNewExpiry(selectedRenewTenant.current_expires_at, isCustomMonths ? customMonthsInput : selectedMonths)"></span>
        </div>
    </div>

    {{-- Renewal Period Selection --}}
    <div class="space-y-3 text-start">
        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
            انتخاب مدت زمان تمدید:
        </label>

        {{-- Option 2: Dynamic Package Periods Grid --}}
        <div>
            {{-- If Tenant Has Custom Package Periods --}}
            <template x-if="selectedRenewTenant.periods && selectedRenewTenant.periods.length">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                    <template x-for="period in selectedRenewTenant.periods" :key="period.months">
                        <div @click="selectedMonths = period.months; isCustomMonths = false"
                             :class="(!isCustomMonths && selectedMonths === period.months) ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-2 ring-emerald-500/20' : 'border-gray-200/80 dark:border-gray-700/60 hover:border-gray-300 dark:hover:border-gray-600 bg-white dark:bg-gray-900/35 text-gray-700 dark:text-gray-300'"
                             class="p-3 rounded-xl border transition-all cursor-pointer flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span
                                    class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 transition-colors"
                                    :class="(!isCustomMonths && selectedMonths === period.months) ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-gray-600'">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white"
                                          x-show="!isCustomMonths && selectedMonths === period.months"></span>
                                </span>
                                <div class="min-w-0">
                                    <span class="text-xs font-bold flex items-center gap-1.5">
                                        <span x-text="period.label"></span>
                                        <svg x-show="period.is_recommended" class="w-3.5 h-3.5 shrink-0 text-amber-400" viewBox="0 0 20 20" fill="currentColor" role="img" aria-label="پیشنهادی"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    </span>
                                    <span x-show="period.badge && !period.is_recommended"
                                          class="text-xs text-emerald-600 dark:text-emerald-400 font-bold block"
                                          x-text="'(' + period.badge + ')'"></span>
                                </div>
                            </div>
                            <div class="text-left shrink-0" x-show="period.price !== undefined">
                                <template x-if="period.has_discount">
                                    <div>
                                        <div class="text-xs text-gray-400 line-through tabular-nums"
                                             x-text="period.raw_price_formatted"></div>
                                        <div class="text-xs font-black text-rose-600 dark:text-rose-400">
                                            <span
                                                x-text="period.price_formatted || faNum(period.price)"></span>
                                            <span class="text-xs text-gray-400"
                                                  x-text="selectedRenewTenant.currency || '{{ reseller_currency_label() }}'"></span>
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!period.has_discount">
                                    <div>
                                        <span class="text-xs font-black text-gray-900 dark:text-white"
                                              x-text="period.price_formatted || faNum(period.price)"></span>
                                        <span class="text-xs text-gray-400"
                                              x-text="selectedRenewTenant.currency || '{{ reseller_currency_label() }}'"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                    {{-- Free-form months: opens the input below --}}
                    <div @click="if (!isCustomMonths) { isCustomMonths = true; if (!customMonthsInput) customMonthsInput = selectedMonths; }"
                         :class="(selectedRenewTenant.periods.length % 2 === 0 ? 'sm:col-span-2 ' : '') + (isCustomMonths ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-2 ring-emerald-500/20' : 'border-gray-200/80 dark:border-gray-700/60 hover:border-gray-300 dark:hover:border-gray-600 bg-white dark:bg-gray-900/35 text-gray-700 dark:text-gray-300')"
                         class="p-3 rounded-xl border transition-all cursor-pointer flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 transition-colors"
                              :class="isCustomMonths ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-gray-600'">
                            <span class="w-1.5 h-1.5 rounded-full bg-white" x-show="isCustomMonths"></span>
                        </span>
                        <span class="text-xs font-bold">زمان دلخواه</span>
                    </div>
                </div>
            </template>

            {{-- Fallback Default Periods Grid using Enum & Helper --}}
            <template x-if="!selectedRenewTenant.periods || !selectedRenewTenant.periods.length">
                <div class="grid grid-cols-2 gap-2.5">
                    @foreach(BillingCycle::standardList() as $stdCycle)
                        @if(in_array((int)$stdCycle['months'], [1, 3, 6, 12], true))
                            <div @click="selectedMonths = {{ $stdCycle['months'] }}; isCustomMonths = false"
                                 :class="(!isCustomMonths && selectedMonths === {{ $stdCycle['months'] }}) ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-2 ring-emerald-500/20' : 'border-gray-200/80 dark:border-gray-700/60 hover:border-gray-300 dark:hover:border-gray-600 bg-white dark:bg-gray-900/35 text-gray-700 dark:text-gray-300'"
                                 class="p-3 rounded-xl border transition-all cursor-pointer flex items-center justify-between">
                                <div class="flex items-center gap-2.5">
                                    <span
                                        class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 transition-colors"
                                        :class="(!isCustomMonths && selectedMonths === {{ $stdCycle['months'] }}) ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-gray-600'">
                                        <span class="w-1.5 h-1.5 rounded-full bg-white"
                                              x-show="!isCustomMonths && selectedMonths === {{ $stdCycle['months'] }}"></span>
                                    </span>
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            class="text-xs font-bold">{{ reseller_duration_label($stdCycle['months'], true) }}</span>
                                        @if((int)$stdCycle['months'] === 12)
                                            <svg class="w-3.5 h-3.5 shrink-0 text-amber-400" viewBox="0 0 20 20" fill="currentColor" role="img" aria-label="پیشنهادی"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endif
                    @endforeach
                    {{-- Free-form months: opens the input below --}}
                    <div @click="if (!isCustomMonths) { isCustomMonths = true; if (!customMonthsInput) customMonthsInput = selectedMonths; }"
                         :class="isCustomMonths ? 'border-emerald-500 bg-emerald-50/60 dark:bg-emerald-950/40 text-emerald-900 dark:text-emerald-200 ring-2 ring-emerald-500/20' : 'border-gray-200/80 dark:border-gray-700/60 hover:border-gray-300 dark:hover:border-gray-600 bg-white dark:bg-gray-900/35 text-gray-700 dark:text-gray-300'"
                         class="col-span-2 p-3 rounded-xl border transition-all cursor-pointer flex items-center gap-2.5">
                        <span class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 transition-colors"
                              :class="isCustomMonths ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-gray-600'">
                            <span class="w-1.5 h-1.5 rounded-full bg-white" x-show="isCustomMonths"></span>
                        </span>
                        <span class="text-xs font-bold">زمان دلخواه</span>
                    </div>
                </div>
            </template>
        </div>

        {{-- Option 1: Custom Months Input --}}
        <div x-show="isCustomMonths" x-collapse x-cloak>
        <div class="space-y-2">
            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                تعداد ماه تمدید دلخواه (۱ تا ۱۲۰ ماه):
            </label>
            <div class="relative flex items-center">
                <input type="number"
                       min="1"
                       max="120"
                       x-model.number="customMonthsInput"
                       placeholder="مثلاً: 18"
                       class="w-full h-11 px-3 pl-12 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/60 text-sm font-black text-left dir-ltr text-indigo-700 dark:text-indigo-300 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all placeholder:text-xs placeholder:font-medium">
                <span class="absolute left-3 text-xs font-bold text-gray-400 pointer-events-none">ماه</span>
            </div>
        </div>

        </div>
    </div>

    {{-- Issue Invoice Switch Card (Standard pattern matching ResellerHub) --}}
    <div
        class="p-4 rounded-2xl bg-gray-50/60 dark:bg-gray-900/35 border border-gray-200/80 dark:border-gray-700/60 text-start">
        <div class="flex items-center justify-between gap-3">
            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">فاکتور صادر شود</span>
            <x-ui.toggle color="emerald" size="sm" x-model="issueInvoice" aria-label="فاکتور صادر شود"/>
        </div>
    </div>

    {{-- Optional Notes Input --}}
    <div class="text-start">
        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">یادداشت تمدید سفارش (اختیاری):</label>
        <input type="text"
               x-model="renewNotes"
               placeholder="مثلاً: تمدید سالانه به درخواست مدیر زیرمجموعه یا پیگیری پشتیبانی..."
               class="w-full h-11 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 text-xs font-medium text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all placeholder:text-xs placeholder:font-medium">
    </div>

    {{-- Modal Action Buttons --}}
    <div class="flex items-center justify-center gap-2 pt-4 border-t border-gray-100 dark:border-gray-700">
        <button type="button" @click="closeRenewModal()" :disabled="renewLoading"
                class="px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600 text-xs font-bold transition-colors w-1/2 flex items-center justify-center cursor-pointer disabled:opacity-50">
            انصراف
        </button>
        <button type="button" @click="confirmRenew()" :disabled="renewLoading"
                class="px-4 py-2.5 rounded-xl text-white text-xs font-bold transition-colors shadow-xs bg-emerald-600 hover:bg-emerald-700 active:scale-95 flex items-center justify-center gap-2 w-1/2 disabled:opacity-50 cursor-pointer">
            <template x-if="renewLoading">
                <svg class="animate-spin w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                            stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
            </template>
            <template x-if="!renewLoading">
                <svg class="w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                     stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </template>
            <span
                x-text="renewLoading ? 'در حال انجام...' : (issueInvoice ? 'تایید' : 'تایید')"></span>
        </button>
    </div>
</x-ui.modal>
