{{-- The portal's white card: one place for its surface, corners, padding and shadow (phone → tablet → desktop), light and dark.
     as = the tag (div | section | article | li), padding = false for edge-to-edge content. --}}
@props(['as' => 'div', 'padding' => true])
<{{ $as }} {{ $attributes->class(['rounded-2xl bg-white shadow-(--portal-shadow) md:rounded-3xl lg:rounded-(--portal-radius) dark:bg-gray-900', 'p-3 md:p-4 lg:p-6' => $padding]) }}>
    {{ $slot }}
</{{ $as }}>
