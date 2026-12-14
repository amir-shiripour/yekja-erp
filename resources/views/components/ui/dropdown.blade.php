{{--
    Admin-pro menu dropdown: <x-portal.dropdown> (keyboard, outside-click, transitions) restyled to the admin-pro look.
    Items are <x-portal.dropdown-item> (icon = SVG path, href/target or x-on:click, danger).

    <x-ui.dropdown trigger-label="بیشتر" trigger-class="…" placement="bottom-start" width="w-44">
        <x-slot:trigger>…icon…</x-slot:trigger>
        <x-portal.dropdown-item icon="…" href="…" target="_blank">چاپ</x-portal.dropdown-item>
    </x-ui.dropdown>
--}}
@props(['placement' => 'bottom-end', 'width' => 'w-44', 'triggerClass' => '', 'triggerLabel' => null])

<x-portal.dropdown :placement="$placement" :width="$width" :trigger-class="$triggerClass" :trigger-label="$triggerLabel"
    {{ $attributes->class([
        '[--portal-tint:var(--color-gray-100)] dark:[--portal-tint:var(--color-gray-700)]',
        '[&_[role=menu]]:rounded-2xl! [&_[role=menu]]:p-1.5! [&_[role=menu]]:shadow-xl! [&_[role=menu]]:border [&_[role=menu]]:border-gray-100 dark:[&_[role=menu]]:border-gray-700 dark:[&_[role=menu]]:bg-gray-800!',
        '[&_[data-dd-item]]:rounded-xl! [&_[data-dd-item]]:px-3! [&_[data-dd-item]]:py-2! [&_[data-dd-item]]:cursor-pointer [&_[data-dd-item]_span]:text-xs! [&_[data-dd-item]_span]:font-bold!',
        'dark:[&_[data-dd-item]]:hover:bg-gray-700! dark:[&_[data-dd-item].text-rose-600]:text-rose-400 dark:[&_[data-dd-item].text-rose-600]:hover:bg-rose-950/40!',
    ]) }}>
    <x-slot:trigger>{{ $trigger ?? '' }}</x-slot:trigger>
    {{ $slot }}
</x-portal.dropdown>
