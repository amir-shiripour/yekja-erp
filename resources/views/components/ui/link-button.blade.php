{{--
    Admin-pro section link / button. light = tinted pill (card header/footer links), solid = filled section button.
    Renders <a> with href, otherwise <button type="button">. Arrow points "forward" (left in RTL).

    <x-ui.link-button :href="route('reseller.tenants.index')">مشاهده لیست سامانه‌ها</x-ui.link-button>
    <x-ui.link-button tone="purple" variant="solid" :arrow="false" x-on:click="open = true">افزودن</x-ui.link-button>
--}}
@props([
    'href' => null,
    'tone' => 'indigo',      // indigo | purple | emerald | amber | rose | teal | gray
    'variant' => 'light',    // light | solid
    'arrow' => true,
])

@php
    // full class strings (Tailwind can't see interpolated names)
    $light = match ($tone) {
        'purple' => 'bg-purple-50 hover:bg-purple-100 dark:bg-purple-950/50 dark:hover:bg-purple-950/80 text-purple-700 dark:text-purple-300',
        'emerald' => 'bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:hover:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300',
        'amber' => 'bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 dark:hover:bg-amber-950/70 text-amber-700 dark:text-amber-300',
        'rose' => 'bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/50 dark:hover:bg-rose-950/80 text-rose-700 dark:text-rose-300',
        'teal' => 'bg-teal-50 hover:bg-teal-100 dark:bg-teal-950/50 dark:hover:bg-teal-950/80 text-teal-700 dark:text-teal-300',
        'gray' => 'bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/50 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300',
        default => 'bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300',
    };
    $solid = match ($tone) {
        'purple' => 'bg-purple-600 hover:bg-purple-700',
        'emerald' => 'bg-emerald-600 hover:bg-emerald-700',
        'amber' => 'bg-amber-500 hover:bg-amber-600',
        'rose' => 'bg-rose-600 hover:bg-rose-700',
        'teal' => 'bg-teal-600 hover:bg-teal-700',
        'gray' => 'bg-gray-700 hover:bg-gray-800',
        default => 'bg-indigo-600 hover:bg-indigo-700',
    } . ' text-white shadow-xs';
    $tag = $href ? 'a' : 'button';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @else type="button" @endif
    {{ $attributes->class([
        'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold transition-colors shrink-0 whitespace-nowrap cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed',
        $variant === 'solid' ? $solid : $light,
    ]) }}>
    <span>{{ $slot }}</span>
    @if($arrow)
        <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
    @endif
</{{ $tag }}>
