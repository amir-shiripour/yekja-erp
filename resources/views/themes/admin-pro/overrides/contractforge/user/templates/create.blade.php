@extends('layouts.user')

@php
    $entityOptions = collect($entityTypes ?? [])->map(fn ($label, $value) => [
        'value' => $value,
        'label' => $label,
    ])->values()->all();

    $selectedEntityType = old('entity_type', isset($sourceTemplate)
        ? $sourceTemplate->entity_type
        : (request('entity_type') ?: ($defaultEntityType ?? ($entityOptions[0]['value'] ?? ''))));
    if (!collect($entityOptions)->pluck('value')->contains($selectedEntityType)) {
        $selectedEntityType = $entityOptions[0]['value'] ?? '';
    }

    $selectedPurpose = old('purpose', isset($sourceTemplate)
        ? ($sourceTemplate->purpose ?? 'general')
        : (in_array(request('purpose', $defaultPurpose ?? 'general'), ['general', 'kyc'], true)
            ? request('purpose', $defaultPurpose ?? 'general')
            : 'general'));

    $skinOptions = collect($skins ?? [])->map(fn ($s) => [
        'value' => (string) $s->id,
        'label' => $s->name . ($s->is_default ? ' (پیش‌فرض)' : '') . ($s->is_active ? '' : ' — غیرفعال'),
    ])->values()->all();

    $selectedSkinId = (string) old('skin_id', isset($sourceTemplate) ? ($sourceTemplate->skin_id ?? '') : '');
@endphp

@section('title', 'ایجاد قالب قرارداد جدید')

