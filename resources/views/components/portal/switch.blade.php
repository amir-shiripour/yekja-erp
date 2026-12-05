{{-- HeroUI-style switch: a real checkbox (role=switch) + the track. Every attribute (wire:model, x-model, name, value, id, aria-*) goes to the <input>.
     as: 'label' on its own (clicking the track toggles it); 'span' when a parent <label> already wraps it, as in cell-switch. --}}
@props(['name' => null, 'value' => '1', 'checked' => false, 'as' => 'label'])
<{{ $as }} class="relative inline-flex shrink-0 cursor-pointer">
    <input type="checkbox" role="switch" @if($name) name="{{ $name }}" @endif value="{{ $value }}" @checked($checked) {{ $attributes->merge(['class' => 'peer sr-only']) }}>
    {{-- knob is a real child: ::after + rtl: in one class makes an invalid selector, so the old knob never moved --}}
    <span aria-hidden="true" class="flex h-7 w-12 items-center rounded-full bg-gray-300 p-0.5 transition-colors dark:bg-gray-700
                 peer-checked:bg-(--portal-primary) peer-focus-visible:ring-2 peer-focus-visible:ring-(--portal-primary) peer-focus-visible:ring-offset-2 dark:peer-focus-visible:ring-offset-gray-900
                 peer-disabled:cursor-not-allowed peer-disabled:opacity-50
                 ltr:peer-checked:[&>span]:translate-x-5 rtl:peer-checked:[&>span]:-translate-x-5">
        <span class="size-6 rounded-full bg-white shadow transition-transform duration-200 motion-reduce:transition-none"></span>
    </span>
</{{ $as }}>
