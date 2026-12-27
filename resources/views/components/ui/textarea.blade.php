{{--
    Multi-line field, same look as x-ui.input.

    <x-ui.textarea id="note" wire:model="note" rows="3" placeholder="…"/>
--}}
<textarea {{ $attributes->merge(['rows' => 3])->class('block w-full px-4 py-2.5 bg-gray-50/70 dark:bg-gray-900/60 border border-gray-200 dark:border-gray-700 rounded-xl text-xs leading-6 font-bold text-gray-900 dark:text-gray-100 placeholder:font-normal placeholder:text-gray-400 focus:bg-white dark:focus:bg-gray-900 focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition-all scrollbar-thin') }}>{{ $slot }}</textarea>
