@php
    /** @var BookingForm $form */
    use Modules\Booking\Entities\BookingForm;
    use Spatie\Permission\Models\Role;

    if (!isset($roles)) {
        $rolesQuery = Role::orderBy('name');
        if (!auth()->user() || !auth()->user()->hasRole('super-admin')) {
            $rolesQuery->where('name', '!=', 'super-admin');
        }
        $roles = $rolesQuery->get();
    }

    $rawFields = old('schema_json.fields', $form->schema_json['fields'] ?? []);
    if (!is_array($rawFields) || count($rawFields) === 0) {
        $rawFields = [
            [
                'label' => '',
                'name' => '',
                'type' => 'text',
                'required' => false,
                'collect_from_online' => false,
                'placeholder' => '',
                'options' => [],
                'icon' => '',
                'role' => '',
                'multiple' => false,
                'lock_current_if_role' => false,
            ],
        ];
    }

    $normalizedFields = collect($rawFields)->values()->map(function ($f, $idx) {
        $opts = $f['options'] ?? '';
        if (is_array($opts)) {
            $opts = implode(',', $opts);
        }
        return [
            '_uid' => 'fld_' . $idx . '_' . uniqid(),
            'label' => (string) ($f['label'] ?? ''),
            'name' => (string) ($f['name'] ?? ''),
            'type' => (string) ($f['type'] ?? 'text'),
            'placeholder' => (string) ($f['placeholder'] ?? ''),
            'options' => (string) $opts,
            'icon' => (string) ($f['icon'] ?? ''),
            'role' => (string) ($f['role'] ?? ''),
            'multiple' => !empty($f['multiple']),
            'lock_current_if_role' => !empty($f['lock_current_if_role']),
            'required' => !empty($f['required']),
            'collect_from_online' => !empty($f['collect_from_online']),
        ];
    })->all();

    $selectedFormType = (string) old('form_type', $form->form_type ?? BookingForm::TYPE_CUSTOM);
    $selectedStatus = (string) old('status', $form->status ?? BookingForm::STATUS_ACTIVE);

    $formTypeOptions = [
        ['value' => BookingForm::TYPE_CUSTOM, 'label' => 'شخصی‌سازی (فیلدهای دلخواه)'],
        ['value' => BookingForm::TYPE_TOOTH_NUMBER, 'label' => 'شماره دندان'],
    ];

    $statusOptions = [
        ['value' => BookingForm::STATUS_ACTIVE, 'label' => 'فعال'],
        ['value' => BookingForm::STATUS_INACTIVE, 'label' => 'غیرفعال'],
    ];

    $fieldTypeOptions = [
        ['value' => 'text', 'label' => 'متنی / تک‌خطی (text)'],
        ['value' => 'number', 'label' => 'عددی (number)'],
        ['value' => 'email', 'label' => 'پست الکترونیک (email)'],
        ['value' => 'tel', 'label' => 'شماره تلفن (tel)'],
        ['value' => 'date', 'label' => 'تاریخ (date)'],
        ['value' => 'time', 'label' => 'زمان (time)'],
        ['value' => 'textarea', 'label' => 'متن چندخطی / توضیحات (textarea)'],
        ['value' => 'select', 'label' => 'منوی افتادنی (select)'],
        ['value' => 'radio', 'label' => 'دکمه رادیویی / تک‌انتخابی (radio)'],
        ['value' => 'checkbox', 'label' => 'چک‌باکس / چندانتخابی (checkbox)'],
        ['value' => 'range', 'label' => 'اسلایدر بازه‌ای (range) — گزینه‌ها: حداقل,حداکثر'],
        ['value' => 'select-user-by-role', 'label' => 'انتخاب کاربر بر اساس نقش'],
    ];

    $roleOptions = collect([['value' => '', 'label' => 'همه نقش‌ها (انتخاب نقش)']])
        ->merge($roles->map(fn ($r) => ['value' => (string) $r->name, 'label' => (string) $r->name]))
        ->values()
        ->all();

    $inputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/60 px-3.5 text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:bg-white dark:focus:bg-gray-900 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
    $fieldInputClass = 'w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-3.5 text-sm font-medium text-gray-900 dark:text-white placeholder:text-gray-400 dark:placeholder:text-gray-500 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-hidden transition-all';
    $labelClass = 'block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5';
    $errorClass = 'text-xs font-semibold text-rose-600 dark:text-rose-400 mt-1.5';
