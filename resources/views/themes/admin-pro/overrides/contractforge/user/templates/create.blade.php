@extends('layouts.user')

@php
    $entityOptions = collect($entityTypes ?? [])->map(fn ($label, $value) => [
        'value' => $value,
        'label' => $label,
    ])->values()->all();

    $selectedEntityType = old('entity_type', isset($sourceTemplate) ? $sourceTemplate->entity_type : ($entityOptions[0]['value'] ?? ''));
@endphp

@section('content')
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 pb-28 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white dark:bg-gray-800 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 p-6">
            <div>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">ایجاد قالب قرارداد جدید</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">ساختار قرارداد را با بلوک‌های متنی، جدول‌ها و توکن‌های داینامیک طراحی کنید</p>
            </div>
            <div class="flex items-center gap-2">
                <x-ui.action-button :href="route('user.contracts.templates.index')" variant="secondary" size="md">
                    بازگشت به لیست
                </x-ui.action-button>
            </div>
        </div>

        @if(!empty($fieldServiceActive))
            <x-ui.accordion-card title="الگوهای آماده قرارداد تکنسین" subtitle="تکمیل سریع ساختار قالب با کلیک روی یکی از گزینه‌های زیر" :open="false">
                <div class="flex flex-wrap items-center gap-3">
                    <x-ui.action-button type="button" variant="secondary" size="sm" onclick="applyTechnicianPreset('contract')">
                        الگوی آماده قرارداد تکنسین
                    </x-ui.action-button>
                    <x-ui.action-button type="button" variant="secondary" size="sm" onclick="applyTechnicianPreset('terms')">
                        الگوی آماده قوانین و مقررات
                    </x-ui.action-button>
                </div>
            </x-ui.accordion-card>
        @endif

        <form action="{{ route('user.contracts.templates.store') }}" method="POST" id="templateForm">
            @csrf
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                {{-- Main Area: Info & Block Builder --}}
                <div class="lg:col-span-2 space-y-6">
                    <x-ui.accordion-card title="اطلاعات کلی قالب" subtitle="نام قالب و موجودیت متصل به آن را مشخص کنید" :open="true">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">نام قالب</label>
                                <input
                                    type="text"
                                    name="name"
                                    required
                                    value="{{ old('name', isset($sourceTemplate) ? ($sourceTemplate->name . ' (کپی)') : '') }}"
                                    class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none placeholder-gray-400 transition-all"
                                    placeholder="مثال: قرارداد استاندارد طرح درمان"
                                >
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">موجودیت مرتبط</label>
                                <x-ui.searchable-select
                                    name="entity_type"
                                    :options="$entityOptions"
                                    :value="$selectedEntityType"
                                    placeholder="انتخاب موجودیت..."
                                    size="lg"
                                />
                            </div>
                        </div>

                        <div class="mt-5">
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">استایل CSS سفارشی (اختیاری)</label>
                            <textarea
                                name="css_style"
                                rows="2"
                                dir="ltr"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 p-3 text-sm text-left focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none placeholder-gray-400 transition-all"
                                placeholder=".contract-container { font-family: inherit; }"
                            >{{ old('css_style', isset($sourceTemplate) ? $sourceTemplate->css_style : '') }}</textarea>
                        </div>
                    </x-ui.accordion-card>

                    <x-ui.accordion-card title="ساختار و بلوک‌های قرارداد" subtitle="بلوک‌ها را اضافه کنید، ترتیب آن‌ها را تغییر دهید و متن هر بخش را بنویسید" :open="true">
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-center gap-2 p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 ml-1">افزودن بلوک:</span>
                                <x-ui.action-button type="button" variant="secondary" size="sm" onclick="addBlock('header')">+ سربرگ</x-ui.action-button>
                                <x-ui.action-button type="button" variant="secondary" size="sm" onclick="addBlock('heading')">+ زیرعنوان</x-ui.action-button>
                                <x-ui.action-button type="button" variant="secondary" size="sm" onclick="addBlock('text')">+ متن</x-ui.action-button>
                                <x-ui.action-button type="button" variant="secondary" size="sm" onclick="addBlock('table')">+ جدول</x-ui.action-button>
                                <x-ui.action-button type="button" variant="secondary" size="sm" onclick="addBlock('page_break')">+ شکست صفحه</x-ui.action-button>
                                <x-ui.action-button type="button" variant="secondary" size="sm" onclick="addBlock('footer')">+ پاورقی</x-ui.action-button>
                            </div>

                            <div id="blocksContainer" class="space-y-4">
                                {{-- Dynamic blocks rendered by JS --}}
                            </div>
                        </div>
                    </x-ui.accordion-card>
                </div>

                {{-- Sticky Tokens Sidebar --}}
                <div class="lg:sticky lg:top-20" x-data="{ tokenQuery: '' }">
                    <x-ui.accordion-card title="توکن‌های داینامیک" subtitle="برای درج یا کپی کردن، روی هر توکن کلیک کنید" :open="true">
                        <div class="space-y-3">
                            <input
                                type="text"
                                x-model="tokenQuery"
                                placeholder="جستجو در توکن‌ها..."
                                class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                            >
                            <div id="tokensListContainer" class="space-y-1.5 max-h-[62vh] overflow-y-auto pl-1">
                                @foreach($tokens as $token => $label)
                                    <button
                                        type="button"
                                        onclick="copyToken('{{ $token }}')"
                                        x-show="!tokenQuery || '{{ addslashes($label) }}'.toLowerCase().includes(tokenQuery.toLowerCase()) || '{{ $token }}'.toLowerCase().includes(tokenQuery.toLowerCase())"
                                        class="group w-full text-right p-2.5 rounded-xl border border-gray-200/70 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 hover:border-indigo-400 dark:hover:border-indigo-500 hover:bg-indigo-50/40 dark:hover:bg-indigo-950/30 transition-all"
                                    >
                                        <div class="text-xs font-medium text-gray-800 dark:text-gray-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-400">{{ $label }}</div>
                                        <div class="text-[11px] text-gray-400 dark:text-gray-500 mt-0.5" dir="ltr">{{ '{' . $token . '}' }}</div>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </x-ui.accordion-card>
                </div>
            </div>

            <x-ui.submit-bar
                submit-label="ذخیره قالب قرارداد"
                :cancel-url="route('user.contracts.templates.index')"
                cancel-label="انصراف و بازگشت"
            />
        </form>
    </div>

    <script>
        let blockCounter = 0;

        function setEntityTypeValue(val) {
            const input = document.querySelector('input[name="entity_type"], select[name="entity_type"]');
            if (input) {
                input.value = val;
                input.dispatchEvent(new Event('change', { bubbles: true }));
            }
        }

        function clearAllBlocks() {
            const container = document.getElementById('blocksContainer');
            if (container) container.innerHTML = '';
            blockCounter = 0;
        }

        const technicianPresets = {
            contract: {
                blocks: @json($technicianPresetBlocks ?? []),
                defaultName: 'قرارداد همکاری و عضویت تکنسین',
                confirmText: 'بلوک‌های فعلی جایگزین الگوی آماده قرارداد تکنسین شوند؟',
            },
            terms: {
                blocks: @json($technicianTermsPresetBlocks ?? []),
                defaultName: 'قوانین و مقررات و سلب مسئولیت',
                confirmText: 'بلوک‌های فعلی جایگزین الگوی آماده قوانین و مقررات شوند؟',
            },
        };

        function applyTechnicianPreset(presetKey = 'contract') {
            const preset = technicianPresets[presetKey];
            const container = document.getElementById('blocksContainer');
            if (!container || !preset || !preset.blocks.length) return;

            if (container.children.length > 0 && !confirm(preset.confirmText)) {
                return;
            }

            const nameInput = document.querySelector('input[name="name"]');
            if (nameInput && !nameInput.value.trim()) {
                nameInput.value = preset.defaultName;
            }

            setEntityTypeValue('technician_onboarding');
            clearAllBlocks();

            preset.blocks.forEach(block => {
                if (block && block.type) {
                    addBlock(block.type, block);
                }
            });

            if (window.toast) {
                window.toast.success('الگوی آماده با موفقیت اعمال شد.');
            }
        }

        function getAlignSelectHtml(counter, currentAlign = 'right', options = ['right', 'center', 'left', 'justify']) {
            const labels = {
                'right': 'راست‌چین',
                'center': 'وسط‌چین',
                'left': 'چپ‌چین',
                'justify': 'هم‌تراز (Justify)'
            };
            let html = `<select name="blocks[${counter}][align]" class="h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-xs text-gray-700 dark:text-gray-300 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">`;
            options.forEach(opt => {
                html += `<option value="${opt}" ${currentAlign === opt ? 'selected' : ''}>${labels[opt]}</option>`;
            });
            html += `</select>`;
            return html;
        }

        function addBlock(type, data = {}) {
            blockCounter++;
            const container = document.getElementById('blocksContainer');
            let contentHtml = '';
            let typeLabel = '';
            let alignHtml = '';

            if (type === 'header') {
                typeLabel = 'سربرگ قرارداد';
                alignHtml = getAlignSelectHtml(blockCounter, data.align || 'center', ['center', 'right', 'left']);
                const showBorder = (data.show_border === undefined || data.show_border === null || data.show_border === '' || data.show_border === '1' || data.show_border === 1 || data.show_border === true);
                contentHtml = `
                    <div class="space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                            <div class="md:col-span-8">
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">عنوان اصلی قرارداد</label>
                                <input type="text" name="blocks[${blockCounter}][title]" value="${data.title || ''}" class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none" placeholder="مثال: قرارداد ارائه خدمات درمانی و توافق‌نامه مالی">
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">خط زیر سربرگ</label>
                                <select name="blocks[${blockCounter}][show_border]" class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                                    <option value="1" ${showBorder ? 'selected' : ''}>با خط جداکننده زیر سربرگ</option>
                                    <option value="0" ${!showBorder ? 'selected' : ''}>بدون خط جداکننده</option>
                                </select>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">زیرعنوان (اختیاری)</label>
                            <input type="text" name="blocks[${blockCounter}][subtitle]" value="${data.subtitle || ''}" class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none" placeholder="مثال: تاریخ تنظیم: {today_jalali} | شماره پرونده: {patient_case_number}">
                        </div>
                    </div>
                `;
            } else if (type === 'heading') {
                typeLabel = 'زیرعنوان (تیتر بخش)';
                alignHtml = getAlignSelectHtml(blockCounter, data.align || 'right', ['right', 'center', 'left']);
                const currentLevel = data.level || 'h2';
                const showBorder = (data.show_border === undefined || data.show_border === null || data.show_border === '' || data.show_border === '1' || data.show_border === 1 || data.show_border === true);
                contentHtml = `
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">سطح تیتر</label>
                            <select name="blocks[${blockCounter}][level]" class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                                <option value="h2" ${currentLevel === 'h2' ? 'selected' : ''}>H2 - تیتر بخش اصلی</option>
                                <option value="h3" ${currentLevel === 'h3' ? 'selected' : ''}>H3 - تیتر فرعی</option>
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">خط شاخص کنار تیتر</label>
                            <select name="blocks[${blockCounter}][show_border]" class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                                <option value="1" ${showBorder ? 'selected' : ''}>با خط کنار تیتر</option>
                                <option value="0" ${!showBorder ? 'selected' : ''}>بدون خط کنار تیتر</option>
                            </select>
                        </div>
                        <div class="md:col-span-6">
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">متن زیرعنوان</label>
                            <input type="text" name="blocks[${blockCounter}][title]" value="${data.title || ''}" class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none" placeholder="مثال: ماده ۱ - مشخصات طرفین">
                        </div>
                    </div>
                `;
            } else if (type === 'text') {
                typeLabel = 'متن قرارداد';
                alignHtml = getAlignSelectHtml(blockCounter, data.align || 'justify', ['justify', 'right', 'center', 'left']);
                contentHtml = `
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400">محتوای متنی قرارداد (امکان استفاده از توکن‌ها)</label>
                        <textarea name="blocks[${blockCounter}][content]" rows="4" class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 p-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none" placeholder="متن قرارداد خود را در این بخش بنویسید...">${data.content || ''}</textarea>
                    </div>
                `;
            } else if (type === 'table') {
                typeLabel = 'جدول اطلاعاتی';
                const selected = data.content || '';
                contentHtml = `
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400">انتخاب جدول داده‌های داینامیک</label>
                        <select name="blocks[${blockCounter}][content]" class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none">
                            @if(!empty($bookingActive))
                                <option value="plan_items_table" ${selected === 'plan_items_table' ? 'selected' : ''}>جدول خدمات طرح درمان</option>
                                <option value="installment_breakdown_table" ${selected === 'installment_breakdown_table' ? 'selected' : ''}>جدول اقساط و زمان پرداخت</option>
                                <option value="cheques_table" ${selected === 'cheques_table' ? 'selected' : ''}>جدول چک‌های دریافتی</option>
                            @endif
                            @if(!empty($fieldServiceActive))
                                <option value="technician_skills_table" ${selected === 'technician_skills_table' ? 'selected' : ''}>جدول تخصص‌ها و خدمات تکنسین</option>
                                <option value="technician_signatures_table" ${selected === 'technician_signatures_table' ? 'selected' : ''}>باکس امضاهای قرارداد تکنسین (مطابق PDF)</option>
                            @endif
                        </select>
                    </div>
                `;
            } else if (type === 'page_break') {
                typeLabel = 'شکست صفحه';
                contentHtml = `
                    <div class="py-4 text-center text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-50/70 dark:bg-gray-900/40 rounded-xl border border-dashed border-gray-300 dark:border-gray-700">
                        شکست صفحه (شروع صفحه جدید هنگام چاپ قرارداد)
                        <input type="hidden" name="blocks[${blockCounter}][content]" value="page_break">
                    </div>
                `;
            } else if (type === 'footer') {
                typeLabel = 'پاورقی و امضا';
                alignHtml = getAlignSelectHtml(blockCounter, data.align || 'center', ['center', 'right', 'left', 'justify']);
                contentHtml = `
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400">پاورقی (بخش امضا و توضیحات نهایی)</label>
                        <textarea name="blocks[${blockCounter}][content]" rows="2" class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 p-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none" placeholder="مثال: مهر و امضای کلینیک | امضای بیمار">${data.content || ''}</textarea>
                    </div>
                `;
            }

            const wrapper = document.createElement('div');
            wrapper.className = 'block-wrapper p-5 bg-gray-50/40 dark:bg-gray-900/25 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 transition-all';
            wrapper.id = `block_wrap_${blockCounter}`;
            wrapper.innerHTML = `
                <input type="hidden" name="blocks[${blockCounter}][type]" value="${type}">
                <div class="flex flex-wrap items-center justify-between border-b border-gray-200/70 dark:border-gray-700/60 pb-3 mb-4 gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-700 dark:text-gray-200">
                            ${typeLabel}
                        </span>
                        ${alignHtml}
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="moveUp('${wrapper.id}')" title="انتقال به بالا" class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                        </button>
                        <button type="button" onclick="moveDown('${wrapper.id}')" title="انتقال به پایین" class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-gray-800 dark:hover:text-gray-200 transition-colors">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <button type="button" onclick="removeBlock('${wrapper.id}')" title="حذف بلوک" class="h-8 w-8 inline-flex items-center justify-center rounded-lg border border-rose-200/70 dark:border-rose-900/50 bg-white dark:bg-gray-800 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
                ${contentHtml}
            `;

            container.appendChild(wrapper);
        }

        function removeBlock(id) {
            const block = document.getElementById(id);
            if (block) block.remove();
        }

        function moveUp(id) {
            const block = document.getElementById(id);
            const prev = block ? block.previousElementSibling : null;
            if (prev) block.parentNode.insertBefore(block, prev);
        }

        function moveDown(id) {
            const block = document.getElementById(id);
            const next = block ? block.nextElementSibling : null;
            if (next) block.parentNode.insertBefore(next, block);
        }

        let lastFocusedElement = null;
        document.addEventListener('focusin', (e) => {
            if (e.target.tagName === 'TEXTAREA' || e.target.tagName === 'INPUT') {
                lastFocusedElement = e.target;
            }
        });

        function copyToken(token) {
            const tokenText = '{' + token + '}';

            if (lastFocusedElement && (lastFocusedElement.tagName === 'TEXTAREA' || lastFocusedElement.tagName === 'INPUT')) {
                const start = lastFocusedElement.selectionStart ?? lastFocusedElement.value.length;
                const end = lastFocusedElement.selectionEnd ?? lastFocusedElement.value.length;
                const text = lastFocusedElement.value;
                lastFocusedElement.value = text.substring(0, start) + tokenText + text.substring(end);
                lastFocusedElement.focus();
                lastFocusedElement.selectionStart = lastFocusedElement.selectionEnd = start + tokenText.length;

                if (window.toast) {
                    window.toast.success('توکن ' + tokenText + ' در متن درج و کپی شد.');
                }
            } else if (window.toast) {
                window.toast.info('توکن ' + tokenText + ' کپی شد.');
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(tokenText).catch(() => {});
            }
        }

        window.addEventListener('DOMContentLoaded', () => {
            @if(isset($sourceTemplate) && !empty($sourceTemplate->blocks))
                const existingBlocks = @json(array_values($sourceTemplate->blocks ?: []));
                const blocksArray = Array.isArray(existingBlocks)
                    ? existingBlocks
                    : (existingBlocks && typeof existingBlocks === 'object' ? Object.values(existingBlocks) : []);

                if (blocksArray.length > 0) {
                    blocksArray.forEach(block => {
                        if (block && block.type) {
                            addBlock(block.type, block);
                        }
                    });
                }
            @else
                addBlock('header', {
                    title: 'قرارداد تسهیلات و خدمات درمانی',
                    subtitle: 'تاریخ تنظیم قرارداد: {today_jalali} | شماره پرونده: {patient_case_number}',
                    align: 'center',
                    show_border: '1'
                });
                addBlock('heading', { level: 'h2', title: 'ماده ۱ - طرفین قرارداد', align: 'right' });
                addBlock('text', {
                    content: "این قرارداد فی‌مابین کلینیک {clinic_name} به آدرس {clinic_address} و شماره تماس {clinic_phone} از یک طرف و جناب آقای/سرکار خانم {patient_name} با کدملی {patient_national_code}، شماره تماس {patient_phone} و شماره پرونده {patient_case_number} که در این قرارداد بیمار/زیباجو نامیده می‌شود، با شرایط و مفاد ذیل منعقد گردید.",
                    align: 'justify'
                });
                addBlock('heading', { level: 'h2', title: 'ماده ۲ - موضوع قرارداد', align: 'right' });
                addBlock('text', {
                    content: "موضوع قرارداد عبارت است از ارائه خدمات درمانی با جزئیات ذیل‌الذکر به شرح جدول زیر:",
                    align: 'justify'
                });
                addBlock('table', { content: 'plan_items_table' });
                addBlock('footer', {
                    content: 'امضا و اثر انگشت بیمار/زیباجو                   امضا و مهر مدیر کلینیک',
                    align: 'center'
                });
            @endif
        });
    </script>
@endsection
