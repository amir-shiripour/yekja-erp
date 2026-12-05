{{-- Status mark used on every portal page (heroes, list rows, dashboard). One icon per meaning, so users learn it once.
     tone: success | pending (amber clock: waiting for approval or payment) | payment (amber card: waiting for payment of an appointment/order)
           | warning (orange: a real warning, e.g. unsaved changes) | danger | canceled | done | refund | shipped | processing
     size: xs (replaces the old dots) | sm (inline) | tile (hero) | badge (small pill: icon + label in the tone's color; needs label) | icon (tinted circle, icon only, label for screen readers) --}}
@props(['tone' => 'neutral', 'label' => null, 'size' => 'sm'])
@php
    $icons = [
        'success'    => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'pending'    => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'warning'    => 'M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z',
        'payment'    => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
        'danger'     => 'M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        'canceled'   => 'M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z',
        'done'       => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
        'refund'     => 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4',
        'shipped'    => 'M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1',
        'processing' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'neutral'    => 'M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
    ];
    $colors = [
        'success' => 'text-emerald-600 bg-emerald-100', 'pending' => 'text-amber-600 bg-amber-100', 'payment' => 'text-amber-600 bg-amber-100', 'warning' => 'text-orange-600 bg-orange-100',
        'danger' => 'text-rose-600 bg-rose-100', 'canceled' => 'text-red-500 bg-red-100', 'done' => 'text-gray-500 bg-gray-100',
        'refund' => 'text-indigo-600 bg-indigo-100', 'shipped' => 'text-indigo-600 bg-indigo-100', 'processing' => 'text-blue-600 bg-blue-100',
        'neutral' => 'text-gray-500 bg-gray-100',
    ];
    [$text, $bg] = explode(' ', $colors[$tone] ?? $colors['neutral']);
    // grays have no dark remap in tokens; the status hues do
    $darkGray = str_starts_with($bg, 'bg-gray') ? 'dark:bg-gray-800 dark:text-gray-400' : '';
    $path = $icons[$tone] ?? $icons['neutral'];
@endphp
@if($size === 'tile')
    <span {{ $attributes->class("grid size-12 shrink-0 place-items-center rounded-2xl $bg $text $darkGray") }} @if($label) title="{{ $label }}" @endif>
        <svg class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
        @if($label)<span class="sr-only">{{ $label }}</span>@endif
    </span>
@elseif($size === 'icon')
    {{-- icon only, in its tinted circle; the label stays for screen readers and as a tooltip --}}
    <span {{ $attributes->class("grid size-6 shrink-0 place-items-center rounded-full $bg $text $darkGray") }} @if($label) title="{{ $label }}" @endif>
        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
        @if($label)<span class="sr-only">{{ $label }}</span>@endif
    </span>
@elseif($size === 'badge')
    {{-- badge text darker than the icon, for 4.5:1 on the tint (amber needs one more step) --}}
    <span {{ $attributes->class("inline-flex items-center gap-1 rounded-full py-0.5 ps-1.5 pe-2 text-[11px] font-medium $bg " . (in_array($tone, ['pending', 'payment']) ? 'text-amber-800' : ($tone === 'warning' ? 'text-orange-800' : str_replace(['-500', '-600'], '-700', $text))) . " $darkGray") }}>
        <svg class="size-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
        {{ $label }}
    </span>
@else
    <svg {{ $attributes->class([($size === 'xs' ? 'size-3.5' : 'size-4') . " shrink-0 $text"]) }} fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
@endif