@endphp

<div x-data="bookingFormBuilder({
    initialFormType: @js($selectedFormType),
    initialFields: @js($normalizedFields),
    fieldTypeOptions: @js($fieldTypeOptions),
    roleOptions: @js($roleOptions),
})" class="space-y-6">

    <x-ui.accordion-card
        title="مشخصات پایه فرم"
        subtitle="عنوان فرم، نوع عملکرد و وضعیت فعال‌سازی آن در سیستم نوبت‌دهی"
        variant="indigo"
        class="relative z-40"
    >
        <x-slot:icon>
            <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
            </svg>
        </x-slot:icon>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
            <div class="md:col-span-2">
                <label for="booking_form_name" class="{{ $labelClass }}">
                    نام فرم <span class="text-rose-500">*</span>
                </label>
                <input id="booking_form_name"
                       type="text"
                       name="name"
                       value="{{ old('name', $form->name ?? '') }}"
                       required
                       placeholder="مثلاً: فرم اطلاعات تکمیلی دندانپزشکی، فرم پذیرش اولیه"
                       class="{{ $inputClass }}">
                @error('name')
                <p class="{{ $errorClass }}">{{ $message }}</p>
                @enderror
            </div>

            <div class="relative z-30">
                <label class="{{ $labelClass }}">نوع فرم</label>
                <x-ui.select
                    name="form_type"
                    :options="$formTypeOptions"
                    :value="$selectedFormType"
                    :searchable="false"
                    :clearable="false"
                    @change="formType = $event.detail; window.toast?.info($event.detail === 'TOOTH_NUMBER' ? 'حالت انتخاب خودکار شماره دندان فعال شد.' : 'حالت فرم سفارشی فعال شد.', 'نوع فرم')"
                />
                @error('form_type')
                <p class="{{ $errorClass }}">{{ $message }}</p>
                @enderror
            </div>

            <div class="relative z-20">
                <label class="{{ $labelClass }}">وضعیت انتشار</label>
                <x-ui.select
                    name="status"
                    :options="$statusOptions"
                    :value="$selectedStatus"
                    :searchable="false"
                    :clearable="false"
                />
                @error('status')
                <p class="{{ $errorClass }}">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </x-ui.accordion-card>

    <div x-show="formType === 'TOOTH_NUMBER'" x-cloak>
        <x-ui.alert variant="info" title="فرم استاندارد شماره دندان">
            در این حالت، فیلد اختصاصی انتخاب شماره دندان (<span class="font-mono text-xs">tooth_number</span>) به‌صورت
            خودکار برای فرم ثبت می‌شود و نیازی به تعریف فیلد دستی نیست.
        </x-ui.alert>
    </div>

    <div x-show="formType !== 'TOOTH_NUMBER'" x-cloak class="relative z-30">
        <x-ui.accordion-card
            title="فیلدهای فرم"
            subtitle="تعریف فیلدها، نوع ورودی، گزینه‌ها و تنظیمات دریافت از کاربر آنلاین"
            variant="sky"
            class="relative z-30"
        >
            <x-slot:icon>
                <svg class="w-4.5 h-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/>
                </svg>
            </x-slot:icon>

            <x-slot:badge>
                <span
                    class="px-2.5 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 text-[11px] font-black tabular-nums"
                    x-text="toFa(fields.length) + ' فیلد'"></span>
            </x-slot:badge>

            <x-slot:actions>
                <button type="button"
                        @click="addField()"
                        class="inline-flex items-center gap-1.5 px-3 sm:px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-all active:scale-95 cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>افزودن فیلد</span>
                </button>
            </x-slot:actions>

            <div class="space-y-4">
                <template x-for="(field, idx) in fields" :key="field._uid">
                    <div @click="activeFieldIdx = idx"
                         @focusin="activeFieldIdx = idx"
                         @click.outside="if (activeFieldIdx === idx) activeFieldIdx = null"
                         :class="activeFieldIdx === idx ? 'z-40' : 'z-10'"
                         class="relative rounded-2xl border border-gray-200/80 dark:border-gray-700/70 bg-gray-50/50 dark:bg-gray-900/30 p-4 space-y-4 transition-all">
                        <div
                            class="flex items-center justify-between gap-2 pb-2.5 border-b border-gray-200/60 dark:border-gray-700/60">
                            <div class="flex items-center gap-2 min-w-0">
                                <span
                                    class="w-6 h-6 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-300 border border-indigo-100 dark:border-indigo-800/50 text-xs font-black flex items-center justify-center tabular-nums shrink-0"
                                    x-text="toFa(idx + 1)"></span>
                                <span class="text-xs sm:text-sm font-black text-gray-800 dark:text-gray-100 truncate"
                                      x-text="field.label.trim() ? field.label : 'فیلد جدید بدون عنوان'"></span>
                            </div>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button"
                                        @click="moveField(idx, -1)"
                                        :disabled="idx === 0"
                                        :class="idx === 0 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-200/70 dark:hover:bg-gray-700 cursor-pointer'"
                                        title="انتقال به بالا"
                                        class="w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 flex items-center justify-center transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/>
                                    </svg>
                                </button>
                                <button type="button"
                                        @click="moveField(idx, 1)"
                                        :disabled="idx === fields.length - 1"
                                        :class="idx === fields.length - 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-gray-200/70 dark:hover:bg-gray-700 cursor-pointer'"
                                        title="انتقال به پایین"
                                        class="w-8 h-8 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 flex items-center justify-center transition-colors">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>

                                <x-ui.delete-button size="sm" @confirmed="removeField(idx)"/>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5 items-end">
                            <div class="lg:col-span-2">
                                <label class="{{ $labelClass }}">
                                    برچسب فیلد <span class="text-rose-500">*</span>
                                </label>
                                <input type="text"
                                       :name="`schema_json[fields][${idx}][label]`"
                                       x-model="field.label"
                                       @input="onLabelInput(idx)"
                                       :required="formType !== 'TOOTH_NUMBER'"
                                       :disabled="formType === 'TOOTH_NUMBER'"
                                       placeholder="مثلاً: تاریخ تولد، توضیحات، آدرس"
                                       class="{{ $fieldInputClass }}">
                            </div>

                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">نام
                                        سیستمی</label>
                                    <span class="text-[10px] text-gray-400">یکتا و خودکار</span>
                                </div>
                                <div class="relative">
                                    <input type="text"
                                           :name="`schema_json[fields][${idx}][name]`"
                                           x-model="field.name"
                                           dir="ltr"
                                           :required="formType !== 'TOOTH_NUMBER'"
                                           :disabled="formType === 'TOOTH_NUMBER'"
                                           placeholder="field_..."
                                           class="{{ $fieldInputClass }} pl-9">
                                    <button type="button"
                                            @click="refreshFieldName(idx)"
                                            title="تولید شناسه جدید"
                                            class="absolute left-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label class="{{ $labelClass }}">نوع فیلد</label>
                                <input type="hidden"
                                       :name="`schema_json[fields][${idx}][type]`"
                                       :value="field.type"
                                       :disabled="formType === 'TOOTH_NUMBER'">
                                <x-ui.select
                                    :searchable="true"
                                    :clearable="false"
                                    dynamicOptions="fieldTypeOptions"
                                    dynamicValue="field.type"
                                    @change="field.type = $event.detail"
                                />
                            </div>

                            <div>
                                <label class="{{ $labelClass }}">متن راهنما (Placeholder)</label>
                                <input type="text"
                                       :name="`schema_json[fields][${idx}][placeholder]`"
                                       x-model="field.placeholder"
                                       :disabled="formType === 'TOOTH_NUMBER'"
                                       placeholder="متن داخل فیلد..."
                                       class="{{ $fieldInputClass }}">
                            </div>

                            <div>
                                <label class="{{ $labelClass }}">آیکون (SVG)</label>
                                <input type="text"
                                       :name="`schema_json[fields][${idx}][icon]`"
                                       x-model="field.icon"
                                       :disabled="formType === 'TOOTH_NUMBER'"
                                       dir="ltr"
                                       placeholder="<svg>...</svg>"
                                       class="{{ $fieldInputClass }}">
                            </div>

                            <div class="sm:col-span-2 lg:col-span-6"
                                 x-show="['select', 'radio', 'checkbox', 'range'].includes(field.type) || field.options.trim() !== ''">
                                <label class="{{ $labelClass }}">
                                    گزینه‌ها (جداشده با ویرگول انگلیسی <span class="font-mono">,</span>)
                                </label>
                                <input type="text"
                                       :name="`schema_json[fields][${idx}][options]`"
                                       x-model="field.options"
                                       :disabled="formType === 'TOOTH_NUMBER'"
                                       placeholder="مثلاً: گزینه اول,گزینه دوم,گزینه سوم"
                                       class="{{ $fieldInputClass }}">
                            </div>
                        </div>

                        <div x-show="field.type === 'select-user-by-role'" x-cloak
                             class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 p-3.5 rounded-xl bg-white dark:bg-gray-800 border border-indigo-100 dark:border-indigo-800/50 items-center">
                            <div>
                                <label class="{{ $labelClass }}">نقش هدف (Role)</label>
                                <input type="hidden"
                                       :name="`schema_json[fields][${idx}][role]`"
                                       :value="field.role"
                                       :disabled="formType === 'TOOTH_NUMBER'">
                                <x-ui.select
                                    :searchable="true"
                                    :clearable="false"
                                    dynamicOptions="roleOptions"
                                    dynamicValue="field.role"
                                    @change="field.role = $event.detail"
                                />
                            </div>

                            <div class="sm:col-span-2 flex flex-wrap items-center gap-5 sm:pt-5">
                                <div class="inline-flex items-center gap-2.5">
                                    <x-ui.toggle
                                        size="sm"
                                        x-bind:name="`schema_json[fields][${idx}][multiple]`"
                                        x-model="field.multiple"
                                        x-bind:disabled="formType === 'TOOTH_NUMBER'"
                                    />
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200">انتخاب چندگانه (Multiple)</span>
                                </div>

                                <div class="inline-flex items-center gap-2.5">
                                    <x-ui.toggle
                                        size="sm"
                                        x-bind:name="`schema_json[fields][${idx}][lock_current_if_role]`"
                                        x-model="field.lock_current_if_role"
                                        x-bind:disabled="formType === 'TOOTH_NUMBER'"
                                    />
                                    <span class="text-xs font-bold text-gray-700 dark:text-gray-200">قفل روی کاربر فعلی (در صورت داشتن نقش)</span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-6 pt-1">
                            <div class="inline-flex items-center gap-2.5">
                                <x-ui.toggle
                                    size="sm"
                                    x-bind:name="`schema_json[fields][${idx}][required]`"
                                    x-model="field.required"
                                    x-bind:disabled="formType === 'TOOTH_NUMBER'"
                                />
                                <span
                                    class="text-xs font-bold text-gray-700 dark:text-gray-200">فیلد الزامی (ضروری)</span>
                            </div>

                            <div class="inline-flex items-center gap-2.5">
                                <x-ui.toggle
                                    size="sm"
                                    x-bind:name="`schema_json[fields][${idx}][collect_from_online]`"
                                    x-model="field.collect_from_online"
                                    x-bind:disabled="formType === 'TOOTH_NUMBER'"
                                />
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-200">دریافت از کاربر در رزرو آنلاین</span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            @error('schema_json.fields')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            @error('schema_json.fields.*.name')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            @error('schema_json.fields.*.label')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
            @error('schema_json.fields.*.type')<p class="{{ $errorClass }}">{{ $message }}</p>@enderror
        </x-ui.accordion-card>
    </div>
