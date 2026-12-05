{{-- One small toast for the whole page (rendered by the shell). Anything can show it with $dispatch('portal-toast', 'متن'). --}}
<div x-data="{ text: '', shown: false, t: null }"
     @portal-toast.window="text = $event.detail || 'کپی شد'; shown = true; clearTimeout(t); t = setTimeout(() => shown = false, 1800)"
     class="pointer-events-none fixed inset-x-0 top-4 z-[200] flex justify-center px-4" role="status" aria-live="polite">
    <div x-show="shown" x-cloak x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 -translate-y-2"
         x-transition:leave="transition duration-150 ease-in" x-transition:leave-end="opacity-0 -translate-y-2"
         class="flex items-center gap-2 rounded-full bg-gray-900 py-2 ps-3 pe-4 text-sm font-medium text-white shadow-lg dark:bg-gray-100 dark:text-gray-900">
        <svg class="size-4 text-emerald-400 dark:text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <span x-text="text"></span>
    </div>
</div>
