@props([
    'label' => '',
    'value' => '۰',
    'unit' => null,
    'subtitle' => null,
    'variant' => 'default', // default, indigo, blue, sky, emerald, amber, rose, purple, teal
    'valueClass' => null,
])

@php
    $styles = match ($variant) {
        'indigo' => [
            'value' => 'text-indigo-600 dark:text-indigo-400',
            'icon'  => 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400',
        ],
        'blue', 'sky' => [
            'value' => 'text-blue-600 dark:text-blue-400',
            'icon'  => 'bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400',
        ],
        'emerald', 'success' => [
            'value' => 'text-emerald-600 dark:text-emerald-400',
            'icon'  => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400',
        ],
        'amber', 'warning' => [
            'value' => 'text-amber-600 dark:text-amber-400',
            'icon'  => 'bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400',
        ],
        'rose', 'danger' => [
            'value' => 'text-rose-600 dark:text-rose-400',
            'icon'  => 'bg-rose-50 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400',
        ],
        'purple' => [
            'value' => 'text-purple-600 dark:text-purple-400',
            'icon'  => 'bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400',
        ],
        'teal' => [
            'value' => 'text-teal-600 dark:text-teal-400',
            'icon'  => 'bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400',
        ],
        default => [
            'value' => 'text-gray-900 dark:text-white',
            'icon'  => 'bg-indigo-50 dark:bg-indigo-950/60 text-indigo-600 dark:text-indigo-400',
        ],
    };

    $valClass = $valueClass ?: $styles['value'];
@endphp

<div {{ $attributes->merge([
    'class' => 'bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 flex items-center justify-between gap-3 max-sm:flex-col-reverse max-sm:justify-center max-sm:text-center shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5'
]) }}>
    {{-- mobile: icon on top, then value, then label, centred --}}
    <div class="min-w-0 flex-1 max-sm:flex-none max-sm:w-full max-sm:flex max-sm:flex-col">
        <span class="text-xs font-bold text-gray-400 dark:text-gray-400 block leading-snug max-sm:order-2 max-sm:mt-1">{{ $label }}</span>

        <div class="mt-1.5 flex flex-wrap items-baseline gap-1.5 max-sm:order-1 max-sm:mt-0 max-sm:justify-center">
            <p class="text-xl sm:text-2xl font-black {{ $valClass }} tabular-nums leading-tight">{{ $value }}</p>
            @if($unit)
                <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500">{{ $unit }}</span>
            @endif
        </div>

        @if($subtitle)
            <span class="mt-1 block text-[11px] text-gray-400 dark:text-gray-500 truncate max-sm:order-3">{{ $subtitle }}</span>
        @endif

        @isset($extra)
            <div class="mt-2 max-sm:order-4">
                {{ $extra }}
            </div>
        @endisset
    </div>

    @isset($icon)
        <div class="w-11 h-11 rounded-2xl {{ $styles['icon'] }} flex items-center justify-center shrink-0 shadow-2xs">
            {{ $icon }}
        </div>
    @endisset
</div>
