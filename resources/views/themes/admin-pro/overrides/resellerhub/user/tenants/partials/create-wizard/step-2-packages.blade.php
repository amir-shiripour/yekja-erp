<div x-show="currentStep === 2" x-cloak
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 translate-y-2"
     x-transition:enter-end="opacity-100 translate-y-0"
     class="p-4 sm:p-6 space-y-6 min-h-[420px]">

    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span
                class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-sm flex items-center justify-center shrink-0">۲</span>
            <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">اطلاعات کاربری سامانه</h2>
        </div>

        <button type="button" @click="openQuickSubModal()"
                title="افزودن کاربر زیرمجموعه جدید" aria-label="افزودن کاربر زیرمجموعه جدید"
                class="inline-flex items-center justify-center gap-1.5 w-9 h-9 sm:w-auto sm:h-auto p-0 sm:px-3.5 sm:py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer shrink-0 whitespace-nowrap">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
            </svg>
            <span class="hidden sm:inline">افزودن کاربر زیرمجموعه جدید</span>
        </button>
    </div>

    <input type="hidden" name="sub_account_id" x-bind:value="form.sub_account_id">
    <input type="hidden" name="admin_name" x-bind:value="form.admin_name">
    <input type="hidden" name="admin_email" x-bind:value="form.admin_email">
    <input type="hidden" name="admin_mobile" x-bind:value="form.admin_mobile">

    <div class="space-y-4">
        {{-- انتخاب کاربر: فقط نتایج جستجوی سمت سرور (حداقل ۲ حرف، debounce، سقف ۲۰ ردیف) --}}
        <x-ui.searchable-select
            placeholder="انتخاب کاربر..."
            search-placeholder="نام یا موبایل کاربر را تایپ کنید (حداقل ۲ حرف)..."
            :search-url="route('reseller.sub-accounts.search')"
            dynamic-options="subAccounts"
            dynamic-value="form.sub_account_id ? String(form.sub_account_id) : ''"
            empty-text="کاربری یافت نشد"
            @option-selected="selectSubAccount($event.detail ? ($event.detail.raw || null) : null)"
        />

        <!-- Error message -->
        <template x-if="errors.sub_account_id">
            <p class="text-xs text-red-500 mt-1" x-text="errors.sub_account_id[0]"></p>
        </template>

    </div>

    {{-- Step 2 Navigation Buttons --}}
    <div class="pt-6 border-t border-gray-100 dark:border-gray-700/50 flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
        <button type="button" @click="prevStep()"
                class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-3.5 sm:px-6 py-2.5 sm:py-3 rounded-xl bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs sm:text-sm font-bold hover:bg-gray-200 dark:hover:bg-gray-600 transition cursor-pointer w-full sm:w-auto shrink-0">
            <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            <span>مرحله قبلی: آدرس و ظاهر</span>
        </button>

        <button type="button" @click="nextStep()"
                :disabled="!form.sub_account_id"
                class="inline-flex items-center justify-center gap-1.5 sm:gap-2 px-4 sm:px-7 py-2.5 sm:py-3 bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-black rounded-xl transition shadow-lg shadow-indigo-600/25 cursor-pointer w-full sm:w-auto shrink-0">
            <span>مرحله بعدی: انتخاب پکیج و لایسنس</span>
            <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M14 5l7 7m0 0l-7 7m7-7H3"/>
            </svg>
        </button>
    </div>
</div>
