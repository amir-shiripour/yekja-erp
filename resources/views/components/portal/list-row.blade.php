{{-- One row of a list inside a card (payments, history, items): status icon (tinted circle, no text) on the start side of the title,
     a meta line under it, and actions on the end side. Use inside <ul class="space-y-2.5">.
     tone + status = status-icon tone and its label (read by screen readers and shown as a tooltip). Slots: default (title), meta, end. --}}
@props(['tone' => null, 'status' => null])
<li {{ $attributes->class('flex items-end gap-3 rounded-2xl bg-gray-50 p-3 md:rounded-3xl dark:bg-gray-800') }}>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            @if($tone)<x-portal.status-icon :tone="$tone" :label="$status" size="icon" />@endif
            <span class="min-w-0 text-base font-semibold tabular-nums text-gray-900 dark:text-gray-100">{{ $slot }}</span>
        </div>
        @isset($meta)<div class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $meta }}</div>@endisset
    </div>
    @isset($end){{ $end }}@endisset
</li>
