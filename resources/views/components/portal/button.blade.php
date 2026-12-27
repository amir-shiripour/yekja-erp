{{-- Portal button / link button. One dark primary per screen; the rest are secondary, surface (white on grey blocks) or danger.
     variant: primary | secondary | surface | danger | danger-soft · size: sm (h-9) | md (h-10) | lg (h-12) · block = full width
     href → <a>; otherwise <button type="button"> (pass type="submit" in forms). icon = SVG path; icon-position = start (before text) | end (after text). --}}
@props(['variant' => 'primary', 'size' => 'md', 'href' => null, 'icon' => null, 'iconPosition' => 'start', 'block' => false])
@php
    $variants = [
        'primary' => 'bg-(--portal-primary) text-(--portal-on-primary) font-semibold hover:bg-(--portal-primary-strong) focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900',
        'secondary' => 'bg-gray-100 text-gray-800 font-medium hover:bg-gray-200 focus-visible:ring-(--portal-primary) dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700',
        'surface' => 'bg-white text-gray-800 font-medium shadow-(--portal-shadow) hover:bg-gray-100 focus-visible:ring-(--portal-primary) dark:bg-gray-700 dark:text-gray-100 dark:hover:bg-white/15',
        'danger' => 'bg-rose-600 text-white dark:text-gray-950 font-semibold hover:bg-rose-700 focus-visible:ring-rose-600 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900',
        'danger-soft' => 'bg-rose-50 text-rose-700 font-medium hover:bg-rose-100 focus-visible:ring-rose-600',
    ];
    $sizes = ['sm' => 'h-9 gap-1.5 px-4 text-[13px]', 'md' => 'h-10 gap-2 px-5 text-sm', 'lg' => 'h-12 gap-2 px-6 text-sm'];
    $iconSize = ['sm' => 'size-3.5', 'md' => 'size-5', 'lg' => 'size-5'][$size] ?? 'size-5';
    $classes = 'inline-flex shrink-0 items-center justify-center rounded-full whitespace-nowrap transition-colors outline-none focus-visible:ring-2 disabled:cursor-not-allowed disabled:opacity-40 '
             . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']) . ($block ? ' w-full' : '');
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>
@endif
    @if($icon && $iconPosition !== 'end')<svg class="{{ $iconSize }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>@endif
    {{ $slot }}
    @if($icon && $iconPosition === 'end')<svg class="{{ $iconSize }} shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>@endif
@if($href)</a>@else</button>@endif
