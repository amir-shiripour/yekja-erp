{{-- success: x-ui.card, detail tiles, link-button actions --}}
<div x-show="updatedTenant !== null" x-cloak
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 scale-95"
     x-transition:enter-end="opacity-100 scale-100">
    <x-ui.card title="مشخصات سامانه با موفقیت بروزرسانی شد" tip="اطلاعات سازمان، دسترسی نماینده فروش، وضعیت سامانه و ماژول‌های فعال با موفقیت همگام شدند." icon-tone="emerald" class="border-emerald-200/70! dark:border-emerald-800/40!" body-class="p-4 sm:p-6 space-y-3">
        <x-slot:icon><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></x-slot:icon>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 px-4 py-3 min-w-0">
                <div class="text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">نام سامانه / کلینیک</div>
                <div class="text-sm font-black text-gray-900 dark:text-white break-words" x-text="updatedTenant?.name"></div>
            </div>
            <div class="rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 px-4 py-3 min-w-0">
                <div class="text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">وضعیت سامانه</div>
                <span x-show="updatedTenant?.status === 'active'"><x-ui.badge variant="emerald" dot>فعال</x-ui.badge></span>
                <span x-show="updatedTenant?.status === 'suspended'" x-cloak><x-ui.badge variant="amber" dot>معلق</x-ui.badge></span>
                <span x-show="updatedTenant && !['active','suspended'].includes(updatedTenant.status)" x-cloak><x-ui.badge variant="rose" dot>منقضی شده</x-ui.badge></span>
            </div>
        </div>

        <div class="rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 px-4 py-3">
            <div class="text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">آدرس مستقیم ورود به سامانه</div>
            <div class="flex items-center gap-2">
                <a id="updatedTenant-success-url" :href="updatedTenant?.url" target="_blank" dir="ltr"
                   class="flex-1 min-w-0 text-xs sm:text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:underline break-all text-left"
                   x-text="updatedTenant?.url"></a>
                <x-ui.copy-button target-id="updatedTenant-success-url" class="shrink-0" />
            </div>
        </div>

        <x-slot:footer>
            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 w-full [&>*]:max-sm:justify-center [&>*>span]:max-sm:justify-center">
                <x-ui.link-button variant="solid" href="#" x-bind:href="updatedTenant?.url" target="_blank" :arrow="false" :class="$lbIcon . ' py-2.5'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg><span>ورود به سامانه</span>
                </x-ui.link-button>
                <x-ui.link-button tone="gray" href="#" x-bind:href="redirectUrl" :arrow="false" :class="$lbIcon . ' py-2.5'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg><span>مشاهده جزییات سامانه</span>
                </x-ui.link-button>
                <x-ui.link-button tone="gray" :arrow="false" x-on:click="continueEditing()" class="py-2.5 bg-transparent! border border-gray-200 dark:border-gray-700">ادامه ویرایش همین سامانه</x-ui.link-button>
            </div>
        </x-slot:footer>
    </x-ui.card>
</div>
