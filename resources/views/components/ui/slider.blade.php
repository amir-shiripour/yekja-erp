@props([
    'id' => null,
    'name' => null,          // posted via a hidden input, so the exact value (not the step-snapped one) is sent
    'model' => null,         // Alpine expression to bind (e.g. "defaultTaxRate"); without it the slider keeps its own state
    'value' => null,
    'min' => 0,
    'max' => 100,
    'step' => 1,
    'suffix' => '',
    'color' => 'indigo',
    'marks' => [],           // [value => label]
    'editable' => false,     // small number box next to the track for exact values
    'inputStep' => null,
    'label' => 'مقدار',
])

@php
    $expr = $model ?: 'sliderVal';
    $initial = old($name, $value ?? $min);
    $span = max((float) $max - (float) $min, 0.000001);

    // full class strings so Tailwind can see them
    [$fill, $thumb] = match ($color) {
        'emerald', 'success' => ['bg-emerald-500', '[&::-webkit-slider-thumb]:border-emerald-500 [&::-moz-range-thumb]:border-emerald-500 focus-visible:[&::-webkit-slider-thumb]:ring-emerald-500/25'],
        'rose', 'danger'     => ['bg-rose-500', '[&::-webkit-slider-thumb]:border-rose-500 [&::-moz-range-thumb]:border-rose-500 focus-visible:[&::-webkit-slider-thumb]:ring-rose-500/25'],
        'amber', 'warning'   => ['bg-amber-500', '[&::-webkit-slider-thumb]:border-amber-500 [&::-moz-range-thumb]:border-amber-500 focus-visible:[&::-webkit-slider-thumb]:ring-amber-500/25'],
        default              => ['bg-indigo-500', '[&::-webkit-slider-thumb]:border-indigo-500 [&::-moz-range-thumb]:border-indigo-500 focus-visible:[&::-webkit-slider-thumb]:ring-indigo-500/25'],
    };
    $pct = "Math.min(100, Math.max(0, ((Number({$expr}) || 0) - ({$min})) / {$span} * 100))";
@endphp

<div
    @unless($model) x-data="{ sliderVal: @js((float) $initial) }" @endunless
    {{ $attributes->merge(['class' => 'flex items-center gap-3']) }}
>
    @if($name)
        <input type="hidden" name="{{ $name }}" :value="{{ $expr }}">
    @endif

    <div class="relative flex-1 min-w-0 {{ count($marks) ? 'pb-5' : '' }}">
        <div class="relative h-5 flex items-center">
            {{-- track --}}
            <div class="absolute inset-x-0 h-1.5 rounded-full bg-gray-200 dark:bg-gray-700 overflow-hidden">
                <div class="absolute inset-y-0 start-0 {{ $fill }} rounded-full" :style="'width:' + {{ $pct }} + '%'"></div>
            </div>
            {{-- native range: keyboard + screen reader support; only its thumb is visible --}}
            <input type="range"
                   @if($id) id="{{ $id }}" @endif
                   min="{{ $min }}" max="{{ $max }}" step="{{ $step }}"
                   x-model.number="{{ $expr }}"
                   aria-label="{{ $label }}"
                   class="relative w-full h-5 appearance-none bg-transparent cursor-pointer focus:outline-none
                          [&::-webkit-slider-runnable-track]:bg-transparent [&::-moz-range-track]:bg-transparent
                          [&::-webkit-slider-thumb]:appearance-none [&::-webkit-slider-thumb]:w-5 [&::-webkit-slider-thumb]:h-5 [&::-webkit-slider-thumb]:rounded-full [&::-webkit-slider-thumb]:bg-white [&::-webkit-slider-thumb]:border-2 [&::-webkit-slider-thumb]:shadow-md [&::-webkit-slider-thumb]:transition-transform active:[&::-webkit-slider-thumb]:scale-110 focus-visible:[&::-webkit-slider-thumb]:ring-4 {{ $thumb }}
                          [&::-moz-range-thumb]:w-4 [&::-moz-range-thumb]:h-4 [&::-moz-range-thumb]:rounded-full [&::-moz-range-thumb]:bg-white [&::-moz-range-thumb]:border-2 [&::-moz-range-thumb]:shadow-md">
        </div>

        @if(count($marks))
            <div class="absolute inset-x-2.5 bottom-0 h-4 pointer-events-none">
                @foreach($marks as $markVal => $markLabel)
                    @php $p = min(100, max(0, ((float) $markVal - (float) $min) / $span * 100)); @endphp
                    <span class="absolute top-0 -translate-x-1/2 rtl:translate-x-1/2 text-[10px] font-medium text-gray-400 dark:text-gray-500 whitespace-nowrap"
                          style="inset-inline-start: {{ $p }}%">{{ $markLabel }}</span>
                @endforeach
            </div>
        @endif
    </div>

    @if($editable)
        <div class="relative shrink-0 {{ count($marks) ? '-mt-5' : '' }}">
            <input type="number" min="{{ $min }}" max="{{ $max }}" step="{{ $inputStep ?? $step }}"
                   x-model.number="{{ $expr }}"
                   aria-label="{{ $label }}"
                   class="w-20 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 py-1.5 ps-2 {{ $suffix ? 'pe-6' : 'pe-2' }} text-xs font-bold text-center text-gray-900 dark:text-gray-100 dir-ltr focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/15 [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">
            @if($suffix)
                <span class="absolute end-2 top-1/2 -translate-y-1/2 text-[11px] font-bold text-gray-400 pointer-events-none">{{ $suffix }}</span>
            @endif
        </div>
    @else
        <span class="shrink-0 min-w-10 text-end text-xs font-black text-gray-700 dark:text-gray-200 {{ count($marks) ? '-mt-5' : '' }}"
              x-text="(Number({{ $expr }}) || 0).toLocaleString('fa-IR') + @js($suffix)"></span>
    @endif
</div>
