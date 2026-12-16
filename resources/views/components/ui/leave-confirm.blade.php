{{--
    Unsaved-changes guard. Put once on the page and mark the form with data-leave-guard.
    Any input/change/button click inside [data-leave-guard] marks the page dirty.
    Links: @click.prevent="$dispatch('confirm-leave', { url: $el.href })"
    Pass force: true in the detail to skip the warning (e.g. after a successful save).
--}}
<div x-data="{ isDirty: false, leaveOpen: false, leaveUrl: '' }"
     @input.window="if ($event.target.closest('[data-leave-guard]')) isDirty = true"
     @change.window="if ($event.target.closest('[data-leave-guard]')) isDirty = true"
     @click.window="if ($event.target.closest('[data-leave-guard] button[type=button]')) isDirty = true"
     @confirm-leave.window="if (isDirty && !$event.detail.force) { leaveUrl = $event.detail.url; leaveOpen = true } else { window.location.href = $event.detail.url }">
    <x-ui.modal show="leaveOpen" close="leaveOpen = false" panel-class="text-center">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-50 dark:bg-amber-950/50 text-amber-600 flex items-center justify-center">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
        </div>
        <div>
            <h3 class="text-sm font-black text-gray-900 dark:text-white">خروج بدون ذخیره؟</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">تغییراتی که اعمال کرده‌اید ذخیره نشده‌اند و با خروج از این صفحه از بین می‌روند.</p>
        </div>
        <div class="flex items-center justify-center gap-2.5 pt-2">
            <button type="button" @click="leaveOpen = false" class="px-5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700/60 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">ماندن در صفحه</button>
            <button type="button" @click="isDirty = false; window.location.href = leaveUrl" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black cursor-pointer">خروج و لغو تغییرات</button>
        </div>
    </x-ui.modal>
</div>
