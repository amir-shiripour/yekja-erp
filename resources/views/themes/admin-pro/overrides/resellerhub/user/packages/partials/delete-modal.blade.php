<x-ui.modal show="deleteModalOpen" close="closeDeleteModal()" max-width="max-w-md"
            @keydown.escape.window="closeDeleteModal()" role="dialog" aria-modal="true" dir="rtl">

    {{-- STATE 1: SERVER ERROR OR BLOCKED REASON --}}
    <template x-if="deleteErrorMsg">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </span>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">عدم امکان انجام عملیات</h3>
                </div>
                <button type="button" @click="closeDeleteModal()" aria-label="بستن"
                        class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div class="p-4 rounded-2xl bg-rose-50/70 dark:bg-rose-950/20 text-xs sm:text-sm text-rose-900 dark:text-rose-200 text-start leading-relaxed font-medium"
                 x-text="deleteErrorMsg"></div>
            <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button" @click="closeDeleteModal()"
                        class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                    متوجه شدم
                </button>
            </div>
        </div>
    </template>

    {{-- STATE 2: BLOCKED DUE TO ACTIVE TENANTS --}}
    <template x-if="!deleteErrorMsg && (packageToDelete?.tenants_count > 0)">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                        </svg>
                    </span>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">امکان حذف این پکیج وجود ندارد</h3>
                </div>
                <button type="button" @click="closeDeleteModal()" aria-label="بستن"
                        class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-900/40 flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white min-w-0" x-text="'«' + (packageToDelete?.name || '') + '»'"></div>
                <x-ui.badge variant="warning" class="shrink-0 whitespace-nowrap"><span x-text="faNum(packageToDelete?.tenants_count || 0) + ' سامانه فعال متصل'"></span></x-ui.badge>
            </div>

            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                پکیج <span class="font-bold text-gray-900 dark:text-white" x-text="'«' + (packageToDelete?.name || '') + '»'"></span> در حال حاضر دارای
                <span class="font-black text-amber-700 dark:text-amber-300" x-text="faNum(packageToDelete?.tenants_count || 0) + ' سامانه فعال'"></span> است.
            </p>

            <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/20 text-xs text-amber-900 dark:text-amber-200 text-start leading-relaxed space-y-1.5">
                <div class="font-bold flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span>راهکار ایمن پیشنهادی:</span>
                </div>
                <p>جهت جلوگیری از قطع دسترسی و اختلال در عملکرد مشتریان، امکان حذف فیزیکی وجود ندارد؛ اما
                    می‌توانید این پکیج را به حالت <strong>غیرفعال</strong> تغییر دهید تا از لیست سفارشات جدید
                    خارج شود و مشتریان قبلی بدون تغییر به کار خود ادامه دهند.</p>
            </div>

            <div class="pt-4 space-y-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <template x-if="packageToDelete?.is_active">
                    <button type="button" @click="closeDeleteModal(); openStatusModal(packageToDelete)"
                            class="w-full h-11 px-5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-bold transition-colors cursor-pointer flex items-center justify-center gap-2">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>غیرفعال‌سازی سریع این پکیج (پیشنهادی)</span>
                    </button>
                </template>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button" @click="closeDeleteModal()"
                            class="h-11 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                        انصراف
                    </button>
                    <a :href="'{{ route('reseller.packages.edit', '__PKG__') }}'.replace('__PKG__', packageToDelete?.id)"
                       class="h-11 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer flex items-center justify-center gap-1.5">
                        <svg class="w-4 h-4 text-gray-500 dark:text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                        </svg>
                        <span>ویرایش پکیج</span>
                    </a>
                </div>
            </div>
        </div>
    </template>

    {{-- STATE 3: CONFIRM DELETE (WHEN ZERO TENANTS) --}}
    <template x-if="!deleteErrorMsg && !(packageToDelete?.tenants_count > 0)">
        <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </span>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">تأیید حذف پکیج ماژول</h3>
                </div>
                <button type="button" @click="closeDeleteModal()" :disabled="isDeleting" aria-label="بستن"
                        class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <p class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 leading-relaxed">
                آیا از حذف پکیج <span class="font-bold text-gray-900 dark:text-white" x-text="'«' + (packageToDelete?.name || '') + '»'"></span> اطمینان
                دارید؟
            </p>

            <div class="p-3.5 rounded-2xl bg-gray-50 dark:bg-gray-900/40 text-start">
                <div class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white break-words" x-text="packageToDelete?.name"></div>
                <div class="text-xs text-gray-400 mt-0.5"
                     x-text="faNum(packageToDelete?.modules_count ?? (packageToDelete?.modules?.length || 0)) + ' ماژول فعال در این پکیج'"></div>
            </div>

            <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                این پکیج فاقد سامانه فعال متصل است و پس از حذف، از لیست پکیج‌های شما خارج خواهد شد.
            </p>

            <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
                <button type="button" @click="closeDeleteModal()" :disabled="isDeleting"
                        class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer disabled:opacity-50">
                    انصراف
                </button>
                <button type="button" @click="confirmDelete()" :disabled="isDeleting"
                        class="w-full sm:w-auto h-11 px-6 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs sm:text-sm font-bold transition-colors cursor-pointer flex items-center justify-center gap-2 disabled:opacity-50">
                    <template x-if="isDeleting">
                        <svg class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <template x-if="!isDeleting">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                        </svg>
                    </template>
                    <span>بله، پکیج حذف شود</span>
                </button>
            </div>
        </div>
    </template>
</x-ui.modal>
