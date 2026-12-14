{{--
    Multi-select filter chips styled as <x-ui.badge dot>. The parent Alpine scope owns the array of active values.
    No chip active = show everything (the parent decides). Active chips get a stronger tint and an × on the end.
    Scrolls sideways with a thin scrollbar when it doesn't fit.

    <div x-data="{ statuses: [] }">
        <x-ui.filter-chips model="statuses" :options="['signed' => ['label' => 'امضا شده', 'variant' => 'emerald']]"/>
    </div>
--}}
@props(['model', 'options' => []])

@php
    $active = [
        'emerald' => 'bg-emerald-100! border-emerald-300! dark:bg-emerald-900/60! dark:border-emerald-700!',
        'amber' => 'bg-amber-100! border-amber-300! dark:bg-amber-900/60! dark:border-amber-700!',
        'rose' => 'bg-rose-100! border-rose-300! dark:bg-rose-900/60! dark:border-rose-700!',
        'sky' => 'bg-sky-100! border-sky-300! dark:bg-sky-900/60! dark:border-sky-700!',
        'purple' => 'bg-purple-100! border-purple-300! dark:bg-purple-900/60! dark:border-purple-700!',
        'gray' => 'bg-gray-200! border-gray-300! dark:bg-gray-700! dark:border-gray-600!',
        'indigo' => 'bg-indigo-100! border-indigo-300! dark:bg-indigo-900/60! dark:border-indigo-700!',
    ];
@endphp

<div role="group" {{ $attributes->class('flex items-center gap-2 overflow-x-auto pb-1 [scrollbar-width:thin] [&::-webkit-scrollbar]:h-1 [&::-webkit-scrollbar-thumb]:rounded-full [&::-webkit-scrollbar-thumb]:bg-gray-200 dark:[&::-webkit-scrollbar-thumb]:bg-gray-700') }}>
    @foreach($options as $value => $opt)
        @php
            $variant = in_array($opt['variant'] ?? 'indigo', ['slate', 'neutral', 'secondary', 'subtle'], true) ? 'gray' : ($opt['variant'] ?? 'indigo');
            $on = "{$model}.includes(" . \Illuminate\Support\Js::from((string) $value) . ')';
        @endphp
        <button type="button" class="shrink-0 cursor-pointer rounded-xl focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                x-bind:aria-pressed="({{ $on }}).toString()"
                x-on:click="{{ $model }} = {{ $on }} ? {{ $model }}.filter(v => v !== {{ \Illuminate\Support\Js::from((string) $value) }}) : [...{{ $model }}, {{ \Illuminate\Support\Js::from((string) $value) }}]">
            <x-ui.badge :variant="$variant" size="md" dot x-bind:class="({{ $on }}) && '{{ $active[$variant] ?? $active['indigo'] }}'">
                {{ $opt['label'] }}
                <svg x-show="{{ $on }}" x-cloak class="inline size-3 ms-1 -me-0.5 align-[-2px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </x-ui.badge>
        </button>
    @endforeach
</div>
