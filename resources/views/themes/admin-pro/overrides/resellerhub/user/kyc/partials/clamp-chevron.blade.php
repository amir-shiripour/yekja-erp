{{-- no handler of its own: the click bubbles to the kycClamp box; expects $chevronClass --}}
<button type="button" x-show="clipped" x-cloak :aria-expanded="expanded" aria-label="نمایش متن کامل"
        class="relative shrink-0 size-5 flex items-center justify-center rounded-md focus-visible:outline-2 focus-visible:outline-indigo-500 transition-colors cursor-pointer {{ $chevronClass }}">
    <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="expanded ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
</button>
