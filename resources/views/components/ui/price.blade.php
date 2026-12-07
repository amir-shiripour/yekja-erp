@props([
    'amount' => 0,
    'amountExpr' => null,
    'original' => null,
    'originalAmount' => null,
    'unit' => null,
    'currency' => 'تومان',
    'currencyExpr' => null,
    'freeLabel' => 'رایگان',
    'size' => 'md', // sm | md | lg
])

@php
    $num = (float) $amount;
    $origVal = $original ?? $originalAmount;
    $orig = $origVal !== null ? (float) $origVal : null;
    $unitLabel = $unit ?? $currency;
    $hasDiscount = $orig !== null && $orig > $num && $orig > 0;
    $discountPercent = $hasDiscount ? (int) round((($orig - $num) / $orig) * 100) : 0;

    $toFa = fn ($v): string => str_replace(
        ['0','1','2','3','4','5','6','7','8','9'],
        ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'],
        (string) $v
    );

    $textSizes = match($size) {
        'sm' => 'text-xs',
        'lg' => 'text-lg sm:text-2xl',
        default => 'text-sm sm:text-base',
    };
@endphp

{{-- VibeFarsi Price Component (RTL with Persian numerals, discount pill and currency unit) --}}
<div {{ $attributes->except(['amount', 'amountExpr', 'original', 'originalAmount', 'unit', 'currency', 'currencyExpr', 'freeLabel', 'size'])->merge(['class' => 'inline-flex flex-col items-start gap-0.5 select-none']) }}>
    @if($amountExpr)
        <div class="inline-flex items-baseline gap-1 font-bold text-gray-900 dark:text-white {{ $textSizes }}"
             x-data="{
                 fmt(v) {
                     const fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                     const ar = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
                     let s = String(v ?? '');
                     for (let i = 0; i < 10; i++) s = s.replaceAll(fa[i], i).replaceAll(ar[i], i);
                     const n = Number(s.replace(/[^\d.]/g, '') || 0);
                     return n.toLocaleString('en-US').replace(/\d/g, (d) => fa[Number(d)]);
                 }
             }">
            <span class="tracking-tight tabular-nums" dir="ltr" x-text="fmt({{ $amountExpr }})"></span>
            <span class="text-xs font-normal text-gray-500 dark:text-gray-400" @if($currencyExpr) x-text="{{ $currencyExpr }}" @endif>{{ $unitLabel }}</span>
        </div>
    @else
        @if($hasDiscount)
            <div class="flex items-center gap-1.5">
                <span class="text-[11px] text-gray-400 dark:text-gray-500 line-through tabular-nums" dir="ltr">
                    {{ $toFa(number_format($orig)) }}
                </span>
                <span class="px-1.5 py-px rounded-full bg-rose-600 text-white text-[10px] font-bold">
                    {{ $toFa($discountPercent) }}٪ تخفیف
                </span>
            </div>
        @endif

        <div class="inline-flex items-baseline gap-1 font-bold text-gray-900 dark:text-white {{ $textSizes }}">
            @if($num <= 0 && $freeLabel)
                <span class="text-emerald-600 dark:text-emerald-400">{{ $freeLabel }}</span>
            @else
                <span class="tracking-tight tabular-nums" dir="ltr">{{ $toFa(number_format($num)) }}</span>
                <span class="text-xs font-normal text-gray-500 dark:text-gray-400">{{ $unitLabel }}</span>
            @endif
        </div>
    @endif
</div>
