@php
    $mHead = 'flex items-center gap-3 pb-4 border-b border-gray-100 dark:border-gray-700';
    $mCancel = 'px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-bold transition-colors cursor-pointer disabled:opacity-50';
    $mSubmit = 'px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold shadow-xs shadow-indigo-600/20 transition-colors cursor-pointer flex items-center gap-2';
    $mSpin = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>';
    $mLabel = 'block text-xs font-bold text-gray-700 dark:text-gray-300';
    $mInput = 'w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-900/50 px-4 py-2.5 text-sm font-medium text-gray-900 dark:text-white placeholder:text-xs placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all';
    $calcModes = ['prorated' => 'تسهیم به نسبت (روزهای باقیمانده)', 'full' => 'مابه‌التفاوت کامل دوره', 'custom' => 'مبلغ دستی / توافقی'];
@endphp

{{-- Package upgrade --}}
<x-ui.modal show="openUpgradeModal" close="!upgradeSubmitting && (openUpgradeModal = false)" max-width="max-w-2xl">
    <div class="{{ $mHead }}">
        <span class="text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['up'] }}"/></svg>
        </span>
        <div class="min-w-0">
            <h3 class="text-base font-black text-gray-900 dark:text-white">ارتقای پکیج به سطح بالاتر</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">محاسبه مابه‌التفاوت و صدور فاکتور جدید برای سفارش <span class="tabular-nums" dir="ltr">{{ $faNum($order->order_number) }}</span></p>
        </div>
    </div>

    <dl class="p-3 rounded-xl bg-gray-50 dark:bg-gray-900/40 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
        <div class="min-w-0"><dt class="text-gray-500 dark:text-gray-400 mb-1">پکیج فعلی</dt><dd class="font-black text-gray-900 dark:text-white break-words">{{ $package?->name ?? 'طرح قبلی' }}</dd></div>
        <div class="min-w-0"><dt class="text-gray-500 dark:text-gray-400 mb-1">دوره اشتراک</dt><dd class="font-black text-indigo-600 dark:text-indigo-400">{{ $order->billing_cycle_label ?: reseller_duration_label($order->billing_cycle) }}</dd></div>
        <div class="min-w-0"><dt class="text-gray-500 dark:text-gray-400 mb-1">مبلغ پرداختی پایه</dt><dd class="font-black text-gray-900 dark:text-white">{{ $money($order->total_amount) }}</dd></div>
        <div class="min-w-0"><dt class="text-gray-500 dark:text-gray-400 mb-1">زمان باقیمانده</dt><dd class="font-black text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $remainingDaysCount > 0 ? $faNum($remainingDaysCount) . ' روز' : 'پایان‌یافته' }}</dd></div>
    </dl>

    <form method="POST" action="{{ route('reseller.orders.upgrade-package', $order->id) }}" @submit="upgradeSubmitting = true" class="space-y-5">
        @csrf
        <input type="hidden" name="new_package_id" :value="selectedUpgradePackageId">
        <input type="hidden" name="calculation_mode" :value="upgradeCalcMode">
        <input type="hidden" name="custom_price" :value="upgradeCalcMode === 'custom' ? finalUpgradeAmount : ''">
        <input type="hidden" name="issue_invoice" :value="upgradeIssueInvoice ? '1' : '0'">

        {{-- 1. Package --}}
        <div>
            <span class="{{ $mLabel }} mb-2">۱. انتخاب پکیج جدید جهت ارتقا <span class="text-rose-500">*</span></span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-60 overflow-y-auto scrollbar-thin pe-1">
                <template x-for="pkg in packagesData" :key="pkg.id">
                    <button type="button" @click="canSelectPackage(pkg) && selectUpgradePackage(pkg.id)" :disabled="!canSelectPackage(pkg)"
                            class="p-3.5 rounded-xl border transition-all text-start flex flex-col gap-2 min-w-0"
                            :class="!canSelectPackage(pkg) ? 'opacity-50 cursor-not-allowed bg-gray-50 dark:bg-gray-900/40 border-gray-200 dark:border-gray-700' : (selectedUpgradePackageId == pkg.id ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/20 ring-2 ring-indigo-500/20 cursor-pointer' : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700 bg-white dark:bg-gray-800 cursor-pointer')">
                        <span class="flex items-start justify-between gap-2 w-full">
                            <span class="font-black text-sm text-gray-900 dark:text-white break-words min-w-0" x-text="pkg.name"></span>
                            <span x-show="pkg.id == currentPackageId" class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-xl border bg-gray-100 text-gray-600 border-gray-200 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-600">فعلی</span>
                            <span x-show="pkg.id != currentPackageId && isPackageCheaper(pkg)" class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-xl border bg-rose-50 text-rose-700 border-rose-200/80 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800/60">تعرفه کمتر</span>
                            <span x-show="pkg.id != currentPackageId && !isPackageCheaper(pkg) && selectedUpgradePackageId == pkg.id" class="shrink-0 text-[10px] font-bold px-2 py-0.5 rounded-xl border bg-indigo-50 text-indigo-700 border-indigo-200/80 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-800/60">انتخاب‌شده</span>
                        </span>
                        <span class="text-[11px] text-gray-500 dark:text-gray-400" x-text="toFa(pkg.modules_count) + ' ماژول پیش‌فرض'"></span>
                        <span class="flex items-center justify-between gap-2 w-full text-xs pt-2 border-t border-gray-100 dark:border-gray-700/50">
                            <span class="text-gray-500 dark:text-gray-400 font-bold">قیمت دوره</span>
                            <span class="font-black text-gray-900 dark:text-white whitespace-nowrap"><span class="tabular-nums" x-text="toFa(formatNumber(pkg.price_for_order_cycle))"></span> <span class="text-[0.75em] font-medium opacity-75">{{ $currencyLabel }}</span></span>
                        </span>
                    </button>
                </template>
            </div>
        </div>

        {{-- 2. Calculation mode --}}
        <div x-show="selectedUpgradePackageId" x-collapse x-cloak>
            <div class="space-y-2.5">
                <span class="{{ $mLabel }}">۲. شیوه محاسبه مابه‌التفاوت</span>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                    @foreach($calcModes as $mode => $modeLabel)
                        <label class="flex items-center gap-2.5 p-3 rounded-xl border text-xs font-bold cursor-pointer transition-colors"
                               :class="upgradeCalcMode === '{{ $mode }}' ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/20 text-indigo-900 dark:text-indigo-200' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700/40'">
                            <input type="radio" value="{{ $mode }}" x-model="upgradeCalcMode" class="w-4 h-4 text-indigo-600 border-gray-300 dark:border-gray-600 focus:ring-indigo-500/30 shrink-0">
                            <span>{{ $modeLabel }}</span>
                        </label>
                    @endforeach
                </div>
                <div x-show="upgradeCalcMode === 'custom'" x-collapse>
                    <div class="pt-1">
                        <label for="upgrade-custom-price" class="{{ $mLabel }} mb-2">مبلغ مورد نظر مابه‌التفاوت</label>
                        <div class="relative">
                            <input id="upgrade-custom-price" type="text" x-model="customUpgradePrice" @input="formatCustomPrice($event)"
                                   placeholder="مثال: ۵۰۰,۰۰۰" dir="ltr" class="{{ $mInput }} font-bold text-left pl-14">
                            <span class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-gray-400 text-[11px] font-bold">{{ $currencyLabel }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Breakdown --}}
        <div x-show="selectedUpgradePackageId" x-collapse x-cloak>
            <dl class="p-4 rounded-xl bg-gray-50 dark:bg-gray-900/40 space-y-2 text-xs">
                <div class="flex items-center justify-between gap-3 text-gray-600 dark:text-gray-400">
                    <dt class="min-w-0">قیمت پکیج جدید (<span x-text="selectedNewPackage ? selectedNewPackage.name : ''"></span>)</dt>
                    <dd class="font-bold text-gray-900 dark:text-white whitespace-nowrap"><span class="tabular-nums" x-text="toFa(formatNumber(newPackagePrice))"></span> <span class="text-[0.75em] font-medium opacity-75">{{ $currencyLabel }}</span></dd>
                </div>
                <div class="flex items-center justify-between gap-3 text-gray-600 dark:text-gray-400">
                    <dt>کسر بابت پکیج فعلی</dt>
                    <dd class="font-bold text-gray-900 dark:text-white whitespace-nowrap"><span class="tabular-nums" x-text="toFa(formatNumber(oldPackagePrice))"></span> <span class="text-[0.75em] font-medium opacity-75">{{ $currencyLabel }}</span></dd>
                </div>
                <div x-show="upgradeCalcMode === 'prorated' && remainingDaysCount > 0" class="flex items-center justify-between gap-3 text-indigo-700 dark:text-indigo-400 pt-2 border-t border-gray-200/60 dark:border-gray-700/60">
                    <dt>نسبت روزهای باقیمانده</dt>
                    <dd class="font-bold tabular-nums" x-text="toFa(remainingDaysCount) + ' از ' + toFa(totalCycleDaysCount) + ' روز'"></dd>
                </div>
                <div class="flex items-center justify-between gap-3 pt-2 border-t border-gray-200 dark:border-gray-700 text-sm font-black text-gray-900 dark:text-white">
                    <dt x-text="upgradeIssueInvoice ? 'مبلغ نهایی فاکتور ارتقا' : 'مابه‌التفاوت محاسبه‌شده'"></dt>
                    <dd class="text-base text-emerald-600 dark:text-emerald-400 whitespace-nowrap"><span class="tabular-nums" x-text="finalUpgradeAmountFormatted"></span> <span class="text-[0.75em] font-medium opacity-75">{{ $currencyLabel }}</span></dd>
                </div>
            </dl>
        </div>

        {{-- Issue invoice --}}
        <div class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 flex items-center justify-between gap-3">
            <div class="flex items-center gap-1.5 min-w-0">
                <span class="text-xs font-black text-gray-800 dark:text-gray-200">صدور فاکتور برای ارتقا</span>
                <x-ui.info-tip title="صدور فاکتور برای ارتقا" text="در صورت غیرفعال بودن، ارتقا مستقیماً اعمال می‌شود."/>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span class="text-xs font-bold transition-colors" :class="upgradeIssueInvoice ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400'" x-text="upgradeIssueInvoice ? 'فاکتور صادر شود' : 'عدم صدور'"></span>
                <x-ui.toggle color="emerald" x-model="upgradeIssueInvoice" aria-label="صدور فاکتور برای ارتقا"/>
            </div>
        </div>

        {{-- Notes --}}
        <div>
            <label for="upgrade-notes" class="{{ $mLabel }} mb-2" x-text="upgradeIssueInvoice ? 'یادداشت برای فاکتور ارتقا (اختیاری)' : 'یادداشت ارتقای پکیج (اختیاری)'"></label>
            <input id="upgrade-notes" type="text" name="notes" x-model="upgradeNotes" placeholder="توضیحات تکمیلی پیرامون ارتقا..." class="{{ $mInput }}">
        </div>

        <div class="pt-1 flex items-center justify-end gap-2.5">
            <button type="button" @click="openUpgradeModal = false" :disabled="upgradeSubmitting" class="{{ $mCancel }}">انصراف</button>
            <button type="submit" :disabled="!selectedUpgradePackageId || !canSelectPackage(selectedNewPackage) || upgradeSubmitting" class="{{ $mSubmit }}">
                <span x-show="upgradeSubmitting" x-cloak>{!! $mSpin !!}</span>
                <span x-text="upgradeIssueInvoice ? 'تایید و صدور فاکتور ارتقا' : 'تایید و اعمال ارتقای پکیج'"></span>
            </button>
        </div>
    </form>
</x-ui.modal>

{{-- Status change confirmation --}}
<x-ui.modal show="openStatusModal" close="!statusSubmitting && (openStatusModal = false)">
    <div class="{{ $mHead }}">
        <span class="flex items-center justify-center shrink-0" :style="`color: ${pendingStatusColor}`">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['refresh'] }}"/></svg>
        </span>
        <div class="min-w-0">
            <h3 class="text-base font-black text-gray-900 dark:text-white">تایید تغییر وضعیت سفارش</h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">سفارش شماره <span class="tabular-nums" dir="ltr">{{ $faNum($order->order_number) }}</span></p>
        </div>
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
        <button type="submit" :disabled="statusSubmitting" class="{{ $mSubmit }}" :style="pendingStatusColor ? `background: ${pendingStatusColor}` : ''">
            <span x-show="statusSubmitting" x-cloak>{!! $mSpin !!}</span>
            <span>تایید و تغییر وضعیت</span>
        </button>
    </form>
</x-ui.modal>
