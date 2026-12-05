{{-- HeroUI TagGroup: selectable pill tags that are real checkboxes (same name / values as a plain checkbox list or <select multiple>).
     Props: name (include the [] yourself, e.g. "interests[]"), options (list of [value, label]), selected (list of values). --}}
@props(['name', 'options' => [], 'selected' => []])
<div role="group" {{ $attributes->class('flex flex-wrap gap-2') }}>
    @foreach($options as [$optValue, $optLabel])
        <label class="relative cursor-pointer">
            <input type="checkbox" name="{{ $name }}" value="{{ $optValue }}" @checked(in_array($optValue, $selected)) class="peer sr-only">
            <span class="inline-flex h-10 items-center gap-1.5 rounded-full bg-gray-100 px-4 text-sm text-gray-700 transition-colors hover:bg-gray-200 peer-checked:bg-(--portal-primary) peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-(--portal-primary) peer-focus-visible:ring-offset-2 [&_svg]:hidden peer-checked:[&_svg]:block">
                <svg class="-ms-1 size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                {{ $optLabel }}
            </span>
        </label>
    @endforeach
</div>
