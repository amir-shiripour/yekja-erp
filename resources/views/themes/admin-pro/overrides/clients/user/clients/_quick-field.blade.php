{{-- Admin Pro Override: clients::user.clients._quick-field --}}
@php
    $fid = $fid ?? ($field['id'] ?? 'field');
    $type = $field['type'] ?? 'text';
    $model = "quick.{$fid}";
    $placeholder = $field['placeholder'] ?? '';
    if ($placeholder === '...') {
        $placeholder = '';
    }

    $opts = [];
    if (!empty($field['options_json'])) {
        $parsed = json_decode($field['options_json'], true);
        if (is_array($parsed)) {
            $opts = $parsed;
        }
    }

    $baseInputClass = "w-full h-11 rounded-xl border border-gray-200 bg-gray-50/70 px-4 text-xs sm:text-sm text-gray-900 placeholder-gray-400
    focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all duration-200
    dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-100 dark:focus:bg-gray-900";
    $textareaClass = "w-full rounded-xl border border-gray-200 bg-gray-50/70 px-4 py-2.5 text-xs sm:text-sm text-gray-900 placeholder-gray-400
    focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20 transition-all duration-200
    dark:border-gray-700 dark:bg-gray-900/60 dark:text-gray-100 dark:focus:bg-gray-900";
@endphp
@includeIf('partials.jalali-date-picker')

@if($type === 'password')
    <div class="space-y-2">
        <div class="flex items-start gap-2">
            <div class="flex-1 min-w-0">
                <x-ui.password-input
                    label=""
                    :id="'quick-pwd-' . $fid"
                    :name="$fid"
                    wire:model.defer="password"
                    :value="$password ?? ''"
                    :showStrength="true"
                    placeholder="{{ $placeholder ?: 'رمز عبور امن وارد کنید...' }}"
                    autocomplete="new-password"
                />
            </div>

            <button type="button"
                    wire:click="generatePassword"
                    @click="$dispatch('toast', { type: 'success', title: 'تولید رمز عبور', message: 'رمز عبور امن با موفقیت تولید شد' })"
                    title="ساخت خودکار رمز عبور امن"
                    aria-label="ساخت خودکار رمز عبور"
                    class="group inline-flex items-center justify-center w-11 h-11 rounded-xl border border-indigo-200 text-indigo-600 bg-indigo-50 hover:bg-indigo-100 hover:border-indigo-300 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300 dark:hover:bg-indigo-900/60 transition-all active:scale-95 shrink-0 cursor-pointer">
                <svg class="w-5 h-5 group-hover:rotate-90 transition-transform duration-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
                </svg>
            </button>
        </div>

        <p class="text-[11px] text-gray-500 dark:text-gray-400">
            حداقل ۸ کاراکتر و شامل حروف و اعداد باشد. در صورت کلیک روی ساخت خودکار، رمز امن تولید و پر می‌شود.
        </p>

        @error('password')
        <div class="text-xs text-rose-600 dark:text-rose-400 mt-1 flex items-center gap-1.5 font-medium">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>{{ $message }}</span>
        </div>
        @enderror
    </div>

@elseif($fid === 'phone' && in_array($type, ['text', 'tel', 'number'], true))
    <div x-data
         @input="setTimeout(() => { const h = $el.querySelector('input[type=hidden]'); if (h) $wire.set('{{ $model }}', h.value, false); }, 20)">
        <x-ui.phone-input
            label=""
            :value="$quick[$fid] ?? ''"
            placeholder="{{ $placeholder ?: '912 345 6789' }}"
        />
    </div>

@elseif($fid === 'national_code' && in_array($type, ['text', 'number'], true))
    <x-ui.national-id-input
        label=""
        wire:model.defer="{{ $model }}"
        :value="$quick[$fid] ?? ''"
        placeholder="{{ $placeholder ?: 'کد ملی ۱۰ رقمی' }}"
    />

