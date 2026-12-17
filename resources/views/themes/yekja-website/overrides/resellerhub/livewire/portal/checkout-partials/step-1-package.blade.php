@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Models\ResellerPackage;

    $btnSec = 'h-9 inline-flex items-center justify-center gap-1.5 px-3.5 rounded-xl text-xs font-bold bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700/60 dark:hover:bg-gray-700 dark:text-gray-200 transition-colors cursor-pointer shrink-0';
@endphp
{{-- Case 1: Package is Already Selected -> Summary Card --}}
@if($selectedPackage && !$showPackageSelector)
    @php
        $pkgModules = is_array($selectedPackage->modules) ? $selectedPackage->modules : [];
        $limitsAll = is_array($selectedPackage->limits ?? null) ? $selectedPackage->limits : [];
        $rawFeats = is_array($selectedPackage->features) ? $selectedPackage->features : [];
        $pkgFeats = ResellerHelper::filterCommercialFeatures($rawFeats);
        $isFreeAllowed = $isRegistrationWithoutPaymentAllowed ?? $this->isRegistrationWithoutPaymentAllowed();
        $isFree = $isFreeAllowed;
        $resellerId = $reseller?->id ?? $selectedPackage?->reseller_id;
        $currentMonths = ResellerPackage::resolveMonthFromPeriodKey($billingPeriod);
        $rawPrice = $isFree ? 0 : ResellerHelper::roundPrice($selectedPackage->getPriceForMonths($currentMonths), $resellerId);
        $currentPrice = $isFree ? 0 : ResellerHelper::roundPrice($selectedPackage->getFinalPriceForMonths($currentMonths), $resellerId);
        $hasDiscount = !$isFree && ($selectedPackage->isSubscription() ? $selectedPackage->hasActiveDiscountForMonths($currentMonths) : $selectedPackage->hasActiveDiscount()) && $currentPrice < $rawPrice;
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0">
                <div class="min-w-0 space-y-1.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white truncate">{{ $selectedPackage->name }}</h3>
                        <x-ui.badge>{{ __('resellerhub::messages.wizard.step3.active_package_badge') }}</x-ui.badge>
                        @if($selectedPackage->isFree())
                            <x-ui.badge variant="emerald">{{ $selectedPackage->getFinalSetupFeeAttribute() > 0 ? 'پلن رایگان + راه‌اندازی' : 'پلن رایگان' }}</x-ui.badge>
                        @elseif($isFreeAllowed)
                            <x-ui.badge variant="emerald">پکیج پیش‌فرض (شروع رایگان)</x-ui.badge>
                        @endif
                        @if($hasDiscount)
                            <x-ui.badge variant="rose" dot pulse>
                                @if($selectedPackage->discount_type === 'percentage')
                                    {{ ResellerHelper::toPersianDigits($selectedPackage->discount_value) }}٪ تخفیف
                                @else
                                    {{ ResellerHelper::toPersianDigits(number_format($selectedPackage->discount_value)) }} تومان تخفیف
                                @endif
                            </x-ui.badge>
                        @endif
                    </div>
                    <div class="flex items-center gap-2.5 text-xs text-gray-500 dark:text-gray-400 flex-wrap">
                        @if(!$isFree)
                            <span>{{ __('resellerhub::messages.portal.checkout.billing_cycle') }} <strong class="text-gray-800 dark:text-gray-200">{{ $availablePeriods[$billingPeriod]['label'] ?? 'ماهانه' }}</strong></span>
                            <span class="size-1 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                        @endif
                        @if($isFree)
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">رایگان</span>
                            @if($selectedPackage->getFinalSetupFeeAttribute() > 0)
                                <span class="size-1 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                                <span class="font-bold text-amber-600 dark:text-amber-400">+ {{ ResellerHelper::formatPrice($selectedPackage->getFinalSetupFeeAttribute(), $currencyLabel) }} راه‌اندازی</span>
                            @endif
                        @elseif($hasDiscount)
                            <span class="inline-flex items-center gap-1.5">
                                <span class="text-gray-400 line-through tabular-nums">{{ ResellerHelper::formatPrice($rawPrice, $currencyLabel) }}</span>
                                <span class="font-bold text-rose-600 dark:text-rose-400">{{ ResellerHelper::formatPrice($currentPrice, $currencyLabel) }}</span>
                                @if($selectedPackage->discount_expires_at)
                                    <span class="text-amber-600 dark:text-amber-400 font-bold">(مهلت: تا {{ $selectedPackage->discount_expires_at_jalali }})</span>
                                @endif
                            </span>
                        @else
                            <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ ResellerHelper::formatPrice($currentPrice, $currencyLabel) }}</span>
                        @endif
                        <span class="size-1 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                        <span>{{ ResellerHelper::toPersianDigits(count($pkgModules)) }} ماژول</span>
                        <span class="size-1 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                        <span>{{ ResellerHelper::toPersianDigits(count($pkgFeats)) }} قابلیت</span>
                    </div>
                </div>
            </div>

            <button wire:click="togglePackageSelector" type="button" class="{{ $btnSec }} self-end sm:self-center">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>تغییر پکیج</span>
            </button>
        </div>
    </div>
