@php
    use Modules\ContractForge\App\Models\ContractAttachment;

    $isEdit = isset($attachment) && $attachment instanceof ContractAttachment;
    $layoutOptions = [
        ['value' => ContractAttachment::LAYOUT_STACK, 'label' => 'زیر هم (عمودی — مثلاً مهر و زیرش متن)'],
        ['value' => ContractAttachment::LAYOUT_GRID_2, 'label' => 'دو ستونه (کنار هم)'],
        ['value' => ContractAttachment::LAYOUT_GRID_3, 'label' => 'سه ستونه (کنار هم)'],
    ];
    $displayModeOptions = [
        ['value' => ContractAttachment::DISPLAY_INLINE, 'label' => 'درج در همان جایگاه داخل سند'],
        ['value' => ContractAttachment::DISPLAY_COMPACT, 'label' => 'نمایش فشرده و کوچک (مناسب فوتر و امضا)'],
        ['value' => ContractAttachment::DISPLAY_NEW_PAGE, 'label' => 'انتقال به صفحه جدید در PDF و چاپ'],
    ];

    $initialItems = $isEdit
        ? collect($attachment->normalizedItems())->map(function ($item) use ($attachment) {
            if (!empty($item['file_path'])) {
                $item['file_url'] = $attachment->fileUrlFor($item['file_path']);
            }
            return $item;
        })->values()->all()
        : [
            ['type' => 'image', 'width' => 140, 'align' => 'center', 'caption' => ''],
            ['type' => 'text', 'content' => '', 'align' => 'center', 'font_size' => 'sm', 'is_bold' => true],
        ];
@endphp

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    {{-- Main Column --}}
    <div class="lg:col-span-2 space-y-6">
        <x-ui.accordion-card title="مشخصات گروه پیوست" subtitle="نام پیوست و کد فراخوانی آن در قالب‌های قرارداد" :open="true">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">نام پیوست</label>
                    <input
                        type="text"
                        name="name"
                        required
                        value="{{ old('name', $isEdit ? $attachment->name : '') }}"
                        placeholder="مثال: بلوک مهر و امضای مدیر کلینیک"
                        class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    >
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">کد فراخوانی انگلیسی (اختیاری)</label>
                    <input
                        type="text"
                        name="code"
                        dir="ltr"
                        value="{{ old('code', $isEdit ? $attachment->code : '') }}"
                        placeholder="clinic_stamp_block"
                        class="w-full h-11 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3.5 text-sm text-left font-mono focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 focus:outline-none"
                    >
                    <p class="text-[11px] text-gray-400 mt-1">در صورت خالی بودن خودکار ساخته می‌شود. توکن: <code dir="ltr">{attachment:code}</code></p>
                </div>
            </div>
        </x-ui.accordion-card>

        <x-ui.accordion-card title="آیتم‌های داخل پیوست (گروه‌بندی ترکیبی)" subtitle="می‌توانید چند تصویر (مهر/لوگو)، متن و فایل ضمیمه را در یک گروه بچینید و با درگ و دراپ مرتب کنید" :open="true">
            <div class="space-y-5">
                {{-- Toolbar --}}
                <div class="flex flex-wrap items-center gap-2 p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200/70 dark:border-gray-700/60">
                    <span class="text-xs font-bold text-gray-500 dark:text-gray-400 ml-1">افزودن آیتم به گروه:</span>
                    <x-ui.action-button type="button" variant="indigo" size="sm" label="تصویر (مهر / لوگو)" onclick="cfAddAttachmentItem('image')">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </x-ui.action-button>
                    <x-ui.action-button type="button" variant="emerald" size="sm" label="متن / زیرنویس" onclick="cfAddAttachmentItem('text')">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/></svg>
                    </x-ui.action-button>
                    <x-ui.action-button type="button" variant="amber" size="sm" label="فایل ضمیمه (PDF/Word)" onclick="cfAddAttachmentItem('file')">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </x-ui.action-button>
                </div>

                {{-- Sortable Items Container --}}
                <div id="attachmentItemsContainer" class="space-y-4"></div>
            </div>
        </x-ui.accordion-card>
    </div>

    {{-- Sidebar Settings --}}
    <div class="space-y-6 lg:sticky lg:top-20">
        <x-ui.accordion-card title="تنظیمات چیدمان و نمایش در PDF" subtitle="نحوه نمایش کل پیوست در نسخه وب، چاپ و PDF" :open="true">
            <div class="space-y-5">
                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">چیدمان آیتم‌های این گروه</label>
                    <x-ui.searchable-select
                        name="layout"
                        :options="$layoutOptions"
                        :value="old('layout', $isEdit ? ($attachment->layout ?? 'stack') : 'stack')"
                        placeholder="انتخاب چیدمان..."
                    />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-2">حالت قرارگیری کل پیوست در PDF و چاپ</label>
                    <x-ui.searchable-select
                        name="display_mode"
                        :options="$displayModeOptions"
                        :value="old('display_mode', $isEdit ? ($attachment->display_mode ?? 'inline') : 'inline')"
                        placeholder="انتخاب حالت نمایش..."
                    />
                    <p class="text-[11px] text-gray-400 mt-1.5 leading-relaxed">
                        در حالت «صفحه جدید»، کل این پیوست با `page-break` به ابتدای صفحه بعد در PDF منتقل می‌شود. برای هر فایل ضمیمه به‌طور جداگانه هم می‌توانید حالت فشرده، کارتی یا صفحه جدید انتخاب کنید.
                    </p>
                </div>

                <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-gray-800 dark:text-gray-100">نمایش کادر رسمی دور گروه</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">برای مهر و امضا معمولاً خاموش بگذارید</p>
                    </div>
                    <x-ui.toggle name="show_box" :checked="(bool) old('show_box', $isEdit ? $attachment->show_box : false)" color="indigo" />
                </div>

                <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-gray-800 dark:text-gray-100">وضعیت فعال</p>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">قابل استفاده در سازنده قالب و رندر قرارداد</p>
                    </div>
                    <x-ui.toggle name="is_active" :checked="(bool) old('is_active', $isEdit ? $attachment->is_active : true)" color="emerald" />
                </div>
            </div>
        </x-ui.accordion-card>
    </div>
