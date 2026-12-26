{{--
    Legend row (dot + name on the right, value + percent on the left; wraps on narrow cards). Use inside x-ui.show-more.
    <x-ui.legend-row :color="$f['color']" :label="$f['name']" :value="'۷ سامانه'" percent="(۹.۵٪)" :extra="$loop->index >= 6" />
    A slot replaces the value side.
--}}
@props(['color', 'label', 'value' => null, 'percent' => null, 'percentClass' => 'text-indigo-600 dark:text-indigo-400', 'percentColor' => null, 'extra' => false])
<div @if($extra) x-show="more" x-collapse @endif
    {{ $attributes->class('flex flex-wrap items-center justify-between gap-x-2 gap-y-2 text-xs font-bold p-2.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 border border-gray-100/80 dark:border-gray-800/60') }}>
    <div class="flex items-center gap-2 min-w-0">
        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $color }};"></span>
        <span class="text-gray-700 dark:text-gray-300 min-w-0 break-words" title="{{ $label }}">{{ $label }}</span>
    </div>
    @if($slot->isNotEmpty())
        {{ $slot }}
    @else
        <div class="flex items-center gap-2 shrink-0 whitespace-nowrap ms-auto">
            <span class="text-gray-900 dark:text-white tabular-nums font-black">{{ $value }}</span>
            @if($percent !== null)
                <span class="font-bold tabular-nums text-xs {{ $percentClass }}" @if($percentColor) style="color: {{ $percentColor }};" @endif>{{ $percent }}</span>
            @endif
        </div>
    @endif
</div>
