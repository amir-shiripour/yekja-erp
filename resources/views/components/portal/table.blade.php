{{-- HeroUI table, two looks:
     variant="primary"   grey container with a white card body (/clients/payments)
     variant="secondary" no container, a standalone rounded grey header, see-through rows with light lines (invoice items, papers)
     columns: [[label, class], …]: class sizes the header cell ('min-w-0 flex-1', 'md:w-40 md:shrink-0'…); the page's cells use the same sizes.
     stack: header hidden below md, so the page's rows lay themselves out on phones; false keeps the header (papers).
     Slots: default = the rows (<div role="row" …><div role="cell" …>), written by the page; footer = under the rows, inside the container (pagination). --}}
@props(['columns' => [], 'variant' => 'primary', 'label' => null, 'stack' => true])
@php
    $secondary = $variant === 'secondary';
    $pad = $secondary ? 'px-3 py-2' : 'px-6 py-3';
    $divider = 'relative after:absolute after:start-0 after:top-1/2 after:h-4 after:w-px after:-translate-y-1/2 after:bg-gray-300 first:after:hidden dark:after:bg-gray-600';
@endphp
<div {{ $attributes->class($secondary ? '' : 'overflow-hidden rounded-(--portal-radius) bg-(--surface-secondary) p-1 dark:bg-gray-800 max-md:bg-transparent max-md:p-0 max-md:dark:bg-transparent') }}>
    <div role="table" @if($label) aria-label="{{ $label }}" @endif class="text-sm">
        <div role="rowgroup" @class(['text-xs text-gray-600 dark:text-gray-300', 'hidden md:block' => $stack])>
            <div role="row" @class(['flex items-center', 'rounded-xl bg-(--surface-secondary) dark:bg-gray-800' => $secondary])>
                @foreach($columns as [$colLabel, $colClass])
                    <div role="columnheader" class="{{ $divider }} {{ $pad }} font-medium {{ $colClass }}">{{ $colLabel }}</div>
                @endforeach
            </div>
        </div>
        <div role="rowgroup" @class([
            'divide-y',
            'divide-gray-100 dark:divide-white/5' => $secondary,
            'divide-gray-100 overflow-hidden rounded-3xl bg-white dark:divide-white/5 dark:bg-gray-900' => !$secondary,
        ])>
            {{ $slot }}
        </div>
    </div>
    {{ $footer ?? '' }}
</div>
