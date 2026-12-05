{{-- One row of <x-portal.dropdown>. href → link; otherwise a button (pass type="submit" inside a <form>, or x-on:click).
     icon = SVG path, description = second line, selected = JS expression that shows the check mark (e.g. "activeBankIndex === 0"),
     value = select mode (sets the dropdown's value), danger = red row (logout, delete). Every row closes the menu. --}}
@props(['href' => null, 'icon' => null, 'description' => null, 'selected' => null, 'value' => null, 'danger' => false])
@php
    $tag = $href ? 'a' : 'button';
    $checked = $value !== null ? 'value === ' . \Illuminate\Support\Js::from((string) $value) : $selected;
    $role = $value !== null ? 'option' : ($selected ? 'menuitemradio' : 'menuitem');
@endphp
<{{ $tag }} data-dd-item tabindex="-1" role="{{ $role }}"
    @if($href) href="{{ $href }}" @endif
    @if($checked) {{ $value !== null ? ':aria-selected' : ':aria-checked' }}="({{ $checked }}).toString()" @endif
    @click="{{ $value !== null ? 'pick(' . \Illuminate\Support\Js::from((string) $value) . ')' : 'close(false)' }}"
    {{ $attributes->merge($href ? [] : ['type' => 'button'])->class([
        'flex w-full gap-2 md:gap-3 rounded-2xl pr-2 md:px-3 py-2.5 text-start outline-none transition-colors', 'items-start' => $description, 'items-center' => !$description,
        'text-rose-600 hover:bg-rose-50 focus-visible:bg-rose-50 dark:hover:bg-rose-50 dark:focus-visible:bg-rose-50' => $danger,
        'text-gray-900 hover:bg-gray-100 focus-visible:bg-(--portal-tint) dark:text-gray-100 dark:hover:bg-gray-800' => !$danger,
    ]) }}>
    @if($icon)
        <svg class="size-4 shrink-0 {{ $description ? 'mt-0.5' : '' }} {{ $danger ? '' : 'text-gray-500 dark:text-gray-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
    @endif
    <span class="flex min-w-0 flex-1 flex-col gap-1">
        <span class="text-xs md:text-sm font-medium">{{ $slot }}</span>
        @if($description)<span class="text-xs text-gray-500 dark:text-gray-400">{{ $description }}</span>@endif
    </span>
    @if($checked)
        <svg x-show="{{ $checked }}" class="size-4 shrink-0 text-(--portal-tint-ink)" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
    @endif
</{{ $tag }}>
