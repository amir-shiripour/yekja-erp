<x-ui.modal show="savePackageModalOpen" close="savePackageModalOpen = false" max-width="max-w-lg">
    <div class="flex items-center justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/50">
        <div class="flex items-center gap-1.5 min-w-0">
            <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">ذخیره ترکیب ماژول‌ها به عنوان پکیج جدید</h3>
            <x-ui.info-tip class="[&>[role=tooltip]]:bottom-auto [&>[role=tooltip]]:top-full [&>[role=tooltip]]:mb-0 [&>[role=tooltip]]:mt-1.5" title="پکیج جدید" text-expr="'شامل ' + faNum(selectedModules.length) + ' ماژول انتخاب‌شده فعلی'"/>
        </div>
        <button type="button" @click="savePackageModalOpen = false" aria-label="بستن"
                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 cursor-pointer shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    <form @submit.prevent="saveCurrentAsPackage()" class="pt-4 space-y-4 text-start">
        <div>
            <x-resellerhub::label>نام پکیج <span class="text-red-500 font-bold">*</span></x-resellerhub::label>
            <x-resellerhub::input type="text" x-model="newPackageName" required placeholder="مثلاً: کلینیک دندانپزشکی یا مشاور املاک"/>
        </div>

        <x-ui.color-picker label="رنگ پکیج" x-model="newPackageColor" :swatches="collect(\Modules\ResellerHub\App\Helpers\ResellerHelper::packageColors())->pluck('hex')->filter()->values()->all()"/>

        <div>
            <x-resellerhub::label>توضیحات کوتاه (اختیاری)</x-resellerhub::label>
            <x-resellerhub::textarea class="resize-none" x-model="newPackageDescription" rows="2"
                                     placeholder="توضیح دهید این پکیج برای چه صنفی است..."></x-resellerhub::textarea>
        </div>

        <div x-show="selectedModules.length > 0" class="p-3.5 rounded-2xl bg-indigo-50/60 dark:bg-indigo-950/30 text-xs text-indigo-900 dark:text-indigo-200">
            <span class="font-bold">ماژول‌های داخل این پکیج: </span>
            <span class="text-xs" x-text="selectedModules.join(', ')"></span>
        </div>

        <div class="pt-2 flex items-center justify-end gap-3">
            <button type="button" @click="savePackageModalOpen = false"
                    class="px-5 py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition cursor-pointer">
                انصراف
            </button>
            <button type="submit" :disabled="savingPackage"
                    class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-xs font-black shadow-md transition cursor-pointer flex items-center gap-2">
                <svg x-show="savingPackage" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                <span>ذخیره و اضافه شدن به لیست</span>
            </button>
        </div>
    </form>
</x-ui.modal>
