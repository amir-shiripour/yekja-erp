{{-- HeroUI ComboBox: the search text is typed inside the field itself; chevron, popover listbox, keyboard (up/down/enter/escape), "no results" row.
     Props: name (optional: writes a hidden input with the chosen value), id, options (list of strings or ['value'=>..,'label'=>..]),
            options-expr (Alpine expression from the PARENT scope instead of options, for lists that change, e.g. "cities"),
            value, placeholder, creatable (adds the «افزودن گزینه جدید» row), clearable (x button), disabled-expr (parent-scope Alpine expression).
     Bind to page state with x-model="…" (x-modelable). Fires `combo-change` (bubbles) after the value changed. --}}
@props(['name' => null, 'id' => null, 'options' => [], 'optionsExpr' => null, 'value' => '', 'placeholder' => 'انتخاب کنید...', 'creatable' => false, 'clearable' => false, 'disabledExpr' => null])
<div x-modelable="value" {{ $attributes }}
     x-data="{ value: @js((string) $value), opts: @js($options), extra: [], off: false, q: '', open: false, hi: 0,
         get all() { return [...this.opts, ...this.extra].map(o => typeof o === 'object' ? { value: String(o.value), label: String(o.label) } : { value: String(o), label: String(o) }); },
         get list() { const s = this.q.trim().toLowerCase(); return s ? this.all.filter(o => o.label.toLowerCase().includes(s)) : this.all; },
         get label() { return (this.all.find(o => o.value === this.value) || { label: this.value || '' }).label; },
         get canAdd() { const s = this.q.trim(); return {{ $creatable ? 'true' : 'false' }} && s !== '' && !this.all.some(o => o.label.toLowerCase() === s.toLowerCase()); },
         get rows() { return this.list.length + (this.canAdd ? 1 : 0); },
         show() { if (this.off || this.open) return; this.open = true; this.hi = Math.max(0, this.list.findIndex(o => o.value === this.value)); },
         close() { this.open = false; this.q = ''; },
         pick(v) { this.value = v; this.close(); this.$nextTick(() => this.$dispatch('combo-change', v)); },
         add() { const s = this.q.trim(); this.extra.push(s); this.pick(s); },
         choose(i) { if (i < this.list.length) this.pick(this.list[i].value); else if (this.canAdd) this.add(); },
         move(d) { if (!this.open) { this.show(); return; } this.hi = (this.hi + d + this.rows) % (this.rows || 1); this.$nextTick(() => this.$refs.list.querySelector('[data-hi=true]')?.scrollIntoView({ block: 'nearest' })); },
         init() { if ({{ $creatable ? 'true' : 'false' }} && this.value && !this.all.some(o => o.value === this.value)) this.extra.push(this.value); }
     }"
     class="relative" @click.outside="close()">
    @if($optionsExpr)<i hidden x-effect="opts = {{ $optionsExpr }}"></i>@endif
    @if($disabledExpr)<i hidden x-effect="off = !!({{ $disabledExpr }})"></i>@endif
    @if($name)<input type="hidden" name="{{ $name }}" :value="value">@endif
    <input type="text" role="combobox" autocomplete="off" @if($id) id="{{ $id }}" @endif aria-autocomplete="list" :aria-expanded="open.toString()" :disabled="off"
           :value="open ? q : label" :placeholder="open && value ? label : @js($placeholder)"
           @input="q = $event.target.value; open = true; hi = 0" @focus="show()" @click="show()"
           @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)"
           @keydown.enter="if (open) { $event.preventDefault(); choose(hi); }" @keydown.escape="if (open) { $event.stopPropagation(); close(); }" @keydown.tab="close()"
           class="h-10 w-full rounded-xl border-0 bg-gray-100 dark:bg-gray-800 ps-4 pe-14 text-sm! text-gray-900 dark:text-gray-100 outline-none placeholder:text-gray-400 focus:ring-2 focus:ring-(--portal-primary) disabled:cursor-not-allowed disabled:opacity-60">
    <div class="absolute inset-y-0 end-3 flex items-center gap-1">
        @if($clearable)
            <button type="button" x-show="value && !open" x-cloak @click.stop="pick('')" aria-label="پاک کردن" class="grid size-6 place-items-center rounded-full text-gray-500 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700">
                <svg class="size-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        @endif
        <svg class="pointer-events-none size-3 text-gray-500 dark:text-gray-400 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
    </div>
    <ul x-ref="list" x-show="open" x-cloak x-transition.opacity.duration.100ms role="listbox" class="absolute inset-x-0 top-full z-50 mt-2 max-h-56 overflow-y-auto rounded-2xl bg-white dark:bg-gray-900 p-1.5 shadow-xl">
        <template x-for="(o, i) in list" :key="i + o.value">
            <li role="option" :aria-selected="(o.value === value).toString()" :data-hi="(hi === i).toString()" @mousedown.prevent @click="pick(o.value)" @mousemove="hi = i"
                class="flex cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-sm text-gray-800 dark:text-gray-200" :class="[hi === i && 'bg-gray-100 dark:bg-gray-800', o.value === value && 'font-semibold']">
                <span class="min-w-0 flex-1 truncate" x-text="o.label"></span>
                <svg x-show="o.value === value" class="size-34 shrink-0 text-(--portal-primary)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            </li>
        </template>
        <li x-show="canAdd" role="option" :data-hi="(hi === list.length).toString()" @mousedown.prevent @click="add()" @mousemove="hi = list.length"
            class="cursor-pointer rounded-xl px-3 py-2.5 text-sm font-semibold text-(--portal-tint-ink)" :class="hi === list.length && 'bg-(--portal-tint)'">
            «افزودن گزینه جدید: <span x-text="q.trim()"></span>»
        </li>
        <li x-show="rows === 0" class="px-3 py-3 text-center text-sm text-gray-500 dark:text-gray-400">موردی یافت نشد</li>
    </ul>
</div>
