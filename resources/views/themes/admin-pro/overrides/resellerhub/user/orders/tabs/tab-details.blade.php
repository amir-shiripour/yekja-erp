@php
    $kpiCard = $sectionCard . ' p-4 sm:p-5 min-w-0 h-full flex flex-col justify-between';
    $kpiHead = 'flex items-center gap-2 mb-3 text-xs font-bold text-gray-500 dark:text-gray-400 min-w-0';
    $kpiIcon = 'flex items-center justify-center shrink-0';
    $invKind = fn ($inv) => match (true) {
        $inv->isUpgrade() => ['ارتقای پکیج', 'amber'],
        $inv->isItemAddition() => ['افزودن ماژول / قابلیت', 'emerald'],
        $inv->isManualRenewal() => ['تمدید دستی', 'sky'],
        $inv->isSystemGenerated() => ['سیستمی', 'indigo'],
        default => null,
    };
    $fieldLabel = 'block text-xs font-bold text-gray-700 dark:text-gray-300';
    $field = 'w-full rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50/70 dark:bg-gray-900/50 px-4 py-2.5 text-xs font-medium text-gray-900 dark:text-white placeholder:text-[11px] placeholder-gray-400 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/15 transition-all';
    $locked = 'bg-gray-100! dark:bg-gray-800/80! cursor-not-allowed text-gray-500!';
    $statTile = 'rounded-xl bg-gray-50 dark:bg-gray-900/40 p-3 sm:p-3.5 min-w-0';
    $statLabel = 'block text-[11px] font-bold text-gray-500 dark:text-gray-400 mb-1';
