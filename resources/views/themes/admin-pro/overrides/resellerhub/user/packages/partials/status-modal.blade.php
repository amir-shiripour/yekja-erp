<x-ui.modal show="statusModalOpen" close="closeStatusModal()" max-width="max-w-md"
            @keydown.escape.window="closeStatusModal()" role="dialog" aria-modal="true" dir="rtl">

    {{-- ERROR STATE --}}
    <template x-if="statusErrorMsg">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </span>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">خطا در تغییر وضعیت</h3>
                </div>
                <button type="button" @click="closeStatusModal()" aria-label="بستن"
                        class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-4 rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 text-xs sm:text-sm text-rose-900 dark:text-rose-200 text-start leading-relaxed font-medium"
                 x-text="statusErrorMsg"></div>
            <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button" @click="closeStatusModal()"
                        class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                    متوجه شدم
                </button>
            </div>
        </div>
    </template>

    {{-- CONFIRM TOGGLE STATUS FORM --}}
    <template x-if="!statusErrorMsg && packageToToggle">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
                          :class="packageToToggle.is_active ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400' : 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400'">
                        <template x-if="packageToToggle.is_active">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </template>
                        <template x-if="!packageToToggle.is_active">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </template>
                    </span>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                        x-text="packageToToggle.is_active ? 'تأیید غیرفعال‌سازی پکیج' : 'تأیید فعال‌سازی پکیج'"></h3>
                </div>
                <button type="button" @click="closeStatusModal()" aria-label="بستن"
                        class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Target Item Preview --}}
            <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-900/40 text-start">
                <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white" x-text="'«' + (packageToToggle.name || '') + '»'"></div>
                <div class="flex items-center gap-2 flex-wrap mt-0.5 text-xs text-gray-400">
                    <span x-text="faNum(packageToToggle.modules_count ?? (packageToToggle.modules?.length || 0)) + ' ماژول'"></span>
                    <span class="font-semibold text-gray-600 dark:text-gray-300"
                          x-text="faNum(packageToToggle.tenants_count || 0) + ' سامانه متصل'"></span>
                </div>
            </div>

            {{-- Explanatory Notice --}}
            <div>
                <template x-if="packageToToggle.is_active">
                    <div class="p-3.5 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 text-xs text-amber-900 dark:text-amber-200 text-start leading-relaxed space-y-1.5">
                        <div class="font-bold flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>نحوه عملکرد پس از غیرفعال‌سازی:</span>
                        </div>
                        <p>این پکیج از لیست خرید و سفارش‌گذاری برای مشتریان جدید خارج می‌شود؛ اما <strong>هیچ‌گونه
                                آسیبی به سامانه‌های متصل قبلی وارد نخواهد شد</strong> و مشتریان فعلی همچنان با
                            دسترسی‌های قبلی به کار خود ادامه می‌دهند.</p>
                    </div>
                </template>

                <template x-if="!packageToToggle.is_active">
                    <div class="p-3.5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-950/20 text-xs text-emerald-900 dark:text-emerald-200 text-start leading-relaxed space-y-1.5">
                        <div class="font-bold flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span>نحوه عملکرد پس از فعال‌سازی:</span>
                        </div>
                        <p>این پکیج مجدداً در دسترس خریداران قرار گرفته و در فهرست سفارش‌گذاری و ساخت فوری CRM
                            نمایش داده خواهد شد.</p>
                    </div>
                </template>
            </div>

            {{-- Footer --}}
            <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button" @click="closeStatusModal()" :disabled="isTogglingStatus"
                        class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer disabled:opacity-50">
                    انصراف
                </button>
                <button type="button" @click="confirmToggleStatus()" :disabled="isTogglingStatus"
                        :class="packageToToggle.is_active ? 'bg-amber-500 hover:bg-amber-600' : 'bg-emerald-600 hover:bg-emerald-700'"
                        class="w-full sm:w-auto h-11 px-6 rounded-xl text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2 disabled:opacity-50">
                    <template x-if="isTogglingStatus">
                        <svg class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <span x-text="packageToToggle.is_active ? 'بله، غیرفعال شود' : 'بله، فعال شود'"></span>
                </button>
            </div>
        </div>
    </template>
</x-ui.modal>
