{{-- A money figure: small label on top, the formatted value (pass it already formatted, e.g. with convertNumbers) and the currency.
     size: lg (hero) | md (sheet) | sm (rows) | date (a date in the hero, text-xl). --}}
@props(['label' => null, 'value', 'currency' => null, 'size' => 'lg'])
@php
    $valueSize = ['lg' => 'mt-3 text-3xl', 'md' => 'mt-1 text-2xl', 'sm' => 'mt-0.5 text-base', 'date' => 'mt-1 text-xl'][$size] ?? 'mt-3 text-3xl';
@endphp
<div {{ $attributes }}>
    @if($label)<p class="text-xs text-gray-500 dark:text-gray-400">{{ $label }}</p>@endif
    <p class="{{ $label ? $valueSize : str_replace(['mt-3', 'mt-1', 'mt-0.5'], '', $valueSize) }} font-semibold tabular-nums text-gray-900 dark:text-gray-100">
        {{ $value }}
        @if($currency)<span class="text-sm font-normal text-gray-500 dark:text-gray-400">{{ $currency }}</span>@endif
    </p>
</div>
