{{-- HeroUI-style empty state: icon tile, one-line title, short description (slot), optional action slot.
     card: the page-level version (its own white card, for empty lists); without it a soft block inside a section, sheet or popover.
     icon = an SVG path (24×24, stroke). --}}
@props(['title', 'icon' => 'M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4', 'card' => false])
<div {{ $attributes->class([
        'flex flex-col items-center justify-center text-center',
        'rounded-(--portal-radius) bg-white px-6 py-12 shadow-(--portal-shadow) dark:bg-gray-900' => $card,
        'rounded-2xl bg-gray-50 px-4 py-6 dark:bg-gray-800' => !$card,
    ]) }}>
    <span @class(['grid place-items-center rounded-2xl text-gray-500 dark:text-gray-400', 'mb-4 size-14 bg-gray-100 dark:bg-gray-800' => $card, 'mb-3 size-11 bg-white shadow-(--portal-shadow) dark:bg-gray-700' => !$card])>
        <svg @class(['size-7' => $card, 'size-5' => !$card]) fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
    </span>
    <p @class(['font-semibold text-gray-900 dark:text-gray-100', 'text-base' => $card, 'text-sm' => !$card])>{{ $title }}</p>
    @if($slot->isNotEmpty())
        <p class="mt-1 max-w-sm text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $slot }}</p>
    @endif
    @isset($action)<div class="mt-4">{{ $action }}</div>@endisset
</div>
