{{-- The amount to pay as one quiet row with its small copy button, above the payer form (card-to-card, POS, installment), so the exact sum
     is at hand while filling the receipt. Same clientPaymentModal() state: paymentAmount, copyAmount(), copiedKey. Needs $currencyLabel. --}}
<div class="flex items-center justify-between gap-3 rounded-2xl bg-gray-50 px-4 py-3 dark:bg-gray-800">
    <span class="text-xs text-gray-500 dark:text-gray-400">مبلغ قابل پرداخت</span>
    <span class="flex items-center gap-2">
        <button type="button" @click="copyAmount()" x-effect="copiedKey === 'amount' && $dispatch('portal-toast', 'مبلغ کپی شد')" aria-label="کپی مبلغ" title="کپی مبلغ"
                class="relative grid size-6 place-items-center rounded-full bg-white text-gray-600 shadow-(--portal-shadow) transition-colors hover:text-gray-900 focus-visible:ring-2 focus-visible:ring-(--portal-primary) dark:bg-gray-700 dark:text-gray-300">
            <x-portal.copy-icon on="copiedKey === 'amount'" />
        </button>
        <span class="text-base font-semibold tabular-nums text-gray-900 dark:text-gray-100" x-text="paymentAmount"></span>
        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $currencyLabel }}</span>
    </span>
</div>
