{{-- Step tracker (same look as the shop-order delivery tracker). Driven by Alpine from the surrounding scope:
     items = JS expression returning the step labels, current = JS expression with the 0-based current index.
     labeled = each step's label under its circle (wide rows, e.g. a hero footer) instead of the one summary line. --}}
@props(['items', 'current', 'labeled' => false])
<div {{ $attributes }}>
    <ol @class(['flex items-center', 'px-6 pb-7' => $labeled]) aria-label="مراحل">
        <template x-for="(label, i) in {{ $items }}" :key="label">
            <li class="flex items-center" :class="i < {{ $items }}.length - 1 && 'flex-1'" :aria-current="i === {{ $current }} ? 'step' : null">
                {{-- the label sits beside the circle (not inside it), under it when labeled --}}
                <span class="relative shrink-0">
                    <span class="grid size-8 place-items-center rounded-full text-xs font-semibold transition-colors duration-300"
                          :class="i < {{ $current }} ? 'bg-(--portal-tint) text-(--portal-tint-ink)' : (i === {{ $current }} ? 'bg-(--portal-primary) text-(--portal-on-primary) ring-4 ring-(--portal-tint)' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400')">
                        <svg x-show="i < {{ $current }}" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        <span x-show="i >= {{ $current }}" x-text="(i + 1).toLocaleString('fa-IR')"></span>
                    </span>
                    @if($labeled)
                        <span class="absolute top-full left-1/2 mt-2 -translate-x-1/2 whitespace-nowrap text-xs font-normal" :class="i === {{ $current }} ? 'font-semibold text-gray-900 dark:text-gray-100' : 'text-gray-600 dark:text-gray-300'" x-text="label"></span>
                    @else
                        <span class="sr-only" x-text="label"></span>
                    @endif
                </span>
                <span x-show="i < {{ $items }}.length - 1" class="mx-2 h-0.5 flex-1 rounded-full transition-colors duration-300" :class="i < {{ $current }} ? 'bg-(--portal-primary)' : 'bg-gray-200 dark:bg-gray-800'"></span>
            </li>
        </template>
    </ol>
    @unless($labeled)
    <p class="mt-2.5 text-xs text-gray-500 dark:text-gray-400">
        <span class="font-semibold text-gray-900 dark:text-gray-100" x-text="{{ $items }}[{{ $current }}]"></span>
        · مرحله <span x-text="({{ $current }} + 1).toLocaleString('fa-IR')"></span> از <span x-text="{{ $items }}.length.toLocaleString('fa-IR')"></span>
    </p>
    @endunless
</div>
