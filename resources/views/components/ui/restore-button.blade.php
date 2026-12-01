@props([
    'label' => null,
    'confirmLabel' => 'تایید بازیابی',
    'cancelLabel' => 'انصراف',
    'pendingLabel' => 'در حال بازیابی...',
    'doneLabel' => 'بازیابی شد',
    'toastMessage' => 'در حال پردازش درخواست بازیابی...',
    'toastTitle' => 'بازیابی داده',
    'timeout' => 4000,
    'size' => 'sm',
])

@php
    $shellSizes = match($size) {
        'lg' => 'h-11 rounded-[22px] p-1 gap-1.5',
        'md' => 'h-10 rounded-[20px] p-1 gap-1',
        'base' => 'h-9 rounded-full p-1 gap-1.5',
        default => 'h-8 rounded-full p-0.5 gap-1',
    };

    $tileSizes = match($size) {
        'lg' => 'size-9',
        'md' => 'size-8',
        'base' => 'size-7',
        default => 'size-7',
    };

    $actionSizes = match($size) {
        'lg' => 'size-8',
        'md' => 'size-7',
        'base' => 'size-6',
        default => 'size-6',
    };

    $iconSizes = match($size) {
        'lg' => 'size-5',
        'md' => 'size-4.5',
        'base' => 'size-4',
        default => 'size-3.5',
    };
@endphp

{{-- Two-stage interactive RestoreButton matching DeleteButton behavior with emerald theme --}}
<div
    x-data="{
        phase: 'idle', // idle | armed | pending | done
        timer: null,
        arm() {
            if (this.phase !== 'idle') return;
            this.phase = 'armed';
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.cancel(), {{ (int) $timeout }});
        },
        cancel() {
            clearTimeout(this.timer);
            this.phase = 'idle';
        },
        confirmRestore($event) {
            clearTimeout(this.timer);
            this.phase = 'pending';

            window.toast?.info($el.dataset.toastMessage, $el.dataset.toastTitle);

            const form = $el.closest('form');
            const hasWireClick = $el.getAttribute('wire:click') || $el.closest('[wire\\:click]');
            const hasConfirmed = $el.hasAttribute('@confirmed') || $el.hasAttribute('x-on:confirmed');

            if (form && !hasWireClick && !hasConfirmed) {
                setTimeout(() => {
                    this.phase = 'done';
                    setTimeout(() => form.submit(), 250);
                }, 300);
            } else if (hasConfirmed) {
                setTimeout(() => {
                    this.phase = 'done';
                    setTimeout(() => {
                        this.$dispatch('confirmed');
                        this.phase = 'idle';
                    }, 350);
                }, 400);
            } else {
                setTimeout(() => {
                    this.phase = 'done';
                    setTimeout(() => this.phase = 'idle', 1000);
                }, 350);
            }
        }
    }"
    @click.outside="cancel()"
    @keydown.escape.window="cancel()"
    data-toast-message="{{ $toastMessage }}"
    data-toast-title="{{ $toastTitle }}"
    {{ $attributes->whereDoesntStartWith('class') }}
    class="relative inline-flex items-center select-none {{ $attributes->get('class') }}"
