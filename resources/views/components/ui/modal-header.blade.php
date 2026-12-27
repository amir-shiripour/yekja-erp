{{--
    Header row of an x-ui.modal: plain coloured icon + title in one row, info-tip beside the title, close button in the corner.

    <x-ui.modal-header id="kyc-title" title="احراز هویت" tip="…" close="$wire.closeKycModal()">
        <x-slot:icon><svg …/></x-slot:icon>
        <x-ui.badge variant="warning">در انتظار پرداخت</x-ui.badge>   (optional, next to the title)
    </x-ui.modal-header>
--}}
@props([
    'title' => null,
    'id' => null,             // target of the modal's aria-labelledby
    'tip' => null,
    'close' => null,          // Alpine expression of the close button (omit to hide it)
    'iconTone' => 'indigo',   // indigo | emerald | sky | purple
])

@php
    $iconColor = match ($iconTone) {
        'emerald' => 'text-emerald-600 dark:text-emerald-400',
        'sky' => 'text-sky-600 dark:text-sky-400',
        'purple' => 'text-purple-600 dark:text-purple-400',
        default => 'text-indigo-600 dark:text-indigo-400',
    };
@endphp

<div {{ $attributes->class('flex items-start gap-2.5 pe-9 pb-4 border-b border-gray-100 dark:border-gray-700/60') }}>
    @isset($icon)
        <span class="{{ $iconColor }} shrink-0 mt-0.5 [&>svg]:w-5 [&>svg]:h-5" aria-hidden="true">{{ $icon }}</span>
    @endisset
    <div class="flex flex-wrap items-center gap-x-2 gap-y-1.5 min-w-0">
        <div class="flex items-center gap-1.5 min-w-0">
            <h3 @if($id) id="{{ $id }}" @endif class="text-base font-black leading-6 text-gray-900 dark:text-white min-w-0 wrap-anywhere">{{ $title }}</h3>
            @if($tip)
                {{-- opens downwards: the modal panel scrolls, so it would be cut off above the title --}}
                <x-ui.info-tip :title="$title" :text="$tip" class="[&_[role=tooltip]]:bottom-auto! [&_[role=tooltip]]:top-full! [&_[role=tooltip]]:mt-1.5 [&_[role=tooltip]]:max-w-44!"/>
            @endif
        </div>
        {{ $slot }}
    </div>
    @if($close)
        <button type="button" @click="{{ $close }}" aria-label="بستن"
                class="absolute top-4 end-4 w-9 h-9 rounded-xl flex items-center justify-center text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors cursor-pointer">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>
