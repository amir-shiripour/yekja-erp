{{-- Big link to the related item (order, appointment…): icon tile + short label + the one key fact. Sits next to the hero's buttons. --}}
@props(['href', 'label', 'value', 'icon' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z'])
<a href="{{ $href }}" {{ $attributes->class('inline-flex h-12 shrink-0 items-center gap-2.5 rounded-full bg-gray-100 ps-1.5 pe-4 text-start transition-colors hover:bg-gray-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary)') }}>
    <span class="grid size-9 shrink-0 place-items-center rounded-full bg-white text-gray-700 shadow-(--portal-shadow)">
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
    </span>
    <span class="flex min-w-0 flex-col leading-tight">
        <span class="text-xs text-gray-600">{{ $label }}</span>
        <span class="truncate text-sm font-semibold text-gray-900">{{ $value }}</span>
    </span>
</a>
