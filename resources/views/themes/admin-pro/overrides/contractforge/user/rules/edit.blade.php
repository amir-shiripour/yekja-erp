@extends('layouts.user')

@php
    $templateOptions = collect($templates ?? [])->map(fn ($tpl) => [
        'value' => (string) $tpl->id,
        'label' => $tpl->name . ' (' . $tpl->entity_type . ')',
    ])->values()->all();

    $entityOptions = collect($entityTypes ?? [])->map(fn ($lbl, $val) => [
        'value' => (string) $val,
        'label' => $lbl,
    ])->values()->all();

    $eventOptions = collect($events ?? [])->map(fn ($lbl, $val) => [
        'value' => (string) $val,
        'label' => $lbl,
    ])->values()->all();
@endphp

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-28 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">ویرایش قانون قراردادساز</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">تغییر و به‌روزرسانی شرط‌ها و تنظیمات قانون «{{ $rule->name }}»</p>
            </div>
            <div>
                <x-ui.action-button :href="route('user.contracts.rules.index')" variant="secondary" size="md">
                    بازگشت به لیست
                </x-ui.action-button>
            </div>
        </div>

        <form action="{{ route('user.contracts.rules.update', $rule->id) }}" method="POST" id="ruleForm">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                {{-- Main Column --}}
                <div class="lg:col-span-2 space-y-6">
                    <x-ui.accordion-card title="اطلاعات کلی قانون" subtitle="نام قانون، قالب متصل و رویداد فعال‌ساز" :open="true">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">نام قانون</label>
                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name', $rule->name) }}"
                                    required
                                    class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none transition-all"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">قالب متصل</label>
                                <x-ui.searchable-select
                                    name="template_id"
                                    :options="$templateOptions"
                                    :value="(string) old('template_id', $rule->template_id)"
                                    placeholder="انتخاب قالب قرارداد..."
                                    size="lg"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">موجودیت مرتبط</label>
                                <x-ui.searchable-select
                                    name="entity_type"
                                    :options="$entityOptions"
                                    :value="(string) old('entity_type', $rule->entity_type)"
                                    placeholder="انتخاب موجودیت..."
                                    size="lg"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">رویداد فعال‌ساز</label>
                                <x-ui.searchable-select
                                    name="trigger_event"
                                    :options="$eventOptions"
                                    :value="(string) old('trigger_event', $rule->trigger_event)"
                                    placeholder="انتخاب رویداد..."
                                    size="lg"
                                />
                            </div>
                        </div>
                    </x-ui.accordion-card>

                    <x-ui.accordion-card title="شرط‌های ارزیابی" subtitle="تعیین شرط‌های فیلترینگ داینامیک برای فیلدهای موجودیت" :open="true">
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

                                <x-ui.action-button type="button" variant="secondary" size="sm" onclick="addConditionRow()">
                                    <x-slot:icon>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                        </svg>
                                    </x-slot:icon>
                                    افزودن شرط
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
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">اولویت اجرا</label>
                                <input
                                    type="number"
                                    name="priority"
                                    value="{{ old('priority', $rule->priority) }}"
                                    required
                                    class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                >
                            </div>

                            <div class="pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                <x-ui.toggle
                                    name="prevent_duplicate"
                                    :checked="(bool) $rule->prevent_duplicate"
                                    label="جلوگیری از ایجاد تکراری"
                                    description="فقط یک قرارداد برای هر موجودیت صادر شود"
                                />
                            </div>

                            <div class="pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-3">وضعیت‌های تحریک (اختیاری)</label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach($statuses as $k => $v)
                                        @php
                                            $checked = is_array($rule->trigger_statuses) && in_array($k, $rule->trigger_statuses);
                                        @endphp
                                        <div class="p-2.5 rounded-xl border border-gray-200/70 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30">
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
                :cancel-url="route('user.contracts.rules.index')"
                cancel-label="انصراف و بازگشت"
            />
        </form>
    </div>

    <script>
        let conditionCounter = 0;
        const clients = @json($clients);
        const statuses = @json($statuses);
        const paymentOptions = @json($paymentOptions);
        const sysCurrency = '{{ $sysCurrency }}';
        const conditionFieldsByEntityType = @json($conditionFieldsByEntityType ?? []);
        let availableFields = {};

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
        window.searchPatients = function(input, rowNum) {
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

                            const detailsStr = subDetails.length > 0 ? `<div class="text-gray-400 text-[11px] mt-0.5">${subDetails.join(' - ')}</div>` : '';
                            option.innerHTML = `<div class="font-semibold text-gray-900 dark:text-gray-100">${client.full_name}</div>${detailsStr}`;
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

        window.formatPriceInput = function(input) {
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
                        <input type="hidden" id="hidden_patient_${rowNum}" name="conditions[rules][${rowNum}][value]" value="${currentValue || ''}">
                        <input type="text" value="${currentValue || ''}" onfocus="searchPatients(this, ${rowNum})" oninput="searchPatients(this, ${rowNum})" class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100 placeholder-gray-400" placeholder="جستجوی بیمار (نام، تلفن، کدملی...)">
                        <div id="patient_dropdown_${rowNum}" class="patient-dropdown-list hidden absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl shadow-xl"></div>
                    </div>
                `;
            } else if (selectedField === 'plan_status') {
                html = `<select name="conditions[rules][${rowNum}][value]" class="flex-1 min-w-[150px] h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100">`;
                html += `<option value="">انتخاب وضعیت...</option>`;
                for (const [k, v] of Object.entries(statuses)) {
                    html += `<option value="${v}" ${currentValue === v ? 'selected' : ''}>${v}</option>`;
                }
                html += `</select>`;
            } else if (selectedField === 'installment_option_title') {
                html = `<select name="conditions[rules][${rowNum}][value]" class="flex-1 min-w-[150px] h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100">`;
                html += `<option value="">انتخاب روش پرداخت...</option>`;
                paymentOptions.forEach(opt => {
                    html += `<option value="${opt}" ${currentValue === opt ? 'selected' : ''}>${opt}</option>`;
                });
                html += `</select>`;
            } else if (selectedField === 'plan_total' || selectedField === 'plan_final_payable') {
                const cleanValue = currentValue ? String(currentValue).replace(/,/g, '') : '';
                const formattedValue = cleanValue ? Number(cleanValue).toLocaleString() : '';
                html = `
                    <div class="flex items-center gap-2 flex-1 min-w-[200px]">
                        <input type="hidden" id="hidden_value_${rowNum}" name="conditions[rules][${rowNum}][value]" value="${cleanValue}">
                        <input type="text" data-row="${rowNum}" value="${formattedValue}" oninput="formatPriceInput(this)" class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100 text-left" placeholder="مثال: 50,000,000">
                        <span class="text-xs text-gray-500 font-semibold whitespace-nowrap">${sysCurrency}</span>
                    </div>
                `;
            } else {
                html = `<input type="text" name="conditions[rules][${rowNum}][value]" value="${currentValue || ''}" class="flex-1 min-w-[150px] h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100" placeholder="مقدار مقایسه">`;
            }

            container.innerHTML = html;
        }

        function addConditionRow(data = {}) {
            refreshAvailableFields();
            conditionCounter++;
            const container = document.getElementById('conditionsContainer');

            const row = document.createElement('div');
            row.className = 'flex flex-wrap items-center gap-3 p-3.5 bg-gray-50/70 dark:bg-gray-900/40 rounded-xl border border-gray-200/70 dark:border-gray-700/60';
            row.id = `condition_row_${conditionCounter}`;

            let fieldsHtml = `<select name="conditions[rules][${conditionCounter}][field]" onchange="updateValueField(${conditionCounter}, this.value)" class="h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100">`;
            for (const [k, v] of Object.entries(availableFields)) {
                fieldsHtml += `<option value="${k}" ${data.field === k ? 'selected' : ''}>${v}</option>`;
            }
            fieldsHtml += `</select>`;

            row.innerHTML = `
                ${fieldsHtml}
                <select name="conditions[rules][${conditionCounter}][op]" class="h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-900 dark:text-gray-100">
                    <option value="equals" ${data.op === 'equals' ? 'selected' : ''}>برابر باشد با</option>
                    <option value="not_equals" ${data.op === 'not_equals' ? 'selected' : ''}>مخالف باشد با</option>
                    <option value="contains" ${data.op === 'contains' ? 'selected' : ''}>شامل شود</option>
                    <option value="gt" ${data.op === 'gt' ? 'selected' : ''}>بزرگتر از</option>
                    <option value="lt" ${data.op === 'lt' ? 'selected' : ''}>کوچکتر از</option>
                    <option value="is_null" ${data.op === 'is_null' ? 'selected' : ''}>خالی باشد</option>
                    <option value="is_not_null" ${data.op === 'is_not_null' ? 'selected' : ''}>پر باشد</option>
                </select>
                <div id="value_container_${conditionCounter}" class="flex-1 flex items-center min-w-[150px]"></div>
                <button type="button" onclick="removeConditionRow('${row.id}')" title="حذف شرط" class="h-9 w-9 inline-flex items-center justify-center rounded-xl border border-rose-200/70 dark:border-rose-900/50 bg-white dark:bg-gray-800 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>
            `;

            container.appendChild(row);

            const fieldVal = data.field || Object.keys(availableFields)[0];
            updateValueField(conditionCounter, fieldVal, data.value);
        }

        function removeConditionRow(id) {
            const row = document.getElementById(id);
            if (row) row.remove();
        }

        window.addEventListener('DOMContentLoaded', () => {
            const ruleData = @json($rule->conditions['rules'] ?? []);
            if (Object.keys(ruleData).length > 0) {
                Object.values(ruleData).forEach(cond => {
                    addConditionRow(cond);
                });
            }
        });
    </script>
@endsection
