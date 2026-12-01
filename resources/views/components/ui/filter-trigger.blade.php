@props([
    'target' => 'page-filter',
    'activeCount' => 0,
    'size' => 'md',
    'label' => 'فیلتر و جستجو',
])

@php
    $isActive = (int) $activeCount > 0;
    $sizeClasses = $size === 'sm' ? 'w-8 h-8' : 'w-9 h-9';
@endphp

<button type="button"
        @click="$dispatch('ui-filter-open', { id: @js($target) })"
        title="{{ $label }}"
        aria-label="{{ $label }}"
        {{ $attributes->merge([
            'class' => "sm:hidden inline-flex items-center justify-center {$sizeClasses} rounded-xl border transition-all cursor-pointer shrink-0 select-none shadow-2xs " . ($isActive
                ? 'bg-indigo-50 dark:bg-indigo-950/50 border-indigo-300 dark:border-indigo-700 text-indigo-600 dark:text-indigo-400'
                : 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-200 hover:border-indigo-300 dark:hover:border-indigo-600 hover:text-indigo-600 dark:hover:text-indigo-400')
        ]) }}>
    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"/>
    </svg>
</button>