@else
    {{-- Case 2: Packages Grid --}}
    @php
        $periodOptions = collect($availablePeriods ?? [])->map(fn ($p, $k) => ['value' => $k, 'label' => $p['label']])->values()->all();
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-0 space-y-5 sm:space-y-0"
         x-data="{ currentPeriod: '{{ $billingPeriod }}' }">
        <div class="flex flex-wrap items-center justify-between gap-3 sm:px-6 sm:py-4 sm:border-b border-gray-100 dark:border-gray-700/50">
            <div class="flex items-center gap-2 min-w-0">
                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">انتخاب پکیج نرم‌افزار CRM</h3>
                <x-ui.info-tip title="انتخاب پکیج" text="پکیج متناسب با نیاز کسب‌وکار خود را انتخاب کرده و ادامه دهید."/>
            </div>
            @if($selectedPackageId)
                <button wire:click="togglePackageSelector" type="button" class="{{ $btnSec }}">
                    <span>بستن و ادامه با پکیج فعلی</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>

        <div class="sm:p-6 space-y-6">
            @if(!empty($periodOptions))
                <div class="flex justify-center overflow-x-auto hide-scrollbar">
                    <x-ui.segmented-button model="currentPeriod" :options="$periodOptions"
                                           @change="$wire.set('billingPeriod', $event.detail)"/>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6 items-stretch">
                @foreach($packages as $pkg)
                    @php
                        $pkgModules = is_array($pkg->modules) ? $pkg->modules : [];
                        $limitsAll = is_array($pkg->limits ?? null) ? $pkg->limits : [];
                        $rawFeats = is_array($pkg->features) ? $pkg->features : [];
                        $pkgFeats = ResellerHelper::filterCommercialFeatures($rawFeats);
                        $isFree = $pkg->isFree();
                        $isSelected = $selectedPackageId === $pkg->id;
                    @endphp

                    <div wire:click="selectPackage({{ $pkg->id }})"
                         @class([
                             'group flex flex-col cursor-pointer transition-all rounded-2xl bg-white dark:bg-gray-800 border p-5 relative',
                             'border-indigo-500 ring-2 ring-indigo-500/20 shadow-sm' => $isSelected,
                             'border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700 hover:shadow-sm' => !$isSelected,
                         ])>

                        @if($isSelected)
                            <div class="absolute -top-2.5 -left-2.5 size-6 rounded-full bg-indigo-600 text-white flex items-center justify-center shadow-sm">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        @endif

                        <div class="grow flex flex-col gap-5 h-full">
                            <div class="flex gap-4">
                                <div class="w-14 h-14 shrink-0 rounded-2xl flex items-center justify-center"
                                     style="{{ $pkg->light_bg_style }}"
                                     x-html="window.renderIndustryIcon ? window.renderIndustryIcon('{{ $pkg->icon }}', 'w-7 h-7 text-current') : ''"></div>
                                <div class="grow min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-base font-black text-gray-900 dark:text-white truncate" title="{{ $pkg->name }}">{{ $pkg->name }}</h3>
                                        @if($isFree)
                                            <x-ui.badge variant="emerald">رایگان</x-ui.badge>
                                        @elseif($pkg->hasActiveDiscount())
                                            <x-ui.badge variant="rose" dot pulse>
                                                @if($pkg->discount_type === 'percentage')
                                                    {{ ResellerHelper::toPersianDigits($pkg->discount_value) }}٪ تخفیف
                                                @else
                                                    {{ ResellerHelper::toPersianDigits(number_format($pkg->discount_value)) }} تومان تخفیف
                                                @endif
                                            </x-ui.badge>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2 leading-relaxed">{{ $pkg->description }}</div>
                                </div>
                            </div>

                            {{-- Metrics --}}
                            <div class="flex items-center gap-3">
                                <div class="flex-1 flex items-center gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                                    <span class="text-indigo-600 dark:text-indigo-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                    </span>
                                    <div class="leading-tight">
                                        <div class="text-sm font-black text-gray-900 dark:text-white">{{ ResellerHelper::toPersianDigits(count($pkgModules)) }}</div>
                                        <div class="text-xs text-gray-400 font-bold">ماژول</div>
                                    </div>
                                </div>
                                <div class="flex-1 flex items-center gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                                    <span class="text-emerald-600 dark:text-emerald-400 shrink-0">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </span>
                                    <div class="leading-tight">
                                        <div class="text-sm font-black text-gray-900 dark:text-white">{{ ResellerHelper::toPersianDigits(count($pkgFeats)) }}</div>
                                        <div class="text-xs text-gray-400 font-bold">قابلیت</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Quotas & modules --}}
                            <div class="flex-1 border-t border-gray-100 dark:border-gray-700/50 pt-4">
                                <div class="text-xs font-bold text-gray-900 dark:text-white mb-3">امکانات پکیج:</div>
                                <ul class="space-y-2.5 max-h-48 overflow-y-auto pe-1 scrollbar-thin">
                                    @foreach($limitsAll as $lSlug => $lVal)
                                        <li class="flex items-center gap-2 text-xs">
                                            <span class="size-1.5 rounded-full bg-amber-500 shrink-0"></span>
                                            <div class="flex-1 flex justify-between items-center gap-2 border-b border-dashed border-gray-100 dark:border-gray-700/50 pb-1.5">
                                                <span class="text-gray-600 dark:text-gray-400">{{ ResellerHelper::getQuotaTitle($lSlug) }}</span>
                                                <span class="font-black text-gray-900 dark:text-white">
                                                    {{ $lVal == -1 ? 'نامحدود' : ResellerHelper::toPersianDigits($lVal) . ' ' . ResellerHelper::getQuotaUnit($lSlug) }}
                                                </span>
                                            </div>
                                        </li>
                                    @endforeach
                                    @foreach($pkgModules as $slug)
                                        <li class="flex items-center gap-2 text-xs">
                                            <span class="size-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                            <div class="flex-1 text-gray-700 dark:text-gray-300 font-medium border-b border-dashed border-gray-100 dark:border-gray-700/50 pb-1.5">
                                                ماژول {{ ResellerHelper::getModuleTitle($slug) }}
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>

                            {{-- Price & select --}}
                            <div class="mt-auto pt-2 flex flex-col gap-3">
                                @if($isFree)
                                    <div @class(['w-full h-10 inline-flex items-center justify-center rounded-xl text-xs font-black', 'yk-btn-gold' => !$isSelected, 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' => $isSelected])>
                                        {{ $isSelected ? 'انتخاب شده' : 'انتخاب پکیج' }}
                                    </div>
                                    @if($pkg->getFinalSetupFeeAttribute() > 0)
                                        <div class="text-center text-xs font-bold text-amber-600 dark:text-amber-400">
                                            + {{ ResellerHelper::formatPrice($pkg->getFinalSetupFeeAttribute(), $currencyLabel) }} هزینه راه‌اندازی
                                        </div>
                                    @endif
                                @else
                                    @foreach($availablePeriods as $pKey => $pData)
                                        <div x-show="currentPeriod === '{{ $pKey }}'" x-cloak style="display: none;" class="flex flex-col gap-3">
                                            @if($pkg->isPeriodActive($pKey))
                                                @php
                                                    $pkgResellerId = $reseller?->id ?? $pkg->reseller_id;
                                                    $rawPriceForPeriod = ResellerHelper::roundPrice($pkg->getPriceForMonths($pData['months']), $pkgResellerId);
                                                    $finalPriceForPeriod = ResellerHelper::roundPrice($pkg->getFinalPriceForMonths($pData['months']), $pkgResellerId);
                                                    $hasPkgDiscount = $pkg->hasActiveDiscountForMonths($pData['months']) && $finalPriceForPeriod < $rawPriceForPeriod;
                                                @endphp
                                                <div class="px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between">
                                                    <span class="text-xs text-gray-400 font-bold">پرداخت {{ $pData['label'] }}:</span>
                                                    <div class="text-left">
                                                        @if($hasPkgDiscount)
                                                            <div class="text-xs text-gray-400 line-through tabular-nums">{{ ResellerHelper::toPersianDigits(number_format($rawPriceForPeriod)) }}</div>
                                                            <div class="text-sm font-black text-rose-600 dark:text-rose-400">
                                                                {{ ResellerHelper::toPersianDigits(number_format($finalPriceForPeriod)) }}
                                                                <span class="text-xs font-medium text-gray-400">{{ $currencyLabel }}</span>
                                                            </div>
                                                        @else
                                                            <span class="text-sm font-black text-indigo-600 dark:text-indigo-400">
                                                                {{ ResellerHelper::toPersianDigits(number_format($rawPriceForPeriod)) }}
                                                                <span class="text-xs font-medium text-gray-400">{{ $currencyLabel }}</span>
                                                            </span>
                                                        @endif
                                                    </div>
                                                </div>
                                                <div @class(['w-full h-10 inline-flex items-center justify-center rounded-xl text-xs font-black', 'yk-btn-gold' => !$isSelected, 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300' => $isSelected])>
                                                    {{ $isSelected ? 'انتخاب شده' : 'انتخاب پکیج' }}
                                                </div>
                                            @else
                                                <div class="w-full h-10 inline-flex items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-700/40 text-gray-400 dark:text-gray-500 text-xs font-black cursor-not-allowed">
                                                    فاقد دوره {{ $pData['label'] }}
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
@endif
