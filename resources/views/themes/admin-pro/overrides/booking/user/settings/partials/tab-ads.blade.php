<div x-data="adsTabManager()" class="space-y-6">
    <div
        class="{{ $cardClass }} p-4 sm:p-6 flex items-center justify-between gap-3 bg-gradient-to-l from-indigo-50/70 via-white to-white dark:from-indigo-950/30 dark:via-gray-800 dark:to-gray-800">
        <div class="flex items-center gap-3 min-w-0 flex-1">
            <div
                class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl sm:rounded-2xl bg-indigo-600 text-white flex items-center justify-center shadow-md shadow-indigo-500/20 shrink-0">
                <svg class="w-5 h-5 sm:w-6 sm:h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                     stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z"/>
                </svg>
            </div>
            <div class="space-y-1 min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">مدیریت تبلیغات و
                        بنرهای سیستم</h2>
                    <x-ui.badge variant="emerald" size="sm">WebP فعال</x-ui.badge>
                </div>
                <p class="hidden sm:block text-xs text-gray-500 dark:text-gray-400 truncate">
                    تصاویر بارگذاری‌شده به صورت خودکار فشرده‌سازی شده و به فرمت پرسرعت WebP تبدیل می‌شوند.
                </p>
            </div>
        </div>

        @if(auth()->user() && auth()->user()->hasRole('super-admin'))
            <a href="{{ url('/admin/optimizer-report') }}"
               target="_blank"
               title="گزارش بهینه‌ساز"
               aria-label="گزارش بهینه‌ساز"
               class="inline-flex items-center justify-center gap-1.5 h-9 w-9 sm:w-auto sm:px-3.5 rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:border-indigo-200 text-xs font-bold shadow-2xs transition-all active:scale-95 shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                </svg>
                <span class="hidden sm:inline">گزارش بهینه‌ساز</span>
            </a>
        @endif
    </div>

    <x-ui.accordion-card
        title="بنر اختصاصی صفحه {{ $providersLabel }}"
        subtitle="نمایش بنر تبلیغاتی یا اطلاع‌رسانی در بالای هدر صفحه اختصاصی هر {{ $providerLabel }}"
        variant="indigo"
        :open="true"
        bodyClass="p-4 sm:p-6 space-y-6">
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
            </svg>
        </x-slot:icon>
        <x-slot:badge>
            <x-ui.badge x-show="doctorBannerEnabled" variant="emerald" size="sm">فعال</x-ui.badge>
            <x-ui.badge x-show="!doctorBannerEnabled" x-cloak variant="neutral" size="sm">غیرفعال</x-ui.badge>
        </x-slot:badge>
        <x-slot:actions>
            <input type="hidden" name="ads_doctor_enabled" value="0">
            <x-ui.toggle name="ads_doctor_enabled" value="1" x-model="doctorBannerEnabled" color="indigo"/>
        </x-slot:actions>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
            <div
                class="p-5 sm:p-6 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/40 dark:bg-gray-900/30 space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                            <span
                                class="w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 flex items-center justify-center border border-indigo-100 dark:border-indigo-800/50">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                                </svg>
                            </span>
                        <span class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100">تصویر بنر دسکتاپ (اصلی)</span>
                    </div>
                    <x-ui.badge variant="indigo" size="sm">پیشنهاد: ۱۹۲۰×۴۰۰ px</x-ui.badge>
                </div>

                <input type="hidden" name="delete_ads_doctor_desktop_image" :value="deleteDesktopImage ? '1' : '0'">

                {{-- تصویر فعلی ثبت‌شده --}}
                <div x-show="desktopPreviewUrl && !deleteDesktopImage"
                     x-transition
                     class="p-3.5 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 space-y-3 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-400">پیش‌نمایش بنر دسکتاپ فعلی</span>
                        <x-ui.delete-button size="sm" label="حذف بنر" @confirmed="removeDesktopImage()"/>
                    </div>
                    <div
                        class="relative group rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-900">
                        <img :src="desktopPreviewUrl" alt="پیش‌نمایش بنر دسکتاپ"
                             class="w-full h-36 object-cover transition-transform duration-300 group-hover:scale-[1.02]">
                    </div>
                </div>

                {{-- کامپوننت استاندارد آپلود فایل --}}
                <div @change="handleDesktopFile($event, $el)"
                     @file-upload-cleared="removeDesktopImage()">
                    <x-ui.file-upload
                        name="ads_doctor_desktop_image"
                        accept="image/jpeg,image/png,image/webp,image/jpg"
                        hint="تصویر بنر دسکتاپ را اینجا بکشید یا کلیک کنید"
                        maxSize="۵ مگابایت"
                    />
                </div>
            </div>
            <div
                class="p-5 sm:p-6 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/40 dark:bg-gray-900/30 space-y-5">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                            <span
                                class="w-8 h-8 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center border border-purple-100 dark:border-purple-800/50">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                                </svg>
                            </span>
                        <span class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100">تصویر اختصاصی موبایل (اختیاری)</span>
                    </div>
                    <x-ui.badge variant="neutral" size="sm">پیشنهاد: ۱۰۸۰×۶۰۰ px</x-ui.badge>
                </div>

                <input type="hidden" name="delete_ads_doctor_mobile_image" :value="deleteMobileImage ? '1' : '0'">
                <div x-show="mobilePreviewUrl && !deleteMobileImage"
                     x-transition
                     class="p-3.5 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 space-y-3 shadow-2xs">
                    <div class="flex items-center justify-between gap-2">
                        <span
                            class="text-[11px] font-bold text-gray-500 dark:text-gray-400">پیش‌نمایش بنر موبایل فعلی</span>
                        <x-ui.delete-button size="sm" label="حذف بنر" @confirmed="removeMobileImage()"/>
                    </div>
                    <div
                        class="relative group rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-900">
                        <img :src="mobilePreviewUrl" alt="پیش‌نمایش بنر موبایل"
                             class="w-full h-36 object-cover transition-transform duration-300 group-hover:scale-[1.02]">
                    </div>
                </div>

                <div @change="handleMobileFile($event, $el)"
                     @file-upload-cleared="removeMobileImage()">
                    <x-ui.file-upload
                        name="ads_doctor_mobile_image"
                        accept="image/jpeg,image/png,image/webp,image/jpg"
                        hint="تصویر بنر موبایل را اینجا بکشید یا کلیک کنید"
                        maxSize="۵ مگابایت"
                    />
                </div>
            </div>
        </div>

        <div
            class="p-5 sm:p-6 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/50 dark:bg-gray-900/30 space-y-5">
            <h4 class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-200">تنظیمات مقصد، لینک و سئو</h4>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="{{ $labelClass }}">آدرس لینک بنر (URL)</label>
                    <input type="text" name="ads_doctor_link" x-model="doctorBannerLink"
                           class="{{ $inputClass }} text-left dir-ltr"
                           placeholder="https://example.com/promo یا /booking">
                </div>

                <div>
                    <label class="{{ $labelClass }}">متن جایگزین بنر (Alt Text)</label>
                    <input type="text" name="ads_doctor_alt_text" x-model="doctorBannerAlt"
                           class="{{ $inputClass }}"
                           placeholder="مثال: جشنواره خدمات تخصصی کلینیک">
                </div>
            </div>

            <div
                class="flex items-center justify-between gap-3 pt-4 border-t border-gray-200/60 dark:border-gray-700/60">
                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">باز شدن لینک در تب جدید مرورگر</span>
                <div>
                    <input type="hidden" name="ads_doctor_open_new_tab" value="0">
                    <x-ui.toggle name="ads_doctor_open_new_tab" value="1" x-model="doctorBannerOpenNewTab" size="sm"
                                 color="indigo"/>
                </div>
            </div>
        </div>

        <div
            class="p-5 sm:p-6 rounded-2xl border border-indigo-100 dark:border-indigo-900/40 bg-indigo-50/30 dark:bg-indigo-950/20 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <span
                    class="text-xs sm:text-sm font-black text-indigo-900 dark:text-indigo-200">پیش‌نمایش زنده هدر صفحه {{ $providerLabel }}</span>

                <div
                    class="inline-flex items-center p-1 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 text-xs">
                    <button type="button" @click="previewViewport = 'desktop'"
                            :class="previewViewport === 'desktop' ? 'bg-indigo-600 text-white font-bold shadow-2xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                            class="px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer">
                        نمای دسکتاپ
                    </button>
                    <button type="button" @click="previewViewport = 'mobile'"
                            :class="previewViewport === 'mobile' ? 'bg-indigo-600 text-white font-bold shadow-2xs' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                            class="px-3.5 py-1.5 rounded-lg transition-colors cursor-pointer">
                        نمای موبایل
                    </button>
                </div>
            </div>

            <div
                class="p-4 sm:p-5 rounded-2xl bg-slate-900/5 dark:bg-slate-950/60 border border-slate-200/80 dark:border-slate-800 flex justify-center">
                <div :class="previewViewport === 'mobile' ? 'max-w-xs w-full' : 'w-full'"
                     class="transition-all duration-300">
                    <div
                        class="bg-white dark:bg-gray-800 rounded-2xl p-4 shadow-xs border border-gray-200/80 dark:border-gray-700/80 space-y-4">
                        <template
                            x-if="doctorBannerEnabled && (previewViewport === 'mobile' ? ((mobilePreviewUrl && !deleteMobileImage) || (desktopPreviewUrl && !deleteDesktopImage)) : (desktopPreviewUrl && !deleteDesktopImage))">
                            <div
                                class="rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 shadow-2xs relative">
                                <img
                                    :src="previewViewport === 'mobile' ? (mobilePreviewUrl && !deleteMobileImage ? mobilePreviewUrl : desktopPreviewUrl) : desktopPreviewUrl"
                                    :alt="doctorBannerAlt || 'بنر تبلیغاتی'"
                                    class="w-full h-auto max-h-36 object-cover">
                                <template x-if="doctorBannerLink">
                                    <span
                                        class="absolute bottom-2 left-2 px-2 py-0.5 rounded-md bg-black/70 text-[10px] text-white dir-ltr"
                                        x-text="doctorBannerLink"></span>
                                </template>
                            </div>
                        </template>

                        <template
                            x-if="!doctorBannerEnabled || ((previewViewport === 'mobile' ? (!mobilePreviewUrl || deleteMobileImage) && (!desktopPreviewUrl || deleteDesktopImage) : (!desktopPreviewUrl || deleteDesktopImage)))">
                            <div
                                class="p-6 rounded-xl border border-dashed border-gray-300 dark:border-gray-700 text-center text-xs text-gray-400">
                                بنر در صفحه نمایش داده نمی‌شود (غیرفعال است یا تصویری بارگذاری نشده است)
                            </div>
                        </template>

                        <div class="flex items-center gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                            <div
                                class="w-11 h-11 rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs font-black shrink-0">
                                پزشک
                            </div>
                            <div class="space-y-1.5 flex-1">
                                <div class="h-3 w-32 bg-gray-200 dark:bg-gray-700 rounded"></div>
                                <div class="h-2.5 w-20 bg-gray-100 dark:bg-gray-700/50 rounded"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </x-ui.accordion-card>
</div>
