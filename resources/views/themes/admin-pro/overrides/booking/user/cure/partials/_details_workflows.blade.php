<div class="space-y-6">
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6 space-y-5">
        <div class="flex items-center justify-between gap-3 pb-3 border-b border-gray-100 dark:border-gray-700/60 flex-wrap">
            <div>
                <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">مرور نهایی طرح درمان</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">پیش از ثبت نهایی، اطلاعات بیمار، خدمات، موقعیت دندان‌ها و وضعیت مالی را بررسی کنید</p>
            </div>
            <button type="button" @click="goToWizardStep(2)" class="text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">ویرایش خدمات و دندان‌ها</button>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <div @click="goToWizardStep(1)" class="p-3.5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700 hover:border-indigo-300 transition-colors cursor-pointer">
                <span class="text-xs text-gray-500 dark:text-gray-400 block">بیمار</span>
                <span class="text-sm font-black text-gray-900 dark:text-white block mt-1 truncate" x-text="patientName || 'انتخاب نشده'"></span>
                <span class="text-[11px] text-gray-400 block mt-0.5 tabular-nums" x-show="clients.find(c => c.id === clientId)?.phone" x-text="clients.find(c => c.id === clientId)?.phone"></span>
            </div>

            <div @click="goToWizardStep(1)" class="p-3.5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700 hover:border-indigo-300 transition-colors cursor-pointer">
                <span class="text-xs text-gray-500 dark:text-gray-400 block">وضعیت و کادر درمان</span>
                <span class="text-sm font-black block mt-1" :style="{ color: getStatusColor(status) }" x-text="getStatusName(status)"></span>
                <span class="text-[11px] text-gray-400 block mt-0.5 truncate" x-show="assignedUsers.length > 0" x-text="assignedUsers.map(u => u.user_name).join('، ')"></span>
            </div>

            <div @click="goToWizardStep(3)" class="p-3.5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700 hover:border-indigo-300 transition-colors cursor-pointer">
                <span class="text-xs text-gray-500 dark:text-gray-400 block">نحوه تسویه</span>
                <span class="text-sm font-black text-gray-900 dark:text-white block mt-1" x-text="useInstallment ? ('اقساطی (' + toFa(generatedCheques.length) + ' چک)') : 'نقدی یکجا'"></span>
                <span class="text-[11px] text-gray-400 block mt-0.5 tabular-nums" x-show="useInstallment && downPaymentAmount > 0" x-text="'پیش‌پرداخت: ' + formatPrice(downPaymentAmount) + ' ' + currencyLabel"></span>
            </div>

            <div @click="goToWizardStep(3)" class="p-3.5 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700 hover:border-indigo-300 transition-colors cursor-pointer">
                <span class="text-xs text-gray-500 dark:text-gray-400 block">مبلغ نهایی قابل پرداخت</span>
                <span class="text-sm sm:text-base font-black text-emerald-600 dark:text-emerald-400 block mt-1 tabular-nums" x-text="formatPrice(finalPayable) + ' ' + currencyLabel"></span>
                <span class="text-[11px] text-gray-400 block mt-0.5 tabular-nums" x-text="planItems.length + ' آیتم درمانی'"></span>
            </div>
        </div>

        <div x-show="planItems.length > 0" class="space-y-2.5">
            <h3 class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-200 flex items-center gap-2">
                <span class="w-1.5 h-4 rounded-full bg-indigo-500 shrink-0"></span>
                <span>خدمات و موقعیت دندان‌های ثبت‌شده</span>
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <template x-for="(item, idx) in planItems" :key="'rev-'+item.id">
                    <div class="p-3.5 rounded-2xl border border-gray-200/80 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 flex items-start justify-between gap-3">
                        <div class="space-y-2 min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white" x-text="item.service?.name"></span>
                                <template x-if="!item.teeth || item.teeth.length === 0">
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-lg bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 tabular-nums"
                                          x-text="(item.quantity || 1) + ' واحد'"></span>
                                </template>
                            </div>

                            <template x-if="item.teeth && item.teeth.length > 0">
                                <div class="flex items-center gap-2">
                                    <span class="text-[11px] text-gray-400 font-bold shrink-0">موقعیت:</span>
                                    <div class="inline-grid grid-cols-2 select-none">
                                        <div class="border-l-2 border-b-2 border-slate-300 dark:border-slate-700 pb-0.5 pl-1.5 flex items-center justify-end gap-0.5 min-w-[20px] min-h-[20px]">
                                            <template x-for="t in getQuadrantTeeth(item.teeth, 'UR')" :key="t">
                                                <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border-solid tabular-nums" :class="getQuadrantClasses(t)" x-text="getToothLabel(t).num"></span>
                                            </template>
                                        </div>
                                        <div class="border-b-2 border-slate-300 dark:border-slate-700 pb-0.5 pr-1.5 flex items-center justify-start gap-0.5 min-w-[20px] min-h-[20px]">
                                            <template x-for="t in getQuadrantTeeth(item.teeth, 'UL')" :key="t">
                                                <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border-solid tabular-nums" :class="getQuadrantClasses(t)" x-text="getToothLabel(t).num"></span>
                                            </template>
                                        </div>
                                        <div class="border-l-2 border-slate-300 dark:border-slate-700 pt-0.5 pl-1.5 flex items-center justify-end gap-0.5 min-w-[20px] min-h-[20px]">
                                            <template x-for="t in getQuadrantTeeth(item.teeth, 'LR')" :key="t">
                                                <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border-solid tabular-nums" :class="getQuadrantClasses(t)" x-text="getToothLabel(t).num"></span>
                                            </template>
                                        </div>
                                        <div class="pt-0.5 pr-1.5 flex items-center justify-start gap-0.5 min-w-[20px] min-h-[20px]">
                                            <template x-for="t in getQuadrantTeeth(item.teeth, 'LL')" :key="t">
                                                <span class="inline-flex items-center justify-center w-5 h-5 text-[10px] font-black rounded-none border-0 bg-blue-50 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border-solid tabular-nums" :class="getQuadrantClasses(t)" x-text="getToothLabel(t).num"></span>
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div x-show="(item.brands && item.brands.length > 0) || (settings.cure.warranty_enabled && item.warranty)" class="flex flex-wrap gap-1">
                                <template x-for="(b, bIdx) in (item.brands || [])" :key="bIdx">
                                    <span class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200/60 dark:border-amber-800/40"
                                          x-text="(b.sectionTitle ? b.sectionTitle + ': ' : '') + b.name"></span>
                                </template>
                                <span x-show="settings.cure.warranty_enabled && item.warranty"
                                      class="text-[11px] font-bold px-2 py-0.5 rounded-full bg-teal-50 dark:bg-teal-950/40 text-teal-700 dark:text-teal-300 border border-teal-200/60 dark:border-teal-800/40"
                                      x-text="'ضمانت: ' + item.warranty"></span>
                            </div>
                        </div>

                        <div class="text-left shrink-0 tabular-nums">
                            <span class="text-sm font-black text-emerald-600 dark:text-emerald-400 block"
                                  x-text="formatPrice(useInstallment && selectedInstallmentOption && itemHasInstallmentBrands(item) ? getItemInstallmentInfo(item).totalPayable : getItemDiscountedTotal(item)) + ' ' + currencyLabel"></span>
                            <span class="text-[11px] text-gray-400 block"
                                  x-text="useInstallment && selectedInstallmentOption && itemHasInstallmentBrands(item) ? 'اقساطی' : 'نقدی'"></span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <x-ui.accordion-card
        title="گردش‌کارهای متصل"
        subtitle="اتصال فرآیندهای خودکار به طرح درمان، آیتم یا دندان‌های مشخص"
        variant="indigo"
        :open="true"
        bodyClass="p-4 sm:p-6 space-y-4"
    >
        <x-slot:icon>
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
        </x-slot:icon>

        <x-slot:badge>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 dark:bg-indigo-950/50 text-indigo-700 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/40 tabular-nums"
                  x-text="workflowBindings.length + ' اتصال'"></span>
        </x-slot:badge>

        <x-slot:actions>
            <button x-show="!isReadOnly" type="button" @click="openAddBindingModal('plan')"
                    class="inline-flex items-center gap-1.5 h-9 px-3.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition-colors cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>اتصال گردش‌کار</span>
            </button>
        </x-slot:actions>

        <div class="sm:hidden space-y-2.5">
            <template x-for="binding in workflowBindings" :key="'mob-'+binding.id">
                <div class="p-3.5 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/40 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-xs sm:text-sm text-gray-800 dark:text-gray-100" x-text="binding.workflow?.name"></span>
                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-lg"
                              :class="binding.auto_trigger ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300'"
                              x-text="binding.auto_trigger ? 'خودکار' : 'دستی'"></span>
                    </div>
                    <div class="flex items-center justify-between text-xs text-gray-500">
                        <span x-show="binding.scope === 'plan'">سطح: کل طرح درمان</span>
                        <span x-show="binding.scope === 'item'">سطح: آیتم خاص</span>
                        <span x-show="binding.scope === 'tooth'" x-text="binding.tooth === 'all' ? 'همه دندان‌ها' : 'دندان ' + (binding.tooth ? getToothLabel(binding.tooth).num : '')"></span>

                        <div class="flex items-center gap-1" @click.stop>
                            <button x-show="existingPlan" type="button" @click="triggerWorkflowBinding(binding.id)" class="p-1.5 rounded-lg text-emerald-600 bg-emerald-50 dark:bg-emerald-950/40 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </button>
                            <button x-show="!isReadOnly" type="button" @click="openEditBindingModal(binding)" class="p-1.5 rounded-lg text-indigo-600 bg-indigo-50 dark:bg-indigo-950/40 cursor-pointer">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            </button>
                            <div x-show="!isReadOnly">
                                <x-ui.delete-button size="sm" @confirmed="deleteWorkflowBinding(binding.id)" />
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <template x-if="workflowBindings.length === 0">
                <p class="py-4 text-center text-xs text-gray-400">هیچ گردش‌کاری متصل نشده است.</p>
            </template>
        </div>

        <div class="hidden sm:block overflow-x-auto sc-thin">
            <table class="w-full text-right text-xs sm:text-sm">
                <thead>
                    <tr class="text-gray-400 border-b border-gray-100 dark:border-gray-700/80 text-xs">
                        <th class="py-2.5 font-bold">گردش‌کار</th>
                        <th class="py-2.5 font-bold">سطح اتصال</th>
                        <th class="py-2.5 font-bold">شرایط شروع</th>
                        <th class="py-2.5 font-bold">اجرای خودکار</th>
                        <th class="py-2.5 font-bold text-center">عملیات</th>
                    </tr>
                </thead>
                <tbody>
                    <template x-for="binding in workflowBindings" :key="binding.id">
                        <tr class="border-b border-gray-50 dark:border-gray-800/50 hover:bg-gray-50/60 dark:hover:bg-gray-700/30">
                            <td class="py-3 font-bold text-gray-800 dark:text-gray-200" x-text="binding.workflow?.name"></td>
                            <td class="py-3">
                                <span x-show="binding.scope === 'plan'" class="px-2.5 py-0.5 text-xs font-bold bg-slate-100 dark:bg-slate-700/50 text-slate-600 dark:text-slate-300 rounded-md">کل طرح درمان</span>
                                <span x-show="binding.scope === 'item'" class="px-2.5 py-0.5 text-xs font-bold bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-300 rounded-md">یک آیتم خاص</span>
                                <span x-show="binding.scope === 'tooth'" class="px-2.5 py-0.5 text-xs font-bold bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-300 rounded-md" x-text="binding.tooth === 'all' ? 'همه دندان‌ها' : 'دندان ' + (binding.tooth ? getToothLabel(binding.tooth).num : '')"></span>
                            </td>
                            <td class="py-3">
                                <div class="flex flex-wrap gap-1">
                                    <template x-for="st in (binding.trigger_statuses || [])" :key="st">
                                        <span class="text-[11px] px-2 py-0.5 rounded bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400" x-text="getStatusName(st)"></span>
                                    </template>
                                    <template x-if="!(binding.trigger_statuses || []).length">
                                        <span class="text-xs text-gray-400">همه وضعیت‌ها</span>
                                    </template>
                                </div>
                            </td>
                            <td class="py-3">
                                <span :class="binding.auto_trigger ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400'" class="font-bold text-xs" x-text="binding.auto_trigger ? 'بله' : 'خیر'"></span>
                            </td>
                            <td class="py-3">
                                <div class="flex items-center justify-center gap-1.5" @click.stop>
                                    <button x-show="existingPlan" type="button" @click="triggerWorkflowBinding(binding.id)" title="اجرای دستی" class="p-1.5 rounded-lg text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </button>
                                    <button x-show="!isReadOnly" type="button" @click="openEditBindingModal(binding)" title="ویرایش" class="p-1.5 rounded-lg text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    </button>
                                    <div x-show="!isReadOnly">
                                        <x-ui.delete-button size="sm" @confirmed="deleteWorkflowBinding(binding.id)" />
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </template>
                    <template x-if="workflowBindings.length === 0">
                        <tr>
                            <td colspan="5" class="py-8 text-center text-xs sm:text-sm text-gray-400">
                                هیچ گردش‌کاری به این طرح درمان متصل نشده است.
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </x-ui.accordion-card>

    <div x-show="!isReadOnly || notes || (snapshots && snapshots.length > 0)">
        <x-ui.accordion-card
            title="یادداشت بالینی و تاریخچه تغییرات"
            subtitle="ثبت توضیحات نهایی و مشاهده سوابق تغییر وضعیت طرح درمان"
            variant="amber"
            :open="true"
            bodyClass="p-4 sm:p-6"
        >
            <x-slot:icon>
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                </svg>
            </x-slot:icon>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <div x-show="!isReadOnly || notes"
                     :class="(snapshots && snapshots.length > 0) ? 'lg:col-span-5' : 'lg:col-span-12'"
                     class="space-y-2">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">
                        <span>یادداشت‌ها و توضیحات طرح</span>
                        <span x-show="settings.cure.require_notes" class="text-rose-500 text-xs">*</span>
                    </label>
                    <div x-show="isReadOnly" class="text-xs sm:text-sm text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/40 p-4 rounded-xl border border-gray-100 dark:border-gray-700 min-h-[120px]" x-text="notes"></div>
                    <textarea x-show="!isReadOnly" x-model="notes" rows="4" :required="settings.cure.require_notes" placeholder="توضیحات یا نکات مهم طرح درمان..."
                              class="w-full px-4 py-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 text-xs sm:text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 resize-none transition-all"></textarea>
                </div>

                <div x-show="snapshots && snapshots.length > 0" class="lg:col-span-7 space-y-4">
                    <h3 class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2 text-xs sm:text-sm border-b border-gray-100 dark:border-gray-700 pb-2">
                        <span class="w-1.5 h-4 rounded-full bg-amber-500 shrink-0"></span>
                        <span>تاریخچه تغییرات وضعیت</span>
                    </h3>

                    <div class="timeline-container pr-8 space-y-4 max-h-[460px] overflow-y-auto sc-thin">
                        <div class="timeline-line"></div>

                        <template x-for="(snap, idx) in snapshots" :key="snap.id">
                            <div class="relative" x-data="{ open: false }">
                                <div class="absolute -right-[21px] top-[18px] w-3.5 h-3.5 rounded-full border-2 border-white dark:border-gray-800 z-10"
                                     :style="{ backgroundColor: getStatusColor(snap.status_to) }"></div>

                                <div @click="open = !open"
                                     class="timeline-node-card flex items-center justify-between gap-3 cursor-pointer p-3.5 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 hover:border-indigo-300 transition-colors">
                                    <div class="flex flex-col gap-1.5 min-w-0">
                                        <div class="text-xs sm:text-sm font-bold text-gray-800 dark:text-gray-200 flex flex-wrap items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full shrink-0" :style="{ backgroundColor: getStatusColor(snap.status_to) }"></span>
                                            <template x-if="!snap.status_from">
                                                <span>ایجاد اولیه:</span>
                                            </template>
                                            <template x-if="snap.status_from && snap.status_from === snap.status_to">
                                                <span>به‌روزرسانی در وضعیت:</span>
                                            </template>
                                            <template x-if="snap.status_from && snap.status_from !== snap.status_to">
                                                <span>تغییر به:</span>
                                            </template>
                                            <span class="px-2 py-0.5 rounded-lg text-xs font-black"
                                                  :style="{ backgroundColor: getStatusColor(snap.status_to) + '15', color: getStatusColor(snap.status_to) }"
                                                  x-text="snap.status_to_label"></span>
                                        </div>
                                        <span class="text-xs text-gray-400" x-text="snap.changed_by_name"></span>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        <a :href="'{{ route('user.booking.cure.snapshot', ['cure' => '__CURE__', 'snapshot' => '__SNAP__']) }}'.replace('__CURE__', existingPlan?.id).replace('__SNAP__', snap.id)"
                                           target="_blank" @click.stop
                                           class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 text-xs font-bold hover:bg-indigo-600 hover:text-white transition-colors">
                                            <span>مشاهده</span>
                                        </a>
                                        <span class="text-xs text-gray-400 tabular-nums" x-text="snap.display_date"></span>
                                        <svg class="w-4 h-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </div>
                                </div>

                                <div x-show="open" x-collapse class="mt-2 p-4 rounded-2xl bg-slate-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700 space-y-3">
                                    <div class="sm:hidden">
                                        <a :href="'{{ route('user.booking.cure.snapshot', ['cure' => '__CURE__', 'snapshot' => '__SNAP__']) }}'.replace('__CURE__', existingPlan?.id).replace('__SNAP__', snap.id)"
                                           target="_blank"
                                           class="flex w-full justify-center items-center gap-2 px-4 py-2 rounded-xl bg-indigo-600 text-white font-bold text-xs">
                                            <span>مشاهده کامل نسخه این وضعیت</span>
                                        </a>
                                    </div>
                                    <div x-show="snap.notes" class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 bg-white dark:bg-gray-800 p-3 rounded-xl border border-gray-100 dark:border-gray-700" x-text="snap.notes"></div>
                                    <div class="flex items-center justify-between text-xs font-bold tabular-nums px-1">
                                        <span class="text-gray-500">تعداد آیتم‌ها: <b x-text="(snap.items || []).length"></b></span>
                                        <span class="text-emerald-600 dark:text-emerald-400" x-text="'جمع نهایی: ' + formatPrice(snap.final_payable || snap.total || 0) + ' ' + currencyLabel"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </x-ui.accordion-card>
    </div>
</div>
