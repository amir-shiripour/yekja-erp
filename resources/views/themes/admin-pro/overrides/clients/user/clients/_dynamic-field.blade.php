@php

    use App\Models\User;
    use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
    use Modules\Booking\Entities\BookingService;
    use Modules\Booking\Entities\BookingSetting;
    use Modules\Booking\Entities\BookingWaitlist;
    use Modules\Clients\Entities\ClientForm;
    use Morilog\Jalali\Jalalian;$fid = $fid ?? ($field['id'] ?? null);

    $systemModelMap = [
    'full_name' => 'full_name',
    'phone' => 'phone',
    'email' => 'email',
    'national_code' => 'national_code',
    'case_number' => 'case_number',
    'notes' => 'notes',
    'password' => 'password',
    ];

    $model = $systemModelMap[$fid] ?? "meta.$fid";
    $type = $field['type'] ?? 'text';
    $placeholder = $field['placeholder'] ?? '';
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

@if ($type === 'textarea')
    <textarea rows="4" wire:model.defer="{{ $model }}" placeholder="{{ $placeholder }}"
              class="{{ $textareaClass }} resize-y min-h-[100px]"></textarea>

@elseif ($fid === 'phone' && in_array($type, ['text', 'tel', 'number'], true))
    <div x-data
         @input="setTimeout(() => { const h = $el.querySelector('input[type=hidden]'); if (h) $wire.set('{{ $model }}', h.value, false); }, 20)">
        <x-ui.phone-input
            label=""
            :value="$phone ?? ($meta[$fid] ?? '')"
            placeholder="{{ $placeholder ?: '912 345 6789' }}"
        />
    </div>

@elseif ($fid === 'national_code' && in_array($type, ['text', 'number'], true))
    <x-ui.national-id-input
        label=""
        wire:model.defer="{{ $model }}"
        :value="$national_code ?? ($meta[$fid] ?? '')"
        placeholder="{{ $placeholder ?: 'کد ملی ۱۰ رقمی' }}"
    />

@elseif (in_array($type, ['text','email','number'], true))
    <div class="relative flex items-center">
        <input type="{{ $type === 'text' ? 'text' : $type }}"
               wire:model.defer="{{ $model }}"
               placeholder="{{ $placeholder }}"
               class="{{ $baseInputClass }} pl-10 @if($type === 'email' || $type === 'number' || $fid === 'case_number') dir-ltr text-left @endif"/>
        <span
            class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 dark:text-gray-500">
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

@elseif (in_array($type, ['date'], true))
    <div class="relative flex items-center">
        <input type="text" wire:model.defer="{{ $model }}" placeholder="{{ $placeholder ?: 'انتخاب تاریخ...' }}"
               class="{{ $baseInputClass }} pl-10"
               data-jdp-only-date/>
        <span
            class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 dark:text-gray-500">
            <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
            </svg>
        </span>
    </div>
@elseif ($type === 'password')
    <div class="flex items-start gap-2">
        <div class="flex-1 min-w-0">
            <x-ui.password-input
                label=""
                :id="'pwd-' . $fid"
                :name="$fid"
                wire:model.defer="{{ $model }}"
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
            <svg class="w-5 h-5 group-hover:rotate-90 transition-transform duration-300" fill="none" viewBox="0 0 24 24"
                 stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99"/>
            </svg>
        </button>
    </div>

    {{-- checkbox --}}
@elseif ($type === 'checkbox')
    @if(!empty($opts))
        <div class="flex flex-wrap gap-4 pt-1">
            @foreach($opts as $ov => $ol)
                @php
                    $val = is_string($ov) ? $ov : $ol;
                    $lab = is_string($ol) ? $ol : $ov;
                @endphp
                <label class="inline-flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" value="{{ $val }}" wire:model.defer="{{ $model }}"
                           class="w-4 h-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 transition-colors cursor-pointer"/>
                    <span
                        class="text-sm text-gray-700 group-hover:text-indigo-600 dark:text-gray-300 transition-colors">
                        {{ $lab }}
                    </span>
                </label>
            @endforeach
        </div>
    @else
        <div
            class="flex items-center justify-between gap-3 p-3 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/40">
            <label for="chk-{{ $fid }}"
                   class="text-xs sm:text-sm text-gray-700 dark:text-gray-300 cursor-pointer select-none">
                {{ $placeholder ?: 'فعال / تأیید' }}
            </label>
            <x-ui.toggle wire:model.defer="{{ $model }}" id="chk-{{ $fid }}"/>
        </div>
    @endif

@elseif ($type === 'radio')
    <div class="flex flex-wrap gap-4 pt-1">
        @foreach($opts as $ov => $ol)
            @php
                $val = is_string($ov) ? $ov : $ol;
                $lab = is_string($ol) ? $ol : $ov;
            @endphp
            <label class="inline-flex items-center gap-2 cursor-pointer group">
                <div class="relative flex items-center">
                    <input type="radio" class="peer sr-only" value="{{ $val }}" wire:model.defer="{{ $model }}">
                    <div
                        class="w-5 h-5 border-2 border-gray-300 rounded-full peer-checked:border-indigo-600 peer-checked:bg-indigo-600 transition-all dark:border-gray-600">
                    </div>
                    <div
                        class="absolute inset-0 m-auto w-2 h-2 rounded-full bg-white opacity-0 peer-checked:opacity-100 transition-opacity">
                    </div>
                </div>
                <span class="text-sm text-gray-700 group-hover:text-indigo-600 dark:text-gray-300 transition-colors">
            {{ $lab }}
        </span>
            </label>
        @endforeach
    </div>

