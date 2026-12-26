{{-- decline reason of the earlier request: one line; while clipped, a click anywhere on the box unfolds the rest --}}
@if(!empty($previous['rejection_reason']))
    <x-ui.alert variant="error" class="mb-4 rounded-xl! p-3.5! border-none!">
        {{-- the negative margins stretch the click area over the alert's padding and icon --}}
        <x-ui.clamp class="-my-3.5 -me-3.5 -ms-10.5 py-3.5 pe-3.5 ps-10.5" text-class="flex-1 leading-5" chevron-class="text-rose-600 dark:text-rose-400"><strong class="font-bold text-rose-700 dark:text-rose-400">علت رد <a href="{{ $previous['url'] }}" @click.stop class="underline underline-offset-4 decoration-rose-300 dark:decoration-rose-700 hover:decoration-current transition-colors">پرونده قبلی</a>: </strong> {{ $previous['rejection_reason'] }}</x-ui.clamp>
    </x-ui.alert>
@endif
