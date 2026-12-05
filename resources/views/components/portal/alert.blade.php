{{-- HeroUI Alert (flat): tinted box, icon in a soft circle, title, description (slot), close button.
     A description longer than one line shows only its first line until the alert is tapped (accordion).
     dismiss-key: when set, closing hides it for this browser session under that key. tone = status-icon tones. --}}
@props(['tone' => 'neutral', 'title', 'dismissKey' => null, 'role' => 'status'])
@php
    $box = match($tone) {
        'success' => 'bg-emerald-50 text-emerald-800', 'pending', 'payment' => 'bg-amber-50 text-amber-800', 'warning' => 'bg-orange-50 text-orange-800',
        'danger' => 'bg-rose-50 text-rose-800', 'canceled' => 'bg-red-50 text-red-700', 'refund', 'shipped' => 'bg-indigo-50 text-indigo-700',
        'processing' => 'bg-blue-50 text-blue-800', default => 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200',
    };
@endphp
<div x-data="{ shown: true, open: false, long: false, key: @js($dismissKey ? 'portal-alert-' . $dismissKey : null),
              init() { if (this.key) { try { this.shown = sessionStorage.getItem(this.key) !== '1' } catch (e) {} }
                       this.$nextTick(() => { const d = this.$refs.desc; this.long = !!d && d.scrollHeight > d.clientHeight + 1 }) },
              close() { this.shown = false; if (this.key) { try { sessionStorage.setItem(this.key, '1') } catch (e) {} } } }"
     x-show="shown" x-transition.opacity role="{{ $role }}"
     {{ $attributes->class("flex items-start gap-3 rounded-3xl p-3 pe-2 lg:rounded-(--portal-radius) lg:p-4 lg:pe-3 $box") }}>
    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-white/70 dark:bg-white/10" aria-hidden="true">
        <x-portal.status-icon :tone="$tone" class="!text-current" />
    </span>
    <button type="button" @click="long && (open = !open)" :aria-expanded="long ? open.toString() : null" :class="long ? 'cursor-pointer' : 'cursor-default'"
            class="min-w-0 flex-1 rounded-2xl py-1.5 text-start outline-none focus-visible:ring-2 focus-visible:ring-current">
        <span class="flex items-center gap-1.5 text-sm font-semibold">
            {{ $title }}
            <svg x-show="long" x-cloak class="size-4 shrink-0 opacity-70 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </span>
        @if($slot->isNotEmpty())
            <span x-ref="desc" class="mt-0.5 text-xs leading-relaxed opacity-90" :class="open ? 'block' : 'line-clamp-1'">{{ $slot }}</span>
        @endif
    </button>
    <button type="button" aria-label="بستن" title="بستن"
            @click="close()"
            class="grid size-9 shrink-0 place-items-center rounded-full opacity-70 transition hover:bg-black/5 hover:opacity-100 focus-visible:ring-2 focus-visible:ring-current dark:hover:bg-white/10">
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>
</div>
