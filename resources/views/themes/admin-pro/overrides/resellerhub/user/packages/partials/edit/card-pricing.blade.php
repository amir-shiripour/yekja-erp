@php
    use Modules\ResellerHub\App\Enums\PackagePriceType;
@endphp

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="flex items-center gap-3 min-w-0">
        <span class="{{ $stepNumberClass }}">۳</span>
        <h2 class="text-base font-black text-gray-900 dark:text-white">{{ __('resellerhub::messages.packages.form.card_pricing_title') }}</h2>
    </div>
    <x-ui.segmented-button model="pricing.price_type" size="sm"
                           :options="[
                               ['value' => PackagePriceType::SUBSCRIPTION->value, 'label' => __('resellerhub::messages.packages.form.price_type_subscription')],
                               ['value' => PackagePriceType::ONE_TIME->value, 'label' => __('resellerhub::messages.packages.form.price_type_onetime')],
                           ]" />
</div>

{{-- Free package toggle --}}
<x-ui.card body-class="p-4 sm:px-6 flex items-center justify-between gap-3">
    <div class="flex items-center gap-1.5 min-w-0">
        <span class="text-sm sm:text-base font-black text-gray-900 dark:text-white">پکیج رایگان</span>
        <x-ui.info-tip title="پکیج رایگان" text="با فعال‌سازی، پکیج بدون هزینه دوره‌ای یا یک‌باره ثبت می‌شود و بخش تعرفه‌گذاری پنهان خواهد شد."/>
    </div>
    <x-ui.toggle x-model="freeMode" color="emerald" aria-label="پکیج رایگان" />
</x-ui.card>

