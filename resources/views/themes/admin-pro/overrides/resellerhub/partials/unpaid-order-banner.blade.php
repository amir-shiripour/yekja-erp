@php
    use App\Tenancy\TenantManager;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Services\TenantQuotaService;

    $tenantManager = app(TenantManager::class);
    $bannerTenant = $currentTenant ?? ($tenantManager->hasTenant() ? $tenantManager->getTenant() : auth()->user()?->tenant);
    $unpaidPayload = null;

    if ($bannerTenant && !$bannerTenant->hasActiveOrder()) {
        try {
            $quotaService = app(TenantQuotaService::class);
            $unpaidPayload = $quotaService->getPendingOrderPayload($bannerTenant);
        } catch (Throwable $e) {
            Log::warning('[unpaid-order-banner] Error loading pending order payload: ' . $e->getMessage());
        }
    }
@endphp

@if($unpaidPayload && !empty($unpaidPayload['is_order_pending']))
    @php
        $bannerJs = \Illuminate\Support\Js::from($unpaidPayload);
        $payUrlJs = \Illuminate\Support\Js::from($unpaidPayload['payment_url'] ?? '#');
        $payClick = "if (window.openInvoicePaymentModal) { window.openInvoicePaymentModal({$bannerJs}); } else { window.location.href = {$payUrlJs}; }";
        $detailsClick = "if (window.showQuotaModal) { window.showQuotaModal({$bannerJs}); }";
        $cancelClick = "if (window.openCancelInvoiceModal) { window.openCancelInvoiceModal({$bannerJs}); }";
    @endphp
    <section aria-labelledby="unpaid-order-title"
             class="rounded-2xl border border-amber-200 dark:border-amber-800/50 bg-white dark:bg-gray-800 p-4 sm:p-6 mb-6 shadow-xs space-y-4">
        {{-- phones: title, facts, buttons; wide screens: the buttons move beside the title --}}
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
            <div class="flex items-center gap-2 min-w-0">
                <svg class="w-5 h-5 shrink-0 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                <h2 id="unpaid-order-title" class="text-base font-black text-gray-900 dark:text-white min-w-0">در انتظار پرداخت و فعال‌سازی</h2>
                <x-ui.info-tip title="اشتراک شما ثبت شده است"
                               text="جهت فعال‌سازی آنی ماژول‌ها و استفاده کامل از امکانات سامانه، فاکتور مربوطه را تسویه نمایید. تا زمان پرداخت، دسترسی به ماژول‌های این پکیج در حالت قفل موقت قرار دارد."/>
            </div>

            <dl class="lg:col-span-2 grid sm:grid-flow-col sm:auto-cols-fr sm:gap-3 text-xs max-sm:rounded-xl max-sm:bg-gray-50 dark:max-sm:bg-gray-900/40 max-sm:border border-gray-100 dark:border-gray-700/50 max-sm:divide-y divide-gray-100 dark:divide-gray-700/50 [&>div]:flex [&>div]:items-center [&>div]:justify-between [&>div]:gap-x-4 [&>div]:gap-y-1.5 [&>div]:px-4 [&>div]:py-3 sm:[&>div]:flex-col sm:[&>div]:items-start sm:[&>div]:rounded-xl sm:[&>div]:bg-gray-100/80 dark:sm:[&>div]:bg-gray-900/40 [&_dt]:shrink-0 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400 [&_dd]:min-w-0">
                <div>
                    <dt>پکیج</dt>
                    <dd class="sm:text-sm font-bold text-gray-900 dark:text-white wrap-anywhere">{{ $unpaidPayload['package_name'] ?? 'سازمانی' }}</dd>
                </div>
                @if(!empty($unpaidPayload['invoice_id']))
                    @if(!empty($unpaidPayload['invoice_number']))
                        <div>
                            <dt>شماره فاکتور</dt>
                            <dd class="sm:text-sm font-bold text-gray-900 dark:text-white wrap-anywhere" dir="ltr">#{{ ResellerHelper::toPersianDigits($unpaidPayload['invoice_number']) }}</dd>
                        </div>
                    @endif
                    <div>
                        <dt>مبلغ قابل پرداخت</dt>
                        <dd class="text-sm sm:text-base font-black text-rose-600 dark:text-rose-400"><x-ui.money :amount="$unpaidPayload['invoice_due']" :currency="$unpaidPayload['currency_label']"/></dd>
                    </div>
                @endif
            </dl>

            <div class="lg:row-start-1 lg:col-start-2 flex flex-wrap items-center gap-2">
                @if(!empty($unpaidPayload['invoice_id']) || !empty($unpaidPayload['payment_url']))
                    <x-ui.link-button variant="solid" :arrow="false" :onclick="$payClick" class="min-h-10 px-5! justify-center max-sm:w-full">پرداخت آنلاین فاکتور</x-ui.link-button>
                @endif
                <x-ui.link-button tone="gray" :arrow="false" :onclick="$detailsClick" class="min-h-10 justify-center max-sm:flex-1">مشاهده جزئیات سفارش</x-ui.link-button>
                @if(!empty($unpaidPayload['invoice_id']))
                    <x-ui.link-button tone="rose" :arrow="false" :onclick="$cancelClick" title="لغو این فاکتور و انصراف از سفارش" class="min-h-10 justify-center max-sm:flex-1">لغو فاکتور</x-ui.link-button>
                @endif
            </div>
        </div>

        @if(session('error'))
            <x-ui.alert variant="error">{{ session('error') }}</x-ui.alert>
        @endif
    </section>
@endif
