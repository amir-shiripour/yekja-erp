{{-- small orange button in the box's upper-left corner; toggles the box's own `historyOpen` --}}
<button type="button" @click="historyOpen = !historyOpen" :aria-expanded="historyOpen" title="مشاهده اطلاعات قبلی" aria-label="مشاهده اطلاعات قبلی"
        class="absolute top-2 end-2 z-10 size-6 flex items-center justify-center rounded-lg bg-orange-50 hover:bg-orange-100 dark:bg-orange-950/40 dark:hover:bg-orange-950/70 text-orange-600 dark:text-orange-400 focus-visible:outline-2 focus-visible:outline-orange-500 transition-colors cursor-pointer before:absolute before:-inset-2">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="size-3.5" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3v5h5" />
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3.5 2" />
    </svg>
</button>
