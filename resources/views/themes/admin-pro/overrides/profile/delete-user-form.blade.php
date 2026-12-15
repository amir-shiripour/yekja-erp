@php
    $cardClass = "bg-white dark:bg-gray-800 rounded-2xl border border-gray-200 dark:border-gray-700 shadow-sm mb-6";
    $headerClass = "flex flex-wrap items-center justify-between gap-3 rounded-t-2xl";
    $titleClass = "text-sm font-bold text-red-700 dark:text-red-400 flex items-center gap-2";
    $btnDangerClass = "h-10 inline-flex items-center justify-center gap-2 px-5 rounded-xl text-xs font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap bg-rose-600 hover:bg-rose-700 text-white shadow-sm shadow-rose-600/20";
    $footerClass = "px-6 py-4 border-t border-gray-100 dark:border-gray-700 flex items-center gap-3 rounded-b-2xl max-sm:flex-col max-sm:items-stretch";
@endphp

<div class="{{ $cardClass }}">
    {{-- هدر --}}
    <div class="px-6 py-4 ">
        <div class="{{ $headerClass }}">
            <h2 class="{{ $titleClass }}">{{ __('حذف حساب کاربری') }}</h2>
        </div>

        {{-- محتوا --}}
        <p class="mt-2 text-xs leading-6 text-gray-600 dark:text-gray-400">
            {{ __('پس از حذف حساب کاربری شما، تمام منابع و داده‌های آن به‌طور دائم حذف خواهند شد. قبل از حذف حساب، لطفاً هرگونه داده یا اطلاعاتی را که مایل به نگهداری آن هستید، دانلود کنید.') }}
        </p>
    </div>


    {{-- فوتر --}}
    <div class="{{ $footerClass }}">
        <button type="button" wire:click="confirmUserDeletion" wire:loading.attr="disabled" class="{{ $btnDangerClass }}">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
            </svg>
            {{ __('حذف دائمی حساب کاربری') }}
        </button>
    </div>

    <!-- Delete User Confirmation Modal -->
    <div x-data class="contents">
        <x-ui.modal show="$wire.confirmingUserDeletion" close="$wire.set('confirmingUserDeletion', false)" panel-class="text-center"
                    role="dialog" aria-modal="true" aria-labelledby="delete-user-title"
                    x-on:confirming-delete-user.window="setTimeout(() => $el.querySelector('input')?.focus(), 250)">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-rose-50 dark:bg-rose-950/50 text-rose-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div>
                <h3 id="delete-user-title" class="text-sm font-black text-gray-900 dark:text-white">{{ __('تایید حذف حساب کاربری') }}</h3>
                <p class="text-xs leading-6 text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('آیا از حذف حساب کاربری خود اطمینان دارید؟ این عملیات غیرقابل بازگشت است و تمام اطلاعات شما برای همیشه حذف خواهد شد. لطفاً برای تأیید، رمز عبور خود را وارد کنید.') }}
                </p>
            </div>

            <div class="text-start">
                <x-ui.password-input :label="false" :placeholder="__('رمز عبور خود را وارد کنید...')" wire:model="password"
                                     wire:keydown.enter="deleteUser"/>
                <x-input-error for="password" class="mt-2 text-xs text-red-500 font-bold" />
            </div>

            <div class="flex items-center justify-center gap-2.5 pt-2">
                <button type="button" wire:click="$set('confirmingUserDeletion', false)" wire:loading.attr="disabled"
                        class="h-10 px-4 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">
                    {{ __('انصراف و بازگشت') }}
                </button>
                <button type="button" wire:click="deleteUser" wire:loading.attr="disabled"
                        class="h-10 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-xs font-black cursor-pointer">
                    {{ __('حذف دائمی حساب') }}
                </button>
            </div>
        </x-ui.modal>
    </div>
</div>
