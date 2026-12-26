{{--
    Inline amount + currency, currency smaller than the number (CLAUDE.md §4). Use inside text, table cells, list rows.
    For a stacked price with discount badge use x-ui.price instead.

    <x-ui.money :amount="$invoice->total" :currency="$currencyLabel" />
    <x-ui.money expr="row.amount" currency="تومان" />   (Alpine value)
--}}
@props([
    'amount' => 0,
    'expr' => null,          // Alpine expression → x-text (formatted client-side with Persian digits)
    'currency' => 'تومان',
])

<span {{ $attributes->class('whitespace-nowrap') }}>
    @if($expr)
        <span class="tabular-nums" x-text="(Number({{ $expr }}) || 0).toLocaleString('en-US').replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d])"></span>
    @else
        <span class="tabular-nums">{{ reseller_fa_num(number_format((float) $amount)) }}</span>
    @endif
    <span class="text-[max(0.75em,9px)] font-medium opacity-75">{{ $currency }}</span>
</span>
