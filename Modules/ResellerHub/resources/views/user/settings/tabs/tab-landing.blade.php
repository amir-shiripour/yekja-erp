@php
    use Modules\ResellerHub\App\Models\ResellerSetting;

    $landingDefaults = ResellerSetting::getDefaultLandingContent();
    $landingFeatures = $settings['landing_features'] ?? null;
    if (!is_array($landingFeatures) || empty($landingFeatures)) {
        $landingFeatures = $landingDefaults['landing_features'];
    }
    $landingFaq = $settings['landing_faq_items'] ?? null;
    if (!is_array($landingFaq) || empty($landingFaq)) {
        $landingFaq = $landingDefaults['landing_faq_items'];
    }
    $landingStats = $settings['landing_stats'] ?? null;
    $landingStats = is_array($landingStats) ? $landingStats : [];
    $landingTestimonials = $settings['landing_testimonials'] ?? null;
    $landingTestimonials = is_array($landingTestimonials) ? $landingTestimonials : [];

    $landingColor = trim((string) ($settings['landing_primary_color'] ?? ''));
    if ($landingColor === '') {
        $landingColor = $brandPrimaryColor ?? '#0ea5e9';
    }

    $landingBadge = $settings['landing_hero_badge'] ?? $landingDefaults['landing_hero_badge'];
    $landingTitle = $settings['landing_hero_title'] ?? $landingDefaults['landing_hero_title'];
    $landingSubtitle = $settings['landing_hero_subtitle'] ?? $landingDefaults['landing_hero_subtitle'];
    $landingAboutTitle = $settings['landing_about_title'] ?? $landingDefaults['landing_about_title'];
    $landingAboutText = $settings['landing_about_text'] ?? $landingDefaults['landing_about_text'];

    $landingShowBooking = isset($settings['landing_show_booking']) ? (bool) $settings['landing_show_booking'] : true;
    $landingShowFeatures = isset($settings['landing_show_features']) ? (bool) $settings['landing_show_features'] : true;
    $landingShowAbout = isset($settings['landing_show_about']) ? (bool) $settings['landing_show_about'] : true;
    $landingShowStats = isset($settings['landing_show_stats']) ? (bool) $settings['landing_show_stats'] : true;
    $landingShowFaq = isset($settings['landing_show_faq']) ? (bool) $settings['landing_show_faq'] : true;
    $landingShowMarket = isset($settings['landing_show_market']) ? (bool) $settings['landing_show_market'] : true;
    $landingShowPortal = isset($settings['landing_show_portal']) ? (bool) $settings['landing_show_portal'] : true;
    $landingShowTestimonials = isset($settings['landing_show_testimonials']) ? (bool) $settings['landing_show_testimonials'] : true;

    $arraySetting = function (string $key, $fallback) use ($settings) {
        $value = $settings[$key] ?? null;
        return is_array($value) && !empty($value) ? $value : $fallback;
    };
    $landingTrustBadges = $arraySetting('landing_hero_trust_badges', $landingDefaults['landing_hero_trust_badges']);
    $landingVisualItems = $arraySetting('landing_hero_visual_items', $landingDefaults['landing_hero_visual_items']);
    $landingComparisonRows = $arraySetting('landing_comparison_rows', $landingDefaults['landing_comparison_rows']);
    $landingSteps = $arraySetting('landing_steps', $landingDefaults['landing_steps']);
    $landingSectionIntros = $arraySetting('landing_section_intros', $landingDefaults['landing_section_intros']);
    foreach ($landingDefaults['landing_section_intros'] as $section => $copy) {
        $landingSectionIntros[$section] = array_merge($copy, is_array($landingSectionIntros[$section] ?? null) ? $landingSectionIntros[$section] : []);
    }

    $landingText = function (string $key) use ($settings, $landingDefaults) {
        return $settings[$key] ?? $landingDefaults[$key];
    };
    $landingBool = function (string $key, bool $default = true) use ($settings) {
        return isset($settings[$key]) ? (bool) $settings[$key] : $default;
    };

    $inputClass = 'w-full px-4 py-3 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-sm focus:ring-4 focus:ring-indigo-500/15 focus:border-indigo-500 transition';
    $labelClass = 'block text-sm font-bold text-gray-700 dark:text-gray-200 mb-2 ms-1';
    $iconOptions = [
        'calendar' => 'تقویم و نوبت',
        'users' => 'مشتریان',
        'shop' => 'فروشگاه',
        'chart' => 'نمودار و مالی',
        'bell' => 'پیامک و یادآوری',
        'shield' => 'امنیت و پشتیبانی',
        'sparkles' => 'عمومی',
        'star' => 'ویژه',
        'clock' => 'زمان و سرعت',
        'wallet' => 'پرداخت',
        'phone' => 'تماس',
    ];
