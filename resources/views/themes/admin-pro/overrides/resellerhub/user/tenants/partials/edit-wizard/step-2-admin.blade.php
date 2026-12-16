        <div x-show="currentStep === 2" x-cloak
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             class="p-4 sm:p-6 space-y-6 min-h-[420px]">

            {{-- Hidden inputs to pass data with form submission --}}
            <input type="hidden" name="sub_account_id" :value="form.sub_account_id">
            <input type="hidden" name="admin_name" :value="form.admin_name">
            <input type="hidden" name="admin_email" :value="form.admin_email">
            <input type="hidden" name="admin_mobile" :value="form.admin_mobile">

            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span
                        class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 font-black text-sm flex items-center justify-center shrink-0">۲</span>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate">انتخاب کاربر</h2>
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

            {{-- Sub-Account Selector Section --}}
            <div class="space-y-4">
                {{-- Selected Sub-Account Card --}}
                <template x-if="selectedSubAccount">
                    <div
                        class="max-sm:mt-4 p-4 sm:p-5 rounded-2xl bg-indigo-50/60 dark:bg-indigo-950/30 relative overflow-hidden">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-3.5 min-w-0">
                                <div
                                    class="w-12 h-12 rounded-2xl bg-indigo-600 text-white font-black text-base flex items-center justify-center shadow-md shadow-indigo-600/20 shrink-0">
                                    <span
                                        x-text="selectedSubAccount.name ? selectedSubAccount.name.charAt(0) : 'U'"></span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white truncate"
                                            x-text="selectedSubAccount.name"></h3>
                                        <x-ui.badge dot>مالک فعلی سامانه</x-ui.badge>
                                    </div>
                                    <div
                                        class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400 mt-1 flex-wrap">
                                        <span class="flex items-center gap-1 dir-ltr text-right">
                                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor"
                                                 viewBox="0 0 24 24"><path stroke-linecap="round"
                                                                           stroke-linejoin="round" stroke-width="2"
                                                                           d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                                            <span x-text="selectedSubAccount.mobile"></span>
                                        </span>
                                        <template x-if="selectedSubAccount.company_name">
                                            <span
                                                class="flex items-center gap-1 text-gray-600 dark:text-gray-300 font-medium">
                                                <span>•</span>
                                                <span x-text="selectedSubAccount.company_name"></span>
                                            </span>
                                        </template>
                                        <span
                                            class="flex items-center gap-1 text-emerald-600 dark:text-emerald-400 font-bold">
                                            <span>•</span>
                                            <span
                                                x-text="faNum(selectedSubAccount.tenants_count || 0) + ' سامانه فعال'"></span>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <button type="button" @click="clearSubAccount()"
                                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:text-red-600 dark:hover:text-red-400 hover:border-red-200 dark:hover:border-red-900/50 text-xs font-bold transition shadow-2xs cursor-pointer shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                </svg>
                                <span>تغییر حساب زیرمجموعه</span>
                            </button>
                        </div>
                    </div>
                </template>

                {{-- Sub-Account Picker (When not selected or changing): server-side search, as on the create page --}}
                <template x-if="!selectedSubAccount">
                    <div class="space-y-3">
                        <x-resellerhub::label>
                            انتخاب کاربر <span class="text-red-500 font-bold">*</span>
                        </x-resellerhub::label>
                        <x-ui.remote-select
                            :url="route('reseller.sub-accounts.search')"
                            placeholder="انتخاب کاربر..."
                            search-placeholder="نام یا موبایل کاربر را تایپ کنید (حداقل ۲ حرف)..."
                            empty-text="کاربری یافت نشد"
                            selected-expr="selectedSubAccount"
                            @option-selected="selectSubAccount($event.detail ? ($event.detail.raw || null) : null)"
                        />

                        <template x-if="errors.sub_account_id">
                            <p class="text-xs text-red-500 font-bold mt-1" x-text="errors.sub_account_id[0]"></p>
                        </template>
                    </div>
                </template>
            </div>

            {{-- Status Selector --}}
            <div class="pt-5 border-t border-gray-100 dark:border-gray-700/50">
                <div class="max-w-md space-y-1.5">
                    <div class="flex items-center gap-1.5 mb-2">
                        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                            وضعیت دسترسی سامانه <span class="text-red-500 font-bold">*</span>
                        </label>
                        <x-ui.info-tip title="وضعیت دسترسی سامانه"
                                       text="در صورت قرار گرفتن در حالت معلق یا منقضی، کاربران سامانه دسترسی نخواهند داشت."/>
                    </div>
                    <div class="[&_.truncate]:text-[11px]!">
                        <x-ui.select name="status" x-model="form.status" :searchable="false" :clearable="false"
                                     :options="[
                                         'active' => 'فعال (دسترسی عادی به پنل CRM)',
                                         'suspended' => 'معلق شده (قطع موقت دسترسی سامانه)',
                                         'expired' => 'منقضی شده (پایان اعتبار اشتراک)',
                                     ]"/>
                    </div>
                    <template x-if="errors.status">
                        <p class="text-xs text-red-500 mt-1" x-text="errors.status[0]"></p>
                    </template>
                </div>
            </div>

            {{-- Navigation Buttons --}}
            <div class="pt-6 border-t border-gray-100 dark:border-gray-700/50 flex flex-col-reverse sm:flex-row sm:items-center justify-between gap-2.5 sm:gap-3">
                <button type="button" @click="prevStep()"
                        class="h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap w-full sm:w-auto shrink-0 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/60 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200">
                    <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>مرحله قبلی: آدرس و ظاهر</span>
                </button>

                <button type="button" @click="nextStep()"
                        :disabled="!form.sub_account_id"
                        class="h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap w-full sm:w-auto shrink-0 bg-indigo-600 hover:bg-indigo-700 text-white shadow-sm shadow-indigo-600/20">
                    <span>مرحله بعدی: ماژول‌ها و امکانات</span>
                    <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </div>
        </div>