@elseif ($type === 'select')
    @php
        $useClientsList = !empty($field['use_clients_list']);

        $currentValue = $meta[$fid] ?? null;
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
        @php
            $searchUrl = route('user.clients.search');
        @endphp
        <div x-data="{
            options: @js($selectOptions),
            selectedValues: @js($currentValue),
            search: '',
            open: false,
            loading: false,
            placeholder: @js($placeholder ?: 'جستجو و انتخاب مشتری...'),
            searchUrl: @js($searchUrl),
            isMultiple: @js(!empty($field['multiple'])),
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
                <div
                    class="flex items-center gap-1.5 min-h-[38px] sm:min-h-[42px] w-full rounded-xl border px-3 py-1.5 transition-all duration-200 cursor-text"
                    :class="[
                        open
                            ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800'
                            : 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400',
                        isMultiple ? 'flex-wrap' : ''
                    ]"
                    @click="if (!open) { open = true; if (!isMultiple && selectedValues.length > 0) { search = ''; } $nextTick(() => $refs.searchInput?.focus()); }">
                    <template x-if="selectedValues.length === 0 && !search && !open">
                        <span
                            class="text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500 pointer-events-none select-none truncate"
                            x-text="placeholder"></span>
                    </template>

                    <template x-for="value in (isMultiple ? selectedValues : [])" :key="value">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold rounded-lg bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-200 border border-indigo-200/60 dark:border-indigo-800/60">
                            <span x-text="options.find(o => o.value == value)?.label ?? value"></span>
                            <button type="button"
                                    class="p-0.5 rounded-full hover:bg-black/10 dark:hover:bg-white/20 transition-colors cursor-pointer"
                                    @click.stop="remove(value)">
                                <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </span>
                    </template>

                    <template x-if="!isMultiple && selectedValues.length > 0 && !open">
                        <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white truncate flex-1"
                              x-text="options.find(o => o.value == selectedValues[0])?.label ?? selectedValues[0]"></span>
                    </template>

                    <input x-show="isMultiple || selectedValues.length === 0 || open" x-ref="searchInput" type="text"
                           x-model="search" @input.debounce.300ms="searchClients()"
                           class="flex-1 min-w-[60px] border-0 bg-transparent p-0 text-xs sm:text-sm text-gray-900 focus:ring-0 focus:outline-none dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 leading-relaxed"
                           @keydown.backspace="if(search === '' && selectedValues.length > 0 && isMultiple) remove(selectedValues[selectedValues.length - 1])"
                           placeholder="جستجو بر اساس نام، کد ملی یا تلفن...">

                    <div class="flex items-center gap-1 shrink-0 text-gray-400">
                        <template x-if="!isMultiple && selectedValues.length > 0">
                            <button type="button"
                                    @click.stop="selectedValues = []"
                                    title="پاک کردن"
                                    class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                </svg>
                            </button>
                        </template>
                        <svg x-show="!loading" class="w-4 h-4 transition-transform duration-200 pointer-events-none"
                             :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                        <svg x-show="loading" x-cloak class="w-4 h-4 animate-spin text-indigo-500" fill="none"
                             viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                    </div>
                </div>

                <div x-show="open"
                     x-cloak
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
                                        :class="selectedValues.includes(String(option.value)) ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'">
                                    <span class="truncate" x-text="option.label"></span>
                                    <span x-show="selectedValues.includes(String(option.value))"
                                          class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                </button>
                            </li>
                        </template>
                        <li x-show="filteredOptions.length === 0 && !loading"
                            class="px-4 py-4 text-center text-xs text-gray-400">
                            <span x-show="search.length < 2">حداقل ۲ کاراکتر برای جستجو وارد کنید.</span>
                            <span x-show="search.length >= 2">موردی یافت نشد.</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    @elseif(!empty($field['multiple']))
        @php
            $selectOptions = [];
            foreach ($opts as $ov => $ol) {
                $value = is_string($ov) ? $ov : $ol;
                $label = is_string($ol) ? $ol : $ov;
                $selectOptions[] = ['value' => (string) $value, 'label' => $label];
            }
        @endphp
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
                placeholder: @js($placeholder ?: 'انتخاب کنید...'),
                creatable: true,
                init() {
                    const arr = Array.isArray(this.selectedValues) ? this.selectedValues : [];
                    arr.forEach(val => {
                        if (val && !this.options.some(o => o.value == val)) {
                            this.options.push({ value: String(val), label: String(val) });
                        }
                    });
                    this.$watch('selectedValues', (values) => {
                        const normalized = Array.isArray(values) ? values : [];
                        $wire.set('{{ $model }}', normalized, false);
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
                    if (val && !this.options.some(o => o.value.toLowerCase() === val.toLowerCase())) {
                        this.options.push({ value: val, label: val });
                        this.toggle(val);
                        this.search = '';
                    }
                },
                get filteredOptions() {
                    if (!this.search) return this.options;
                    return this.options.filter(o => o.label.toLowerCase().includes(this.search.toLowerCase()));
                }
            }" wire:ignore>
                <div class="relative" :class="open ? 'z-50' : ''" @click.outside="open = false">
                    <div
                        class="flex flex-wrap items-center gap-1.5 min-h-[38px] sm:min-h-[42px] w-full rounded-xl border px-3 py-1.5 transition-all duration-200 cursor-text"
                        :class="open
                            ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800'
                            : 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400'"
                        @click="open = true; $nextTick(() => $refs.searchInput?.focus())">
                        <template x-if="selectedValues.length === 0 && !search">
                            <span
                                class="text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500 pointer-events-none select-none"
                                x-text="placeholder"></span>
                        </template>

                        <template x-for="value in selectedValues" :key="value">
                            <span
                                class="inline-flex items-center gap-1 px-2 py-0.5 text-xs font-bold rounded-lg bg-indigo-100 text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-200 border border-indigo-200/60 dark:border-indigo-800/60">
                                <span x-text="options.find(o => o.value == value)?.label ?? value"></span>
                                <button type="button"
                                        class="p-0.5 rounded-full hover:bg-black/10 dark:hover:bg-white/20 transition-colors cursor-pointer"
                                        @click.stop="remove(value)">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </span>
                        </template>

                        <input x-ref="searchInput" type="text" x-model="search"
                               class="flex-1 min-w-[60px] border-0 bg-transparent p-0 text-xs sm:text-sm text-gray-900 focus:ring-0 focus:outline-none dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 leading-relaxed"
                               @keydown.backspace="if(search === '' && selectedValues.length > 0) remove(selectedValues[selectedValues.length - 1])">

                        <svg
                            class="w-4 h-4 text-gray-400 shrink-0 transition-transform duration-200 pointer-events-none"
                            :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </div>

                    <div x-show="open"
                         x-cloak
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
                                        <span x-show="selectedValues.includes(option.value)"
                                              class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                    </button>
                                </li>
                            </template>

                            <template
                                x-if="search.trim() && !options.some(o => o.label.toLowerCase() === search.trim().toLowerCase())">
                                <li>
                                    <button type="button"
                                            @click="addNewOption(); $refs.searchInput?.focus()"
                                            class="w-full text-right px-3 py-2 text-indigo-600 dark:text-indigo-400 bg-indigo-50/60 dark:bg-indigo-950/30 hover:bg-indigo-100/70 dark:hover:bg-indigo-900/40 flex items-center gap-1.5 font-bold cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>افزودن گزینه جدید: <span x-text="search.trim()"></span></span>
                                    </button>
                                </li>
                            </template>

                            <li x-show="filteredOptions.length === 0 && !search.trim()"
                                class="px-4 py-4 text-center text-xs text-gray-400">
                                موردی یافت نشد.
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    @elseif(!empty($field['searchable']) || !empty($field['creatable']))
        @php
            $selectOptions = [];
            foreach ($opts as $ov => $ol) {
                $value = is_string($ov) ? $ov : $ol;
                $label = is_string($ol) ? $ol : $ov;
                $selectOptions[] = ['value' => (string) $value, 'label' => $label];
            }
        @endphp
        @if(empty($field['creatable']))
            <div wire:ignore
                 @change="$wire.set('{{ $model }}', $event.detail || null, false)">
                <x-ui.select
                    :options="$selectOptions"
                    :value="$currentValue[0] ?? ''"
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
                    if (this.selectedValues.includes(value)) {
                        this.selectedValues = [];
                    } else {
                        this.selectedValues = [value];
                    }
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
                    <div
                        class="flex items-center gap-2 min-h-[38px] sm:min-h-[42px] w-full rounded-xl border px-3 py-1.5 transition-all duration-200 cursor-text"
                        :class="open
                            ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800'
                            : 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400'"
                        @click="if (!open) { open = true; search = ''; $nextTick(() => $refs.searchInput?.focus()); }">

                        <template x-if="selectedValues.length === 0 && !search && !open">
                            <span
                                class="text-xs sm:text-sm font-medium text-gray-400 dark:text-gray-500 pointer-events-none select-none truncate flex-1"
                                x-text="placeholder"></span>
                        </template>

                        <template x-if="selectedValues.length > 0 && !open">
                            <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white truncate flex-1"
                                  x-text="options.find(o => o.value == selectedValues[0])?.label ?? selectedValues[0]"></span>
                        </template>

                        <input x-show="selectedValues.length === 0 || open" x-ref="searchInput" type="text"
                               x-model="search"
                               class="flex-1 min-w-[60px] border-0 bg-transparent p-0 text-xs sm:text-sm text-gray-900 focus:ring-0 focus:outline-none dark:text-gray-100 placeholder-gray-400 dark:placeholder-gray-500 leading-relaxed"
                               placeholder="جستجو یا تایپ گزینه جدید...">

                        <div class="flex items-center gap-1 shrink-0 text-gray-400">
                            <template x-if="selectedValues.length > 0 && !open">
                                <button type="button"
                                        title="پاک کردن"
                                        class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer"
                                        @click.stop="remove()">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                         stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                                    </svg>
                                </button>
                            </template>
                            <svg class="w-4 h-4 transition-transform duration-200 pointer-events-none"
                                 :class="open ? 'rotate-180' : ''"
                                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </div>

                    <div x-show="open"
                         x-cloak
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
                                        <span x-show="selectedValues.includes(option.value)"
                                              class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                    </button>
                                </li>
                            </template>

                            <template
                                x-if="search.trim() && !options.some(o => o.label.toLowerCase() === search.trim().toLowerCase())">
                                <li>
                                    <button type="button"
                                            @click="addNewOption(); $refs.searchInput?.focus()"
                                            class="w-full text-right px-3 py-2 text-indigo-600 dark:text-indigo-400 bg-indigo-50/60 dark:bg-indigo-950/30 hover:bg-indigo-100/70 dark:hover:bg-indigo-900/40 flex items-center gap-1.5 font-bold cursor-pointer">
                                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                        </svg>
                                        <span>افزودن گزینه جدید: <span x-text="search.trim()"></span></span>
                                    </button>
                                </li>
                            </template>

                            <li x-show="filteredOptions.length === 0 && !search.trim()"
                                class="px-4 py-4 text-center text-xs text-gray-400">
                                موردی یافت نشد.
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        @endif
    @else
        <div wire:ignore
             @change="$wire.set('{{ $model }}', $event.detail || null, false)">
            <x-ui.select
                :options="$selectOptions"
                :value="$currentValue[0] ?? ''"
                :placeholder="$placeholder ?: 'انتخاب کنید...'"
                :searchable="false"
                :clearable="true"
            />
        </div>
    @endif

@elseif ($type === 'status')
    @php
        $statusList = collect($availableStatuses ?? []);

        if (!empty($field['status_keys'] ?? [])) {
        $statusList = $statusList->whereIn('key', (array) $field['status_keys']);
        }

        $currentStatusId = $status_id ?? optional($client ?? null)->status_id;
        $currentStatus = null;

        if ($currentStatusId) {
        $currentStatus = $statusList->firstWhere('id', $currentStatusId);

        if (!$currentStatus && isset($client) && $client && $client->relationLoaded('status') ? $client->status :
        $client->status ?? null) {
        $currentStatus = $client->status;
        }

        if (!$currentStatus) {
        $currentStatus = (object)[
        'id' => $currentStatusId,
        'label' => 'وضعیت فعلی (خارج از لیست مجاز)',
        ];
        }

        if ($statusList->where('id', $currentStatus->id)->isEmpty()) {
        $statusList->prepend($currentStatus);
        }
        }

        $statusList = $statusList->values();
    @endphp

    <div wire:ignore @change="$wire.set('status_id', $event.detail || null, false)">
        <x-ui.select
            :value="$currentStatusId"
            :options="$statusList->map(fn($st) => [
                'value' => (string) $st->id,
                'label' => $st->label . ((isset($currentStatus) && $currentStatus && $st->id === $currentStatus->id) ? ' (وضعیت فعلی)' : ''),
            ])->values()->all()"
            :placeholder="$placeholder ?: 'انتخاب وضعیت...'"
            :searchable="true"
            :clearable="true"
        />
    </div>

