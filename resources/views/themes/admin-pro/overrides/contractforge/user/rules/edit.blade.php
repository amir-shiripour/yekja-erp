@extends('layouts.user')

@php
    $templateOptions = collect($templates ?? [])->map(fn ($tpl) => [
        'value' => (string) $tpl->id,
        'label' => $tpl->name . ' — ' . \Modules\ContractForge\Services\ContractModuleHelper::getEntityTypeLabel((string) $tpl->entity_type),
        'entity' => (string) $tpl->entity_type,
    ])->values()->all();

    $entityOptions = collect($entityTypes ?? [])->map(fn ($lbl, $val) => [
        'value' => (string) $val,
        'label' => $lbl,
    ])->values()->all();

    $eventOptions = collect($events ?? [])->map(fn ($lbl, $val) => [
        'value' => (string) $val,
        'label' => $lbl,
    ])->values()->all();

    $currentEntityType = (string) old('entity_type', $rule->entity_type);

    if ($currentEntityType !== '' && ! collect($entityOptions)->pluck('value')->contains($currentEntityType)) {
        $entityOptions[] = [
            'value' => $currentEntityType,
            'label' => \Modules\ContractForge\Services\ContractModuleHelper::getEntityTypeLabel($currentEntityType) . ' (غیرفعال - ماژول مرتبط نصب نیست)',
        ];
    }
    $currentTemplateId = (string) old('template_id', $rule->template_id);
    $currentEvent = (string) old('trigger_event', $rule->trigger_event);
@endphp