@endphp

<div role="tabpanel"
     id="tabpanel-landing"
     aria-labelledby="tab-landing"
     x-show="activeTab === 'landing'"
     x-cloak
     x-data="{
        landingColor: {{ \Illuminate\Support\Js::from($landingColor) }},
        features: {{ \Illuminate\Support\Js::from($landingFeatures) }},
        stats: {{ \Illuminate\Support\Js::from($landingStats) }},
        faqItems: {{ \Illuminate\Support\Js::from($landingFaq) }},
        testimonials: {{ \Illuminate\Support\Js::from($landingTestimonials) }},
        showBooking: {{ $landingShowBooking ? 'true' : 'false' }},
        showFeatures: {{ $landingShowFeatures ? 'true' : 'false' }},
        showAbout: {{ $landingShowAbout ? 'true' : 'false' }},
        showStats: {{ $landingShowStats ? 'true' : 'false' }},
        showFaq: {{ $landingShowFaq ? 'true' : 'false' }},
        showMarket: {{ $landingShowMarket ? 'true' : 'false' }},
        showPortal: {{ $landingShowPortal ? 'true' : 'false' }},
        showTestimonials: {{ $landingShowTestimonials ? 'true' : 'false' }},
        trustBadges: {{ \Illuminate\Support\Js::from($landingTrustBadges) }},
        visualEnabled: {{ $landingBool('landing_hero_visual_enabled') ? 'true' : 'false' }},
        visualItems: {{ \Illuminate\Support\Js::from($landingVisualItems) }},
        sectionIntros: {{ \Illuminate\Support\Js::from($landingSectionIntros) }},
        showComparison: {{ $landingBool('landing_show_comparison') ? 'true' : 'false' }},
        comparisonRows: {{ \Illuminate\Support\Js::from($landingComparisonRows) }},
        showSteps: {{ $landingBool('landing_show_steps') ? 'true' : 'false' }},
        landingSteps: {{ \Illuminate\Support\Js::from($landingSteps) }},
        showCta: {{ $landingBool('landing_show_cta') ? 'true' : 'false' }},
        showStickyCta: {{ $landingBool('landing_show_sticky_cta') ? 'true' : 'false' }},
        colorPresets: ['#0f766e', '#4f46e5', '#0ea5e9', '#7c3aed', '#dc2626', '#ea580c', '#16a34a', '#334155'],
        addFeature() { this.features.push({ icon: 'sparkles', title: '', text: '' }); },
        removeFeature(i) { this.features.splice(i, 1); },
        addStat() { this.stats.push({ value: '', label: '' }); },
        removeStat(i) { this.stats.splice(i, 1); },
        addFaq() { this.faqItems.push({ q: '', a: '' }); },
        removeFaq(i) { this.faqItems.splice(i, 1); },
        addTestimonial() { this.testimonials.push({ name: '', role: '', text: '' }); },
        removeTestimonial(i) { this.testimonials.splice(i, 1); },
        addTrustBadge() { this.trustBadges.push(''); },
        removeTrustBadge(i) { this.trustBadges.splice(i, 1); },
        addVisualItem() { this.visualItems.push({ label: '', value: '', icon: 'sparkles' }); },
        removeVisualItem(i) { this.visualItems.splice(i, 1); },
        addComparisonRow() { this.comparisonRows.push({ title: '', before: '', after: '' }); },
        removeComparisonRow(i) { this.comparisonRows.splice(i, 1); },
        addLandingStep() { this.landingSteps.push({ title: '', text: '' }); },
        removeLandingStep(i) { this.landingSteps.splice(i, 1); },
     }"
     class="space-y-6 pb-24">

    {{-- Hidden sync fields --}}
    <input type="hidden" name="landing_primary_color" :value="landingColor">
    <input type="hidden" name="landing_features" :value="JSON.stringify(features)">
    <input type="hidden" name="landing_stats" :value="JSON.stringify(stats)">
    <input type="hidden" name="landing_faq_items" :value="JSON.stringify(faqItems)">
    <input type="hidden" name="landing_testimonials" :value="JSON.stringify(testimonials)">
    <input type="hidden" name="landing_show_testimonials" :value="showTestimonials ? '1' : '0'">
    <input type="hidden" name="landing_show_booking" :value="showBooking ? '1' : '0'">
    <input type="hidden" name="landing_show_features" :value="showFeatures ? '1' : '0'">
    <input type="hidden" name="landing_show_about" :value="showAbout ? '1' : '0'">
    <input type="hidden" name="landing_show_stats" :value="showStats ? '1' : '0'">
    <input type="hidden" name="landing_show_faq" :value="showFaq ? '1' : '0'">
    <input type="hidden" name="landing_show_market" :value="showMarket ? '1' : '0'">
    <input type="hidden" name="landing_show_portal" :value="showPortal ? '1' : '0'">
    <input type="hidden" name="landing_hero_trust_badges" :value="JSON.stringify(trustBadges)">
    <input type="hidden" name="landing_hero_visual_enabled" :value="visualEnabled ? '1' : '0'">
    <input type="hidden" name="landing_hero_visual_items" :value="JSON.stringify(visualItems)">
    <input type="hidden" name="landing_section_intros" :value="JSON.stringify(sectionIntros)">
    <input type="hidden" name="landing_show_comparison" :value="showComparison ? '1' : '0'">
    <input type="hidden" name="landing_comparison_rows" :value="JSON.stringify(comparisonRows)">
    <input type="hidden" name="landing_show_steps" :value="showSteps ? '1' : '0'">
    <input type="hidden" name="landing_steps" :value="JSON.stringify(landingSteps)">
    <input type="hidden" name="landing_show_cta" :value="showCta ? '1' : '0'">
    <input type="hidden" name="landing_show_sticky_cta" :value="showStickyCta ? '1' : '0'">

    <x-resellerhub::card
        class="p-4 sm:p-5 bg-gradient-to-r from-indigo-50/80 via-white to-purple-50/60 dark:from-indigo-950/30 dark:via-gray-900 dark:to-purple-950/20 border border-indigo-100 dark:border-indigo-900/50">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-xs">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9-9 9 9M5 10v10a1 1 0 001 1h4v-6h4v6h4a1 1 0 001-1V10"/>
                </svg>
            </div>
            <div class="min-w-0">
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">تنظیمات صفحه اصلی زیرمجموعه‌ها</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                    متن‌ها، رنگ‌بندی، امکانات، آمار و سوالات متداول صفحه اصلی همه زیرمجموعه‌های شما را از اینجا مدیریت کنید.
                    بخش نوبت‌دهی به‌صورت خودکار فقط در زیرمجموعه‌هایی نمایش داده می‌شود که نوبت‌دهی آن‌ها فعال باشد.
                </p>
            </div>
        </div>
    </x-resellerhub::card>

    {{-- 1. Hero & color --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-6">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span class="p-2 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-800/40 rounded-xl shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h10M4 18h6"/>
                </svg>
            </span>
            <div>
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۱. هدر معرفی و رنگ‌بندی</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    در متن‌ها می‌توانید از <code class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800">{brand}</code> استفاده کنید؛ با نام هر زیرمجموعه جایگزین می‌شود.
                </p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="{{ $labelClass }}">بج بالای عنوان اصلی</label>
                <input type="text" name="landing_hero_badge" value="{{ old('landing_hero_badge', $landingBadge) }}" placeholder="مثال: سامانه یکپارچه سرویس‌ها و مدیریت" class="{{ $inputClass }}">
            </div>

            <div>
                <label class="{{ $labelClass }}">رنگ اصلی صفحه اصلی</label>
                <div class="flex items-center gap-3">
                    <input type="color" x-model="landingColor" aria-label="انتخاب رنگ"
                           class="h-12 w-14 shrink-0 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 p-1 cursor-pointer">
                    <input type="text" x-model="landingColor" dir="ltr" placeholder="#0f766e"
                           class="{{ $inputClass }} text-left font-mono">
                </div>
                <div class="mt-2 flex flex-wrap gap-1.5">
                    <template x-for="preset in colorPresets" :key="preset">
                        <button type="button" @click="landingColor = preset"
                                :title="preset" :aria-label="'انتخاب رنگ ' + preset"
                                :style="'background-color:' + preset"
                                class="size-7 rounded-full border-2 border-white shadow-xs ring-1 ring-gray-200 dark:ring-gray-700 transition-transform hover:scale-110"
                                :class="landingColor.toLowerCase() === preset ? 'ring-2 ring-indigo-500' : ''"></button>
                    </template>
                </div>
            </div>

            <div class="md:col-span-2">
                <label class="{{ $labelClass }}">عنوان اصلی (H1)</label>
                <input type="text" name="landing_hero_title" value="{{ old('landing_hero_title', $landingTitle) }}" placeholder="همه سرویس‌های {brand} در یک سامانه" class="{{ $inputClass }}">
            </div>

            <div class="md:col-span-2">
                <label class="{{ $labelClass }}">توضیح کوتاه زیر عنوان</label>
                <textarea name="landing_hero_subtitle" rows="3" class="{{ $inputClass }}">{{ old('landing_hero_subtitle', $landingSubtitle) }}</textarea>
            </div>

            <div>
                <label class="{{ $labelClass }}">پهنای کانتینر صفحه</label>
                <select name="landing_container_width" class="{{ $inputClass }}">
                    @foreach(['standard' => 'استاندارد (پیشنهادی)', 'compact' => 'جمع و جور', 'wide' => 'عریض'] as $value => $optionLabel)
                        <option value="{{ $value }}" @selected(old('landing_container_width', $landingText('landing_container_width')) === $value)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">چیدمان هیرو</label>
                <select name="landing_hero_layout" class="{{ $inputClass }}">
                    @foreach(['split' => 'دو ستونی (متن + تصویر)', 'centered' => 'متمرکز'] as $value => $optionLabel)
                        <option value="{{ $value }}" @selected(old('landing_hero_layout', $landingText('landing_hero_layout')) === $value)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">متن دکمه اصلی هیرو</label>
                <input type="text" name="landing_hero_cta_label" value="{{ old('landing_hero_cta_label', $landingText('landing_hero_cta_label')) }}" placeholder="خالی = متن پیشنهادی ماژول فعال" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">متن دکمه ورود هیرو</label>
                <input type="text" name="landing_hero_login_label" value="{{ old('landing_hero_login_label', $landingText('landing_hero_login_label')) }}" placeholder="خالی = ورود به سامانه" class="{{ $inputClass }}">
            </div>
        </div>

        <div class="pt-4 border-t border-gray-100 dark:border-gray-700/60 space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">نشانههای اعتماد زیر دکمهها</h4>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">متنهای کوتاهی که درست زیر فراخوان اصلی نمایش داده میشوند.</p>
                </div>
                <button type="button" @click="addTrustBadge()" class="px-3 py-2 rounded-xl bg-white border border-indigo-200 text-indigo-600 hover:bg-indigo-50 dark:bg-gray-800 dark:border-indigo-800 dark:text-indigo-300 text-xs font-bold transition-colors cursor-pointer shrink-0">افزودن</button>
            </div>
            <template x-for="(badge, index) in trustBadges" :key="'trust-' + index">
                <div class="flex items-center gap-2">
                    <input type="text" x-model="trustBadges[index]" class="{{ $inputClass }} !py-2" placeholder="مثال: پاسخگویی سریع">
                    <button type="button" @click="removeTrustBadge(index)" title="حذف" class="w-10 h-10 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </template>

            <label class="flex items-center justify-between gap-3 px-3 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 cursor-pointer select-none">
                <span class="text-xs font-bold text-gray-700 dark:text-gray-200">نمایش پانل تصویری هیرو</span>
                <input type="checkbox" x-model="visualEnabled" class="peer sr-only">
                <span class="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 transition-colors peer-checked:bg-indigo-600 dark:bg-gray-700"><span class="absolute top-0.5 right-0.5 size-5 rounded-full bg-white shadow-xs transition-transform" :class="visualEnabled ? 'translate-x-[-20px]' : ''"></span></span>
            </label>
            <div>
                <label class="{{ $labelClass }}">عنوان پانل تصویری</label>
                <input type="text" name="landing_hero_visual_title" value="{{ old('landing_hero_visual_title', $landingText('landing_hero_visual_title')) }}" class="{{ $inputClass }}">
            </div>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">آیتمهای پانل تصویری</h4>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">این باکس به ویجت رزرو سریع تبدیل شده و سرویس‌ها، ارائه‌دهندگان و نزدیک‌ترین زمان‌های خالی را به‌صورت زنده از سامانه می‌خواند؛ فقط عنوان باکس از فیلد بالا قابل تنظیم است.</p>
                </div>
                <button type="button" @click="addVisualItem()" class="px-3 py-2 rounded-xl bg-white border border-indigo-200 text-indigo-600 hover:bg-indigo-50 dark:bg-gray-800 dark:border-indigo-800 dark:text-indigo-300 text-xs font-bold transition-colors cursor-pointer">افزودن مورد</button>
            </div>
            <template x-for="(item, index) in visualItems" :key="'visual-' + index">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 p-3 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60">
                    <div class="sm:col-span-3"><input type="text" x-model="item.icon" placeholder="آیکون" class="{{ $inputClass }} !py-2"></div>
                    <div class="sm:col-span-5"><input type="text" x-model="item.label" placeholder="برچسب" class="{{ $inputClass }} !py-2"></div>
                    <div class="sm:col-span-3"><input type="text" x-model="item.value" placeholder="مقدار" class="{{ $inputClass }} !py-2"></div>
                    <div class="sm:col-span-1"><button type="button" @click="removeVisualItem(index)" title="حذف" class="w-full h-10 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300 flex items-center justify-center"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></div>
                </div>
            </template>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2">
            @foreach([
                ['showBooking', 'landing_show_booking', 'بخش نوبت‌دهی (در صورت فعال بودن)', 'calendar'],
                ['showMarket', 'landing_show_market', 'بخش فروشگاه (در صورت فعال بودن)', 'shop'],
                ['showPortal', 'landing_show_portal', 'بخش پرتال مراجعین', 'shield'],
                ['showFeatures', 'landing_show_features', 'بخش امکانات سامانه', 'sparkles'],
                ['showAbout', 'landing_show_about', 'بخش معرفی مجموعه', 'users'],
                ['showStats', 'landing_show_stats', 'نوار آمار و مزیت‌ها', 'chart'],
                ['showFaq', 'landing_show_faq', 'بخش سوالات متداول', 'bell'],
            ] as [$model, $field, $label])
                <label class="flex items-center justify-between gap-2 px-3 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 cursor-pointer select-none">
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200 leading-5">{{ $label }}</span>
                    <input type="checkbox" x-model="{{ $model }}" class="peer sr-only">
                    <span class="relative h-6 w-11 shrink-0 rounded-full bg-gray-300 transition-colors peer-checked:bg-indigo-600 dark:bg-gray-700">
                        <span class="absolute top-0.5 right-0.5 size-5 rounded-full bg-white shadow-xs transition-transform"
                              :class="{{ $model }} ? 'translate-x-[-20px]' : ''"></span>
                    </span>
                </label>
            @endforeach
        </div>
    </x-resellerhub::card>

    {{-- 2. Features --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div class="flex items-center gap-3">
                <span class="p-2 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-800/40 rounded-xl shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۲. امکانات سامانه</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">کارت‌های معرفی امکانات کلی سامانه در صفحه اصلی</p>
                </div>
            </div>
            <button type="button" @click="addFeature()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                افزودن امکان
            </button>
        </div>

        <div class="space-y-3">
            <template x-if="features.length === 0">
                <p class="text-xs text-gray-500 dark:text-gray-400 text-center py-4">هیچ امکانی ثبت نشده است. با دکمه بالا یک مورد اضافه کنید.</p>
            </template>
            <template x-for="(feature, index) in features" :key="'feature-' + index">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-3 p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60">
                    <div class="md:col-span-2">
                        <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">آیکون</label>
                        <select x-model="feature.icon" class="{{ $inputClass }} !py-2.5">
                            @foreach($iconOptions as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="md:col-span-4">
                        <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">عنوان</label>
                        <input type="text" x-model="feature.title" placeholder="مثال: مدیریت مشتریان" class="{{ $inputClass }} !py-2.5">
                    </div>
                    <div class="md:col-span-5">
                        <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">توضیح کوتاه</label>
                        <input type="text" x-model="feature.text" placeholder="توضیح یک خطی این امکان" class="{{ $inputClass }} !py-2.5">
                    </div>
                    <div class="md:col-span-1 flex items-end">
                        <button type="button" @click="removeFeature(index)" title="حذف"
                                class="w-full h-11 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300 flex items-center justify-center transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </x-resellerhub::card>

    {{-- 3. About & stats --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <span class="p-2 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-800/40 rounded-xl shrink-0">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            </span>
            <div>
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۳. معرفی مجموعه و آمار</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">متن «درباره ما» و نوار آمار کوتاه صفحه اصلی</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="{{ $labelClass }}">عنوان بخش معرفی</label>
                <input type="text" name="landing_about_title" value="{{ old('landing_about_title', $landingAboutTitle) }}" placeholder="معرفی {brand}" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">متن معرفی</label>
                <textarea name="landing_about_text" rows="4" class="{{ $inputClass }}">{{ old('landing_about_text', $landingAboutText) }}</textarea>
            </div>
        </div>

        <div class="pt-2 border-t border-gray-100 dark:border-gray-700/60 space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h4 class="text-xs sm:text-sm font-black text-gray-900 dark:text-white">نوار آمار و مزیت‌ها</h4>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">نوار آمار صفحه به‌صورت زنده از داده‌های واقعی سامانه (تعداد کل سرویس‌های قابل رزرو، تعداد پزشکان فعال و حداقل هزینه سرویس‌ها) محاسبه و نمایش داده می‌شود.</p>
                </div>
                <button type="button" @click="addStat()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white border border-indigo-200 text-indigo-600 hover:bg-indigo-50 dark:bg-gray-800 dark:border-indigo-800 dark:text-indigo-300 text-xs font-bold transition-colors cursor-pointer shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    افزودن مورد
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <template x-for="(stat, index) in stats" :key="'stat-' + index">
                    <div class="flex items-end gap-2 p-3 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60">
                        <div class="w-28">
                            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">مقدار</label>
                            <input type="text" x-model="stat.value" placeholder="+۱۰۰" class="{{ $inputClass }} !py-2">
                        </div>
                        <div class="flex-1">
                            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">برچسب</label>
                            <input type="text" x-model="stat.label" placeholder="مشتری راضی" class="{{ $inputClass }} !py-2">
                        </div>
                        <button type="button" @click="removeStat(index)" title="حذف"
                                class="w-10 h-10 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                </template>
            </div>
        </div>
    </x-resellerhub::card>

    {{-- 4. FAQ --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div class="flex items-center gap-3">
                <span class="p-2 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-800/40 rounded-xl shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۴. سوالات متداول</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">پرسش و پاسخ‌های نمایش‌داده‌شده در صفحه اصلی</p>
                </div>
            </div>
            <button type="button" @click="addFaq()"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                افزودن سوال
            </button>
        </div>

        <div class="space-y-3">
            <template x-if="faqItems.length === 0">
                <p class="text-xs text-gray-500 dark:text-gray-400 text-center py-4">سوالی ثبت نشده است.</p>
            </template>
            <template x-for="(item, index) in faqItems" :key="'faq-' + index">
                <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60 space-y-2.5">
                    <div class="flex items-start gap-2">
                        <input type="text" x-model="item.q" placeholder="متن سوال" class="{{ $inputClass }} !py-2.5">
                        <button type="button" @click="removeFaq(index)" title="حذف"
                                class="w-10 h-10 mt-0.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300 flex items-center justify-center shrink-0 transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <textarea x-model="item.a" rows="2" placeholder="متن پاسخ" class="{{ $inputClass }} !py-2.5"></textarea>
                </div>
            </template>
        </div>
    </x-resellerhub::card>

    {{-- 5. Section copy --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۵. متون سکشنها</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">عنوان، توضیح کوتاه و برچسب بالای هر سکشن لندینگ را از اینجا کنترل کنید. خالی گذاشتن هر فیلد، متن پیشفرض را نمایش میدهد.</p>
        </div>
        @php
            $sectionLabels = [
                'booking' => 'رزرو و سرویس‌ها',
                'features' => 'امکانات سامانه',
                'faq' => 'سوالات متداول',
                'contact' => 'درباره و تماس',
                'comparison' => 'مقایسه',
                'steps' => 'مراحل رزرو',
                'cta' => 'فراخوان نهایی',
                'portal' => 'پرتال مراجعین',
                'market' => 'فروشگاه',
            ];
        @endphp
        <div class="space-y-4">
            @foreach($landingSectionIntros as $section => $copy)
                <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60 space-y-3">
                    <h4 class="text-xs font-black text-indigo-600 dark:text-indigo-300">{{ $sectionLabels[$section] ?? $section }}</h4>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">برچسب بالای عنوان</label>
                            <input type="text" x-model="sectionIntros['{{ $section }}'].eyebrow" class="{{ $inputClass }} !py-2.5" placeholder="مثال: شروع سریع">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">عنوان سکشن</label>
                            <input type="text" x-model="sectionIntros['{{ $section }}'].title" class="{{ $inputClass }} !py-2.5" placeholder="عنوان اصلی سکشن">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">توضیح کوتاه</label>
                            <input type="text" x-model="sectionIntros['{{ $section }}'].subtitle" class="{{ $inputClass }} !py-2.5" placeholder="یک جمله توضیحی">
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-resellerhub::card>

    {{-- 6. Comparison --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div>
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۶. جدول مقایسه</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">نشان دهید کارها با سامانه چقدر سادهتر میشوند.</p>
            </div>
            <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 cursor-pointer select-none">
                <input type="checkbox" x-model="showComparison" class="peer sr-only">
                <span class="relative h-6 w-11 rounded-full bg-gray-300 transition-colors peer-checked:bg-indigo-600 dark:bg-gray-700"><span class="absolute top-0.5 right-0.5 size-5 rounded-full bg-white transition-transform" :class="showComparison ? 'translate-x-[-20px]' : ''"></span></span>
                <span class="text-xs font-bold text-gray-700 dark:text-gray-200">نمایش مقایسه</span>
            </label>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="{{ $labelClass }}">عنوان ستون اول</label>
                <input type="text" name="landing_comparison_before_title" value="{{ old('landing_comparison_before_title', $landingText('landing_comparison_before_title')) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">عنوان ستون دوم</label>
                <input type="text" name="landing_comparison_after_title" value="{{ old('landing_comparison_after_title', $landingText('landing_comparison_after_title')) }}" class="{{ $inputClass }}">
            </div>
        </div>
        <div class="flex items-center justify-between gap-3">
            <h4 class="text-xs font-black text-gray-900 dark:text-white">ردیفهای مقایسه</h4>
            <button type="button" @click="addComparisonRow()" class="px-3 py-2 rounded-xl bg-white border border-indigo-200 text-indigo-600 hover:bg-indigo-50 dark:bg-gray-800 dark:border-indigo-800 dark:text-indigo-300 text-xs font-bold transition-colors cursor-pointer">افزودن ردیف</button>
        </div>
        <template x-for="(row, index) in comparisonRows" :key="'compare-' + index">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2 p-3 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60">
                <div class="md:col-span-3"><input type="text" x-model="row.title" placeholder="نام امکان" class="{{ $inputClass }} !py-2"></div>
                <div class="md:col-span-4"><input type="text" x-model="row.before" placeholder="روش معمولی" class="{{ $inputClass }} !py-2"></div>
                <div class="md:col-span-4"><input type="text" x-model="row.after" placeholder="با سامانه" class="{{ $inputClass }} !py-2"></div>
                <div class="md:col-span-1"><button type="button" @click="removeComparisonRow(index)" title="حذف" class="w-full h-10 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300 flex items-center justify-center"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></div>
            </div>
        </template>
    </x-resellerhub::card>

    {{-- 7. Steps --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div>
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۷. مراحل استفاده</h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">مسیر ساده رزرو را به صورت شمارهدار نمایش میدهد.</p>
            </div>
            <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 cursor-pointer select-none">
                <input type="checkbox" x-model="showSteps" class="peer sr-only">
                <span class="relative h-6 w-11 rounded-full bg-gray-300 transition-colors peer-checked:bg-indigo-600 dark:bg-gray-700"><span class="absolute top-0.5 right-0.5 size-5 rounded-full bg-white transition-transform" :class="showSteps ? 'translate-x-[-20px]' : ''"></span></span>
                <span class="text-xs font-bold text-gray-700 dark:text-gray-200">نمایش مراحل</span>
            </label>
        </div>
        <div class="flex items-center justify-between gap-3">
            <h4 class="text-xs font-black text-gray-900 dark:text-white">گامها</h4>
            <button type="button" @click="addLandingStep()" class="px-3 py-2 rounded-xl bg-white border border-indigo-200 text-indigo-600 hover:bg-indigo-50 dark:bg-gray-800 dark:border-indigo-800 dark:text-indigo-300 text-xs font-bold transition-colors cursor-pointer">افزودن گام</button>
        </div>
        <template x-for="(step, index) in landingSteps" :key="'step-' + index">
            <div class="flex items-start gap-2 p-3 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60">
                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-indigo-600 text-white text-xs font-black" x-text="index + 1"></span>
                <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <input type="text" x-model="step.title" placeholder="عنوان گام" class="{{ $inputClass }} !py-2">
                    <input type="text" x-model="step.text" placeholder="توضیح گام" class="{{ $inputClass }} !py-2">
                </div>
                <button type="button" @click="removeLandingStep(index)" title="حذف" class="w-10 h-10 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300 flex items-center justify-center shrink-0"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
            </div>
        </template>
    </x-resellerhub::card>

    {{-- 8. Final CTA + sticky CTA --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۸. فراخوان نهایی و نوار موبایل</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">متنها و نمایش دکمههای انتهای صفحه و نوار چسبنده موبایل.</p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <label class="flex items-center gap-2 px-3 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 cursor-pointer select-none">
                <input type="checkbox" x-model="showCta" class="peer sr-only">
                <span class="relative h-6 w-11 rounded-full bg-gray-300 transition-colors peer-checked:bg-indigo-600 dark:bg-gray-700"><span class="absolute top-0.5 right-0.5 size-5 rounded-full bg-white transition-transform" :class="showCta ? 'translate-x-[-20px]' : ''"></span></span>
                <span class="text-xs font-bold text-gray-700 dark:text-gray-200">نمایش سکشن فراخوان</span>
            </label>
            <label class="flex items-center gap-2 px-3 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 cursor-pointer select-none">
                <input type="checkbox" x-model="showStickyCta" class="peer sr-only">
                <span class="relative h-6 w-11 rounded-full bg-gray-300 transition-colors peer-checked:bg-indigo-600 dark:bg-gray-700"><span class="absolute top-0.5 right-0.5 size-5 rounded-full bg-white transition-transform" :class="showStickyCta ? 'translate-x-[-20px]' : ''"></span></span>
                <span class="text-xs font-bold text-gray-700 dark:text-gray-200">نوار چسبنده موبایل</span>
            </label>
            <div>
                <label class="{{ $labelClass }}">رنگ سکشن فراخوان</label>
                <select name="landing_cta_tone" class="{{ $inputClass }}">
                    @foreach(['dark' => 'تیره', 'tint' => 'روشن و رنگی'] as $value => $optionLabel)
                        <option value="{{ $value }}" @selected(old('landing_cta_tone', $landingText('landing_cta_tone')) === $value)>{{ $optionLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $labelClass }}">متن دکمه اصلی انتها</label>
                <input type="text" name="landing_cta_primary_label" value="{{ old('landing_cta_primary_label', $landingText('landing_cta_primary_label')) }}" placeholder="خالی = متن پیشنهادی ماژول فعال" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">متن دکمه ورود انتها</label>
                <input type="text" name="landing_cta_secondary_label" value="{{ old('landing_cta_secondary_label', $landingText('landing_cta_secondary_label')) }}" placeholder="خالی = ورود به سامانه" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">متن نوار چسبنده موبایل</label>
                <input type="text" name="landing_sticky_cta_label" value="{{ old('landing_sticky_cta_label', $landingText('landing_sticky_cta_label')) }}" placeholder="خالی = پیش‌فرض ماژول فعال" class="{{ $inputClass }}">
            </div>
        </div>
    </x-resellerhub::card>

    {{-- 9. SEO and contact meta --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۹. سئو و اطلاعات تماس</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">متادیتای صفحه و ساعات پاسخگویی که در بخش پایانی نمایش داده میشود.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
                <label class="{{ $labelClass }}">توضیح متا (Meta description)</label>
                <textarea name="landing_meta_description" rows="3" class="{{ $inputClass }}">{{ old('landing_meta_description', $landingText('landing_meta_description')) }}</textarea>
            </div>
            <div>
                <label class="{{ $labelClass }}">عنوان Open Graph</label>
                <input type="text" name="landing_og_title" value="{{ old('landing_og_title', $landingText('landing_og_title')) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">توضیح Open Graph</label>
                <input type="text" name="landing_og_description" value="{{ old('landing_og_description', $landingText('landing_og_description')) }}" class="{{ $inputClass }}">
            </div>
            <div>
                <label class="{{ $labelClass }}">ساعات پاسخگویی</label>
                <input type="text" name="landing_contact_hours" value="{{ old('landing_contact_hours', $landingText('landing_contact_hours')) }}" placeholder="خالی = ساعات کاری واقعی از برنامه زمانی رزرو سامانه" class="{{ $inputClass }}">
            </div>
        </div>
    </x-resellerhub::card>

    {{-- 10. Testimonials --}}
    <x-resellerhub::card class="p-4 sm:p-6 md:p-8 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
            <div class="flex items-center gap-3">
                <span class="p-2 bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-200/50 dark:border-indigo-800/40 rounded-xl shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                    </svg>
                </span>
                <div>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">۱۰. نظرات مراجعین</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">نقلقولهای مشتریان برای بخش نظرات صفحه اصلی. خالی بگذارید تا بخش نمایش داده نشود.</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <label class="flex items-center gap-2 px-3 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 cursor-pointer select-none">
                    <input type="checkbox" x-model="showTestimonials" class="peer sr-only">
                    <span class="relative h-6 w-11 rounded-full bg-gray-300 transition-colors peer-checked:bg-indigo-600 dark:bg-gray-700"><span class="absolute top-0.5 right-0.5 size-5 rounded-full bg-white transition-transform" :class="showTestimonials ? 'translate-x-[-20px]' : ''"></span></span>
                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200">نمایش نظرات</span>
                </label>
                <button type="button" @click="addTestimonial()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-colors cursor-pointer">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    افزودن نظر
                </button>
            </div>
        </div>

        <div class="space-y-3">
            <template x-if="testimonials.length === 0">
                <p class="text-xs text-gray-500 dark:text-gray-400 text-center py-4">نظری ثبت نشده است. با دکمه بالا یک مورد اضافه کنید.</p>
            </template>
            <template x-for="(item, index) in testimonials" :key="'testimonial-' + index">
                <div class="p-4 rounded-2xl bg-gray-50 dark:bg-gray-900/60 border border-gray-100 dark:border-gray-700/60 space-y-2.5">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">نام مشتری</label>
                            <input type="text" x-model="item.name" placeholder="مثال: سارا محمدی" class="{{ $inputClass }} !py-2.5">
                        </div>
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">نقش / سمت</label>
                            <input type="text" x-model="item.role" placeholder="مثال: مراجعهکننده" class="{{ $inputClass }} !py-2.5">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">امتیاز (۱ تا ۵)</label>
                            <input type="number" x-model="item.rating" min="1" max="5" placeholder="5" class="{{ $inputClass }} !py-2.5">
                        </div>
                        <div class="sm:col-span-1 flex items-end">
                            <button type="button" @click="removeTestimonial(index)" title="حذف"
                                    class="w-full h-10 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:text-rose-300 flex items-center justify-center transition-colors cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">متن نظر</label>
                        <textarea x-model="item.text" rows="2" placeholder="متن نظر مشتری..." class="{{ $inputClass }} !py-2.5"></textarea>
                    </div>
                </div>
            </template>
        </div>
    </x-resellerhub::card>
</div>
