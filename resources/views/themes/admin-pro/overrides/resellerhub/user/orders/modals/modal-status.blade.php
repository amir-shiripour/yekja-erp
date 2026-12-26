@php
    $mHead = 'flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700';
    $mCancel = 'px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors cursor-pointer disabled:opacity-50';
    $mSubmit = 'px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-colors cursor-pointer flex items-center gap-2';
    $mSpin = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>';
@endphp

{{-- Status change confirmation --}}
<x-ui.modal show="openStatusModal" close="!statusSubmitting && (openStatusModal = false)">
    <div class="{{ $mHead }}">
        <span class="flex items-center justify-center shrink-0" :style="`color: ${pendingStatusColor}`">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['refresh'] }}"/></svg>
        </span>
        <h3 class="text-base font-black text-gray-900 dark:text-white">تایید تغییر وضعیت سفارش</h3>
    </div>

    <div class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 flex items-center justify-around gap-3">
        <div class="text-center space-y-1.5 min-w-0">
            <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block">وضعیت فعلی</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-xs font-bold border" style="background: {{ $statusColor }}14; color: {{ $statusColor }}; border-color: {{ $statusColor }}40">
                <span class="w-1.5 h-1.5 rounded-full" style="background: {{ $statusColor }}"></span>{{ $statusLabel }}
            </span>
        </div>
        <svg class="w-5 h-5 text-gray-400 shrink-0 mt-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
        <div class="text-center space-y-1.5 min-w-0">
            <span class="text-[11px] font-bold text-gray-500 dark:text-gray-400 block">وضعیت جدید</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-xs font-bold border" :style="`background: ${pendingStatusColor}14; color: ${pendingStatusColor}; border-color: ${pendingStatusColor}40`">
                <span class="w-1.5 h-1.5 rounded-full" :style="`background: ${pendingStatusColor}`"></span><span x-text="pendingStatusName"></span>
            </span>
        </div>
    </div>

    <div class="p-3.5 rounded-xl border text-xs leading-relaxed font-bold flex items-start gap-2.5"
         :class="{
             'bg-rose-50/60 border-rose-100 text-rose-800 dark:bg-rose-950/20 dark:border-rose-900/40 dark:text-rose-300': pendingStatusId === 'cancelled',
             'bg-amber-50/60 border-amber-100 text-amber-800 dark:bg-amber-950/20 dark:border-amber-900/40 dark:text-amber-300': pendingStatusId === 'inactive' || pendingStatusId === 'suspended',
             'bg-emerald-50/60 border-emerald-100 text-emerald-800 dark:bg-emerald-950/20 dark:border-emerald-900/40 dark:text-emerald-300': pendingStatusId === 'active' || pendingStatusId === 'completed',
             'bg-sky-50/60 border-sky-100 text-sky-800 dark:bg-sky-950/20 dark:border-sky-900/40 dark:text-sky-300': pendingStatusId === 'pending',
         }">
        <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['info'] }}"/></svg>
        <div>
            <p x-show="pendingStatusId === 'cancelled'">هشدار: با تغییر وضعیت به «لغو شده»، اشتراک و خدمات مربوط به این سفارش لغو گردیده و گردش‌کارهای خودکار مربوطه متوقف یا اعمال خواهند شد.</p>
            <p x-show="pendingStatusId === 'inactive' || pendingStatusId === 'suspended'">با تغییر وضعیت به «غیر فعال»، وضعیت سفارش به حالت معلق درآمده و اقدامات مقتضی گردش کار اعمال می‌شود.</p>
            <p x-show="pendingStatusId === 'active' || pendingStatusId === 'completed'">با فعال‌سازی وضعیت سفارش، دسترسی‌ها و یادآورهای تمدید دوره‌ای فعال خواهند بود.</p>
            <p x-show="pendingStatusId === 'pending'">سفارش به وضعیت «در انتظار» تغییر خواهد یافت تا بررسی‌ها یا فرایند پرداخت تکمیل شود.</p>
        </div>
    </div>

    <form action="{{ route('reseller.orders.update', $order->id) }}" method="POST" @submit="statusSubmitting = true" class="pt-1 flex items-center justify-end gap-2.5">
        @csrf
        @method('PUT')
        <input type="hidden" name="status" :value="pendingStatusId">
        <input type="hidden" name="renewal_price_type" value="{{ $order->renewal_price_type ?? 'auto' }}">
        <button type="button" @click="openStatusModal = false" :disabled="statusSubmitting" class="{{ $mCancel }}">انصراف</button>
        <button type="submit" :disabled="statusSubmitting" class="{{ $mSubmit }}">
            <span x-show="statusSubmitting" x-cloak>{!! $mSpin !!}</span>
            <span>تایید و تغییر وضعیت</span>
        </button>
    </form>
</x-ui.modal>
