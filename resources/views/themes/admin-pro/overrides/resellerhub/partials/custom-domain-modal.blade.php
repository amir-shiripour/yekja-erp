<x-ui.modal show="domainModalOpen" close="!domainLoading && closeDomainModal()" max-width="max-w-lg" panel-class="text-center">

    <div class="space-y-2">
        <div class="flex items-start gap-2 text-right">
            <div
                class="rounded-2xl flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/>
                </svg>
            </div>
            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">اتصال و مدیریت دامنه اختصاصی</h3>

        </div>
        <p class="text-xs text-gray-500 dark:text-gray-400 leading-relaxed text-right">
            اتصال یا تغییر دامنه اختصاصی برای سامانه
            <strong class="text-gray-900 dark:text-gray-100 font-bold" x-text="name || ''"></strong>
        </p>
    </div>

    {{-- Info Box: Subdomain & Target --}}
    <div
        class="p-4 rounded-2xl bg-gray-50/60 dark:bg-gray-900/35 border border-gray-200/80 dark:border-gray-700/60 text-xs space-y-2.5 text-start">
        <div class="flex justify-between items-center">
            <span class="text-gray-400 font-bold">آدرس اولیه سامانه:</span>
            <span dir="ltr" class="font-black text-indigo-600 dark:text-indigo-400"
                  x-text="subdomain || '—'"></span>
        </div>
        <div class="flex justify-between items-center pt-2 border-t border-gray-100 dark:border-gray-700/50">
            <span class="text-gray-400 font-bold">وضعیت فعلی دامنه اختصاصی:</span>
            <span class="font-bold"
                  :class="customDomain ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'"
                  x-text="customDomain ? ('متصل به ' + customDomain) : 'هنوز تنظیم نشده'"></span>
        </div>
    </div>

    {{-- Domain Input Field --}}
    <div class="space-y-2 text-left">
        <div class="flex items-center gap-1.5" dir="rtl">
            <label for="reseller-custom-domain" class="block text-xs font-bold text-gray-700 dark:text-gray-300 text-right">
                آدرس دامنه اختصاصی مورد نظر:
            </label>
            <x-ui.info-tip title="آدرس دامنه اختصاصی" text="پیشنهاد می‌شود از یک سابدامین روی دامنه برند زیرمجموعه (مانند crm.yourbrand.ir) استفاده فرمایید." />
        </div>
        <div dir="ltr"
             class="flex items-stretch rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/60 overflow-hidden focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:border-indigo-500 transition-all shadow-xs">
            <span
                class="inline-flex items-center px-3.5 bg-gray-50 dark:bg-gray-900/60 text-gray-500 dark:text-gray-400 font-mono text-xs font-bold border-r border-gray-200 dark:border-gray-700 select-none">
                https://
            </span>
            <input type="text"
                   id="reseller-custom-domain"
                   x-model="domainInput"
                   @keydown.enter.prevent="saveCustomDomain().then(() => { if (!domainError) closeDomainModal() })"
                   dir="ltr"
                   placeholder="crm.company.com"
                   class="flex-1 min-w-0 px-3.5 h-11 text-sm font-bold bg-transparent text-gray-900 dark:text-white placeholder:text-gray-400 border-0 focus:ring-0 focus:outline-hidden text-left font-mono">
        </div>
        <template x-if="domainError">
            <p class="text-xs text-red-600 dark:text-red-400 font-bold" x-text="domainError"></p>
        </template>
    </div>

    {{-- CNAME Instructions Box --}}
    <div
        class="p-4 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/30 border border-indigo-100 dark:border-indigo-900/40 text-start space-y-2.5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                <span class="text-xs font-bold text-indigo-900 dark:text-indigo-200">رکورد CNAME مورد نیاز در DNS دامنه</span>
                <x-ui.info-tip title="رکورد CNAME" text="در کنترل‌پنل مدیریت DNS دامنه زیرمجموعه (مثل Cloudflare یا ابرآروان)، یک رکورد CNAME با مقدار هدف زیر ثبت فرمایید." />
            </div>
        </div>
        <div dir="ltr"
             class="flex items-center justify-between p-2.5 rounded-xl bg-white dark:bg-gray-800 border border-indigo-200/60 dark:border-indigo-800/60">
            <span id="domain-modal-cname" class="font-mono text-xs font-bold text-gray-900 dark:text-white truncate"
                  x-text="cnameTarget"></span>
            <x-ui.copy-button target-id="domain-modal-cname" label="" class="shrink-0" />
        </div>
    </div>

    {{-- Modal Action Buttons --}}
    <div class="flex items-center justify-center gap-2 pt-4 border-t border-gray-100 dark:border-gray-700">
        <button type="button"
                @click="closeDomainModal()"
                :disabled="domainLoading"
                class="px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600 text-xs font-bold transition-all w-1/2 flex items-center justify-center cursor-pointer disabled:opacity-50">
            انصراف
        </button>
        <button type="button"
                @click="saveCustomDomain().then(() => { if (!domainError) closeDomainModal() })"
                :disabled="domainLoading"
                class="px-4 py-2.5 rounded-xl text-white text-xs font-bold transition-all shadow-xs bg-indigo-600 hover:bg-indigo-700 active:scale-95 flex items-center justify-center gap-2 w-1/2 disabled:opacity-50 cursor-pointer">
            <template x-if="domainLoading">
                <svg class="animate-spin w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                            stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
            </template>
            <template x-if="!domainLoading">
                <svg class="w-4 h-4 text-white shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                     stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </template>
            <span x-text="domainLoading ? 'در حال ثبت...' : 'ذخیره و اتصال دامنه'"></span>
        </button>
    </div>
</x-ui.modal>

{{-- Mobile: confirm for «قطع اتصال و حذف دامنه» from the domain kebab on the page --}}
<x-ui.modal show="domainRemoving" close="!domainLoading && (domainRemoving = false)" max-width="max-w-sm">
    <div class="flex items-center gap-2 text-rose-600 dark:text-rose-400">
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        <h3 class="text-sm font-black text-gray-900 dark:text-white">حذف دامنه اختصاصی</h3>
    </div>
    <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">آیا از قطع اتصال و حذف دامنه <span class="font-bold dir-ltr" x-text="customDomain"></span> اطمینان دارید؟</p>
    <div class="flex items-center gap-2 mb-0!">
        <button type="button" x-on:click="domainRemoving = false" :disabled="domainLoading"
                class="flex-1 px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 hover:bg-gray-200 dark:hover:bg-gray-600 text-xs font-bold cursor-pointer disabled:opacity-50">انصراف</button>
        <button type="button" x-on:click="removeCustomDomain()" :disabled="domainLoading" data-prevent-double-click
                class="flex-1 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer disabled:opacity-50"
                x-text="domainLoading ? 'در حال حذف...' : 'بله، حذف دامنه'"></button>
    </div>
</x-ui.modal>