</div>

<template id="cf-att-delete-btn-tpl">
    <x-ui.delete-button size="sm" @confirmed="cfRemoveAttachmentItem($el.closest('.cf-att-item')?.id)" />
</template>

<template id="cf-att-image-upload-tpl">
    <x-ui.file-upload
        name="__ATT_IMAGE_FILE__"
        accept=".png,.jpg,.jpeg,.webp"
        hint="تصویر مهر، لوگو یا امضا را اینجا بکشید یا کلیک کنید"
        maxSize="۵ مگابایت"
    />
</template>

<template id="cf-att-file-upload-tpl">
    <x-ui.file-upload
        name="__ATT_DOC_FILE__"
        accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.txt,.zip"
        hint="فایل ضمیمه (PDF، Word، Excel، ZIP) را اینجا بکشید یا کلیک کنید"
        maxSize="۱۰ مگابایت"
    />
</template>

<template id="cf-att-bold-checkbox-tpl">
    <x-ui.checkbox
        name="__ATT_IS_BOLD__"
        value="1"
        label="متن بولد (ضخیم)"
        color="indigo"
        size="sm"
    />
</template>

<script>
    window.__cfAttSelectRegistry = window.__cfAttSelectRegistry || {};
    let cfAttSelectSeq = 0;
    let cfAttItemSeq = 0;

    window.cfAttSearchableSelect = function (key) {
        const cfg = (window.__cfAttSelectRegistry && window.__cfAttSelectRegistry[key]) || { options: [], selected: '', placeholder: 'انتخاب کنید...' };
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

    function cfAttBuildSelect(name, options, selectedValue, placeholder = 'انتخاب کنید...', compact = false) {
        const key = 'cf_att_sel_' + (++cfAttSelectSeq);
        const valStr = String(selectedValue ?? (options[0]?.value ?? ''));
        window.__cfAttSelectRegistry[key] = { options, selected: valStr, placeholder };
        const btnHeight = compact ? 'h-9 text-xs' : 'h-10 text-xs';
        return `
            <div class="relative ${compact ? 'min-w-[130px]' : 'w-full'}"
                 x-data="cfAttSearchableSelect('${key}')"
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

    function cfEscapeAttr(val) {
        return String(val ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function cfPreviewLocalImage(input, previewId) {
        const img = document.getElementById(previewId);
        if (!img || !input.files || !input.files[0]) return;
        const reader = new FileReader();
        reader.onload = (e) => {
            img.src = e.target.result;
            img.classList.remove('hidden');
        };
        reader.readAsDataURL(input.files[0]);
    }

    function cfAddAttachmentItem(type, data = {}) {
        const idx = ++cfAttItemSeq;
        const container = document.getElementById('attachmentItemsContainer');
        if (!container) return;

        let badgeLabel = 'آیتم';
        let badgeClass = 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-300 dark:border-indigo-800/60';
        let bodyHtml = '';

        const alignOpts = [
            { value: 'right', label: 'راست‌چین' },
            { value: 'center', label: 'وسط‌چین' },
            { value: 'left', label: 'چپ‌چین' },
        ];

        const existingHidden = data.file_path ? `
            <input type="hidden" name="items[${idx}][existing_file_path]" value="${cfEscapeAttr(data.file_path)}">
            <input type="hidden" name="items[${idx}][existing_file_name]" value="${cfEscapeAttr(data.file_name || '')}">
            <input type="hidden" name="items[${idx}][existing_mime_type]" value="${cfEscapeAttr(data.mime_type || '')}">
            <input type="hidden" name="items[${idx}][existing_file_size]" value="${cfEscapeAttr(data.file_size || '')}">
            <input type="hidden" name="items[${idx}][existing_file_hash]" value="${cfEscapeAttr(data.file_hash || '')}">
        ` : '';

        if (type === 'image') {
            badgeLabel = 'تصویر (مهر / لوگو / امضا)';
            badgeClass = 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/50 dark:text-purple-300 dark:border-purple-800/60';
            const hasUrl = Boolean(data.file_url);
            const existingImgPreview = hasUrl ? `
                <div class="flex items-center gap-3 p-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900">
                    <img src="${cfEscapeAttr(data.file_url)}" alt="تصویر فعلی" class="h-14 w-auto max-w-[140px] rounded-lg object-contain">
                    <div class="text-[11px] text-gray-500 dark:text-gray-400">
                        <div class="font-bold text-gray-700 dark:text-gray-200">تصویر ذخیره شده فعلی</div>
                        <div>در صورت انتخاب فایل جدید، تصویر جایگزین می‌شود.</div>
                    </div>
                </div>
            ` : '';
            bodyHtml = `
                ${existingHidden}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
                    <div class="md:col-span-12 space-y-2.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">بارگذاری تصویر (PNG / JPG / WEBP)</label>
                        <div class="cf-att-image-upload-slot"></div>
                        ${existingImgPreview}
                    </div>
                    <div class="md:col-span-4 space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">عرض در PDF (پیکسل)</label>
                        <input type="number" name="items[${idx}][width]" value="${cfEscapeAttr(data.width || 140)}" min="40" max="600"
                               class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                    </div>
                    <div class="md:col-span-4 space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">چیدمان</label>
                        ${cfAttBuildSelect(`items[${idx}][align]`, alignOpts, data.align || 'center', 'چیدمان...')}
                    </div>
                    <div class="md:col-span-4 space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">زیرنویس مستقیم زیر تصویر (اختیاری)</label>
                        <input type="text" name="items[${idx}][caption]" value="${cfEscapeAttr(data.caption || '')}"
                               placeholder="مثال: مهر و امضای مدیریت کلینیک — {today_jalali}"
                               class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>
            `;
        } else if (type === 'text') {
            badgeLabel = 'متن / زیرنویس / بند';
            badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-800/60';
            const textAlignOpts = [...alignOpts, { value: 'justify', label: 'هم‌تراز (Justify)' }];
            const fontSizeOpts = [
                { value: 'sm', label: 'کوچک (12px)' },
                { value: 'base', label: 'معمولی (13px)' },
                { value: 'lg', label: 'بزرگ (15px)' },
            ];
            bodyHtml = `
                <div class="space-y-3">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">چیدمان متن</label>
                            ${cfAttBuildSelect(`items[${idx}][align]`, textAlignOpts, data.align || 'center')}
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1">اندازه فونت</label>
                            ${cfAttBuildSelect(`items[${idx}][font_size]`, fontSizeOpts, data.font_size || 'base')}
                        </div>
                        <div class="h-10 flex items-center px-3 rounded-xl border border-gray-200/80 dark:border-gray-700/70 bg-white dark:bg-gray-900">
                            <div class="cf-att-bold-slot"></div>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300 mb-1.5">متن (امکان استفاده از توکن‌های قرارداد مثل {patient_name})</label>
                        <textarea name="items[${idx}][content]" rows="3"
                                  placeholder="مثال: مدیر عامل / امضا و تایید نهایی..."
                                  class="w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 p-3 text-xs focus:border-indigo-500 focus:outline-none">${cfEscapeAttr(data.content || '')}</textarea>
                    </div>
                </div>
            `;
        } else if (type === 'file') {
            badgeLabel = 'فایل ضمیمه (PDF / Word / ...)';
            badgeClass = 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/60';
            const fileDisplayOpts = [
                { value: 'inline_card', label: 'کارت رسمی همان‌جا (همراه با SHA256 و لینک دانلود)' },
                { value: 'inline_compact', label: 'کوچک و فشرده همان‌جا (چیپ جمع‌وجور)' },
                { value: 'new_page', label: 'انتقال به صفحه بعد در PDF و چاپ (Exhibit مستقل)' },
            ];
            const existingFileBadge = data.file_name
                ? `<div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl border border-indigo-200/80 dark:border-indigo-800/60 bg-indigo-50/70 dark:bg-indigo-950/40 text-[11px] font-bold text-indigo-700 dark:text-indigo-300" dir="ltr">فایل ذخیره شده فعلی: ${cfEscapeAttr(data.file_name)}</div>`
                : '';
            bodyHtml = `
                ${existingHidden}
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    <div class="md:col-span-12 space-y-2.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">بارگذاری فایل (PDF, DOCX, XLSX, ZIP, تصویر)</label>
                        <div class="cf-att-file-upload-slot"></div>
                        ${existingFileBadge}
                    </div>
                    <div class="md:col-span-6 space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">حالت نمایش این فایل در PDF و چاپ</label>
                        ${cfAttBuildSelect(`items[${idx}][file_display_mode]`, fileDisplayOpts, data.file_display_mode || 'inline_card')}
                    </div>
                    <div class="md:col-span-6 space-y-1.5">
                        <label class="block text-xs font-semibold text-gray-600 dark:text-gray-300">عنوان نمایشی فایل در قرارداد</label>
                        <input type="text" name="items[${idx}][caption]" value="${cfEscapeAttr(data.caption || '')}"
                               placeholder="مثال: پیوست شماره ۱ - تعرفه خدمات و شرایط گارانتی"
                               class="w-full h-10 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 px-3 text-xs focus:border-indigo-500 focus:outline-none">
                    </div>
                </div>
            `;
        }

        const card = document.createElement('div');
        card.id = `cf_att_item_${idx}`;
        card.className = 'cf-att-item p-4 sm:p-5 bg-gray-50/50 dark:bg-gray-900/30 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 transition-all';
        card.setAttribute('data-sortable-item', '1');
        card.innerHTML = `
            <input type="hidden" name="items[${idx}][type]" value="${type}">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 mb-4 border-b border-gray-200/70 dark:border-gray-700/60">
                <div class="flex items-center gap-2">
                    <span class="att-drag-handle inline-flex items-center justify-center w-8 h-8 rounded-lg border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-400 hover:text-indigo-600 cursor-grab active:cursor-grabbing" title="بکشید و جابه‌جا کنید">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01"/></svg>
                    </span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-xl border text-xs font-bold ${badgeClass}">${badgeLabel}</span>
                </div>
                <div class="flex items-center gap-1.5">
                    <button type="button" onclick="cfMoveAttItem('${card.id}', -1)" title="بالا" class="h-8 w-8 inline-flex items-center justify-center rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-indigo-600 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                    </button>
                    <button type="button" onclick="cfMoveAttItem('${card.id}', 1)" title="پایین" class="h-8 w-8 inline-flex items-center justify-center rounded-full border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-indigo-600 cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <span class="cf-att-del-slot inline-flex"></span>
                </div>
            </div>
            ${bodyHtml}
        `;

        const delTpl = document.getElementById('cf-att-delete-btn-tpl');
        const delSlot = card.querySelector('.cf-att-del-slot');
        if (delTpl && delSlot) {
            delSlot.appendChild(delTpl.content.cloneNode(true));
        }

        if (type === 'image') {
            const imgTpl = document.getElementById('cf-att-image-upload-tpl');
            const imgSlot = card.querySelector('.cf-att-image-upload-slot');
            if (imgTpl && imgSlot) {
                const clone = imgTpl.content.cloneNode(true);
                const fileInput = clone.querySelector('input[type="file"]');
                if (fileInput) fileInput.setAttribute('name', `items[${idx}][file]`);
                imgSlot.appendChild(clone);
            }
        } else if (type === 'file') {
            const fileTpl = document.getElementById('cf-att-file-upload-tpl');
            const fileSlot = card.querySelector('.cf-att-file-upload-slot');
            if (fileTpl && fileSlot) {
                const clone = fileTpl.content.cloneNode(true);
                const fileInput = clone.querySelector('input[type="file"]');
                if (fileInput) fileInput.setAttribute('name', `items[${idx}][file]`);
                fileSlot.appendChild(clone);
            }
        } else if (type === 'text') {
            const boldTpl = document.getElementById('cf-att-bold-checkbox-tpl');
            const boldSlot = card.querySelector('.cf-att-bold-slot');
            if (boldTpl && boldSlot) {
                const clone = boldTpl.content.cloneNode(true);
                const cb = clone.querySelector('input[type="checkbox"]');
                if (cb) {
                    cb.setAttribute('name', `items[${idx}][is_bold]`);
                    cb.checked = Boolean(data.is_bold);
                }
                boldSlot.appendChild(clone);
            }
        }

        container.appendChild(card);
        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
            window.Alpine.initTree(card);
        }
    }

    function cfRemoveAttachmentItem(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    function cfMoveAttItem(id, dir) {
        const el = document.getElementById(id);
        if (!el || !el.parentNode) return;
        if (dir < 0 && el.previousElementSibling) {
            el.parentNode.insertBefore(el, el.previousElementSibling);
        } else if (dir > 0 && el.nextElementSibling) {
            el.parentNode.insertBefore(el.nextElementSibling, el);
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        const container = document.getElementById('attachmentItemsContainer');
        if (container && typeof window.Sortable !== 'undefined' && !container.dataset.sortableBound) {
            container.dataset.sortableBound = '1';
            window.Sortable.create(container, {
                handle: '.att-drag-handle',
                draggable: '[data-sortable-item]',
                animation: 180,
                ghostClass: 'opacity-40',
                chosenClass: 'ring-2',
            });
        }

        const initialItems = @json($initialItems);
        if (Array.isArray(initialItems) && initialItems.length > 0) {
            initialItems.forEach(item => {
                if (item && item.type) {
                    cfAddAttachmentItem(item.type, item);
                }
            });
        }
    });
</script>
