@php
    $currencyOptions = [
        'IRR' => 'ریال (IRR)',
        'IRT' => 'تومان (IRT)',
    ];
    $flowOptions = [
        'PROVIDER_FIRST' => 'ابتدا انتخاب ' . $providerLabel,
        'SERVICE_FIRST'  => 'ابتدا انتخاب ' . $serviceLabel,
    ];
    $scopeOptions = [
        'ALL' => 'همه کاربران (سراسری)',
        'OWN' => 'فقط موارد شخصی (Own)',
    ];
    $taxTypeOptions = [
        'PERCENT' => 'درصدی (%)',
        'FIXED'   => 'مبلغ ثابت',
    ];

    $roleOptions = ($roles ?? collect())->map(fn ($r) => [
        'value' => (string) $r->id,
        'label' => $r->name,
    ])->values()->toArray();

    $selectedRoles = old('allowed_roles', $settings->allowed_roles ?? []);
    if (is_string($selectedRoles)) {
        $decoded = json_decode($selectedRoles, true);
        $selectedRoles = is_array($decoded) ? $decoded : [];
    }

    $selectedStatementRoles = old('statement_roles', $settings->statement_roles ?? []);
    if (is_string($selectedStatementRoles)) {
        $decoded = json_decode($selectedStatementRoles, true);
        $selectedStatementRoles = is_array($decoded) ? $decoded : [];
    }

    $appointmentStatusesList = old('appointment_statuses', $settings->appointment_statuses ?? []);
    if (empty($appointmentStatusesList) || !is_array($appointmentStatusesList)) {
        $appointmentStatusesList = \Modules\Booking\Entities\BookingSetting::defaultAppointmentStatuses();
    }

    $onlineBookingEnabled = (bool) ((int) old('global_online_booking_enabled', $settings->global_online_booking_enabled ? 1 : 0) === 1);
    $allowRoleServiceCreation = (bool) ((int) old('allow_role_service_creation', $settings->allow_role_service_creation ? 1 : 0) === 1);
    $allowEntryExit = (bool) ((int) old('allow_appointment_entry_exit_times', $settings->allow_appointment_entry_exit_times ? 1 : 0) === 1);
    $allowManualOverride = (bool) ((int) old('allow_manual_time_override', $settings->allow_manual_time_override ? 1 : 0) === 1);
    $queueEnabled = (bool) old('queue_enabled', $settings->queue_enabled ?? false);
    $clientScheduleEnabled = (bool) old('client_schedule_enabled', $settings->client_schedule_enabled ?? true);
    $quickStatusEnabled = (bool) old('monitoring_quick_status_enabled', $settings->monitoring_quick_status_enabled ?? false);
    $currencyText = ($settings->currency_unit ?? 'IRT') === 'IRR' ? 'ریال' : 'تومان';
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-6">
            <x-ui.accordion-card
                title="تنظیمات پایه، مالی و جریان نوبت"
                subtitle="پیکربندی واحد پول، رزرو آنلاین، استراحت‌های بین نوبت و ترتیب انتخاب در ثبت نوبت"
                variant="indigo"
                :open="true"
                bodyClass="p-4 sm:p-6 space-y-6">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                    </svg>
                </x-slot:icon>
                <div
                    class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-indigo-50/50 dark:bg-indigo-950/20 border border-indigo-100/80 dark:border-indigo-800/40">
                    <div class="space-y-1">
                        <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">رزرو آنلاین سراسری سیستم</span>
                        <span class="text-[11px] text-gray-600 dark:text-gray-300 block">در صورت غیرفعال بودن، امکان ثبت نوبت از درگاه عمومی برای مراجعین متوقف می‌شود.</span>
                    </div>
                    <div>
                        <input type="hidden" name="global_online_booking_enabled" value="0">
                        <x-ui.toggle name="global_online_booking_enabled" value="1" :checked="$onlineBookingEnabled"
                                     color="indigo"/>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <x-ui.select
                        name="currency_unit"
                        label="واحد پول سیستم"
                        :options="$currencyOptions"
                        :value="old('currency_unit', $settings->currency_unit ?? 'IRT')"
                        :searchable="false"
                        :clearable="false"
                    />

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="{{ $labelClass }}">استراحت قبل نوبت (دقیقه)</label>
                            <input type="number" name="default_buffer_before_minutes" min="0" max="240"
                                   class="{{ $inputClass }} text-center dir-ltr tabular-nums"
                                   value="{{ old('default_buffer_before_minutes', $settings->default_buffer_before_minutes ?? 0) }}"
                                   placeholder="۰">
                        </div>
                        <div>
                            <label class="{{ $labelClass }}">استراحت بعد نوبت (دقیقه)</label>
                            <input type="number" name="default_buffer_after_minutes" min="0" max="240"
                                   class="{{ $inputClass }} text-center dir-ltr tabular-nums"
                                   value="{{ old('default_buffer_after_minutes', $settings->default_buffer_after_minutes ?? 0) }}"
                                   placeholder="۰">
                        </div>
                    </div>

                    <x-ui.select
                        name="operator_appointment_flow"
                        label="جریان ثبت نوبت (اپراتور)"
                        :options="$flowOptions"
                        :value="old('operator_appointment_flow', $settings->operator_appointment_flow ?? 'PROVIDER_FIRST')"
                        :searchable="false"
                        :clearable="false"
                    />

                    <x-ui.select
                        name="user_appointment_flow"
                        label="جریان ثبت نوبت (مراجعه‌کننده)"
                        :options="$flowOptions"
                        :value="old('user_appointment_flow', $settings->user_appointment_flow ?? 'SERVICE_FIRST')"
                        :searchable="false"
                        :clearable="false"
                    />
                </div>

                <div
                    class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-gray-100 dark:border-gray-700/60">
                    <div
                        class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                        <div class="space-y-0.5">
                            <span
                                class="text-xs font-bold text-gray-900 dark:text-white block">ثبت زمان ورود و خروج</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">امکان ثبت ساعت حضور و ترخیص در نوبت</span>
                        </div>
                        <div>
                            <input type="hidden" name="allow_appointment_entry_exit_times" value="0">
                            <x-ui.toggle name="allow_appointment_entry_exit_times" value="1" :checked="$allowEntryExit"
                                         size="sm" color="indigo"/>
                        </div>
                    </div>

                    <div
                        class="flex items-center justify-between gap-3 p-4 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                        <div class="space-y-0.5">
                            <span
                                class="text-xs font-bold text-gray-900 dark:text-white block">تغییر به زمان‌بندی دستی</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">نمایش سوییچ ورود دستی ساعت در ثبت نوبت</span>
                        </div>
                        <div>
                            <input type="hidden" name="allow_manual_time_override" value="0">
                            <x-ui.toggle name="allow_manual_time_override" value="1" :checked="$allowManualOverride"
                                         size="sm" color="indigo"/>
                        </div>
                    </div>
                </div>
            </x-ui.accordion-card>

            <div x-data="taxSettings">
                <x-ui.accordion-card
                    title="ارزش افزوده (مالیات)"
                    subtitle="محاسبه خودکار مالیات یا عوارض روی فاکتور نوبت‌ها"
                    variant="rose"
                    :open="false"
                    bodyClass="p-4 sm:p-6 space-y-5">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
                        </svg>
                    </x-slot:icon>
                    <x-slot:badge>
                        <x-ui.badge x-show="taxEnabled" variant="rose" size="sm">فعال</x-ui.badge>
                    </x-slot:badge>
                    <div
                        class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                        <div class="space-y-0.5">
                            <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">فعال‌سازی محاسبه ارزش افزوده</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">در صورت فعال بودن، مبلغ ارزش افزوده به هزینه نهایی افزوده می‌شود.</span>
                        </div>
                        <div>
                            <input type="hidden" name="tax_enabled" value="0">
                            <x-ui.toggle name="tax_enabled" value="1" x-model="taxEnabled" color="rose"/>
                        </div>
                    </div>

                    <div x-show="taxEnabled" x-transition
                         class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-3 border-t border-gray-100 dark:border-gray-700/60">
                        <input type="hidden" name="tax_amount" :value="taxAmount">

                        <div>
                            <x-ui.select
                                name="tax_type"
                                label="نوع محاسبه"
                                :options="$taxTypeOptions"
                                :value="old('tax_type', $settings->tax_type ?? 'PERCENT')"
                                :searchable="false"
                                :clearable="false"
                                x-model="taxType"
                            />
                        </div>

                        <div>
                            <template x-if="taxType === 'FIXED'">
                                <div>
                                    <x-ui.price-input
                                        label="مبلغ ثابت ارزش افزوده"
                                        :currency="$currencyText"
                                        placeholder="مثال: 500,000"
                                        x-model="taxAmount"
                                        :value="old('tax_amount', $settings->tax_amount ?? '')"
                                    />
                                </div>
                            </template>

                            <template x-if="taxType !== 'FIXED'">
                                <div>
                                    <label class="{{ $labelClass }}">درصد ارزش افزوده</label>
                                    <div class="relative">
                                        <input type="number"
                                               min="0"
                                               max="100"
                                               step="0.1"
                                               x-model="taxAmount"
                                               class="{{ $inputClass }} text-center dir-ltr pl-16 tabular-nums"
                                               placeholder="مثال: 9">
                                        <div
                                            class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-gray-500 dark:text-gray-400 text-xs font-bold">
                                            درصد (%)
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </x-ui.accordion-card>
            </div>

            <x-ui.accordion-card
                title="دسترسی‌ها و نقش‌ها"
                subtitle="مدیریت نقش‌های {{ $providerLabel }}، دسترسی ساخت {{ $serviceLabel }} و نقش‌های صورت وضعیت"
                variant="emerald"
                :open="false"
                bodyClass="p-4 sm:p-6 space-y-6">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                    </svg>
                </x-slot:icon>
                <div
                    class="flex items-center justify-between gap-4 p-4 rounded-2xl bg-emerald-50/50 dark:bg-emerald-950/20 border border-emerald-100/80 dark:border-emerald-800/40">
                    <div class="space-y-1">
                        <span class="text-xs sm:text-sm font-black text-gray-900 dark:text-white block">اجازه ساخت و ویرایش {{ $serviceLabel }} توسط نقش‌ها</span>
                        <span class="text-[11px] text-gray-600 dark:text-gray-300 leading-relaxed block">
                                با فعال‌سازی این گزینه، نقش‌های انتخاب‌شده علاوه بر نقش {{ $providerLabel }}، اجازه ایجاد و مدیریت {{ $servicesLabel }} اختصاصی خود را خواهند داشت.
                            </span>
                    </div>
                    <div>
                        <input type="hidden" name="allow_role_service_creation" value="0">
                        <x-ui.toggle name="allow_role_service_creation" value="1" :checked="$allowRoleServiceCreation"
                                     color="emerald"/>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <x-ui.select
                            name="allowed_roles"
                            label="نقش‌های {{ $providerLabel }} (چند انتخابی)"
                            :options="$roleOptions"
                            :value="$selectedRoles"
                            :multiple="true"
                            placeholder="انتخاب نقش‌ها..."
                            searchPlaceholder="جستجوی نقش..."
                            color="emerald"
                        />
                        <p class="text-[11px] text-gray-400 mt-1.5">کاربران دارای این نقش‌ها در
                            لیست {{ $providersLabel }} نمایش داده می‌شوند.</p>
                    </div>

                    <div>
                        <x-ui.select
                            name="statement_roles"
                            label="نقش‌های مجاز در صورت وضعیت (چند انتخابی)"
                            :options="$roleOptions"
                            :value="$selectedStatementRoles"
                            :multiple="true"
                            placeholder="انتخاب نقش‌ها..."
                            searchPlaceholder="جستجوی نقش..."
                            color="indigo"
                        />
                        <p class="text-[11px] text-gray-400 mt-1.5">نقش‌هایی که صورت وضعیت مالی آن‌ها در سیستم محاسبه و
                            نمایش داده می‌شود.</p>
                    </div>
                </div>
            </x-ui.accordion-card>

            <x-ui.accordion-card
                title="مدیریت وضعیت‌های نوبت"
                subtitle="پیکربندی رنگ‌بندی وضعیت‌ها و نمایش آن‌ها در ویجت، ثبت مرحله‌ای و تقویم زمانی"
                variant="sky"
                :open="false"
                bodyClass="p-4 sm:p-6 space-y-3">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                </x-slot:icon>
                <x-slot:badge>
                    <x-ui.badge variant="sky" size="sm">{{ $faNum(count($appointmentStatusesList)) }} وضعیت</x-ui.badge>
                </x-slot:badge>
                @foreach($appointmentStatusesList as $idx => $st)
                    @php
                        $stId = $st['id'] ?? '';
                        $stName = $st['name'] ?? $stId;
                        $stColor = $st['color'] ?? '#6b7280';
                        $stOrder = $st['order'] ?? ($idx + 1);
                        $stepEnabled = isset($st['step_booking_enabled']) ? (bool) $st['step_booking_enabled'] : true;
                        $schedEnabled = isset($st['schedule_booking_enabled']) ? (bool) $st['schedule_booking_enabled'] : true;
                        $widgetEnabled = isset($st['widget_enabled']) ? (bool) $st['widget_enabled'] : ($stId !== 'DRAFT');
                    @endphp
                    <div
                        class="p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/50 dark:bg-gray-900/30 transition hover:border-indigo-200 dark:hover:border-indigo-800/70 space-y-3"
                        x-data="{
                                 color: @js($stColor),
                                 name: @js($stName),
                                 stepBooking: {{ $stepEnabled ? 'true' : 'false' }},
                                 scheduleBooking: {{ $schedEnabled ? 'true' : 'false' }},
                                 widgetBooking: {{ $widgetEnabled ? 'true' : 'false' }}
                             }">
                        <input type="hidden" name="appointment_statuses[{{ $idx }}][id]" value="{{ $stId }}">
                        <input type="hidden" name="appointment_statuses[{{ $idx }}][order]" value="{{ $stOrder }}">

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                            <div class="sm:col-span-3 flex items-center">
                                <div
                                    class="inline-flex items-center gap-2 px-3 py-2 rounded-xl border text-xs font-bold shadow-2xs w-full justify-center"
                                    :style="`background-color: ${color}15; color: ${color}; border-color: ${color}35;`">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                          :style="`background-color: ${color}`"></span>
                                    <span class="truncate" x-text="name || @js($stId)"></span>
                                </div>
                            </div>

                            <div class="sm:col-span-5">
                                <input type="text"
                                       name="appointment_statuses[{{ $idx }}][name]"
                                       x-model="name"
                                       class="{{ $inputClass }} h-10 text-xs font-bold"
                                       placeholder="نام وضعیت">
                            </div>

                            <div class="sm:col-span-4">
                                <x-ui.color-picker
                                    name="appointment_statuses[{{ $idx }}][color]"
                                    :value="$stColor"
                                    x-model="color"
                                />
                            </div>
                        </div>

                        <div
                            class="pt-3 border-t border-gray-200/60 dark:border-gray-700/60 space-y-2 sm:flex sm:flex-wrap sm:items-center sm:justify-between sm:gap-3">
                            <div class="flex items-center justify-between sm:justify-start">
                                <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500">شناسه سیستمی: <span
                                        class="dir-ltr inline-block font-bold text-gray-500 dark:text-gray-400">{{ $stId }}</span></span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 w-full sm:w-auto">
                                <label
                                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-gray-200/80 dark:border-gray-700/60 bg-white/80 dark:bg-gray-900/40 cursor-pointer">
                                    <span
                                        class="text-xs font-bold text-gray-700 dark:text-gray-300">نمایش در ویجت</span>
                                    <span class="shrink-0">
                                            <input type="hidden" name="appointment_statuses[{{ $idx }}][widget_enabled]"
                                                   value="0">
                                            <x-ui.toggle name="appointment_statuses[{{ $idx }}][widget_enabled]"
                                                         value="1" x-model="widgetBooking" size="sm" color="indigo"/>
                                        </span>
                                </label>

                                <label
                                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-gray-200/80 dark:border-gray-700/60 bg-white/80 dark:bg-gray-900/40 cursor-pointer">
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">ثبت مرحله‌ای</span>
                                    <span class="shrink-0">
                                            <input type="hidden"
                                                   name="appointment_statuses[{{ $idx }}][step_booking_enabled]"
                                                   value="0">
                                            <x-ui.toggle name="appointment_statuses[{{ $idx }}][step_booking_enabled]"
                                                         value="1" x-model="stepBooking" size="sm" color="indigo"/>
                                        </span>
                                </label>

                                <label
                                    class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl border border-gray-200/80 dark:border-gray-700/60 bg-white/80 dark:bg-gray-900/40 cursor-pointer">
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-300">تقویم زمانی</span>
                                    <span class="shrink-0">
                                            <input type="hidden"
                                                   name="appointment_statuses[{{ $idx }}][schedule_booking_enabled]"
                                                   value="0">
                                            <x-ui.toggle
                                                name="appointment_statuses[{{ $idx }}][schedule_booking_enabled]"
                                                value="1" x-model="scheduleBooking" size="sm" color="indigo"/>
                                        </span>
                                </label>
                            </div>
                        </div>
                    </div>
                @endforeach
            </x-ui.accordion-card>
        </div>

        <div class="lg:col-span-4 space-y-6">
            <x-ui.accordion-card
                title="پیش‌فرض‌های زمان و ظرفیت"
                subtitle="مقادیر پیش‌فرض برای اسلات‌های نوبت‌دهی"
                variant="amber"
                :open="true"
                bodyClass="p-4 sm:p-6 space-y-4">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </x-slot:icon>
                <div>
                    <label class="{{ $labelClass }}">مدت هر اسلات (دقیقه)</label>
                    <div class="relative">
                        <input type="number" name="default_slot_duration_minutes" min="5" max="720"
                               class="{{ $inputClass }} text-center dir-ltr pl-14 tabular-nums"
                               value="{{ old('default_slot_duration_minutes', $settings->default_slot_duration_minutes) }}"
                               required>
                        <div
                            class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-gray-400 text-xs font-bold">
                            دقیقه
                        </div>
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">ظرفیت هر اسلات</label>
                    <div class="relative">
                        <input type="number" name="default_capacity_per_slot" min="1" max="1000"
                               class="{{ $inputClass }} text-center dir-ltr pl-12 tabular-nums"
                               value="{{ old('default_capacity_per_slot', $settings->default_capacity_per_slot) }}"
                               required>
                        <div
                            class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-gray-400 text-xs font-bold">
                            نفر
                        </div>
                    </div>
                </div>

                <div>
                    <label class="{{ $labelClass }}">ظرفیت کل روز (اختیاری)</label>
                    <div class="relative">
                        <input type="number" name="default_capacity_per_day" min="1" max="10000"
                               class="{{ $inputClass }} text-center dir-ltr pl-12 tabular-nums"
                               value="{{ old('default_capacity_per_day', $settings->default_capacity_per_day) }}"
                               placeholder="نامحدود">
                        <div
                            class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-gray-400 text-xs font-bold">
                            نفر
                        </div>
                    </div>
                </div>
            </x-ui.accordion-card>

            <div x-data="{ queueEnabled: {{ $queueEnabled ? 'true' : 'false' }} }">
                <x-ui.accordion-card
                    title="مدیریت صف انتظار"
                    subtitle="پیکربندی صف انتظار مراجعین"
                    variant="teal"
                    :open="false"
                    bodyClass="p-4 sm:p-6 space-y-4">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                        </svg>
                    </x-slot:icon>
                    <x-slot:badge>
                        <x-ui.badge x-show="queueEnabled" variant="emerald" size="sm">فعال</x-ui.badge>
                    </x-slot:badge>
                    <div class="flex items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">فعال‌سازی صف انتظار</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">امکان ثبت مراجعین در صف انتظار نوبت</span>
                        </div>
                        <div>
                            <input type="hidden" name="queue_enabled" value="0">
                            <x-ui.toggle name="queue_enabled" value="1" x-model="queueEnabled" color="emerald"/>
                        </div>
                    </div>

                    <p class="text-[11px] text-gray-400 dark:text-gray-500 leading-relaxed">
                        با فعال بودن این گزینه، فیلد سیستمی «صف انتظار نوبت» در پرونده مراجعین فعال شده و صف عمومی یا
                        اختصاصی {{ $servicesLabel }} در دسترس خواهد بود.
                    </p>

                    <div x-show="queueEnabled" x-transition
                         class="pt-4 border-t border-gray-100 dark:border-gray-700/60">
                        <label class="{{ $labelClass }}">حداکثر ظرفیت صف (اختیاری)</label>
                        <div class="relative">
                            <input type="number" name="queue_max_size" min="1" max="100000"
                                   class="{{ $inputClass }} text-center dir-ltr pl-12 tabular-nums"
                                   value="{{ old('queue_max_size', $settings->queue_max_size) }}"
                                   placeholder="نامحدود (خالی)">
                            <div
                                class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-gray-400 text-xs font-bold">
                                نفر
                            </div>
                        </div>
                    </div>
                </x-ui.accordion-card>
            </div>

            <div x-data="{ clientScheduleEnabled: {{ $clientScheduleEnabled ? 'true' : 'false' }} }">
                <x-ui.accordion-card
                    title="برنامه زمانی هفتگی مراجعین"
                    subtitle="مدیریت ساعات حضور و اوقات آزاد بیماران"
                    variant="indigo"
                    :open="false"
                    bodyClass="p-4 sm:p-6 space-y-4">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                    </x-slot:icon>
                    <x-slot:badge>
                        <x-ui.badge x-show="clientScheduleEnabled" variant="indigo" size="sm">فعال</x-ui.badge>
                    </x-slot:badge>

                    <div class="flex items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">فعال‌سازی در پرونده مراجعین</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">ثبت ساعات آزاد و مرخصی در پرونده</span>
                        </div>
                        <div>
                            <input type="hidden" name="client_schedule_enabled" value="0">
                            <x-ui.toggle name="client_schedule_enabled" value="1" x-model="clientScheduleEnabled"
                                         color="indigo"/>
                        </div>
                    </div>

                    <div x-show="clientScheduleEnabled" x-transition>
                        <x-ui.alert variant="info" title="وضعیت پیش‌فرض مراجعین">
                            شنبه تا پنج‌شنبه به عنوان زمان آزاد کامل و جمعه به عنوان تعطیل در نظر گرفته می‌شود، مگر
                            اینکه برنامه اختصاصی ثبت شود.
                        </x-ui.alert>
                    </div>
                </x-ui.accordion-card>
            </div>

            <div x-data="{ quickStatusEnabled: {{ $quickStatusEnabled ? 'true' : 'false' }} }">
                <x-ui.accordion-card
                    title="مانیتورینگ زنده"
                    subtitle="پیکربندی پایش بلادرنگ نوبت‌ها"
                    variant="sky"
                    :open="false"
                    bodyClass="p-4 sm:p-6 space-y-4">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                        </svg>
                    </x-slot:icon>
                    <x-slot:badge>
                        <x-ui.badge x-show="quickStatusEnabled" variant="sky" size="sm">فعال</x-ui.badge>
                    </x-slot:badge>

                    <div class="flex items-center justify-between gap-3">
                        <div class="space-y-0.5">
                            <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white block">تغییر وضعیت سریع نوبت‌ها</span>
                            <span class="text-[11px] text-gray-500 dark:text-gray-400 block">تغییر آنی وضعیت در صفحه مانیتورینگ</span>
                        </div>
                        <div>
                            <input type="hidden" name="monitoring_quick_status_enabled" value="0">
                            <x-ui.toggle name="monitoring_quick_status_enabled" value="1" x-model="quickStatusEnabled"
                                         color="indigo"/>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700/60">
                        <label class="{{ $labelClass }}">بازه به‌روزرسانی خودکار (ثانیه)</label>
                        <div class="relative">
                            <input type="number"
                                   name="monitoring_refresh_interval_seconds"
                                   min="5"
                                   max="3600"
                                   step="1"
                                   class="{{ $inputClass }} text-center dir-ltr pl-14 tabular-nums"
                                   value="{{ old('monitoring_refresh_interval_seconds', $settings->monitoring_refresh_interval_seconds ?? 15) }}"
                                   placeholder="15"
                                   required>
                            <div
                                class="absolute inset-y-0 left-3 flex items-center pointer-events-none text-gray-400 text-xs font-bold">
                                ثانیه
                            </div>
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1.5">حداقل ۵ ثانیه (پیش‌فرض: ۱۵ ثانیه).</p>
                    </div>
                </x-ui.accordion-card>
            </div>

            <x-ui.accordion-card
                title="محدوده دسترسی (Scopes)"
                subtitle="تعیین سطح دسترسی سراسری یا شخصی"
                variant="purple"
                :open="false"
                bodyClass="p-4 sm:p-6 space-y-4">
                <x-slot:icon>
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                    </svg>
                </x-slot:icon>

                @foreach([
                    'category_management_scope' => 'مدیریت دسته‌بندی‌ها',
                    'form_management_scope' => 'مدیریت فرم‌ها',
                    'service_category_selection_scope' => 'انتخاب دسته در ' . $serviceLabel,
                    'service_form_selection_scope' => 'انتخاب فرم در ' . $serviceLabel,
                ] as $field => $scopeLabel)
                    <x-ui.select
                        :name="$field"
                        :label="$scopeLabel"
                        :options="$scopeOptions"
                        :value="old($field, $settings->$field ?? 'ALL')"
                        :searchable="false"
                        :clearable="false"
                    />
                @endforeach
            </x-ui.accordion-card>

        </div>
    </div>
</div>
