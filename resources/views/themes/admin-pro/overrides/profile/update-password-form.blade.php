@php
    $cardClass = "bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm mb-6";
    $headerClass = "px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-900/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4";
    $titleClass = "text-sm sm:text-base font-black text-gray-900 dark:text-white flex items-center gap-2";
    $needsPassword = (bool) auth()->user()?->password_generated;
@endphp

{{-- Save stays disabled until the required fields are filled --}}
<form wire:submit="updatePassword" class="{{ $cardClass }}"
      x-data="{ get ready() { return !!($wire.state.password && $wire.state.password_confirmation && (@js($needsPassword) || $wire.state.current_password)) } }">
    {{-- هدر فرم --}}
    <div class="{{ $headerClass }}">
        <div class="min-w-0">
            <h2 class="{{ $titleClass }}">{{ $needsPassword ? __('تعیین رمز عبور') : __('تغییر رمز عبور') }}</h2>
            <p class="mt-1 text-xs leading-6 text-gray-500 dark:text-gray-400">
                {{ $needsPassword ? __('شما تاکنون رمز عبوری برای این حساب تعیین نکرده‌اید. برای ورود با رمز عبور، یک رمز دلخواه تعیین کنید.') : __('برای حفظ امنیت حساب کاربری خود، از یک رمز عبور طولانی و تصادفی استفاده کنید.') }}
            </p>
        </div>
    </div>

    {{-- محتوای فرم --}}
    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        @if (! $needsPassword)
        <div class="md:col-span-2 md:w-1/2 md:pe-3">
            <x-ui.password-input id="current_password" :label="__('رمز عبور فعلی')" wire:model="state.current_password"/>
            <x-input-error for="current_password" class="mt-2 text-xs text-red-500 font-bold" />
        </div>
        @endif

        <div class="md:col-span-1">
            <x-ui.password-input id="password" :label="__('رمز عبور جدید')" strength wire:model="state.password"/>
            <x-input-error for="password" class="mt-2 text-xs text-red-500 font-bold" />
        </div>

        <div class="md:col-span-1">
            <x-ui.password-input id="password_confirmation" :label="__('تأیید رمز عبور جدید')" wire:model="state.password_confirmation"/>
            <x-input-error for="password_confirmation" class="mt-2 text-xs text-red-500 font-bold" />
        </div>
    </div>

    <x-ui.submit-bar :sticky="false" :showCancel="false" wireTarget="updatePassword"
                     submitDisabledExpr="!ready"
                     :submitLabel="__('ذخیره تغییرات')" :loadingLabel="__('در حال ذخیره...')"
                     class="rounded-none! rounded-b-2xl! border-x-0! border-b-0! shadow-none! [&>div:empty]:hidden
                            max-sm:[&>div:last-child]:flex-col-reverse max-sm:[&>div:last-child]:items-stretch max-sm:[&>div:last-child>button]:flex-none">
        <x-action-message class="text-xs font-bold text-emerald-600 dark:text-emerald-400 max-sm:text-center" on="saved">
            {{ __('رمز عبور با موفقیت تغییر یافت.') }}
        </x-action-message>
    </x-ui.submit-bar>
</form>
