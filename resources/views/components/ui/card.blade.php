{{--
    Admin-pro section card: frame + optional header + body + optional footer.
    No overflow-hidden on the frame (it clips info-tips); the footer carries rounded-b-2xl instead.

    <x-ui.card title="سهم بازار پکیج‌ها" icon-tone="purple" tip="…" body-class="p-5">
        <x-slot:icon><svg …/></x-slot:icon>   (optional plain coloured icon)
        <x-slot:actions><x-ui.header-actions … /></x-slot:actions>
        …body…
        <x-slot:footer>…</x-slot:footer>
    </x-ui.card>

    Need a custom header row (x-text titles, segmented buttons)? Pass <x-slot:header> and it replaces the built one (the row wrapper stays).
--}}
@props([
    'title' => null,
    'tip' => null,            // info-tip text next to the title
    'tipTitle' => null,       // defaults to the title
    'iconTone' => 'indigo',   // indigo | purple | emerald | amber | rose | teal | sky | cyan | gray
    'headerClass' => '',
    'bodyClass' => 'p-5 sm:p-6 flex-1',
    'footerClass' => '',
])

@php
    $iconColor = match ($iconTone) {
        'purple' => 'text-purple-600 dark:text-purple-400',
        'emerald' => 'text-emerald-600 dark:text-emerald-400',
        'amber' => 'text-amber-600 dark:text-amber-400',
        'rose' => 'text-rose-600 dark:text-rose-400',
        'teal' => 'text-teal-600 dark:text-teal-400',
        'sky' => 'text-sky-600 dark:text-sky-400',
        'cyan' => 'text-cyan-600 dark:text-cyan-400',
        'gray' => 'text-gray-500 dark:text-gray-400',
        default => 'text-indigo-600 dark:text-indigo-400',
    };
    $hasHeader = isset($header) || $title || isset($actions);
@endphp

<div {{ $attributes->class('bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col') }}>
    @if($hasHeader)
        <div class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-3 {{ $headerClass }}">
            @isset($header)
                {{ $header }}
            @else
                <div class="flex items-center gap-2.5 min-w-0">
                    @isset($icon)
                        <span class="{{ $iconColor }} flex items-center justify-center shrink-0 [&>svg]:w-4 [&>svg]:h-4">{{ $icon }}</span>
                    @endisset
                    <div class="flex items-center gap-1.5 min-w-0">
                        <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">{{ $title }}</h2>
                        @if($tip)
                            <x-ui.info-tip :title="$tipTitle ?? $title" :text="$tip" />
                        @endif
                    </div>
                </div>
            @endisset
            @isset($actions)
                {{ $actions }}
            @endisset
        </div>
    @endif

    <div class="{{ $bodyClass }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="px-5 sm:px-6 py-3.5 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 rounded-b-2xl flex flex-wrap items-center justify-between gap-2 text-xs font-bold {{ $footerClass }}">
            {{ $footer }}
        </div>
    @endisset
</div>
