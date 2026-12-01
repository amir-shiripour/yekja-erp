@props([
    'submitLabel' => 'ذخیره تغییرات',
    'loadingLabel' => 'در حال ذخیره...',
    'submitType' => 'submit',
    'wireClick' => null,
    'wireTarget' => null,
    'alpineLoading' => null,
    'cancelLabel' => 'انصراف و بازگشت',
    'cancelHref' => null,
    'cancelAction' => null,
    'cancelWireClick' => null,
    'variant' => 'indigo', // indigo | emerald | rose | amber
    'sticky' => true,
    'disabled' => false,
    'submitDisabledExpr' => null,
    'showCancel' => true,
])

@php
    $effectiveType = $wireClick ? 'button' : $submitType;
    $effectiveWireTarget = $wireTarget ?? $wireClick;

    $btnColorClasses = match ($variant) {
        'emerald' => 'bg-emerald-600 hover:bg-emerald-700 shadow-emerald-600/20',
        'rose'    => 'bg-rose-600 hover:bg-rose-700 shadow-rose-600/20',
        'amber'   => 'bg-amber-600 hover:bg-amber-700 shadow-amber-600/20',
        default   => 'bg-indigo-600 hover:bg-indigo-700 shadow-indigo-600/20',
    };

    $cancelClasses = 'h-10 inline-flex items-center justify-center gap-1.5 px-4 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors cursor-pointer shrink-0 whitespace-nowrap';

    $combinedDisabledExpr = null;
    if ($alpineLoading && $submitDisabledExpr) {
        $combinedDisabledExpr = "({$alpineLoading}) || ({$submitDisabledExpr})";
    } elseif ($alpineLoading) {
        $combinedDisabledExpr = $alpineLoading;
    } elseif ($submitDisabledExpr) {
        $combinedDisabledExpr = $submitDisabledExpr;
    }
@endphp

<div {{ $attributes->merge([
    'class' => ($sticky ? 'sticky bottom-4 z-20 ' : '') . 'bg-white/95 dark:bg-gray-800/95 backdrop-blur-md p-3.5 sm:p-4 rounded-2xl border border-gray-200/80 dark:border-gray-700/60 shadow-lg flex flex-wrap items-center justify-between gap-3',
]) }}>
    @if(isset($start))
        {{ $start }}
    @elseif($showCancel)
        @if($cancelHref)
            <a href="{{ $cancelHref }}" class="{{ $cancelClasses }}">
                <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ $cancelLabel }}</span>
            </a>
        @elseif($cancelWireClick)
            <button type="button" wire:click="{{ $cancelWireClick }}" class="{{ $cancelClasses }}">
                <span>{{ $cancelLabel }}</span>
            </button>
        @elseif($cancelAction)
            <button type="button" @click="{{ $cancelAction }}" class="{{ $cancelClasses }}">
                <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ $cancelLabel }}</span>
            </button>
        @else
            <button type="button" onclick="window.history.back()" class="{{ $cancelClasses }}">
                <svg class="w-4 h-4 rtl:rotate-180 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ $cancelLabel }}</span>
            </button>
        @endif
    @else
        <div></div>
    @endif

    <div class="flex items-center gap-2.5 flex-1 sm:flex-initial justify-end">
        {{ $slot }}

        <button type="{{ $effectiveType }}"
                @if($wireClick) wire:click="{{ $wireClick }}" @endif
                @if($effectiveWireTarget)
                    wire:loading.attr="disabled"
                    wire:target="{{ $effectiveWireTarget }}"
                @endif
                @if($combinedDisabledExpr) :disabled="{{ $combinedDisabledExpr }}" @endif
                @if($disabled) disabled @endif
                class="flex-1 sm:flex-initial h-10 inline-flex items-center justify-center gap-2 px-6 rounded-xl {{ $btnColorClasses }} disabled:opacity-60 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-black shadow-sm transition-all active:scale-95 cursor-pointer whitespace-nowrap">
            @if($alpineLoading)
                <svg x-show="!({{ $alpineLoading }})" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <svg x-show="{{ $alpineLoading }}" x-cloak class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span x-show="!({{ $alpineLoading }})">{{ $submitLabel }}</span>
                <span x-show="{{ $alpineLoading }}" x-cloak>{{ $loadingLabel }}</span>
            @elseif($effectiveWireTarget)
                <svg wire:loading.remove wire:target="{{ $effectiveWireTarget }}" class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <svg wire:loading wire:target="{{ $effectiveWireTarget }}" class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
                <span wire:loading.remove wire:target="{{ $effectiveWireTarget }}">{{ $submitLabel }}</span>
                <span wire:loading wire:target="{{ $effectiveWireTarget }}">{{ $loadingLabel }}</span>
            @else
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ $submitLabel }}</span>
            @endif
        </button>
    </div>
</div>
