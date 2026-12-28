@php
    use Modules\ResellerHub\App\Enums\InvoiceStatus;$tenantInvoicesList = $tenantInvoices ?? collect();
    $invoicesTotalSum = $invoicesTotalSum ?? (int)$tenantInvoicesList->sum('total');
    $invoicesPaidSum = $invoicesPaidSum ?? (int)$tenantInvoicesList->sum(fn($i) => (int)$i->paid_amount);
    $invoicesUnpaidSum = $invoicesUnpaidSum ?? (int)$tenantInvoicesList->sum(fn($i) => $i->remainingAmount());
    $currLabel = $currencyLabel ?? 'تومان';
    $icon = [
        'invoice' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
        'money' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
        'trash' => 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16',
        'open' => 'M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14',
    ];
@endphp

{{-- accordion without the card frame; open by default (asked for this one only) --}}
<x-ui.accordion-card :title="__('resellerhub::messages.subscription.views.total_invoices_section_title')" :wrap-title="true"
                     :open="true"
                     class="bg-transparent! border-0! shadow-none! [&>.grid]:grid-cols-[minmax(0,1fr)]" header-class="px-0! hover:bg-transparent!" body-class="pt-4">
    <x-slot:icon>
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/>
        </svg>
    </x-slot:icon>

        <div x-data="{ invoiceFilter: 'all' }" class="space-y-4">

        {{-- KPI Summary Stats Cards --}}
        @if($tenantInvoicesList->isNotEmpty())
            <div class="grid grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4 max-sm:[&_p]:text-base! max-sm:[&_p]:wrap-anywhere">
                <x-ui.kpi-card :label="__('resellerhub::messages.subscription.views.sum_total_invoices')" :value="reseller_fa_num(number_format($invoicesTotalSum))" :unit="$currLabel">
                    <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['money'] }}"/></svg></x-slot:icon>
                </x-ui.kpi-card>
                <x-ui.kpi-card variant="emerald" :label="__('resellerhub::messages.subscription.views.sum_paid_invoices')" :value="reseller_fa_num(number_format($invoicesPaidSum))" :unit="$currLabel">
                    <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
                </x-ui.kpi-card>
                {{-- phones: full width with the desktop layout (text at the start, icon at the end) --}}
                <x-ui.kpi-card class="col-span-2 xl:col-span-1 max-sm:flex-row! max-sm:justify-between! max-sm:text-start! max-sm:[&>div:first-child]:block! max-sm:[&>div:first-child]:w-auto! max-sm:[&>div:first-child]:flex-1! max-sm:[&>div:first-child>div]:justify-start! max-sm:[&>div:first-child>div]:mt-1.5! max-sm:[&>div:first-child>span]:mt-0!"
                               :variant="$invoicesUnpaidSum > 0 ? 'amber' : 'emerald'" :label="__('resellerhub::messages.subscription.views.sum_unpaid_invoices')"
                               :value="$invoicesUnpaidSum > 0 ? reseller_fa_num(number_format($invoicesUnpaidSum)) : __('resellerhub::messages.invoices.already_settled')"
                               :unit="$invoicesUnpaidSum > 0 ? $currLabel : null">
                    <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></x-slot:icon>
                </x-ui.kpi-card>
            </div>
        @endif

        {{-- چیپ‌های فیلتر وضعیت فاکتورها مستقیماً از InvoiceStatus Enum و Model --}}
        @php
            $statusCases = InvoiceStatus::cases();
            $statusCounts = [];
            foreach ($statusCases as $sc) {
                $statusCounts[$sc->value] = $tenantInvoicesList->filter(function($i) use ($sc) {
                    $val = $i->status_enum?->value ?? (string)$i->status;
                    return $val === $sc->value;
                })->count();
            }
            $countAll = $tenantInvoicesList->count();
        @endphp


        @if($countAll > 0)
            @php
                $filterOptions = ['all' => ['label' => __('resellerhub::messages.invoices.all_statuses'), 'count' => $countAll, 'color' => 'indigo']];
                foreach ($statusCases as $sc) {
                    if ($statusCounts[$sc->value] > 0 || in_array($sc, [InvoiceStatus::UNPAID, InvoiceStatus::PAID])) {
                        $filterOptions[$sc->value] = ['label' => $sc->label(), 'count' => $statusCounts[$sc->value], 'color' => $sc->color()];
                    }
                }
                $dotClass = ['emerald' => 'bg-emerald-500', 'amber' => 'bg-amber-500', 'rose' => 'bg-rose-500', 'indigo' => 'bg-indigo-500'];
                $chipOnClass = [
                    'emerald' => 'bg-emerald-100! border-emerald-300! dark:bg-emerald-900/60! dark:border-emerald-700!',
                    'amber' => 'bg-amber-100! border-amber-300! dark:bg-amber-900/60! dark:border-amber-700!',
                    'rose' => 'bg-rose-100! border-rose-300! dark:bg-rose-900/60! dark:border-rose-700!',
                    'indigo' => 'bg-indigo-100! border-indigo-300! dark:bg-indigo-900/60! dark:border-indigo-700!',
                ];
            @endphp
            {{-- phones: dropdown --}}
            <x-ui.dropdown class="sm:hidden [&>button]:w-full" placement="bottom-start" width="w-full" trigger-label="فیلتر وضعیت"
                           trigger-class="flex w-full h-11 items-center justify-between gap-2 px-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 text-xs font-bold text-gray-900 dark:text-gray-100 cursor-pointer">
                <x-slot:trigger>
                    @foreach($filterOptions as $value => $opt)
                        <span x-show="invoiceFilter === '{{ $value }}'" @if($value !== 'all') x-cloak @endif class="min-w-0">
                            <span class="flex items-center gap-2">
                                <span class="size-2 shrink-0 rounded-full {{ $dotClass[$opt['color']] }}"></span>
                                <span class="min-w-0 truncate">{{ $opt['label'] }} <span class="opacity-70">({{ reseller_fa_num($opt['count']) }})</span></span>
                            </span>
                        </span>
                    @endforeach
                    <svg class="w-4 h-4 shrink-0 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </x-slot:trigger>
                @foreach($filterOptions as $value => $opt)
                    <x-portal.dropdown-item x-on:click="invoiceFilter = '{{ $value }}'" selected="invoiceFilter === '{{ $value }}'">
                        <span class="flex items-center gap-2">
                            <span class="size-2 shrink-0 rounded-full {{ $dotClass[$opt['color']] }}"></span>
                            <span>{{ $opt['label'] }} <span class="opacity-70">({{ reseller_fa_num($opt['count']) }})</span></span>
                        </span>
                    </x-portal.dropdown-item>
                @endforeach
            </x-ui.dropdown>

            <div role="group" aria-label="فیلتر وضعیت" class="max-sm:hidden w-fit max-w-full ms-auto flex items-center gap-2 overflow-x-auto scrollbar-thin pb-1">
                <span class="text-xs font-bold text-gray-500 dark:text-gray-400 whitespace-nowrap">فیلتر وضعیت:</span>
                @foreach($filterOptions as $value => $opt)
                    @php
                        $on = "invoiceFilter === '{$value}'";
                        // the chosen status shows an x instead of its dot, and a click on it clears the filter
                        $chipOn = "{$on} && '{$chipOnClass[$opt['color']]}" . ($value === 'all' ? '' : ' [&>span:first-child]:hidden') . "'";
                    @endphp
                    <button type="button" @click="invoiceFilter = {{ $on }} ? 'all' : '{{ $value }}'" :aria-pressed="({{ $on }}).toString()"
                            class="shrink-0 cursor-pointer rounded-xl focus-visible:outline-2 focus-visible:outline-indigo-500">
                        <x-ui.badge size="md" :variant="$opt['color']" dot x-bind:class="{{ $chipOn }}">
                            <span class="flex items-center gap-1.5">
                                @if($value !== 'all')
                                    <svg x-show="{{ $on }}" x-cloak class="size-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                @endif
                                <span>{{ $opt['label'] }} <span class="opacity-70">({{ reseller_fa_num($opt['count']) }})</span></span>
                            </span>
                        </x-ui.badge>
                    </button>
                @endforeach
            </div>
        @endif

        @php
            // per-row data shared by the table and the cards
            $rows = [];
            foreach ($tenantInvoicesList as $inv) {
                $remaining = $inv->remainingAmount();
                $code = $inv->status_enum?->value ?? (string)$inv->status;
                $pkgName = $inv->package?->name ?? ($inv->meta['to_package_name'] ?? ($inv->meta['package_name'] ?? null));
                $amountLabel = reseller_fa_num(number_format($remaining)) . ' ' . $currLabel;
                $rows[] = [
                    'inv' => $inv,
                    'show' => "invoiceFilter === 'all' || invoiceFilter === '{$code}'",
                    'variant' => $inv->status_enum?->color() ?? 'gray',
                    'type' => $inv->isUpgrade() ? ['emerald', 'ارتقای پکیج'] : ($inv->isRenewal() || $inv->isManualRenewal() ? ['indigo', 'تمدید دوره'] : null),
                    'pkg' => $pkgName,
                    'months' => $inv->months ?? ($inv->meta['duration_months'] ?? null),
                    'notes' => $inv->notes ?? $inv->terms ?? null,
                    'issue' => $inv->jalali_issue_date ?: '—',
                    'due' => $inv->jalali_due_date ?: '—',
                    'overdue' => $inv->isOverdue(),
                    'paid' => $inv->jalali_paid_at,
                    'payUrl' => (!$inv->isPaid() && !$inv->isCancelled() && $remaining > 0)
                        ? route('portal.invoices.pay', ['invoice' => $inv->id, 'gateway' => $defaultGateway ?? 'zarinpal'])
                        : null,
                    'cancel' => 'confirmCancelInvoice(' . implode(', ', array_map(fn ($v) => \Illuminate\Support\Js::from($v), [$inv->id, (string) $inv->invoice_number, $pkgName ?: 'اشتراک سامانه', $amountLabel])) . ')',
                ];
            }
        @endphp

        @if(empty($rows))
            <x-ui.empty-state title="هنوز فاکتوری برای این سامانه ثبت نشده است"
                              description="با انجام ارتقای پکیج یا تمدید دوره، فاکتورهای مربوطه در این بخش نمایش داده می‌شوند.">
                <x-slot:icon><svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['invoice'] }}"/></svg></x-slot:icon>
            </x-ui.empty-state>
        @else
            <div class="xl:bg-white xl:dark:bg-gray-800 xl:rounded-2xl xl:border xl:border-gray-100 xl:dark:border-gray-700/50 xl:shadow-xs xl:overflow-hidden">
                {{-- Desktop table (>= xl) --}}
                <div class="hidden xl:block overflow-x-auto scrollbar-thin">
                    <table class="w-full text-right text-sm">
                        <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs [&>th]:py-3.5 [&>th]:px-3 2xl:[&>th]:px-5 [&>th]:font-bold [&>th]:whitespace-nowrap">
                            <th scope="col" class="text-start">{{ __('resellerhub::messages.invoices.invoice_number') }}</th>
                            <th scope="col" class="text-start">پکیج</th>
                            <th scope="col" class="text-start">تاریخ</th>
                            <th scope="col" class="text-start">مبلغ قابل پرداخت</th>
                            <th scope="col" class="text-start">وضعیت</th>
                            <th scope="col" class="text-end">عملیات</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                        @foreach($rows as $r)
                            <tr x-show="{{ $r['show'] }}" x-cloak class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors [&>td]:py-4 [&>td]:px-3 2xl:[&>td]:px-5">
                                <td class="whitespace-nowrap">
                                    <div class="text-xs font-black text-gray-900 dark:text-white tabular-nums" dir="ltr">#{{ $r['inv']->invoice_number }}</div>
                                    @if($r['type'])
                                        <x-ui.badge :variant="$r['type'][0]" class="mt-1.5 text-[10px]!">{{ $r['type'][1] }}</x-ui.badge>
                                    @endif
                                </td>
                                <td class="w-1/4 max-w-0">
                                    <div class="min-w-32">
                                        <x-ui.clamp text-class="font-bold text-sm text-gray-900 dark:text-white">{{ $r['pkg'] ?: '—' }}</x-ui.clamp>
                                        @if($r['months'])
                                            <div class="mt-1 text-[11px] text-gray-500 dark:text-gray-400">دوره {{ reseller_fa_num($r['months']) }} ماهه</div>
                                        @endif
                                        @if($r['notes'])
                                            <x-ui.clamp class="mt-1" text-class="text-xs leading-5 text-gray-500 dark:text-gray-400">{{ $r['notes'] }}</x-ui.clamp>
                                        @endif
                                    </div>
                                </td>
                                <td class="whitespace-nowrap text-[11px] text-gray-500 dark:text-gray-400">
                                    <div class="flex items-center justify-between gap-2">{{ __('resellerhub::messages.invoices.issue_date') }} <span class="text-xs font-medium text-gray-700 dark:text-gray-300 tabular-nums">{{ $r['issue'] }}</span></div>
                                    <div class="mt-1.5 flex items-center justify-between gap-2">{{ __('resellerhub::messages.invoices.due_date') }} <span class="text-xs font-medium tabular-nums {{ $r['overdue'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-700 dark:text-gray-300' }}">{{ $r['due'] }}</span></div>
                                    @if($r['paid'])
                                        <div class="mt-1.5 flex items-center justify-between gap-2">پرداخت <span class="text-xs font-medium text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $r['paid'] }}</span></div>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap"><x-ui.money class="font-bold text-sm text-gray-900 dark:text-white" :amount="$r['inv']->total" :currency="$currLabel"/></td>
                                <td class="whitespace-nowrap"><x-ui.badge :variant="$r['variant']" dot>{{ $r['inv']->status_label }}</x-ui.badge></td>
                                <td>
                                    <div class="flex items-center justify-end gap-2">
                                        @if($r['payUrl'])
                                            <x-ui.link-button variant="solid" :arrow="false" :href="$r['payUrl']" title="پرداخت آنلاین فاکتور" data-prevent-double-click>پرداخت آنلاین شاپرک</x-ui.link-button>
                                            <x-ui.action-button variant="rose" :title="__('resellerhub::messages.invoices.cancel_invoice_button')" x-on:click="{{ $r['cancel'] }}">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['trash'] }}"/></svg>
                                            </x-ui.action-button>
                                        @endif
                                        <x-ui.action-button variant="indigo" :href="route('reseller.invoices.print', $r['inv']->id)" target="_blank" title="صفحه پرداخت / چاپ فاکتور">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['open'] }}"/></svg>
                                        </x-ui.action-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Cards (< xl), 2 per row from md --}}
                <div class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3.5 [&>*]:min-w-0">
                    @foreach($rows as $r)
                        <x-ui.card x-show="{{ $r['show'] }}" x-cloak body-class="p-3.5 flex-1 space-y-2.5 text-xs" header-class="px-3.5! py-3! flex-wrap! gap-2! rounded-t-2xl bg-white dark:bg-gray-900" footer-class="p-3!">
                            <x-slot:header>
                                <div class="min-w-0 text-sm font-black text-gray-900 dark:text-white tabular-nums break-all" dir="ltr">#{{ $r['inv']->invoice_number }}</div>
                                <div class="flex flex-wrap items-center gap-1.5 ms-auto">
                                    @if($r['type'])
                                        <x-ui.badge :variant="$r['type'][0]" class="text-[10px]!">{{ $r['type'][1] }}</x-ui.badge>
                                    @endif
                                    <x-ui.badge :variant="$r['variant']" dot>{{ $r['inv']->status_label }}</x-ui.badge>
                                </div>
                            </x-slot:header>

                            <div class="space-y-2.5 [&>div]:flex [&>div]:flex-wrap [&>div]:items-baseline [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1 [&>div>span:first-child]:text-gray-500 dark:[&>div>span:first-child]:text-gray-400">
                                <div>
                                    <span>پکیج</span>
                                    <span class="min-w-0 font-bold leading-5 text-gray-900 dark:text-white wrap-anywhere">{{ $r['pkg'] ?: '—' }}</span>
                                </div>
                                @if($r['months'])
                                    <div>
                                        <span>دوره</span>
                                        <span class="font-bold text-gray-700 dark:text-gray-300">{{ reseller_fa_num($r['months']) }} ماهه</span>
                                    </div>
                                @endif
                                <div>
                                    <span>{{ __('resellerhub::messages.invoices.issue_date') }}</span>
                                    <span class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $r['issue'] }}</span>
                                </div>
                                <div>
                                    <span>{{ __('resellerhub::messages.invoices.due_date') }}</span>
                                    <span class="font-bold tabular-nums {{ $r['overdue'] ? 'text-rose-600 dark:text-rose-400' : 'text-gray-700 dark:text-gray-300' }}">{{ $r['due'] }}</span>
                                </div>
                                @if($r['paid'])
                                    <div>
                                        <span>پرداخت</span>
                                        <span class="font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">{{ $r['paid'] }}</span>
                                    </div>
                                @endif
                                <div class="pt-2.5 border-t border-gray-100 dark:border-gray-700/40">
                                    <span>مبلغ قابل پرداخت</span>
                                    <x-ui.money class="font-black text-sm text-gray-900 dark:text-white" :amount="$r['inv']->total" :currency="$currLabel"/>
                                </div>
                            </div>

                            @if($r['notes'])
                                <x-ui.clamp text-class="leading-5 text-gray-500 dark:text-gray-400">{{ $r['notes'] }}</x-ui.clamp>
                            @endif

                            <x-slot:footer>
                                <div class="w-full flex flex-wrap items-center justify-end gap-2">
                                    @if($r['payUrl'])
                                        <x-ui.link-button variant="solid" :arrow="false" :href="$r['payUrl']" title="پرداخت آنلاین فاکتور" class="flex-1 justify-center py-2!" data-prevent-double-click>پرداخت آنلاین شاپرک</x-ui.link-button>
                                        <x-ui.link-button tone="rose" :arrow="false" class="py-2!" x-on:click="{{ $r['cancel'] }}">{{ __('resellerhub::messages.invoices.cancel_invoice_button') }}</x-ui.link-button>
                                    @endif
                                    <x-ui.action-button variant="indigo" :href="route('reseller.invoices.print', $r['inv']->id)" target="_blank" title="صفحه پرداخت / چاپ فاکتور">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['open'] }}"/></svg>
                                    </x-ui.action-button>
                                </div>
                            </x-slot:footer>
                        </x-ui.card>
                    @endforeach
                </div>

                {{-- shortcut: filter and counts only see this page's invoices; needs a server-side status filter --}}
                <p x-show="invoiceFilter !== 'all' && {{ \Illuminate\Support\Js::from(array_keys(array_filter($statusCounts))) }}.indexOf(invoiceFilter) === -1"
                   x-cloak class="py-8 px-4 text-center text-xs font-bold leading-6 text-gray-500 dark:text-gray-400">
                    فاکتوری با این وضعیت در این صفحه نیست.
                </p>

                @if(method_exists($tenantInvoicesList, 'hasPages') && $tenantInvoicesList->hasPages())
                    {{-- one per-page option: the controller reads invoices_per_page, not the pager's per_page --}}
                    <div class="max-xl:mt-3.5">
                        <x-ui.pagination :paginator="$tenantInvoicesList->appends('active_tab', 'billing_history')" :per-page-options="[$tenantInvoicesList->perPage()]" item-label="فاکتور ثبت‌شده"/>
                    </div>
                @endif
            </div>
        @endif
        </div>
</x-ui.accordion-card>

@include('resellerhub::partials.prevent-double-submit')
@once('cancel-invoice-modal')
    @include('resellerhub::partials.cancel-invoice-modal')
@endonce