@elseif(in_array($type, ['text', 'email', 'number'], true))
    <div class="relative flex items-center">
        <input type="{{ $type === 'text' ? 'text' : $type }}"
               wire:model.defer="{{ $model }}"
               placeholder="{{ $placeholder }}"
               class="{{ $baseInputClass }} pl-10 @if($type === 'email' || $type === 'number' || $fid === 'case_number') dir-ltr text-left @endif"/>
        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 dark:text-gray-500">
            @if($type === 'email' || $fid === 'email')
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                </svg>
            @elseif(in_array($fid, ['full_name', 'name', 'first_name', 'last_name', 'username'], true))
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
            @elseif($fid === 'case_number' || $type === 'number')
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                </svg>
            @else
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                </svg>
            @endif
        </span>
    </div>

@elseif($type === 'date')
    <div class="relative flex items-center">
        <input type="text"
               wire:model.defer="{{ $model }}"
               placeholder="{{ $placeholder ?: 'انتخاب تاریخ...' }}"
               class="{{ $baseInputClass }} pl-10"
               data-jdp-only-date/>
        <span class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 dark:text-gray-500">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </span>
    </div>

@elseif($type === 'textarea')
    <textarea rows="3"
              wire:model.defer="{{ $model }}"
              placeholder="{{ $placeholder }}"
              class="{{ $textareaClass }} resize-y min-h-[84px]"></textarea>

@elseif($type === 'checkbox')
    @if(!empty($opts))
        <div class="flex flex-wrap gap-3.5 pt-1">
            @foreach($opts as $ov => $ol)
                @php
                    $val = is_string($ov) ? $ov : $ol;
                    $lab = is_string($ol) ? $ol : $ov;
                @endphp
                <label class="inline-flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox"
                           value="{{ $val }}"
                           wire:model.defer="{{ $model }}"
                           class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 transition-colors cursor-pointer"/>
                    <span class="text-xs sm:text-sm text-gray-700 group-hover:text-indigo-600 dark:text-gray-300 transition-colors">
                        {{ $lab }}
                    </span>
                </label>
            @endforeach
        </div>
    @else
        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50">
            <label for="qc-chk-{{ $fid }}" class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 cursor-pointer select-none">
                {{ $placeholder ?: 'فعال / تأیید' }}
            </label>
            <x-ui.toggle wire:model.defer="{{ $model }}" id="qc-chk-{{ $fid }}"/>
        </div>
    @endif

@elseif($type === 'radio')
    <div class="flex flex-wrap gap-3.5 pt-1">
        @foreach($opts as $ov => $ol)
            @php
                $val = is_string($ov) ? $ov : $ol;
                $lab = is_string($ol) ? $ol : $ov;
            @endphp
            <label class="inline-flex items-center gap-2 cursor-pointer group">
                <div class="relative flex items-center">
                    <input type="radio" class="peer sr-only" value="{{ $val }}" wire:model.defer="{{ $model }}">
                    <div class="w-5 h-5 border-2 border-gray-300 rounded-full peer-checked:border-indigo-600 peer-checked:bg-indigo-600 transition-all dark:border-gray-600"></div>
                    <div class="absolute inset-0 m-auto w-2 h-2 rounded-full bg-white opacity-0 peer-checked:opacity-100 transition-opacity"></div>
                </div>
                <span class="text-xs sm:text-sm text-gray-700 group-hover:text-indigo-600 dark:text-gray-300 transition-colors">
                    {{ $lab }}
                </span>
            </label>
        @endforeach
    </div>