@endphp
<div role="tabpanel" id="tabpanel-details" aria-labelledby="tab-details" x-show="activeTab === 'details'" class="space-y-6 sm:space-y-8">

    {{-- Summary cards --}}
    <div class="grid grid-cols-1 {{ $order->billing_cycle ? 'xl:grid-cols-4' : 'xl:grid-cols-3' }} gap-3 sm:gap-5">
        {{-- Customer --}}
        <div class="{{ $kpiCard }}">
            <div class="{{ $kpiHead }}">
                <span class="{{ $kpiIcon }} text-sky-600 dark:text-sky-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg>
                </span>
                <span class="leading-snug">کاربر زیرمجموعه</span>
                @if($subAccount)
                    <x-ui.action-button :href="route('reseller.sub-accounts.show', $subAccount->id)" title="مشاهده جزئیات کاربر" variant="indigo" class="ms-auto -my-1">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17L7 7m0 0v8m0-8h8"/></svg>
                    </x-ui.action-button>
                @endif
            </div>
            <div class="font-black text-gray-900 dark:text-white text-sm sm:text-base break-words">{{ $clientName }}</div>
        </div>

        {{-- Status (changeable) --}}
        <div class="{{ $kpiCard }} relative z-20">
            <div class="{{ $kpiHead }}">
                <span class="{{ $kpiIcon }} text-violet-600 dark:text-violet-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['info'] }}"/></svg>
                </span>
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
        </div>

        {{-- Final price --}}
        <div class="{{ $kpiCard }}">
            <div class="{{ $kpiHead }}">
                <span class="{{ $kpiIcon }} text-indigo-600 dark:text-indigo-400">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['wallet'] }}"/></svg>
                </span>
                <span class="leading-snug">مبلغ نهایی سفارش</span>
                <x-ui.info-tip title="مبلغ نهایی سفارش" text="ثابت و غیرقابل تغییر" class="shrink-0"/>
            </div>
            <div class="font-black text-gray-900 dark:text-white text-base sm:text-xl">{{ $money($finalServicePrice) }}</div>
        </div>

        {{-- Renewal price --}}
        @if($order->billing_cycle)
            <div class="{{ $kpiCard }}">
                <div class="{{ $kpiHead }} flex-wrap">
                    <span class="{{ $kpiIcon }} text-amber-600 dark:text-amber-400">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['coin'] }}"/></svg>
                    </span>
                    <span class="leading-snug">مبلغ تمدید</span>
                    <div class="ms-auto flex items-center flex-wrap justify-end gap-1.5">
                        <x-ui.badge variant="indigo">دوره {{ $order->billing_cycle_label ?: reseller_duration_label($order->billing_cycle) }}</x-ui.badge>
                        <x-ui.badge :variant="$isRenewalManual ? 'amber' : 'gray'">{{ $isRenewalManual ? 'دستی' : 'خودکار' }}</x-ui.badge>
                    </div>
                </div>
                <div class="font-black text-gray-900 dark:text-white text-base sm:text-xl">{{ $money($calculatedRenewalPrice) }}</div>
            </div>
        @endif
    </div>

    {{-- Related invoices --}}
    <section class="{{ $sectionCard }} overflow-hidden">
        <div class="{{ $sectionHead }}">
            <h2 class="{{ $sectionTitle }}">
                <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['doc'] }}"/></svg>
                <span>فاکتورهای مرتبط</span>
            </h2>
            @if($relatedInvoices->isNotEmpty())
                <x-ui.badge variant="purple" class="shrink-0">{{ $faNum($relatedInvoices->count()) }} فاکتور</x-ui.badge>
            @endif
        </div>

        @if($relatedInvoices->isNotEmpty())
            {{-- Table (lg+) --}}
            <div class="hidden lg:block overflow-x-auto scrollbar-thin">
                <table class="w-full text-sm text-right">
                    <thead>
                    <tr class="border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs">
                        <th scope="col" class="py-3.5 px-4 font-bold text-start">شماره فاکتور</th>
                        <th scope="col" class="py-3.5 px-4 font-bold text-start">وضعیت</th>
                        <th scope="col" class="py-3.5 px-4 font-bold text-start whitespace-nowrap">تاریخ صدور</th>
                        <th scope="col" class="py-3.5 px-4 font-bold text-start">سررسید</th>
                        <th scope="col" class="py-3.5 px-4 font-bold text-start">مبلغ کل</th>
                        <th scope="col" class="py-3.5 px-4 font-bold text-start whitespace-nowrap">پرداخت‌شده</th>
                        <th scope="col" class="py-3.5 px-4 font-bold text-start">مانده</th>
                        <th scope="col" class="py-3.5 px-4 font-bold text-end">جزئیات</th>
                    </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                    @foreach($relatedInvoices as $inv)
                        @php $invRemaining = $inv->remainingAmount(); $kind = $invKind($inv); @endphp
                        <tr class="hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors">
                            <td class="py-4 px-4">
                                <a href="{{ route('reseller.invoices.show', $inv->id) }}" class="text-xs font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums whitespace-nowrap transition-colors">{{ $faNum($inv->invoice_number) }}</a>
                                @if($kind)
                                    <div class="mt-1"><x-ui.badge :variant="$kind[1]" class="text-[10px]! px-2!">{{ $kind[0] }}</x-ui.badge></div>
                                @endif
                            </td>
                            <td class="py-4 px-4"><x-ui.badge :variant="$inv->status_enum?->color() ?? 'gray'" class="text-[10px]! px-2!">{{ $inv->status_label }}</x-ui.badge></td>
                            <td class="py-4 px-4 whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ $inv->issue_date ? reseller_format_jalali($inv->issue_date) : '—' }}</td>
                            <td class="py-4 px-4 whitespace-nowrap text-xs font-medium text-gray-500 dark:text-gray-400 tabular-nums">{{ $inv->due_date ? reseller_format_jalali($inv->due_date) : '—' }}</td>
                            <td class="py-4 px-4 font-bold text-gray-900 dark:text-white">{{ $money($inv->total) }}</td>
                            <td class="py-4 px-4 font-bold text-emerald-600 dark:text-emerald-400">{{ $money($inv->paid_amount) }}</td>
                            <td class="py-4 px-4 font-black {{ $invRemaining > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-400' }}">{!! $invRemaining > 0 ? $money($invRemaining) : '—' !!}</td>
                            <td class="py-4 px-4 text-end">
                                <x-ui.action-button :href="route('reseller.invoices.show', $inv->id)" title="مشاهده فاکتور" variant="indigo">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['eye'] }}"/></svg>
                                </x-ui.action-button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Cards (below lg) --}}
            <div class="lg:hidden divide-y divide-gray-100 dark:divide-gray-700/60">
                @foreach($relatedInvoices as $inv)
                    @php $invRemaining = $inv->remainingAmount(); $kind = $invKind($inv); @endphp
                    <div class="p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="min-w-0 flex flex-wrap items-center gap-1.5">
                                <a href="{{ route('reseller.invoices.show', $inv->id) }}" class="font-black text-sm text-gray-900 dark:text-white tabular-nums break-all">{{ $faNum($inv->invoice_number) }}</a>
                                @if($kind)
                                    <x-ui.badge :variant="$kind[1]" class="text-[10px]! px-2!">{{ $kind[0] }}</x-ui.badge>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <x-ui.badge :variant="$inv->status_enum?->color() ?? 'gray'">{{ $inv->status_label }}</x-ui.badge>
                                <x-ui.action-button :href="route('reseller.invoices.show', $inv->id)" title="مشاهده فاکتور" variant="indigo">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['eye'] }}"/></svg>
                                </x-ui.action-button>
                            </div>
                        </div>
                        <dl class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                            <div class="{{ $statTile }}"><dt class="{{ $statLabel }}">تاریخ صدور</dt><dd class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $inv->issue_date ? reseller_format_jalali($inv->issue_date) : '—' }}</dd></div>
                            <div class="{{ $statTile }}"><dt class="{{ $statLabel }}">سررسید</dt><dd class="font-bold text-gray-800 dark:text-gray-200 tabular-nums">{{ $inv->due_date ? reseller_format_jalali($inv->due_date) : '—' }}</dd></div>
                            <div class="{{ $statTile }}"><dt class="{{ $statLabel }}">مبلغ کل</dt><dd class="font-black text-gray-900 dark:text-white">{{ $money($inv->total) }}</dd></div>
                            <div class="{{ $statTile }}">
                                <dt class="{{ $statLabel }}">{{ $invRemaining > 0 ? 'مانده' : 'پرداخت‌شده' }}</dt>
                                <dd class="font-black {{ $invRemaining > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">{{ $money($invRemaining > 0 ? $invRemaining : $inv->paid_amount) }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>

            @if($relatedInvoices->count() > 1)
                <dl class="border-t border-gray-100 dark:border-gray-700/50 bg-gray-50/60 dark:bg-gray-900/35 p-4 sm:px-6 grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-6">
                    <div class="flex items-center justify-between sm:justify-center gap-1 sm:gap-2.5">
                        <dt class="text-xs font-bold text-gray-500 dark:text-gray-400">جمع کل فاکتورها</dt>
                        <dd class="text-sm sm:text-lg font-black text-gray-900 dark:text-white">{{ $money($totalInvoicesAmount) }}</dd>
                    </div>
                    <div class="flex items-center justify-between sm:justify-center gap-1 sm:gap-2.5">
                        <dt class="text-xs font-bold text-emerald-600 dark:text-emerald-400">مجموع پرداختی</dt>
                        <dd class="text-sm sm:text-lg font-black text-emerald-700 dark:text-emerald-400">{{ $money($totalInvoicesPaid) }}</dd>
                    </div>
                    <div class="flex items-center justify-between sm:justify-center gap-1 sm:gap-2.5">
                        <dt class="text-xs font-bold text-rose-600 dark:text-rose-400">مجموع مانده بدهی</dt>
                        <dd class="text-sm sm:text-lg font-black text-rose-700 dark:text-rose-400">{{ $money($totalInvoicesRemaining) }}</dd>
                    </div>
                </dl>
            @endif
        @else
            <div class="p-4 sm:p-6">
                <x-ui.empty-state title="فاکتوری برای این سفارش موجود نیست" description="هیچ فاکتور مرتبطی به این سفارش متصل نشده است."/>
            </div>
        @endif
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 sm:gap-8 items-start">
        {{-- Active package --}}
        <section class="{{ $sectionCard }}">
            <div class="{{ $sectionHead }}">
                <h2 class="{{ $sectionTitle }}">
                    <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['box'] }}"/></svg>
                    <span>اطلاعات پکیج فعال</span>
                </h2>
                @if($canUpgrade)
                    <button type="button" @click="setTab('package_upgrade')"
                            class="inline-flex items-center justify-center gap-1.5 px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl bg-amber-100 hover:bg-amber-600 text-amber-600 hover:text-white text-xs font-bold shadow-xs transition-colors cursor-pointer whitespace-nowrap shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['up'] }}"/></svg>
                        <span>ارتقای پکیج</span>
                    </button>
                @endif
            </div>
            <div class="p-4 sm:p-6 space-y-5 sm:space-y-6">
                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div class="{{ $statTile }}">
                        <dt class="{{ $statLabel }}">پکیج فعال</dt>
                        <dd class="font-black text-gray-900 dark:text-white text-sm sm:text-base break-words">{{ $package?->name ?? 'پکیج سفارشی' }}</dd>
                    </div>
                    <div class="{{ $statTile }}">
                        <dt class="flex items-center gap-1.5 {{ $statLabel }}">
                            <span>مبلغ پایه پکیج</span>
                            <x-ui.info-tip title="مبلغ پایه پکیج" :text="'این مبلغ برای دوره ' . ($order->billing_cycle_label ?: reseller_duration_label($order->billing_cycle)) . ' محاسبه گردیده است.'"/>
                        </dt>
                        <dd class="font-black text-gray-900 dark:text-white text-sm sm:text-base">{{ $money($order->total_amount) }}</dd>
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
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <h3 class="text-xs sm:text-sm font-black text-gray-700 dark:text-gray-300 flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['list'] }}"/></svg>
                                <span>ماژول‌ها و دسترسی‌های فعال</span>
                            </h3>
                            <x-ui.badge variant="indigo" class="shrink-0">{{ $faNum(count($modulesList)) }} ماژول و قابلیت</x-ui.badge>
                        </div>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-2.5 gap-y-3.5 max-h-96 overflow-y-auto scrollbar-thin">
                            @foreach($modulesList as $item)
                                @php
                                    $slug = is_array($item) ? ($item['slug'] ?? $item['key'] ?? '') : (string)$item;
                                    $rawTitle = is_array($item) ? ($item['title'] ?? '') : '';
                                    $itemTitle = ($rawTitle && $rawTitle !== $slug)
                                        ? $rawTitle
                                        : ($titlesMap[$slug] ?? ($titlesMap[strtolower($slug)] ?? ($rawTitle ?: $slug)));
                                    $itemTypeLabel = is_array($item) && ($item['type'] ?? '') === 'feature' ? 'قابلیت اختصاصی' : 'ماژول فعال در اشتراک';
                                @endphp
                                <li class="rounded-xl bg-gray-50 dark:bg-gray-900/40 p-3 flex items-center gap-2.5 min-w-0">
                                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                                    <div class="min-w-0">
                                        <span class="text-xs font-black text-gray-900 dark:text-white block break-words mb-1">{{ $itemTitle }}</span>
                                        <span class="text-[11px] text-gray-400 block truncate" title="{{ $slug }}">{{ $itemTypeLabel }}@if($slug) ({{ $slug }})@endif</span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- Connected tenant --}}
                <div class="pt-5 border-t border-gray-100 dark:border-gray-700/50">
                    <h3 class="text-xs sm:text-sm font-black text-gray-700 dark:text-gray-300 mb-3 flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['globe'] }}"/></svg>
                        <span>مشخصات سامانه اختصاصی متصل</span>
                    </h3>
                    @if($tenant)
                        <dl class="rounded-xl bg-gray-50 dark:bg-gray-900/40 p-4 space-y-3 text-xs">
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-gray-500 dark:text-gray-400 shrink-0">نام سامانه</dt>
                                <dd class="font-black text-sm text-gray-900 dark:text-white text-end break-words min-w-0">
                                    <a href="{{ route('reseller.tenants.show', $tenant->id) }}" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">{{ $tenant->name }}</a>
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <dt class="text-gray-500 dark:text-gray-400 shrink-0">دامنه / زیردامنه</dt>
                                <dd class="font-bold text-indigo-600 dark:text-indigo-400 select-all truncate min-w-0" dir="ltr" title="{{ $tenant->custom_domain ?: (request()->getHttpHost() . '/' . $tenant->subdomain) }}">{{ $tenant->custom_domain ?: (request()->getHttpHost() . '/' . $tenant->subdomain) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 pt-3 border-t border-gray-200/60 dark:border-gray-700/60">
                                <dt class="text-gray-500 dark:text-gray-400 shrink-0">وضعیت تحویل</dt>
                                <dd class="flex items-center flex-wrap justify-end gap-2">
                                    @if($order->isProvisioned())
                                        <x-ui.badge variant="emerald" :dot="true">{{ $order->provisioning_label }}</x-ui.badge>
                                    @else
                                        <x-ui.badge :variant="$order->provisioning_status === 'failed' ? 'rose' : 'amber'" :dot="true">{{ $order->provisioning_label }}</x-ui.badge>
                                        <form action="{{ route('reseller.orders.provision', $order->id) }}" method="POST" class="m-0">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">تحویل فوری سفارش</button>
                                        </form>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    @else
                        <p class="rounded-xl border border-dashed border-gray-200 dark:border-gray-700 p-4 text-center text-xs text-gray-400">سامانه اختصاصی هنوز به این سفارش متصل نشده است.</p>
                    @endif
                </div>
            </div>
        </section>

        <div class="space-y-6 sm:space-y-8">
            @if($order->billing_cycle)
                {{-- Finance & renewal settings --}}
                <form action="{{ route('reseller.orders.update', $order->id) }}" method="POST" class="{{ $sectionCard }}">
                    @csrf
                    @method('PUT')
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $sectionTitle }}">
                            <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['gear'] }}"/></svg>
                            <span>مدیریت مالی و تمدید</span>
                        </h2>
                        <div class="flex items-center gap-2 shrink-0 select-none">
                            <span class="text-xs font-bold transition-colors cursor-pointer" @click="editMode = !editMode" :class="editMode ? 'text-indigo-600 dark:text-indigo-400' : 'text-gray-500 dark:text-gray-400'">حالت ویرایش</span>
                            <x-ui.toggle size="sm" x-model="editMode" aria-label="حالت ویرایش"/>
                        </div>
                    </div>

                    <div class="p-4 sm:p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-5">
                            <div>
                                <label for="order-renewal-date" class="{{ $fieldLabel }} mb-2">تاریخ سررسید</label>
                                <input id="order-renewal-date" type="text" name="renewal_date"
                                       value="{{ $order->renewal_date ? reseller_format_jalali($order->renewal_date, 'Y/m/d', false) : ($order->end_date ? reseller_format_jalali($order->end_date, 'Y/m/d', false) : '') }}"
                                       :data-jdp="editMode ? '' : null" :data-jdp-only-date="editMode ? '' : null"
                                       :readonly="!editMode"
                                       class="{{ $field }} text-left" dir="ltr"
                                       :class="!editMode ? '{{ $locked }}' : 'cursor-pointer'"
                                       placeholder="انتخاب تاریخ">
                            </div>
                            <div>
