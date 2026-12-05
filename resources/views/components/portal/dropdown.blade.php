{{-- HeroUI Dropdown: one menu for the whole portal (header quick access, account menu, print menu, filters, bank picker, form selects).
     Menu mode:   <x-portal.dropdown trigger-class="…" trigger-label="aria label"> <x-slot:trigger>button content</x-slot:trigger> items… </x-portal.dropdown>
                  items are <x-portal.dropdown-item>; the trigger and items can read `open` (e.g. to rotate a chevron).
     Select mode: <x-portal.dropdown name="field" :options="[['value'=>..,'label'=>..]]" :value="…" placeholder="…" />
                  renders a field-looking trigger and its own items, and writes a hidden input with the same name (for forms).
     Inline mode (inline + menu-class): the items are a plain row from md up (no trigger) and a dropdown on phones, e.g. the list pages' status chips;
                  the trigger can show `label` = the text of the item marked .is-active.
     placement: bottom-end | bottom-start | top-end | top-start. Keyboard: Enter/Space/↓ opens, ↑↓ Home End move, Esc closes, Tab leaves. --}}
@props(['placement' => 'bottom-end', 'width' => 'w-64', 'triggerClass' => '', 'triggerLabel' => null,
        'name' => null, 'id' => null, 'options' => null, 'value' => null, 'placeholder' => 'انتخاب کنید...', 'inline' => false, 'menuClass' => ''])
@php
    $place = match($placement) {
        'bottom-start' => 'top-full start-0 mt-2 origin-top',
        'top-end' => 'bottom-full end-0 mb-3 origin-bottom',
        'top-start' => 'bottom-full start-0 mb-3 origin-bottom',
        default => 'top-full end-0 mt-2 origin-top',
    };
    $select = is_array($options);
    $opts = $select ? collect($options)->map(fn ($o) => is_array($o) ? ['value' => (string) $o['value'], 'label' => (string) $o['label']] : ['value' => (string) $o, 'label' => (string) $o])->values()->all() : [];
@endphp
<div x-data="{ open: false, label: '', value: @js($value === null ? null : (string) $value), opts: @js($opts),
              get valueLabel() { return (this.opts.find(o => o.value === this.value) || {}).label || '' },
              init() { this.label = this.$refs.menu.querySelector('.is-active span')?.textContent ?? '' },
              items() { return [...this.$refs.menu.querySelectorAll('[data-dd-item]:not([disabled]), a[href]')] },
              show() { this.open = true; this.$nextTick(() => { const l = this.items(); (l.find(i => ['true'].includes(i.getAttribute('aria-checked')) || i.getAttribute('aria-selected') === 'true') || l[0])?.focus() }) },
              close(back = true) { if (!this.open) return; this.open = false; if (back) this.$refs.button.focus() },
              move(d) { const l = this.items(), i = l.indexOf(document.activeElement); l[(i + d + l.length) % l.length]?.focus() },
              pick(v) { this.value = v; this.close(); this.$nextTick(() => this.$dispatch('dropdown-change', v)) } }"
     @keydown.escape="open && ($event.stopPropagation(), close())" @click.outside="close(false)"
     {{ $attributes->class('relative') }}>
    @if($name)<input type="hidden" name="{{ $name }}" value="{{ $value }}" :value="value ?? ''">@endif
    <button type="button" x-ref="button" @if($id) id="{{ $id }}" @endif @click="open ? close() : show()" @keydown.arrow-down.prevent="show()"
            :aria-expanded="open.toString()" aria-expanded="false" aria-haspopup="{{ $select ? 'listbox' : 'menu' }}" @if($triggerLabel) aria-label="{{ $triggerLabel }}" title="{{ $triggerLabel }}" @endif
            class="{{ $select && !$triggerClass ? 'flex h-12 w-full items-center justify-between gap-2 rounded-2xl bg-gray-100 px-4 text-start text-sm text-gray-900 outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100' : $triggerClass }}">
        @if($select && !isset($trigger))
            <span class="truncate" :class="!valueLabel && 'text-gray-400'" x-text="valueLabel || @js($placeholder)">{{ collect($opts)->firstWhere('value', (string) $value)['label'] ?? $placeholder }}</span>
            <svg class="size-3 shrink-0 text-gray-500 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        @else
            {{ $trigger ?? '' }}
        @endif
    </button>
    @if($inline)
    <div x-ref="menu" :class="{ 'max-md:hidden': !open }"
    @else
    <div x-ref="menu" x-show="open" x-cloak role="{{ $select ? 'listbox' : 'menu' }}"
         x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 scale-95"
         x-transition:leave="transition duration-100 ease-in" x-transition:leave-end="opacity-0 scale-95"
    @endif
         @keydown.arrow-down="open && ($event.preventDefault(), move(1))" @keydown.arrow-up="open && ($event.preventDefault(), move(-1))"
         @keydown.home="open && ($event.preventDefault(), items()[0]?.focus())" @keydown.end="open && ($event.preventDefault(), items().at(-1)?.focus())" @keydown.tab="close(false)"
         class="{{ $inline ? "max-md:hidden $menuClass" : "absolute z-50 $place $width max-h-80 max-w-[calc(100vw-2rem)] overflow-y-auto rounded-3xl bg-white p-2 text-start shadow-2xl dark:bg-gray-900 dark:shadow-[0_20px_40px_-12px_rgb(0_0_0/.6),0_0_0_1px_rgb(255_255_255/.08)]" }}">
        @if($select)
            @foreach($opts as $o)
                <x-portal.dropdown-item :value="$o['value']">{{ $o['label'] }}</x-portal.dropdown-item>
            @endforeach
        @endif
        {{ $slot }}
    </div>
</div>
