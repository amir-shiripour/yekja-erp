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
    'class' => 'bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 p-4 sm:p-5 flex items-center justify-between gap-3 shadow-xs hover:shadow-md transition-all duration-200 hover:-translate-y-0.5'
]) }}>
    <div class="min-w-0 flex-1">
        <span class="text-xs font-bold text-gray-400 dark:text-gray-400 block truncate">{{ $label }}</span>

        <div class="mt-1.5 flex flex-wrap items-baseline gap-1.5">
            <p class="text-xl sm:text-2xl font-black {{ $valClass }} tabular-nums leading-tight">{{ $value }}</p>
            @if($unit)
                <span class="text-[11px] font-bold text-gray-400 dark:text-gray-500">{{ $unit }}</span>
            @endif
        </div>

        @if($subtitle)
            <span class="mt-1 block text-[11px] text-gray-400 dark:text-gray-500 truncate">{{ $subtitle }}</span>
        @endif

        @isset($extra)
            <div class="mt-2">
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
