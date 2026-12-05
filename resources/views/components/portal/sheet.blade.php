{{-- Bottom sheet on phones, centred dialog on desktop. show / close are Alpine expressions from the page's own component.
     Put the scrolling body (class "min-h-0 flex-1 overflow-y-auto px-5") and the footer in the slot, so a <form> can wrap both. --}}
@props(['show', 'close', 'title', 'subtitle' => null, 'id' => 'portal-sheet-title'])
<div x-show="{{ $show }}" x-cloak class="relative z-[150]" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}" @keydown.escape.window="{{ $show }} && ({{ $close }})">
    <div x-show="{{ $show }}" x-transition.opacity.duration.200ms class="fixed inset-0 bg-black/40 dark:bg-black/60" @click="{{ $close }}" aria-hidden="true"></div>
    <div x-show="{{ $show }}" x-trap.noautofocus="{{ $show }}"
         x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="opacity-0 max-lg:translate-y-10 lg:scale-95"
         x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="opacity-0 max-lg:translate-y-10 lg:scale-95"
         {{ $attributes->class('overflow-hidden fixed inset-x-0 bottom-0 flex max-h-[92dvh] flex-col rounded-t-[28px] bg-white text-start shadow-2xl lg:inset-x-auto lg:bottom-auto lg:top-1/2 lg:left-1/2 lg:max-h-[88vh] lg:w-full lg:max-w-lg lg:-translate-x-1/2 lg:-translate-y-1/2 lg:rounded-[28px] dark:bg-gray-900') }}>
        <div class="mx-auto mt-2.5 h-1.5 w-10 shrink-0 rounded-full bg-gray-200 lg:hidden dark:bg-gray-700" aria-hidden="true"></div>
        <div class="flex shrink-0 items-start gap-3 px-5 pt-4 pb-3 lg:pt-6">
            <div class="min-w-0 flex-1">
                <h2 id="{{ $id }}" class="text-lg font-semibold mb-3 text-gray-900 dark:text-gray-100">{{ $title }}</h2>
                @if($subtitle)<p class="text-xs mb-4 text-gray-500 dark:text-gray-400">{{ $subtitle }}</p>@endif
            </div>
            <button type="button" @click="{{ $close }}" aria-label="بستن" class="grid size-9 shrink-0 place-items-center rounded-full bg-gray-100 text-gray-500 transition-colors hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 focus-visible:ring-2 focus-visible:ring-(--portal-primary)">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        {{ $slot }}
    </div>
</div>
