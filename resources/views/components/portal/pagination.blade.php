{{-- HeroUI pagination "with ellipsis": first, last and the current page ±1; a longer gap shows «…». Filters and search stay in the links.
     Default: summary on the start side, «قبلی» 1 2 … 9 «بعدی» on the end side (lists of cards).
     grid: inside x-portal.table's footer, like HeroUI Pro's data grid: compact page circles on the start side, «۱–۱۰ از ۴۰» + «قبلی»/«بعدی» buttons on the end side.
     Renders nothing when there is only one page. --}}
@props(['paginator', 'grid' => false])
@if($paginator->hasPages())
@php
    $p = $paginator->withQueryString();
    $fa = fn ($v) => \Morilog\Jalali\CalendarUtils::convertNumbers((string) $v);
    $current = $p->currentPage();
    $last = $p->lastPage();
    // pages to show: 1, last, current ±1; a gap of exactly one page shows that page instead of «…»
    $keep = collect([1, $last, $current - 1, $current, $current + 1])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
    $items = [];
    foreach ($keep as $i => $n) {
        $prev = $keep[$i - 1] ?? null;
        if ($prev !== null && $n - $prev === 2) $items[] = $prev + 1;
        elseif ($prev !== null && $n - $prev > 2) $items[] = '…';
        $items[] = $n;
    }
    $summary = $fa($p->firstItem()) . '–' . $fa($p->lastItem()) . ' از ' . $fa($p->total());
    $size = $grid ? 'h-7 min-w-7' : 'h-8 min-w-8';
    $link = "$size inline-flex items-center justify-center rounded-full px-1.5 text-xs font-medium tabular-nums text-gray-900 transition-colors hover:bg-gray-100 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:text-gray-100 dark:hover:bg-gray-700";
    $chevPrev = 'M9 5l7 7-7 7'; // RTL: «previous» points right
    $chevNext = 'M15 19l-7-7 7-7';
@endphp
<div {{ $attributes->class(['flex items-center justify-between gap-3', 'px-3 py-2 max-md:px-0 max-md:pt-3' => $grid]) }}>
    @unless($grid)
        <p class="text-xs text-gray-600 dark:text-gray-300">نمایش {{ $summary }}</p>
    @endunless
    <nav aria-label="صفحه‌بندی" @class(['max-md:hidden' => $grid])>
        <ul class="flex items-center gap-1">
            <li>
                @if($p->onFirstPage())
                    <span class="{{ $link }} gap-1 opacity-40 hover:bg-transparent" aria-disabled="true">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $chevPrev }}"/></svg>
                        @if($grid)<span class="sr-only">قبلی</span>@else<span class="max-sm:sr-only">قبلی</span>@endif
                    </span>
                @else
                    <a href="{{ $p->previousPageUrl() }}" rel="prev" class="{{ $link }} gap-1">
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $chevPrev }}"/></svg>
                        @if($grid)<span class="sr-only">قبلی</span>@else<span class="max-sm:sr-only">قبلی</span>@endif
                    </a>
                @endif
            </li>
            @foreach($items as $item)
                <li>
                    @if($item === '…')
                        <span class="{{ $size }} inline-flex items-center justify-center text-xs text-gray-500 dark:text-gray-400" aria-hidden="true">…</span>
                    @elseif($item === $current)
                        <span @class([$link, 'bg-white shadow-(--portal-shadow) dark:bg-gray-700' => $grid, 'bg-gray-100 dark:bg-gray-800' => !$grid]) aria-current="page">{{ $fa($item) }}</span>
                    @else
                        <a href="{{ $p->url($item) }}" class="{{ $link }}" aria-label="صفحه {{ $fa($item) }}">{{ $fa($item) }}</a>
                    @endif
                </li>
            @endforeach
            <li>
                @if($p->hasMorePages())
                    <a href="{{ $p->nextPageUrl() }}" rel="next" class="{{ $link }} gap-1">
                        @if($grid)<span class="sr-only">بعدی</span>@else<span class="max-sm:sr-only">بعدی</span>@endif
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $chevNext }}"/></svg>
                    </a>
                @else
                    <span class="{{ $link }} gap-1 opacity-40 hover:bg-transparent" aria-disabled="true">
                        @if($grid)<span class="sr-only">بعدی</span>@else<span class="max-sm:sr-only">بعدی</span>@endif
                        <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $chevNext }}"/></svg>
                    </span>
                @endif
            </li>
        </ul>
    </nav>
    @if($grid)
        <div class="flex items-center gap-3 max-md:w-full max-md:justify-between">
            <p class="text-xs text-gray-600 tabular-nums dark:text-gray-300">{{ $summary }}</p>
            <div class="flex gap-2">
                @if($p->onFirstPage())
                    <x-portal.button variant="surface" size="sm" class="max-md:text-xs" disabled>قبلی</x-portal.button>
                @else
                    <x-portal.button variant="surface" size="sm" class="max-md:text-xs" :href="$p->previousPageUrl()" rel="prev">قبلی</x-portal.button>
                @endif
                @if($p->hasMorePages())
                    <x-portal.button variant="surface" size="sm" class="max-md:text-xs" :href="$p->nextPageUrl()" rel="next">بعدی</x-portal.button>
                @else
                    <x-portal.button variant="surface" size="sm" class="max-md:text-xs" disabled>بعدی</x-portal.button>
                @endif
            </div>
        </div>
    @endif
</div>
@endif