@elseif($type === 'select')
    @php
        $useClientsList = !empty($field['use_clients_list']);
        $isMultiple = !empty($field['multiple']);

        $currentValue = $quick[$fid] ?? null;
        if (is_string($currentValue)) {
            $decoded = json_decode($currentValue, true);
            if (is_array($decoded)) {
                $currentValue = $decoded;
            }
        }
        if (!is_array($currentValue)) {
            $currentValue = $currentValue ? [$currentValue] : [];
        }
        $currentValue = array_map('strval', $currentValue);

        $selectOptions = [];
        if (!$useClientsList) {
            foreach ($opts as $ov => $ol) {
                $value = is_string($ov) ? $ov : $ol;
                $label = is_string($ol) ? $ol : $ov;
                $selectOptions[] = ['value' => (string) $value, 'label' => $label];
            }
        }
    @endphp

    @if($useClientsList)
        @php $searchUrl = route('user.clients.search'); @endphp
        <div x-data="{
            options: @js($selectOptions),
            selectedValues: @js($currentValue),
            search: '',
            open: false,
            loading: false,
            placeholder: @js($placeholder ?: 'جستجو و انتخاب مشتری...'),
            searchUrl: @js($searchUrl),
            isMultiple: @js($isMultiple),
            init() {
                this.loadSelectedClients();
                this.$watch('selectedValues', (values) => {
                    const arr = Array.isArray(values) ? values : [];
                    if (this.isMultiple) {
                        $wire.set('{{ $model }}', arr, false);
                    } else {
                        $wire.set('{{ $model }}', arr[0] || null, false);
                    }
                }, { deep: true });
            },
            async searchClients() {
                if (this.search.length < 2) {
                    this.options = [];
                    return;
                }
                this.loading = true;
                try {
                    const response = await fetch(`${this.searchUrl}?q=${encodeURIComponent(this.search)}&limit=20`);
                    const data = await response.json();
                    this.options = data.results || [];
                } catch (error) {
                    console.error('Error searching clients:', error);
                    this.options = [];
                } finally {
                    this.loading = false;
                }
            },
            async loadSelectedClients() {
                if (this.selectedValues.length === 0) return;
                this.loading = true;
                try {
                    const ids = this.selectedValues.join(',');
                    const response = await fetch(`${this.searchUrl}?ids=${ids}`);
                    const data = await response.json();
                    if (data.results) {
                        this.options = [...this.options, ...data.results];
                    }
                } catch (error) {
                    console.error('Error loading selected clients:', error);
                } finally {
                    this.loading = false;
                }
            },
            toggle(value) {
                value = String(value);
                if (this.isMultiple) {
                    if (this.selectedValues.includes(value)) {
                        this.selectedValues = this.selectedValues.filter(v => v !== value);
                    } else {
                        this.selectedValues.push(value);
                    }
                } else {
                    if (this.selectedValues.includes(value)) {
                        this.selectedValues = [];
                    } else {
                        this.selectedValues = [value];
                    }
                    this.open = false;
                    this.search = '';
                }
            },
            remove(value) {
                this.selectedValues = this.selectedValues.filter(v => v !== String(value));
            },
            get filteredOptions() {
                return this.options;
            }
        }" wire:ignore>
            <div class="relative" :class="open ? 'z-50' : ''" @click.outside="open = false">
                <div class="flex items-center gap-1.5 min-h-[42px] w-full rounded-xl border px-3 py-1.5 transition-all duration-200 cursor-text"
                     :class="[
                        open ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800' : 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400',
                        isMultiple ? 'flex-wrap' : ''
                     ]"
                     @click="if (!open) { open = true; if (!isMultiple && selectedValues.length > 0) { search = ''; } $nextTick(() => $refs.searchInput?.focus()); }">
                    <template x-if="selectedValues.length === 0 && !search && !open">
                        <span class="text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500 pointer-events-none select-none truncate" x-text="placeholder"></span>
                    </template>

                    <template x-for="value in (isMultiple ? selectedValues : [])" :key="value">
                        <div class="inline-flex items-center gap-1 pl-2 pr-1 py-0.5 text-xs font-bold rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">
                            <span x-text="options.find(o => o.value == value)?.label ?? value"></span>
                            <button type="button" class="p-0.5 rounded-md hover:bg-indigo-200/60 dark:hover:bg-white/20 text-indigo-600 dark:text-indigo-300 cursor-pointer" @click.stop="remove(value)">
                                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </div>
                    </template>

                    <template x-if="!isMultiple && selectedValues.length > 0 && !open">
                        <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white truncate flex-1"
                              x-text="options.find(o => o.value == selectedValues[0])?.label ?? selectedValues[0]"></span>
                    </template>

                    <input x-show="isMultiple || selectedValues.length === 0 || open" x-ref="searchInput" type="text"
                           x-model="search" @input.debounce.300ms="searchClients()"
                           class="flex-1 min-w-[60px] border-0 bg-transparent p-0 text-xs sm:text-sm text-gray-900 focus:ring-0 focus:outline-none dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 leading-relaxed"
                           @keydown.backspace="if(search === '' && selectedValues.length > 0 && isMultiple) remove(selectedValues[selectedValues.length - 1])"
                           placeholder="جستجو بر اساس نام، کد ملی، تلفن...">

                    <div class="mr-auto pl-1 text-gray-400 pointer-events-none shrink-0">
                        <svg x-show="!loading" class="w-4 h-4 transition-transform duration-200" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                        <svg x-show="loading" class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </div>
                </div>

                <div x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                     class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                    <ul class="max-h-48 sm:max-h-60 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                        <template x-for="option in filteredOptions" :key="option.value">
                            <li>
                                <button type="button"
                                        @click="toggle(option.value); $refs.searchInput?.focus()"
                                        class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                        :class="selectedValues.includes(option.value) ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'">
                                    <span class="truncate" x-text="option.label"></span>
                                    <span x-show="selectedValues.includes(option.value)" class="text-indigo-600 dark:text-indigo-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                </button>
                            </li>
                        </template>
                        <li x-show="filteredOptions.length === 0 && !loading" class="px-4 py-4 text-center text-xs text-gray-400">
                            <span x-show="search.length < 2">حداقل ۲ کاراکتر برای جستجو وارد کنید.</span>
                            <span x-show="search.length >= 2">موردی یافت نشد.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    @elseif($isMultiple)
        @if(empty($field['creatable']))
            <div wire:ignore
                 @change="$wire.set('{{ $model }}', Array.isArray($event.detail) ? $event.detail : ($event.detail ? [$event.detail] : []), false)">
                <x-ui.select
                    :options="$selectOptions"
                    :value="$currentValue"
                    :multiple="true"
                    :searchable="true"
                    :clearable="true"
                    :placeholder="$placeholder ?: 'انتخاب کنید...'"
                />
            </div>
        @else
            <div x-data="{
                options: @js($selectOptions),
                selectedValues: @js($currentValue),
                search: '',
                open: false,
                placeholder: @js($placeholder ?: 'انتخاب یا افزودن...'),
                init() {
                    if (Array.isArray(this.selectedValues)) {
                        this.selectedValues.forEach(val => {
                            if (val && !this.options.some(o => o.value == val)) {
                                this.options.push({ value: String(val), label: String(val) });
                            }
                        });
                    }
                    this.$watch('selectedValues', (values) => {
                        $wire.set('{{ $model }}', Array.isArray(values) ? values : [], false);
                    }, { deep: true });
                },
                toggle(value) {
                    value = String(value);
                    if (this.selectedValues.includes(value)) {
                        this.selectedValues = this.selectedValues.filter(v => v !== value);
                    } else {
                        this.selectedValues.push(value);
                    }
                },
                remove(value) {
                    this.selectedValues = this.selectedValues.filter(v => v !== String(value));
                },
                addNewOption() {
                    const val = this.search.trim();
                    if (val) {
                        if (!this.options.some(o => o.value.toLowerCase() === val.toLowerCase())) {
                            this.options.push({ value: val, label: val });
                        }
                        if (!this.selectedValues.includes(val)) {
                            this.selectedValues.push(val);
                        }
                        this.search = '';
                    }
                },
                get filteredOptions() {
                    if (!this.search) return this.options;
                    return this.options.filter(o => o.label.toLowerCase().includes(this.search.toLowerCase()));
                }
            }" wire:ignore>
                <div class="relative" :class="open ? 'z-50' : ''" @click.outside="open = false">
                    <div class="flex flex-wrap items-center gap-1.5 min-h-[42px] w-full rounded-xl border px-3 py-1.5 transition-all duration-200 cursor-text"
                         :class="open ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800' : 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400'"
                         @click="if (!open) { open = true; $nextTick(() => $refs.searchInput?.focus()); }">
                        <template x-if="selectedValues.length === 0 && !search && !open">
                            <span class="text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500 pointer-events-none select-none truncate" x-text="placeholder"></span>
                        </template>
                        <template x-for="value in selectedValues" :key="value">
                            <div class="inline-flex items-center gap-1 pl-2 pr-1 py-0.5 text-xs font-bold rounded-lg bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300">
                                <span x-text="options.find(o => o.value == value)?.label ?? value"></span>
                                <button type="button" class="p-0.5 rounded-md hover:bg-indigo-200/60 dark:hover:bg-white/20 text-indigo-600 dark:text-indigo-300 cursor-pointer" @click.stop="remove(value)">
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </div>
                        </template>
                        <input x-ref="searchInput" type="text" x-model="search"
                               class="flex-1 min-w-[60px] border-0 bg-transparent p-0 text-xs sm:text-sm text-gray-900 focus:ring-0 focus:outline-none dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 leading-relaxed"
                               @keydown.backspace="if(search === '' && selectedValues.length > 0) remove(selectedValues[selectedValues.length - 1])"
                               placeholder="جستجو یا تایپ گزینه جدید...">
                    </div>
                    <div x-show="open" x-cloak class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                        <ul class="max-h-48 sm:max-h-60 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                            <template x-for="option in filteredOptions" :key="option.value">
                                <li>
                                    <button type="button" @click="toggle(option.value); $refs.searchInput?.focus()"
                                            class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                            :class="selectedValues.includes(option.value) ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'">
                                        <span class="truncate" x-text="option.label"></span>
                                        <span x-show="selectedValues.includes(option.value)" class="text-indigo-600 dark:text-indigo-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                    </button>
                                </li>
                            </template>
                            <template x-if="search.trim() && !options.some(o => o.label.toLowerCase() === search.trim().toLowerCase())">
                                <li>
                                    <button type="button" @click="addNewOption(); $refs.searchInput?.focus()"
                                            class="w-full text-right px-3 py-2 text-indigo-600 dark:text-indigo-400 bg-indigo-50/60 dark:bg-indigo-950/30 hover:bg-indigo-100/70 dark:hover:bg-indigo-900/40 flex items-center gap-1.5 font-bold cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>افزودن گزینه جدید: <span x-text="search.trim()"></span></span>
                                    </button>
                                </li>
                            </template>
                            <li x-show="filteredOptions.length === 0 && !search.trim()" class="px-4 py-4 text-center text-xs text-gray-400">موردی یافت نشد.</li>
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    @elseif(!empty($field['creatable']))
        <div x-data="{
            options: @js($selectOptions),
            selectedValues: @js($currentValue),
            search: '',
            open: false,
            placeholder: @js($placeholder ?: 'انتخاب کنید...'),
            init() {
                const initialVal = Array.isArray(this.selectedValues) ? this.selectedValues[0] : this.selectedValues;
                if (initialVal && !this.options.some(o => o.value == initialVal)) {
                    this.options.push({ value: String(initialVal), label: String(initialVal) });
                }
                this.$watch('selectedValues', (values) => {
                    const arr = Array.isArray(values) ? values : [];
                    $wire.set('{{ $model }}', arr[0] || null, false);
                }, { deep: true });
            },
            toggle(value) {
                value = String(value);
                this.selectedValues = this.selectedValues.includes(value) ? [] : [value];
                this.open = false;
                this.search = '';
            },
            remove() {
                this.selectedValues = [];
            },
            addNewOption() {
                const val = this.search.trim();
                if (val && !this.options.some(o => o.value.toLowerCase() === val.toLowerCase())) {
                    this.options.push({ value: val, label: val });
                    this.toggle(val);
                }
            },
            get filteredOptions() {
                if (!this.search) return this.options;
                return this.options.filter(o => o.label.toLowerCase().includes(this.search.toLowerCase()));
            }
        }" wire:ignore>
            <div class="relative" :class="open ? 'z-50' : ''" @click.outside="open = false">
                <div class="flex items-center gap-2 min-h-[42px] w-full rounded-xl border px-3 py-1.5 transition-all duration-200 cursor-text"
                     :class="open ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800' : 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400'"
                     @click="if (!open) { open = true; search = ''; $nextTick(() => $refs.searchInput?.focus()); }">
                    <template x-if="selectedValues.length === 0 && !search && !open">
                        <span class="text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500 pointer-events-none select-none truncate flex-1" x-text="placeholder"></span>
                    </template>
                    <template x-if="selectedValues.length > 0 && !open">
                        <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white truncate flex-1"
                              x-text="options.find(o => o.value == selectedValues[0])?.label ?? selectedValues[0]"></span>
                    </template>
                    <input x-show="selectedValues.length === 0 || open" x-ref="searchInput" type="text" x-model="search"
                           class="flex-1 min-w-[60px] border-0 bg-transparent p-0 text-xs sm:text-sm text-gray-900 focus:ring-0 focus:outline-none dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 leading-relaxed"
                           placeholder="جستجو یا تایپ گزینه جدید...">
                    <div class="flex items-center gap-1 shrink-0 text-gray-400">
                        <template x-if="selectedValues.length > 0 && !open">
                            <button type="button" title="پاک کردن"
                                    class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer"
                                    @click.stop="remove()">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </template>
                        <svg class="w-4 h-4 transition-transform duration-200 pointer-events-none" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>
                </div>
                <div x-show="open" x-cloak class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                    <ul class="max-h-48 sm:max-h-60 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                        <template x-for="option in filteredOptions" :key="option.value">
                            <li>
                                <button type="button" @click="toggle(option.value); $refs.searchInput?.focus()"
                                        class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                        :class="selectedValues.includes(option.value) ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'">
                                    <span class="truncate" x-text="option.label"></span>
                                    <span x-show="selectedValues.includes(option.value)" class="text-indigo-600 dark:text-indigo-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                        </svg>
                                    </span>
                                </button>
                            </li>
                        </template>
                        <template x-if="search.trim() && !options.some(o => o.label.toLowerCase() === search.trim().toLowerCase())">
                            <li>
                                <button type="button" @click="addNewOption(); $refs.searchInput?.focus()"
                                        class="w-full text-right px-3 py-2 text-indigo-600 dark:text-indigo-400 bg-indigo-50/60 dark:bg-indigo-950/30 hover:bg-indigo-100/70 dark:hover:bg-indigo-900/40 flex items-center gap-1.5 font-bold cursor-pointer">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                    </svg>
                                    <span>افزودن گزینه جدید: <span x-text="search.trim()"></span></span>
                                </button>
                            </li>
                        </template>
                        <li x-show="filteredOptions.length === 0 && !search.trim()" class="px-4 py-4 text-center text-xs text-gray-400">موردی یافت نشد.</li>
                    </ul>
                </div>
            </div>
        </div>
    @else
        <div wire:ignore @change="$wire.set('{{ $model }}', $event.detail || null, false)">
            <x-ui.select
                :options="$selectOptions"
                :value="$currentValue[0] ?? ''"
                :placeholder="$placeholder ?: 'انتخاب کنید...'"
                :searchable="!empty($field['searchable'])"
                :clearable="true"
            />
        </div>
    @endif

