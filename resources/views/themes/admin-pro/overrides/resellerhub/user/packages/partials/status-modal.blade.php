<x-ui.modal show="statusModalOpen" close="closeStatusModal()" max-width="max-w-md"
            @keydown.escape.window="closeStatusModal()" role="dialog" aria-modal="true" aria-labelledby="package-status-title" dir="rtl">
    <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
        <div class="flex items-start gap-2.5 min-w-0">
            <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"
                 :class="statusErrorMsg ? 'text-rose-600 dark:text-rose-400' : (packageToToggle?.is_active ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400')">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z" x-show="!statusErrorMsg && packageToToggle?.is_active"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" x-show="!statusErrorMsg && !packageToToggle?.is_active"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" x-show="statusErrorMsg"/>
            </svg>
            <h3 id="package-status-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                x-text="statusErrorMsg ? 'خطا در تغییر وضعیت' : (packageToToggle?.is_active ? 'تأیید غیرفعال‌سازی پکیج' : 'تأیید فعال‌سازی پکیج')"></h3>
        </div>
        <button type="button" @click="closeStatusModal()" :disabled="isTogglingStatus" aria-label="بستن"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0 disabled:opacity-50">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- ERROR STATE --}}
    <template x-if="statusErrorMsg">
        <div class="space-y-4 mb-0!">
            <x-ui.alert variant="error" class="rounded-xl! border-none!"><span x-text="statusErrorMsg"></span></x-ui.alert>
            <x-ui.link-button tone="gray" :arrow="false" class="w-full justify-center py-2.5!" x-on:click="closeStatusModal()">متوجه شدم</x-ui.link-button>
        </div>
    </template>

    {{-- CONFIRM TOGGLE STATUS --}}
    <template x-if="!statusErrorMsg && packageToToggle">
        <div class="space-y-4 mb-0!">
            <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 text-start">
                <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white break-words" x-text="packageToToggle.name"></div>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                    <span x-text="faNum(packageToToggle.modules_count ?? (packageToToggle.modules?.length || 0)) + ' ماژول'"></span>
                    <span x-text="faNum(packageToToggle.tenants_count || 0) + ' سامانه متصل'"></span>
                </div>
            </div>

            <template x-if="packageToToggle.is_active">
                <div class="space-y-2">
                    <h4 class="flex items-center gap-2 text-sm font-black text-amber-700 dark:text-amber-400">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        نحوه عملکرد پس از غیرفعال‌سازی:
                    </h4>
                    <p class="text-xs text-gray-600 dark:text-gray-300 leading-6">این پکیج از لیست خرید و سفارش‌گذاری برای مشتریان جدید خارج می‌شود؛ اما <strong>هیچ‌گونه آسیبی به سامانه‌های متصل قبلی وارد نخواهد شد</strong> و مشتریان فعلی همچنان با دسترسی‌های قبلی به کار خود ادامه می‌دهند.</p>
                </div>
            </template>
            <template x-if="!packageToToggle.is_active">
                <div class="space-y-2">
                    <h4 class="flex items-center gap-2 text-sm font-black text-emerald-700 dark:text-emerald-400">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        نحوه عملکرد پس از فعال‌سازی:
                    </h4>
                    <p class="text-xs text-gray-600 dark:text-gray-300 leading-6">این پکیج مجدداً در دسترس خریداران قرار گرفته و در فهرست سفارش‌گذاری و ساخت فوری CRM نمایش داده خواهد شد.</p>
                </div>
            </template>

            <div class="flex items-center gap-2 [&>*]:flex-1 [&>*]:justify-center [&>*]:py-2.5!">
                <x-ui.link-button tone="gray" :arrow="false" x-on:click="closeStatusModal()" x-bind:disabled="isTogglingStatus">انصراف</x-ui.link-button>
                <button type="button" @click="confirmToggleStatus()" :disabled="isTogglingStatus" data-prevent-double-click
                        :class="packageToToggle.is_active ? 'bg-amber-700 hover:bg-amber-800' : 'bg-emerald-600 hover:bg-emerald-700'"
                        class="inline-flex items-center gap-2 px-3 rounded-xl text-white text-xs font-bold shadow-xs transition-colors cursor-pointer disabled:opacity-60">
                    <svg x-show="isTogglingStatus" class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span x-text="packageToToggle.is_active ? 'بله، غیرفعال شود' : 'بله، فعال شود'"></span>
                </button>
            </div>
        </div>
    </template>
</x-ui.modal>
