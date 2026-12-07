@props([
    'id' => null,
    'name' => null,
    'nameExpr' => null,
    'value' => null,
    'valueExpr' => null,
    'label' => null,
    'labelExpr' => null,
    'description' => null,
    'checked' => false,
    'checkedExpr' => null,
    'disabled' => false,
    'color' => 'indigo', // indigo | violet | emerald | rose
    'size' => 'md', // sm | md
    'card' => false,
])

@once
    <style>
        .ui-cb-input:checked + .ui-cb-box.ui-cb-indigo {
            background-color: #4f46e5;
            border-color: #4f46e5;
        }
        .ui-cb-input:checked + .ui-cb-box.ui-cb-violet {
            background-color: #7c3aed;
            border-color: #7c3aed;
        }
        .ui-cb-input:checked + .ui-cb-box.ui-cb-emerald {
            background-color: #059669;
            border-color: #059669;
        }
        .ui-cb-input:checked + .ui-cb-box.ui-cb-rose {
            background-color: #e11d48;
            border-color: #e11d48;
        }
        .ui-cb-box svg {
            opacity: 0;
            transform: scale(0.75);
            transition: opacity .15s ease, transform .15s ease;
        }
        .ui-cb-input:checked + .ui-cb-box svg {
            opacity: 1;
            transform: scale(1);
        }
    </style>
@endonce

@php
    $boxSize = match($size) {
        'sm' => 'w-4 h-4 rounded-md',
        default => 'w-5 h-5 rounded-lg',
    };

    $iconSize = match($size) {
        'sm' => 'w-3 h-3',
        default => 'w-3.5 h-3.5',
    };

    $colorClass = match($color) {
        'violet'  => 'ui-cb-violet',
        'emerald' => 'ui-cb-emerald',
        'rose'    => 'ui-cb-rose',
        default   => 'ui-cb-indigo',
    };

    $wrapperClasses = $card
        ? 'flex items-center gap-2.5 px-3 py-2.5 rounded-xl border border-gray-200/80 dark:border-gray-700/70 bg-white dark:bg-gray-800/80 hover:border-indigo-300 dark:hover:border-indigo-700 transition-colors'
        : 'inline-flex items-center gap-2.5';
@endphp

<label class="{{ $wrapperClasses }} {{ $disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer' }} select-none">
    <input
        type="checkbox"
        @if($id) id="{{ $id }}" @endif
        @if($nameExpr) :name="{{ $nameExpr }}" @elseif($name) name="{{ $name }}" @endif
        @if($valueExpr) :value="{{ $valueExpr }}" @elseif(!is_null($value)) value="{{ $value }}" @endif
        @if($checkedExpr) :checked="{{ $checkedExpr }}" @elseif($checked) checked @endif
        @if($disabled) disabled @endif
        {{ $attributes->merge(['class' => 'sr-only ui-cb-input']) }}
    >
    <span class="ui-cb-box {{ $colorClass }} {{ $boxSize }} border-2 border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-900 text-white flex items-center justify-center shrink-0 transition-colors">
        <svg class="{{ $iconSize }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
        </svg>
    </span>

    @if($label || $labelExpr || $description || $slot->isNotEmpty())
        <div class="min-w-0 flex-1">
            @if($labelExpr)
                <span class="block text-xs font-bold text-gray-800 dark:text-gray-200 leading-snug" x-text="{{ $labelExpr }}"></span>
            @elseif($label)
                <span class="block text-xs font-bold text-gray-800 dark:text-gray-200 leading-snug">{{ $label }}</span>
            @endif
            @if($description)
                <span class="block text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{{ $description }}</span>
            @endif
            {{ $slot }}
        </div>
    @endif
</label>
