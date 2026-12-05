{{-- Header of every dashboard card. Pass: title, more (url), count (optional) --}}
<div class="mb-4 flex items-center gap-3 lg:mb-5">
    <h2 class="min-w-0 flex-1 text-[15px] font-bold text-gray-900 dark:text-gray-100">{{ $title }}</h2>
    @isset($count)
        <span class="rounded-full bg-white/70 px-2.5 py-0.5 text-xs font-semibold text-gray-600 dark:text-gray-300">{{ \Morilog\Jalali\CalendarUtils::convertNumbers($count) }}</span>
    @endisset
    <a href="{{ $more }}" aria-label="مشاهده همه: {{ $title }}"
       class="grid size-8 md:size-9 shrink-0 place-items-center rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 transition-colors hover:bg-(--portal-primary) hover:text-white focus-visible:ring-2 focus-visible:ring-(--portal-primary) focus-visible:ring-offset-2">
        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7m0 0h8M7 7v8"/></svg>
    </a>
</div>
