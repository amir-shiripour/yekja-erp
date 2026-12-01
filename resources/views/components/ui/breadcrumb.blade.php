@props([
    'items' => [],
    'showHome' => true,
    'homeLabel' => 'پیشخوان',
    'homeHref' => null,
])

@php
    $resolvedHomeHref = $homeHref ?? (\Illuminate\Support\Facades\Route::has('user.dashboard') ? route('user.dashboard') : '#');

    $normalizedItems = collect($items)
        ->map(function ($item) {
            if (is_string($item)) {
                return [
                    'label'   => $item,
                    'href'    => null,
                    'title'   => null,
                    'active'  => false,
                    'is_home' => false,
                ];
            }

            return [
                'label'   => (string) ($item['label'] ?? ''),
                'href'    => $item['href'] ?? null,
                'title'   => $item['title'] ?? null,
                'active'  => (bool) ($item['active'] ?? false),
                'is_home' => (bool) ($item['is_home'] ?? false),
            ];
        })
        ->filter(fn ($item) => $item['label'] !== '')
        ->values();

    if ($showHome && ($normalizedItems->isEmpty() || $normalizedItems->first()['label'] !== $homeLabel)) {
        $normalizedItems->prepend([
            'label'   => $homeLabel,
            'href'    => $resolvedHomeHref,
            'active'  => false,
            'is_home' => true,
        ]);
    } elseif ($showHome && $normalizedItems->isNotEmpty() && $normalizedItems->first()['label'] === $homeLabel) {
        $first = $normalizedItems->first();
        $first['is_home'] = true;
        $first['href'] = $first['href'] ?: $resolvedHomeHref;
        $normalizedItems = $normalizedItems->put(0, $first)->values();
    }

    $lastIndex = $normalizedItems->count() - 1;
@endphp

@if($normalizedItems->isNotEmpty())
    <nav aria-label="مسیر راهنما" {{ $attributes->merge(['class' => 'flex items-center min-w-0']) }}>
        <ol class="flex flex-wrap items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs font-bold text-gray-400 dark:text-gray-500 min-w-0">
            @foreach($normalizedItems as $index => $item)
                @php
                    $isCurrent = $item['active'] || $index === $lastIndex || empty($item['href']);
                @endphp

                @if($index > 0)
                    <li aria-hidden="true" class="flex items-center shrink-0">
                        <svg class="w-3 h-3 sm:w-3.5 sm:h-3.5 rtl:rotate-180 text-gray-300 dark:text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                        </svg>
                    </li>
                @endif

                <li class="inline-flex items-center min-w-0">
                    @if($isCurrent)
                        <span aria-current="page"
                              @if(!empty($item['title'])) title="{{ $item['title'] }}" @endif
                              class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-indigo-50/80 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 font-black truncate max-w-[180px] sm:max-w-xs">
                            @if($item['is_home'])
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                            @endif
                            <span class="truncate">{{ $item['label'] }}</span>
                        </span>
                    @else
                        <a href="{{ $item['href'] }}"
                           class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-lg hover:bg-indigo-50/70 dark:hover:bg-indigo-950/40 hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors truncate max-w-[140px] sm:max-w-[220px]">
                            @if($item['is_home'])
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                                </svg>
                            @endif
                            <span class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endif
                </li>
            @endforeach
        </ol>
    </nav>
@endif
