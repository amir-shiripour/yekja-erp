{{--
    Generic Alpine modal: dim backdrop + centred card on desktop, bottom sheet on mobile.
    The parent scope owns the state; this component only draws the frame.

    <x-ui.modal show="isOpen" close="isOpen = false" max-width="max-w-lg" panel-class="text-center">
        ...content...
    </x-ui.modal>

    Extra attributes (id, x-data, role, aria-*, @keydown...) land on the root element.
--}}
@props([
    'show',                       // Alpine expression that controls visibility
    'close' => null,              // Alpine expression run on backdrop click (omit to disable)
    'maxWidth' => 'max-w-md',     // desktop width of the card
    'zIndex' => 'z-[9999]',
    'panelClass' => '',           // extra classes for the card (text alignment etc.)
])

<div x-show="{{ $show }}"
     x-cloak
     {{ $attributes->merge(['class' => "fixed inset-0 {$zIndex} overflow-y-auto scrollbar-thin", 'style' => 'display: none;']) }}
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0">
    <div class="flex items-end sm:items-center justify-center min-h-dvh w-full p-0 sm:p-4">
        <div class="fixed inset-0 bg-gray-900/60 backdrop-blur-xs"
             aria-hidden="true"
             @if($close) @click="{{ $close }}" @endif></div>

        {{-- Mobile: pinned to the bottom edge (fixed, so 100vh vs visible viewport doesn't matter) --}}
        <div x-show="{{ $show }}"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
             x-transition:enter-end="translate-y-0 sm:opacity-100 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-y-0 sm:opacity-100 sm:scale-100"
             x-transition:leave-end="translate-y-full sm:translate-y-0 sm:opacity-0 sm:scale-95"
             class="max-sm:fixed max-sm:inset-x-0 max-sm:bottom-0 max-sm:max-w-none sm:relative z-10 w-full {{ $maxWidth }} max-h-[90vh] overflow-y-auto scrollbar-thin bg-white dark:bg-gray-800 rounded-t-3xl sm:rounded-2xl shadow-2xl border border-gray-100 dark:border-gray-700 p-5 sm:p-6 space-y-4 {{ $panelClass }}">
            {{ $slot }}
        </div>
    </div>
</div>