@elseif($type === 'select-user-by-role')
    @php
        $roleUsers = (isset($this) && method_exists($this, 'usersForRole'))
            ? $this->usersForRole($field['role'] ?? null)
            : collect();
        $userOptions = collect($roleUsers)->map(fn($u) => [
            'value' => (string) $u->id,
            'label' => $u->name,
        ])->values()->all();
    @endphp
    <div wire:ignore @change="$wire.set('{{ $model }}', $event.detail || null, false)">
        <x-ui.select
            :options="$userOptions"
            :value="(string) ($quick[$fid] ?? '')"
            :placeholder="$placeholder ?: 'انتخاب کاربر...'"
            :searchable="true"
            :clearable="true"
        />
    </div>

@elseif($type === 'status')
    @php
        $statusOptions = collect($availableStatuses ?? [])->map(function ($st) {
            $id = is_array($st) ? ($st['id'] ?? '') : $st->id;
            $label = is_array($st) ? ($st['label'] ?? ($st['key'] ?? '')) : ($st->label ?? $st->key);
            return [
                'value' => (string) $id,
                'label' => (string) $label,
            ];
        })->values()->all();
        $selectedStatus = (string) ($quick['status_id'] ?? ($status_id ?? ''));
    @endphp
    <div wire:ignore @change="$wire.set('quick.status_id', $event.detail || null, false)">
        <x-ui.select
            :options="$statusOptions"
            :value="$selectedStatus"
            :placeholder="$placeholder ?: 'انتخاب وضعیت...'"
            :searchable="true"
            :clearable="true"
        />
    </div>