@section('title', 'ویرایش قانون قراردادساز')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 pb-32 md:pb-12 space-y-6 sm:space-y-8">
        {{-- Header --}}
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M13 10V3L4 14h7v7l9-11h-7z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            ویرایش قانون قراردادساز
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-ui.action-button :href="route('user.contracts.rules.index')" variant="neutral" size="md"
                                        label="بازگشت به لیست">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                    </x-ui.action-button>
                </div>
            </div>
        </header>

        <form action="{{ route('user.contracts.rules.update', $rule->id) }}" method="POST" id="ruleForm"
              class="space-y-6">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                {{-- Main Column --}}
                <div class="lg:col-span-2 space-y-6">
                    <x-ui.accordion-card title="اطلاعات کلی قانون" :open="true">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">نام
                                    قانون</label>
                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name', $rule->name) }}"
                                    required
                                    class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition-all"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">قالب
                                    متصل</label>
                                <x-ui.searchable-select
                                    name="template_id"
                                    :options="$templateOptions"
                                    :value="$currentTemplateId"
                                    dynamicOptions="$store.cfRule.templates"
                                    placeholder="انتخاب قالب قرارداد..."
                                    size="lg"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">موجودیت
                                    مرتبط</label>
                                <x-ui.searchable-select
                                    name="entity_type"
                                    :options="$entityOptions"
                                    :value="$currentEntityType"
                                    data-cf-entity-select
                                    placeholder="انتخاب موجودیت..."
                                    size="lg"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">رویداد
                                    فعال‌ساز</label>
                                <x-ui.searchable-select
                                    name="trigger_event"
                                    :options="$eventOptions"
                                    :value="$currentEvent"
                                    dynamicOptions="$store.cfRule.events"
                                    placeholder="انتخاب رویداد..."
                                    size="lg"
                                />
                            </div>
                        </div>
                    </x-ui.accordion-card>

                    <x-ui.accordion-card title="شرط‌های ارزیابی" :open="true">
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-300">ارزیابی شرط‌ها با عملگر:</span>
                                    <x-ui.segmented-button
                                        name="conditions[operator]"
                                        :options="[
                                            'AND' => 'همه شرط‌ها (AND)',
                                            'OR' => 'حداقل یک شرط (OR)',
                                        ]"
                                        :value="$rule->conditions['operator'] ?? 'AND'"
                                        size="sm"
                                    />
                                </div>

                                <x-ui.action-button type="button" variant="indigo" size="sm" label="افزودن شرط"
                                                    onclick="addConditionRow()">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                              d="M12 4v16m8-8H4"/>
                                    </svg>
                                </x-ui.action-button>
                            </div>

                            <div id="conditionsContainer" class="space-y-3">
                                {{-- Existing condition rows loaded via JS --}}
                            </div>
                        </div>
                    </x-ui.accordion-card>
                </div>

                {{-- Sidebar --}}
                <div class="space-y-6 lg:sticky lg:top-20">
                    <x-ui.accordion-card title="تنظیمات پیشرفته" subtitle="اولویت اجرا و کنترل وضعیت‌ها" :open="true">
                        <div class="space-y-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">اولویت
                                    اجرا</label>
                                <input
                                    type="number"
                                    name="priority"
                                    value="{{ old('priority', $rule->priority) }}"
                                    required
                                    class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                >
                            </div>

                            <div
                                class="pt-3 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-gray-800 dark:text-gray-100">جلوگیری از ایجاد
                                        تکراری</p>
                                </div>
                                <x-ui.toggle name="prevent_duplicate" :checked="(bool) $rule->prevent_duplicate"
                                             color="indigo"/>
                            </div>

                            <div id="statusesBlock" class="pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-3">وضعیت‌های
                                    تحریک</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach($statuses as $k => $v)
                                        @php
                                            $checked = is_array($rule->trigger_statuses) && in_array($k, $rule->trigger_statuses);
                                        @endphp
                                        <div
                                            class="p-2.5 rounded-xl border border-gray-200/70 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30">
                                            <x-ui.checkbox
                                                name="trigger_statuses[]"
                                                :value="$k"
                                                :checked="$checked"
                                                :label="$v"
                                            />
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </x-ui.accordion-card>
                </div>
            </div>

            <x-ui.submit-bar
                submit-label="به‌روزرسانی قانون"
                :cancel-href="route('user.contracts.rules.index')"
                cancel-label="انصراف و بازگشت"
            />
        </form>
    </div>

    <template id="cf-rule-delete-btn-tpl">
        <x-ui.delete-button size="sm" @confirmed="removeConditionRow($el.closest('.cf-rule-row')?.id)"/>
    </template>

    <script>
        let conditionCounter = 0;
        let cfRuleSelectSeq = 0;
        window.__cfRuleSelectRegistry = window.__cfRuleSelectRegistry || {};

        const clients = @json($clients);
        const statuses = @json($statuses);
        const paymentOptions = @json($paymentOptions);
        const sysCurrency = '{{ $sysCurrency }}';
        const conditionFieldsByEntityType = @json($conditionFieldsByEntityType ?? []);
        let availableFields = {};

        const eventsByEntityType = @json($eventsByEntityType ?? []);
        const roleLabels = @json(collect($roles)->mapWithKeys(fn ($r) => [$r->name => ($r->display_name ?: $r->name)])->all());

        const CF_ENTITY_ALIASES = {
            field_service_technician: ['field_service_technician', 'technician_onboarding'],
            technician_onboarding: ['technician_onboarding', 'field_service_technician'],
        };

        const cfAllTemplates = @json($templateOptions ?? []);
        const cfAllEvents = @json($eventsByEntityType ?? []);
        const cfInitialEntity = @json($currentEntityType ?? '');

        function cfRegisterRuleStore() {
            if (!window.Alpine || typeof window.Alpine.store !== 'function') return;
            if (window.Alpine.store('cfRule')) return;

            window.Alpine.store('cfRule', {
                entity: cfInitialEntity,
                templates: cfAllTemplates.filter(t => !t.entity || t.entity === cfInitialEntity),
                events: Object.entries(cfAllEvents[cfInitialEntity] || {}).map(([value, label]) => ({value, label})),
                setEntity(value) {
                    this.entity = value;
                    this.templates = cfAllTemplates.filter(t => !t.entity || t.entity === value);
                    this.events = Object.entries(cfAllEvents[value] || {}).map(([v, l]) => ({value: v, label: l}));
                },
            });
        }

        if (window.Alpine) {
            cfRegisterRuleStore();
        } else {
            document.addEventListener('alpine:init', cfRegisterRuleStore);
        }

        function refreshEntityUi() {
            const entityType = getEntityTypeValue();

            if (window.Alpine && window.Alpine.store && window.Alpine.store('cfRule')) {
                window.Alpine.store('cfRule').setEntity(entityType);
            }

            const isUser = entityType === 'user';
            const statusesBlock = document.getElementById('statusesBlock');
            if (statusesBlock) statusesBlock.classList.toggle('hidden', isUser);
        }

        let cfLastEntityValue = null;

        function cfWatchEntity() {
            const value = getEntityTypeValue();
            if (value === cfLastEntityValue) return;
            cfLastEntityValue = value;
            refreshEntityUi();
        }

        const CF_RULE_OPERATORS = [
            {value: 'equals', label: 'برابر باشد با'},
            {value: 'not_equals', label: 'مخالف باشد با'},
            {value: 'contains', label: 'شامل شود'},
            {value: 'in', label: 'یکی از موارد باشد'},
            {value: 'not_in', label: 'هیچ‌کدام از موارد نباشد'},
            {value: 'gt', label: 'بزرگتر از'},
            {value: 'gte', label: 'بزرگتر یا مساوی'},
            {value: 'lt', label: 'کوچکتر از'},
            {value: 'lte', label: 'کوچکتر یا مساوی'},
            {value: 'is_null', label: 'خالی باشد'},
            {value: 'is_not_null', label: 'پر باشد'},
        ];

        function cfRuleEscapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        window.cfRuleSearchableSelect = function (key) {
            const cfg = window.__cfRuleSelectRegistry[key] || {
                options: [],
                selected: '',
                placeholder: 'انتخاب کنید...',
                onChange: null
            };
            return {
                open: false,
                openUp: false,
                search: '',
                selected: String(cfg.selected ?? ''),
                options: cfg.options || [],
                placeholder: cfg.placeholder || 'انتخاب کنید...',
                get label() {
                    const found = this.options.find(o => String(o.value) === String(this.selected));
                    return found ? found.label : this.placeholder;
                },
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    return q ? this.options.filter(o => String(o.label).toLowerCase().includes(q)) : this.options;
                },
                toggleOpen(el) {
                    this.open = !this.open;
                    if (this.open && el && el.getBoundingClientRect) {
                        const rect = el.getBoundingClientRect();
                        this.openUp = (window.innerHeight - rect.bottom) < 320;
                    }
                },
                pick(val) {
                    this.selected = String(val);
                    this.open = false;
                    this.search = '';
                    if (typeof cfg.onChange === 'function') {
                        cfg.onChange(this.selected);
                    }
                },
            };
        };

        function cfRuleBuildSelect(name, options, selectedValue, placeholder = 'انتخاب کنید...', wrapperClass = 'min-w-[175px]', onChange = null) {
            const key = 'cf_rule_sel_' + (++cfRuleSelectSeq);
            window.__cfRuleSelectRegistry[key] = {
                options: options.map(o => ({value: String(o.value), label: String(o.label)})),
                selected: String(selectedValue ?? ''),
                placeholder,
                onChange,
            };

            return `
                <div class="relative ${wrapperClass}" x-data="cfRuleSearchableSelect('${key}')" @click.outside="open = false" @keydown.escape.window="open = false">
                    <input type="hidden" name="${cfRuleEscapeHtml(name)}" :value="selected">
                    <button type="button" @click="toggleOpen($el)"
                        class="w-full h-10 px-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs font-medium text-gray-800 dark:text-gray-100 flex items-center justify-between gap-2 hover:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 transition-all">
                        <span class="truncate" :class="selected === '' ? 'text-gray-400' : ''" x-text="label"></span>
                        <svg class="w-3.5 h-3.5 text-gray-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open" x-transition.opacity.duration.120ms style="display:none;"
                        :class="openUp ? 'bottom-full mb-1.5' : 'mt-1.5'"
                        class="absolute z-[80] w-full min-w-[200px] rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-xl overflow-hidden">
                        <div class="p-2 border-b border-gray-100 dark:border-gray-700/70">
                            <input type="text" x-model="search" placeholder="جستجو..."
                                class="w-full h-8 px-2.5 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 text-xs text-gray-800 dark:text-gray-100 focus:outline-none focus:border-indigo-500">
                        </div>
                        <div class="max-h-52 overflow-y-auto py-1">
                            <template x-for="opt in filtered" :key="opt.value">
                                <button type="button" @click="pick(opt.value)"
                                    class="w-full text-right px-3 py-2 text-xs transition-colors flex items-center justify-between gap-2"
                                    :class="String(selected) === String(opt.value) ? 'bg-indigo-50 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/60'">
                                    <span class="truncate" x-text="opt.label"></span>
                                    <svg x-show="String(selected) === String(opt.value)" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>
                            <div x-show="filtered.length === 0" class="px-3 py-2 text-xs text-gray-400 text-center">موردی یافت نشد</div>
                        </div>
                    </div>
                </div>
            `;
        }

        function getEntityTypeValue() {
            const el = document.querySelector('input[name="entity_type"], select[name="entity_type"]');
            return el && el.value ? el.value : Object.keys(conditionFieldsByEntityType)[0];
        }

        function refreshAvailableFields() {
            const entityType = getEntityTypeValue();
            availableFields = conditionFieldsByEntityType[entityType] || {};
        }

        refreshAvailableFields();

        let debounceTimer;
        window.searchPatients = function (input, rowNum) {
            const query = input.value;
            const dropdown = document.getElementById(`patient_dropdown_${rowNum}`);
            if (!dropdown) return;

            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                dropdown.innerHTML = '<div class="p-2.5 text-xs text-gray-500">در حال جستجو...</div>';
                dropdown.classList.remove('hidden');

                fetch(`/user/contracts/rules/search-clients?q=${encodeURIComponent(query)}`)
                    .then(response => response.json())
                    .then(data => {
                        dropdown.innerHTML = '';
                        if (data.length === 0) {
                            dropdown.innerHTML = '<div class="p-2.5 text-xs text-gray-500">موردی یافت نشد.</div>';
                            return;
                        }
                        data.forEach(client => {
                            const option = document.createElement('div');
                            option.className = 'p-2.5 hover:bg-indigo-50 dark:hover:bg-indigo-900/40 cursor-pointer text-xs border-b border-gray-100 dark:border-gray-800 last:border-0';

                            let subDetails = [];
                            if (client.phone) subDetails.push(`تلفن: ${client.phone}`);
                            if (client.case_number) subDetails.push(`پرونده: ${client.case_number}`);
                            if (client.national_code) subDetails.push(`کدملی: ${client.national_code}`);
                            if (client.username) subDetails.push(`کاربری: ${client.username}`);

                            const detailsStr = subDetails.length > 0 ? `<div class="text-gray-400 text-[11px] mt-0.5">${cfRuleEscapeHtml(subDetails.join(' - '))}</div>` : '';
                            option.innerHTML = `<div class="font-semibold text-gray-900 dark:text-gray-100">${cfRuleEscapeHtml(client.full_name)}</div>${detailsStr}`;
                            option.onclick = () => {
                                input.value = client.full_name;
                                document.getElementById(`hidden_patient_${rowNum}`).value = client.full_name;
                                dropdown.classList.add('hidden');
                            };
                            dropdown.appendChild(option);
                        });
                    })
                    .catch(() => {
                        dropdown.innerHTML = '<div class="p-2.5 text-xs text-rose-500 font-semibold">خطا در دریافت اطلاعات.</div>';
                    });
            }, 300);
        };

        window.formatPriceInput = function (input) {
            let value = input.value.replace(/,/g, '').replace(/\D/g, '');
            const rowNum = input.dataset.row;
            const hiddenInput = document.getElementById(`hidden_value_${rowNum}`);
            if (hiddenInput) hiddenInput.value = value;
            input.value = value ? Number(value).toLocaleString() : '';
        };

        document.addEventListener('click', (e) => {
            document.querySelectorAll('.patient-dropdown-list').forEach(dropdown => {
                if (!dropdown.contains(e.target) && dropdown.previousElementSibling && !dropdown.previousElementSibling.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });
        });

        function updateValueField(rowNum, selectedField, currentValue = '') {
            const container = document.getElementById(`value_container_${rowNum}`);
            if (!container) return;

            let html = '';
            if (selectedField === 'patient_name') {
                html = `
                    <div class="relative flex-1 min-w-[200px]">
                        <input type="hidden" id="hidden_patient_${rowNum}" name="conditions[rules][${rowNum}][value]" value="${cfRuleEscapeHtml(currentValue)}">
                        <input type="text" value="${cfRuleEscapeHtml(currentValue)}" onfocus="searchPatients(this, ${rowNum})" oninput="searchPatients(this, ${rowNum})" class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100 placeholder-gray-400" placeholder="جستجوی بیمار (نام، تلفن، کدملی...)">
                        <div id="patient_dropdown_${rowNum}" class="patient-dropdown-list hidden absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl"></div>
                    </div>
                `;
            } else if (selectedField === 'plan_status') {
                const statusOpts = Object.values(statuses).map(v => ({value: v, label: v}));
                html = cfRuleBuildSelect(`conditions[rules][${rowNum}][value]`, statusOpts, currentValue || '', 'انتخاب وضعیت...', 'flex-1 min-w-[160px]');
            } else if (selectedField === 'installment_option_title') {
                const payOpts = (paymentOptions || []).map(opt => ({value: opt, label: opt}));
                html = cfRuleBuildSelect(`conditions[rules][${rowNum}][value]`, payOpts, currentValue || '', 'انتخاب روش پرداخت...', 'flex-1 min-w-[160px]');
            } else if (selectedField === 'plan_total' || selectedField === 'plan_final_payable') {
                const cleanValue = currentValue ? String(currentValue).replace(/,/g, '') : '';
                const formattedValue = cleanValue ? Number(cleanValue).toLocaleString() : '';
                html = `
                    <div class="flex items-center gap-2 flex-1 min-w-[200px]">
                        <input type="hidden" id="hidden_value_${rowNum}" name="conditions[rules][${rowNum}][value]" value="${cfRuleEscapeHtml(cleanValue)}">
                        <input type="text" data-row="${rowNum}" value="${cfRuleEscapeHtml(formattedValue)}" oninput="formatPriceInput(this)" class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100 text-left" placeholder="مثال: 50,000,000">
                        <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">${cfRuleEscapeHtml(sysCurrency)}</span>
                    </div>
                `;
            } else if (selectedField === 'role_names') {
                const selectedRoles = Array.isArray(currentValue)
                    ? currentValue.map(String)
                    : (currentValue ? String(currentValue).split(',').map(v => v.trim()) : []);

                let optionsHtml = '';
                for (const [key, label] of Object.entries(roleLabels)) {
                    optionsHtml += `<option value="${cfRuleEscapeHtml(key)}" ${selectedRoles.includes(key) ? 'selected' : ''}>${cfRuleEscapeHtml(label)}</option>`;
                }

                html = `<select multiple name="conditions[rules][${rowNum}][value][]" class="flex-1 min-w-[180px] min-h-[42px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 py-1.5 text-xs text-gray-900 dark:text-gray-100">${optionsHtml}</select>`;
            } else if (selectedField === 'email_verified' || selectedField === 'two_factor_enabled') {
                const truthy = currentValue === true || currentValue === 1 || currentValue === '1' || currentValue === 'true';
                html = `<select name="conditions[rules][${rowNum}][value]" class="flex-1 min-w-[120px] h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100">
                    <option value="1" ${truthy ? 'selected' : ''}>بله</option>
                    <option value="0" ${!truthy ? 'selected' : ''}>خیر</option>
                </select>`;
            } else if (selectedField === 'account_age_days' || selectedField === 'account_age_years') {
                html = `<input type="number" min="0" step="1" name="conditions[rules][${rowNum}][value]" value="${cfRuleEscapeHtml(currentValue)}" class="flex-1 min-w-[120px] h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100 text-left" placeholder="مثال: 3">`;
            } else if (selectedField === 'created_at') {
                html = `<input type="date" name="conditions[rules][${rowNum}][value]" value="${cfRuleEscapeHtml(currentValue)}" class="flex-1 min-w-[150px] h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100">`;
            } else {
                html = `<input type="text" name="conditions[rules][${rowNum}][value]" value="${cfRuleEscapeHtml(currentValue)}" class="flex-1 min-w-[150px] h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100" placeholder="مقدار مقایسه">`;
            }

            container.innerHTML = html;
            if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                window.Alpine.initTree(container);
            }
        }

        function addConditionRow(data = {}) {
            refreshAvailableFields();
            conditionCounter++;
            const rowNum = conditionCounter;
            const container = document.getElementById('conditionsContainer');

            const row = document.createElement('div');
            row.className = 'cf-rule-row flex flex-wrap items-center gap-3 p-3.5 bg-gray-50/70 dark:bg-gray-900/40 rounded-xl border border-gray-200/70 dark:border-gray-700/60';
            row.id = `condition_row_${rowNum}`;

            const fieldOptions = Object.entries(availableFields).map(([k, v]) => ({value: k, label: v}));
            const fieldVal = data.field || (fieldOptions[0] ? fieldOptions[0].value : '');
            const opVal = data.op || 'equals';

            const fieldSelectHtml = cfRuleBuildSelect(
                `conditions[rules][${rowNum}][field]`,
                fieldOptions,
                fieldVal,
                'انتخاب فیلد...',
                'w-full sm:w-52',
                (newVal) => updateValueField(rowNum, newVal, '')
            );

            const opSelectHtml = cfRuleBuildSelect(
                `conditions[rules][${rowNum}][op]`,
                CF_RULE_OPERATORS,
                opVal,
                'انتخاب عملگر...',
                'w-full sm:w-44'
            );

            row.innerHTML = `
                ${fieldSelectHtml}
                ${opSelectHtml}
                <div id="value_container_${rowNum}" class="flex-1 flex items-center min-w-[160px]"></div>
                <div class="cf-rule-delete-slot shrink-0"></div>
            `;

            const delTpl = document.getElementById('cf-rule-delete-btn-tpl');
            const delSlot = row.querySelector('.cf-rule-delete-slot');
            if (delTpl && delSlot) {
                delSlot.appendChild(delTpl.content.cloneNode(true));
            }

            container.appendChild(row);
            updateValueField(rowNum, fieldVal, data.value || '');

            if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                window.Alpine.initTree(row);
            }
        }

        function removeConditionRow(id) {
            if (!id) return;
            const row = document.getElementById(id);
            if (row) row.remove();
        }

        window.addEventListener('DOMContentLoaded', () => {
            refreshEntityUi();
            cfLastEntityValue = getEntityTypeValue();

            ['click', 'keyup', 'change'].forEach((evt) => {
                document.addEventListener(evt, () => setTimeout(cfWatchEntity, 0));
            });

            const ruleData = @json($rule->conditions['rules'] ?? []);
            if (Object.keys(ruleData).length > 0) {
                Object.values(ruleData).forEach(cond => {
                    addConditionRow(cond);
                });
            }
        });
    </script>
@endsection
