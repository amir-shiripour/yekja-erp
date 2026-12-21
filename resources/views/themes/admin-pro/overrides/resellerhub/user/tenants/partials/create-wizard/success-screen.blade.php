{{-- success: x-ui.card, detail tiles, link-button actions --}}
<div x-show="createdTenant !== null" x-cloak
     x-transition:enter="transition ease-out duration-300"
     x-transition:enter-start="opacity-0 scale-95"
     x-transition:enter-end="opacity-100 scale-100">
    <x-ui.card title="سامانه با موفقیت ساخته شد!" icon-tone="emerald" class="border-emerald-200/70! dark:border-emerald-800/40!" body-class="p-4 sm:p-6 space-y-3">
        <x-slot:icon><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></x-slot:icon>

        <div class="grid grid-cols-1  gap-3">
            <div class="rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 px-4 py-3 min-w-0">
                <div class="text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1">نام سامانه / کلینیک</div>
                <div class="text-sm font-black text-gray-900 dark:text-white break-words" x-text="createdTenant?.name"></div>
            </div>
        </div>

        <div class="rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/50 px-4 py-3">
            <div class="text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5">آدرس مستقیم ورود به سامانه</div>
            <div class="flex items-center gap-2">
                <a id="createdTenant-success-url" :href="createdTenant?.url" target="_blank" dir="ltr"
                   class="flex-1 min-w-0 text-xs sm:text-sm font-bold text-indigo-600 dark:text-indigo-400 hover:underline break-all text-left"
                   x-text="createdTenant?.url"></a>
                <x-ui.copy-button target-id="createdTenant-success-url" class="shrink-0" />
            </div>
        </div>

        <template x-if="createdInvoice">
            <div class="rounded-xl bg-indigo-50/60 dark:bg-indigo-950/25 border border-indigo-100 dark:border-indigo-900/50 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1.5 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400">فاکتور صادرشده</span>
                        <span class="text-sm font-black text-indigo-700 dark:text-indigo-300 tabular-nums" dir="ltr" x-text="createdInvoice.invoice_number"></span>
                        <span class="inline-flex items-center rounded-xl border bg-indigo-50 text-indigo-700 border-indigo-200/80 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60 px-2.5 py-0.5 text-[11px] font-bold" x-text="createdInvoice.status_label"></span>
                    </div>
                    <div class="text-xs text-gray-500 dark:text-gray-400">مبلغ کل:
                        <x-ui.money class="font-black text-gray-900 dark:text-white" expr="createdInvoice.total ?? 0" :currency="$currencyLabel ?? 'تومان'" />
                    </div>
                </div>
                <x-ui.link-button tone="indigo" x-show="createdInvoice.url || createdInvoice.show_url" href="#" x-bind:href="createdInvoice.url || createdInvoice.show_url" target="_blank" class="shrink-0 justify-center">مشاهده فاکتور</x-ui.link-button>
            </div>
        </template>

        <x-slot:footer>
            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2 w-full [&>*]:max-sm:justify-center [&>*>span]:max-sm:justify-center">
                <x-ui.link-button variant="solid" href="#" x-bind:href="createdTenant?.url" target="_blank" :arrow="false" :class="$lbIcon . ' py-2.5'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg><span>ورود به سامانه</span>
                </x-ui.link-button>
                <x-ui.link-button tone="gray" href="#" x-bind:href="redirectUrl" :arrow="false" :class="$lbIcon . ' py-2.5'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg><span>مشاهده جزییات سامانه</span>
                </x-ui.link-button>
                <x-ui.link-button tone="gray" :arrow="false" x-on:click="resetForm()" class="py-2.5 bg-transparent! border border-gray-200 dark:border-gray-700">ساخت یک سامانه دیگر</x-ui.link-button>
            </div>
        </x-slot:footer>
    </x-ui.card>
</div>