@elseif ($type === 'file')
    <div class="relative w-full space-y-3">
        <label for="file_{{ $fid }}"
               class="relative flex flex-col items-center justify-center w-full py-4 px-4 transition-all bg-white dark:bg-gray-800/50 border-2 border-gray-200 dark:border-gray-700 border-dashed rounded-xl cursor-pointer hover:border-indigo-500 hover:bg-indigo-50 dark:hover:bg-gray-800 group overflow-hidden">
            <div class="flex flex-col items-center space-y-1 text-center transition-all duration-300">
                <div
                    class="p-2 bg-indigo-50 dark:bg-indigo-900/40 rounded-full text-indigo-500 group-hover:scale-110 transition-transform">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                </div>
                <div>
                    <span
                        class="font-bold text-xs text-indigo-600 dark:text-indigo-400">برای آپلود فایل کلیک کنید</span>
                </div>
                <p class="text-[10px] text-gray-400 dark:text-gray-500">
                    {{ !empty($field['multiple']) ? 'امکان آپلود همزمان چند فایل' : 'یا فایل خود را اینجا رها کنید' }}
                </p>
            </div>
        </label>

        <input id="file_{{ $fid }}"
               type="file"
               wire:model="upload_files.{{ $fid }}"
               class="hidden"
               @if(!empty($field['multiple'])) multiple @endif
               @if(!empty($field['accept'])) accept="{{ $field['accept'] }}" @endif />

        <div wire:loading wire:target="upload_files.{{ $fid }}" class="w-full">
            <div class="w-full bg-gray-200 rounded-full h-1.5 dark:bg-gray-700 overflow-hidden">
                <div class="bg-indigo-600 h-1.5 rounded-full transition-all" style="width: 100%"></div>
            </div>
            <span class="text-[10px] text-gray-400 mt-1 block text-right">در حال بارگذاری فایل...</span>
        </div>

        @php
            $existing = $this->meta[$fid] ?? null;
            $allFiles = [];
            if ($existing) {
                if (is_array($existing)) {
                    $allFiles = $existing;
                } else {
                    $decoded = json_decode($existing, true);
                    if (is_array($decoded)) {
                        $allFiles = $decoded;
                    } else {
                        $allFiles = [$existing];
                    }
                }
            }
        @endphp

        @if(!empty($allFiles))
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                @foreach($allFiles as $fIndex => $f)
                    @php
                        $isImage = false;
                        $url = '#';
                        $name = '';
                        if ($f instanceof TemporaryUploadedFile) {
                            $name = $f->getClientOriginalName();
                            $isImage = str_starts_with($f->getMimeType(), 'image/');
                            try {
                                $url = $isImage ? $f->temporaryUrl() : '#';
                            } catch (\Throwable $e) {
                                $url = '#';
                            }
                        } else {
                            $name = basename($f);
                            $url = Storage::disk('public')->url($f);
                            $isImage = in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
                        }
                    @endphp
                    <div
                        class="flex items-center justify-between gap-3 p-2.5 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-gray-100 dark:border-gray-800 transition-all hover:bg-white dark:hover:bg-gray-900">
                        <div class="flex items-center gap-2.5 min-w-0">
                            @if($isImage && $url !== '#')
                                <a href="{{ $url }}" target="_blank" class="block shrink-0 relative group">
                                    <img src="{{ $url }}"
                                         class="w-10 h-10 object-cover rounded-lg border border-gray-200 dark:border-gray-700"/>
                                    <div
                                        class="absolute inset-0 bg-black/40 rounded-lg opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center">
                                        <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </div>
                                </a>
                            @else
                                <div class="p-2 bg-indigo-50 dark:bg-indigo-950/40 text-indigo-500 rounded-lg shrink-0">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                    </svg>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-gray-700 dark:text-gray-200 truncate dir-ltr text-left"
                                   title="{{ $name }}">{{ $name }}</p>
                                @if($f instanceof TemporaryUploadedFile)
                                    <span class="text-[9px] text-amber-500 font-medium">جدید (ذخیره نشده)</span>
                                @else
                                    <span class="text-[9px] text-emerald-500 font-medium">ذخیره شده</span>
                                @endif
                            </div>
                        </div>
                        <button type="button" wire:click="deleteDynamicFile('{{ $fid }}', {{ $fIndex }})"
                                class="p-1.5 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/30 dark:hover:bg-rose-950/50 text-rose-500 rounded-lg transition-all shrink-0">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                            </svg>
                        </button>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