>
    {{-- Outer Shell Container --}}
    <div
        class="relative inline-flex w-fit items-center bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-xs transition-all duration-200 {{ $shellSizes }}"
        :class="{
            'border-emerald-300 dark:border-emerald-800 ring-2 ring-emerald-500/10 shadow-sm': phase === 'armed',
            'border-emerald-400 dark:border-emerald-700': phase === 'done'
        }"
    >
        {{-- Main Tile Button (Restore Icon / Spinner / Checkmark) --}}
        <button
            type="button"
            @click.stop="phase === 'idle' ? arm() : cancel()"
            :title="phase === 'armed' ? '{{ $cancelLabel }}' : 'بازیابی'"
            aria-label="بازیابی"
            class="relative grid shrink-0 cursor-pointer place-items-center rounded-full transition-all duration-200 active:scale-90 {{ $tileSizes }}"
            :class="{
                'text-emerald-600 hover:text-emerald-700 hover:bg-emerald-50 dark:text-emerald-400 dark:hover:bg-emerald-950/40': phase === 'idle',
                'text-emerald-600 bg-emerald-50 dark:text-emerald-400 dark:bg-emerald-950/60': phase === 'armed',
                'text-emerald-500': phase === 'done'
            }"
        >
            {{-- Lucide rotate-ccw icon --}}
            <svg
                x-show="phase === 'idle' || phase === 'armed'"
                class="{{ $iconSizes }} transition-transform duration-250 ease-out"
                :class="phase === 'armed' ? '-rotate-45 scale-105' : ''"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.8"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
                <path d="M3 3v5h5"/>
            </svg>

            {{-- Pending State Spinner --}}
            <svg
                x-cloak
                x-show="phase === 'pending'"
                class="{{ $iconSizes }} animate-spin text-emerald-600"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M21 12a9 9 0 1 1-6.219-8.56"/>
            </svg>

            {{-- Done State Checkmark --}}
            <svg
                x-cloak
                x-show="phase === 'done'"
                class="{{ $iconSizes }} text-emerald-500"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="2.5"
                stroke-linecap="round"
                stroke-linejoin="round"
            >
                <path d="M5.5 12.6 9.7 17 18.5 7"/>
            </svg>
        </button>

        {{-- Confirmation Pill beside the tile --}}
        <div
            x-cloak
            x-show="phase === 'armed'"
            x-transition:enter="transition cubic-bezier(0.16, 1, 0.3, 1) duration-250"
            x-transition:enter-start="opacity-0 scale-90 -translate-x-1"
            x-transition:enter-end="opacity-100 scale-100 translate-x-0"
            x-transition:leave="transition cubic-bezier(0.16, 1, 0.3, 1) duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-x-0"
            x-transition:leave-end="opacity-0 scale-90 -translate-x-1"
            class="relative flex items-center gap-1 bg-gray-100 dark:bg-gray-700/80 px-1.5 py-0.5 rounded-full"
        >
            {{-- Little pointer triangle facing the tile --}}
            <span
                aria-hidden="true"
                class="pointer-events-none absolute top-1/2 -right-1 h-2.5 w-1.5 -translate-y-1/2 bg-gray-100 dark:bg-gray-700/80 [clip-path:polygon(100%_0,0_50%,100%_100%)]"
            ></span>

            {{-- Confirm Action Button (Emerald checkmark circle) --}}
            <button
                type="button"
                @click.stop="confirmRestore($event)"
                title="{{ $confirmLabel }}"
                aria-label="{{ $confirmLabel }}"
                class="{{ $actionSizes }} rounded-full bg-white dark:bg-gray-800 text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 shadow-xs flex items-center justify-center transition-all duration-150 active:scale-90 cursor-pointer"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5.5 12.6 9.7 17 18.5 7"/>
                </svg>
            </button>

            {{-- Cancel Action Button (Neutral cross circle) --}}
            <button
                type="button"
                @click.stop="cancel()"
                title="{{ $cancelLabel }}"
                aria-label="{{ $cancelLabel }}"
                class="{{ $actionSizes }} rounded-full bg-white dark:bg-gray-800 text-gray-500 hover:text-gray-900 dark:hover:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 shadow-xs flex items-center justify-center transition-all duration-150 active:scale-90 cursor-pointer"
            >
                <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                     stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7.7 7.7 16.3 16.3M16.3 7.7 7.7 16.3"/>
                </svg>
            </button>
        </div>

        @if($label)
            <button
                type="button"
                x-show="phase === 'idle'"
                @click.stop="arm()"
                class="pe-2 ps-0.5 text-xs font-bold text-emerald-700 dark:text-emerald-300 cursor-pointer whitespace-nowrap"
            >{{ $label }}</button>
        @endif
    </div>
</div>
