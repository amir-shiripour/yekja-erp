<div x-show="suspendModalOpen"
     x-cloak
     class="fixed inset-0 z-[9999] overflow-y-auto"
     style="display: none;"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0">
    <div class="flex items-end sm:items-center justify-center min-h-dvh p-0 sm:p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs transition-opacity"
             @click="!loading && closeModal()"></div>

        <div
            class="max-sm:fixed max-sm:inset-x-0 max-sm:bottom-0 max-sm:max-w-none sm:relative bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl max-h-[90vh] overflow-y-auto shadow-2xl transform transition-all max-w-md w-full z-10 border border-gray-100 dark:border-gray-700 p-5 sm:p-6 space-y-4 text-center">

            {{-- Dynamic Icon Badge --}}
            <div
                class="w-12 h-12 mx-auto rounded-2xl border flex items-center justify-center transition-colors duration-300 shadow-2xs"
                :class="selectedTenant.suspended ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border-emerald-100 dark:border-emerald-800/50' : 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 border-amber-100 dark:border-amber-800/50'">
                <template x-if="selectedTenant.suspended">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                    </svg>
                </template>
                <template x-if="!selectedTenant.suspended">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zM10 7a2 2 0 114 0v4h-4V7z"/>
                    </svg>
                </template>
            </div>

            {{-- Title & Body --}}
            <div class="space-y-1.5">
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                    x-text="selectedTenant.suspended ? ('رفع مسدودیت سامانه CRM ' + (selectedTenant.name || '')) : ('مسدودسازی سامانه CRM ' + (selectedTenant.name || ''))"></h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed"
                   x-text="selectedTenant.suspended ? 'با رفع مسدودیت، دسترسی کاربران و مشتریان به این سامانه CRM و سابدامین اختصاصی مجدداً فعال خواهد شد.' : 'با مسدود شدن (Suspend)، دسترسی کاربران به این سامانه CRM موقتاً قطع شده و امکان ورود به پنل را نخواهند داشت.'"></p>
            </div>

            {{-- Tenant Details Card --}}
            <div
                class="p-4 rounded-2xl bg-gray-50/60 dark:bg-gray-900/35 border border-gray-200/80 dark:border-gray-700/60 text-xs space-y-2.5 text-start">
                <div class="flex justify-between items-center">
                    <span class="text-gray-500 dark:text-gray-400 font-bold">نام کسب‌وکار:</span>
                    <span class="font-black text-gray-800 dark:text-gray-200"
                          x-text="selectedTenant.name || '—'"></span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-500 dark:text-gray-400 font-bold">آدرس سابدامین:</span>
                    <span class="font-black text-indigo-600 dark:text-indigo-400" dir="ltr"
                          x-text="selectedTenant.subdomain || '—'"></span>
                </div>
            </div>

            {{-- Modal Action Buttons --}}
            <div class="flex items-center justify-center gap-2 pt-4 border-t border-gray-100 dark:border-gray-700">
                <button type="button" @click="closeModal()" :disabled="loading"
                        class="px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600 text-xs font-bold transition-colors w-1/2 flex items-center justify-center cursor-pointer disabled:opacity-50">
                    انصراف
                </button>
                <button type="button" @click="confirmSuspend()" :disabled="loading"
                        :class="selectedTenant.suspended ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amber-600 hover:bg-amber-700'"
                        class="px-4 py-2.5 rounded-xl text-white text-xs font-bold transition-colors shadow-xs active:scale-95 flex items-center justify-center gap-2 w-1/2 disabled:opacity-50 cursor-pointer">
                    <template x-if="loading">
                        <svg class="animate-spin w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                    </template>
                    <template x-if="!loading && selectedTenant.suspended">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                        </svg>
                    </template>
                    <template x-if="!loading && !selectedTenant.suspended">
                        <svg class="w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zM10 7a2 2 0 114 0v4h-4V7z"/>
                        </svg>
                    </template>
                    <span
                        x-text="loading ? 'در حال پردازش...' : (selectedTenant.suspended ? 'تایید و فعال‌سازی' : 'تایید و مسدودسازی')"></span>
                </button>
            </div>
        </div>
    </div>
</div>