@elseif ($type === 'profile-photo')
    @php
        $existing = $this->meta[$fid] ?? null;
        $fileUrl = null;
        $isTemporary = false;

        if ($existing) {
            if ($existing instanceof TemporaryUploadedFile) {
                $isTemporary = true;
                try {
                    $fileUrl = $existing->temporaryUrl();
                } catch (\Throwable $e) {
                    $fileUrl = null;
                }
            } elseif (is_string($existing)) {
                $fileUrl = Storage::disk('public')->url($existing);
            }
        }
    @endphp

    <div
        class="flex items-center gap-4 p-3.5 bg-white dark:bg-gray-800/60 rounded-2xl border border-gray-200 dark:border-gray-700/80 shadow-2xs">
        <div class="relative group shrink-0">
            <div
                class="w-16 h-16 rounded-full overflow-hidden border-2 border-dashed border-indigo-300 dark:border-indigo-600 bg-gray-50 dark:bg-gray-900 flex items-center justify-center relative shadow-inner">
                @if($fileUrl)
                    <img src="{{ $fileUrl }}" class="w-full h-full object-cover" alt="Profile Photo"/>
                @else
                    <svg class="w-8 h-8 text-gray-400 dark:text-gray-500" fill="none" viewBox="0 0 24 24"
                         stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                              d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                @endif
            </div>

            @if($existing)
                <button type="button" wire:click="deleteDynamicFile('{{ $fid }}', 0)"
                        class="absolute -top-1 -right-1 bg-rose-500 hover:bg-rose-600 text-white rounded-full p-1 shadow-md transition-transform hover:scale-110"
                        title="حذف تصویر">
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>

        <div class="flex-1 min-w-0 space-y-1.5">
            <label for="profile_photo_{{ $fid }}"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:hover:bg-indigo-900/60 dark:text-indigo-200 border border-indigo-200 dark:border-indigo-700/60 text-xs font-bold transition-all cursor-pointer shadow-2xs">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                <span>{{ $existing ? 'تغییر تصویر پروفایل' : 'انتخاب تصویر پروفایل' }}</span>
            </label>

            <input id="profile_photo_{{ $fid }}"
                   type="file"
                   wire:model="upload_files.{{ $fid }}"
                   class="hidden"
                   accept="image/*"/>

            <p class="text-[11px] text-gray-400 dark:text-gray-500">
                فرمت‌های مجاز: JPG, PNG, WEBP (حداکثر ۵ مگابایت)
            </p>

            <div wire:loading wire:target="upload_files.{{ $fid }}" class="w-full max-w-xs">
                <div class="w-full bg-gray-200 rounded-full h-1.5 dark:bg-gray-700 overflow-hidden">
                    <div class="bg-indigo-600 h-1.5 rounded-full animate-pulse" style="width: 100%"></div>
                </div>
                <span
                    class="text-[10px] text-gray-400 mt-0.5 block text-right">در حال بارگذاری و بهینه‌سازی تصویر...</span>
            </div>
        </div>
    </div>

@elseif ($type === 'select-user-by-role')
    <div wire:ignore @change="$wire.set('{{ $model }}', $event.detail, false)">
        <x-ui.select
            :value="$meta[$fid] ?? (!empty($field['multiple']) ? [] : '')"
            :options="$this->usersForRole($field['role'] ?? null)->map(fn($u) => ['value' => (string) $u->id, 'label' => $u->name])->values()->all()"
            :multiple="!empty($field['multiple'])"
            :placeholder="$placeholder ?: 'انتخاب کاربر...'"
            :searchable="true"
            :clearable="true"
        />
    </div>

@elseif ($type === 'select-province-city')
    @php
        $jsonPath = base_path('Modules/Clients/resources/data/iran-provinces-cities.json');
        $provincesData = [];
        if (file_exists($jsonPath)) {
            $provincesData = json_decode(file_get_contents($jsonPath), true) ?? [];
        }
        $provinces = array_keys($provincesData);

        $currentValue = $meta[$fid] ?? [];
        if (is_string($currentValue)) {
            $currentValue = json_decode($currentValue, true) ?? [];
        }
        if (!is_array($currentValue)) {
            $currentValue = [];
        }
        $selectedProvince = $currentValue['province'] ?? '';
        $selectedCity = $currentValue['city'] ?? '';

        $cities = [];
        if ($selectedProvince && isset($provincesData[$selectedProvince])) {
            $cities = $provincesData[$selectedProvince];
        }
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" wire:key="field-{{ $fid }}-province-city" x-data="{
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
                this.city = '';
                this.searchCity = '';
                this.updateValue();
            } else {
                this.cities = [];
                this.city = '';
                this.searchCity = '';
                this.updateValue();
            }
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
            const value = JSON.stringify({province: this.province || '', city: this.city || ''});
            $wire.set('meta.{{ $fid }}', value, false);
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
        {{-- انتخاب استان --}}
        <div class="relative w-full" :class="openProvince ? 'z-50' : ''" @click.outside="openProvince = false">
            <div @click="openProvince = !openProvince; if (openProvince) $nextTick(() => $refs.provSearch?.focus())"
                 class="w-full min-h-[38px] sm:min-h-[42px] px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border flex items-center justify-between gap-2 cursor-pointer transition-all select-none"
                 :class="openProvince
                    ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800'
                    : 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400'">
                <span class="truncate text-xs sm:text-sm"
                      :class="province ? 'font-bold text-gray-900 dark:text-white' : 'font-medium text-gray-400 dark:text-gray-500'"
                      x-text="province ? province : 'انتخاب استان...'"></span>
                <div class="flex items-center gap-1 shrink-0 text-gray-400">
                    <button type="button"
                            x-show="province"
                            x-cloak
                            @click.stop="clearProvince()"
                            title="پاک کردن"
                            class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                    <svg class="h-4 w-4 transition-transform duration-200 pointer-events-none"
                         :class="{'rotate-180': openProvince}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            <div x-show="openProvince"
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                 class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                <div class="p-2 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30">
                    <div class="relative">
                        <input x-ref="provSearch" type="text" x-model="searchProvince" placeholder="جستجوی استان..."
                               class="w-full rounded-xl border border-gray-200/80 bg-white dark:bg-gray-900 dark:border-gray-700 pr-8 pl-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden"
                               @click.stop>
                        <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
                <ul class="max-h-48 sm:max-h-60 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                    <template x-for="prov in filteredProvinces" :key="prov">
                        <li>
                            <button type="button"
                                    @click="province = prov; updateCities(); openProvince = false; searchProvince = ''"
                                    class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                    :class="province === prov ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'">
                                <span class="truncate" x-text="prov"></span>
                                <span x-show="province === prov"
                                      class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                            </button>
                        </li>
                    </template>
                    <li x-show="filteredProvinces.length === 0"
                        class="px-4 py-4 text-xs text-gray-400 text-center">
                        موردی یافت نشد.
                    </li>
                </ul>
            </div>
        </div>

        {{-- انتخاب شهر --}}
        <div class="relative w-full" :class="openCity ? 'z-50' : ''" @click.outside="openCity = false">
            <div
                @click="if(province && cities.length > 0) { openCity = !openCity; if (openCity) $nextTick(() => $refs.citySearch?.focus()); }"
                class="w-full min-h-[38px] sm:min-h-[42px] px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border flex items-center justify-between gap-2 transition-all select-none"
                :class="[
                    (!province || cities.length === 0) ? 'opacity-50 cursor-not-allowed border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60' : 'cursor-pointer',
                    openCity ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800' : ((province && cities.length > 0) ? 'border-gray-200/80 bg-gray-50/70 dark:bg-gray-900/50 dark:border-gray-700/60 hover:border-indigo-400' : '')
                 ]">
                <span class="truncate text-xs sm:text-sm"
                      :class="city ? 'font-bold text-gray-900 dark:text-white' : 'font-medium text-gray-400 dark:text-gray-500'"
                      x-text="city ? city : 'انتخاب شهر...'"></span>
                <div class="flex items-center gap-1 shrink-0 text-gray-400">
                    <button type="button"
                            x-show="city"
                            x-cloak
                            @click.stop="clearCity()"
                            title="پاک کردن"
                            class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                    <svg class="h-4 w-4 transition-transform duration-200 pointer-events-none"
                         :class="{'rotate-180': openCity}"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>
            </div>

            <div x-show="openCity"
                 x-cloak
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                 x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                 class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                <div class="p-2 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30">
                    <div class="relative">
                        <input x-ref="citySearch" type="text" x-model="searchCity" placeholder="جستجوی شهر..."
                               class="w-full rounded-xl border border-gray-200/80 bg-white dark:bg-gray-900 dark:border-gray-700 pr-8 pl-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden"
                               @click.stop>
                        <svg class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                  d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                    </div>
                </div>
                <ul class="max-h-48 sm:max-h-60 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                    <template x-for="(cityItem, index) in filteredCities" :key="index">
                        <li>
                            <button type="button"
                                    @click="city = cityItem; updateValue(); openCity = false; searchCity = ''"
                                    class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer"
                                    :class="city === cityItem ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'">
                                <span class="truncate" x-text="cityItem"></span>
                                <span x-show="city === cityItem"
                                      class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                            </button>
                        </li>
                    </template>
                    <li x-show="filteredCities.length === 0"
                        class="px-4 py-4 text-xs text-gray-400 text-center">
                        موردی یافت نشد.
                    </li>
                </ul>
            </div>
        </div>
    </div>

