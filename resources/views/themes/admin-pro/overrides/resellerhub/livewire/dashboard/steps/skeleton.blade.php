{{-- Placeholder inside a step while its content is on the way --}}
<div class="grid sm:grid-cols-2 2xl:grid-cols-3 gap-x-6 gap-y-5 animate-pulse" role="status" aria-label="در حال بارگذاری">
    @for($i = 0; $i < $rows; $i++)
        <div class="h-11 rounded-xl bg-gray-100 dark:bg-gray-700/50"></div>
    @endfor
</div>
