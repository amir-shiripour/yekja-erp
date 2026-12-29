<div class="mx-auto w-full max-w-5xl sm:max-w-6xl rounded-3xl border border-indigo-100 dark:border-indigo-900/40 bg-white dark:bg-gray-900 p-5 sm:p-6 shadow-xl shadow-indigo-600/5">
    <div class="flex items-center gap-2 mb-4">
        <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
        </svg>
        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">اطلاعات خریدار</h3>
        <span class="text-[11px] text-gray-400 dark:text-gray-500">اطلاعات ثبت‌شده روی حساب شما؛ در صورت نیاز ویرایش کنید</span>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div @if($errors->has('name')) data-invalid @endif>
            <label for="checkout-buyer-name" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">نام و نام خانوادگی <span class="text-red-500">*</span></label>
            <div class="flex items-center rounded-xl bg-gray-50 dark:bg-gray-800 border overflow-hidden"
                 @class([
                     'border-red-500 ring-1 ring-red-500/30' => $errors->has('name'),
                     'border-gray-200 dark:border-gray-700' => !$errors->has('name'),
                 ])>
                <input id="checkout-buyer-name" type="text" autocomplete="name" wire:model="name" placeholder="مثلاً علی رضایی"
                       class="flex-1 min-w-0 px-4 py-3 bg-transparent border-0 text-sm focus:ring-0 text-gray-900 dark:text-white placeholder-gray-400">
            </div>
            @error('name')
                <div data-invalid class="mt-2 rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200">{{ $message }}</div>
            @enderror
        </div>
        <div @if($errors->has('mobile')) data-invalid @endif>
            <label for="checkout-buyer-mobile" class="block text-xs font-bold text-gray-700 dark:text-gray-300 mb-1.5">شماره موبایل</label>
            <div class="flex items-center rounded-xl bg-gray-50 dark:bg-gray-800 border overflow-hidden"
                 @class([
                     'border-red-500 ring-1 ring-red-500/30' => $errors->has('mobile'),
                     'border-gray-200 dark:border-gray-700' => !$errors->has('mobile'),
                 ])>
                <input id="checkout-buyer-mobile" type="tel" inputmode="numeric" autocomplete="tel" dir="ltr"
                       wire:model="mobile" placeholder="09xxxxxxxxx"
                       class="flex-1 min-w-0 px-4 py-3 bg-transparent border-0 text-sm text-left focus:ring-0 text-gray-900 dark:text-white placeholder-gray-400">
            </div>
            @error('mobile')
                <div data-invalid class="mt-2 rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200">{{ $message }}</div>
            @enderror
        </div>
    </div>
    @error('identity')
        <div data-invalid class="mt-3 rounded-xl bg-red-50 p-3 text-xs font-bold text-red-600 border border-red-200">{{ $message }}</div>
    @enderror
</div>
