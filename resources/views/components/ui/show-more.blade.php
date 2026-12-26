{{--
  Wrapper for capped lists: caller passes grid/x-show/x-cloak attrs; children beyond the limit hide themselves
  with `x-show="more" x-collapse` (x-ui.legend-row does it via :extra="$loop->index >= 6"). Button shows only when count > limit.
--}}
@props(['limit' => 6, 'count' => 0, 'buttonClass' => 'sm:col-span-2'])
<div x-data="{ more: false }" {{ $attributes }}>
    {{ $slot }}
    @if($count > $limit)
        <button type="button" @click="more = !more" :aria-expanded="more.toString()"
                class="{{ $buttonClass }} w-full inline-flex items-center justify-center gap-1.5 py-2 rounded-xl text-xs font-bold text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors cursor-pointer">
            <span x-text="more ? 'نمایش کمتر' : 'نمایش بیشتر ({{ reseller_fa_num($count - $limit) }})'"></span>
            <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="more && 'rotate-180'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
        </button>
    @endif
</div>