@php
                                    $cycleOptions = ['monthly' => 'ماهانه (۱ ماهه)', 'quarterly' => 'فصلی (۳ ماهه)', 'semi_annual' => 'شش‌ماهه (۶ ماهه)', 'yearly' => 'سالانه (۱۲ ماهه)'];
                                    $cycleValue = array_key_exists($order->billing_cycle, $cycleOptions) ? $order->billing_cycle : (empty($order->billing_cycle) ? 'yearly' : 'monthly');
                                @endphp
                                <span class="{{ $fieldLabel }} mb-2">دوره زمانی سفارش</span>
                                <div x-data="{ cycle: '{{ $cycleValue }}', cycles: {{ \Illuminate\Support\Js::from($cycleOptions) }} }"
                                     class="group/cyc" :data-locked="(!editMode).toString()" :inert="!editMode">
                                    <input type="hidden" name="billing_cycle" :value="cycle" :disabled="!editMode">
                                    <x-ui.dropdown placement="bottom-end" width="w-full" trigger-label="دوره زمانی سفارش"
                                                   trigger-class="{{ $field }} flex items-center justify-between gap-2 font-bold cursor-pointer group-data-[locked=true]/cyc:bg-gray-100! dark:group-data-[locked=true]/cyc:bg-gray-800/80! group-data-[locked=true]/cyc:text-gray-500! group-data-[locked=true]/cyc:cursor-not-allowed">
                                        <x-slot:trigger>
                                            <span class="truncate" x-text="cycles[cycle]">{{ $cycleOptions[$cycleValue] }}</span>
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
                            <div class="flex items-center gap-1.5 mb-2">
                                <label for="order-renewal-price" class="{{ $fieldLabel }}">مبلغ تمدید دوره‌ای</label>
                                <input type="hidden" name="renewal_price_type" value="{{ $order->renewal_price_type ?? 'auto' }}">
                                <x-ui.info-tip title="مبلغ تمدید دوره‌ای" :text="$isRenewalManual ? 'حالت محاسبه: دستی — مبلغ ثابتِ ثبت‌شده برای این سفارش در هر تمدید اعمال می‌شود.' : 'حالت محاسبه: خودکار — مبلغ تمدید بر اساس قیمت پکیج و اقلام سفارش محاسبه می‌شود.'"/>
                            </div>
                            <div class="relative">
                                <input id="order-renewal-price" type="text" name="renewal_price" dir="ltr" placeholder="مبلغ..."
                                       x-model="renewalPrice" @input="formatRenewalPrice($event)"
                                       :readonly="!editMode || renewalPriceType === 'auto'"
                                       class="{{ $field }} font-bold tabular-nums text-left pl-14"
                                       :class="(!editMode || renewalPriceType === 'auto') ? '{{ $locked }}' : ''">
                                <span class="absolute inset-y-0 left-4 flex items-center pointer-events-none text-gray-400 dark:text-gray-500 text-[11px] font-bold">{{ $currencyLabel }}</span>
                            </div>
                        </div>

                        <div>
                            <label for="order-notes" class="{{ $fieldLabel }} mb-2">یادداشت‌های سفارش</label>
                            <textarea id="order-notes" name="notes" rows="2" placeholder="یادداشت‌های داخلی سفارش..."
                                      :readonly="!editMode"
                                      class="{{ $field }} resize-y scrollbar-thin" :class="!editMode ? '{{ $locked }}' : ''">{{ $order->notes }}</textarea>
                        </div>

                        <div x-show="editMode" x-cloak x-collapse>
                            <div class="pt-4 border-t border-gray-100 dark:border-gray-700/50 flex justify-end">
                                <button type="submit"
                                        class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm shadow-xs shadow-indigo-600/20 transition-all active:scale-95 flex items-center justify-center gap-2 cursor-pointer">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                                    ذخیره تغییرات
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                {{-- Manual renewal invoice --}}
                <section class="{{ $sectionCard }}">
                    <div class="{{ $sectionHead }}">
                        <h2 class="{{ $sectionTitle }}">
                            <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['refresh'] }}"/></svg>
                            <span>صدور دستی فاکتور تمدید</span>
                            <x-ui.info-tip title="صدور دستی فاکتور تمدید" text="با کلیک بر روی دکمه زیر، بلافاصله یک فاکتور تمدید مجزا با تاریخ سررسید فعلی صادر می‌شود و تاریخ سررسید تمدید این سفارش به صورت خودکار به دوره بعدی منتقل می‌گردد تا از صدور مجدد فاکتور توسط کرون‌جاب خودکار جلوگیری شود." class="shrink-0"/>
                        </h2>
                        <x-ui.badge variant="indigo" class="shrink-0">دوره {{ $order->billing_cycle_label ?: reseller_duration_label($order->billing_cycle) }}</x-ui.badge>
                    </div>
                    <div class="p-4 sm:p-6 space-y-4 sm:space-y-5">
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
                                <dd class="font-black text-indigo-600 dark:text-indigo-400 text-sm">{{ $money($calculatedRenewalPrice) }}</dd>
                            </div>
                        </dl>
                        <button type="button" @click="openRenewalModal = true" data-prevent-double-click data-unlock-delay="600"
                                class="w-full py-3 px-6 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm shadow-xs shadow-indigo-600/20 transition-all active:scale-[0.98] flex items-center justify-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                            صدور فوری فاکتور تمدید
                        </button>
                    </div>
                </section>
            @endif

            @if($invoice?->notes || $order->notes)
                <x-ui.accordion-card title="یادداشت سفارش" variant="amber">
                    <x-slot:icon>
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['note'] }}"/></svg>
                    </x-slot:icon>
                    <p class="font-medium text-xs sm:text-sm leading-loose text-gray-700 dark:text-gray-200 whitespace-pre-line break-words">{{ $order->notes ?: $invoice?->notes }}</p>
                </x-ui.accordion-card>
            @endif
        </div>
    </div>
</div>