<div x-show="!freeMode">
    {{-- Subscription: one box per period --}}
    <template x-if="pricing.price_type === 'subscription'">
        <x-ui.card body-class="p-4 sm:p-6 flex-1" :title="__('resellerhub::messages.packages.form.periods_label')">
            <x-slot:actions>
                <x-ui.kebab-menu size="sm" label="عملیات دوره‌ها" class="sm:hidden">
                    <x-portal.dropdown-item icon="M12 4v16m8-8H4" x-on:click="addPeriodRow()" x-show="periodRows.length < 30">{{ __('resellerhub::messages.packages.form.add_period_btn') }}</x-portal.dropdown-item>
                    <x-portal.dropdown-item icon="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" x-on:click="autoCalcPackagePeriods()"
                                            x-show="periodRows.some(r => Number(r.months) === 1) && getPeriodPrice(1) > 0">محاسبه خودکار</x-portal.dropdown-item>
                </x-ui.kebab-menu>
                <div class="max-sm:hidden flex flex-wrap items-center gap-2">
                    <x-ui.link-button tone="gray" :arrow="false" :class="$lbIcon" x-on:click="autoCalcPackagePeriods()"
                                      x-show="periodRows.some(r => Number(r.months) === 1) && getPeriodPrice(1) > 0"
                                      :title="__('resellerhub::messages.packages.form.autocalc_tooltip')">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        محاسبه خودکار
                    </x-ui.link-button>
                    <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon" x-on:click="addPeriodRow()" x-bind:disabled="periodRows.length >= 30">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                        {{ __('resellerhub::messages.packages.form.add_period_btn') }}
                    </x-ui.link-button>
                </div>
            </x-slot:actions>

            <template x-if="periodRows.length === 0">
                <x-ui.empty-state class="py-8!" title="هنوز هیچ بازه زمانی اضافه نشده است" description="برای فعال‌سازی پلن‌های خرید مشتری، حداقل یک بازه زمانی اضافه کنید.">
                    <x-slot:icon><svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></x-slot:icon>
                    <x-slot:actions>
                        <div class="flex flex-wrap items-center justify-center gap-2">
                            <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon" x-on:click="addPeriodRow()">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                {{ __('resellerhub::messages.packages.form.add_period_btn') }}
                            </x-ui.link-button>
                            <x-ui.link-button tone="gray" :arrow="false" x-on:click="selectCommonPeriods()">{{ __('resellerhub::messages.packages.form.set_common_periods') }}</x-ui.link-button>
                        </div>
                    </x-slot:actions>
                </x-ui.empty-state>
            </template>

            <div x-show="periodRows.length > 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-4 items-start">
                <template x-for="(row, idx) in periodRows" :key="row.id">
                    <div class="min-w-0 p-4 rounded-2xl border border-gray-200 dark:border-gray-700">
                        {{-- Number, title, delete --}}
                        <div class="flex items-center justify-between gap-2 pb-3 mb-3 border-b border-gray-100 dark:border-gray-700/60">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-xs flex items-center justify-center shrink-0" x-text="faNum(idx + 1)"></span>
                                <span class="text-xs font-black text-gray-900 dark:text-white truncate" x-text="getPeriodTitle(row.months)" :title="getPeriodTitle(row.months)"></span>
                            </div>
                            <x-ui.delete-button size="sm" @confirmed="removePeriodRow(row.id)" title="{{ __('resellerhub::messages.packages.form.remove_period_tooltip') }}" aria-label="{{ __('resellerhub::messages.packages.form.remove_period_tooltip') }}" class="shrink-0" />
                        </div>

                        <div class="space-y-4">
                            {{-- 1. Period: number input + preset list --}}
                            <div x-data="{
                                    open: false,
                                    select(opt) {
                                        if (isMonthTakenElsewhere(opt.months, row.id)) return;
                                        row.months = opt.months;
                                        handleRowMonthChange(row);
                                        this.open = false;
                                    }
                                }" @click.outside="open = false" class="relative" :class="{ 'z-50': open }">
                                <x-ui.field-label>{{ __('resellerhub::messages.packages.form.period_time_label') }}</x-ui.field-label>
                                <div class="relative flex items-center">
                                    <input type="number" min="1" max="1200"
                                           :value="row.months"
                                           @focus="open = true" @click="open = true"
                                           @keydown.escape="open = false"
                                           @change="setRowCustomMonths(row, $event.target.value); handleRowMonthChange(row)"
                                           placeholder="مثلاً ۱۷" aria-label="{{ __('resellerhub::messages.packages.form.period_time_label') }}"
                                           class="w-full h-11 px-4 pl-16 rounded-xl border border-gray-200 dark:border-gray-700 {{ $fieldClass }} text-xs font-bold text-left tabular-nums cursor-pointer [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                           dir="ltr">
                                    <span class="absolute left-3 px-2 py-0.5 rounded-lg bg-gray-100 dark:bg-gray-800 text-[11px] font-bold text-gray-500 dark:text-gray-400 pointer-events-none select-none">ماهه</span>
                                </div>
                                    {{-- Floating Menu --}}
                                    <div x-show="open" x-cloak
                                         x-transition:enter="transition ease-out duration-150"
                                         x-transition:enter-start="opacity-0 translate-y-1 scale-98"
                                         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                         x-transition:leave="transition ease-in duration-100"
                                         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                         x-transition:leave-end="opacity-0 translate-y-1 scale-98"
                                         class="absolute z-[100] top-full mt-1 start-0 w-full min-w-[200px] bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-2xl shadow-2xl p-1 max-h-56 overflow-y-auto scrollbar-thin ring-1 ring-black/5 dark:ring-white/10 space-y-0.5">
                                        <template x-for="opt in allPeriodOptions" :key="opt.months">
                                            <div @click="select(opt)"
                                                 class="px-2.5 py-1.5 text-xs rounded-xl transition-colors flex items-center justify-between gap-1.5 select-none"
                                                 :class="isMonthTakenElsewhere(opt.months, row.id)
                                                                 ? 'opacity-40 cursor-not-allowed bg-gray-50/50 dark:bg-gray-800/40 text-gray-400'
                                                                 : (row.months === opt.months
                                                                     ? 'bg-indigo-50/70 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-300 font-bold'
                                                                     : 'text-gray-700 dark:text-gray-200 hover:bg-indigo-50 dark:hover:bg-indigo-900/30 hover:text-indigo-600 dark:hover:text-indigo-300 cursor-pointer')">
                                                <div class="flex items-center gap-1.5 truncate">
                                                    <span x-text="opt.label" class="truncate"></span>
                                                    <span x-show="isMonthTakenElsewhere(opt.months, row.id)"
                                                          class="text-[10px] text-gray-400 font-normal">(انتخاب شده)</span>
                                                </div>
                                                <div class="flex items-center gap-1 shrink-0">
                                                                <x-ui.badge variant="indigo" class="px-1.5! py-0! text-[9px]!" x-show="opt.badge === 'پیشنهادی' && !isMonthTakenElsewhere(opt.months, row.id)"><span x-text="opt.badge"></span></x-ui.badge>
                                                    <x-ui.badge variant="gray" class="px-1.5! py-0! text-[9px]!" x-show="opt.badge && opt.badge !== 'پیشنهادی' && !isMonthTakenElsewhere(opt.months, row.id)"><span x-text="opt.badge"></span></x-ui.badge>
                                                    <svg x-show="row.months === opt.months"
                                                         class="w-3 h-3 text-indigo-600 dark:text-indigo-400 shrink-0"
                                                         fill="none" viewBox="0 0 24 24"
                                                         stroke="currentColor" stroke-width="2.5">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M5 13l4 4L19 7"/>
                                                    </svg>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                            </div>

                            {{-- 2. Price --}}
                            <div>
                                <div class="flex flex-wrap items-center justify-between gap-x-2 mb-2">
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ __('resellerhub::messages.packages.form.period_pricing_label') }}</span>
                                    <button type="button" x-show="row.months !== 1 && periodRows.some(r => Number(r.months) === 1) && getPeriodPrice(1) > 0" @click="setPeriodPrice(row.months, getPeriodPrice(1) * row.months)"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 cursor-pointer">
                                        <svg class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                        <span>محاسبه خودکار</span>
                                    </button>
                                </div>
                                <x-ui.price-input :show-words="false" currency="{{ $currencyLabel }}" placeholder="۰"
                                   x-init="raw = Number(getPeriodPrice(row.months) || 0) ? String(getPeriodPrice(row.months)) : ''; $watch('raw', v => { if (Number(v || 0) !== Number(getPeriodPrice(row.months) || 0)) setPeriodPrice(row.months, v); }); $watch(() => Number(getPeriodPrice(row.months) || 0), v => { if (Number(raw || 0) !== v) raw = v ? String(v) : ''; })" />
                                {{-- keeps its line from md so boxes in a row stay the same height --}}
                                <p class="mt-1.5 text-[11px] text-gray-500 dark:text-gray-400 text-end"
                                   :class="row.months > 1 && getPeriodPrice(row.months) > 0 ? '' : 'invisible max-md:hidden'">
                                    {{ __('resellerhub::messages.packages.form.monthly_equiv_label') }}
                                    <x-ui.money class="font-bold text-gray-700 dark:text-gray-300" expr="Math.round(getPeriodPrice(row.months) / row.months)" :currency="$currencyLabel" />
                                </p>
                            </div>

                            {{-- 3. Discount of this period --}}
                            <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60">
                                <div class="flex items-center gap-1.5">
                                    <x-ui.checkbox size="sm" x-model="getPeriodDiscount(row.months).has_custom"
                                                   label="{{ __('resellerhub::messages.packages.form.custom_period_discount_toggle') }}" />
                                    <x-ui.info-tip x-show="!getPeriodDiscount(row.months).has_custom && hasGlobalDiscount()" class="[&_[role=tooltip]]:max-w-44"
                                                   :title="__('resellerhub::messages.packages.form.custom_period_discount_toggle')" :text="__('resellerhub::messages.packages.form.follow_global_discount')"/>
                                </div>

                                <div x-show="getPeriodDiscount(row.months).has_custom" x-collapse x-cloak>
                                    <div class="pt-4 space-y-4">
                                        <div>
                                            <x-ui.field-label>{{ __('resellerhub::messages.packages.form.custom_discount_amount_label') }}</x-ui.field-label>
                                            <x-ui.price-input :show-words="true" currency="{{ $currencyLabel }}" placeholder="۰"
                                   x-init="raw = Number(getPeriodDiscount(row.months).discount_value || 0) ? String(getPeriodDiscount(row.months).discount_value) : ''; $watch('raw', v => { if (Number(v || 0) !== Number(getPeriodDiscount(row.months).discount_value || 0)) setPeriodDiscountValue(row.months, v); }); $watch(() => Number(getPeriodDiscount(row.months).discount_value || 0), v => { if (Number(raw || 0) !== v) raw = v ? String(v) : ''; })" />
                                            <template x-if="getPeriodDiscountError(row.months)">
                                        <p data-invalid class="text-[11px] font-bold text-red-600 dark:text-red-400 flex items-start gap-1 leading-snug mt-1.5">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                            <span x-text="getPeriodDiscountError(row.months)"></span>
                                        </p>
                                    </template>
                                            <template x-if="!getPeriodDiscountError(row.months) && calcPeriodDiscountPercent(row.months) > 0">
                                                <div class="mt-2 flex flex-wrap items-center justify-between gap-1.5 text-[11px] text-gray-500 dark:text-gray-400">
                                                    <span>پرداختی: <x-ui.money class="font-bold text-emerald-700 dark:text-emerald-300" expr="calcDiscountedPeriodPrice(row.months)" :currency="$currencyLabel" /></span>
                                                    <x-ui.badge variant="emerald" class="text-[10px]! whitespace-nowrap"><span x-text="faNum(calcPeriodDiscountPercent(row.months)) + '٪ تخفیف'"></span></x-ui.badge>
                                                </div>
                                            </template>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2">
                                        <label class="block min-w-0">
                                            <span class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">{{ __('resellerhub::messages.packages.form.start_origin_date') }}</span>
                                            <input type="text" data-jdp
                                                   @focus="if(window.jalaliDatepicker) window.jalaliDatepicker.startWatch({selector: '[data-jdp]'});"
                                                   x-model="getPeriodDiscount(row.months).discount_starts_at"
                                                   placeholder="۱۴۰۵/۰۱/۰۱" dir="ltr" autocomplete="off"
                                                   class="w-full h-9 px-1.5 rounded-xl border border-gray-200 dark:border-gray-700 {{ $fieldClass }} text-xs font-bold text-center tabular-nums">
                                        </label>
                                        <label class="block min-w-0">
                                            <span class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">{{ __('resellerhub::messages.packages.form.end_dest_date') }}</span>
                                            <input type="text" data-jdp
                                                   @focus="if(window.jalaliDatepicker) window.jalaliDatepicker.startWatch({selector: '[data-jdp]'});"
                                                   x-model="getPeriodDiscount(row.months).discount_expires_at"
                                                   placeholder="۱۴۰۵/۰۲/۰۱" dir="ltr" autocomplete="off"
                                                   class="w-full h-9 px-1.5 rounded-xl border border-gray-200 dark:border-gray-700 {{ $fieldClass }} text-xs font-bold text-center tabular-nums">
                                        </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- Dashed add box --}}
                <template x-if="periodRows.length < 30">
                    <button type="button" @click="addPeriodRow()"
                            class="self-stretch min-h-28 md:min-h-[312px] p-4 rounded-2xl border border-dashed border-gray-300 dark:border-gray-600 hover:border-indigo-400 hover:bg-indigo-50/40 dark:hover:bg-indigo-950/20 text-indigo-600 dark:text-indigo-400 flex flex-col items-center justify-center gap-2 cursor-pointer transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                        <span class="text-xs font-bold">{{ __('resellerhub::messages.packages.form.add_new_period_dashed') }}</span>
                    </button>
                </template>
            </div>
        </x-ui.card>
    </template>

    {{-- One-time price --}}
    <template x-if="pricing.price_type === 'one_time'">
        <x-ui.card title="تعرفه خرید یک‌باره" body-class="p-4 sm:p-6 flex-1">
            <x-slot:actions>
                <x-ui.badge variant="indigo">{{ __('resellerhub::messages.packages.form.lifetime_badge') }}</x-ui.badge>
            </x-slot:actions>
            <div class="sm:max-w-md">
                <x-ui.price-input :show-words="false" currency="{{ $currencyLabel }}" placeholder="۰"
                                   x-init="raw = Number(pricing.one_time_price || 0) ? String(pricing.one_time_price) : ''; $watch('raw', v => { if (Number(v || 0) !== Number(pricing.one_time_price || 0)) setPricingField('one_time_price', v); }); $watch(() => Number(pricing.one_time_price || 0), v => { if (Number(raw || 0) !== v) raw = v ? String(v) : ''; })" />
                <template x-if="pricing.discount_value > 0 && pricing.one_time_price > 0 && !getGlobalDiscountError()">
                    <div class="mt-2 flex flex-wrap items-center gap-2 text-[11px] text-gray-500 dark:text-gray-400">
                        <span>{{ __('resellerhub::messages.packages.form.after_discount') }} <x-ui.money class="font-bold text-emerald-700 dark:text-emerald-300" expr="calcDiscountedPrice(pricing.one_time_price)" :currency="$currencyLabel" /></span>
                        <x-ui.badge variant="emerald" class="text-[10px]! whitespace-nowrap"><span x-text="faNum(calcOneTimeDiscountPercent()) + '٪ تخفیف'"></span></x-ui.badge>
                    </div>
                </template>
            </div>
        </x-ui.card>
    </template>
