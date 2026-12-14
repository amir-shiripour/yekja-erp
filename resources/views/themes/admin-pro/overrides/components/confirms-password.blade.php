{{-- admin-pro: Jetstream's password-confirm wrapper; the popup is x-ui.modal instead of x-dialog-modal (same Livewire API) --}}
@props(['title' => 'تأیید رمز عبور', 'content' => 'برای امنیت بیشتر، لطفاً پیش از ادامه رمز عبور خود را وارد کنید.', 'button' => 'تأیید'])

@php
    $confirmableId = md5($attributes->wire('then'));
@endphp

<span
    {{ $attributes->wire('then') }}
    x-data
    x-ref="span"
    x-on:click="$wire.startConfirmingPassword('{{ $confirmableId }}')"
    x-on:password-confirmed.window="setTimeout(() => $event.detail.id === '{{ $confirmableId }}' && $refs.span.dispatchEvent(new CustomEvent('then', { bubbles: false })), 250);"
>
    {{ $slot }}
</span>

@once
{{-- display:contents: the popup lands inside button rows; this keeps it out of their flex gap --}}
<div x-data class="contents">
    <x-ui.modal show="$wire.confirmingPassword" close="$wire.stopConfirmingPassword()" panel-class="text-start"
                role="dialog" aria-modal="true" aria-labelledby="confirm-password-title"
                x-on:confirming-password.window="setTimeout(() => $el.querySelector('input')?.focus(), 250)">
        <h3 id="confirm-password-title" class="text-sm font-black text-gray-900 dark:text-white">{{ $title }}</h3>

        <div>
            <x-ui.password-input :label="false" placeholder="رمز عبور" wire:model="confirmablePassword"
                                 wire:keydown.enter="confirmPassword"/>
            <x-input-error for="confirmable_password" class="mt-2 text-xs text-red-500 font-bold" />
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-2">
            <button type="button" wire:click="stopConfirmingPassword" wire:loading.attr="disabled"
                    class="h-10 px-4 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold cursor-pointer">
                انصراف
            </button>
            <button type="button" dusk="confirm-password-button" wire:click="confirmPassword" wire:loading.attr="disabled"
                    class="h-10 px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-xs font-black cursor-pointer">
                {{ $button }}
            </button>
        </div>
    </x-ui.modal>
</div>
@endonce