@elseif($type === 'select-province-city')
    @php
        $jsonPath = base_path('Modules/Clients/resources/data/iran-provinces-cities.json');
        $provincesData = file_exists($jsonPath) ? (json_decode(file_get_contents($jsonPath), true) ?? []) : [];
        $provinces = array_keys($provincesData);

        $currentValue = $quick[$fid] ?? [];
        if (is_string($currentValue)) {
            $currentValue = json_decode($currentValue, true) ?? [];
        }
        if (!is_array($currentValue)) {
            $currentValue = [];
        }
        $selectedProvince = $currentValue['province'] ?? '';
        $selectedCity = $currentValue['city'] ?? '';
        $cities = ($selectedProvince && isset($provincesData[$selectedProvince])) ? $provincesData[$selectedProvince] : [];
    @endphp
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" wire:key="quick-field-{{ $fid }}-province-city" x-data="{
        province: @js($selectedProvince),
        city: @js($selectedCity),
        provinces: @js($provinces),
        cities: @js($cities),
        provincesData: @js($provincesData),
        searchProvince: '',
        searchCity: '',
        openProvince: false,
        openCity: false,
        init() {
            if (this.province && this.provincesData[this.province]) {
                this.cities = this.provincesData[this.province];
            }
        },
        updateCities() {
            if (this.province && this.provincesData[this.province]) {
                this.cities = this.provincesData[this.province];
            } else {
                this.cities = [];
            }
            this.city = '';
            this.searchCity = '';
            this.updateValue();
        },
        clearProvince() {
            this.province = '';
            this.city = '';
            this.cities = [];
            this.searchProvince = '';
            this.searchCity = '';
            this.openProvince = false;
            this.updateValue();
        },
        clearCity() {
            this.city = '';
            this.searchCity = '';
            this.openCity = false;
            this.updateValue();
        },
        updateValue() {
            const value = JSON.stringify({ province: this.province || '', city: this.city || '' });
            $wire.set('{{ $model }}', value, false);
        },
        get filteredProvinces() {
            if (this.searchProvince === '') return this.provinces;
            return this.provinces.filter(p => p.includes(this.searchProvince));
        },
        get filteredCities() {
            if (this.searchCity === '') return this.cities;
            return this.cities.filter(c => c.includes(this.searchCity));
        }
    }" wire:ignore>
        <div class="relative w-full" :class="openProvince ? 'z-50' : ''" @click.outside="openProvince = false">
            <div @click="openProvince = !openProvince; if (openProvince) $nextTick(() => $refs.provSearch?.focus())"
                 class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border flex items-center justify-between gap-2 cursor-pointer transition-all select-none"
                 :class="openProvince ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800' : 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400'">
                <span class="truncate text-xs sm:text-sm"
                      :class="province ? 'font-bold text-gray-900 dark:text-white' : 'font-medium text-gray-400 dark:text-gray-500'"
                      x-text="province ? province : 'انتخاب استان...'"></span>
                <div class="flex items-center gap-1 shrink-0 text-gray-400">
                    <button type="button" x-show="province" x-cloak @click.stop="clearProvince()" title="پاک کردن"
                            class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                    <svg class="h-4 w-4 transition-transform duration-200 pointer-events-none" :class="{ 'rotate-180': openProvince }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>
            <div x-show="openProvince" x-cloak class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                <div class="p-2 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30">
                    <div class="relative">
                        <input x-ref="provSearch" type="text" x-model="searchProvince" placeholder="جستجوی استان..." @click.stop
                               class="w-full rounded-xl border border-gray-200/80 bg-white dark:bg-gray-900 dark:border-gray-700 pr-8 pl-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden">
                        <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
                <ul class="max-h-48 sm:max-h-60 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                    <template x-for="prov in filteredProvinces" :key="prov">
                        <li>
                            <button type="button" @click="province = prov; updateCities(); openProvince = false; searchProvince = ''"
                                    class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                    :class="province === prov ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'">
                                <span class="truncate" x-text="prov"></span>
                                <span x-show="province === prov" class="text-indigo-600 dark:text-indigo-400 shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                            </button>
                        </li>
                    </template>
                    <li x-show="filteredProvinces.length === 0" class="px-4 py-4 text-xs text-gray-400 text-center">موردی یافت نشد.</li>
                </ul>
            </div>
        </div>

        <div class="relative w-full" :class="openCity ? 'z-50' : ''" @click.outside="openCity = false">
            <div @click="if(province && cities.length > 0) { openCity = !openCity; if (openCity) $nextTick(() => $refs.citySearch?.focus()); }"
                 class="w-full min-h-[42px] px-3.5 py-2 rounded-xl border flex items-center justify-between gap-2 transition-all select-none"
                 :class="[
                    (!province || cities.length === 0) ? 'opacity-50 cursor-not-allowed border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60' : 'cursor-pointer',
                    openCity ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800' : ((province && cities.length > 0) ? 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400' : '')
                 ]">
                <span class="truncate text-xs sm:text-sm"
                      :class="city ? 'font-bold text-gray-900 dark:text-white' : 'font-medium text-gray-400 dark:text-gray-500'"
                      x-text="city ? city : 'انتخاب شهر...'"></span>
                <div class="flex items-center gap-1 shrink-0 text-gray-400">
                    <button type="button" x-show="city" x-cloak @click.stop="clearCity()" title="پاک کردن"
                            class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                    <svg class="h-4 w-4 transition-transform duration-200 pointer-events-none" :class="{ 'rotate-180': openCity }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>
            <div x-show="openCity" x-cloak class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                <div class="p-2 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30">
                    <div class="relative">
                        <input x-ref="citySearch" type="text" x-model="searchCity" placeholder="جستجوی شهر..." @click.stop
                               class="w-full rounded-xl border border-gray-200/80 bg-white dark:bg-gray-900 dark:border-gray-700 pr-8 pl-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden">
                        <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
                <ul class="max-h-48 sm:max-h-60 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                    <template x-for="cItem in filteredCities" :key="cItem">
                        <li>
                            <button type="button" @click="city = cItem; updateValue(); openCity = false; searchCity = ''"
                                    class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                    :class="city === cItem ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'">
                                <span class="truncate" x-text="cItem"></span>
                                <span x-show="city === cItem" class="text-indigo-600 dark:text-indigo-400 shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                </span>
                            </button>
                        </li>
                    </template>
                    <li x-show="filteredCities.length === 0" class="px-4 py-4 text-xs text-gray-400 text-center">موردی یافت نشد.</li>
                </ul>
            </div>
        </div>
    </div>

