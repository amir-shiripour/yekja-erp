{{-- decline reason of the earlier request: one line; while clipped, a click anywhere on the box unfolds the rest --}}
@if(!empty($previous['rejection_reason']))
    <div x-data="kycClamp" @click="toggle()" class="mb-4" :class="clipped ? 'cursor-pointer' : ''">
        <x-ui.alert variant="error" class="rounded-xl! p-3.5! border-none!">
            <div class="flex items-start gap-2">
                <p data-clamp class="flex-1 min-w-0 overflow-hidden break-words truncate leading-5"><strong class="font-bold text-rose-700 dark:text-rose-400">علت رد <a href="{{ $previous['url'] }}" @click.stop class="underline underline-offset-4 decoration-rose-300 dark:decoration-rose-700 hover:decoration-current transition-colors">پرونده قبلی</a>: </strong> {{ $previous['rejection_reason'] }}</p>
                @include('resellerhub::user.kyc.partials.clamp-chevron', ['chevronClass' => 'text-rose-600 dark:text-rose-400'])
            </div>
        </x-ui.alert>
    </div>
@endif
