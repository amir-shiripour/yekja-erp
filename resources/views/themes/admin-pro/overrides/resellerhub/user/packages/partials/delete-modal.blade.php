<x-ui.modal show="deleteModalOpen" close="closeDeleteModal()" max-width="max-w-md"
            @keydown.escape.window="closeDeleteModal()" role="dialog" aria-modal="true" aria-labelledby="package-delete-title" dir="rtl">
    <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
        <div class="flex items-start gap-2.5 min-w-0">
            <svg class="w-5 h-5 mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"
                 :class="!deleteErrorMsg && packageToDelete?.tenants_count ? 'text-amber-600 dark:text-amber-400' : 'text-rose-600 dark:text-rose-400'">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" x-show="deleteErrorMsg"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" x-show="!deleteErrorMsg && packageToDelete?.tenants_count"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" x-show="!deleteErrorMsg && !packageToDelete?.tenants_count"/>
            </svg>
            <h3 id="package-delete-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white"
                x-text="deleteErrorMsg ? 'عدم امکان انجام عملیات' : (packageToDelete?.tenants_count ? 'امکان حذف این پکیج وجود ندارد' : 'تأیید حذف پکیج ماژول')"></h3>
        </div>
        <button type="button" @click="closeDeleteModal()" :disabled="isDeleting" aria-label="بستن"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0 disabled:opacity-50">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- STATE 1: SERVER ERROR OR BLOCKED REASON --}}
    <template x-if="deleteErrorMsg">
        <div class="space-y-4 mb-0!">
            <x-ui.alert variant="error" class="rounded-xl! border-none!"><span x-text="deleteErrorMsg"></span></x-ui.alert>
            <x-ui.link-button tone="gray" :arrow="false" class="w-full justify-center py-2.5!" x-on:click="closeDeleteModal()">متوجه شدم</x-ui.link-button>
        </div>
    </template>

    {{-- STATE 2: BLOCKED DUE TO ACTIVE TENANTS --}}
    <template x-if="!deleteErrorMsg && packageToDelete?.tenants_count">
        <div class="space-y-4 mb-0!">
            <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed break-words">
                پکیج <strong class="text-gray-900 dark:text-white" x-text="'«' + (packageToDelete?.name || '') + '»'"></strong> در حال حاضر دارای
                <strong class="text-amber-700 dark:text-amber-300" x-text="faNum(packageToDelete?.tenants_count || 0) + ' سامانه فعال متصل'"></strong> است.
            </p>

            <div class="space-y-2">
                <h4 class="flex items-center gap-2 text-sm font-black text-amber-700 dark:text-amber-400">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    راهکار ایمن پیشنهادی:
                </h4>
                <p class="text-xs text-gray-600 dark:text-gray-300 leading-6">جهت جلوگیری از قطع دسترسی و اختلال در عملکرد مشتریان، امکان حذف فیزیکی وجود ندارد؛ اما می‌توانید این پکیج را به حالت <strong>غیرفعال</strong> تغییر دهید تا از لیست سفارشات جدید خارج شود و مشتریان قبلی بدون تغییر به کار خود ادامه دهند.</p>
            </div>

            <div class="grid grid-cols-2 gap-2 [&>*]:justify-center [&>*]:py-2.5!">
                <template x-if="packageToDelete?.is_active">
                    {{-- closing may clear packageToDelete, so the status modal opens first --}}
                    <x-ui.link-button tone="amber" variant="solid" :arrow="false" class="col-span-2 justify-center py-2.5! bg-amber-700! hover:bg-amber-800!" x-on:click="openStatusModal(packageToDelete); closeDeleteModal()">غیرفعال‌سازی سریع این پکیج (پیشنهادی)</x-ui.link-button>
                </template>
                <x-ui.link-button tone="gray" :arrow="false" x-on:click="closeDeleteModal()">انصراف</x-ui.link-button>
                <x-ui.link-button tone="gray" :arrow="false" href="#" x-bind:href="'{{ route('reseller.packages.edit', '__PKG__') }}'.replace('__PKG__', packageToDelete?.id)">ویرایش پکیج</x-ui.link-button>
            </div>
        </div>
    </template>

    {{-- STATE 3: CONFIRM DELETE (WHEN ZERO TENANTS) --}}
    <template x-if="!deleteErrorMsg && !packageToDelete?.tenants_count">
        <div class="space-y-4 mb-0!">
            <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed break-words">
                آیا از حذف پکیج <strong class="text-gray-900 dark:text-white" x-text="'«' + (packageToDelete?.name || '') + '»'"></strong>
                (<span x-text="faNum(packageToDelete?.modules_count ?? (packageToDelete?.modules?.length || 0)) + ' ماژول فعال'"></span>) اطمینان دارید؟
            </p>
            <p class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                این پکیج فاقد سامانه فعال متصل است و پس از حذف، از لیست پکیج‌های شما خارج خواهد شد.
            </p>
            <div class="flex items-center gap-2 [&>*]:flex-1 [&>*]:justify-center [&>*]:py-2.5!">
                <x-ui.link-button tone="gray" :arrow="false" x-on:click="closeDeleteModal()" x-bind:disabled="isDeleting">انصراف</x-ui.link-button>
                <button type="button" @click="confirmDelete()" :disabled="isDeleting" data-prevent-double-click
                        class="inline-flex items-center gap-2 px-3 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer disabled:opacity-60">
                    <svg x-show="isDeleting" class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>بله، پکیج حذف شود</span>
                </button>
            </div>
        </div>
    </template>
</x-ui.modal>
