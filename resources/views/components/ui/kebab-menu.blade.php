{{--
    Three-dot "more actions" menu: an x-ui.action-button-style round icon trigger that opens an x-ui.dropdown.
    Items are <x-portal.dropdown-item> (icon = SVG path, href/target or x-on:click, danger). Every item closes the menu.

    <x-ui.kebab-menu label="عملیات فاکتور" class="sm:hidden">
        <x-portal.dropdown-item icon="…" href="…">ثبت پرداخت</x-portal.dropdown-item>
        <x-portal.dropdown-item icon="…" :danger="true" x-on:click="openModal = true">لغو</x-portal.dropdown-item>
    </x-ui.kebab-menu>
--}}
@props([
    'label' => 'عملیات بیشتر',  // aria-label / title of the trigger
    'placement' => 'bottom-end',
    'width' => 'w-48',
    'size' => 'md',              // sm (size-8) | md (size-9), same as x-ui.action-button
])

@php
    $triggerClass = 'inline-flex items-center justify-center bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xs rounded-full '
        . 'text-gray-600 dark:text-gray-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-gray-100 dark:hover:bg-gray-700 '
        . 'transition-all duration-150 active:scale-95 shrink-0 cursor-pointer select-none '
        . ($size === 'sm' ? 'size-8' : 'size-9');
@endphp

<x-ui.dropdown :placement="$placement" :width="$width" :trigger-label="$label" :trigger-class="$triggerClass"
               {{ $attributes->class('shrink-0') }}>
    <x-slot:trigger>
        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
    </x-slot:trigger>
    {{ $slot }}
</x-ui.dropdown>