@elseif ($type === 'booking_waitlist')
    @php
        $isBookingActive = ClientForm::isBookingModuleActive();
        $queueEnabled = $isBookingActive
            && class_exists(BookingSetting::class)
            && BookingSetting::isQueueEnabled();

        $waitlistEntries = [];
        $otherQueuesCount = 0;
        if ($queueEnabled && !empty($client?->id)) {
            $waitlistEntries = BookingWaitlist::query()
                ->where('client_id', $client->id)
                ->whereIn('status', [BookingWaitlist::STATUS_WAITING, BookingWaitlist::STATUS_NOTIFIED, BookingWaitlist::STATUS_IN_PROGRESS])
                ->with(['service', 'provider'])
                ->orderBy('id', 'desc')
                ->get();
            $otherQueuesCount = count($waitlistEntries);
        }

        $servicesData = [];
        $providersData = [];
        if ($queueEnabled) {
            $servicesData = BookingService::query()
                ->where('status', BookingService::STATUS_ACTIVE)
                ->with(['providers' => function ($q) {
                    $q->wherePivot('is_active', true);
                }])
                ->orderBy('name')
                ->get()
                ->map(function ($s) {
                    return [
                        'id' => (int)$s->id,
                        'name' => (string)$s->name,
                        'provider_ids' => $s->providers->pluck('id')->map(fn($v) => (int)$v)->values()->toArray(),
                    ];
                })->values()->toArray();

            $providersData = User::query()
                ->whereIn('id', function ($q) {
                    $q->select('provider_user_id')->from('booking_service_providers')->where('is_active', true);
                })
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(function ($p) {
                    $serviceIds = \Illuminate\Support\Facades\DB::table('booking_service_providers')
                        ->where('provider_user_id', $p->id)
                        ->where('is_active', true)
                        ->pluck('service_id')
                        ->map(fn($v) => (int)$v)
                        ->values()
                        ->toArray();
                    return [
                        'id' => (int)$p->id,
                        'name' => (string)$p->name,
                        'service_ids' => $serviceIds,
                    ];
                })->values()->toArray();

            if (empty($providersData)) {
                $providersData = User::orderBy('name')->limit(50)->get(['id', 'name'])->map(function ($p) {
                    return [
                        'id' => (int)$p->id,
                        'name' => (string)$p->name,
                        'service_ids' => [],
                    ];
                })->values()->toArray();
            }
        }
    @endphp

    @if(!$isBookingActive)
        <div
            class="p-3.5 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-800/60 text-xs text-gray-500 dark:text-gray-400 flex items-center gap-2.5">
            <svg class="w-4 h-4 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span>ماژول نوبت‌دهی نصب یا فعال نیست.</span>
        </div>
    @elseif(!$queueEnabled)
        <div
            class="p-3.5 rounded-2xl border border-amber-200 dark:border-amber-800/40 bg-amber-50/70 dark:bg-amber-950/30 text-xs text-amber-800 dark:text-amber-300 flex items-center gap-2.5">
            <svg class="w-4 h-4 text-amber-600 dark:text-amber-400 flex-shrink-0" fill="none" viewBox="0 0 24 24"
                 stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <span class="font-medium">صف انتظار نوبت در حال حاضر در تنظیمات نوبت‌دهی غیرفعال است.</span>
        </div>
    @else
        <div class="space-y-3.5" x-data="{
            showAddForm: false,
            services: @js($servicesData),
            providers: @js($providersData),
            serviceId: @entangle('waitlistServiceId').live,
            providerId: @entangle('waitlistProviderId').live,
            serviceSearch: '',
            providerSearch: '',
            openService: false,
            openProvider: false,

            get availableServices() {
                let list = this.services;
                if (this.providerId) {
                    list = list.filter(s => s.provider_ids.includes(Number(this.providerId)));
                }
                if (this.serviceSearch.trim()) {
                    const sTerm = this.serviceSearch.toLowerCase();
                    list = list.filter(s => s.name.toLowerCase().includes(sTerm));
                }
                return list;
            },

            get availableProviders() {
                let list = this.providers;
                if (this.serviceId) {
                    list = list.filter(p => p.service_ids.includes(Number(this.serviceId)));
                }
                if (this.providerSearch.trim()) {
                    const pTerm = this.providerSearch.toLowerCase();
                    list = list.filter(p => p.name.toLowerCase().includes(pTerm));
                }
                return list;
            },

            get selectedServiceName() {
                if (!this.serviceId) return 'صف عمومی (بدون سرویس خاص)';
                const s = this.services.find(item => item.id == this.serviceId);
                return s ? s.name : 'انتخاب سرویس...';
            },

            get selectedProviderName() {
                if (!this.providerId) return 'هر ارائه‌دهنده‌ای (بدون ترجیح)';
                const p = this.providers.find(item => item.id == this.providerId);
                return p ? p.name : 'انتخاب ارائه‌دهنده...';
            },

            selectService(id) {
                this.serviceId = id;
                this.openService = false;
                this.serviceSearch = '';
                if (id && this.providerId) {
                    const s = this.services.find(item => item.id == id);
                    if (s && !s.provider_ids.includes(Number(this.providerId))) {
                        this.providerId = null;
                    }
                }
            },

            selectProvider(id) {
                this.providerId = id;
                this.openProvider = false;
                this.providerSearch = '';
                if (id && this.serviceId) {
                    const p = this.providers.find(item => item.id == id);
                    if (p && !p.service_ids.includes(Number(this.serviceId))) {
                        this.serviceId = null;
                    }
                }
            }
        }">
            @if($otherQueuesCount > 0)
                <div
                    class="rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
                    <div
                        class="px-4 py-3 bg-gray-50/70 dark:bg-gray-900/40 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span
                                class="flex items-center justify-center w-5 h-5 rounded-full bg-indigo-600 text-white text-[10px] font-black">
                                {{ $otherQueuesCount }}
                            </span>
                            <span class="text-xs font-bold text-gray-900 dark:text-gray-100">صف‌های انتظار فعال این مراجع:</span>
                        </div>
                    </div>

                    <div class="divide-y divide-gray-100 dark:divide-gray-700/60">
                        @foreach($waitlistEntries as $entry)
                            <div
                                class="p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50/80 dark:hover:bg-gray-700/40 transition-colors duration-150">
                                <div class="flex items-center gap-3">
                                    <div>
                                        @if($entry->queue_rank === 1)
                                            <span
                                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-bold whitespace-nowrap shadow-2xs">
                                                <span
                                                    class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                                <span>نفر ۱ (نوبت بعدی)</span>
                                            </span>
                                        @else
                                            <div
                                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-gray-100 dark:bg-gray-700/60 text-gray-800 dark:text-gray-200 text-xs font-bold whitespace-nowrap">
                                                <span>نفر {{ $entry->queue_rank }}</span>
                                                @if($entry->queue_ahead_count > 0)
                                                    <span
                                                        class="text-[11px] font-normal text-gray-500 dark:text-gray-400">({{ $entry->queue_ahead_count }} نفر جلوتر)</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>

                                    <div>
                                        <div
                                            class="text-xs font-bold text-gray-900 dark:text-gray-100 flex items-center flex-wrap gap-2">
                                            <span>{{ $entry->service ? $entry->service->name : ' صف عمومی نوبت‌دهی' }}</span>
                                            @if($entry->provider)
                                                <span class="text-[11px] text-gray-500 dark:text-gray-400 font-normal">({{ $entry->provider->name }})</span>
                                            @endif
                                            <span
                                                class="text-[10px] px-2 py-0.5 rounded-md font-medium bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-200 border border-amber-200 dark:border-amber-800/40">
                                                {{ $entry->status_label }}
                                            </span>
                                        </div>
                                        <div
                                            class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-3">
                                            @if($entry->preferred_date)
                                                <span class="text-gray-700 dark:text-gray-300 font-medium"> تاریخ ترجیحی: {{ Jalalian::fromDateTime($entry->preferred_date)->format('Y/m/d') }}</span>
                                            @endif
                                            <span>ثبت: {{ Jalalian::fromDateTime($entry->created_at)->format('Y/m/d H:i') }}</span>
                                        </div>
                                    </div>
                                </div>

                                {{-- Cancel button --}}
                                <div class="flex sm:justify-end">
                                    <x-ui.delete-button
                                        size="sm"
                                        confirm-label="خروج از صف؟"
                                        @confirmed="$wire.removeFromWaitlist({{ $entry->id }})"
                                    />
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!empty($client?->id))
                <div>
                    <button type="button" @click="showAddForm = !showAddForm"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:bg-gray-50 dark:hover:bg-gray-700/60 text-gray-700 dark:text-gray-200 text-xs font-bold transition shadow-2xs cursor-pointer">
                        <svg x-show="!showAddForm" class="w-3.5 h-3.5 text-indigo-600 dark:text-indigo-400" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                        </svg>
                        <svg x-show="showAddForm" x-cloak class="w-3.5 h-3.5 text-rose-500" fill="none"
                             viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        <span x-text="showAddForm ? 'انصراف و بستن' : 'افزودن این مراجع به صف انتظار جدید'"></span>
                    </button>

                    <div x-show="showAddForm" x-cloak x-collapse
                         class="mt-3 p-4 sm:p-5 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            {{-- انتخاب سرویس --}}
                            <div class="relative" :class="openService ? 'z-50' : ''"
                                 @click.outside="openService = false">
                                <label
                                    class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center justify-between">
                                    <span>سرویس نوبت</span>
                                    <template x-if="providerId">
                                        <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-normal">وابسته به ارائه‌دهنده</span>
                                    </template>
                                </label>

                                <div
                                    @click="openService = !openService; if (openService) $nextTick(() => $refs.wlSvcSearch?.focus())"
                                    class="w-full min-h-[38px] sm:min-h-[42px] px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border flex items-center justify-between gap-2 cursor-pointer transition-all select-none"
                                    :class="openService
                                        ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800'
                                        : 'border-gray-200/80 bg-white dark:bg-gray-800 dark:border-gray-700/60 hover:border-indigo-400'">
                                    <span class="truncate text-xs sm:text-sm font-bold text-gray-900 dark:text-white"
                                          x-text="selectedServiceName"></span>
                                    <div class="flex items-center gap-1 shrink-0 text-gray-400">
                                        <template x-if="serviceId">
                                            <button type="button" @click.stop="selectService(null)" title="پاک کردن"
                                                    class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                        </template>
                                        <svg class="w-4 h-4 transition-transform duration-200 pointer-events-none"
                                             :class="openService ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </div>
                                </div>

                                <div x-show="openService"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                     class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                                    <div
                                        class="p-2 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30">
                                        <div class="relative">
                                            <input x-ref="wlSvcSearch" type="text" x-model="serviceSearch"
                                                   placeholder="جستجوی سرویس..."
                                                   @click.stop
                                                   class="w-full rounded-xl border border-gray-200/80 bg-white dark:bg-gray-900 dark:border-gray-700 pr-8 pl-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden">
                                            <svg
                                                class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                            </svg>
                                        </div>
                                    </div>

                                    <ul class="max-h-48 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                                        <li>
                                            <button type="button"
                                                    @click="selectService(null)"
                                                    :class="!serviceId ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'"
                                                    class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                <span class="truncate">صف عمومی (بدون سرویس خاص)</span>
                                                <span x-show="!serviceId"
                                                      class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                            </button>
                                        </li>

                                        <template x-for="s in availableServices" :key="s.id">
                                            <li>
                                                <button type="button"
                                                        @click="selectService(s.id)"
                                                        :class="serviceId == s.id ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'"
                                                        class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                    <span class="truncate" x-text="s.name"></span>
                                                    <div class="flex items-center gap-1.5 shrink-0">
                                                        <span
                                                            class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold"
                                                            x-text="s.provider_ids.length + ' ارائه‌دهنده'"></span>
                                                        <span x-show="serviceId == s.id"
                                                              class="text-indigo-600 dark:text-indigo-400 font-black">✓</span>
                                                    </div>
                                                </button>
                                            </li>
                                        </template>

                                        <li x-show="availableServices.length === 0"
                                            class="px-4 py-4 text-center text-xs text-gray-400">
                                            سرویسی متناسب یافت نشد.
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div class="relative" :class="openProvider ? 'z-50' : ''"
                                 @click.outside="openProvider = false">
                                <label
                                    class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center justify-between">
                                    <span>{{ config('booking.labels.provider', 'ارائه‌دهنده') }}</span>
                                    <template x-if="serviceId">
                                        <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-normal">وابسته به سرویس</span>
                                    </template>
                                </label>

                                <div
                                    @click="openProvider = !openProvider; if (openProvider) $nextTick(() => $refs.wlPrvSearch?.focus())"
                                    class="w-full min-h-[38px] sm:min-h-[42px] px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border flex items-center justify-between gap-2 cursor-pointer transition-all select-none"
                                    :class="openProvider
                                        ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800'
                                        : 'border-gray-200/80 bg-white dark:bg-gray-800 dark:border-gray-700/60 hover:border-indigo-400'">
                                    <span class="truncate text-xs sm:text-sm font-bold text-gray-900 dark:text-white"
                                          x-text="selectedProviderName"></span>
                                    <div class="flex items-center gap-1 shrink-0 text-gray-400">
                                        <template x-if="providerId">
                                            <button type="button" @click.stop="selectProvider(null)" title="پاک کردن"
                                                    class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                        </template>
                                        <svg class="w-4 h-4 transition-transform duration-200 pointer-events-none"
                                             :class="openProvider ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </div>
                                </div>

                                <div x-show="openProvider"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                     class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                                    <div
                                        class="p-2 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30">
                                        <div class="relative">
                                            <input x-ref="wlPrvSearch" type="text" x-model="providerSearch"
                                                   placeholder="جستجوی ارائه‌دهنده..."
                                                   @click.stop
                                                   class="w-full rounded-xl border border-gray-200/80 bg-white dark:bg-gray-900 dark:border-gray-700 pr-8 pl-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden">
                                            <svg
                                                class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                            </svg>
                                        </div>
                                    </div>

                                    <ul class="max-h-48 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                                        <li>
                                            <button type="button"
                                                    @click="selectProvider(null)"
                                                    :class="!providerId ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'"
                                                    class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                <span class="truncate">بدون ترجیح (هر ارائه‌دهنده‌ای)</span>
                                                <span x-show="!providerId"
                                                      class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                            </button>
                                        </li>

                                        <template x-for="p in availableProviders" :key="p.id">
                                            <li>
                                                <button type="button"
                                                        @click="selectProvider(p.id)"
                                                        :class="providerId == p.id ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'"
                                                        class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                    <span class="truncate" x-text="p.name"></span>
                                                    <div class="flex items-center gap-1.5 shrink-0">
                                                        <span
                                                            class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 font-bold"
                                                            x-text="p.service_ids.length + ' سرویس'"></span>
                                                        <span x-show="providerId == p.id"
                                                              class="text-indigo-600 dark:text-indigo-400 font-black">✓</span>
                                                    </div>
                                                </button>
                                            </li>
                                        </template>

                                        <li x-show="availableProviders.length === 0"
                                            class="px-4 py-4 text-center text-xs text-amber-600 dark:text-amber-400 font-medium">
                                            هیچ ارائه‌دهنده‌ای برای این سرویس فعال نیست.
                                        </li>
                                    </ul>
                                </div>
                            </div>

                            <div>
                                <label
                                    class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center justify-between">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>زمان مورد نیاز (دقیقه)</span>
                                    </span>
                                    <span class="text-[10px] text-gray-400 font-normal">اختیاری</span>
                                </label>
                                <input type="number" min="5" step="5" wire:model.defer="waitlistDurationMinutes"
                                       placeholder="مثال: ۳۰"
                                       class="{{ $baseInputClass }} text-center bg-white dark:bg-gray-800"/>
                            </div>

                            <div>
                                <label
                                    class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                         stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>تاریخ ترجیحی (اختیاری)</span>
                                </label>
                                <input type="text" wire:model.defer="waitlistPreferredDate" placeholder="۱۴۰۵/۰۶/۰۱"
                                       class="{{ $baseInputClass }} text-center bg-white dark:bg-gray-800"
                                       data-jdp-only-date/>
                            </div>
                        </div>

                        @if ($waitlistFormSchema && !empty($waitlistFormSchema['fields']))
                            @includeIf('booking::components.service-dynamic-form', [
                                'formSchema' => $waitlistFormSchema,
                                'formType' => $waitlistFormType,
                                'formName' => $waitlistFormName,
                                'formResponses' => $waitlistFormResponses,
                                'modelPrefix' => 'waitlistFormResponses'
                            ])
                        @endif

                        <div>
                            <label
                                class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 inline-flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                     stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                </svg>
                                <span>یادداشت / علت صف</span>
                            </label>
                            <input type="text" wire:model.defer="waitlistNotes"
                                   placeholder="توضیحات و درخواست خاص مراجع..."
                                   class="{{ $baseInputClass }} bg-white dark:bg-gray-800"/>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="button" wire:click="addWaitlistEntryForClient"
                                    class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition cursor-pointer">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                     stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                                </svg>
                                <span>ثبت در صف انتظار</span>
                            </button>
                        </div>
                    </div>
                </div>
            @else
                <div
                    class="p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 bg-gray-50/70 dark:bg-gray-900/40 space-y-3">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-xs font-bold text-gray-800 dark:text-gray-200">
                            افزودن مستقیم این مراجع به صف انتظار پس از ذخیره پرونده
                        </span>
                        <x-ui.toggle wire:model.live="addToWaitlist"/>
                    </div>

                    <div x-show="$wire.addToWaitlist" x-cloak x-collapse
                         class="pt-3 border-t border-gray-200/80 dark:border-gray-700/60 space-y-4">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div class="relative" :class="openService ? 'z-50' : ''"
                                 @click.outside="openService = false">
                                <label
                                    class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center justify-between">
                                    <span>سرویس (اختیاری)</span>
                                    <template x-if="providerId">
                                        <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-normal">وابسته به ارائه‌دهنده</span>
                                    </template>
                                </label>

                                <div
                                    @click="openService = !openService; if (openService) $nextTick(() => $refs.wlNewSvcSearch?.focus())"
                                    class="w-full min-h-[38px] sm:min-h-[42px] px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border flex items-center justify-between gap-2 cursor-pointer transition-all select-none"
                                    :class="openService
                                        ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800'
                                        : 'border-gray-200/80 bg-white dark:bg-gray-800 dark:border-gray-700/60 hover:border-indigo-400'">
                                    <span class="truncate text-xs sm:text-sm font-bold text-gray-900 dark:text-white"
                                          x-text="selectedServiceName"></span>
                                    <div class="flex items-center gap-1 shrink-0 text-gray-400">
                                        <template x-if="serviceId">
                                            <button type="button" @click.stop="selectService(null)" title="پاک کردن"
                                                    class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                        </template>
                                        <svg class="w-4 h-4 transition-transform duration-200 pointer-events-none"
                                             :class="openService ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </div>
                                </div>

                                <div x-show="openService"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                     class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                                    <div
                                        class="p-2 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30">
                                        <div class="relative">
                                            <input x-ref="wlNewSvcSearch" type="text" x-model="serviceSearch"
                                                   placeholder="جستجوی سرویس..."
                                                   @click.stop
                                                   class="w-full rounded-xl border border-gray-200/80 bg-white dark:bg-gray-900 dark:border-gray-700 pr-8 pl-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden">
                                            <svg
                                                class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                            </svg>
                                        </div>
                                    </div>

                                    <ul class="max-h-48 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                                        <li>
                                            <button type="button"
                                                    @click="selectService(null)"
                                                    :class="!serviceId ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'"
                                                    class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                <span class="truncate">صف عمومی (بدون سرویس خاص)</span>
                                                <span x-show="!serviceId"
                                                      class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                            </button>
                                        </li>

                                        <template x-for="s in availableServices" :key="s.id">
                                            <li>
                                                <button type="button"
                                                        @click="selectService(s.id)"
                                                        :class="serviceId == s.id ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'"
                                                        class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                    <span class="truncate" x-text="s.name"></span>
                                                    <span x-show="serviceId == s.id"
                                                          class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                                </button>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>

                            {{-- انتخاب ارائه‌دهنده --}}
                            <div class="relative" :class="openProvider ? 'z-50' : ''"
                                 @click.outside="openProvider = false">
                                <label
                                    class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center justify-between">
                                    <span>{{ config('booking.labels.provider', 'ارائه‌دهنده') }} (اختیاری)</span>
                                    <template x-if="serviceId">
                                        <span class="text-[10px] text-indigo-600 dark:text-indigo-400 font-normal">وابسته به سرویس</span>
                                    </template>
                                </label>

                                <div
                                    @click="openProvider = !openProvider; if (openProvider) $nextTick(() => $refs.wlNewPrvSearch?.focus())"
                                    class="w-full min-h-[38px] sm:min-h-[42px] px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl border flex items-center justify-between gap-2 cursor-pointer transition-all select-none"
                                    :class="openProvider
                                        ? 'border-indigo-500 ring-4 ring-indigo-500/10 bg-white dark:bg-gray-800'
                                        : 'border-gray-200/80 bg-white dark:bg-gray-800 dark:border-gray-700/60 hover:border-indigo-400'">
                                    <span class="truncate text-xs sm:text-sm font-bold text-gray-900 dark:text-white"
                                          x-text="selectedProviderName"></span>
                                    <div class="flex items-center gap-1 shrink-0 text-gray-400">
                                        <template x-if="providerId">
                                            <button type="button" @click.stop="selectProvider(null)" title="پاک کردن"
                                                    class="p-1 rounded-md hover:bg-gray-200/60 dark:hover:bg-gray-700/60 text-gray-400 hover:text-rose-500 transition-colors cursor-pointer">
                                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24"
                                                     stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                          d="M6 18L18 6M6 6l12 12"/>
                                                </svg>
                                            </button>
                                        </template>
                                        <svg class="w-4 h-4 transition-transform duration-200 pointer-events-none"
                                             :class="openProvider ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </div>
                                </div>

                                <div x-show="openProvider"
                                     x-cloak
                                     x-transition:enter="transition ease-out duration-150"
                                     x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                     x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave="transition ease-in duration-100"
                                     x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                     x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                     class="absolute z-50 mt-2 w-full rounded-xl sm:rounded-2xl border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-2xl overflow-hidden">
                                    <div
                                        class="p-2 border-b border-gray-100 dark:border-gray-700/60 bg-gray-50/60 dark:bg-gray-900/30">
                                        <div class="relative">
                                            <input x-ref="wlNewPrvSearch" type="text" x-model="providerSearch"
                                                   placeholder="جستجوی ارائه‌دهنده..." @click.stop
                                                   class="w-full rounded-xl border border-gray-200/80 bg-white dark:bg-gray-900 dark:border-gray-700 pr-8 pl-2.5 py-1.5 text-xs text-gray-900 dark:text-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 outline-hidden">
                                            <svg
                                                class="w-3.5 h-3.5 text-gray-400 absolute right-2.5 top-2 pointer-events-none"
                                                fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                            </svg>
                                        </div>
                                    </div>

                                    <ul class="max-h-48 overflow-y-auto py-1 text-xs divide-y divide-gray-50 dark:divide-gray-700/30">
                                        <li>
                                            <button type="button"
                                                    @click="selectProvider(null)"
                                                    :class="!providerId ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'"
                                                    class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                <span class="truncate">بدون ترجیح (هر ارائه‌دهنده‌ای)</span>
                                                <span x-show="!providerId"
                                                      class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                            </button>
                                        </li>

                                        <template x-for="p in availableProviders" :key="p.id">
                                            <li>
                                                <button type="button"
                                                        @click="selectProvider(p.id)"
                                                        :class="providerId == p.id ? 'bg-indigo-50/60 dark:bg-indigo-950/20 text-indigo-700 dark:text-indigo-300 font-bold' : 'text-gray-900 dark:text-white font-semibold'"
                                                        class="w-full text-right px-3 py-2 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 flex items-center justify-between gap-2 transition-colors cursor-pointer">
                                                    <span class="truncate" x-text="p.name"></span>
                                                    <span x-show="providerId == p.id"
                                                          class="text-indigo-600 dark:text-indigo-400 shrink-0 font-black">✓</span>
                                                </button>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label
                                    class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 flex items-center justify-between">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                             stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        <span>زمان مورد نیاز (دقیقه)</span>
                                    </span>
                                    <span class="text-[10px] text-gray-400 font-normal">اختیاری</span>
                                </label>
                                <input type="number" min="5" step="5" wire:model.defer="waitlistDurationMinutes"
                                       placeholder="مثال: ۳۰"
                                       class="{{ $baseInputClass }} text-center bg-white dark:bg-gray-800"/>
                            </div>

                            <div>
                                <label
                                    class="text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5 inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24"
                                         stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span>تاریخ ترجیحی (اختیاری)</span>
                                </label>
                                <input type="text" wire:model.defer="waitlistPreferredDate"
                                       placeholder="۱۴۰۵/۰۶/۰۱"
                                       class="{{ $baseInputClass }} text-center bg-white dark:bg-gray-800"
                                       data-jdp-only-date/>
                            </div>
                        </div>

                        @if ($waitlistFormSchema && !empty($waitlistFormSchema['fields']))
                            @includeIf('booking::components.service-dynamic-form', [
                                'formSchema' => $waitlistFormSchema,
                                'formType' => $waitlistFormType,
                                'formName' => $waitlistFormName,
                                'formResponses' => $waitlistFormResponses,
                                'modelPrefix' => 'waitlistFormResponses'
                            ])
                        @endif

                        <div>
                            <label
                                class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">توضیحات</label>
                            <input type="text" wire:model.defer="waitlistNotes" placeholder="توضیحات صف..."
                                   class="{{ $baseInputClass }} bg-white dark:bg-gray-800"/>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

@else
    <input type="text" wire:model.defer="{{ $model }}" placeholder="{{ $placeholder }}"
           class="{{ $baseInputClass }}"/>
@endif

@php
    $errorKey = ($type === 'status') ? 'status_id' : $model;
@endphp

@error($errorKey)
<div class="flex items-center gap-1 text-xs font-medium text-red-600 mt-1.5">
    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    {{ $message }}
</div>
@enderror