@elseif($type === 'profile-photo' || $type === 'file')
    <div class="space-y-2.5">
        <label for="quick_file_{{ $fid }}"
               class="relative flex flex-col items-center justify-center w-full py-4 px-4 transition-all bg-gray-50/60 dark:bg-gray-900/40 border-2 border-gray-200 dark:border-gray-700 border-dashed rounded-xl cursor-pointer hover:border-indigo-500 hover:bg-indigo-50/50 dark:hover:bg-gray-800 group">
            <div class="flex items-center gap-2.5 text-center">
                <div class="p-2 bg-indigo-50 dark:bg-indigo-950/60 rounded-xl text-indigo-600 dark:text-indigo-400 group-hover:scale-105 transition-transform">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </div>
                <span class="font-bold text-xs text-indigo-600 dark:text-indigo-400">
                    {{ $type === 'profile-photo' ? 'انتخاب تصویر پروفایل' : 'انتخاب فایل برای آپلود' }}
                </span>
            </div>
        </label>
        <input id="quick_file_{{ $fid }}" type="file" wire:model="upload_files.{{ $fid }}" class="hidden"
               @if($type === 'profile-photo') accept="image/*" @endif />
        <div wire:loading wire:target="upload_files.{{ $fid }}" class="w-full space-y-1">
            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1.5 overflow-hidden">
                <div class="bg-indigo-600 h-1.5 rounded-full animate-pulse" style="width: 100%"></div>
            </div>
            <span class="text-[11px] text-gray-400 block">در حال بارگذاری فایل...</span>
        </div>
    </div>

@else
    <input type="text" class="{{ $baseInputClass }}" wire:model.defer="{{ $model }}" placeholder="{{ $placeholder }}">
@endif

@if($type !== 'password')
    @error("quick.".$fid)
    <div class="text-xs text-rose-600 dark:text-rose-400 mt-1.5 flex items-center gap-1.5 font-medium">
        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <span>{{ $message }}</span>
    </div>
    @enderror
@endif
