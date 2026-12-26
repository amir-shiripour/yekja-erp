@php
    $mHead = 'flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700';
    $mCancel = 'px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors cursor-pointer disabled:opacity-50';
    $mSubmit = 'px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-colors cursor-pointer flex items-center gap-2';
    $mSpin = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>';
    $mRow = 'flex justify-between items-center gap-3';
@endphp
<x-ui.modal show="openRenewalModal" close="!renewalSubmitting && (openRenewalModal = false)" max-width="max-w-lg">
    <div class="{{ $mHead }}">
        <span class="text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['doc'] }}"/></svg>
        </span>
        <div class="min-w-0 flex items-center gap-1.5">
            <h3 class="text-base font-black text-gray-900 dark:text-white">صدور فوری فاکتور تمدید</h3>
            <x-ui.info-tip title="صدور فوری فاکتور تمدید" :text="'دوره تمدید به‌صورت خودکار از پکیج سفارش ' . $faNum($order->order_number) . ' تعیین می‌شود'" class="shrink-0 [&_[role=tooltip]]:bottom-auto! [&_[role=tooltip]]:top-full! [&_[role=tooltip]]:mt-1.5 [&_[role=tooltip]]:mb-0!"/>
        </div>
    </div>

    <dl class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 space-y-2.5 text-xs">
        <div class="{{ $mRow }}">
            <dt class="text-gray-500 dark:text-gray-400 shrink-0">کاربر زیرمجموعه:</dt>
            <dd class="font-bold text-gray-900 dark:text-white text-end break-words min-w-0">{{ $clientName }}</dd>
        </div>
        @if($tenant)
            <div class="{{ $mRow }}">
                <dt class="text-gray-500 dark:text-gray-400 shrink-0">سامانه متصل:</dt>
                <dd class="font-bold text-indigo-600 dark:text-indigo-400 text-end break-words min-w-0">{{ $tenant->name }}</dd>
            </div>
        @endif
        <div class="{{ $mRow }}">
            <dt class="text-gray-500 dark:text-gray-400 shrink-0">پکیج:</dt>
            <dd class="font-bold text-gray-900 dark:text-white text-end break-words min-w-0">{{ $package?->name ?? 'طرح اختصاصی (سفارشی)' }}</dd>
        </div>
        <div class="{{ $mRow }}">
            <dt class="text-gray-500 dark:text-gray-400 shrink-0">تاریخ سررسید بعدی:</dt>
            <dd class="font-bold text-gray-900 dark:text-white tabular-nums">{{ $renewalDisplayNextDate ? $faNum($renewalDisplayNextDate) : 'یک دوره پس از سررسید فعلی' }}</dd>
        </div>
        <div class="{{ $mRow }} pt-2.5 border-t border-gray-200/60 dark:border-gray-700/60">
            <dt class="text-gray-500 dark:text-gray-400 shrink-0">مبلغ فاکتور تمدید:</dt>
            <dd><x-ui.money class="font-black text-sm text-emerald-600 dark:text-emerald-400" :amount="$renewalDisplayPrice" :currency="$currencyLabel" /></dd>
        </div>
    </dl>

    <form action="{{ route('reseller.orders.renewal-invoice', $order->id) }}" method="POST" @submit="renewalSubmitting = true" class="space-y-4">
        @csrf
        <div class="space-y-2">
            <div class="flex items-center justify-between gap-2">
                <span class="block text-xs font-bold text-gray-700 dark:text-gray-300">دوره مالی فاکتور تمدید</span>
                <x-ui.badge variant="indigo">بر اساس سفارش فعلی</x-ui.badge>
            </div>
            <div class="p-3.5 rounded-xl border border-indigo-200 dark:border-indigo-800/60 bg-indigo-50/50 dark:bg-indigo-950/20 flex items-center justify-between gap-3 flex-wrap">
                <div class="flex items-center gap-2.5 min-w-0">
                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['cal'] }}"/></svg>
                    <div class="min-w-0 flex items-center gap-1.5">
                        <span class="font-black text-sm text-indigo-700 dark:text-indigo-300">{{ $renewalDurationLbl }}</span>
                        <x-ui.info-tip :title="$renewalDurationLbl" :text="$isCustomPeriod ? 'پکیج سفارشی — دقیقاً همان مدت سفارش ثبت‌شده تمدید می‌شود' : 'پکیج سیستمی — همان دوره ثبت‌شده در سفارش'" class="shrink-0"/>
                    </div>
                </div>
                <div class="text-end shrink-0 max-sm:w-full max-sm:flex max-sm:items-center max-sm:justify-between max-sm:gap-2">
                    <span class="block text-[11px] font-bold text-gray-500 dark:text-gray-400 sm:mb-0.5">مبلغ این دوره</span>
                    <x-ui.money class="font-black text-sm text-indigo-700 dark:text-indigo-300" :amount="$renewalDisplayPrice" :currency="$currencyLabel" />
                </div>
            </div>
        </div>

        <div class="pt-1 flex items-center justify-end gap-2.5">
            <button type="button" @click="openRenewalModal = false" :disabled="renewalSubmitting" class="{{ $mCancel }}">انصراف</button>
            <button type="submit" :disabled="renewalSubmitting" class="{{ $mSubmit }}">
                <span x-show="renewalSubmitting" x-cloak>{!! $mSpin !!}</span>
                <span>تایید و صدور فاکتور</span>
            </button>
        </div>
    </form>
</x-ui.modal>
