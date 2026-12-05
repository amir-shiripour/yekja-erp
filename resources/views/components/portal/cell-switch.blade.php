{{-- HeroUI Pro CellSwitch: full-width row, title + description on the start side, x-portal.switch on the end side.
     name / value / checked and any other attribute (wire:model, x-model…) go to the switch's <input>.
     Props: title, description, name, value, checked. --}}
@props(['title', 'description' => null, 'name' => null, 'value' => '1', 'checked' => false])
<label class="flex w-full cursor-pointer select-none items-center gap-4 rounded-2xl bg-gray-50 p-4 dark:bg-gray-800">
    <span class="min-w-0 flex-1">
        <span class="block text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $title }}</span>
        @if($description)<span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ $description }}</span>@endif
    </span>
    <x-portal.switch as="span" :name="$name" :value="$value" :checked="$checked" {{ $attributes }} />
</label>
