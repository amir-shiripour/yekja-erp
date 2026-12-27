{{-- Back/home icon button, styled like the yekja .icon-btn (bordered rounded square). --}}
<a href="{{ $href ?? url('/') }}" aria-label="{{ $label ?? 'بازگشت به صفحه اصلی' }}" title="{{ $label ?? 'صفحه اصلی' }}"
   class="grid size-11 shrink-0 place-items-center rounded-[10px] border border-gray-200 bg-transparent text-gray-500 transition-colors hover:border-gray-300 hover:bg-gray-50 hover:text-gray-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:border-gray-700 dark:text-gray-400 dark:hover:border-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-100">
    <svg class="size-4.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
</a>
