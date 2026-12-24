<x-ui.modal show="quickSubModalOpen" close="quickSubModalOpen = false" @click.stop="$event.stopPropagation()"
            role="dialog" aria-modal="true" aria-labelledby="quick-sub-modal-title">
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2 min-w-0">
            <span
                class="text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/>
                </svg>
            </span>
            <h3 id="quick-sub-modal-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">ایجاد کاربر زیرمجموعه</h3>
        </div>
        <button type="button" @click="quickSubModalOpen = false" aria-label="بستن"
                class="w-8 h-8 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>
    </div>

    <form @submit.prevent="submitQuickSubAccount()" class="[&_input]:text-xs! [&_textarea]:text-xs! [&_input]:placeholder:text-[11px]! [&_textarea]:placeholder:text-[11px]! space-y-4 pt-4 border-t border-gray-100 dark:border-gray-700/60">
        <div>
            <x-resellerhub::label class="!text-xs">
                نام و نام خانوادگی
                <span class="text-red-500 font-bold">*</span>
            </x-resellerhub::label>
            <x-resellerhub::input type="text" x-model="quickSubForm.name" required
                                  x-bind:aria-invalid="quickSubErrors.name ? 'true' : 'false'"
                                  placeholder="مثال: علی رضایی"
            />
            <template x-if="quickSubErrors.name">
                <p class="text-xs text-red-500 mt-1" x-text="quickSubErrors.name[0]"></p>
            </template>
        </div>

        <div>
            <x-resellerhub::label class="!text-xs">
                شماره تلفن همراه <span class="text-red-500 font-bold">*</span>
            </x-resellerhub::label>
            <x-ui.phone-input name="quick_sub_mobile" class="mt-1.5"
                              x-on:input="quickSubForm.mobile = digits.length === 10 ? '0' + digits : digits"
                              x-effect="if (!quickSubForm.mobile) digits = ''"
                              x-bind:aria-invalid="!!quickSubErrors.mobile" />
            <template x-if="quickSubErrors.mobile">
                <p class="text-xs text-red-500 mt-1" x-text="quickSubErrors.mobile[0]"></p>
            </template>
        </div>

        <div class="pt-4 flex flex-row items-center justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
            <button type="button" @click="quickSubModalOpen = false"
                    class="flex-1 sm:flex-none h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                انصراف
            </button>
            <button type="submit" :disabled="quickSubSaving"
                    class="flex-1 sm:flex-none h-11 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-xs sm:text-sm font-bold shadow-xs transition-colors cursor-pointer inline-flex items-center justify-center gap-2">
                <template x-if="quickSubSaving">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </template>
                <span>تایید</span>
            </button>
        </div>
    </form>
</x-ui.modal>