@section('content')
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 pb-32 md:pb-12 space-y-6 sm:space-y-8">
        {{-- Header --}}
        <header
            class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-6 shadow-xs transition-all">
            <div class="flex items-center justify-between gap-2.5 sm:gap-6">
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                    <span
                        class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                            ایجاد قالب قرارداد جدید
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <x-ui.action-button :href="route('user.contracts.templates.index')" variant="neutral" size="md"
                                        label="بازگشت به لیست">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                    </x-ui.action-button>
                </div>
            </div>
        </header>

        @if(!empty($fieldServiceActive))
            <x-ui.accordion-card title="الگوهای آماده قرارداد تکنسین"
                                 subtitle="تکمیل سریع ساختار قالب با کلیک روی یکی از گزینه‌های زیر" :open="false">
                <div class="flex flex-wrap items-center gap-2.5">
                    <x-ui.action-button type="button" variant="indigo" size="md" label="الگوی آماده قرارداد تکنسین"
                                        onclick="applyTechnicianPreset('contract')">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                        </svg>
                    </x-ui.action-button>
                    <x-ui.action-button type="button" variant="sky" size="md" label="الگوی آماده قوانین و مقررات"
                                        onclick="applyTechnicianPreset('terms')">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                        </svg>
                    </x-ui.action-button>
                </div>
            </x-ui.accordion-card>
        @endif

        <form action="{{ route('user.contracts.templates.store') }}" method="POST" id="templateForm" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <div class="lg:col-span-2 space-y-6">
                    <x-ui.accordion-card title="اطلاعات کلی قالب">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">نام
                                    قالب</label>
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
                                <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">موجودیت
                                    مرتبط</label>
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
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">دسته‌بندی
                                قالب</label>
                            <x-ui.searchable-select
                                name="purpose"
                                :options="[
                                    ['value' => 'general', 'label' => 'عمومی (قراردادهای عادی)'],
                                    ['value' => 'kyc', 'label' => 'احراز هویت (فقط در مراحل KYC)'],
                                ]"
                                :value="$selectedPurpose"
                                placeholder="انتخاب دسته‌بندی..."
                                :searchable="false"
                                size="lg"
                            />
                            <p class="mt-1.5 text-[11px] text-gray-400 dark:text-gray-500">
                                قالب‌های «احراز هویت» فقط در انتخاب قرارداد مرحله KYC نمایش داده می‌شوند.
                            </p>
                        </div>

                        <div class="mt-5">
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">استایل CSS
                                سفارشی</label>
                            <textarea
                                name="css_style"
                                rows="2"
                                dir="ltr"
                                class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 p-3 text-sm text-left focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none placeholder-gray-400 transition-all"
                                placeholder=".contract-container { font-family: inherit; }"
                            >{{ old('css_style', isset($sourceTemplate) ? $sourceTemplate->css_style : '') }}</textarea>
                        </div>
                    </x-ui.accordion-card>


                    @include('contractforge::user.templates.partials.signing-config', ['templateSigningConfig' => $templateSigningConfig ?? null, 'signingDefaults' => $signingDefaults ?? []])

                    <x-ui.accordion-card title="ساختار و بلوک‌های قرارداد">
                        <div class="space-y-5">
                            <div
                                class="flex flex-wrap items-center gap-2 p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                                <span
                                    class="text-xs font-bold text-gray-500 dark:text-gray-400 ml-1">افزودن بلوک:</span>
                                <x-ui.action-button type="button" variant="indigo" size="sm" label="سربرگ"
                                                    onclick="addBlock('header')">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                              d="M12 4v16m8-8H4"/>
                                    </svg>
                                </x-ui.action-button>
                                <x-ui.action-button type="button" variant="sky" size="sm" label="زیرعنوان"
                                                    onclick="addBlock('heading')">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                              d="M12 4v16m8-8H4"/>
                                    </svg>
                                </x-ui.action-button>
                                <x-ui.action-button type="button" variant="neutral" size="sm" label="متن"
                                                    onclick="addBlock('text')">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                              d="M12 4v16m8-8H4"/>
                                    </svg>
                                </x-ui.action-button>
                                <x-ui.action-button id="addTableBlockBtn" type="button" variant="emerald" size="sm"
                                                    label="جدول" onclick="addBlock('table')">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                              d="M12 4v16m8-8H4"/>
                                    </svg>
                                </x-ui.action-button>
                                <x-ui.action-button type="button" variant="amber" size="sm" label="شکست صفحه"
                                                    onclick="addBlock('page_break')">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                              d="M12 4v16m8-8H4"/>
                                    </svg>
                                </x-ui.action-button>
                                <x-ui.action-button type="button" variant="indigo" size="sm" label="پیوست"
                                                    onclick="addBlock('attachment')">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2"
                                              d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/>
                                    </svg>
                                </x-ui.action-button>
                                <x-ui.action-button type="button" variant="neutral" size="sm" label="پاورقی"
                                                    onclick="addBlock('footer')">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                              d="M12 4v16m8-8H4"/>
                                    </svg>
                                </x-ui.action-button>
                            </div>

                            <div id="blocksContainer" class="space-y-4">
                                {{-- Dynamic blocks rendered by JS --}}
                            </div>
                        </div>
                    </x-ui.accordion-card>
                </div>

                {{-- Sticky Tokens Sidebar --}}
                <div class="lg:sticky lg:top-20" x-data="{ tokenQuery: '' }">
                    <x-ui.accordion-card title="توکن‌های داینامیک">
                        <div class="space-y-3">
                            <div class="relative">
                                <div
                                    class="absolute inset-y-0 start-0 ps-3 flex items-center pointer-events-none text-gray-400">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                    </svg>
                                </div>
                                <input
                                    type="text"
                                    id="tokenSearch" oninput="filterTokens(this.value)"
                                    placeholder="جستجو در توکن‌ها..."
                                    class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 ps-9 pe-3 text-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                                >
                            </div>
                            <div id="tokensListContainer" class="space-y-1.5 max-h-[62vh] overflow-y-auto pl-1"></div>
                        </div>
                    </x-ui.accordion-card>
                </div>
            </div>

            <x-ui.submit-bar
                submit-label="ذخیره قالب قرارداد"
                :cancel-href="route('user.contracts.templates.index')"
                cancel-label="انصراف و بازگشت"
            />
        </form>
        <template id="cf-delete-btn-tpl">
            <x-ui.delete-button size="sm" @confirmed="removeBlock($el.closest('.block-wrapper')?.id)"/>
        </template>
    </div>

    <script>
        let blockCounter = 0;

        const tokensByEntityType = @json($tokensByEntityType ?? []);

        function getCurrentEntityType() {
            const el = document.querySelector('select[name="entity_type"], input[name="entity_type"]');
            return el && el.value ? el.value : '';
        }

        function renderTokens(entityType) {
            const container = document.getElementById('tokensListContainer');
            if (!container) return;

            const tokens = tokensByEntityType[entityType] || {};
            container.innerHTML = '';

            Object.entries(tokens).forEach(([key, label]) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.dataset.search = (String(label) + ' ' + key).toLowerCase();
                btn.className = 'group w-full text-right p-2.5 rounded-xl border border-gray-200/70 dark:border-gray-700/60 bg-gray-50/50 dark:bg-gray-900/30 hover:border-indigo-400 dark:hover:border-indigo-500 hover:bg-indigo-50/40 dark:hover:bg-indigo-950/30 transition-all';

                const title = document.createElement('div');
                title.className = 'text-xs font-medium text-gray-800 dark:text-gray-200 group-hover:text-indigo-600 dark:group-hover:text-indigo-400';
                title.textContent = label;

                const code = document.createElement('div');
                code.className = 'text-[11px] text-gray-400 dark:text-gray-500 mt-0.5';
                code.dir = 'ltr';
                code.textContent = '{' + key + '}';

                btn.appendChild(title);
                btn.appendChild(code);
                btn.addEventListener('click', () => copyToken(key));
                container.appendChild(btn);
            });

            filterTokens(document.getElementById('tokenSearch')?.value || '');
        }

        function filterTokens(query) {
            const q = String(query || '').trim().toLowerCase();
            document.querySelectorAll('#tokensListContainer [data-search]').forEach((el) => {
                el.style.display = (!q || el.dataset.search.includes(q)) ? '' : 'none';
            });
        }

        function syncTableBlockAvailability() {
            const isUser = getCurrentEntityType() === 'user';
            const btn = document.getElementById('addTableBlockBtn');
            if (btn) {
                btn.classList.toggle('opacity-40', isUser);
                btn.classList.toggle('pointer-events-none', isUser);
            }
        }

        function setEntityTypeValue(val) {
            const input = document.querySelector('input[name="entity_type"], select[name="entity_type"]');
            if (!input) return;

            // Keep the Alpine-powered select in sync (its `selected` is the source of truth).
            const root = input.closest('[x-data]');
            if (root && window.Alpine && typeof window.Alpine.$data === 'function') {
                try {
                    const data = window.Alpine.$data(root);
                    if (data && Object.prototype.hasOwnProperty.call(data, 'selected')) {
                        data.selected = String(val);
                    }
                } catch (e) { /* noop */
                }
            }

            input.value = val;
            input.dispatchEvent(new Event('change', {bubbles: true}));
            renderTokens(val);
            syncTableBlockAvailability();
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

        window.__cfSelectRegistry = window.__cfSelectRegistry || {};
        let cfSelectSeq = 0;

        window.cfSearchableSelect = function (key) {
            const cfg = (window.__cfSelectRegistry && window.__cfSelectRegistry[key]) || {
                options: [],
                selected: '',
                placeholder: 'انتخاب کنید...'
            };
            return {
                open: false,
                search: '',
                selected: String(cfg.selected ?? ''),
                options: Array.isArray(cfg.options) ? cfg.options : [],
                placeholder: cfg.placeholder || 'انتخاب کنید...',
                get selectedLabel() {
                    const found = this.options.find(o => String(o.value) === String(this.selected));
                    return found ? found.label : this.placeholder;
                },
                get filtered() {
                    const q = this.search.trim().toLowerCase();
                    return q ? this.options.filter(o => String(o.label).toLowerCase().includes(q)) : this.options;
                },
                pick(val) {
                    this.selected = String(val);
                    this.open = false;
                    this.search = '';
                }
            };
        };

        function buildSearchableSelectHtml(name, options, selectedValue, placeholder = 'انتخاب کنید...', compact = false) {
            const key = 'cf_sel_' + (++cfSelectSeq);
            const valStr = String(selectedValue ?? (options[0]?.value ?? ''));
            window.__cfSelectRegistry[key] = {options, selected: valStr, placeholder};
            const btnHeight = compact ? 'h-9 text-xs' : 'h-11 text-sm';
            return `
                <div class="relative ${compact ? 'min-w-[140px]' : 'w-full'}"
                     x-data="cfSearchableSelect('${key}')"
                     @click.outside="open = false"
                     @keydown.escape.window="open = false">
                    <input type="hidden" name="${name}" :value="selected">
                    <button type="button" @click="open = !open"
                            class="w-full ${btnHeight} inline-flex items-center justify-between gap-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 px-3 text-gray-800 dark:text-gray-100 font-medium focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none cursor-pointer transition-all">
                        <span class="truncate" x-text="selectedLabel"></span>
                        <svg class="w-4 h-4 text-gray-400 shrink-0 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                    <div x-show="open" x-cloak x-transition
                         class="absolute z-40 mt-1.5 w-full min-w-[180px] rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-lg overflow-hidden">
                        <div class="p-2 border-b border-gray-100 dark:border-gray-700/60" x-show="options.length > 3">
                            <input type="text" x-model="search" placeholder="جستجو..."
                                   class="w-full h-8 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-2.5 text-xs text-gray-800 dark:text-gray-100 focus:border-indigo-500 focus:outline-none">
                        </div>
                        <div class="max-h-48 overflow-y-auto p-1 space-y-0.5">
                            <template x-for="opt in filtered" :key="opt.value">
                                <button type="button" @click="pick(opt.value)"
                                        class="w-full text-right px-2.5 py-2 rounded-lg text-xs font-medium flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                        :class="String(selected) === String(opt.value) ? 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/50'">
                                    <span class="truncate" x-text="opt.label"></span>
                                    <svg x-show="String(selected) === String(opt.value)" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            `;
        }

        function getAlignSelectHtml(counter, currentAlign = 'right', options = ['right', 'center', 'left', 'justify']) {
            const labels = {
                'right': 'راست‌چین',
                'center': 'وسط‌چین',
                'left': 'چپ‌چین',
                'justify': 'هم‌تراز'
            };
            const opts = options.map(opt => ({value: opt, label: labels[opt] || opt}));
            return buildSearchableSelectHtml(`blocks[${counter}][align]`, opts, currentAlign, 'چیدمان...', true);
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
                                ${buildSearchableSelectHtml(`blocks[${blockCounter}][show_border]`, [
                    {value: '1', label: 'با خط جداکننده زیر سربرگ'},
                    {value: '0', label: 'بدون خط جداکننده'}
                ], showBorder ? '1' : '0')}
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
                            ${buildSearchableSelectHtml(`blocks[${blockCounter}][level]`, [
                    {value: 'h2', label: 'H2 - تیتر بخش اصلی'},
                    {value: 'h3', label: 'H3 - تیتر فرعی'}
                ], currentLevel)}
                        </div>
                        <div class="md:col-span-3">
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400 mb-1.5">خط شاخص کنار تیتر</label>
                            ${buildSearchableSelectHtml(`blocks[${blockCounter}][show_border]`, [
                    {value: '1', label: 'با خط کنار تیتر'},
                    {value: '0', label: 'بدون خط کنار تیتر'}
                ], showBorder ? '1' : '0')}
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
                const tableOptsAll = [
                        @if(!empty($bookingActive))
                    {
                        value: 'plan_items_table', label: 'جدول خدمات طرح درمان', entity: 'treatment_plan'
                    },
                    {value: 'installment_breakdown_table', label: 'جدول اقساط و زمان پرداخت', entity: 'treatment_plan'},
                    {value: 'cheques_table', label: 'جدول چک‌های دریافتی', entity: 'treatment_plan'},
                        @endif
                        @if(!empty($fieldServiceActive))
                    {
                        value: 'technician_skills_table',
                        label: 'جدول تخصص‌ها و خدمات تکنسین',
                        entity: 'field_service_technician'
                    },
                    {
                        value: 'technician_signatures_table',
                        label: 'باکس امضاهای قرارداد تکنسین (مطابق PDF)',
                        entity: 'field_service_technician'
                    },
                    @endif
                ];
                const currentEntityForTable = getCurrentEntityType();
                const tableOpts = tableOptsAll.filter(o => o.entity === currentEntityForTable);
                const selected = data.content || (tableOpts[0]?.value ?? '');
                contentHtml = `
                    <div class="space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400">انتخاب جدول داده‌های داینامیک</label>
                        ${buildSearchableSelectHtml(`blocks[${blockCounter}][content]`, tableOpts, selected, 'انتخاب جدول...')}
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
            } else if (type === 'attachment') {
                typeLabel = 'پیوست قرارداد (مهر / لوگو / فایل / متن)';
                alignHtml = getAlignSelectHtml(blockCounter, data.align || 'center', ['center', 'right', 'left']);
                const attachmentOpts = @json(collect($attachments ?? [])->map(fn ($a) => ['value' => (string) $a->id, 'label' => $a->name . ' (' . $a->type . ')'])->values()->all());
                const selectedAtt = data.attachment_id ? String(data.attachment_id) : (attachmentOpts[0]?.value ?? '');
                contentHtml = attachmentOpts.length > 0
                    ? `<div class="space-y-1.5">
                           <label class="block text-xs font-semibold text-gray-600 dark:text-gray-400">انتخاب پیوست</label>
                           ${buildSearchableSelectHtml(`blocks[${blockCounter}][attachment_id]`, attachmentOpts, selectedAtt, 'انتخاب پیوست...')}
                       </div>`
                    : `<div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 text-xs font-semibold">
                           هنوز پیوست فعالی تعریف نشده است. از بخش «پیوست‌های قرارداد» پیوست بسازید.
                       </div>`;
            }

            const wrapper = document.createElement('div');
            wrapper.className = 'block-wrapper p-5 bg-gray-50/40 dark:bg-gray-900/25 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 transition-all';
            wrapper.id = `block_wrap_${blockCounter}`;
            wrapper.setAttribute('data-sortable-item', '1');
            wrapper.innerHTML = `
                <input type="hidden" name="blocks[${blockCounter}][type]" value="${type}">
                <div class="flex flex-wrap items-center justify-between border-b border-gray-200/70 dark:border-gray-700/60 pb-3 mb-4 gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="block-drag-handle inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 cursor-grab active:cursor-grabbing transition-colors" title="بکشید و جابه‌جا کنید">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01"/>
                            </svg>
                        </span>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 text-gray-700 dark:text-gray-200">
                            ${typeLabel}
                        </span>
                        ${alignHtml}
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="moveUp('${wrapper.id}')" title="انتقال به بالا" class="h-8 w-8 inline-flex items-center justify-center rounded-full border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                        </button>
                        <button type="button" onclick="moveDown('${wrapper.id}')" title="انتقال به پایین" class="h-8 w-8 inline-flex items-center justify-center rounded-full border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <span class="cf-delete-slot inline-flex"></span>
                    </div>
                </div>
                ${contentHtml}
            `;

            const deleteTpl = document.getElementById('cf-delete-btn-tpl');
            const deleteSlot = wrapper.querySelector('.cf-delete-slot');
            if (deleteTpl && deleteSlot) {
                deleteSlot.appendChild(deleteTpl.content.cloneNode(true));
            }

            container.appendChild(wrapper);
            if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                window.Alpine.initTree(wrapper);
            }
        }

        function initBlocksSortable() {
            const container = document.getElementById('blocksContainer');
            if (!container || typeof window.Sortable === 'undefined' || container.dataset.sortableBound) {
                return;
            }
            container.dataset.sortableBound = '1';
            window.Sortable.create(container, {
                handle: '.block-drag-handle',
                draggable: '[data-sortable-item]',
                animation: 180,
                ghostClass: 'opacity-40',
                chosenClass: 'ring-2',
            });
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
                navigator.clipboard.writeText(tokenText).catch(() => {
                });
            }
        }

        window.addEventListener('DOMContentLoaded', () => {
            initBlocksSortable();

            renderTokens(getCurrentEntityType());
            syncTableBlockAvailability();

            let lastEntity = getCurrentEntityType();
            ['click', 'keyup', 'change'].forEach((evt) => {
                document.addEventListener(evt, () => setTimeout(() => {
                    const current = getCurrentEntityType();
                    if (current === lastEntity) return;
                    lastEntity = current;
                    renderTokens(current);
                    syncTableBlockAvailability();
                }, 0));
            });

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
            if (getCurrentEntityType() === 'user') {
                addBlock('header', {
                    title: 'قرارداد کاربری سامانه',
                    subtitle: 'شماره قرارداد: {contract_number} | تاریخ: {today_jalali}',
                    align: 'center',
                    show_border: '1'
                });
                addBlock('heading', {level: 'h2', title: 'ماده ۱ - طرفین قرارداد', align: 'right'});
                addBlock('text', {
                    content: "این قرارداد فی‌مابین مجموعه از یک طرف و کاربر {user_name} با نقش {user_role_names}، ایمیل {user_email} و شماره تماس {user_mobile} (که از این پس «کاربر» نامیده می‌شود) از طرف دیگر، با شرایط و مفاد ذیل منعقد گردید.",
                    align: 'justify'
                });
                addBlock('heading', {level: 'h2', title: 'ماده ۲ - موضوع قرارداد', align: 'right'});
                addBlock('text', {
                    content: "موضوع این قرارداد، تعیین شرایط همکاری، سطح دسترسی و تعهدات کاربر در سامانه است.",
                    align: 'justify'
                });
                addBlock('heading', {level: 'h2', title: 'ماده ۳ - مدت قرارداد', align: 'right'});
                addBlock('text', {
                    content: "این قرارداد از تاریخ {today_jalali} لازم‌الاجرا بوده و تا زمان اعلام خاتمه همکاری معتبر است. سابقه عضویت کاربر در زمان صدور قرارداد {user_account_age_years} سال ({user_account_age_days} روز) است.",
                    align: 'justify'
                });
                addBlock('footer', {
                    content: 'امضا و اثر انگشت کاربر                   امضا و مهر مجموعه',
                    align: 'center'
                });
            } else {
                addBlock('header', {
                    title: 'قرارداد تسهیلات و خدمات درمانی',
                    subtitle: 'تاریخ تنظیم قرارداد: {today_jalali} | شماره پرونده: {patient_case_number}',
                    align: 'center',
                    show_border: '1'
                });
                addBlock('heading', {level: 'h2', title: 'ماده ۱ - طرفین قرارداد', align: 'right'});
                addBlock('text', {
                    content: "این قرارداد فی‌مابین کلینیک {clinic_name} به آدرس {clinic_address} و شماره تماس {clinic_phone} از یک طرف و جناب آقای/سرکار خانم {patient_name} با کدملی {patient_national_code}، شماره تماس {patient_phone} و شماره پرونده {patient_case_number} که در این قرارداد بیمار/زیباجو نامیده می‌شود، با شرایط و مفاد ذیل منعقد گردید.",
                    align: 'justify'
                });
                addBlock('heading', {level: 'h2', title: 'ماده ۲ - موضوع قرارداد', align: 'right'});
                addBlock('text', {
                    content: "موضوع قرارداد عبارت است از ارائه خدمات درمانی با جزئیات ذیل‌الذکر به شرح جدول زیر:",
                    align: 'justify'
                });
                addBlock('table', {content: 'plan_items_table'});
                addBlock('footer', {
                    content: 'امضا و اثر انگشت بیمار/زیباجو                   امضا و مهر مدیر کلینیک',
                    align: 'center'
                });
            }
            @endif
        });
    </script>
@endsection
