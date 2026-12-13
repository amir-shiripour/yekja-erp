@php
    $portalHeroEnabled = $settings['portal_hero_enabled'] ?? true;
    $portalHeroBadge = $settings['portal_hero_badge'] ?? 'تعرفه‌ها و پکیج‌های رسمی سامانه';
    $portalHeroTitle = $settings['portal_hero_title'] ?? 'سرمایه‌گذاری روی رشد کسب‌وکار، با تعرفه‌های شفاف';
    $portalHeroSubtitle = $settings['portal_hero_subtitle'] ?? 'شفاف، بدون هزینه‌های پنهان، با قابلیت ارتقاء و تغییر دوره در هر زمان.';
    $portalHeroTrustBadges = $settings['portal_hero_trust_badges'] ?? [
        'بدون هزینه‌های پنهان',
        'فعال‌سازی آنی پس از پرداخت',
        'امکان تغییر دوره یا ارتقاء پکیج',
    ];
    if (is_string($portalHeroTrustBadges)) {
        $portalHeroTrustBadges = json_decode($portalHeroTrustBadges, true) ?: [];
    }

    $portalDefaultPeriod = $settings['portal_default_period'] ?? 'monthly_price';
    $portalAllowedPeriods = $settings['portal_allowed_periods'] ?? array_keys($availablePeriods ?? []);
    if (is_string($portalAllowedPeriods)) {
        $portalAllowedPeriods = json_decode($portalAllowedPeriods, true) ?: [];
    }
    if (empty($portalAllowedPeriods) && !empty($availablePeriods)) {
        $portalAllowedPeriods = array_keys($availablePeriods);
    }

    $portalGridColumns = (string)($settings['portal_grid_columns'] ?? '3');
    $portalPackageSort = $settings['portal_package_sort'] ?? 'features_desc';
    $portalFeaturedPackageId = $settings['portal_featured_package_id'] ?? null;
    $portalShowDailyPrice = $settings['portal_show_daily_price'] ?? true;
    $portalShowSetupFee = $settings['portal_show_setup_fee'] ?? true;
    $portalCtaText = $settings['portal_cta_text'] ?? 'انتخاب و شروع';
    $portalEnableFilters = $settings['portal_enable_filters'] ?? true;
    $portalEnableModuleFilter = $settings['portal_enable_module_filter'] ?? true;
    $portalComparisonMode = $settings['portal_comparison_mode'] ?? 'collapsible';
    $portalFaqEnabled = $settings['portal_faq_enabled'] ?? true;
    $portalFaqItems = $settings['portal_faq_items'] ?? [
        [
            'q' => 'آیا امکان تغییر دوره یا ارتقاء پکیج پس از خرید وجود دارد؟',
            'a' => 'بله، در هر لحظه از پنل کاربری می‌توانید پکیج خود را ارتقاء داده یا دوره اشتراک را تمدید فرمایید.',
        ],
        [
            'q' => 'راه‌اندازی سامانه چقدر زمان می‌برد؟',
            'a' => 'فرآیند ایجاد پایگاه داده و پیکربندی اولیه به صورت ۱۰۰٪ خودکار و آنی بلافاصله پس از پرداخت انجام می‌شود.',
        ],
        [
            'q' => 'آیا امکان اتصال دامنه اختصاصی وجود دارد؟',
            'a' => 'بله، علاوه بر آدرس رایگان ساب‌دامین، می‌توانید دامنه اختصاصی شرکت خود را به سامانه متصل فرمایید.',
        ],
    ];
    if (is_string($portalFaqItems)) {
        $portalFaqItems = json_decode($portalFaqItems, true) ?: [];
    }

    $portalCheckoutFastTrack = !empty($settings['portal_checkout_fast_track']);

    // ROI calculator + "why cheaper" sections (empty value = default copy)
    $sectionDefaults = \Modules\ResellerHub\App\Models\ResellerSetting::getDefaultPricingSections();
    $sectionText = static fn(string $key) => filled($settings[$key] ?? null) ? $settings[$key] : $sectionDefaults[$key];
    $portalValueEnabled = $settings['portal_value_enabled'] ?? true;
    $portalValueItems = $settings['portal_value_items'] ?? null;
    if (is_string($portalValueItems)) {
        $portalValueItems = json_decode($portalValueItems, true);
    }
    if (!is_array($portalValueItems)) {
        $portalValueItems = $sectionDefaults['portal_value_items'];
    }
