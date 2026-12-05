{{-- Phone-only sticky bar for the page's primary action. Detail pages have no phone menu (Shell::\$detail), so it sits at the bottom. On desktop the same buttons live in the hero. --}}
<div {{ $attributes->class('fixed inset-x-3 bottom-[max(.75rem,env(safe-area-inset-bottom))] z-30 flex items-center gap-2 rounded-full bg-white/90 p-2 shadow-lg backdrop-blur lg:hidden dark:bg-gray-900/90 dark:shadow-[0_0_0_1px_rgb(255_255_255/.08)]') }}>
    {{ $slot }}
</div>
{{-- keeps the last card from hiding under the bar --}}
<div class="h-20 lg:hidden" aria-hidden="true"></div>
