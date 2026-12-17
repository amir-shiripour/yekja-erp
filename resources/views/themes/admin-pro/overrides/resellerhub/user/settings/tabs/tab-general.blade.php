<div role="tabpanel" id="tabpanel-general" aria-labelledby="tab-general" x-show="activeTab === 'general'" x-cloak
     class="space-y-6 pb-24 relative transition-all"
     :class="{ 'z-50': defaultPackageDropdownOpen, 'z-10': !defaultPackageDropdownOpen }">
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5 sm:space-y-6 relative transition-all"
                         x-bind:class="{ 'z-50': defaultPackageDropdownOpen, 'z-10': !defaultPackageDropdownOpen }">
        <div class="flex items-center gap-2 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span
                class="text-indigo-600 dark:text-indigo-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                    </span>
            <div>
                <h2 class="text-base font-black text-gray-900 dark:text-white">قوانین و پیش‌فرض‌های
                    اشتراک</h2>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-1.5 relative transition-all"
                 :class="{ 'z-40': durationDropdownOpen, 'z-10': !durationDropdownOpen }">
                <div class="flex items-center gap-1.5 mb-2 ms-1">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">پیش فرض مدت زمان اعتبار</label>
                    <x-ui.info-tip title="پیش فرض مدت زمان اعتبار"
                                   text="در هنگام باز شدن صفحه ساخت سامانه، این مقدار به عنوان پیش‌فرض خواهد بود."/>
                </div>
                <input type="hidden" name="default_plan_duration_months" :value="defaultDuration">
                <div class="[&_.truncate]:text-[11px]!">
                    <x-ui.select x-model="defaultDuration" :searchable="false" :clearable="false"
                                 x-init="$watch('open', v => durationDropdownOpen = v)"
                                 :options="reseller_standard_duration_list()" />
                </div>
            </div>

            {{-- Max Advance Renewal Cycles --}}
            <div class="space-y-1.5 relative transition-all"
                 :class="{ 'z-40': renewalCyclesDropdownOpen, 'z-10': !renewalCyclesDropdownOpen }">
                <div class="flex items-center gap-1.5 mb-2 ms-1">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">حداکثر دوره‌های مجاز تمدید آتی</label>
                    <x-ui.info-tip title="حداکثر دوره‌های مجاز تمدید آتی"
                                   text="حداکثر تعداد دوره‌هایی که مشتری در حین فعال بودن پلن، می‌تواند پیشاپیش تمدید کند (جهت جلوگیری از تمدید متوالی بی‌رویه)."/>
                </div>
                <input type="hidden" name="max_advance_renewal_cycles" :value="maxAdvanceRenewalCycles">
                <div class="[&_.truncate]:text-[11px]!">
                    <x-ui.select x-model="maxAdvanceRenewalCycles" :searchable="false" :clearable="false"
                                 x-init="$watch('open', v => renewalCyclesDropdownOpen = v)"
                                 dynamicOptions="renewalCyclesOptions" />
                </div>
            </div>
        </div>

        {{-- Custom Domain Section --}}
        <div class="pt-6 border-t border-gray-100 dark:border-gray-700/60 space-y-3">
            <x-resellerhub::label>
                دامنه اختصاصی
            </x-resellerhub::label>
            <div
                class="space-y-3.5">
                <x-ui.checkbox name="allow_custom_domains" value="1"
                               x-model="allowCustomDomains"
                               label="اجازه اتصال دامنه اختصاصی"
                               description="" />

                {{-- Custom Domain Pricing Configuration --}}
                <div x-show="allowCustomDomains" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="pt-3.5 border-t border-gray-200/60 dark:border-gray-700/60 space-y-3">
                    <div>
                                    <span
                                        class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                        <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor"
                                             viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        تعرفه و قیمت‌گذاری اتصال دامنه اختصاصی:
                                    </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <x-ui.price-input name="custom_domain_yearly_price" x-model="customDomainYearlyPrice" :show-words="false"
                                          currency="{{ $currencyLabel }}" placeholder="۰"
                                          label="تعرفه سالانه ({{ $currencyLabel }})" />
                        <x-ui.price-input name="custom_domain_monthly_price" x-model="customDomainMonthlyPrice" :show-words="false"
                                          currency="{{ $currencyLabel }}" placeholder="۰"
                                          label="تعرفه ماهانه ({{ $currencyLabel }})" />
                        <x-ui.price-input name="custom_domain_setup_fee" x-model="customDomainSetupFee" :show-words="false"
                                          currency="{{ $currencyLabel }}" placeholder="۰"
                                          label="هزینه راه‌اندازی اولیه ({{ $currencyLabel }})" />
                    </div>
                </div>

                {{-- Secure DNS Instructions Card for Resellers --}}
                <div x-show="allowCustomDomains" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="pt-3 border-t border-gray-200/60 dark:border-gray-700/60">
                    <x-ui.alert title="راهنمای امن اتصال دامنه جهت ارائه به مشتریان:" class="border-0 p-0! rounded-0 mt-4 flex-col md:flex-col">
                        <div class="space-y-2">
                            <p>
                                مشتری کافی است در پنل مدیریت دامنه خود (مانند Cloudflare، ابرآروان یا
                                هاستینگ)،
                                یک رکورد <strong>CNAME</strong> با مقدار هدف زیر ثبت نماید:
                            </p>
                            <div
                                class="flex items-center justify-between gap-2 bg-gray-50 dark:bg-gray-900/50 p-2.5 rounded-lg dir-ltr border border-gray-200/70 dark:border-gray-700/60">
                                <span id="cname-target-text"
                                      class="font-bold text-xs text-indigo-600 dark:text-indigo-400 truncate"
                                      x-text="cnameTarget"></span>
                                <x-ui.copy-button id="copy-cname-target-btn" target-id="cname-target-text"
                                                  label="" class="shrink-0" />
                            </div>
                        </div>
                    </x-ui.alert>
                </div>
            </div>
        </div>

        {{-- Subdomain Pattern Configuration (User-Friendly & Interactive) --}}
        <div class="pt-6 border-t border-gray-100 dark:border-gray-700/60 space-y-4">
            <div class="flex items-center gap-2">
                <span
                    class="text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white">الگوی نام‌گذاری خودکار آدرس سامانه
                        مشتریان</h3>
                </div>
            </div>

            <div
                class="space-y-5">
                <div
                    class="p-3.5 sm:p-4 rounded-2xl bg-indigo-50/70 dark:bg-indigo-950/30 border border-indigo-200/70 dark:border-indigo-800/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-sm shadow-indigo-600/30">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                            </svg>
                        </div>
                        <div>
                            <span class="text-xs font-bold text-gray-500 dark:text-gray-400 block">پیش‌نمایش زنده آدرس سامانه تولیدی:</span>
                            <div class="flex items-center self-end gap-1.5 mt-2" dir="ltr">
                                <span class="text-xs sm:text-sm font-semibold text-gray-400">http://</span>
                                <span
                                    class="text-sm sm:text-base font-black text-indigo-600 dark:text-indigo-400 tracking-wide"
                                    x-text="subdomainPreview || (window.location.host + '/ali')"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Quick Presets / Templates --}}
                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                        الگوهای آماده و پیشنهادی:
                    </label>
                    <div class="flex flex-wrap gap-2">
                        <button type="button"
                                @click="setSubdomainPatternPreset('{name}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer border"
                                :class="subdomainPattern === '{name}' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm shadow-indigo-600/25' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-indigo-400'">
                            <span>نام ثبت‌ نامی کاربر (توصیه‌شده):</span>
                            <code class="text-xs dir-ltr">{name}</code>
                        </button>
                        <button type="button"
                                @click="setSubdomainPatternPreset('{name}-{rand}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer border"
                                :class="subdomainPattern === '{name}-{rand}' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm shadow-indigo-600/25' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-indigo-400'">
                            <span>نام کاربر + عدد:</span>
                            <code class="text-xs dir-ltr">{name}-{rand}</code>
                        </button>
                        <button type="button"
                                @click="setSubdomainPatternPreset('crm-{rand}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer border"
                                :class="subdomainPattern === 'crm-{rand}' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm shadow-indigo-600/25' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-indigo-400'">
                            <span>استاندارد عددی:</span>
                            <code class="text-xs dir-ltr">crm-{rand}</code>
                        </button>
                        <button type="button"
                                @click="setSubdomainPatternPreset('app-{mobile_tail}')"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-all cursor-pointer border"
                                :class="subdomainPattern === 'app-{mobile_tail}' ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm shadow-indigo-600/25' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700 hover:border-indigo-400'">
                            <span>شماره موبایل:</span>
                            <code class="text-xs dir-ltr">app-{mobile_tail}</code>
                        </button>
                    </div>
                </div>

                {{-- Interactive Input Field with Tag Insertion --}}
                <div class="space-y-2">
                    <div class="flex items-center gap-1.5">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                            فرمول الگو (امکان نوشتن دستی یا کلیک روی متغیرها):
                        </label>
                        <x-ui.info-tip title="فرمول الگو" text="حروف انگلیسی، اعداد و خط‌تیره"/>
                    </div>

                    <div class="relative">
                        <input type="text"
                               name="subdomain_pattern"
                               x-model="subdomainPattern"
                               @input="updateSubdomainPreview()"
                               placeholder="{name}"
                               class="w-full rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-3 text-sm font-bold text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition shadow-sm dir-ltr text-left">
                    </div>

                    {{-- Interactive Clickable Tags Pill List --}}
                    <div class="pt-2 space-y-2">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-gray-600 dark:text-gray-400">
                            <svg class="w-4 h-4 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                            </svg>
                            <span>برای افزودن به فرمول، روی متغیر دلخواه کلیک کنید:</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-2.5">
                            <button type="button"
                                    @click="insertSubdomainTag('{name}')"
                                    class="p-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-indigo-50/50 dark:bg-gray-800/80 hover:border-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 text-right transition cursor-pointer group">
                                <div class="flex items-center justify-between">
                                    <code
                                        class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 text-xs font-bold dir-ltr">{name}</code>
                                    <span
                                        class="text-xs text-indigo-600 opacity-0 group-hover:opacity-100 font-bold transition">+ درج</span>
                                </div>
                                <span
                                    class="block text-xs text-gray-500 dark:text-gray-400 mt-1">نام ثبت‌نامی کاربر</span>
                            </button>

                            <button type="button"
                                    @click="insertSubdomainTag('{rand}')"
                                    class="p-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-indigo-50/50 dark:bg-gray-800/80 hover:border-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 text-right transition cursor-pointer group">
                                <div class="flex items-center justify-between">
                                    <code
                                        class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 text-xs font-bold dir-ltr">{rand}</code>
                                    <span
                                        class="text-xs text-indigo-600 opacity-0 group-hover:opacity-100 font-bold transition">+ درج</span>
                                </div>
                                <span
                                    class="block text-xs text-gray-500 dark:text-gray-400 mt-1">۶ رقم عدد تصادفی یکتا</span>
                            </button>

                            <button type="button"
                                    @click="insertSubdomainTag('{mobile_tail}')"
                                    class="p-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-indigo-50/50 dark:bg-gray-800/80 hover:border-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 text-right transition cursor-pointer group">
                                <div class="flex items-center justify-between">
                                    <code
                                        class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 text-xs font-bold dir-ltr">{mobile_tail}</code>
                                    <span
                                        class="text-xs text-indigo-600 opacity-0 group-hover:opacity-100 font-bold transition">+ درج</span>
                                </div>
                                <span
                                    class="block text-xs text-gray-500 dark:text-gray-400 mt-1">۵ رقم آخر شماره موبایل</span>
                            </button>

                            <button type="button"
                                    @click="insertSubdomainTag('{alpha:5}')"
                                    class="p-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-indigo-50/50 dark:bg-gray-800/80 hover:border-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 text-right transition cursor-pointer group">
                                <div class="flex items-center justify-between">
                                    <code
                                        class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 text-xs font-bold dir-ltr">{alpha:5}</code>
                                    <span
                                        class="text-xs text-indigo-600 opacity-0 group-hover:opacity-100 font-bold transition">+ درج</span>
                                </div>
                                <span
                                    class="block text-xs text-gray-500 dark:text-gray-400 mt-1">۵ حرف تصادفی انگلیسی</span>
                            </button>

                            <button type="button"
                                    @click="insertSubdomainTag('{date}')"
                                    class="p-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-indigo-50/50 dark:bg-gray-800/80 hover:border-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 text-right transition cursor-pointer group">
                                <div class="flex items-center justify-between">
                                    <code
                                        class="px-1.5 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 text-xs font-bold dir-ltr">{date}</code>
                                    <span
                                        class="text-xs text-indigo-600 opacity-0 group-hover:opacity-100 font-bold transition">+ درج</span>
                                </div>
                                <span
                                    class="block text-xs text-gray-500 dark:text-gray-400 mt-1">سال شمسی</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Default Package Direct Registration Configuration --}}
        @php
            $moduleTitleResolver = app(\Modules\ResellerHub\App\Services\Support\ModuleTitleResolver::class);
            $packageDropdownList = ($resellerPackages ?? collect([]))->map(function ($pkg) use ($moduleTitleResolver) {
                $modulesList = is_array($pkg->modules) ? $pkg->modules : (json_decode($pkg->modules, true) ?: []);
                $persianModules = array_map(function ($slug) use ($moduleTitleResolver) {
                    return $moduleTitleResolver->resolve($slug);
                }, $modulesList);

                return [
                    'id' => (string) $pkg->id,
                    'name' => $pkg->name,
                    'is_free' => (bool) $pkg->isFree(),
                    'is_free_label' => $pkg->isFree() ? 'پلن رایگان' : 'پلن پولی',
                    'modules_count' => count($modulesList),
                    'modules_persian' => array_values($persianModules),
                    'modules_summary' => implode('، ', array_slice($persianModules, 0, 4)) . (count($persianModules) > 4 ? ' و...' : ''),
                ];
            })->values()->all();
        @endphp

        <div class="pt-6 border-t border-gray-100 dark:border-gray-700/60 space-y-4">
            <div class="flex items-start gap-2 mb-6">
                <span
                    class="text-emerald-600 dark:text-emerald-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm font-black text-gray-900 dark:text-white">پکیج و ماژول پیش‌فرض برای ثبت‌نام
                        مستقیم خریداران</h3>
                </div>
            </div>

            <div
                class="space-y-4 relative transition-all"
                :class="{ 'z-50': defaultPackageDropdownOpen, 'z-10': !defaultPackageDropdownOpen }">
                <x-ui.checkbox name="enable_default_package_registration" value="1" color="emerald"
                               x-model="enableDefaultPackageRegistration"
                               label="فعال‌سازی ثبت‌نام بدون خرید پکیج پولی (ثبت‌نام با پکیج پیش‌فرض)"
                               description=""/>

                <div x-show="enableDefaultPackageRegistration" x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     class="pt-4 border-t border-gray-200/60 dark:border-gray-700/60 space-y-3">
                    <div class="space-y-2 max-w-2xl relative"
                         :class="{ 'z-50': open, 'z-10': !open }"
                         x-data="{
                             open: false,
                             search: '',
                             packages: {{ Js::from($packageDropdownList) }},
                             get filteredPackages() {
                                 if (!this.search.trim()) return this.packages;
                                 const q = this.search.toLowerCase();
                                 return this.packages.filter(p =>
                                     (p.name && p.name.toLowerCase().includes(q)) ||
                                     (p.is_free_label && p.is_free_label.toLowerCase().includes(q)) ||
                                     (p.modules_persian && p.modules_persian.some(m => m.toLowerCase().includes(q)))
                                 );
                             },
                             select(pkg) {
                                 defaultPackageId = pkg ? String(pkg.id) : '';
                                 this.open = false;
                                 defaultPackageDropdownOpen = false;
                                 this.search = '';
                             },
                             getSelectedPackage() {
                                 return this.packages.find(p => String(p.id) === String(defaultPackageId)) || null;
                             },
                             getSelectedTitle() {
                                 const pkg = this.getSelectedPackage();
                                 if (!pkg) return 'لطفاً یک پکیج را انتخاب کنید...';
                                 return pkg.name;
                             },
                             toPersianDigits(num) {
                                 if (num === null || num === undefined) return '';
                                 return String(num).replace(/[0-9]/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
                             }
                         }">
                        <div class="flex items-center gap-1.5">
                            <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                                انتخاب پکیج پیش‌فرض ثبت‌نام:
                            </label>
                            <x-ui.info-tip title="پکیج پیش‌فرض ثبت‌نام"
                                           text="این پکیج به عنوان پکیج پایه اولیه به خریدارانی که مستقیماً ثبت‌نام می‌کنند تخصیص داده خواهد شد."/>
                        </div>

                        {{-- Hidden Form Input Bound to defaultPackageId --}}
                        <input type="hidden" name="default_package_id" :value="defaultPackageId">

                        <div class="[&_.truncate]:text-[11px]!">
                        <x-ui.select x-model="defaultPackageId" color="emerald"
                                     x-init="$watch('open', v => defaultPackageDropdownOpen = v)"
                                     placeholder="لطفاً یک پکیج را انتخاب کنید..."
                                     search-placeholder="جستجوی نام پکیج، ماژول‌ها یا نوع پلن..."
                                     empty-text="هیچ پکیجی با این مشخصات یافت نشد"
                                     :options="array_merge(
                                         [['value' => '', 'label' => '-- بدون انتخاب پکیج پیش‌فرض (غیرفعال) --']],
                                         array_map(fn ($p) => [
                                             'value' => $p['id'],
                                             'label' => $p['name'],
                                             'badge' => $p['is_free_label'],
                                             'subtitle' => reseller_fa_num($p['modules_count']) . ' ماژول' . ($p['modules_summary'] ? ': ' . $p['modules_summary'] : ''),
                                         ], $packageDropdownList)
                                     )" />
                        </div>

                        {{-- Selected Package Rich Preview Card --}}
                        <template x-if="getSelectedPackage()">
                            <div
                                class="mt-4 p-3.5 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/40 space-y-2">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="text-xs font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-indigo-500" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M5 13l4 4L19 7"/>
                                            </svg>
                                            <span>پکیج پیش‌فرض انتخاب‌شده:</span>
                                            <strong class="text-indigo-600 dark:text-indigo-400"
                                                    x-text="getSelectedPackage().name"></strong>
                                        </span>
                                    </div>
                                    <button type="button" @click="select(null)"
                                            class="text-[11px] text-rose-600 hover:text-rose-700 dark:text-rose-400 font-bold cursor-pointer">
                                        تغییر یا حذف انتخاب
                                    </button>
                                </div>
                                <div class="space-y-1">
                                    <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block">ماژول‌های فعال در این پکیج:</span>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <template x-for="(modName, idx) in getSelectedPackage().modules_persian"
                                                  :key="idx">
                                            <span
                                                class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-bold bg-white dark:bg-gray-800 text-indigo-700 dark:text-indigo-300 border border-indigo-200/80 dark:border-indigo-800/60 shadow-xs"
                                                x-text="modName"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <div class="pt-4 border-t border-gray-100 dark:border-gray-700/60">
            <div
                class="p-4 sm:p-5 rounded-2xl bg-indigo-50/60 dark:bg-indigo-950/30 border border-indigo-200/70 dark:border-indigo-800/50 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div
                        class="p-2.5 rounded-xl bg-indigo-600 text-white shrink-0 shadow-xs">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </div>
                    <div>
                        <h4 class="text-xs sm:text-sm font-black text-indigo-950 dark:text-indigo-200">
                            مدیریت خودکار تعلیق، مهلت ارفاقی و هشدارها توسط موتور گردش کار</h4>
                    </div>
                </div>
                <button type="button" @click="activeTab = 'automation'"
                        class="inline-flex self-end items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl shadow-sm shadow-indigo-500/20 transition-all text-xs font-bold shrink-0 sm:self-center cursor-pointer">
                    <span>مشاهده گردش کارهای فعال</span>
                    <svg class="w-3.5 h-3.5 rotate-180" fill="none" viewBox="0 0 24 24"
                         stroke="currentColor"
                         stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>
            </div>
        </div>

    </x-resellerhub::card>

    @if(isset($platformModules))
        <x-ui.accordion-card title="ماژول‌های زیرساخت پلتفرم" variant="amber">
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </x-slot:icon>
            <x-slot:badge>
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-400 border border-amber-200/70 dark:border-amber-800/50">
                        {{ count($platformModuleSelection ?? []) }} ماژول فعال
                    </span>
                    <x-ui.info-tip title="ماژول‌های زیرساخت پلتفرم"
                                   text="این ماژول‌ها برای همه زیرمجموعه‌ها همیشه فعال‌اند، در پکیج‌ها و فرم ساخت/ویرایش سامانه غیرقابل انتخاب می‌شوند و کاربران زیرمجموعه به صفحات آن‌ها دسترسی ندارند. فقط سوپرادمین یا نماینده فروش هنگام ورود با login-as می‌تواند آن‌ها را ببیند."/>
                </div>
            </x-slot:badge>
            <input type="hidden" name="platform_modules_present" value="1">
            <div class="space-y-3">
                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                    ماژول‌های زیرساخت را برای فعال‌سازی همیشگی روی همه زیرمجموعه‌ها انتخاب کنید. تغییر این فهرست روی کل پلتفرم اعمال می‌شود.
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                    @foreach($platformModules as $pMod)
                        <x-ui.checkbox name="platform_modules[]"
                                       value="{{ $pMod->slug }}"
                                       :checked="in_array($pMod->slug, $platformModuleSelection ?? [], true)"
                                       size="sm"
                                       :card="true"
                                       label="{{ $pMod->title }}">
                            <span class="block text-[10px] text-gray-400 dir-ltr text-right font-mono">{{ $pMod->slug }}</span>
                        </x-ui.checkbox>
                    @endforeach
                </div>
                <p class="text-[11px] text-amber-600 dark:text-amber-400">
                    توجه: تغییر این فهرست روی کل پلتفرم و همه زیرمجموعه‌ها اعمال می‌شود.
                </p>
            </div>
        </x-ui.accordion-card>
    @endif
</div>
