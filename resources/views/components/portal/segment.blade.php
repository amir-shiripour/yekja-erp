{{-- HeroUI-style segmented control. Children: <x-portal.segment-item active="JS expr" x-on:click="…">label</x-portal.segment-item> --}}
<div role="tablist" {{ $attributes->class('flex gap-1 overflow-x-auto w-fit rounded-full bg-(--default) p-1 [scrollbar-width:none] dark:bg-(--default-dark)') }}>
    {{ $slot }}
</div>
