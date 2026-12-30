@props([
    'label' => null,
    'name' => null,
    'accept' => null,
    'multiple' => false,
    'hint' => 'فایل را اینجا بکشید و رها کنید یا کلیک کنید',
    'maxSize' => '۱۰ مگابایت',
    'compact' => false, // one low row like the other fields; say the size limit beside the label (x-ui.field-label tip)
])

@once
    <style>
        @keyframes ui-upload-shake {
            0%, 100% { transform: translateX(0); }
            20% { transform: translateX(-6px); }
            40% { transform: translateX(6px); }
            60% { transform: translateX(-3px); }
            80% { transform: translateX(3px); }
        }
        .animate-ui-upload-shake {
            animation: ui-upload-shake 0.38s cubic-bezier(0.36, 0.07, 0.19, 0.97) both;
        }
    </style>
@endonce

<div
    x-data="{
        dragging: false,
        dragCounter: 0,
        uploading: false,
        progress: 0,
        dropError: '',
        shaking: false,
        files: [],
        isMultiple: @js((bool) $multiple),
        acceptList: @js($accept ? array_map('trim', explode(',', strtolower($accept))) : []),
        getExt(name) {
            const parts = String(name || '').split('.');
            return parts.length > 1 ? parts.pop().toUpperCase().slice(0, 5) : 'FILE';
        },
        detectMeta(ext, mime) {
            const e = String(ext || '').toLowerCase();
            if (['csv'].includes(e)) return { bg: 'bg-emerald-600', label: 'فایل داده CSV' };
            if (['xls', 'xlsx'].includes(e)) return { bg: 'bg-emerald-600', label: 'صفحه‌گسترده اکسل' };
            if (e === 'pdf') return { bg: 'bg-rose-600', label: 'سند PDF' };
            if (['zip', '7z', 'tar', 'gz', 'rar'].includes(e)) return { bg: 'bg-amber-500', label: 'فایل فشرده' };
            if (['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'].includes(e) || (mime && mime.startsWith('image/'))) return { bg: 'bg-sky-600', label: 'فایل تصویر' };
            if (['doc', 'docx', 'txt', 'md'].includes(e)) return { bg: 'bg-indigo-600', label: 'فایل متنی' };
            return { bg: 'bg-indigo-600', label: 'فایل پیوست' };
        },
        isAccepted(file) {
            if (!this.acceptList.length) return true;
            const ext = '.' + this.getExt(file.name).toLowerCase();
            return this.acceptList.some(a => a === ext || (a.endsWith('/*') && file.type.startsWith(a.replace('*', ''))));
        },
        triggerError(msg) {
            this.dropError = msg;
            this.shaking = false;
            this.$nextTick(() => {
                this.shaking = true;
                setTimeout(() => this.shaking = false, 420);
            });
        },
        handleFiles(fileList) {
            const incoming = Array.from(fileList || []);
            if (!incoming.length) return;
            const invalid = incoming.find(f => !this.isAccepted(f));
            if (invalid) {
                this.triggerError('فرمت فایل «' + invalid.name + '» مجاز نیست.');
                if (this.$refs.input) this.$refs.input.value = '';
                return;
            }
            this.dropError = '';
            const mapped = incoming.map(f => {
                const ext = this.getExt(f.name);
                const meta = this.detectMeta(ext, f.type);
                return {
                    raw: f,
                    name: f.name,
                    ext,
                    typeLabel: meta.label,
                    badgeBg: meta.bg,
                    size: this.formatSize(f.size),
                    isImage: f.type.startsWith('image/'),
                    preview: f.type.startsWith('image/') ? URL.createObjectURL(f) : null,
                };
            });
            this.files = this.isMultiple ? [...this.files, ...mapped] : mapped;
        },
        syncInputFiles() {
            if (!this.$refs.input) return;
            if (this.files.length === 0) {
                this.$refs.input.value = '';
                this.$dispatch('file-upload-cleared');
                return;
            }
            if (typeof DataTransfer !== 'undefined') {
                const dt = new DataTransfer();
                this.files.forEach(item => { if (item.raw) dt.items.add(item.raw); });
                this.$refs.input.files = dt.files;
            }
        },
        removeFile(index) {
            const removed = this.files[index];
            this.files.splice(index, 1);
            this.syncInputFiles();
            this.$dispatch('file-upload-removed', { index, name: removed?.name });
        },
        formatSize(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
        },
        clearFiles() {
            this.files = [];
            this.progress = 0;
            this.uploading = false;
            this.dropError = '';
            if (this.$refs.input) this.$refs.input.value = '';
            this.$dispatch('file-upload-cleared');
        }
    }"
    x-on:livewire-upload-start="uploading = true; progress = 0"
    x-on:livewire-upload-finish="uploading = false; progress = 100"
    x-on:livewire-upload-error="uploading = false; triggerError('خطا در بارگذاری فایل. دوباره تلاش کنید.')"
    x-on:livewire-upload-progress="progress = $event.detail.progress"
    class="{{ $compact ? 'flex flex-col gap-3' : 'space-y-3' }} {{ $attributes->get('class') }}"
