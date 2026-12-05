{{-- Card section (an x-portal.card with a title row). Collapsible ones are open on phones by default (phone-open="false" keeps them closed); `open` sets the desktop default.
     Slots: default (body), summary (one line shown while collapsed), action (end side of the header). --}}
@props(['title', 'count' => null, 'collapsible' => false, 'open' => true, 'phoneOpen' => true])
@php($openJs = $phoneOpen ? "{ open: window.matchMedia('(max-width: 1023.98px)').matches || " . ($open ? 'true' : 'false') . ' }' : '{ open: ' . ($open ? 'true' : 'false') . ' }')
<x-portal.card as="section" {{ $attributes->merge($collapsible ? ['x-data' => $openJs] : []) }}>
    @if($collapsible)
        <button type="button" @click="open = !open" :aria-expanded="open.toString()" class="flex w-full items-center gap-3 rounded-2xl text-start outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
            <span class="min-w-0 flex-1">
                <span class="flex items-center gap-2">
                    <span class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</span>
                    @if(!is_null($count))<span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-400">{{ $count }}</span>@endif
                </span>
                @isset($summary)<span x-show="!open" class="mt-1 block truncate text-xs text-gray-500 dark:text-gray-400">{{ $summary }}</span>@endisset
            </span>
            <svg class="size-5 shrink-0 text-gray-400 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div x-show="open" x-transition.opacity class="mt-4">{{ $slot }}</div>
    @else
        <div class="mb-4 flex items-center gap-2">
            <h2 class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h2>
            @if(!is_null($count))<span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-400">{{ $count }}</span>@endif
            @isset($action)<div class="ms-auto">{{ $action }}</div>@endisset
        </div>
        {{ $slot }}
    @endif
</x-portal.card>
