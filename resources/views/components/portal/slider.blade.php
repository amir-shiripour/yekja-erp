{{-- Portal range slider: native range input with a live value bubble. --}}
@props(['name', 'id' => null, 'value' => 0, 'min' => 0, 'max' => 10, 'step' => 1])
<div x-data="{ v: @js((string) $value) }" class="rounded-2xl bg-gray-100 px-4 py-3 dark:bg-gray-800">
    <div class="flex items-center gap-4">
        <input type="range" name="{{ $name }}" @if($id) id="{{ $id }}" @endif
               min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" value="{{ $value }}"
               x-model="v" dir="ltr"
               class="h-2 w-full cursor-pointer accent-(--portal-primary)"
               {{ $attributes }}>
        <span class="grid min-w-11 shrink-0 place-items-center rounded-full bg-(--portal-tint) px-3 py-1 text-sm font-semibold tabular-nums text-(--portal-tint-ink)"
              x-text="Number(v).toLocaleString('fa-IR')"></span>
    </div>
    <div class="mt-1 flex justify-between text-[10px] font-medium text-gray-400 dark:text-gray-500" dir="ltr">
        <span>{{ $min }}</span>
        <span>{{ $max }}</span>
    </div>
</div>