>
    @if($label)
        <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">{{ $label }}</label>
    @endif

    {{-- Minimal Dropzone Area; a single chosen file takes its place --}}
    <div
        x-show="isMultiple || !files.length || dropError"
        tabindex="0"
        @dragenter.prevent="dragCounter++; dragging = true"
        @dragover.prevent="dragging = true"
        @dragleave.prevent="dragCounter--; if (dragCounter <= 0) { dragCounter = 0; dragging = false; }"
        @drop.prevent="
            dragCounter = 0;
            dragging = false;
            if ($event.dataTransfer.files.length) {
                $refs.input.files = $event.dataTransfer.files;
                $refs.input.dispatchEvent(new Event('change', { bubbles: true }));
                handleFiles($event.dataTransfer.files);
            }
        "
        @paste="
            if ($event.clipboardData && $event.clipboardData.files.length) {
                $refs.input.files = $event.clipboardData.files;
                $refs.input.dispatchEvent(new Event('change', { bubbles: true }));
                handleFiles($event.clipboardData.files);
            }
        "
        @click="$refs.input.click()"
        @keydown.enter.prevent="$refs.input.click()"
        @keydown.space.prevent="$refs.input.click()"
        :class="[
            shaking ? 'animate-ui-upload-shake' : '',
            dropError
                ? 'border-rose-400 bg-rose-50/50 dark:bg-rose-950/20'
                : (dragging
                    ? 'border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/25'
                    : 'border-gray-300 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-900/50 hover:border-indigo-400 dark:hover:border-indigo-500 hover:bg-indigo-50/25 dark:hover:bg-gray-800/60')
        ]"
        class="group relative cursor-pointer transition-all duration-300 ease-out outline-none focus-visible:ring-2 focus-visible:ring-indigo-500/30 {{ $compact ? 'border border-dashed rounded-xl min-h-13 sm:min-h-11 px-2 py-1.5 flex items-center' : 'border-2 border-dashed rounded-2xl p-8 sm:p-10 text-center' }}"
    >
        <input
            x-ref="input"
            type="file"
            class="hidden"
            @if($name) name="{{ $name }}" @endif
            @if($accept) accept="{{ $accept }}" @endif
            @if($multiple) multiple @endif
            @change="handleFiles($event.target.files)"
            {{ $attributes->whereDoesntStartWith('class')->except(['label', 'name', 'accept', 'multiple', 'hint', 'maxSize', 'compact']) }}
        >

        <div class="pointer-events-none flex {{ $compact ? 'items-center gap-2.5 min-w-0' : 'flex-col items-center justify-center gap-3' }}">
            <div
                :class="dropError
                    ? 'bg-rose-600 text-white border-rose-600'
                    : (dragging
                        ? 'bg-indigo-600 text-white border-indigo-600 -translate-y-0.5'
                        : 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 border-gray-200 dark:border-gray-700 group-hover:border-indigo-300 dark:group-hover:border-indigo-600 group-hover:-translate-y-0.5')"
                class="{{ $compact ? 'size-7 rounded-lg [&>svg]:size-4' : 'w-12 h-12 rounded-2xl' }} shrink-0 border flex items-center justify-center transition-all duration-300 ease-out shadow-2xs"
            >
                <svg x-show="!dropError" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                </svg>
                <svg x-cloak x-show="dropError" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>

            <div class="min-w-0{{ $compact ? '' : ' space-y-1' }}">
                <p x-show="!dragging && !dropError" class="{{ $compact ? 'text-xs text-gray-400' : 'text-sm font-bold text-gray-800 dark:text-gray-100' }}">
                    {{ $hint }}
                </p>
                <p x-cloak x-show="dragging" class="{{ $compact ? 'text-xs' : 'text-sm font-bold' }} text-indigo-600 dark:text-indigo-400">
                    فایل را همین‌جا رها کنید...
                </p>
                <p x-cloak x-show="dropError" class="{{ $compact ? 'text-xs wrap-anywhere' : 'text-sm font-bold' }} text-rose-600 dark:text-rose-400" x-text="dropError"></p>

                @unless($compact)
                <p class="text-xs text-gray-400 dark:text-gray-500">
                    حداکثر حجم مجاز: <span class="font-semibold text-gray-600 dark:text-gray-300">{{ $maxSize }}</span>
                </p>
                @endunless
            </div>
        </div>
    </div>

    {{-- Rich File Cards --}}
    <template x-if="files.length > 0">
        <div class="space-y-2.5">
            <template x-for="(file, idx) in files" :key="file.name + '-' + idx">
                <div
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 translate-y-1.5 scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                    class="rounded-2xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 px-3 py-2 shadow-xs hover:border-indigo-300 dark:hover:border-indigo-700 transition-colors duration-200"
                >
                    <div class="flex items-center justify-between gap-3.5">
                        <div class="flex items-center gap-3.5 min-w-0">
                            <template x-if="file.isImage && file.preview">
                                <img :src="file.preview"
                                     class="w-11 h-11 rounded-xl object-cover border border-gray-200 dark:border-gray-700 shrink-0"
                                     alt="">
                            </template>
                            <template x-if="!file.isImage">
                                <div :class="file.badgeBg"
                                     class="relative flex h-11 w-10 shrink-0 flex-col items-center justify-between rounded-xl pt-2 pb-1.5 text-white shadow-2xs [clip-path:polygon(10px_0,100%_0,100%_100%,0_100%,0_10px)]">
                                    <span class="absolute top-0 start-0 size-2.5 rounded-br-[3px] bg-white/35"></span>
                                    <svg class="w-4 h-4 opacity-95" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                    <span class="text-[8px] leading-none font-black tracking-wide uppercase" x-text="file.ext"></span>
                                </div>
                            </template>

                            <div class="min-w-0 space-y-2">
                                <p class="text-sm font-bold text-gray-900 dark:text-gray-100 truncate dir-ltr text-right" x-text="file.name"></p>
                                <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500 dark:text-gray-400 tabular-nums">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[11px] font-semibold" x-text="file.typeLabel"></span>
                                    <span dir="ltr" x-text="file.size"></span>
                                    <template x-if="uploading">
                                        <span class="inline-flex items-center gap-1.5 text-indigo-600 dark:text-indigo-400 font-bold">
                                            <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                            </svg>
                                            <span x-text="'در حال بارگذاری ' + progress + '%'"></span>
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <button type="button" @click="removeFile(idx)" aria-label="حذف فایل" title="حذف فایل"
                                class="shrink-0 size-6 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:text-rose-400 dark:hover:bg-rose-950/40 transition-colors cursor-pointer">
                            <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    {{-- Solid Progress Bar (No Gradients) --}}
                    <div x-show="uploading" x-transition class="pt-3">
                        <div class="w-full h-2 bg-gray-100 dark:bg-gray-800 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-600 rounded-full transition-all duration-200 ease-out"
                                 :style="{ width: progress + '%' }"></div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </template>
</div>
