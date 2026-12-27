{{-- Hero of every detail / payment page: only the layout, spacing and type sizes live here; each page fills the pieces.
     Start side: tile, status badge, title, one meta line. End side (md+): amount, a note under it, the action (lg+).
     Phones: the end side is hidden; the page puts its action (with the amount) in <x-portal.action-bar> at the end of the page.
     Props: title, id (heading id, for aria-labelledby), tone + status (shared status badge), amount-label, amount (already formatted), currency.
     Slots: tile (icon or date, decorative), meta (date · link…), note (breakdown, paid date + code…), action (the hero button, use `block`),
     footer (optional full-width row under both sides, for long horizontal items: steps, a progress bar, a short note).
     amount-size: passed to x-portal.amount (e.g. `date` when the figure is a date). --}}
@props(['title', 'id' => 'detail-hero-title', 'tone' => 'neutral', 'status' => null, 'amountLabel' => null, 'amount' => null, 'currency' => null, 'amountSize' => 'lg', 'phoneEnd' => false, 'phoneAmountEnd' => false])
<x-portal.card as="section" :aria-labelledby="$id" {{ $attributes }} class="p-4">
    <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:gap-8">
        <div @class(['flex min-w-0 flex-1 items-center gap-3 md:gap-4', 'max-md:items-start' => isset($back)])>
            @if(isset($back))
                {{ $back }}
            @elseif(isset($tile))
                <div class="grid size-22 shrink-0 place-items-center rounded-2xl bg-gray-100 px-2 py-3 text-center text-gray-600 md:size-28 lg:rounded-3xl dark:bg-gray-800 dark:text-gray-300" aria-hidden="true">
                    {{ $tile }}
                </div>
            @endif
            <div class="flex min-w-0 flex-1 flex-col items-start justify-center">
                {{-- phones: title and badge on one row (badge at the end); md+: the row dissolves, badge above the title --}}
                <div class="flex w-full min-w-0 items-center justify-between gap-3 max-md:mb-2 md:contents">
                    <h2 id="{{ $id }}" class="min-w-0 truncate text-base font-semibold text-gray-900 md:text-2xl dark:text-gray-100 @if(isset($back)) max-md:whitespace-normal @endif @if($status || isset($meta)) md:mb-5 md:mt-2 @endif">{{ $title }}</h2>
                    @if($status)
                        <x-portal.status-icon :tone="$tone" :label="$status" size="badge" class="shrink-0 md:-order-1 md:mb-2" />
                    @endif
                </div>
                @isset($meta)
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-600 md:text-sm dark:text-gray-300">{{ $meta }}</div>
                @endisset
            </div>
        </div>

        @if($amount !== null || isset($note) || isset($action))
            {{-- phone-end: show this column on phones too (when it has no sticky bar to carry it, e.g. an order's renewal block); the action stays lg+ --}}
            <div @class(['md:flex md:flex-col lg:w-80 lg:shrink-0 lg:items-end lg:text-end', 'flex flex-col items-end text-end' => $phoneEnd && $phoneAmountEnd, 'flex flex-col' => $phoneEnd && !$phoneAmountEnd, 'hidden' => !$phoneEnd])>
                @if($amount !== null)
                    <x-portal.amount :label="$amountLabel" :value="$amount" :currency="$currency" :size="$amountSize" />
                @endif
                @isset($note)
                    <div class="mt-2 space-y-1 text-xs text-gray-600 tabular-nums dark:text-gray-300">{{ $note }}</div>
                @endisset
                @isset($action)
                    <div class="mt-5 w-full max-lg:hidden">{{ $action }}</div>
                @endisset
            </div>
        @endif
    </div>
    @isset($footer)
        <div class="mt-5 md:mt-6">{{ $footer }}</div>
    @endisset
</x-portal.card>
