{{-- The tinted summary line of a money breakdown (remaining / settled), like an invoice total. Put it as the last child of the breakdown's <dl>.
     tone: due (amber, something left to pay; never red) | settled (green). stacked = a block from lg up (next to x-portal.fact stacked="lg"). --}}
@props(['label', 'tone' => 'due', 'stacked' => false])
<div {{ $attributes->class([
        'mt-2 flex items-center justify-between gap-4 rounded-2xl px-3.5 py-3 text-sm',
        'lg:mt-0 lg:block' => $stacked,
        'bg-amber-50 text-amber-800' => $tone === 'due',
        'bg-emerald-50 text-emerald-800' => $tone !== 'due',
    ]) }}>
    <dt @class(['lg:text-xs' => $stacked])>{{ $label }}</dt>
    <dd @class(['text-base font-semibold tabular-nums', 'md:mt-3' => $stacked])>{{ $slot }}</dd>
</div>
