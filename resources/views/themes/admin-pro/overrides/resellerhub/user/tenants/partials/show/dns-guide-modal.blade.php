<x-ui.modal show="dnsModalOpen" close="dnsModalOpen = false" max-width="max-w-lg" panel-class="text-start"
            role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-center gap-3">
            <span
                class="text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                </svg>
            </span>
            <div>
                <div class="flex items-center gap-1.5">
                    <h3 id="modal-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white">راهنمای اتصال CNAME دامنه
                        اختصاصی</h3>
                    <x-ui.info-tip title="راهنمای اتصال" text-expr="'تنظیمات اتصال دامنه ' + customDomain" />
                </div>
            </div>
        </div>
        <button type="button" @click="dnsModalOpen = false"
                class="p-1 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer"
                aria-label="بستن">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
        جهت فعال‌سازی این دامنه اختصاصی برای مشتری، کافی است یک رکورد CNAME در سامانه مدیریت DNS دامنه
        (مانند Cloudflare، ابرآروان یا کنترل‌پنل دامنه) ثبت نمایید:
    </p>

    <div class="space-y-3">
        <div
            class="space-y-2">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                <div
                    class="p-2.5 bg-gray-50 dark:bg-gray-900/50 rounded-xl flex items-center gap-2 justify-between md:flex-col md:items-start">
                    <span class="text-xs text-gray-400 block">نوع رکورد / Record Type</span>
                    <span class="font-bold text-indigo-600 dark:text-indigo-400 text-xs">CNAME</span>
                </div>
                <div
                    class="p-2.5 bg-gray-50 dark:bg-gray-900/50 rounded-xl">
                    <span class="text-xs text-gray-400 block mb-2">مقدار هدف / Target Value</span>
                    <div class="flex items-center justify-between dir-ltr">
                        <span id="dns-guide-cname" class="font-bold text-gray-900 dark:text-white text-xs"
                              x-text="cnameTarget"></span>
                        <x-ui.copy-button target-id="dns-guide-cname" label="" class="shrink-0" />
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="flex justify-end pt-2">
        <button type="button" @click="dnsModalOpen = false"
                class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold rounded-xl transition cursor-pointer">
            متوجه شدم
        </button>
    </div>
</x-ui.modal>
