<div role="tabpanel" id="tabpanel-finance" aria-labelledby="tab-finance" x-show="activeTab === 'finance'" x-cloak class="space-y-6">
    <x-resellerhub::card>
        <div class="p-6 md:p-8 border-b border-gray-100 dark:border-gray-700/60">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-3">
                <span
                    class="flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                        </span>
                شماره‌گذاری فاکتور
            </h2>
        </div>
        <div class="p-6 md:p-8">
            <div class="flex flex-col md:flex-row gap-6 lg:gap-8 items-start">
                {{-- فیلدها: هر کدام در یک ردیف --}}
                <div class="w-full md:w-[60%] grid grid-cols-1 md:grid-cols-2 gap-4 items-end">
                    <div>
                        <div class="flex flex-wrap items-end justify-between gap-2 mb-2">
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                پیشوند (Prefix)
                            </label>
                            <x-ui.segmented-button model="invoicePrefix" size="xs" class="font-mono"
                                                   :options="['INV-' => 'INV-', 'FAC-' => 'FAC-']"
                                                   x-on:change="updateInvoicePreview()"/>
                        </div>
                        <x-resellerhub::input class="dir-ltr text-left " type="text" name="invoice_prefix"
                                              x-model="invoicePrefix"
                                              @input="updateInvoicePreview()"
                                              value="{{ $settings['invoice_prefix'] ?? 'INV-' }}"

                                              placeholder="INV-"/>
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">
                            میانی (مثلاً سال)
                        </label>
                        <input type="text" name="invoice_middle_prefix" x-model="invoiceMiddle"
                               @input="updateInvoicePreview()"
                               value="{{ $settings['invoice_middle_prefix'] ?? (string)reseller_jalali_year() }}"
                               class="w-full rounded-xl border border-gray-200 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700 px-4 py-2.5 text-xs sm:text-sm font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all shadow-2xs dark:text-white dark:placeholder-gray-500 dir-ltr text-left "
                               placeholder="{{ (string)reseller_jalali_year() }}">
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">
                            شماره تماس پشتیبانی نماینده
                        </label>
                        <x-resellerhub::input class="dir-ltr text-left " type="text" name="invoice_suffix"
                                              x-model="invoiceSuffix"
                                              @input="updateInvoicePreview()"
                                              value="{{ $settings['invoice_suffix'] ?? '' }}"

                                              placeholder="-CRM"/>
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">
                            طول شماره
                        </label>
                        <x-resellerhub::input class="dir-ltr text-left" type="number" name="invoice_padding"
                                              x-model.number="invoicePadding"
                                              @input="updateInvoicePreview()" min="1" max="10"
                                              value="{{ $settings['invoice_padding'] ?? 4 }}"
                        />
                    </div>
                    <div
                        class="flex items-center justify-between gap-4 p-4 rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-gray-50 dark:bg-gray-800/50 hover:border-indigo-200 dark:hover:border-indigo-500/30 transition-all">
                        <div class="flex-1 min-w-0 flex items-center gap-1.5">
                            <label for="invoice_auto" class="text-sm font-black text-gray-800 dark:text-gray-200 cursor-pointer">شماره‌گذاری اتوماتیک فاکتور</label>
                            <x-ui.info-tip title="شماره‌گذاری اتوماتیک فاکتور" text="در صورت فعال بودن، در صفحه ایجاد فاکتور، سیستم به صورت خودکار فرمت را تکمیل و قفل می‌کند."/>
                        </div>
                        <input type="hidden" name="invoice_auto" value="0">
                        <x-ui.toggle id="invoice_auto" name="invoice_auto" value="1" x-model="invoiceAuto" />
                    </div>
                </div>

                {{-- پیش‌نمایش کاغذی فاکتور؛ تمرکز بصری روی شماره --}}
                <div class="mx-auto ">
                    <span class="block text-center text-[10px] font-bold text-indigo-400 dark:text-indigo-500 mb-3">پیش‌نمایش شماره فاکتور</span>
                    <div class="aspect-[1/1.414] rounded-lg bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 shadow-md shadow-gray-200/60 dark:shadow-none p-4 flex flex-col gap-3 overflow-hidden">
                        <div class="flex items-center justify-between">
                            <span class="text-[10px] font-black text-gray-300 dark:text-gray-600">فاکتور</span>
                            <span class="w-6 h-6 rounded-md bg-gray-100 dark:bg-gray-800"></span>
                        </div>
                        <div class="-mx-4 px-3 py-5 bg-indigo-50/80 dark:bg-indigo-950/40 border-y border-indigo-100 dark:border-indigo-900/50 text-center">
                        <span class="block text-2xl xl:text-3xl font-black text-indigo-600 dark:text-indigo-300 tracking-wide dir-ltr break-all leading-tight"
                              x-text="invoicePreview"></span>
                        </div>
                        <div class="space-y-1.5">
                            <span class="block h-1.5 w-2/3 rounded-full bg-gray-100 dark:bg-gray-800"></span>
                            <span class="block h-1.5 w-1/2 rounded-full bg-gray-100 dark:bg-gray-800"></span>
                        </div>
                        <div class="flex-1 rounded-md border border-gray-100 dark:border-gray-800 divide-y divide-gray-100 dark:divide-gray-800 flex flex-col">
                            <span class="h-4 bg-gray-50 dark:bg-gray-800/60"></span>
                            <span class="flex-1"></span>
                            <span class="flex-1"></span>
                            <span class="flex-1"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="h-2 w-10 rounded-full bg-gray-100 dark:bg-gray-800"></span>
                            <span class="h-3 w-16 rounded bg-gray-200/70 dark:bg-gray-700"></span>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </x-resellerhub::card>

    <input type="hidden" name="tax_mode" value="invoice">
    {{-- مالی: مالیات، واحد پول و همگام‌سازی روش‌های پرداخت --}}
    <x-resellerhub::card class="bg-transparent! p-0 rounded-0! border-0 shadow-none! my-12">
        <div>
            <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-3">
                <span
                    class="flex items-center justify-center text-amber-600 dark:text-amber-400">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                مالی
            </h2>
        </div>
        <div class="space-y-6 mt-6">
            {{-- مالیات --}}
            <div>
                <div class="flex flex-wrap items-center md:items-end justify-between gap-2 mb-6">
                    <div class="flex items-center gap-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">درصد مالیات (٪)</label>
                        <x-ui.info-tip title="درصد مالیات" text="در صفحه ایجاد فاکتور، این مقدار را به‌صورت خودکار دریافت می‌کنید. همچنین امکان ویرایش (تایپ کردن) یا تغییر مقدار مالیات برای هر فاکتور را خواهید داشت."/>
                    </div>
                    <div x-data="{ seg: '' }" x-effect="seg = String(Number(defaultTaxRate))">
                        <x-ui.segmented-button model="seg" size="xs"
                                               :options="['0' => '۰٪ (معاف)', '9' => '۹٪', '10' => '۱۰٪ (پیش‌فرض قانونی)']"
                                               x-on:change="setTaxRate(Number($event.detail))"/>
                    </div>
                </div>
                <x-ui.slider name="default_tax_rate" model="defaultTaxRate" min="0" max="100" step="0.5"
                             input-step="0.01" editable suffix="٪" color="emerald" label="درصد مالیات"
                             :marks="['0' => '۰٪', '25' => '۲۵٪', '50' => '۵۰٪', '75' => '۷۵٪', '100' => '۱۰۰٪']"/>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- همگام‌سازی روش‌های پرداخت --}}
                <div
                    class="flex items-center justify-between gap-4 p-4 rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800 hover:border-emerald-200 dark:hover:border-emerald-500/30 transition-all">
                    <div class="flex-1 min-w-0 flex items-center gap-1.5">
                        <label for="reseller_use_global_payment_settings" class="text-xs md:text-sm font-black text-gray-800 dark:text-gray-200 cursor-pointer">فراخوانی روش‌های پرداخت از تنظیمات سیستم</label>
                        <x-ui.info-tip title="همگام‌سازی روش‌های پرداخت" text="با فعال‌سازی این گزینه، تمامی درگاه‌های آنلاین، حساب‌های بانکی، کارت به کارت و دستگاه‌های کارتخوان (POS) که در تنظیمات اصلی سیستم تعریف شده‌اند، به صورت خودکار در صفحه «ثبت پرداختی» فاکتورهای نمایندگی بارگذاری خواهند شد."/>
                    </div>
                    <input type="hidden" name="reseller_use_global_payment_settings" value="0">
                    <x-ui.toggle id="reseller_use_global_payment_settings" name="reseller_use_global_payment_settings"
                                 value="1" color="emerald" x-model="useGlobalPayment" />
                </div>

                {{-- واحد پول --}}
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4 p-4 rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800">
                    <div class="flex items-center gap-1.5">
                        <x-resellerhub::label class="mb-0!">انتخاب واحد</x-resellerhub::label>
                        <x-ui.info-tip title="واحد پول سیستم"
                                       text-expr="currency === 'rial' ? 'تمامی مبالغ در سیستم بر اساس ریال محاسبه خواهند شد.' : 'تمامی مبالغ در سیستم بر اساس تومان محاسبه خواهند شد.'"/>
                    </div>
                    <x-ui.segmented-button model="currency"
                                           :options="['toman' => 'تومان (Toman)', 'rial' => 'ریال (Rial)']"
                                           x-on:change="$dispatch('currency-changed', { currency: $event.detail })"/>
                    <input type="hidden" name="currency" x-model="currency">
                </div>
            </div>

        </div>
    </x-resellerhub::card>

    {{-- Rounding Settings Card --}}
    <x-resellerhub::card
        x-data="resellerRoundingPreview('{{ $settings['reseller_rounding_mode'] ?? 'none' }}', {{ $settings['reseller_rounding_factor'] ?? (($settings['currency'] ?? 'toman') === 'rial' ? 10000 : 1000) }}, '{{ $settings['currency'] ?? 'toman' }}')"
        @currency-changed.window="onCurrencyChanged($event.detail.currency)"
        class="bg-transparent! p-0 rounded-0! border-0 shadow-none! my-12">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <span class="flex items-center justify-center text-purple-600 dark:text-purple-400">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16l-4-4m0 0l4-4m-4 4h18M17 8l4 4m0 0l-4 4m4-4H3"/>
                        </svg>
                    </span>
                    تنظیمات رند کردن مبالغ
                </h2>
            </div>
            <x-ui.badge variant="purple" size="md" dot class="self-start sm:self-auto">
                <span class="hidden md:inline">مبنای مالی جاری:</span>
                <span class="font-extrabold" x-text="currencyLabel"></span>
            </x-ui.badge>
        </div>

        <div class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6 items-stretch">
            {{-- Controls Column --}}
            <div class="space-y-6 flex flex-col justify-between">
                <div class="flex items-center justify-between gap-4 p-4 rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800">
                    <x-resellerhub::label class="mb-0!">نوع رندسازی</x-resellerhub::label>
                    <x-ui.segmented-button model="mode" class="max-sm:hidden!"
                                           :options="['none' => 'بدون رندسازی', 'nearest' => 'به نزدیک‌ترین', 'up' => 'رو به بالا', 'down' => 'رو به پایین']"
                                           x-on:change="updatePreview()"/>
                    {{-- موبایل: دراپ‌داون کوچک --}}
                    <div class="sm:hidden w-40 [&_.truncate]:text-[11px]!" x-init="$watch('mode', () => updatePreview())">
                        <x-ui.select x-model="mode" size="sm" :searchable="false" :clearable="false" value="none"
                                     :options="['none' => 'بدون رندسازی', 'nearest' => 'به نزدیک‌ترین', 'up' => 'رو به بالا', 'down' => 'رو به پایین']"/>
                    </div>
                    <input type="hidden" name="reseller_rounding_mode" x-model="mode">
                </div>

                <div :class="mode === 'none' ? 'opacity-40 pointer-events-none transition-opacity' : 'transition-opacity'">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <x-resellerhub::label for="reseller_rounding_factor_input" class="mb-0!">
                            ضریب گرد کردن (<span x-text="currencyLabel"></span>)
                        </x-resellerhub::label>
                        <div x-data="{ seg: '' }" x-effect="seg = String(factor)">
                            <x-ui.segmented-button model="seg" size="xs" x-show="currency !== 'rial'"
                                                   :options="['500' => '۵۰۰', '1000' => '۱,۰۰۰', '5000' => '۵,۰۰۰', '10000' => '۱۰,۰۰۰', '50000' => '۵۰,۰۰۰']"
                                                   x-on:change="setFactor($event.detail)"/>
                            <x-ui.segmented-button model="seg" size="xs" x-show="currency === 'rial'"
                                                   :options="['5000' => '۵,۰۰۰', '10000' => '۱۰,۰۰۰', '50000' => '۵۰,۰۰۰', '100000' => '۱۰۰,۰۰۰', '500000' => '۵۰۰,۰۰۰']"
                                                   x-on:change="setFactor($event.detail)"/>
                        </div>
                    </div>
                    <div class="flex items-stretch rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 focus-within:border-indigo-500 focus-within:ring-4 focus-within:ring-indigo-500/10 dark:focus-within:border-indigo-500 dark:focus-within:ring-indigo-500/20 transition-all overflow-hidden shadow-2xs">
                        <input type="text" inputmode="numeric" id="reseller_rounding_factor_input"
                               x-model="factorFormatted" @input="onFactorInput($event)"
                               :placeholder="placeholderFactor"
                               class="flex-1 min-w-0 bg-transparent focus:bg-transparent dark:bg-transparent dark:focus:bg-transparent border-0 px-4 py-3 text-sm font-bold text-gray-900 dark:text-gray-100 placeholder-gray-400 focus:ring-0 focus:outline-hidden text-left dir-ltr"
                               dir="ltr">
                        <input type="hidden" name="reseller_rounding_factor" :value="factor">
                        <span class="inline-flex items-center px-4 bg-gray-100 dark:bg-gray-800/80 border-s border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-600 dark:text-gray-300 select-none shrink-0"
                              x-text="currencyLabel"></span>
                    </div>
                </div>
            </div>

            {{-- Preview Column --}}
            <div class="flex flex-col">
                <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">
                 پیش‌نمایش زنده اثر رندسازی
                </label>
                <div class="mt-2 flex-1 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700/60 p-5 flex flex-col justify-between space-y-4 text-sm">

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs text-gray-500 dark:text-gray-400">مبلغ نمونه فاکتور:</span>
                            <span class="font-bold text-gray-800 dark:text-gray-200 dir-ltr text-sm"
                                  x-text="formatMoney(sampleAmount)"></span>
                        </div>

                        <div class="flex items-center justify-between pt-3 border-t border-gray-200/60 dark:border-gray-700/60">
                            <div class="flex flex-col">
                                <span class="text-xs mb-1 text-gray-500 dark:text-gray-400">مبلغ نهایی رند شده:</span>
                                <span class="text-[10px] text-gray-400" x-text="modeDescription"></span>
                            </div>
                            <span class="font-extrabold text-base dir-ltr" :class="colorClass"
                                  x-text="formatMoney(result)"></span>
                        </div>

                        <div class="flex items-center justify-between text-xs pt-3 border-t border-gray-200/40 dark:border-gray-700/40">
                            <span class="text-gray-500 dark:text-gray-400">تفاوت اثر مالی:</span>
                            <span class="font-bold dir-ltr text-xs"
                                  :class="diff > 0 ? 'text-emerald-600 dark:text-emerald-400' : (diff < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-400')"
                                  x-text="formattedDiff"></span>
                        </div>
                    </div>

                    {{-- Explanatory Footer note in preview --}}
                    <div class="p-3 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/50 text-[11px] leading-relaxed">
                        <template x-if="mode === 'none'">
                            <span class="text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                     stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                </svg>
                                <span>رندسازی غیرفعال است؛ مبالغ دقیقاً مطابق محاسبات اقلام و مالیات صادر می‌شوند.</span>
                            </span>
                        </template>
                        <template x-if="mode !== 'none' && diff === 0">
                            <span class="text-gray-500 dark:text-gray-400">مبلغ نمونه فاکتور دقیقاً مضربی از ضریب انتخابی است و نیازی به کسر یا افزایش ندارد.</span>
                        </template>
                        <template x-if="mode !== 'none' && diff > 0">
                            <span class="text-emerald-700 dark:text-emerald-400 font-medium">
                                مبلغ فاکتور <strong x-text="formatNumber(Math.abs(diff)) + ' ' + currencyLabel"></strong> به نفع نماینده افزایش می‌یابد.
                            </span>
                        </template>
                        <template x-if="mode !== 'none' && diff < 0">
                            <span class="text-rose-700 dark:text-rose-400 font-medium">
                                مبلغ فاکتور <strong x-text="formatNumber(Math.abs(diff)) + ' ' + currencyLabel"></strong> به عنوان تخفیف رندسازی به نفع مشتری کسر می‌گردد.
                            </span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </x-resellerhub::card>

    <x-resellerhub::card>
        <div class="flex items-center justify-between p-6 md:p-8 border-b border-gray-100 dark:border-gray-700/60">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <span
                    class="flex items-center justify-center text-gray-500 dark:text-gray-400">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </span>
                شرایط، قوانین و یادداشت پایین فاکتور
            </h2>
            <a href="{{ route('reseller.pricings.index') }}"
               class="max-sm:hidden inline-flex items-center justify-center gap-2 h-10 px-4 sm:px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors shadow-xs shrink-0 whitespace-nowrap">
                <span>ورود به مدیریت تعرفه ماژول‌ها</span>
                <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor"
                     viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
            </a>
        </div>
        <div class="p-6 md:p-8 space-y-6">
            <div>
                <div class="flex items-center gap-1.5 mb-2 ms-1">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                        متن شرایط، قوانین و یادداشت فاکتور
                        (اختیاری)
                    </label>
                    <x-ui.info-tip title="شرایط و یادداشت فاکتور" text="این متن به عنوان پاورقی و شرایط فاکتور در تمام نسخه‌ها نمایش داده می‌شود."/>
                </div>
                <x-resellerhub::textarea class="resize-y" id="invoice_terms" name="invoice_terms" rows="5"
                                         maxlength="2000"
                                         x-model="invoiceTerms"
                                         placeholder="مثال: کلیه خدمات و دسترسی‌های سامانه پس از تسویه فاکتور فعال می‌گردند. از حسن انتخاب و اعتماد شما سپاسگزاریم.">{{ $settings['invoice_terms'] ?? ($settings['invoice_footer_note'] ?? '') }}</x-resellerhub::textarea>
                <div class="flex flex-wrap items-center gap-2 mt-3">
                    <span class="text-xs text-gray-400">عبارات پیشنهادی:</span>
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                @click="insertTermsPreset('کلیه خدمات و دسترسی‌ها پس از تسویه فاکتور فعال می‌گردند.')"
                                class="grow px-2.5 py-1 rounded-lg text-xs font-medium border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            + تسویه فاکتور
                        </button>
                        <button type="button"
                                @click="insertTermsPreset('مهلت پرداخت این فاکتور حداکثر ۷ روز کاری می‌باشد.')"
                                class="grow px-2.5 py-1 rounded-lg text-xs font-medium border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            + مهلت پرداخت ۷ روز
                        </button>
                        <button type="button" @click="insertTermsPreset('از حسن انتخاب و اعتماد شما سپاسگزاریم.')"
                                class="grow px-2.5 py-1 rounded-lg text-xs font-medium border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
                            + تشکر از اعتماد
                        </button>
                    </div>

                </div>
                {{-- موبایل: دکمه در پایین کارت --}}
                <a href="{{ route('reseller.pricings.index') }}"
                   class="sm:hidden flex w-full mt-4 items-center justify-center gap-2 h-10 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition-colors shadow-xs shrink-0 whitespace-nowrap">
                    <span>ورود به مدیریت تعرفه ماژول‌ها</span>
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor"
                         viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </a>
            </div>
        </div>
    </x-resellerhub::card>

    <x-resellerhub::card>
        <div
            class="p-4 sm:p-6 md:p-8 border-b border-gray-100 dark:border-gray-700/60">
            <div class="flex items-center gap-3">
                <span
                    class="flex items-center justify-center text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                </svg>
                            </span>
                <div>
                    <h2 class="text-lg font-black text-gray-900 dark:text-white">
                        تنظیمات چاپ و خروجی فاکتور
                    </h2>
                </div>
            </div>
        </div>

        <div class="p-6 md:p-8 space-y-6">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 max-w-2xl">
                <div>
                    <div class="flex items-center gap-1.5 mb-2 ms-1">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                            حالت چاپ پیش‌فرض
                        </label>
                        <x-ui.info-tip title="حالت چاپ پیش‌فرض" text="فاکتور هنگام کلیک روی دکمه پرینت در این قالب باز خواهد شد."/>
                    </div>
                    <div class="[&_.truncate]:text-[11px]!">
                    <x-ui.select id="reseller_print_mode" name="reseller_print_mode" :searchable="false" :clearable="false"
                                 :value="$settings['reseller_print_mode'] ?? 'standard'"
                                 :options="['standard' => 'استاندارد (قالب مدرن شرکتی)', 'official' => 'رسمی (قالب استاندارد امور مالیاتی)']" />
                    </div>
                </div>

                <div>
                    <div class="flex items-center gap-1.5 mb-2 ms-1">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                            جهت چاپ فاکتور رسمی
                        </label>
                        <x-ui.info-tip title="جهت چاپ فاکتور رسمی" text="جهت صفحه در هنگام چاپ یا ذخیره PDF قالب رسمی اعمال می‌گردد."/>
                    </div>
                    <div class="[&_.truncate]:text-[11px]!">
                    <x-ui.select id="reseller_official_invoice_orientation" name="reseller_official_invoice_orientation"
                                 :searchable="false" :clearable="false"
                                 :value="$settings['reseller_official_invoice_orientation'] ?? 'portrait'"
                                 :options="['portrait' => 'عمودی (Portrait - A4)', 'landscape' => 'افقی (Landscape - عریض دارایی)']" />
                    </div>
                </div>
            </div>

            {{-- Official Tax Identity Box --}}
            <div class="mt-8 pt-6 border-t border-gray-100 dark:border-gray-700/60">
                <h3 class="text-sm font-black text-gray-800 dark:text-gray-200 flex items-center gap-2 mb-5">
                    <svg class="w-4 h-4 text-purple-500" fill="none" viewBox="0 0 24 24"
                         stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                    </svg>
                    <span>اطلاعات هویتی و مالیاتی فروشنده (نماینده) در فاکتور رسمی</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">
                            شماره اقتصادی فروشنده
                        </label>
                        <x-resellerhub::input class="dir-ltr text-center" type="text"
                                              name="reseller_economic_number"
                                              value="{{ $settings['reseller_economic_number'] ?? '' }}"
                                              placeholder="مثال: ۴۱۱۴۵۷۸۹۳۲۱"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">
                            شناسه ملی / کد ملی
                        </label>

                        <x-resellerhub::input class="dir-ltr text-center" type="text"
                                              name="reseller_national_id"
                                              value="{{ $settings['reseller_national_id'] ?? '' }}"
                                              placeholder="مثال: ۱۰۱۰۳۴۵۶۷۸۹"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">
                            شماره ثبت
                        </label>
                        <x-resellerhub::input class="dir-ltr text-center" type="text"
                                              name="reseller_registration_number"
                                              value="{{ $settings['reseller_registration_number'] ?? '' }}"
                                              placeholder="مثال: ۳۹۴۸۲۵"
                        />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">کد پستی ۱۰ رقمی</label>
                        <x-resellerhub::input class="dir-ltr text-center" type="text"
                                              name="reseller_postal_code"
                                              value="{{ $settings['reseller_postal_code'] ?? '' }}"
                                              placeholder="مثال: ۱۹۹۸۸۷۶۵۴۳"
                        />
                    </div>
                    <div class="md:col-span-2">
                        <label class="mb-2 block text-xs font-bold text-gray-700 dark:text-gray-300">
                            نشانی کامل پستی فروشنده
                        </label>
                        <x-resellerhub::input type="text" name="reseller_address"
                                              value="{{ $settings['reseller_address'] ?? '' }}"
                                              placeholder="تهران، خیابان ولیعصر، برج سپهر، طبقه ۴"
                        />
                    </div>
                </div>
            </div>

            {{-- Stamp Upload Section --}}
            <div class="mt-8 pt-6 border-t border-gray-100 dark:border-gray-700/60">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <label
                        class="text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-200 ms-1 flex items-center gap-2">
                        <svg class="w-4 h-4 text-amber-500" fill="none" viewBox="0 0 24 24"
                             stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                        </svg>
                        <span>بارگذاری تصویر مهر و امضای نماینده</span>
                    </label>
                    <x-ui.info-tip class="me-auto" title="تصویر مهر و امضا" text="حداکثر ۲ مگابایت • با بک‌گراند ترنسپرنت جهت نمایش تمیز در نسخه‌های چاپی"/>
                    <x-ui.badge variant="amber" class="whitespace-normal!">PNG با پس‌زمینه شفاف (Transparent) پیشنهاد می‌شود</x-ui.badge>
                </div>

                <input type="file"
                       x-ref="sealInput"
                       name="brand_seal_signature"
                       accept="image/*"
                       class="hidden"
                       @change="handleFileSelect($event, 'seal')">
                <input type="hidden" name="remove_brand_seal_signature" :value="removeSealFlag ? 1 : 0">

                <div class="flex items-center gap-3">
                    <div class="relative flex-1"
                         @dragover.prevent="isDraggingSeal = true"
                         @dragleave.prevent="isDraggingSeal = false"
                         @drop.prevent="handleDrop($event, 'seal')">
                        <label @click="$refs.sealInput.click()"
                               :class="isDraggingSeal ? 'border-amber-500 bg-amber-50/80 dark:bg-amber-950/50 ring-2 ring-amber-500/20' : 'border-gray-300 dark:border-gray-600 hover:border-amber-500 dark:hover:border-amber-500 bg-gray-50 dark:bg-gray-900/50'"
                               class="flex items-center justify-center w-full px-4 py-2.5 border-2 border-dashed rounded-xl cursor-pointer transition-colors text-xs sm:text-sm text-gray-500 dark:text-gray-400 select-none">
                            <svg class="w-5 h-5 me-2 text-gray-400 dark:text-gray-500 shrink-0" fill="none"
                                 viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                            <span class="truncate text-xs"
                                  x-text="sealFileName ? (sealFileName + ' (' + sealFileSize + ')') : 'انتخاب یا رها کردن تصویر مهر و امضا...'"></span>
                        </label>
                    </div>

                    <div class="relative group shrink-0">
                        <div
                            class="w-14 h-14 rounded-xl border border-gray-200 dark:border-gray-700 p-1 bg-white dark:bg-gray-800 flex items-center justify-center overflow-hidden shadow-2xs"
                            style="background-image: radial-gradient(rgba(100, 116, 139, 0.15) 1px, transparent 1px); background-size: 6px 6px;">
                            <template x-if="sealPreview">
                                <img :src="sealPreview" alt="پیش‌نمایش مهر"
                                     class="max-w-full max-h-full object-contain mix-blend-multiply">
                            </template>
                            <template x-if="!sealPreview">
                                <svg class="w-6 h-6 text-gray-300 dark:text-gray-600" fill="none"
                                     stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                </svg>
                            </template>
                        </div>
                        <template x-if="sealPreview">
                            <button type="button"
                                    @click.stop="removeFile('seal')"
                                    title="حذف مهر"
                                    class="absolute -top-1.5 -end-1.5 w-5 h-5 rounded-full bg-rose-500 hover:bg-rose-600 text-white flex items-center justify-center shadow-xs cursor-pointer transition-transform hover:scale-110">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                          d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex items-center justify-between mt-1.5 px-1">
                    <template x-if="sealPreview">
                        <button type="button" @click="removeFile('seal')"
                                class="text-[11px] text-rose-500 hover:text-rose-600 font-medium hover:underline cursor-pointer">
                            حذف تصویر مهر
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </x-resellerhub::card>

    {{-- 8. Stamp & Signature Display Size Settings (Identical to Services Module) --}}
    <x-resellerhub::card class="bg-transparent! p-0 rounded-0! border-0 shadow-none! mt-12">
        <div
            class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="flex items-center gap-2">
                            <span
                                class="flex items-center justify-center text-amber-600 dark:text-amber-400 shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </span>
                <div>
                    <h2 class="text-lg font-black text-gray-900 dark:text-white">                        اندازه مهر و امضا در فاکتور</h2>
                </div>
            </div>

                <template x-if="sealPreview">
                    <x-ui.badge variant="emerald" size="md" dot>تصویر مهر و امضا بارگذاری شده است</x-ui.badge>
                </template>
        </div>

        <div class="pt-6"
             x-data="stampSizePreview('{{ $settings['reseller_stamp_standard_width'] ?? '' }}', '{{ $settings['reseller_stamp_standard_height'] ?? '' }}', '{{ $settings['reseller_stamp_official_width'] ?? '' }}', '{{ $settings['reseller_stamp_official_height'] ?? '' }}')">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <div
                    class="rounded-2xl border border-gray-200 dark:border-gray-700/80 bg-white dark:bg-gray-800 p-5 md:p-6 flex flex-col justify-between space-y-6">
                    <div>
                        <div
                            class="flex items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-200/80 dark:border-gray-700/60">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="w-8 h-8 rounded-lg bg-blue-100 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center font-bold text-xs">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                         stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                            </span>
                                <div>
                                    <h3 class="font-black text-sm text-gray-900 dark:text-white">پرینت
                                        استاندارد فاکتور</h3>
                                </div>
                            </div>
                            <x-ui.badge variant="sky">استاندارد</x-ui.badge>
                        </div>

                        <div class="flex justify-end mb-3" x-data="{ seg: '' }" x-effect="seg = ((stdWidth || '') + 'x' + (stdHeight || ''))"
                             x-init="$watch('seg', v => { if (v && v !== ((stdWidth || '') + 'x' + (stdHeight || ''))) { v === 'x' ? resetStandard() : setStandard(...v.split('x').map(Number)) } })">
                            <x-ui.segmented-button model="seg" size="xs" class="max-sm:hidden!" :options="['100x40' => 'کوچک (100×40)', '130x45' => 'استاندارد (130×45)', '170x65' => 'بزرگ (170×65)', 'x' => 'بازنشانی']"/>
                            {{-- موبایل: دراپ‌داون کوچک --}}
                            <div class="sm:hidden w-44 [&_.truncate]:text-[11px]!">
                                <x-ui.select x-model="seg" size="sm" :searchable="false" :clearable="false" value="x" :options="['100x40' => 'کوچک (100×40)', '130x45' => 'استاندارد (130×45)', '170x65' => 'بزرگ (170×65)', 'x' => 'بازنشانی']"/>
                            </div>
                        </div>
                        {{-- Width & Height Inputs --}}
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <div class="flex items-center gap-1.5 mb-2 ms-1">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                        عرض تصویر (پیکسل)
                                    </label>


                                    <x-ui.info-tip title="عرض تصویر" text="پیش‌فرض: ۱۳۰ پیکسل"/>
                                </div>
                                <div class="relative">
                                    <x-resellerhub::input class="dir-ltr text-center font-bold"
                                                          type="number" min="20" max="800" step="1"
                                                          id="reseller_stamp_standard_width"
                                                          name="reseller_stamp_standard_width"
                                                          x-model="stdWidth"
                                                          placeholder="خودکار (۱۳۰)"
                                    />
                                    <span
                                        class="absolute right-3 top-3.5 text-xs font-bold text-gray-400 pointer-events-none">px</span>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center gap-1.5 mb-2 ms-1">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                        ارتفاع تصویر (پیکسل)
                                    </label>
                                    <x-ui.info-tip title="ارتفاع تصویر" text="پیش‌فرض: ۴۵ پیکسل"/>
                                </div>
                                <div class="relative">
                                    <x-resellerhub::input class="dir-ltr text-center font-bold"
                                                          type="number" min="20" max="600" step="1"
                                                          id="reseller_stamp_standard_height"
                                                          name="reseller_stamp_standard_height"
                                                          x-model="stdHeight"
                                                          placeholder="خودکار (۴۵)"
                                    />
                                    <span
                                        class="absolute right-3 top-3.5 text-xs font-bold text-gray-400 pointer-events-none">px</span>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div>
                        <div
                            class="flex items-center justify-between text-xs font-bold text-gray-600 dark:text-gray-300 mb-2">
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-blue-500" fill="none" viewBox="0 0 24 24"
                                     stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            پیش‌نمایش زنده در قالب استاندارد
                                        </span>
                        </div>
                        <div
                            class="bg-white dark:bg-gray-800 rounded-xl border border-dashed border-gray-300 dark:border-gray-600 p-4 flex flex-col items-center justify-center min-h-[140px] shadow-inner">
                            <div class="text-center w-full max-w-[240px] mx-auto">
                                <p class="text-[10px] font-bold text-gray-500 dark:text-gray-400 mb-1">مهر و
                                    امضای شرکت:</p>
                                <div class="flex items-center justify-center py-1 transition-all"
                                     :style="'min-height: ' + (stdHeight ? stdHeight + 'px' : '45px')">
                                    <template x-if="sealPreview">
                                        <img :src="sealPreview"
                                             alt="پیش‌نمایش مهر و امضا"
                                             :style="stdImgStyle">
                                    </template>
                                    <template x-if="!sealPreview">
                                        <div
                                            class="flex flex-col items-center justify-center py-2 text-gray-300 dark:text-gray-600">
                                            <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="1.2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                            </svg>
                                            <span
                                                class="text-[10px] text-gray-400 mt-1">بدون تصویر مهر</span>
                                        </div>
                                    </template>
                                </div>
                                <p class="text-[10px] font-bold text-gray-700 dark:text-gray-300 pt-1.5 border-t border-dashed border-gray-300 dark:border-gray-600 mt-1 truncate">
                                    {{ $reseller->company_name ?? $reseller->brand_title ?? 'فروشنده / شرکت' }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div
                    class="rounded-2xl border border-gray-200 dark:border-gray-700/80 bg-white dark:bg-gray-800 p-5 md:p-6 flex flex-col justify-between space-y-6">
                    <div>
                        <div
                            class="flex items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-200/80 dark:border-gray-700/60">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="w-8 h-8 rounded-lg bg-purple-100 dark:bg-purple-500/20 text-purple-600 dark:text-purple-400 flex items-center justify-center font-bold text-xs">
                                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                                                </svg>
                                            </span>
                                <div>
                                    <h3 class="font-black text-sm text-gray-900 dark:text-white">پرینت رسمی
                                        فاکتور</h3>
                                </div>
                            </div>
                            <x-ui.badge variant="purple">رسمی</x-ui.badge>
                        </div>

                        <div class="flex justify-end mb-3" x-data="{ seg: '' }" x-effect="seg = ((offWidth || '') + 'x' + (offHeight || ''))"
                             x-init="$watch('seg', v => { if (v && v !== ((offWidth || '') + 'x' + (offHeight || ''))) { v === 'x' ? resetOfficial() : setOfficial(...v.split('x').map(Number)) } })">
                            <x-ui.segmented-button model="seg" size="xs" class="max-sm:hidden!" :options="['110x45' => 'کوچک (110×45)', '140x55' => 'رسمی (140×55)', '180x75' => 'بزرگ (180×75)', 'x' => 'بازنشانی']"/>
                            {{-- موبایل: دراپ‌داون کوچک --}}
                            <div class="sm:hidden w-44 [&_.truncate]:text-[11px]!">
                                <x-ui.select x-model="seg" size="sm" :searchable="false" :clearable="false" value="x" :options="['110x45' => 'کوچک (110×45)', '140x55' => 'رسمی (140×55)', '180x75' => 'بزرگ (180×75)', 'x' => 'بازنشانی']"/>
                            </div>
                        </div>
                        {{-- Width & Height Inputs --}}
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <div class="flex items-center gap-1.5 mb-2 ms-1">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                        عرض تصویر (پیکسل)
                                    </label>
                                    <x-ui.info-tip title="عرض تصویر" text="پیش‌فرض: ۱۴۰ پیکسل"/>
                                </div>
                                <div class="relative">
                                    <x-resellerhub::input class="dir-ltr text-center font-bold"
                                                          type="number" min="20" max="800" step="1"
                                                          id="reseller_stamp_official_width"
                                                          name="reseller_stamp_official_width"
                                                          x-model="offWidth"
                                                          placeholder="خودکار (۱۴۰)"
                                    />
                                    <span
                                        class="absolute right-3 top-3.5 text-xs font-bold text-gray-400 pointer-events-none">px</span>
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center gap-1.5 mb-2 ms-1">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                        ارتفاع تصویر (پیکسل)
                                    </label>
                                    <x-ui.info-tip title="ارتفاع تصویر" text="پیش‌فرض: ۵۵ پیکسل"/>
                                </div>
                                <div class="relative">
                                    <x-resellerhub::input class="dir-ltr text-center font-bold"
                                                          type="number" min="20" max="600" step="1"
                                                          id="reseller_stamp_official_height"
                                                          name="reseller_stamp_official_height"
                                                          x-model="offHeight"
                                                          placeholder="خودکار (۵۵)"
                                    />
                                    <span
                                        class="absolute right-3 top-3.5 text-xs font-bold text-gray-400 pointer-events-none">px</span>
                                </div>
                            </div>
                        </div>

                    </div>

                    <div>
                        <div
                            class="flex items-center justify-between text-xs font-bold text-gray-600 dark:text-gray-300 mb-2">
                            <span class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-purple-500" fill="none" viewBox="0 0 24 24"
                                     stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                            پیش‌نمایش زنده در قالب رسمی
                                        </span>
                        </div>
                        <div
                            class=" min-h-[140px] ">
                            <div class="grid grid-cols-2 gap-2 text-center text-[10px]">
                                <div
                                    class="flex flex-col justify-between items-center border border-gray-200 dark:border-gray-700 rounded-lg p-2 bg-gray-50/60 dark:bg-gray-900/30">
                                    <p class="font-bold text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700 pb-1 w-full">
                                        مهر و امضای فروشنده
                                    </p>
                                    <div
                                        class="flex-1 flex items-center justify-center py-1 w-full transition-all"
                                        :style="'min-height: ' + (offHeight ? offHeight + 'px' : '55px')">
                                        <template x-if="sealPreview">
                                            <img :src="sealPreview"
                                                 alt="پیش‌نمایش مهر و امضا"
                                                 :style="offImgStyle">
                                        </template>
                                        <template x-if="!sealPreview">
                                            <div
                                                class="flex flex-col items-center justify-center py-2 text-gray-300 dark:text-gray-600">
                                                <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="1.2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                </svg>
                                                <span
                                                    class="text-[9px] text-gray-400 mt-1">بدون تصویر مهر</span>
                                            </div>
                                        </template>
                                    </div>
                                    <p class="text-[9px] font-bold text-gray-500 dark:text-gray-400 pt-1 border-t border-dashed border-gray-300 dark:border-gray-700 w-full truncate">
                                        {{ $reseller->company_name ?? $reseller->brand_title ?? 'فروشنده' }}
                                    </p>
                                </div>
                                <div
                                    class="flex flex-col justify-between items-center border border-gray-200 dark:border-gray-700 rounded-lg p-2 bg-gray-50/60 dark:bg-gray-900/30">
                                    <p class="font-bold text-gray-700 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700 pb-1 w-full">
                                        مهر و امضای خریدار
                                    </p>
                                    <div
                                        class="flex-1 flex items-center justify-center py-1 w-full transition-all"
                                        :style="'min-height: ' + (offHeight ? offHeight + 'px' : '55px')">
                                        <span class="text-[9px] text-gray-300 dark:text-gray-600 italic">محل امضای خریدار</span>
                                    </div>
                                    <p class="text-[9px] font-bold text-gray-500 dark:text-gray-400 pt-1 border-t border-dashed border-gray-300 dark:border-gray-700 w-full">
                                        تأیید و امضاء
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </x-resellerhub::card>
</div>
