{{-- Placeholder inside a step window while its content is on the way --}}
<div class="space-y-4 animate-pulse" role="status" aria-label="در حال بارگذاری">
    <div class="h-6 w-1/2 rounded-lg bg-gray-200 dark:bg-gray-700"></div>
    <div class="h-px bg-gray-100 dark:bg-gray-700/60"></div>
    @for($i = 0; $i < $rows; $i++)
        <div class="h-11 rounded-xl bg-gray-100 dark:bg-gray-700/50"></div>
    @endfor
</div>
