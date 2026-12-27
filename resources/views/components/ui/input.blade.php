{{--
    Plain single-line field, same look as x-ui.price-input / x-ui.phone-input.

    <x-ui.input id="name" wire:model="name" placeholder="…"/>
    <x-ui.input type="email" id="email" name="email" :ltr="true"/>
--}}
@props([
    'type' => 'text',
    'ltr' => false,     // e-mail, web address, numbers
])

<input type="{{ $type }}" @if($ltr) dir="ltr" @endif
    {{ $attributes->class([
        'w-full h-11 px-4 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 rounded-xl text-xs font-bold text-gray-900 dark:text-gray-100 placeholder:font-normal placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all',
        'text-left' => $ltr,
    ]) }}>
