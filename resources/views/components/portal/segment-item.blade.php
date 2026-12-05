@props(['active'])
<button type="button" role="tab" :aria-selected="({{ $active }}).toString()"
        :class="{{ $active }} ? 'bg-white text-gray-900 shadow-(--portal-shadow) dark:bg-(--segment-dark) dark:text-white' : 'text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-100'"
        {{ $attributes->class('min-w-0 flex-1 whitespace-nowrap rounded-full px-3 py-2 text-xs font-medium transition-all duration-200 focus-visible:ring-2 focus-visible:ring-(--portal-primary)') }}>
    {{ $slot }}
</button>
