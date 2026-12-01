@php
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $fieldOptions = collect($formFields)->map(fn ($label, $id) => [
        'value' => (string) $id,
        'label' => $label,
    ])->values()->all();
@endphp

<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
    {{-- Page Header (Matched to Admin Pro Redesigns) --}}
    <header class="space-y-2.5 sm:space-y-3">
        <x-ui.breadcrumb :items="[
            ['label' => $labelPlural, 'href' => route('user.clients.index')],
            ['label' => 'خروجی اکسل (CSV)'],
        ]" />

        <div class="flex items-center justify-between gap-2.5 sm:gap-6">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
                <span class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                    <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                        خروجی گرفتن از اطلاعات {{ $labelPlural }} (CSV)
                    </h1>
                    <p class="text-[11px] sm:text-xs text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                        ستون‌های مورد نظر را انتخاب، جستجو و مرتب‌سازی کنید
                    </p>
                </div>
            </div>

            <a href="{{ route('user.clients.index') }}"
               class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors shrink-0">
                <svg class="w-4 h-4 rtl:rotate-180 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                <span>بازگشت</span>
            </a>
        </div>
    </header>

    @if (session()->has('error'))
        <x-ui.alert type="error">{{ session('error') }}</x-ui.alert>
    @endif

    @error('selectedFields')
        <x-ui.alert type="error">{{ $message }}</x-ui.alert>
    @enderror

    <form wire:submit.prevent="export" class="space-y-6">
        {{-- Card 1: Column Selection with Dropdown & Quick Actions --}}
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2.5">
                    <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
                        </svg>
                    </span>
                    <div>
                        <h2 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">انتخاب ستون‌های خروجی</h2>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">از منوی کشویی زیر فیلدهای دلخواه را انتخاب یا جستجو کنید</p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" wire:click="addAll"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 text-xs font-bold transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>انتخاب همه</span>
                    </button>

                    @if(!empty($selectedFields))
                        <x-ui.delete-button size="sm" label="حذف همه" @confirmed="$wire.removeAll()" />
                    @endif
                </div>
            </div>

            <div>
                <x-ui.select
                    label="فیلدهای خروجی فایل CSV"
                    wire:model.live="selectedFields"
                    :value="$selectedFields"
                    :options="$fieldOptions"
                    :multiple="true"
                    :searchable="true"
                    :clearable="true"
                    placeholder="جستجو و انتخاب ستون‌های خروجی..."
                    searchPlaceholder="نام فیلد را جستجو کنید..."
                />
            </div>

            {{-- Export Options --}}
            <div class="p-4 rounded-xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-200/70 dark:border-gray-800 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="flex items-center justify-center w-9 h-9 rounded-xl bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 text-gray-500 dark:text-gray-400 shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <label for="hasHeaders" class="block text-xs sm:text-sm font-bold text-gray-900 dark:text-white cursor-pointer">
                            درج ردیف هدر (عناوین ستون‌ها) در ردیف اول فایل
                        </label>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">
                            در صورت فعال بودن، ردیف اول فایل CSV شامل نام فارسی ستون‌ها خواهد بود.
                        </p>
                    </div>
                </div>
                <x-ui.toggle wire:model="hasHeaders" id="hasHeaders" />
            </div>
        </section>

        {{-- Card 2: Selected Columns Order --}}
        <section class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/50 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="flex items-center justify-center w-8 h-8 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/50">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900 dark:text-white">ترتیب ستون‌های انتخاب‌شده</h3>
                        <p class="text-[11px] text-gray-500 dark:text-gray-400">ترتیب قرارگیری ستون‌ها در فایل اکسل خروجی</p>
                    </div>
                </div>

                <x-ui.badge color="indigo" size="sm">{{ count($selectedFields) }} ستون</x-ui.badge>
            </div>

            <div class="p-5">
                @if(empty($selectedFields))
                    <x-ui.empty-state
                        title="هیچ ستونی انتخاب نشده است"
                        description="از منوی کشویی بالا یا دکمه «انتخاب همه» ستون‌های مورد نظر خود را اضافه کنید."
                    />
                @else
                    <div x-data="{
                            initSortable() {
                                if (typeof window.Sortable === 'undefined' || !this.$refs.sortableList) return;
                                if (this._sortable) this._sortable.destroy();
                                this._sortable = window.Sortable.create(this.$refs.sortableList, {
                                    animation: 180,
                                    handle: '.drag-handle',
                                    ghostClass: 'opacity-40',
                                    chosenClass: 'ring-2',
                                    onEnd: () => {
                                        const order = Array.from(this.$refs.sortableList.querySelectorAll('[data-field-id]'))
                                            .map(el => el.dataset.fieldId);
                                        $wire.set('selectedFields', order);
                                    }
                                });
                            }
                         }"
                         x-init="initSortable()"
                         x-ref="sortableList"
                         class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        @foreach($selectedFields as $index => $id)
                            @if(isset($formFields[$id]))
                                <div wire:key="selected-{{ $id }}"
                                     data-field-id="{{ $id }}"
                                     class="flex items-center justify-between gap-2.5 p-3 rounded-xl bg-gray-50/70 dark:bg-gray-800/40 border border-gray-200/80 dark:border-gray-800 hover:border-indigo-200 dark:hover:border-indigo-800/60 transition-colors">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="drag-handle inline-flex items-center justify-center w-7 h-7 rounded-lg text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 cursor-grab active:cursor-grabbing shrink-0 transition-colors"
                                              title="کشیدن و رها کردن برای تغییر ترتیب">
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 9h.01M8 15h.01M12 9h.01M12 15h.01M16 9h.01M16 15h.01"/>
                                            </svg>
                                        </span>

                                        <div class="flex flex-col gap-0.5 items-center justify-center text-gray-400 shrink-0">
                                            <button type="button" wire:click="moveUp({{ $index }})"
                                                    @if($loop->first) disabled class="opacity-30 cursor-not-allowed" @else class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer" @endif
                                                    title="انتقال به بالا">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" /></svg>
                                            </button>
                                            <button type="button" wire:click="moveDown({{ $index }})"
                                                    @if($loop->last) disabled class="opacity-30 cursor-not-allowed" @else class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors cursor-pointer" @endif
                                                    title="انتقال به پایین">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                            </button>
                                        </div>

                                        <div class="min-w-0">
                                            <span class="block text-[10px] font-bold text-indigo-600 dark:text-indigo-400">ستون {{ $index + 1 }}</span>
                                            <span class="block text-xs sm:text-sm font-bold text-gray-900 dark:text-gray-100 truncate">{{ $formFields[$id] }}</span>
                                        </div>
                                    </div>

                                    <x-ui.delete-button size="sm" @confirmed="$wire.removeField('{{ $id }}')" />
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        {{-- Sticky Submit Section --}}
        <x-ui.submit-bar
            :cancel-href="route('user.clients.index')"
            cancel-label="انصراف و بازگشت"
            wire-target="export"
            submit-label="دریافت فایل خروجی (CSV)"
            loading-label="در حال آماده‌سازی فایل..."
        />
    </form>
</div>