@endphp

<div role="tabpanel"
     id="tabpanel-portal"
     aria-labelledby="tab-portal"
     x-show="activeTab === 'portal'"
     x-cloak
     x-data="{
        heroEnabled: {{ $portalHeroEnabled ? 'true' : 'false' }},
        heroBadge: {{ \Illuminate\Support\Js::from($portalHeroBadge) }},
        heroTitle: {{ \Illuminate\Support\Js::from($portalHeroTitle) }},
        heroSubtitle: {{ \Illuminate\Support\Js::from($portalHeroSubtitle) }},
        trustBadges: {{ \Illuminate\Support\Js::from($portalHeroTrustBadges) }},
        newTrustBadge: '',
        addTrustBadge() {
            const val = (this.newTrustBadge || '').trim();
            if (val && !this.trustBadges.includes(val)) {
                this.trustBadges.push(val);
                this.newTrustBadge = '';
            }
        },
        removeTrustBadge(idx) {
            this.trustBadges.splice(idx, 1);
        },

        gridColumns: '{{ $portalGridColumns }}',

        packageSort: '{{ $portalPackageSort }}',
        sortDropdownOpen: false,
        sortOptions: [
            { value: 'features_desc', label: 'بیشترین امکانات به کمترین (چیدمان هرمی پیوسته)' },
            { value: 'price_asc', label: 'قیمت صعودی (ارزان‌ترین به گران‌ترین)' },
            { value: 'price_desc', label: 'قیمت نزولی (پیشرفته‌ترین به ارزان‌ترین)' },
            { value: 'sort_order', label: 'ترتیب دستی (Sort Order در ویرایش پکیج‌ها)' }
        ],
        getSortLabel() {
            const found = this.sortOptions.find(o => o.value === this.packageSort);
            return found ? found.label : 'انتخاب نحوه مرتب‌سازی';
        },

        featuredPackageId: '{{ $portalFeaturedPackageId ?? '' }}',
        featuredDropdownOpen: false,
        packageOptions: [
            { value: '', label: 'بدون پکیج برگزیده (ساده)' },
            @foreach($resellerPackages as $pkg)
                { value: '{{ $pkg->id }}', label: '{{ addslashes($pkg->name) }}' },
            @endforeach
        ],
        getFeaturedLabel() {
            const found = this.packageOptions.find(o => String(o.value) === String(this.featuredPackageId));
            return found ? found.label : 'بدون پکیج برگزیده (ساده)';
        },

        showDailyPrice: {{ $portalShowDailyPrice ? 'true' : 'false' }},
        showSetupFee: {{ $portalShowSetupFee ? 'true' : 'false' }},
        ctaText: {{ \Illuminate\Support\Js::from($portalCtaText) }},

        enableFilters: {{ $portalEnableFilters ? 'true' : 'false' }},
        enableModuleFilter: {{ $portalEnableModuleFilter ? 'true' : 'false' }},

        defaultPeriod: '{{ $portalDefaultPeriod }}',
        periodDropdownOpen: false,
        periodOptions: [
            @foreach($availablePeriods ?? [] as $pKey => $pData)
                { value: '{{ $pKey }}', label: '{{ addslashes($pData['label'] ?? $pKey) }}' },
            @endforeach
        ],
        getPeriodLabel() {
            const found = this.periodOptions.find(o => o.value === this.defaultPeriod);
            return found ? found.label : this.defaultPeriod;
        },

        allowedPeriods: {{ \Illuminate\Support\Js::from($portalAllowedPeriods) }},
        togglePeriod(pKey) {
            if (this.allowedPeriods.includes(pKey)) {
                if (this.allowedPeriods.length > 1) {
                    this.allowedPeriods = this.allowedPeriods.filter(k => k !== pKey);
                    if (this.defaultPeriod === pKey && this.allowedPeriods.length > 0) {
                        this.defaultPeriod = this.allowedPeriods[0];
                    }
                }
            } else {
                this.allowedPeriods.push(pKey);
            }
        },

        comparisonMode: '{{ $portalComparisonMode }}',
        faqEnabled: {{ $portalFaqEnabled ? 'true' : 'false' }},
        faqItems: {{ \Illuminate\Support\Js::from($portalFaqItems) }},
        addFaqItem() {
            this.faqItems.push({ q: '', a: '' });
        },
        removeFaqItem(idx) {
            this.faqItems.splice(idx, 1);
        },

        valueEnabled: {{ $portalValueEnabled ? 'true' : 'false' }},
        valueItems: {{ \Illuminate\Support\Js::from($portalValueItems) }},
        addValueItem() {
            this.valueItems.push({ title: '', text: '' });
        },
        removeValueItem(idx) {
            this.valueItems.splice(idx, 1);
        },

        checkoutFastTrack: {{ $portalCheckoutFastTrack ? 'true' : 'false' }}
     }"
     class="space-y-6 pb-24">

    {{-- Hidden form fields for sync --}}
    <input type="hidden" name="portal_hero_enabled" :value="heroEnabled ? '1' : '0'">
    <input type="hidden" name="portal_hero_trust_badges" :value="JSON.stringify(trustBadges)">
    <input type="hidden" name="portal_allowed_periods" :value="JSON.stringify(allowedPeriods)">
    <input type="hidden" name="portal_grid_columns" :value="gridColumns">
    <input type="hidden" name="portal_package_sort" :value="packageSort">
    <input type="hidden" name="portal_featured_package_id" :value="featuredPackageId">
    <input type="hidden" name="portal_default_period" :value="defaultPeriod">
    <input type="hidden" name="portal_show_daily_price" :value="showDailyPrice ? '1' : '0'">
    <input type="hidden" name="portal_show_setup_fee" :value="showSetupFee ? '1' : '0'">
    <input type="hidden" name="portal_enable_filters" :value="enableFilters ? '1' : '0'">
    <input type="hidden" name="portal_enable_module_filter" :value="enableModuleFilter ? '1' : '0'">
    <input type="hidden" name="portal_comparison_mode" :value="comparisonMode">
    <input type="hidden" name="portal_faq_enabled" :value="faqEnabled ? '1' : '0'">
    <input type="hidden" name="portal_faq_items" :value="JSON.stringify(faqItems)">
    <input type="hidden" name="portal_checkout_fast_track" :value="checkoutFastTrack ? '1' : '0'">
    <input type="hidden" name="portal_value_enabled" :value="valueEnabled ? '1' : '0'">
    <input type="hidden" name="portal_value_items" :value="JSON.stringify(valueItems)">

    {{-- Quick Preview & Action Banner --}}
    <x-resellerhub::card
        class="p-4 sm:p-5 bg-gradient-to-r from-indigo-50/80 via-white to-purple-50/60 dark:from-indigo-950/30 dark:via-gray-900 dark:to-purple-950/20 border border-indigo-100 dark:border-indigo-900/50">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                    <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">
                        مدیریت پرتال عمومی و صفحه تعرفه‌ها
                    </h2>
                </div>
            </div>

            <div class="flex self-end md:self-center items-center gap-2 shrink-0">
                <a href="{{ route('resellerhub.pricing') }}"
                   target="_blank"
                   rel="noopener"
                   class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 sm:py-2.5 rounded-xl bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-750 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800 text-xs font-bold transition-all shadow-2xs hover:shadow-xs cursor-pointer">
                    <span>مشاهده صفحه تعرفه‌ها</span>
                    <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                    </svg>
                </a>
            </div>
        </div>
    </x-resellerhub::card>

    {{-- SECTION 1: Hero Header & Value Props --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-6">
        <div
            class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/60 flex-wrap gap-2">
            <div class="flex items-center gap-3">
                <span
                    class="text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۱. هدر معرفی و مزایای
                        کلیدی</h3>
                </div>
            </div>

            <x-ui.toggle x-model="heroEnabled" aria-label="نمایش بنر هدر" />
        </div>

        <div x-show="heroEnabled" x-transition.opacity class="space-y-5">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-6">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">نشان/بج بالای عنوان</label>
                    <input type="text"
                           name="portal_hero_badge"
                           x-model="heroBadge"
                           placeholder="مثال: تعرفه‌ها و پکیج‌های رسمی سامانه"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all shadow-2xs dark:text-white dark:placeholder-gray-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">تیتر اصلی صفحه تعرفه‌ها</label>
                    <input type="text"
                           name="portal_hero_title"
                           x-model="heroTitle"
                           placeholder="مثال: سرمایه‌گذاری روی رشد کسب‌وکار، با تعرفه‌های شفاف"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all shadow-2xs dark:text-white dark:placeholder-gray-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">متن توضیحات زیر عنوان</label>
                <textarea name="portal_hero_subtitle"
                          x-model="heroSubtitle"
                          rows="2"
                          placeholder="توضیح کوتاه درباره شفافیت قیمت‌ها و پشتیبانی..."
                          class="w-full rounded-xl border border-gray-200 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all shadow-2xs dark:text-white dark:placeholder-gray-500"></textarea>
            </div>

            {{-- Trust Badges Repeater --}}
            <div class="pt-2">
                <div class="flex items-center gap-1.5 mb-2">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">مزایای کلیدی تیک‌دار زیر هدر (Trust Badges)</label>
                    <x-ui.info-tip title="مزایای کلیدی (Trust Badges)" text="این موارد با آیکون تیک سبز زیر توضیحات هدر نمایش داده می‌شوند تا اعتماد خریدار جلب شود."/>
                </div>

                <div class="flex flex-wrap gap-2 items-center">
                    <template x-for="(badge, bIdx) in trustBadges" :key="bIdx">
                        <span
                            class="grow md:grow-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-bold shadow-2xs">
                            <svg class="w-3.5 h-3.5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24"
                                 stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                            </svg>
                            <span x-text="badge" class="grow"></span>
                            <button type="button"
                                    @click="removeTrustBadge(bIdx)"
                                    class="text-emerald-600 hover:text-rose-600 dark:text-emerald-400 dark:hover:text-rose-400 transition-colors cursor-pointer ms-1">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </span>
                    </template>
                    <div class="flex items-center gap-2 flex-1 min-w-60 max-w-md">
                        <input type="text"
                               x-model="newTrustBadge"
                               @keydown.enter.prevent="addTrustBadge()"
                               placeholder="افزودن مزیت جدید (مثال: پشتیبانی ۲۴ ساعته)"
                               class="flex-1 rounded-xl border border-gray-200 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700 px-3.5 py-2 text-xs font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 transition-all dark:text-white dark:placeholder-gray-500">
                        <button type="button"
                                @click="addTrustBadge()"
                                class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-all shadow-xs shrink-0 cursor-pointer">
                            افزودن
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </x-resellerhub::card>

    {{-- SECTION 2: Package Cards Grid & Sorting --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span
                class="text-indigo-600 dark:text-indigo-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                </svg>
            </span>
            <div>
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۲. چیدمان و نحوه نمایش
                    کارت‌های پکیج</h3>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {{-- Columns Count --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">تعداد ستون‌ها در دسکتاپ</label>
                <div class="[&_.truncate]:text-[11px]!">
                    <x-ui.select x-model="gridColumns" :value="(string) ($portalGridColumns ?? '3')" :searchable="false" :clearable="false"
                                 :options="['2' => '۲ ستونه', '3' => '۳ ستونه (استاندارد)', '4' => '۴ ستونه (فشرده)']" />
                </div>
            </div>

            {{-- Sorting Rule --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">نحوه مرتب‌سازی پکیج‌ها</label>
                <div class="[&_.truncate]:text-[11px]!">
                <x-ui.select x-model="packageSort" dynamicOptions="sortOptions" :value="$portalPackageSort"
                             :searchable="false" :clearable="false" placeholder="انتخاب نحوه مرتب‌سازی" />
                </div>
            </div>

            {{-- Featured / Highlighted Package --}}
            <div>
                <div class="flex items-center gap-1.5 mb-2">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">پکیج برگزیده و پیشنهادی (Featured Badge)</label>
                    <x-ui.info-tip title="پکیج برگزیده" text="این پکیج با بج «پیشنهاد ما» و کادر برجسته رنگ سازمانی مشخص می‌شود."/>
                </div>
                {{-- فهرست پکیج‌ها فقط بعد از شروع تایپ نمایش داده می‌شود (search = عبارت جستجوی خود دراپ‌داون) --}}
                <div class="[&_.truncate]:text-[11px]!">
                <x-ui.select x-model="featuredPackageId"
                             dynamicOptions="(search || '').trim() ? packageOptions : packageOptions.filter(o => o.value === '' || String(o.value) === String(featuredPackageId))"
                             :value="(string) ($portalFeaturedPackageId ?? '')"
                             :clearable="false" placeholder="بدون پکیج برگزیده (ساده)"
                             searchPlaceholder="نام پکیج را تایپ کنید..." />
                </div>
            </div>
        </div>

        {{-- Card Elements Toggles & CTA Text --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-2 border-t border-gray-100 dark:border-gray-700/60">
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">متن دکمه اقدام به خرید (CTA)</label>
                <input type="text"
                       name="portal_cta_text"
                       x-model="ctaText"
                       placeholder="مثال: انتخاب و شروع"
                       class="w-full rounded-xl border border-gray-200 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all shadow-2xs dark:text-white">
            </div>

            <div class="flex flex-col justify-end">
            <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30">
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="portal_toggle_daily" class="text-xs font-bold text-gray-700 dark:text-gray-300 cursor-pointer">نمایش معادل هزینه روزانه</label>
                    <x-ui.info-tip title="نمایش معادل هزینه روزانه" text="باکس معادل روزانه جهت کاهش مقاومت ذهنی خریدار"/>
                </div>
                <x-ui.toggle id="portal_toggle_daily" x-model="showDailyPrice" />
            </div>
            </div>

            <div class="flex flex-col justify-end">
            <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30">
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="portal_toggle_setup" class="text-xs font-bold text-gray-700 dark:text-gray-300 cursor-pointer">نمایش هزینه اولیه راه‌اندازی</label>
                    <x-ui.info-tip title="نمایش هزینه اولیه راه‌اندازی" text="نمایش Setup Fee در صورت وجود برای پکیج‌ها"/>
                </div>
                <x-ui.toggle id="portal_toggle_setup" x-model="showSetupFee" />
            </div>
            </div>
        </div>
    </x-resellerhub::card>

    {{-- SECTION 3: Billing Periods & Filter Controls --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-6">
        <div class="flex items-center gap-2 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span
                class="text-indigo-600 dark:text-indigo-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                </svg>
            </span>
            <div>
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۳. دوره‌های پرداخت و ابزارهای
                    فیلتر</h3>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- Default Period --}}
            <div class="flex flex-col justify-end">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">دوره پرداخت پیش‌فرض در بدو ورود مشتری</label>
                <div class="[&_.truncate]:text-[11px]!">
                <x-ui.select x-model="defaultPeriod" dynamicOptions="periodOptions" :value="$portalDefaultPeriod"
                             :searchable="false" :clearable="false" />
                </div>
            </div>

            {{-- Filter Toggles --}}
            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">ابزارهای تعاملی فیلتر و جستجو</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30">
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="portal_toggle_filters" class="text-xs font-bold text-gray-700 dark:text-gray-300 cursor-pointer">جستجو و مرتب‌سازی زنده</label>
                </div>
                <x-ui.toggle id="portal_toggle_filters" x-model="enableFilters" />
            </div>
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30">
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="portal_toggle_module_filter" class="text-xs font-bold text-gray-700 dark:text-gray-300 cursor-pointer">فیلتر بر اساس ماژول‌ها</label>
                </div>
                <x-ui.toggle id="portal_toggle_module_filter" x-model="enableModuleFilter" />
            </div>
                </div>
            </div>
        </div>

        {{-- Allowed Periods Checkboxes --}}
        <div>
            <div class="flex items-center gap-1.5 mb-2">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">دوره‌های اشتراک مجاز برای نمایش در تب‌های صفحه تعرفه‌ها</label>
                <x-ui.info-tip title="دوره‌های اشتراک مجاز" text="دوره‌هایی که فعال نباشند در سوییچر بالای تعرفه‌ها به خریدار عمومی نمایش داده نخواهند شد."/>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @foreach($availablePeriods ?? [] as $pKey => $pData)
                    {{-- togglePeriod may refuse to untick the last period, so re-sync the box afterwards --}}
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/30">
                <div class="flex items-center gap-1.5 min-w-0">
                    <label for="portal_period_{{ $pKey }}" class="text-xs font-bold text-gray-700 dark:text-gray-300 cursor-pointer">{{ $pData['label'] ?? $pKey }}</label>
                </div>
                <x-ui.toggle id="portal_period_{{ $pKey }}" x-bind:checked="allowedPeriods.includes('{{ $pKey }}')"
                                 @change="togglePeriod('{{ $pKey }}'); $el.checked = allowedPeriods.includes('{{ $pKey }}')" />
            </div>
                @endforeach
            </div>
        </div>
    </x-resellerhub::card>

    {{-- SECTION 4: Comparison Matrix Settings --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
            <span
                class="text-indigo-600 dark:text-indigo-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
            </span>
                <div class="flex items-center gap-1.5">
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۴. ماتریس مقایسه امکانات پکیج‌ها</h3>
                    <x-ui.info-tip title="ماتریس مقایسه امکانات"
                                   text-expr="({ collapsible: 'جدول بسته است و خریدار با دکمه می‌تواند آن را باز کند', expanded: 'جدول مقایسه از ابتدا به صورت کامل زیر کارت‌ها لود می‌شود', disabled: 'عدم نمایش بخش مقایسه پکیج‌ها در صفحه عمومی' })[comparisonMode] || ''"/>
                </div>
            </div>
            <div class="w-full sm:w-56 [&_.truncate]:text-[11px]!">
                <x-ui.select x-model="comparisonMode" :value="$portalComparisonMode ?? 'collapsible'" :searchable="false" :clearable="false"
                             :options="['collapsible' => 'آکاردئونی جمع‌شونده (پیش‌فرض)', 'expanded' => 'همیشه باز (Expanded)', 'disabled' => 'غیرفعال (مخفی)']" />
            </div>
        </div>
    </x-resellerhub::card>

    {{-- SECTION 5: FAQ & Questions Repeater --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-6">
        <div
            class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/60 flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <span
                    class="text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۵. سوالات متداول
                        (FAQ)</h3>
                </div>
            </div>

            <x-ui.toggle x-model="faqEnabled" aria-label="نمایش بخش سوالات متداول" />
        </div>

        <div x-show="faqEnabled" x-transition.opacity class="space-y-4">
            <template x-for="(item, idx) in faqItems" :key="idx">
                <div
                    class="p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-850 space-y-3 relative">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-black text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                            <span
                                class="w-5 h-5 rounded-full bg-indigo-100 dark:bg-indigo-950 flex items-center justify-center text-[10px]"
                                x-text="idx + 1"></span>
                            <span>پرسش و پاسخ</span>
                        </span>
                        <x-ui.delete-button title="حذف این پرسش" @confirmed="removeFaqItem(idx)" />
                    </div>

                    <div>
                        <input type="text"
                               x-model="item.q"
                               placeholder="عنوان سوال (مثال: آیا پس از خرید، فاکتور رسمی صادر می‌شود؟)"
                               class="w-full rounded-xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 px-3 py-2 text-xs font-bold text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 dark:text-white">
                    </div>

                    <div>
                        <textarea x-model="item.a"
                                  rows="2"
                                  placeholder="پاسخ کامل سوال..."
                                  class="w-full rounded-xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 px-3 py-2 text-xs font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 dark:text-white"></textarea>
                    </div>
                </div>
            </template>

            <button type="button"
                    @click="addFaqItem()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-dashed border-indigo-300 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50/60 dark:hover:bg-indigo-950/40 text-xs font-bold transition-all cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                </svg>
                <span>افزودن سوال جدید</span>
            </button>
        </div>
    </x-resellerhub::card>

    {{-- SECTION 6: "why is the subscription cheaper" on the website pricing page --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-6">
        <div
            class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/60 flex-wrap gap-3">
            <div class="flex items-center gap-2">
                <span
                    class="text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۶. چرا اشتراک به‌صرفه‌تر است؟</h3>
                </div>
            </div>

            <x-ui.toggle x-model="valueEnabled" aria-label="نمایش این بخش" />
        </div>

        <div x-show="valueEnabled" x-transition.opacity class="space-y-5">
                <div>
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">عنوان بخش</label>
                    <input type="text"
                           name="portal_value_title"
                           value="{{ $sectionText('portal_value_title') }}"
                           placeholder="مثال: چرا اشتراک یکجا به‌صرفه‌تر است؟"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all shadow-2xs dark:text-white dark:placeholder-gray-500">
                </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">متن معرفی</label>
                <textarea name="portal_value_text"
                          rows="4"
                          class="w-full rounded-xl border border-gray-200 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700 px-3.5 py-2.5 text-xs sm:text-sm font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all shadow-2xs dark:text-white dark:placeholder-gray-500">{{ $sectionText('portal_value_text') }}</textarea>
            </div>

            <div class="space-y-4">
                <label class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-2">کارت‌های توضیحی</label>
                <template x-for="(item, idx) in valueItems" :key="idx">
                    <div
                        class="p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-850 space-y-3 relative">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-black text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                                <span
                                    class="w-5 h-5 rounded-full bg-indigo-100 dark:bg-indigo-950 flex items-center justify-center text-[10px]"
                                    x-text="idx + 1"></span>
                                <span>کارت</span>
                            </span>
                            <x-ui.delete-button title="حذف این کارت" @confirmed="removeValueItem(idx)" />
                        </div>

                        <input type="text"
                               x-model="item.title"
                               placeholder="عنوان کارت (مثال: دریافت دامنه اختصاصی .ir رایگان)"
                               class="w-full rounded-xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 px-3 py-2 text-xs font-bold text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 dark:text-white">

                        <textarea x-model="item.text"
                                  rows="2"
                                  placeholder="متن کارت..."
                                  class="w-full rounded-xl border border-gray-200 bg-white dark:bg-gray-900 dark:border-gray-700 px-3 py-2 text-xs font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 dark:text-white"></textarea>
                    </div>
                </template>

                <button type="button"
                        @click="addValueItem()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-dashed border-indigo-300 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50/60 dark:hover:bg-indigo-950/40 text-xs font-bold transition-all cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>افزودن کارت جدید</span>
                </button>
            </div>
        </div>
    </x-resellerhub::card>

    {{-- SECTION 7: Checkout Flow & Onboarding Speed --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <span
                    class="text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                    </svg>
                </span>
                <div class="flex items-center gap-1.5 min-w-0">
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۷. فرآیند چک‌اوت و ثبت‌نام
                        سریع</h3>
                    <x-ui.info-tip title="حالت ثبت‌نام و چک‌اوت سریع (Fast-Track)" text="با فعال‌سازی این گزینه، مراحل اختیاری برندینگ از جریان خرید حذف شده و کاربر بلافاصله پس از انتخاب نام سامانه به درگاه هدایت می‌شود و پس از پرداخت مستقیماً وارد پنل آماده خود خواهد شد."/>
                </div>
            </div>
            <x-ui.toggle x-model="checkoutFastTrack" aria-label="حالت ثبت‌نام و چک‌اوت سریع (Fast-Track)" />
        </div>
    </x-resellerhub::card>

</div>
