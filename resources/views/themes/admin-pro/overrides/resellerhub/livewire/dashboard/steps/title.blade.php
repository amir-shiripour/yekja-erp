{{-- icon + name of a step --}}
<div class="flex flex-wrap items-center gap-x-2 gap-y-1 min-w-0">
    <div class="flex items-start gap-1.5 sm:gap-2 min-w-0">
        <svg class="size-4.5 sm:size-6 shrink-0 mt-[3px] sm:mt-1 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $c['icon'] }}"/></svg>
        <h3 class="text-sm sm:text-lg font-black text-gray-900 dark:text-white leading-6 sm:leading-8 wrap-anywhere">{{ $c['title'] }}</h3>
    </div>
    @if($c['optional'])
        <x-ui.badge variant="secondary">اختیاری</x-ui.badge>
    @endif
</div>
