@php
    use Modules\ResellerHub\App\Models\ResellerInvoice;
    use Modules\ResellerHub\App\Enums\InvoiceStatus;
    // older cached metrics have no count yet: fall back to the loaded rows
    $expiringTotal = $expiringTenantsCount ?? $expiringTenants->count();
@endphp

<section class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-start">
    <div x-data="{ expiringDesc: false }"
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between">
        <div
            class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <span
                    class="text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </span>
                <div class="flex items-center gap-1.5 min-w-0">
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        سامانه‌های در آستانه انقضا
                    </h2>
                    <x-ui.info-tip title="سامانه‌های در آستانه انقضا" text="نیاز به تمدید سفارش در ۳۰ روز آینده"/>
                </div>
            </div>
            {{-- shortcut: reverses the (max 6) loaded rows in the browser; a real server-side sort needs a DashboardMetricsService change in Modules --}}
            @if($expiringTenants->count() > 1)
                <button type="button" @click="expiringDesc = !expiringDesc; const ul = $refs.expiringList; [...ul.children].reverse().forEach(li => ul.appendChild(li))"
                        :aria-pressed="expiringDesc.toString()" aria-label="مرتب‌سازی بر اساس تاریخ انقضا" title="مرتب‌سازی بر اساس تاریخ انقضا" class="ms-auto max-sm:px-2 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 text-xs font-bold transition-colors shrink-0 whitespace-nowrap cursor-pointer">
                    <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="expiringDesc && '-scale-y-100'" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h13M3 8h9m-9 4h6m4 0l4-4m0 0l4 4m-4-4v12"/></svg>
                    <span class="max-sm:hidden">تاریخ انقضا</span>
                </button>
            @endif
        </div>
        <div class="flex-1 relative overflow-hidden rounded-b-2xl">
            @if($expiringTenants->isEmpty())
                <x-ui.empty-state class="m-4 sm:m-5" title="وضعیت اعتباری سفارشات پایدار است" description="هیچ اشتراکی در ۳۰ روز آینده منقضی نخواهد شد.">
                    <x-slot:icon>
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </x-slot:icon>
                </x-ui.empty-state>
            @else
                <div class="relative">
                    <ul x-ref="expiringList" class="divide-y divide-gray-100 dark:divide-gray-700/60 max-h-80 overflow-y-auto scrollbar-thin">
                        @foreach($expiringTenants as $expiring)
                            @php
                                $daysLeft = reseller_days_remaining($expiring->plan_expires_at);
                                $isCritical = ($daysLeft !== null && $daysLeft <= 7);
                                $expPackage = $expiring->package;
                                $canExpRenew = $expPackage ? $expPackage->getPriceTypeEnum()->hasRenewal() : true;
                                $expPeriods = $canExpRenew ? reseller_tenant_renewal_periods($expiring) : [];
                            @endphp
                            <li class="px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-2 hover:bg-gray-50/70 dark:hover:bg-gray-900/20 transition-colors">
                                <div class="min-w-0 flex-1 basis-48">
                                    <a href="{{ route('reseller.tenants.show', $expiring->id) }}"
                                       class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors block break-words">
                                        {{ $expiring->name }}
                                    </a>
                                    <div class="flex items-center gap-2 text-xs text-gray-400 mt-0.5 flex-wrap">
                                        <span
                                            class="dir-ltr text-xs text-gray-500">{{ $expiring->subdomain }}</span>
                                        <span>انقضا: {{ reseller_format_jalali($expiring->plan_expires_at) }}</span>
                                        @if($expPackage)
                                            <span class="inline-flex items-center gap-1 font-bold text-xs"
                                                  style="color: {{ $expPackage->color_hex }};">
                                                <span class="w-1.5 h-1.5 rounded-full shrink-0"
                                                      style="background-color: {{ $expPackage->color_hex }};"></span>
                                                <span>{{ $expPackage->name }}</span>
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0 ms-auto">
                                    @if($expiring->plan_expires_at)
                                        <x-ui.badge :variant="$isCritical ? 'rose' : 'amber'" :dot="$isCritical" :pulse="$isCritical" class="whitespace-nowrap">{{ reseller_human_remaining($expiring->plan_expires_at) }}</x-ui.badge>
                                    @endif

                                    @if($canExpRenew)
                                        <x-ui.action-button variant="emerald" label="تمدید" title="تمدید آنی لایسنس"
                                                x-on:click="openRenewModalByElement($el)"
                                                data-id="{{ $expiring->id }}"
                                                data-name="{{ e($expiring->name) }}"
                                                data-subdomain="{{ e($expiring->subdomain) }}"
                                                data-package="{{ e($expPackage?->name ?? '') }}"
                                                data-expires="{{ e(reseller_format_jalali($expiring->plan_expires_at)) }}"
                                                data-periods="{{ e(json_encode($expPeriods)) }}"
                                                data-url="{{ route('reseller.tenants.renew', $expiring->id) }}">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                            </svg>
                                        </x-ui.action-button>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @if($expiringTenants->count() > 3)
                        <div
                            class="pointer-events-none absolute bottom-0 inset-x-0 h-6 bg-gradient-to-t from-white dark:from-gray-800 to-transparent"></div>
                    @endif
                </div>
                @if($expiringTotal > $expiringTenants->count())
                    {{-- the card is capped at 6 rows; the full, paginated list lives in the tenants index --}}
                    <div class="px-5 sm:px-6 py-3 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 flex justify-end">
                        <a href="{{ route('reseller.tenants.index', ['status' => 'expiring', 'sort_by' => 'expires_at_asc']) }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 dark:bg-amber-950/40 dark:hover:bg-amber-950/70 text-amber-700 dark:text-amber-300 text-xs font-bold transition-colors shrink-0 whitespace-nowrap cursor-pointer">
                            <span>مشاهده همه ({{ reseller_fa_num($expiringTotal) }})</span>
                            <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                @endif
            @endif
        </div>
    </div>

    <div
        class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs flex flex-col justify-between">
        <div
            class="px-5 sm:px-6 py-4 border-b border-gray-100 dark:border-gray-700/40 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2 min-w-0">
                <span
                    class="text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                </span>
                <div>
                    <h2 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">
                        فاکتورهای پرداخت‌نشده
                    </h2>
                </div>
            </div>

            <x-ui.kebab-menu class="sm:hidden ms-auto" label="عملیات فاکتورها" size="sm">
                <x-portal.dropdown-item icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" :href="route('reseller.invoices.index')">همه فاکتورها</x-portal.dropdown-item>
            </x-ui.kebab-menu>
            <a href="{{ route('reseller.invoices.index') }}"
               class="max-sm:hidden ms-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-950/80 text-indigo-700 dark:text-indigo-300 text-xs font-bold transition-colors shrink-0 whitespace-nowrap cursor-pointer">
                <span>همه فاکتورها</span>
                <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>
        <div class="flex-1 relative">
            @if($unpaidInvoices->isEmpty())
                <x-ui.empty-state class="m-4 sm:m-5" title="تسویه کامل فاکتورها" description="هیچ فاکتور درانتظار پرداخت یا معوقه در این بخش وجود ندارد.">
                    <x-slot:icon>
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </x-slot:icon>
                </x-ui.empty-state>
            @else
                <div class="relative">
                    <ul class="divide-y divide-gray-100 dark:divide-gray-700/60 max-h-80 overflow-y-auto scrollbar-thin">
                        @foreach($unpaidInvoices as $inv)
                            @php
                                $remaining = max(0, (int)$inv->total - (int)$inv->paid_amount);
                                $tone = reseller_invoice_tone($inv->status);
                                $invStatus = $inv->status instanceof InvoiceStatus ? $inv->status : InvoiceStatus::tryFrom((string) $inv->status);
                                $invVariant = $invStatus === InvoiceStatus::OVERDUE ? 'rose' : ($invStatus?->color() ?? 'neutral');
                            @endphp
                            <li class="px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-x-3 gap-y-2 hover:bg-gray-50/70 dark:hover:bg-gray-900/20 transition-colors">
                                <div class="min-w-0 flex-1 basis-48">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                        <a href="{{ route('reseller.invoices.show', $inv->id) }}" dir="ltr"
                                           class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors break-all">
                                            {{ $inv->invoice_number }}
                                        </a>
                                        <x-ui.badge :variant="$invVariant" class="shrink-0">{{ $inv->status_label ?? $tone['status_label'] }}</x-ui.badge>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-gray-400 mt-1">
                                        <span>مشتری: {{ $inv->sub_account_name ?: '—' }}</span>
                                        @if($inv->due_date)
                                            <span>سررسید: {{ reseller_format_jalali($inv->due_date) }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0 ms-auto">
                                    <div class="text-start">
                                        <div
                                            class="text-xs sm:text-sm font-black text-gray-900 dark:text-white tabular-nums">
                                            <span class="sm:hidden text-[10px] font-medium text-gray-400">مانده تسویه:</span>
                                            {{ $money($remaining) }}
                                        </div>
                                        <div class="max-sm:hidden text-xs font-medium text-gray-400 text-end">مانده تسویه</div>
                                    </div>

                                    <x-ui.action-button :href="route('reseller.invoices.show', $inv->id)" title="مشاهده فاکتور">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                  d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                    </x-ui.action-button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                    @if($unpaidInvoices->count() > 3)
                        <div
                            class="pointer-events-none absolute bottom-0 inset-x-0 h-6 bg-gradient-to-t from-white dark:from-gray-800 to-transparent"></div>
                    @endif
                </div>
            @endif
        </div>
        <div
            class="px-5 sm:px-6 py-3 border-t border-gray-100 dark:border-gray-700/40 bg-gray-50/50 dark:bg-gray-900/30 rounded-b-2xl flex flex-wrap items-center justify-between gap-3 text-xs">
            <span class="text-gray-500 dark:text-gray-400 font-medium">
                مجموع معوقات: <strong
                    class="text-gray-900 dark:text-white font-black">{{ $money($unpaidInvoicesTotal) }}</strong>
            </span>
        </div>
    </div>

</section>
