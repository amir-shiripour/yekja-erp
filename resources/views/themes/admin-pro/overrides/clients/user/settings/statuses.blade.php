@php
    $labelSingular = config('clients.labels.singular', 'مشتری');
    $labelPlural = config('clients.labels.plural', 'مشتریان');
    $inputClass = "w-full h-11 rounded-xl border border-gray-200 bg-gray-50/70 px-4 pl-10 text-xs sm:text-sm font-medium text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-100 dark:focus:bg-gray-900";
    $labelClass = "block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5";
@endphp

<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6 sm:space-y-8 pb-32 md:pb-8">
    <header class="space-y-2.5 sm:space-y-3">
        <x-ui.breadcrumb :items="[
            ['label' => $labelPlural, 'href' => route('user.clients.index')],
            ['label' => 'وضعیت‌های پرونده'],
        ]"/>

        <div class="flex items-center justify-between gap-2 sm:gap-6">
            <div class="flex items-center gap-2 sm:gap-3 min-w-0">
                <span
                    class="flex items-center justify-center w-9 h-9 sm:w-11 sm:h-11 rounded-xl bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/50 shadow-2xs shrink-0">
                    <svg class="w-5 h-5 sm:w-5.5 sm:h-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                         stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight truncate sm:whitespace-normal">
                        مدیریت وضعیت‌های {{ $labelSingular }}
                    </h1>
                </div>
            </div>

            <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                <button type="button" wire:click="createNew"
                        class="inline-flex items-center justify-center gap-1 sm:gap-1.5 px-2.5 sm:px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] sm:text-sm font-bold shadow-xs transition-all active:scale-95 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 shrink-0" fill="none" viewBox="0 0 24 24"
                         stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>وضعیت جدید</span>
                </button>

                <a href="{{ route('user.clients.index') }}"
                   class="inline-flex items-center justify-center gap-1 sm:gap-1.5 px-2.5 sm:px-3.5 py-2 rounded-xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-[11px] sm:text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors whitespace-nowrap shrink-0">
                    <svg class="w-3.5 h-3.5 sm:w-4 sm:h-4 rtl:rotate-180 text-gray-400 shrink-0" fill="none"
                         viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>بازگشت</span>
                </a>
            </div>
        </div>
    </header>

    @if (session('success'))
        <x-ui.alert type="success">{{ session('success') }}</x-ui.alert>
    @endif
    @if (session('error'))
        <x-ui.alert type="error">{{ session('error') }}</x-ui.alert>
    @endif

    <div class="grid grid-cols-12 gap-6 items-start">
        <div class="col-span-12 lg:col-span-6">
            <div
                class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs overflow-hidden">
                <div
                    class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/60 dark:bg-gray-900/50 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span
                            class="flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                      d="M4 6h16M4 10h16M4 14h16M4 18h16"/>
                            </svg>
                        </span>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">لیست وضعیت‌ها</h2>
                    </div>
                    <x-ui.badge color="indigo" size="sm">{{ $statuses->count() }} مورد</x-ui.badge>
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-800">
                    @forelse($statuses as $status)
                        <div
                            class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-gray-50/70 dark:hover:bg-gray-800/40 transition-colors {{ $editingId === $status->id ? 'bg-indigo-50/40 dark:bg-indigo-950/20' : '' }}">
                            <div class="flex items-center gap-3 min-w-0">
                                <span
                                    class="inline-flex h-5 w-5 rounded-full border border-black/10 dark:border-white/10 shadow-2xs shrink-0"
                                    style="background-color: {{ $status->color ?? '#e5e7eb' }}"></span>

                                <div class="flex flex-col min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="text-sm font-bold text-gray-900 dark:text-gray-100">{{ $status->label }}</span>
                                        <span
                                            class="px-1.5 py-0.5 rounded-md text-[10px] font-mono bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300">{{ $status->key }}</span>
                                        @if($status->is_system)
                                            <x-ui.badge color="sky" size="xs">سیستمی</x-ui.badge>
                                        @endif
                                    </div>
                                    <div
                                        class="flex flex-wrap items-center gap-3 mt-1 text-[11px] text-gray-500 dark:text-gray-400">
                                        <span class="inline-flex items-center gap-1 font-medium">
                                            <span
                                                class="w-1.5 h-1.5 rounded-full {{ $status->is_active ? 'bg-emerald-500' : 'bg-gray-400' }}"></span>
                                            {{ $status->is_active ? 'فعال' : 'غیرفعال' }}
                                        </span>

                                        <span class="inline-flex items-center gap-1">
                                            <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24"
                                                 stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                      d="M5 13l4 4L19 7"/>
                                            </svg>
                                            {{ $status->show_in_quick ? 'نمایش در ایجاد سریع' : 'عدم نمایش در ایجاد سریع' }}
                                        </span>

                                        @if(!empty($status->allowed_from))
                                            <span class="inline-flex items-center gap-1">
                                                <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M13 7h8m0 0v8m0-8l-8 8M11 17H3m0 0V9m0 8l8-8"/>
                                                </svg>
                                                از: {{ implode('، ', $status->allowed_from ?? []) }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 shrink-0">
                                <button type="button" wire:click="edit({{ $status->id }})"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full text-indigo-600 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/60 dark:text-indigo-300 dark:hover:bg-indigo-900/50 transition-colors cursor-pointer"
                                        title="ویرایش">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>

                                @if(!$status->is_system)
                                    <x-ui.delete-button size="sm" @confirmed="$wire.delete({{ $status->id }})"/>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-6">
                            <x-ui.empty-state title="هنوز وضعیتی ثبت نشده است"
                                              description="برای شروع روی دکمه وضعیت جدید کلیک کنید."/>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="col-span-12 lg:col-span-6">
            <div
                class="bg-white dark:bg-gray-900 rounded-2xl border border-gray-200/80 dark:border-gray-800 shadow-xs p-5 sm:p-6 space-y-5">
                <div class="flex items-center justify-between pb-3.5 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2.5">
                        <span
                            class="flex items-center justify-center w-7 h-7 rounded-lg bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                @if($editingId)
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                @else
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                @endif
                            </svg>
                        </span>
                        <h2 class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ $editingId ? 'ویرایش وضعیت' : 'ایجاد وضعیت جدید' }}
                        </h2>
                    </div>
                    @if($editingId)
                        <x-ui.badge color="gray" size="xs"><span class="font-mono">#{{ $editingId }}</span></x-ui.badge>
                    @endif
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
                    <div>
                        <label class="{{ $labelClass }}">کلید سیستمی (key)</label>
                        <div class="relative flex items-center">
                            <input type="text" class="{{ $inputClass }} dir-ltr text-left font-mono"
                                   wire:model.defer="key" @if($is_system) disabled @endif
                                   placeholder="new, active, canceled">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                            </span>
                        </div>
                        @error('key')
                        <div class="mt-1 text-xs text-rose-600">{{ $message }}</div> @enderror
                        @if($is_system)
                            <p class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">کلید وضعیت سیستمی قابل ویرایش
                                نیست.</p>
                        @endif
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">عنوان نمایشی</label>
                        <div class="relative flex items-center">
                            <input type="text" class="{{ $inputClass }}" wire:model.defer="label"
                                   placeholder="مثلاً: جدید، فعال، لغو شده">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/></svg>
                            </span>
                        </div>
                        @error('label')
                        <div class="mt-1 text-xs text-rose-600">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <x-ui.color-picker label="رنگ (Badge)" wire:model.defer="color" :value="$color ?: '#4f46e5'"/>
                        @error('color')
                        <div class="mt-1 text-xs text-rose-600">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <label class="{{ $labelClass }}">ترتیب نمایش</label>
                        <div class="relative flex items-center">
                            <input type="number" class="{{ $inputClass }} dir-ltr text-left"
                                   wire:model.defer="sort_order" placeholder="10">
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400">
                                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round"
                                                              d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/></svg>
                            </span>
                        </div>
                        @error('sort_order')
                        <div class="mt-1 text-xs text-rose-600">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div
                        class="p-3.5 rounded-xl border border-gray-200/70 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40 flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 dark:text-gray-200">فعال</span>
                        <x-ui.toggle wire:model.defer="is_active"/>
                    </div>

                    <div
                        class="p-3.5 rounded-xl border border-gray-200/70 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40 flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-700 dark:text-gray-200">نمایش در ایجاد سریع</span>
                        <x-ui.toggle wire:model.defer="show_in_quick"/>
                    </div>
                </div>

                @if($is_system)
                    <x-ui.alert type="info">این وضعیت سیستمی است و امکان حذف آن وجود ندارد.</x-ui.alert>
                @endif

                <div class="space-y-2 pt-2">
                    <label class="{{ $labelClass }}">وابستگی وضعیت‌ها</label>
                    <p class="text-[11px] text-gray-500 dark:text-gray-400">
                        اگر انتخاب کنید، فقط وقتی می‌توان این وضعیت را انتخاب کرد که وضعیت فعلی پرونده یکی از گزینه‌های
                        زیر باشد.
                    </p>

                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2.5 pt-1">
                        @foreach($statuses as $st)
                            <div
                                class="flex sm:inline-flex items-center justify-between gap-2 sm:gap-3 px-3 py-2 rounded-xl border border-gray-200/80 dark:border-gray-800 bg-gray-50/70 dark:bg-gray-800/40 min-w-0">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-2.5 h-2.5 rounded-full shrink-0"
                                          style="background-color: {{ $st->color ?? '#9ca3af' }}"></span>
                                    <span
                                        class="text-xs font-bold text-gray-700 dark:text-gray-200 truncate">{{ $st->label }}</span>
                                </div>
                                <x-ui.toggle size="sm" wire:model.defer="allowed_from" value="{{ $st->key }}"/>
                            </div>
                        @endforeach
                    </div>
                    @error('allowed_from')
                    <div class="mt-1 text-xs text-rose-600">{{ $message }}</div> @enderror
                </div>
            </div>

            {{-- Sticky Submit Section --}}
            <x-ui.submit-bar
                class="mt-4"
                cancel-wire-click="createNew"
                cancel-label="انصراف / ایجاد جدید"
                wire-click="save"
                wire-target="save"
                submit-label="ذخیره وضعیت"
            />
        </div>
    </div>
</div>
