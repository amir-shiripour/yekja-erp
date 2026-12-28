<div x-data="cancelInvoiceModalHandler()"
     x-init="$watch('isOpen', v => document.documentElement.classList.toggle('overflow-hidden', v))"
     x-on:keydown.escape.window="closeModal()"
     class="contents">
<x-ui.modal show="isOpen" close="closeModal()" max-width="max-w-lg" z-index="z-[99999]"
            aria-labelledby="cancel-invoice-modal-title" role="dialog" aria-modal="true" dir="rtl">

    <x-ui.modal-header id="cancel-invoice-modal-title" title="لغو صورت‌حساب سفارش" close="closeModal()">
        <x-slot:icon>
            <svg class="text-rose-600 dark:text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
        </x-slot:icon>
    </x-ui.modal-header>

    <p class="text-xs text-gray-600 dark:text-gray-300 leading-6">
        آیا از لغو این فاکتور و انصراف از سفارش در انتظار پرداخت اطمینان دارید؟
    </p>

    {{-- Invoice Info Summary --}}
    <div class="rounded-xl px-4 bg-gray-100/80 dark:bg-gray-900/40 text-xs divide-y divide-gray-200/70 dark:divide-gray-700/60 [&>div]:flex [&>div]:flex-wrap [&>div]:items-baseline [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1 [&>div]:py-2.5">
        <div>
            <span class="text-gray-500 dark:text-gray-400">شماره صورتحساب:</span>
            <span class="font-bold text-gray-900 dark:text-white font-mono break-all" dir="ltr"
                  x-text="invoiceNumber ? ('#' + invoiceNumber) : '—'"></span>
        </div>
        <div x-show="packageName">
            <span class="text-gray-500 dark:text-gray-400">پکیج انتخابی:</span>
            <span class="min-w-0 font-bold leading-5 text-gray-900 dark:text-white wrap-anywhere" x-text="packageName"></span>
        </div>
        <div x-show="amountFormatted">
            <span class="text-gray-500 dark:text-gray-400">مبلغ صورتحساب:</span>
            <span class="font-black text-sm text-gray-900 dark:text-white" x-text="amountFormatted"></span>
        </div>
    </div>

    {{-- Explanatory Notice --}}
    <div class="p-3.5 rounded-xl bg-amber-50/80 dark:bg-amber-950/30 text-xs leading-6 text-amber-800 dark:text-amber-300">
        با تأیید لغو، این فاکتور باطل شده و قفل سفارش موقت برداشته می‌شود. پس از آن می‌توانید مجدداً هر پلن، دوره یا درگاه دلخواه دیگری را برای سامانه انتخاب و فعال‌سازی نمایید.
    </div>

    {{-- Footer Action Buttons --}}
    <div class="flex items-stretch sm:justify-end gap-2">
        <button type="button"
                @click="closeModal()"
                :disabled="isLoading"
                class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer disabled:opacity-50">
            انصراف و بازگشت
        </button>

        <button type="button"
                @click="submitCancel()"
                :disabled="isLoading || !invoiceId"
                class="flex-1 sm:flex-none px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition-colors inline-flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
            <template x-if="isLoading">
                <svg class="animate-spin w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
            </template>
            <span x-text="isLoading ? 'در حال لغو فاکتور...' : 'بله، فاکتور لغو شود'"></span>
        </button>
    </div>
</x-ui.modal>
</div>

<script>
    function cancelInvoiceModalHandler() {
        return {
            isOpen: false,
            isLoading: false,
            invoiceId: null,
            invoiceNumber: '',
            packageName: '',
            amountFormatted: '',

            init() {
                window.openCancelInvoiceModal = (payload, num, pkg, amount) => {
                    if (typeof payload === 'object' && payload !== null) {
                        this.invoiceId = payload.id || payload.invoice_id;
                        this.invoiceNumber = payload.invoice_number || payload.number || '';
                        this.packageName = payload.package_name || payload.packageName || '';
                        this.amountFormatted = payload.invoice_due_formatted || payload.amountFormatted || payload.amount_formatted || '';
                    } else {
                        this.invoiceId = payload;
                        this.invoiceNumber = num || '';
                        this.packageName = pkg || '';
                        this.amountFormatted = amount || '';
                    }
                    this.isLoading = false;
                    this.isOpen = true;
                };

                window.closeCancelInvoiceModal = () => {
                    this.isOpen = false;
                };
            },

            closeModal() {
                if (this.isLoading) return;
                this.isOpen = false;
            },

            async submitCancel() {
                if (!this.invoiceId || this.isLoading) return;
                this.isLoading = true;

                try {
                    const cancelUrl = "{{ route('tenant.subscription.invoices.cancel', ':id') }}".replace(':id', this.invoiceId);
                    const res = await fetch(cancelUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });

                    const data = await res.json();
                    this.isLoading = false;

                    if (res.ok && data.success) {
                        this.isOpen = false;
                        if (window.showToast) {
                            window.showToast('success', data.message || 'فاکتور با موفقیت لغو شد.');
                        }
                        if (window.Livewire) {
                            window.Livewire.dispatch('refresh-onboarding');
                            window.Livewire.dispatch('onboarding-tour-updated');
                        }
                        setTimeout(() => window.location.reload(), 600);
                    } else {
                        const err = data.message || 'خطا در لغو فاکتور.';
                        if (window.showToast) {
                            window.showToast('error', err);
                        } else {
                            alert(err);
                        }
                    }
                } catch (err) {
                    this.isLoading = false;
                    if (window.showToast) {
                        window.showToast('error', 'خطا در برقراری ارتباط با سرور.');
                    }
                }
            }
        };
    }
</script>
