@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'neutral', // neutral | indigo | emerald | amber | rose | sky
    'size' => 'sm', // sm | md
    'label' => null,
    'responsive' => false,
    'title' => null,
    'target' => null,
    'rel' => null,
    'confirmTitle' => null,
    'confirmMessage' => null,
    'confirmVariant' => 'warning',
    'toastMessage' => null,
    'toastType' => 'info',
])

@php
    $isIconOnly = empty($label);

    $sizeClasses = match($size) {
        'md' => $isIconOnly
            ? 'size-9 rounded-full'
            : ($responsive ? 'w-9 h-9 p-0 sm:w-auto sm:h-9 sm:px-3.5 text-xs rounded-full sm:gap-1.5' : 'h-9 px-3.5 text-xs rounded-full gap-1.5'),
        default => $isIconOnly
            ? 'size-8 rounded-full'
            : ($responsive ? 'w-8 h-8 p-0 sm:w-auto sm:h-8 sm:px-3 text-xs rounded-full sm:gap-1.5' : 'h-8 px-3 text-xs rounded-full gap-1.5'),
    };

    $variantClasses = match($variant) {
        'indigo'  => 'text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-950/50 hover:border-indigo-200 dark:hover:border-indigo-800/60',
        'emerald' => 'text-emerald-600 dark:text-emerald-400 hover:bg-emerald-50 dark:hover:bg-emerald-950/50 hover:border-emerald-200 dark:hover:border-emerald-800/60',
        'amber'   => 'text-amber-600 dark:text-amber-400 hover:bg-amber-50 dark:hover:bg-amber-950/50 hover:border-amber-200 dark:hover:border-amber-800/60',
        'rose'    => 'text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/50 hover:border-rose-200 dark:hover:border-rose-800/60',
        'sky'     => 'text-sky-600 dark:text-sky-400 hover:bg-sky-50 dark:hover:bg-sky-950/50 hover:border-sky-200 dark:hover:border-sky-800/60',
        default   => 'text-gray-600 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-gray-100 dark:hover:bg-gray-700',
    };

    $baseClasses = "inline-flex items-center justify-center font-bold bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xs transition-all duration-150 active:scale-95 shrink-0 cursor-pointer select-none whitespace-nowrap {$sizeClasses} {$variantClasses}";
@endphp

@if($href)
    <a href="{{ $href }}"
       @if($target) target="{{ $target }}" @endif
       @if($rel) rel="{{ $rel }}" @endif
       @if($title || $label) title="{{ $title ?? $label }}" aria-label="{{ $title ?? $label }}" @endif
       @if($toastMessage)
           onclick="if (window.toast) { window.toast['{{ $toastType }}'](@js($toastMessage)); }"
        @endif
        {{ $attributes->merge(['class' => $baseClasses]) }}>
        <span class="inline-flex items-center justify-center [&>svg]:w-4 [&>svg]:h-4 shrink-0">
            {{ $slot }}
        </span>
        @if(!$isIconOnly)
            <span @if($responsive) class="hidden sm:inline" @endif>{{ $label }}</span>
        @endif
    </a>
@else
    <button type="{{ $type }}"
            @if($title || $label) title="{{ $title ?? $label }}" aria-label="{{ $title ?? $label }}" @endif
            @if($confirmMessage)
                x-on:click.prevent="
                    if (typeof window.uiConfirm === 'function') {
                        window.uiConfirm({
                            title: @js($confirmTitle ?? 'تایید عملیات'),
                            message: @js($confirmMessage),
                            variant: @js($confirmVariant),
                        }).then((ok) => {
                            if (ok) {
                                @if($toastMessage) window.toast?.['{{ $toastType }}'](@js($toastMessage)); @endif
                                $el.dispatchEvent(new CustomEvent('confirmed', { bubbles: true }));
                                const form = $el.closest('form');
                                if (form) form.submit();
                            }
                        });
                    }
                "
            @elseif($toastMessage)
                x-on:click="window.toast?.['{{ $toastType }}'](@js($toastMessage))"
        @endif
        {{ $attributes->merge(['class' => $baseClasses]) }}>
        <span class="inline-flex items-center justify-center [&>svg]:w-4 [&>svg]:h-4 shrink-0">
            {{ $slot }}
        </span>
        @if(!$isIconOnly)
            <span @if($responsive) class="hidden sm:inline" @endif>{{ $label }}</span>
        @endif
    </button>
@endif
