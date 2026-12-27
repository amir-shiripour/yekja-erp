{{-- Shared landing section intro. Copy comes from reseller landing settings or
     live tenant-derived defaults (optional eyebrow, no decorative bars/chips).
     Usage: @include('themes.tenant-landing.partials.section-heading', ['intro' => $sectionIntro, 'align' => 'start'])
--}}
@php
    $intro = $intro ?? [];
    $align = $align ?? 'start';
    $eyebrow = trim((string) ($intro['eyebrow'] ?? ''));
    $title = trim((string) ($intro['title'] ?? ''));
    $subtitle = trim((string) ($intro['subtitle'] ?? ''));
    $alignment = $align === 'center' ? 'text-center mx-auto' : 'text-start';
@endphp

@if($eyebrow !== '' || $title !== '' || $subtitle !== '')
    <div class="{{ $alignment }} max-w-2xl">
        @if($eyebrow !== '')
            <span class="block text-sm font-semibold text-(--portal-tint-ink)">{{ $eyebrow }}</span>
        @endif
        @if($title !== '')
            <h2 class="text-balance text-xl font-bold text-gray-900 sm:text-2xl dark:text-gray-100 {{ $eyebrow !== '' ? 'mt-1.5' : '' }}">{{ $title }}</h2>
        @endif
        @if($subtitle !== '')
            <p class="text-pretty mt-2 text-sm leading-7 text-gray-600 dark:text-gray-400">{{ $subtitle }}</p>
        @endif
    </div>
@endif
