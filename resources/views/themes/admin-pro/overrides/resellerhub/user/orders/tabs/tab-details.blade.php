@php
    $invKind = fn ($inv) => match (true) {
        $inv->isUpgrade() => ['ارتقای پکیج', 'amber'],
        $inv->isItemAddition() => ['افزودن ماژول / قابلیت', 'emerald'],
        $inv->isManualRenewal() => ['تمدید دستی', 'sky'],
        $inv->isSystemGenerated() => ['سیستمی', 'indigo'],
        default => null,
    };
    $field = 'w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-4 py-2.5 text-xs font-medium text-gray-900 dark:text-white placeholder:text-[11px] placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all';
    $locked = 'bg-gray-100! dark:bg-gray-800/80! cursor-not-allowed text-gray-500!';
    $statTile = 'rounded-xl bg-gray-50 dark:bg-gray-900/40 p-3 sm:p-3.5 min-w-0';
    $statLabel = 'text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1.5';
    $cycleText = $order->billing_cycle_label ?: reseller_duration_label($order->billing_cycle);
    $orderNote = $order->notes ?: $invoice?->notes;
@endphp
<div role="tabpanel" id="tabpanel-details" x-show="activeTab === 'details'" class="space-y-6 sm:space-y-8">

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 {{ $order->billing_cycle ? 'xl:grid-cols-4' : 'xl:grid-cols-3' }} gap-2 sm:gap-4 [&>*]:min-w-0">
        <x-ui.card body-class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 min-w-0 text-xs font-bold text-gray-600 dark:text-gray-300">
                <span class="text-sky-600 dark:text-sky-400 shrink-0"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg></span>
                <span class="leading-snug">کاربر زیرمجموعه</span>
                @if($subAccount)
                    <x-ui.action-button :href="route('reseller.sub-accounts.show', $subAccount->id)" title="مشاهده جزئیات کاربر" variant="indigo" class="ms-auto -my-1">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7m0 0v8m0-8h8"/></svg>
                    </x-ui.action-button>
                @endif
            </div>
            <div class="font-black text-gray-900 dark:text-white text-sm sm:text-base break-words">{{ $clientName }}</div>
        </x-ui.card>

        <x-ui.card body-class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-3" class="relative z-20">
            <div class="flex flex-wrap items-center gap-2 min-w-0 text-xs font-bold text-gray-600 dark:text-gray-300">
                <span class="text-violet-600 dark:text-violet-400 shrink-0"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['info'] }}"/></svg></span>
                <span class="leading-snug">وضعیت سفارش</span>
            </div>
            <x-ui.dropdown placement="bottom-end" width="w-full min-w-44" trigger-label="تغییر وضعیت سفارش" class="[&_[role=menu]]:scrollbar-thin"
                           trigger-class="w-full flex items-center justify-between gap-2 px-3 sm:px-3.5 py-2 sm:py-2.5 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 text-xs font-bold text-gray-900 dark:text-white cursor-pointer">
                <x-slot:trigger>
                    <span class="truncate">{{ $statusLabel }}</span>
                    <svg class="w-4 h-4 shrink-0 text-gray-500 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['down'] }}"/></svg>
                </x-slot:trigger>
                @foreach($allStatuses as $st)
                    @php
                        $isCurrent = ($order->status === $st->id) || ($st->id === 'active' && $order->status === 'completed') || ($st->id === 'inactive' && $order->status === 'suspended');
                    @endphp
                    <x-portal.dropdown-item :selected="$isCurrent ? 'true' : 'false'"
                                            x-on:click="promptStatusChange('{{ $st->id }}', '{{ $st->name }}', '{{ $st->color }}', {{ $isCurrent ? 'true' : 'false' }})">
                        <span class="inline-block w-2 h-2 rounded-full me-1.5 align-middle" style="background: {{ $st->color }}"></span>{{ $st->name }}
                    </x-portal.dropdown-item>
                @endforeach
            </x-ui.dropdown>
        </x-ui.card>

        <x-ui.card body-class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 min-w-0 text-xs font-bold text-gray-600 dark:text-gray-300">
                <span class="text-indigo-600 dark:text-indigo-400 shrink-0"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['wallet'] }}"/></svg></span>
                <span class="leading-snug">مبلغ نهایی سفارش</span>
                <x-ui.info-tip title="مبلغ نهایی سفارش" text="ثابت و غیرقابل تغییر" class="shrink-0"/>
            </div>
            <x-ui.money class="whitespace-normal! break-words font-black text-gray-900 dark:text-white text-base sm:text-xl" :amount="$finalServicePrice" :currency="$currencyLabel" />
        </x-ui.card>

        @if($order->billing_cycle)
        <x-ui.card body-class="p-4 sm:p-5 flex-1 flex flex-col justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2 min-w-0 text-xs font-bold text-gray-600 dark:text-gray-300">
                <span class="text-amber-600 dark:text-amber-400 shrink-0"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['coin'] }}"/></svg></span>
                <span class="leading-snug">مبلغ تمدید</span>
                <div class="ms-auto flex flex-wrap items-center justify-end gap-1.5">
                    <x-ui.badge variant="indigo" class="text-[10px]!">{{ $cycleText }}</x-ui.badge>
                    <x-ui.badge :variant="$isRenewalManual ? 'amber' : 'neutral'" class="text-[10px]!">{{ $isRenewalManual ? 'دستی' : 'خودکار' }}</x-ui.badge>
                </div>
            </div>
            <x-ui.money class="whitespace-normal! break-words font-black text-gray-900 dark:text-white text-base sm:text-xl" :amount="$calculatedRenewalPrice" :currency="$currencyLabel" />
        </x-ui.card>
        @endif
    </div>

    {{-- Related invoices: table from xl; below that cards directly on the page --}}
    <x-ui.card title="فاکتورهای مرتبط" body-class="flex-1"
               header-class="max-xl:px-0! max-xl:pt-0! max-xl:pb-4! max-xl:border-b-0! max-xl:[&_h2]:text-base! max-xl:[&_h2+*]:shrink-0 max-xl:[&_svg]:size-5!"
               class="max-xl:bg-transparent! max-xl:border-0! max-xl:shadow-none! max-xl:rounded-none!">
        <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['doc'] }}"/></svg></x-slot:icon>
        @if($relatedInvoices->isNotEmpty())
            <x-slot:actions><x-ui.badge variant="purple" class="ms-auto">{{ $faNum($relatedInvoices->count()) }} فاکتور</x-ui.badge></x-slot:actions>

            <x-ui.show-more :count="$relatedInvoices->count()" button-class="mt-2 xl:my-2">
                <div class="hidden xl:block overflow-x-auto scrollbar-thin">
                    <table class="w-full text-sm text-right">
                        <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs [&>th]:py-3.5 [&>th]:px-3 min-[1400px]:[&>th]:px-4 2xl:[&>th]:px-5 [&>th]:font-bold [&>th]:whitespace-nowrap">
                            <th scope="col" class="text-start">شماره فاکتور</th>
                            <th scope="col" class="text-start">وضعیت</th>
                            <th scope="col" class="text-start">تاریخ صدور</th>
                            <th scope="col" class="text-start">سررسید</th>
                            <th scope="col" class="text-start">مبلغ کل</th>
                            <th scope="col" class="text-start">پرداخت‌شده</th>
                            <th scope="col" class="text-start">مانده</th>
                            <th scope="col" class="text-end">جزئیات</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                        @foreach($relatedInvoices as $inv)
                            @php $invRemaining = $inv->remainingAmount(); $kind = $invKind($inv); @endphp
                            <tr @if($loop->index >= 6) x-show="more" x-cloak @endif class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors [&>td]:py-4 [&>td]:px-3 min-[1400px]:[&>td]:px-4 2xl:[&>td]:px-5">
                                <td>
                                    <a href="{{ route('reseller.invoices.show', $inv->id) }}" class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums whitespace-nowrap transition-colors">{{ $faNum($inv->invoice_number) }}</a>
                                    @if($kind)
                                        <div class="mt-1.5"><x-ui.badge :variant="$kind[1]" class="text-[10px]!">{{ $kind[0] }}</x-ui.badge></div>
                                    @endif
                                </td>
                                <td><x-ui.badge :variant="$inv->status_enum?->color() ?? 'gray'">{{ $inv->status_label }}</x-ui.badge></td>
                                <td class="whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ $inv->issue_date ? reseller_format_jalali($inv->issue_date) : '—' }}</td>
                                <td class="whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ $inv->due_date ? reseller_format_jalali($inv->due_date) : '—' }}</td>
                                <td><x-ui.money class="font-bold text-gray-900 dark:text-white" :amount="$inv->total" :currency="$currencyLabel" /></td>
                                <td><x-ui.money class="font-bold text-emerald-600 dark:text-emerald-400" :amount="$inv->paid_amount" :currency="$currencyLabel" /></td>
                                <td>
                                    @if($invRemaining > 0)
                                        <x-ui.money class="font-bold text-rose-600 dark:text-rose-400" :amount="$invRemaining" :currency="$currencyLabel" />
                                    @else
                                        <span class="text-gray-400">—</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <x-ui.action-button :href="route('reseller.invoices.show', $inv->id)" title="مشاهده فاکتور" variant="indigo">
                                        <svg class="" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['eye'] }}"/></svg>
                                    </x-ui.action-button>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3.5 [&>*]:min-w-0">
                    @foreach($relatedInvoices as $inv)
                        @php $invRemaining = $inv->remainingAmount(); $kind = $invKind($inv); @endphp
                        <div @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif>
                            <x-ui.card class="h-full" body-class="p-3.5 flex-1 text-xs" header-class="px-3.5! py-3! flex-nowrap! items-start!" footer-class="p-3!">
                                <x-slot:header>
                                    <div class="min-w-0 flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('reseller.invoices.show', $inv->id) }}" class="font-bold text-sm text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums break-all transition-colors">{{ $faNum($inv->invoice_number) }}</a>
                                        @if($kind)
                                            <x-ui.badge :variant="$kind[1]" class="text-[10px]!">{{ $kind[0] }}</x-ui.badge>
                                        @endif
                                    </div>
                                    <x-ui.badge :variant="$inv->status_enum?->color() ?? 'gray'" class="shrink-0">{{ $inv->status_label }}</x-ui.badge>
                                </x-slot:header>
                                <dl class="space-y-2.5 [&>div]:flex [&>div]:flex-wrap [&>div]:items-baseline [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400">
                                    <div><dt>مبلغ کل</dt><dd><x-ui.money class="font-black text-sm text-gray-900 dark:text-white" :amount="$inv->total" :currency="$currencyLabel" /></dd></div>
                                    <div><dt>پرداخت‌شده</dt><dd><x-ui.money class="font-bold text-emerald-600 dark:text-emerald-400" :amount="$inv->paid_amount" :currency="$currencyLabel" /></dd></div>
                                    @if($invRemaining > 0)
                                        <div><dt>مانده</dt><dd><x-ui.money class="font-bold text-rose-600 dark:text-rose-400" :amount="$invRemaining" :currency="$currencyLabel" /></dd></div>
                                    @endif
                                    <div><dt>تاریخ صدور</dt><dd class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $inv->issue_date ? reseller_format_jalali($inv->issue_date) : '—' }}</dd></div>
                                    <div><dt>سررسید</dt><dd class="font-bold text-gray-700 dark:text-gray-300 tabular-nums">{{ $inv->due_date ? reseller_format_jalali($inv->due_date) : '—' }}</dd></div>
                                </dl>
                                <x-slot:footer>
                                    <x-ui.link-button :arrow="false" :class="$lbIcon . ' w-full justify-center py-2!'" :href="route('reseller.invoices.show', $inv->id)"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['eye'] }}"/></svg>مشاهده فاکتور</x-ui.link-button>
                                </x-slot:footer>
                            </x-ui.card>
                        </div>
                    @endforeach
                </div>
            </x-ui.show-more>

            @if($relatedInvoices->count() > 1)
                <dl class="max-xl:mt-3.5 max-xl:bg-white dark:max-xl:bg-gray-800 max-xl:rounded-2xl max-xl:border xl:border-t border-gray-100 dark:border-gray-700/50 xl:bg-gray-50/60 dark:xl:bg-gray-900/35 xl:rounded-b-2xl p-4 xl:px-6 grid grid-cols-1 xl:grid-cols-3 gap-3 xl:gap-6 [&>div]:flex [&>div]:flex-wrap [&>div]:items-baseline [&>div]:justify-between xl:[&>div]:justify-center [&>div]:gap-x-2.5 [&_dt]:text-xs [&_dt]:font-bold [&_dt]:text-gray-700 dark:[&_dt]:text-gray-300">
                    <div><dt>جمع کل فاکتورها</dt><dd><x-ui.money class="text-sm xl:text-lg font-black text-gray-900 dark:text-white" :amount="$totalInvoicesAmount" :currency="$currencyLabel" /></dd></div>
                    <div><dt>مجموع پرداختی</dt><dd><x-ui.money class="text-sm xl:text-lg font-black text-emerald-600 dark:text-emerald-400" :amount="$totalInvoicesPaid" :currency="$currencyLabel" /></dd></div>
                    <div><dt>مجموع مانده بدهی</dt><dd><x-ui.money class="text-sm xl:text-lg font-black text-rose-600 dark:text-rose-400" :amount="$totalInvoicesRemaining" :currency="$currencyLabel" /></dd></div>
                </dl>
            @endif
        @else
            <div class="xl:p-6">
                <x-ui.empty-state title="فاکتوری برای این سفارش موجود نیست" description="هیچ فاکتور مرتبطی به این سفارش متصل نشده است."/>
            </div>
        @endif
    </x-ui.card>

    <div class="grid grid-cols-1 {{ $order->billing_cycle || $orderNote ? 'xl:grid-cols-2' : '' }} gap-6 sm:gap-8 items-start [&>*]:min-w-0">
        {{-- Active package --}}
        <x-ui.card title="اطلاعات پکیج فعال" body-class="p-4 sm:p-6 space-y-5 sm:space-y-6">
            <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['box'] }}"/></svg></x-slot:icon>
            @if($canUpgrade)
                <x-slot:actions>
                    <x-ui.link-button tone="amber" :arrow="false" :class="$lbIcon" x-on:click="setTab('package_upgrade')"><svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['up'] }}"/></svg>ارتقای پکیج</x-ui.link-button>
                </x-slot:actions>
            @endif

            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                <div class="{{ $statTile }}">
                    <dt class="{{ $statLabel }}">پکیج فعال</dt>
                    <dd class="font-black text-gray-900 dark:text-white text-sm sm:text-base break-words">{{ $package?->name ?? 'پکیج سفارشی' }}</dd>
                </div>
                <div class="{{ $statTile }}">
                    <dt class="flex items-center gap-1.5 {{ $statLabel }}">
                        <span>مبلغ پایه پکیج</span>
                        <x-ui.info-tip title="مبلغ پایه پکیج" :text="'این مبلغ برای ' . $cyclePhrase . ' محاسبه گردیده است.'"/>
                    </dt>
                    <dd><x-ui.money class="font-black text-gray-900 dark:text-white text-sm sm:text-base" :amount="$order->total_amount" :currency="$currencyLabel" /></dd>
                </div>
            </dl>

            {{-- Modules snapshot --}}
            @php
                $modulesList = $order->modules_snapshot ?? [];
                $titlesMap = $moduleTitles ?? [];
                if (empty($modulesList)) {
                    $pkg = $order->tenant?->package ?: ($order->invoice?->package ?: null);
                    $fallbackMods = $order->tenant?->modules ?: ($pkg?->modules ?? []);
                    if (!empty($fallbackMods) && is_array($fallbackMods)) {
                        $modulesList = collect($fallbackMods)->map(function($mSlug) use ($titlesMap) {
                            $t = $titlesMap[$mSlug] ?? ($titlesMap[strtolower($mSlug)] ?? $mSlug);
                            return ['type' => 'module', 'slug' => $mSlug, 'title' => $t, 'duration_months' => 12];
                        })->all();
                    }
                }
            @endphp
            @if(!empty($modulesList))
                <div class="pt-5 border-t border-gray-100 dark:border-gray-700/50">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <h3 class="text-xs sm:text-sm font-black text-gray-700 dark:text-gray-300 flex items-center gap-2 min-w-0">
                            <span class="text-indigo-500 shrink-0"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['list'] }}"/></svg></span>ماژول‌ها و دسترسی‌های فعال
                        </h3>
                        <x-ui.badge variant="indigo" class="shrink-0 ms-auto">{{ $faNum(count($modulesList)) }} ماژول و قابلیت</x-ui.badge>
                    </div>
                    <x-ui.show-more :count="count($modulesList)" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        @foreach($modulesList as $item)
                            @php
                                $slug = is_array($item) ? ($item['slug'] ?? $item['key'] ?? '') : (string)$item;
                                $rawTitle = is_array($item) ? ($item['title'] ?? '') : '';
                                $itemTitle = ($rawTitle && $rawTitle !== $slug)
                                    ? $rawTitle
                                    : ($titlesMap[$slug] ?? ($titlesMap[strtolower($slug)] ?? ($rawTitle ?: $slug)));
                                $itemTypeLabel = is_array($item) && ($item['type'] ?? '') === 'feature' ? 'قابلیت اختصاصی' : 'ماژول فعال در اشتراک';
                            @endphp
                            <div class="min-w-0" @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif>
                                <div class="h-full rounded-xl bg-gray-50 dark:bg-gray-900/40 p-3 flex items-center gap-2.5 min-w-0">
                                    <span class="text-emerald-600 dark:text-emerald-400 shrink-0"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg></span>
                                    <div class="min-w-0">
                                        <span class="text-xs font-black text-gray-900 dark:text-white block break-words mb-1">{{ $itemTitle }}</span>
                                        <span class="text-[11px] text-gray-500 dark:text-gray-400 block truncate" title="{{ $slug }}">{{ $itemTypeLabel }}@if($slug) ({{ $slug }})@endif</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </x-ui.show-more>
                </div>
            @endif

            {{-- Connected tenant --}}
            <div class="pt-5 border-t border-gray-100 dark:border-gray-700/50">
                <h3 class="text-xs sm:text-sm font-black text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-2">
                    <span class="text-indigo-500 shrink-0"><svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['globe'] }}"/></svg></span>مشخصات سامانه اختصاصی متصل
                </h3>
                @if($tenant)
                    @php $tenantUrl = $tenant->custom_domain ?: (request()->getHttpHost() . '/' . $tenant->subdomain); @endphp
                    <dl class="rounded-xl bg-gray-50 dark:bg-gray-900/40 p-4 space-y-3 text-xs [&>div]:flex [&>div]:flex-wrap [&>div]:items-center [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1.5 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400">
                        <div>
                            <dt>نام سامانه</dt>
                            <dd class="font-black text-sm break-words min-w-0">
                                <a href="{{ route('reseller.tenants.show', $tenant->id) }}" class="text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">{{ $tenant->name }}</a>
                            </dd>
                        </div>
                        <div>
                            <dt>دامنه / زیردامنه</dt>
                            <dd class="font-bold text-indigo-600 dark:text-indigo-400 select-all break-all min-w-0" dir="ltr">{{ $tenantUrl }}</dd>
                        </div>
                        <div class="pt-3 border-t border-gray-200/60 dark:border-gray-700/60">
                            <dt>وضعیت تحویل</dt>
                            {{-- below sm: badge beside the label, button on its own row --}}
                            <dd class="max-sm:contents flex items-center flex-wrap justify-end gap-2">
                                @if($order->isProvisioned())
                                    <x-ui.badge variant="emerald" :dot="true">{{ $order->provisioning_label }}</x-ui.badge>
                                @else
                                    <x-ui.badge :variant="$order->provisioning_status === 'failed' ? 'rose' : 'amber'" :dot="true">{{ $order->provisioning_label }}</x-ui.badge>
                                    <form action="{{ route('reseller.orders.provision', $order->id) }}" method="POST" class="m-0 max-sm:w-full max-sm:flex max-sm:justify-end">
                                        @csrf
                                        <button type="submit" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">تحویل فوری سفارش</button>
                                    </form>
                                @endif
                            </dd>
                        </div>
                    </dl>
                @else
                    <p class="rounded-xl border border-dashed border-gray-200 dark:border-gray-700 p-4 text-center text-xs text-gray-500 dark:text-gray-400">سامانه اختصاصی هنوز به این سفارش متصل نشده است.</p>
                @endif
            </div>
        </x-ui.card>

        @if($order->billing_cycle || $orderNote)
        <div class="space-y-6 sm:space-y-8">
            @if($order->billing_cycle)
                {{-- Finance & renewal settings --}}
                @php
                    $cycleOptions = ['monthly' => 'ماهانه (۱ ماهه)', 'quarterly' => 'فصلی (۳ ماهه)', 'semi_annual' => 'شش‌ماهه (۶ ماهه)', 'yearly' => 'سالانه (۱۲ ماهه)'];
                    // cycles the picker can't set (2 years, lifetime, custom…) still show as the current choice
                    $cycleOptions = array_key_exists($order->billing_cycle, $cycleOptions) ? $cycleOptions : [$order->billing_cycle => $cycleText] + $cycleOptions;
                @endphp
                <form action="{{ route('reseller.orders.update', $order->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <x-ui.card title="مدیریت مالی و تمدید" body-class="p-4 sm:p-6">
                        <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['gear'] }}"/></svg></x-slot:icon>
                        <x-slot:actions>
                            <div class="flex items-center gap-2 shrink-0 select-none">
                                <span class="text-xs font-bold transition-colors cursor-pointer" @click="editMode = !editMode" :class="editMode ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400'">حالت ویرایش</span>
                                <x-ui.toggle size="sm" x-model="editMode" aria-label="حالت ویرایش"/>
                            </div>
                        </x-slot:actions>

                        <div class="space-y-5" data-leave-guard>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                                <div>
                                    <x-ui.field-label for="order-renewal-date">تاریخ سررسید</x-ui.field-label>
                                    <input id="order-renewal-date" type="text" name="renewal_date"
                                           value="{{ ($renewalDate) ? reseller_format_jalali($renewalDate, 'Y/m/d', false) : '' }}"
                                           :data-jdp="editMode ? '' : null" :data-jdp-only-date="editMode ? '' : null"
                                           :readonly="!editMode"
                                           class="{{ $field }} text-left" dir="ltr"
                                           :class="!editMode ? '{{ $locked }}' : 'cursor-pointer'"
                                           placeholder="انتخاب تاریخ">
                                </div>
                                <div>
                                    <x-ui.field-label>دوره زمانی سفارش</x-ui.field-label>
                                    <div x-data="{ cycle: {{ \Illuminate\Support\Js::from($order->billing_cycle) }}, saved: {{ \Illuminate\Support\Js::from($order->billing_cycle) }}, cycles: {{ \Illuminate\Support\Js::from($cycleOptions) }} }"
                                         class="group/cyc" :data-locked="(!editMode).toString()" :inert="!editMode">
                                        {{-- only a changed cycle is posted, so saving other fields can't overwrite it --}}
                                        <input type="hidden" name="billing_cycle" :value="cycle" :disabled="!editMode || cycle === saved">
                                        <x-ui.dropdown placement="bottom-end" width="w-full" trigger-label="دوره زمانی سفارش"
                                                       trigger-class="{{ $field }} flex items-center justify-between gap-2 font-bold cursor-pointer group-data-[locked=true]/cyc:bg-gray-100! dark:group-data-[locked=true]/cyc:bg-gray-800/80! group-data-[locked=true]/cyc:text-gray-500! group-data-[locked=true]/cyc:cursor-not-allowed">
                                            <x-slot:trigger>
                                                <span class="truncate" x-text="cycles[cycle]">{{ $cycleOptions[$order->billing_cycle] }}</span>
                                                <svg class="w-4 h-4 shrink-0 text-gray-500 transition-transform duration-200" :class="open && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['down'] }}"/></svg>
                                            </x-slot:trigger>
                                            @foreach($cycleOptions as $cv => $cl)
                                                <x-portal.dropdown-item selected="cycle === '{{ $cv }}'" x-on:click="cycle = '{{ $cv }}'">{{ $cl }}</x-portal.dropdown-item>
                                            @endforeach
                                        </x-ui.dropdown>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <input type="hidden" name="renewal_price_type" value="{{ $order->renewal_price_type ?? 'auto' }}">
                                <x-ui.field-label for="order-renewal-price" tip-title="مبلغ تمدید دوره‌ای" :tip="$isRenewalManual ? 'حالت محاسبه: دستی — مبلغ ثابتِ ثبت‌شده برای این سفارش در هر تمدید اعمال می‌شود.' : 'حالت محاسبه: خودکار — مبلغ تمدید بر اساس قیمت پکیج و اقلام سفارش محاسبه می‌شود.'">مبلغ تمدید دوره‌ای</x-ui.field-label>
                                <div class="relative">
                                    <input id="order-renewal-price" type="text" name="renewal_price" dir="ltr" placeholder="مبلغ..." inputmode="numeric"
                                           x-model="renewalPrice" @input="formatRenewalPrice($event)"
                                           :readonly="!editMode || renewalPriceType === 'auto'"
                                           class="{{ $field }} font-bold tabular-nums text-left pl-14"
                                           :class="(!editMode || renewalPriceType === 'auto') ? '{{ $locked }}' : ''">
                                    <span class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-gray-400 dark:text-gray-500 text-[11px] font-bold">{{ $currencyLabel }}</span>
                                </div>
                            </div>

                            <div class="mb-0!">
                                <x-ui.field-label for="order-notes">یادداشت‌های سفارش</x-ui.field-label>
                                <textarea id="order-notes" name="notes" rows="2" maxlength="2000" placeholder="یادداشت‌های داخلی سفارش..."
                                          :readonly="!editMode"
                                          class="{{ $field }} block resize-y scrollbar-thin" :class="!editMode ? '{{ $locked }}' : ''">{{ $order->notes }}</textarea>
                            </div>

                            <div x-show="editMode" x-cloak x-collapse>
                                <div class="mt-5 pt-4 border-t border-gray-100 dark:border-gray-700/50 flex justify-end">
                                    <button type="submit"
                                            class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs shadow-xs transition-colors flex items-center justify-center gap-2 cursor-pointer">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>ذخیره تغییرات
                                    </button>
                                </div>
                            </div>
                        </div>
                    </x-ui.card>
                </form>

                {{-- Manual renewal invoice --}}
                <x-ui.card title="صدور دستی فاکتور تمدید" body-class="p-4 sm:p-6 space-y-4 sm:space-y-5"
                           tip="با کلیک بر روی دکمه زیر، بلافاصله یک فاکتور تمدید مجزا با تاریخ سررسید فعلی صادر می‌شود و تاریخ سررسید تمدید این سفارش به صورت خودکار به دوره بعدی منتقل می‌گردد تا از صدور مجدد فاکتور توسط کرون‌جاب خودکار جلوگیری شود.">
                    <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['refresh'] }}"/></svg></x-slot:icon>
                    <x-slot:actions><x-ui.badge variant="indigo" class="ms-auto">{{ $cyclePhrase }}</x-ui.badge></x-slot:actions>
                    <dl class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 sm:gap-3">
                        <div class="{{ $statTile }}">
                            <dt class="{{ $statLabel }}">تاریخ صدور</dt>
                            <dd class="font-black text-gray-900 dark:text-white text-sm tabular-nums">{{ $order->renewal_date ? reseller_format_jalali($order->renewal_date) : 'امروز' }}</dd>
                        </div>
                        <div class="{{ $statTile }}">
                            <dt class="{{ $statLabel }}">سررسید فاکتور</dt>
                            <dd class="font-black text-emerald-600 dark:text-emerald-400 text-sm tabular-nums">{{ $nextRenewalDateCalculated ? $faNum($nextRenewalDateCalculated) : '—' }}</dd>
                        </div>
                        <div class="{{ $statTile }} col-span-2 sm:col-span-1">
                            <dt class="{{ $statLabel }}">مبلغ تمدید</dt>
                            <dd><x-ui.money class="whitespace-normal! font-black text-indigo-600 dark:text-indigo-400 text-sm" :amount="$calculatedRenewalPrice" :currency="$currencyLabel" /></dd>
                        </div>
                    </dl>
                    <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' w-full justify-center py-3!'"
                                      x-on:click="openRenewalModal = true" data-prevent-double-click data-unlock-delay="600">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>صدور فوری فاکتور تمدید
                    </x-ui.link-button>
                </x-ui.card>
            @endif

            @if($orderNote)
                <x-ui.accordion-card title="یادداشت سفارش" variant="amber">
                    <x-slot:icon><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['note'] }}"/></svg></x-slot:icon>
                    <p class="font-medium text-xs sm:text-sm leading-loose text-gray-700 dark:text-gray-200 whitespace-pre-line break-words">{{ $orderNote }}</p>
                </x-ui.accordion-card>
            @endif
        </div>
        @endif
    </div>
</div>
