@php
    use Illuminate\Support\Carbon;
    use Morilog\Jalali\Jalalian;

    $invoicesTotalAmount = (int) $tenantInvoices->sum('total');
    $invoicesPaidAmount = (int) $tenantInvoices->sum(fn($i) => (int)$i->paid_amount);
    $invoicesOutstanding = (int) $tenantInvoices->sum(fn($i) => $i->remainingAmount());

    // per-row presentation, same rules as the invoices index table
    $invRow = function ($invoice) {
        $status = $invoice->status_enum;
        return [
            'remaining' => $invoice->remainingAmount(),
            'canceled' => $invoice->isCancelled(),
            'variant' => $status === \Modules\ResellerHub\App\Enums\InvoiceStatus::OVERDUE ? 'rose' : ($status?->color() ?? 'neutral'),
            'kind' => match (true) {
                $invoice->isUpgrade() => ['ارتقای پکیج', 'emerald'],
                $invoice->isManualRenewal() => ['تمدید دوره‌ای دستی', 'amber'],
                $invoice->isSystemGenerated() || $invoice->isRenewal() => ['تمدید سیستمی', 'indigo'],
                default => null,
            },
        ];
    };
@endphp

{{-- Card: Tenant Invoices (table from md, cards below; on mobile the list sits on the page) --}}
<x-ui.card title="فاکتورها و سوابق مالی سامانه" icon-tone="amber" body-class="flex-1"
           class="max-md:bg-transparent! max-md:border-0! max-md:shadow-none!"
           header-class="max-md:px-0.5! max-md:pt-0! max-md:pb-3! max-md:border-0! max-sm:flex-nowrap!">
    <x-slot:icon>
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
    </x-slot:icon>
    <x-slot:actions>
        <div class="flex items-center gap-2 ms-auto">
            <x-ui.link-button :href="route('reseller.invoices.create') . '?tenant_id=' . $tenant->id" tone="emerald" :arrow="false" :class="$lbIcon . ' max-sm:hidden'">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>صدور فاکتور جدید</span>
            </x-ui.link-button>
            <x-ui.link-button :href="route('reseller.invoices.index') . '?tenant_id=' . $tenant->id" class="max-sm:hidden">مشاهده همه</x-ui.link-button>
            <x-ui.kebab-menu class="sm:hidden" size="sm" label="عملیات فاکتورها" width="w-52">
                <x-portal.dropdown-item icon="M12 4v16m8-8H4" :href="route('reseller.invoices.create') . '?tenant_id=' . $tenant->id">صدور فاکتور جدید</x-portal.dropdown-item>
                <x-portal.dropdown-item icon="M4 6h16M4 12h16M4 18h16" :href="route('reseller.invoices.index') . '?tenant_id=' . $tenant->id">مشاهده همه</x-portal.dropdown-item>
            </x-ui.kebab-menu>
        </div>
    </x-slot:actions>

    {{-- Top KPI Summary Stats --}}
    @if($tenantInvoices->isNotEmpty())
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 md:p-6 max-md:mb-4">
            {{-- 1. Total Invoices Amount --}}
            <div
                class="p-3.5 sm:p-4 rounded-2xl bg-gray-50/60 dark:bg-gray-900/40 max-md:bg-white max-md:dark:bg-gray-800 max-md:shadow-xs border border-gray-100 dark:border-gray-700/50 flex items-center gap-3">
                <span
                    class="text-indigo-600 dark:text-indigo-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="text-xs font-bold text-gray-400 block mb-1.5">جمع کل مبالغ فاکتورها</span>
                    <x-ui.money :amount="$invoicesTotalAmount" :currency="$currencyLabel" class="text-sm font-black text-gray-900 dark:text-white" />
                </div>
            </div>

            {{-- 2. Total Paid Amount --}}
            <div
                class="p-3.5 sm:p-4 rounded-2xl bg-gray-50/60 dark:bg-gray-900/40 max-md:bg-white max-md:dark:bg-gray-800 max-md:shadow-xs border border-gray-100 dark:border-gray-700/50 flex items-center gap-3">
                <span
                    class="text-emerald-600 dark:text-emerald-400 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="text-xs font-bold text-gray-400 block mb-1.5">مجموع پرداخت‌شده</span>
                    <x-ui.money :amount="$invoicesPaidAmount" :currency="$currencyLabel" class="text-sm font-black text-emerald-600 dark:text-emerald-400" />
                </div>
            </div>

            {{-- 3. Outstanding Remaining Balance --}}
            <div
                class="p-3.5 sm:p-4 rounded-2xl bg-gray-50/60 dark:bg-gray-900/40 max-md:bg-white max-md:dark:bg-gray-800 max-md:shadow-xs border border-gray-100 dark:border-gray-700/50 flex items-center gap-3">
                <span
                    class="{{ $invoicesOutstanding > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-400' }} shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div class="min-w-0">
                    <span class="text-xs font-bold text-gray-400 block mb-1.5">مانده بدهی در انتظار پرداخت</span>
                    @if($invoicesOutstanding > 0)
                        <x-ui.money :amount="$invoicesOutstanding" :currency="$currencyLabel" class="text-sm font-black text-amber-600 dark:text-amber-400" />
                    @else
                        <span
                            class="text-sm font-black text-emerald-600 dark:text-emerald-400">تسویه کامل (بدون بدهی)</span>
                    @endif
                </div>
            </div>
        </div>
    @endif

    @if($tenantInvoices->isEmpty())
        <div class="p-4 sm:p-6 max-md:px-0">
            <x-ui.empty-state title="هنوز فاکتوری برای این سامانه صادر نشده است" :description="null">
                <x-slot:icon>
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </x-slot:icon>
            </x-ui.empty-state>
        </div>
    @else
        {{-- Desktop table (>= md) --}}
        <div class="hidden md:block overflow-x-auto scrollbar-thin border-t border-gray-100 dark:border-gray-700/40">
            <table class="w-full text-right text-sm">
                <thead>
                <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs">
                    <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start">شماره فاکتور</th>
                    <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start">مبلغ کل</th>
                    <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start">وضعیت فاکتور</th>
                    <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start">تاریخ صدور</th>
                    <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-start">تاریخ سررسید</th>
                    <th scope="col" class="py-3.5 px-4 sm:px-5 font-bold whitespace-nowrap text-end">عملیات</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                @foreach($tenantInvoices as $invoice)
                    @php($r = $invRow($invoice))
                    <tr class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors">
                        <td class="py-4 px-4 sm:px-5">
                            <a href="{{ route('reseller.invoices.show', $invoice->id) }}"
                               class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums whitespace-nowrap transition-colors">
                                {{ reseller_fa_num($invoice->invoice_number) }}
                            </a>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                @if($r['kind'])
                                    <x-ui.badge :variant="$r['kind'][1]">{{ $r['kind'][0] }}</x-ui.badge>
                                @endif
                                @if($invoice->items->count() > 0)
                                    <span class="text-[11px] text-gray-400">{{ reseller_fa_num($invoice->items->count()) }} قلم خدمات</span>
                                @endif
                            </div>
                        </td>
                        <td class="py-4 px-4 sm:px-5 whitespace-nowrap">
                            <x-ui.price :amount="$invoice->total" :currency="$currencyLabel" :free-label="null" />
                            @if($r['remaining'] <= 0 && $invoice->total > 0)
                                <div class="mt-1 text-[11px] font-bold text-emerald-600 dark:text-emerald-400">تسویه کامل</div>
                            @elseif($invoice->paid_amount > 0)
                                <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">پرداخت‌شده: <x-ui.money :amount="$invoice->paid_amount" :currency="$currencyLabel" /></div>
                                <div class="text-[11px] font-bold text-amber-600 dark:text-amber-400">مانده: <x-ui.money :amount="$r['remaining']" :currency="$currencyLabel" /></div>
                            @endif
                        </td>
                        <td class="py-4 px-4 sm:px-5">
                            <x-ui.badge :variant="$r['variant']" size="md">{{ $invoice->status_label }}</x-ui.badge>
                        </td>
                        <td class="py-4 px-4 sm:px-5 whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ reseller_fa_num($invoice->jalali_issue_date ?: '—') }}</td>
                        <td class="py-4 px-4 sm:px-5 whitespace-nowrap text-xs font-medium tabular-nums {{ $invoice->isOverdue() ? 'text-rose-600 dark:text-rose-400' : 'text-gray-500 dark:text-gray-400' }}">{{ reseller_fa_num($invoice->jalali_due_date ?: '—') }}</td>
                        <td class="py-4 px-4 sm:px-5 text-end whitespace-nowrap">
                            <div class="inline-flex items-center justify-end gap-1.5">
                                @if($r['remaining'] > 0 && !$r['canceled'])
                                    <a href="{{ route('reseller.invoices.payment', $invoice->id) }}" title="ثبت پرداخت"
                                       class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white dark:bg-emerald-950/60 dark:hover:bg-emerald-600 dark:text-emerald-300 dark:hover:text-white text-xs font-bold transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                        <span>ثبت پرداخت</span>
                                    </a>
                                @endif
                                <x-ui.action-button :href="route('reseller.invoices.show', $invoice->id)" title="مشاهده" variant="indigo">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </x-ui.action-button>
                                <x-ui.action-button :href="route('reseller.invoices.print', $invoice->id)" target="_blank" title="دانلود / چاپ فاکتور" variant="sky">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                </x-ui.action-button>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        {{-- Mobile cards (< md), plain white (no status tint) --}}
        <div class="md:hidden space-y-3.5">
            @foreach($tenantInvoices as $invoice)
                @php($r = $invRow($invoice))
                <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs">
                    <div class="p-3.5 bg-gray-50/60 dark:bg-gray-900/35 border-b border-gray-100 dark:border-gray-700/40 rounded-t-2xl flex items-start justify-between gap-3">
                        <div class="min-w-0 flex flex-wrap items-center gap-1.5">
                            <a href="{{ route('reseller.invoices.show', $invoice->id) }}"
                               class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums whitespace-nowrap transition-colors">
                                {{ reseller_fa_num($invoice->invoice_number) }}
                            </a>
                            @if($r['kind'])
                                <x-ui.badge :variant="$r['kind'][1]">{{ $r['kind'][0] }}</x-ui.badge>
                            @endif
                        </div>
                        <x-ui.badge :variant="$r['variant']" class="shrink-0">{{ $invoice->status_label }}</x-ui.badge>
                    </div>

                    <div class="p-3.5 space-y-3 text-xs">
                        <div class="flex flex-wrap items-end justify-between gap-x-3 gap-y-1.5">
                            <div>
                                <span class="block text-[11px] text-gray-400 mb-0.5">مبلغ کل</span>
                                <x-ui.price :amount="$invoice->total" :currency="$currencyLabel" :free-label="null" />
                            </div>
                            @if($r['canceled'])
                                <span class="font-bold text-rose-600 dark:text-rose-400">لغو شده</span>
                            @elseif($r['remaining'] <= 0 && $invoice->total > 0)
                                <span class="font-bold text-emerald-600 dark:text-emerald-400">تسویه کامل</span>
                            @elseif($invoice->paid_amount > 0)
                                <div class="text-end">
                                    <span class="block text-[11px] text-amber-600 dark:text-amber-400 mb-0.5">مانده (پرداختی: {{ reseller_fa_num(number_format($invoice->paid_amount)) }})</span>
                                    <x-ui.money :amount="$r['remaining']" :currency="$currencyLabel" class="font-black text-amber-700 dark:text-amber-400" />
                                </div>
                            @else
                                <span class="font-bold text-amber-600 dark:text-amber-400">در انتظار پرداخت</span>
                            @endif
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-gray-500 dark:text-gray-400">
                            <span>صدور: <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ reseller_fa_num($invoice->jalali_issue_date ?: '—') }}</span></span>
                            <span>سررسید: <span class="font-bold tabular-nums {{ $invoice->isOverdue() ? 'text-rose-600 dark:text-rose-400' : 'text-gray-700 dark:text-gray-300' }}">{{ reseller_fa_num($invoice->jalali_due_date ?: '—') }}</span></span>
                        </div>
                    </div>

                    <div class="p-3 bg-gray-50/60 dark:bg-gray-900/35 border-t border-gray-100 dark:border-gray-700/40 rounded-b-2xl flex items-center gap-2">
                        @if($r['remaining'] > 0 && !$r['canceled'])
                            <a href="{{ route('reseller.invoices.payment', $invoice->id) }}"
                               class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white dark:bg-emerald-950/60 dark:hover:bg-emerald-600 dark:text-emerald-300 dark:hover:text-white text-xs font-bold transition-colors">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                                <span>ثبت پرداخت</span>
                            </a>
                        @endif
                        <a href="{{ route('reseller.invoices.show', $invoice->id) }}"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white dark:bg-indigo-950/60 dark:hover:bg-indigo-600 dark:text-indigo-300 dark:hover:text-white text-xs font-bold transition-colors">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <span>مشاهده</span>
                        </a>
                        <a href="{{ route('reseller.invoices.print', $invoice->id) }}" target="_blank" title="چاپ فاکتور" aria-label="چاپ فاکتور"
                           class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-500 hover:text-sky-600 transition-colors shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</x-ui.card>