</div>

{{-- Setup fee + package discount --}}
<h3 class="pt-2 text-sm font-black text-gray-900 dark:text-white">{{ __('resellerhub::messages.packages.form.financial_settings_title') }}</h3>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-4 sm:gap-6">
    <x-ui.card :title="__('resellerhub::messages.packages.form.setup_fee_title')" icon-tone="amber" body-class="p-4 sm:p-6 flex-1">
        <x-slot:icon><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg></x-slot:icon>
        <x-slot:actions><x-ui.badge variant="gray" class="text-[10px]! whitespace-nowrap">{{ __('resellerhub::messages.packages.form.setup_fee_badge') }}</x-ui.badge></x-slot:actions>
        <x-ui.field-label>{{ __('resellerhub::messages.packages.form.setup_fee_title') }}</x-ui.field-label>
        <x-ui.price-input :show-words="false" currency="{{ $currencyLabel }}" placeholder="۰"
                                   x-init="raw = Number(pricing.setup_fee || 0) ? String(pricing.setup_fee) : ''; $watch('raw', v => { if (Number(v || 0) !== Number(pricing.setup_fee || 0)) setPricingField('setup_fee', v); }); $watch(() => Number(pricing.setup_fee || 0), v => { if (Number(raw || 0) !== v) raw = v ? String(v) : ''; })" />
    </x-ui.card>

    <x-ui.card :title="__('resellerhub::messages.packages.form.discount_title')" icon-tone="emerald" class="xl:col-span-2" body-class="p-4 sm:p-6 flex-1"
               tip-title="تاریخ اعتبار تخفیف" :tip="isset($package) ? 'در صورت تعیین تاریخ، پس از سپری شدن این موعد، تخفیف پکیج به صورت خودکار غیرفعال خواهد شد.' : 'در صورت تعیین تاریخ، تخفیف تنها تا پایان آن روز معتبر خواهد بود و پس از آن به صورت خودکار لغو می‌شود.'">
        <x-slot:icon><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg></x-slot:icon>
        <x-slot:actions>
            <div class="flex max-sm:flex-col max-sm:items-end sm:flex-wrap sm:items-center gap-1.5">
                <template x-if="pricing.discount_value > 0 && !getGlobalDiscountError() && (getPeriodPrice(1) > 0 || pricing.one_time_price > 0)">
                    <x-ui.badge variant="emerald" class="text-[10px]! whitespace-nowrap"><span x-text="pricing.price_type === 'one_time' ? (faNum(calcOneTimeDiscountPercent()) + '٪ تخفیف') : ('تا ' + faNum(calcDiscountPercent(getPeriodPrice(1), pricing.discount_value)) + '٪ تخفیف')"></span></x-ui.badge>
                </template>
                <x-ui.badge variant="gray" class="text-[10px]! whitespace-nowrap">{{ __('resellerhub::messages.packages.form.discount_badge') }}</x-ui.badge>
            </div>
        </x-slot:actions>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
            <div class="min-w-0 sm:max-md:col-span-2">
                <x-ui.field-label>{{ __('resellerhub::messages.packages.form.discount_amount_label') }}</x-ui.field-label>
                <x-ui.price-input :show-words="true" currency="{{ $currencyLabel }}" placeholder="۰"
                                   x-init="raw = Number(pricing.discount_value || 0) ? String(pricing.discount_value) : ''; $watch('raw', v => { if (Number(v || 0) !== Number(pricing.discount_value || 0)) setPricingField('discount_value', v); }); $watch(() => Number(pricing.discount_value || 0), v => { if (Number(raw || 0) !== v) raw = v ? String(v) : ''; })" />
                <template x-if="getGlobalDiscountError()">
                                        <p data-invalid class="text-[11px] font-bold text-red-600 dark:text-red-400 flex items-start gap-1 leading-snug mt-1.5">
                                            <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                                            <span x-text="getGlobalDiscountError()"></span>
                                        </p>
                                    </template>
            </div>
            <div class="min-w-0">
                    <x-ui.field-label for="discount_starts_at">شروع تخفیف از تاریخ:</x-ui.field-label>
                    <div class="flex items-center h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition">
                        <svg class="w-4 h-4 ms-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <input type="text" id="discount_starts_at" name="discount_starts_at" data-jdp data-jdp-only-date
                               x-model="pricing.discount_starts_at" placeholder="مثال: ۱۴۰۵/۰۲/۱۵" autocomplete="off"
                               class="w-full min-w-0 h-full px-2.5 border-0 bg-transparent text-xs font-bold text-right text-gray-900 dark:text-gray-100 placeholder:text-[11px] placeholder:font-normal placeholder:text-gray-400 focus:ring-0 outline-none">
                        <button type="button" x-show="pricing.discount_starts_at" @click="pricing.discount_starts_at = ''" aria-label="پاک کردن تاریخ" title="پاک کردن تاریخ"
                                class="px-3 h-full text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer shrink-0"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                </div>
            <div class="min-w-0">
                    <x-ui.field-label for="discount_expires_at">اعتبار تخفیف تا تاریخ:</x-ui.field-label>
                    <div class="flex items-center h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 focus-within:border-indigo-500 focus-within:ring-2 focus-within:ring-indigo-500/20 transition">
                        <svg class="w-4 h-4 ms-3.5 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <input type="text" id="discount_expires_at" name="discount_expires_at" data-jdp data-jdp-only-date
                               x-model="pricing.discount_expires_at" placeholder="مثال: ۱۴۰۵/۰۲/۱۵" autocomplete="off"
                               class="w-full min-w-0 h-full px-2.5 border-0 bg-transparent text-xs font-bold text-right text-gray-900 dark:text-gray-100 placeholder:text-[11px] placeholder:font-normal placeholder:text-gray-400 focus:ring-0 outline-none">
                        <button type="button" x-show="pricing.discount_expires_at" @click="pricing.discount_expires_at = ''" aria-label="پاک کردن تاریخ" title="پاک کردن تاریخ"
                                class="px-3 h-full text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer shrink-0"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>
                </div>
        </div>
    </x-ui.card>
</div>
