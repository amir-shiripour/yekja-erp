{{-- One label/value. Default: a row; put several inside <dl class="divide-y divide-gray-100 dark:divide-gray-800">.
     stacked="lg": a row on phones (put them in <dl class="divide-y … lg:grid lg:divide-y-0">), an outlined block on desktop.
     stacked: a small block, label on top and value under it, for grids (<dl class="grid grid-cols-2 gap-2.5">), so label and value stay close on wide cards.
     copy = text to copy (tiny button). --}}
@props(['label', 'ltr' => false, 'copy' => null, 'stacked' => false])
@if($stacked === 'lg')
<div {{ $attributes->class('rounded-xl flex min-w-0 items-center justify-between gap-4 py-1.5 md:py-2.5 text-xs lg:text-sm lg:block lg:rounded-2xl px-3.5 py-3 bg-gray-50 dark:bg-gray-800') }}>
    <dt class="text-gray-500 text-xs lg:text-sm dark:text-gray-400">{{ $label }}</dt>
    <dd class="flex min-w-0 items-center gap-2 text-[13px] md:text-base font-medium text-gray-900 lg:mt-3 dark:text-gray-100">
        <span class="truncate" @if($ltr) dir="ltr" @endif>{{ $slot }}</span>
        @if(filled($copy))<x-portal.copy :text="$copy" :label="'کپی ' . $label" />@endif
    </dd>
</div>
@elseif($stacked)
<div {{ $attributes->class('min-w-0 rounded-2xl bg-gray-50 px-3.5 py-3 dark:bg-gray-800') }}>
    <dt class="text-xs lg:text-sm text-gray-500 dark:text-gray-400">{{ $label }}</dt>
    <dd class="mt-3 flex min-w-0 items-center gap-2 text-[13px] md:text-base font-medium text-gray-900 dark:text-gray-100">
        <span class="truncate" @if($ltr) dir="ltr" @endif>{{ $slot }}</span>
        @if(filled($copy))<x-portal.copy :text="$copy" :label="'کپی ' . $label" />@endif
    </dd>
</div>
@else
<div {{ $attributes->class('flex items-center justify-between gap-4 py-2.5 text-xs') }}>
    <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
    <dd class="flex min-w-0 items-center gap-2 text-[13px] md:text-sm font-medium text-gray-900 dark:text-gray-100">
        <span class="truncate" @if($ltr) dir="ltr" @endif>{{ $slot }}</span>
        @if(filled($copy))<x-portal.copy :text="$copy" :label="'کپی ' . $label" />@endif
    </dd>
</div>
@endif