</div>

@once
    <script>
        function bookingFormBuilder(config) {
            return {
                formType: config.initialFormType || 'CUSTOM',
                fields: Array.isArray(config.initialFields) ? config.initialFields : [],
                fieldTypeOptions: Array.isArray(config.fieldTypeOptions) ? config.fieldTypeOptions : [],
                roleOptions: Array.isArray(config.roleOptions) ? config.roleOptions : [],
                activeFieldIdx: null,

                init() {
                    this.fields.forEach((f, idx) => {
                        if (!f.name || !String(f.name).trim()) {
                            this.fields[idx].name = this.generateUniqueFieldId('field');
                        }
                    });
                },

                toFa(val) {
                    return String(val ?? '').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
                },

                getAllUsedNames(excludeIdx = -1) {
                    const names = new Set();
                    this.fields.forEach((f, idx) => {
                        if (idx === excludeIdx) return;
                        const val = String(f.name || '').trim().toLowerCase();
                        if (val) names.add(val);
                    });
                    return names;
                },

                generateUniqueFieldId(base = 'field', excludeIdx = -1) {
                    const used = this.getAllUsedNames(excludeIdx);
                    const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
                    const cleanBase = String(base || 'field')
                        .toLowerCase()
                        .replace(/[^a-z0-9_]/g, '_')
                        .replace(/_+/g, '_')
                        .replace(/^_+|_+$/g, '') || 'field';

                    let candidate = '';
                    let attempts = 0;
                    do {
                        let rand = '';
                        for (let i = 0; i < 5; i++) {
                            rand += chars.charAt(Math.floor(Math.random() * chars.length));
                        }
                        candidate = `${cleanBase}_${rand}`;
                        attempts++;
                    } while (used.has(candidate) && attempts < 100);

                    return candidate;
                },

                inferBaseFromLabel(label) {
                    const trimmed = String(label || '').trim();
                    if (trimmed && /^[a-zA-Z0-9_\s-]+$/.test(trimmed)) {
                        return trimmed.toLowerCase().replace(/[\s-]+/g, '_');
                    }
                    return 'field';
                },

                onLabelInput(idx) {
                    const f = this.fields[idx];
                    if (f && (!f.name || !String(f.name).trim())) {
                        f.name = this.generateUniqueFieldId(this.inferBaseFromLabel(f.label), idx);
                    }
                },

                refreshFieldName(idx) {
                    const f = this.fields[idx];
                    if (!f) return;
                    f.name = this.generateUniqueFieldId(this.inferBaseFromLabel(f.label), idx);
                    window.toast?.info('شناسه سیستمی جدید برای فیلد تولید شد.', 'شناسه فیلد');
                },

                addField() {
                    this.fields.push({
                        _uid: 'fld_' + Date.now() + '_' + Math.random().toString(36).slice(2, 7),
                        label: '',
                        name: this.generateUniqueFieldId('field'),
                        type: 'text',
                        placeholder: '',
                        options: '',
                        icon: '',
                        role: '',
                        multiple: false,
                        lock_current_if_role: false,
                        required: false,
                        collect_from_online: false,
                    });
                    window.toast?.success('فیلد جدید به فرم اضافه شد.', 'افزودن فیلد');
                },

                removeField(idx) {
                    this.fields.splice(idx, 1);
                    window.toast?.success('فیلد با موفقیت حذف شد.', 'حذف فیلد');
                },

                moveField(idx, delta) {
                    const target = idx + delta;
                    if (target < 0 || target >= this.fields.length) return;
                    const item = this.fields.splice(idx, 1)[0];
                    this.fields.splice(target, 0, item);
                    window.toast?.info('ترتیب نمایش فیلد جابه‌جا شد.', 'چیدمان فرم');
                },
            };
        }
    </script>
@endonce
