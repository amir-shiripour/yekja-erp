{{-- HeroUI Modal: a small centred dialog on every screen size (x-portal.sheet is the big bottom sheet). show / close are Alpine expressions
     from the surrounding scope. Slots: default (body), footer (buttons; the first one gets focus). Esc, backdrop and × close it; focus is trapped. --}}
@props(['show', 'close', 'title', 'description' => null, 'id' => 'portal-modal-title', 'size' => 'max-w-sm'])
<div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-[150] grid place-items-center p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}"
     @keydown.escape.window="{{ $show }} && ({{ $close }})">
    <div x-show="{{ $show }}" x-transition.opacity.duration.200ms class="absolute inset-0 bg-black/40 dark:bg-black/60" @click="{{ $close }}" aria-hidden="true"></div>
    <div x-show="{{ $show }}" x-trap.noscroll="{{ $show }}"
         x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 scale-95"
         x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0 scale-95"
         {{ $attributes->class("relative w-full $size rounded-3xl bg-white p-5 text-start shadow-2xl dark:bg-gray-900 dark:shadow-[0_20px_40px_-12px_rgb(0_0_0/.6),0_0_0_1px_rgb(255_255_255/.08)]") }}>
        <div class="flex items-start gap-3">
            <div class="min-w-0 flex-1">
                <h2 id="{{ $id }}" class="text-base font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</h2>
                @if($description)<p class="mt-1 text-xs leading-relaxed text-gray-500 dark:text-gray-400">{{ $description }}</p>@endif
            </div>
            <button type="button" @click="{{ $close }}" aria-label="بستن" class="-me-1 -mt-1 grid size-8 shrink-0 place-items-center rounded-full text-gray-500 transition-colors hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:text-gray-400 dark:hover:bg-gray-800">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        @if($slot->isNotEmpty())<div class="mt-4 text-sm text-gray-700 dark:text-gray-300">{{ $slot }}</div>@endif
        @isset($footer)<div class="mt-5 flex items-center gap-2">{{ $footer }}</div>@endisset
    </div>
</div>
