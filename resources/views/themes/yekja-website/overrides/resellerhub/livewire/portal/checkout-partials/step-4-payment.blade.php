@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Models\ResellerPackage;

    $isFreeAllowed = $isRegistrationWithoutPaymentAllowed ?? $this->isRegistrationWithoutPaymentAllowed();
    $isPackageFree = $isFreeAllowed;
    $currentMonths = ResellerPackage::resolveMonthFromPeriodKey($billingPeriod);
    $resellerId = $reseller?->id ?? $selectedPackage?->reseller_id;
    $rawPackagePrice = $isPackageFree ? 0 : ResellerHelper::roundPrice($selectedPackage->getPriceForMonths($currentMonths), $resellerId);
    $packagePrice = $isPackageFree ? 0 : ResellerHelper::roundPrice($selectedPackage->getFinalPriceForMonths($currentMonths), $resellerId);
    $packageSetupFee = $isPackageFree ? 0 : $selectedPackage->getFinalSetupFeeAttribute();
    $hasPkgDiscount = !$isPackageFree && ($selectedPackage->isSubscription() ? $selectedPackage->hasActiveDiscountForMonths($currentMonths) : $selectedPackage->hasActiveDiscount()) && $packagePrice < $rawPackagePrice;
    $wlFee = $this->getWhiteLabelFee($currentMonths);
    $rawTotal = $isPackageFree ? 0 : ($packagePrice + $packageSetupFee + $wlFee['total']);
    $totalPrice = $rawTotal > 0 ? ResellerHelper::roundPrice($rawTotal, $resellerId) : 0;
    $pkgPeriods = $packagePeriods ?? ($selectedPackage && method_exists($selectedPackage, 'getPackagePeriods') ? $selectedPackage->getPackagePeriods() : ($availablePeriods ?? []));
    $buyerName = $name ?: (auth()->user()?->name ?? '');
    $buyerMobile = $mobile ?: (auth()->user()?->mobile ?? '');

    // Pre-rendered totals for every billing period so the summary card can
    // swap amounts instantly on period change while Livewire syncs in background.
    $priceTotals = [];
    if (!$isPackageFree && !empty($pkgPeriods)) {
        foreach ($pkgPeriods as $ptKey => $ptData) {
            $ptMonths = (int)($ptData['months'] ?? ResellerPackage::resolveMonthFromPeriodKey($ptKey));
            $ptRaw = ResellerHelper::roundPrice($selectedPackage->getPriceForMonths($ptMonths), $resellerId);
            $ptFinal = ResellerHelper::roundPrice($selectedPackage->getFinalPriceForMonths($ptMonths), $resellerId);
            $ptHasDiscount = ($selectedPackage->isSubscription() ? $selectedPackage->hasActiveDiscountForMonths($ptMonths) : $selectedPackage->hasActiveDiscount()) && $ptFinal < $ptRaw;
            $ptWl = $this->getWhiteLabelFee($ptMonths);
            $ptSetup = $selectedPackage->getFinalSetupFeeAttribute();
            $ptTotal = ResellerHelper::roundPrice($ptFinal + $ptSetup + ($ptWl['total'] ?? 0), $resellerId);
            $priceTotals[(string) $ptKey] = [
                'hasDiscount' => $ptHasDiscount,
                'setup' => $ptSetup,
                'showWl' => $whiteLabelType === 'custom' && ($ptWl['total'] ?? 0) > 0,
                'rawHtml' => (string) $money($ptRaw),
                'discountHtml' => ResellerHelper::toPersianDigits(number_format($ptRaw - $ptFinal))
                    . '- <span class="text-[0.75em] font-medium">' . e($currencyLabel) . '</span>',
                'setupHtml' => (string) $money($ptSetup),
                'packageHtml' => $isPackageFree ? 'رایگان' : (string) $money($ptFinal),
                'wlHtml' => (string) $money($ptWl['total'] ?? 0),
                'totalHtml' => ($isPackageFree && $ptTotal <= 0) ? 'رایگان' : (string) $money($ptTotal),
            ];
        }
    }
    $firstPeriodKey = $priceTotals === [] ? '' : (string) array_key_first($priceTotals);

    $card = 'bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs';
    $cardHead = 'flex items-center gap-2 sm:px-6 sm:py-4 sm:border-b border-gray-100 dark:border-gray-700/50';
    $row = 'flex flex-wrap justify-between items-center gap-x-3 gap-y-1 py-3 border-b border-gray-100 dark:border-gray-700/50 last:border-0';
    $choice = 'relative flex cursor-pointer rounded-xl border p-3.5 transition-all';
    $choiceOn = 'border-indigo-500 ring-2 ring-indigo-500/20 bg-indigo-50/40 dark:bg-indigo-950/30';
    $choiceOff = 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 hover:border-indigo-300 dark:hover:border-indigo-700';
@endphp
<div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
    {{-- Order details & period --}}
    <div class="lg:col-span-7 space-y-4 sm:space-y-6">
        <div class="{{ $card }} p-4 sm:p-0 space-y-3 sm:space-y-0">
            <div class="{{ $cardHead }} justify-between">
                <div class="flex items-center gap-2">
                    <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">بررسی نهایی فاکتور و ایجاد سامانه</h3>
                </div>
                <button @click="cur = 1; $wire.set('step', 1)" wire:loading.attr="disabled" type="button"
                        class="ms-auto h-8 inline-flex items-center gap-1.5 px-3 rounded-lg text-xs font-bold bg-gray-100 hover:bg-gray-200 text-gray-600 dark:bg-gray-700/60 dark:hover:bg-gray-700 dark:text-gray-300 transition-colors cursor-pointer shrink-0">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>ویرایش اطلاعات</span>
                </button>
            </div>
            <div class="sm:px-6 sm:py-2 text-xs sm:text-sm">
                <div class="{{ $row }}">
                    <span class="text-gray-500 dark:text-gray-400">نام و نام خانوادگی:</span>
                    <span class="font-black text-gray-900 dark:text-white">{{ $buyerName ?: '—' }}</span>
                </div>
                <div class="{{ $row }}">
                    <span class="text-gray-500 dark:text-gray-400">شماره تلفن:</span>
                    <bdi dir="ltr" class="font-black text-gray-900 dark:text-white">{{ $buyerMobile ?: '—' }}</bdi>
                </div>
                <div class="{{ $row }}">
                    <span class="text-gray-500 dark:text-gray-400">پکیج انتخابی:</span>
                    <span class="font-black text-gray-900 dark:text-white">{{ $selectedPackage->name }}</span>
                </div>
            </div>
        </div>

        @if(!$isPackageFree && !empty($pkgPeriods))
            <div class="{{ $card }} p-4 sm:p-0 space-y-4 sm:space-y-0">
                <div class="{{ $cardHead }} justify-between">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">دوره تمدید و اشتراک</h3>
                    </div>
                    @if(count($pkgPeriods) > 4)
                        <x-ui.badge>{{ ResellerHelper::toPersianDigits(count($pkgPeriods)) }} دوره در دسترس</x-ui.badge>
                    @endif
                </div>
                @php
                    $periodKeys = array_keys($pkgPeriods);
                    $periodCount = count($periodKeys);
                    $selectedIdx = array_search($billingPeriod, $periodKeys, true);
                @endphp
                {{-- first 3 shown; the rest join the same grid (animated height) --}}
                <div class="sm:p-6 group/periods" wire:ignore.self data-all="{{ $selectedIdx !== false && $selectedIdx >= 3 ? 'true' : 'false' }}" :data-all="allPeriods ? 'true' : 'false'" x-data="{
                        allPeriods: {{ $selectedIdx !== false && $selectedIdx >= 3 ? 'true' : 'false' }},
                        selPeriod: $wire.entangle('billingPeriod'),
                        togglePeriods() {
                            const el = this.$refs.periodGrid, from = el.offsetHeight;
                            this.allPeriods = !this.allPeriods;
                            this.$nextTick(() => {
                                el.style.overflow = 'hidden';
                                el.animate([{ height: from + 'px' }, { height: el.offsetHeight + 'px' }], { duration: 300, easing: 'ease-in-out' })
                                  .onfinish = () => el.style.overflow = '';
                            });
                        }
                     }">
                    <div x-ref="periodGrid" wire:ignore class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 select-none">
                        @foreach($pkgPeriods as $pKey => $pData)
                            @php
                                $periodMonths = (int)($pData['months'] ?? ResellerPackage::resolveMonthFromPeriodKey($pKey));
                                $rawPkgPriceForPeriod = ResellerHelper::roundPrice((int)($pData['raw_price'] ?? $selectedPackage->getPriceForMonths($periodMonths)), $resellerId);
                                $finalPkgPriceForPeriod = ResellerHelper::roundPrice((int)($pData['final_price'] ?? $selectedPackage->getFinalPriceForMonths($periodMonths)), $resellerId);
                                $hasPeriodDiscount = !empty($pData['has_discount']) || ($selectedPackage->hasActiveDiscountForMonths($periodMonths) && $finalPkgPriceForPeriod < $rawPkgPriceForPeriod);
                                $wlForPeriod = $this->getWhiteLabelFee($periodMonths);
                                $periodSetupFee = $selectedPackage->getFinalSetupFeeAttribute();
                                $periodCombined = ResellerHelper::roundPrice($finalPkgPriceForPeriod + $periodSetupFee + $wlForPeriod['total'], $resellerId);
                                $periodDiscountPercent = (int)($pData['discount_percent'] ?? ($rawPkgPriceForPeriod > 0 ? round((($rawPkgPriceForPeriod - $finalPkgPriceForPeriod) / $rawPkgPriceForPeriod) * 100) : 0));
                            @endphp
                            <label class="{{ $choice }} {{ $loop->index >= 3 ? 'group-data-[all=false]/periods:hidden' : '' }}"
                                   :class="selPeriod === '{{ $pKey }}' ? @js($choiceOn) : @js($choiceOff)">
                                <input type="radio" x-model="selPeriod" value="{{ $pKey }}" class="sr-only" @change="$wire.set('billingPeriod', $event.target.value)">
                                <div class="flex flex-col items-center text-center w-full gap-0.5">
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">{{ $pData['label'] ?? ResellerHelper::durationLabel($periodMonths, true) }}</span>
                                    @if($hasPeriodDiscount)
                                        <div class="flex items-center justify-center gap-1.5">
                                            <span class="text-[11px] text-gray-400 line-through tabular-nums">{{ $money($rawPkgPriceForPeriod + $wlForPeriod['total']) }}</span>
                                            @if($periodDiscountPercent > 0)
                                                <x-ui.badge variant="rose" size="sm">{{ ResellerHelper::toPersianDigits($periodDiscountPercent) }}٪ تخفیف</x-ui.badge>
                                            @endif
                                        </div>
                                        <span class="text-xs font-black text-rose-600 dark:text-rose-400">{{ $money($periodCombined) }}</span>
                                    @else
                                        <span class="mt-1 text-xs font-black text-indigo-600 dark:text-indigo-400">{{ $money($periodCombined) }}</span>
                                    @endif
                                </div>
                            </label>
                        @endforeach
                    </div>
                    @if($periodCount > 3)
                        <button type="button" @click="togglePeriods()" :aria-expanded="allPeriods"
                                class="mt-3 w-full h-9 inline-flex items-center justify-center gap-1.5 rounded-xl text-xs font-bold bg-gray-50 hover:bg-gray-100 text-gray-600 dark:bg-gray-900/40 dark:hover:bg-gray-900/70 dark:text-gray-300 transition-colors cursor-pointer">
                            <span x-text="allPeriods ? 'نمایش کمتر' : 'نمایش بیشتر'">نمایش بیشتر</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="allPeriods && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    @endif
                </div>
            </div>
        @endif
    </div>

    {{-- Gateways, total & actions --}}
    <div class="lg:col-span-5 lg:sticky lg:top-6 self-start space-y-4 sm:space-y-6">
        @if(!$isPackageFree)
            <div class="{{ $card }} p-4 sm:p-0 space-y-4 sm:space-y-0">
                <div class="{{ $cardHead }}">
                    <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/></svg>
                    <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">درگاه پرداخت آنلاین</h3>
                </div>
                <div class="sm:p-6">
                    @if(!empty($availableGateways))
                        <div class="grid grid-cols-1 gap-2.5">
                            @foreach($availableGateways as $gKey => $gData)
                                <label class="{{ $choice }} items-center justify-between gap-3 {{ $selectedGateway === $gKey ? $choiceOn : $choiceOff }}">
                                    <input type="radio" wire:model.live="selectedGateway" value="{{ $gKey }}" class="sr-only">
                                    <div class="flex flex-col gap-1 text-right min-w-0">
                                        <span class="text-xs font-bold text-gray-900 dark:text-white">{{ $gData['name'] }}</span>
                                        <span class="text-xs text-gray-400 dark:text-gray-500">{{ $gData['description'] }}</span>
                                    </div>
                                    <span @class(['size-4 rounded-full border-2 flex items-center justify-center shrink-0', 'border-indigo-600 bg-indigo-600' => $selectedGateway === $gKey, 'border-gray-300 dark:border-gray-600' => $selectedGateway !== $gKey])>
                                        @if($selectedGateway === $gKey)<span class="size-1.5 rounded-full bg-white"></span>@endif
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        <div class="rounded-xl border border-amber-200/80 bg-amber-50 p-3.5 text-xs text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300 flex items-start gap-2">
                            <svg class="w-4 h-4 shrink-0 text-amber-500 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span class="font-bold">درگاه پرداخت آنلاینی در دسترس نیست</span>
                            <x-ui.info-tip title="درگاه پرداخت" text="در حال حاضر هیچ درگاه پرداخت آنلاینی با اطلاعات احراز هویت معتبر فعال نیست. لطفاً با مدیر سیستم تماس بگیرید."/>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        @if(!empty($priceTotals))
            <div class="{{ $card }} p-4 sm:p-6 space-y-2.5 text-xs"
                 x-data="{
                     sel: $wire.entangle('billingPeriod'),
                     totals: @js($priceTotals),
                     fb: @js($firstPeriodKey),
                     cur() { return this.totals[this.sel] || this.totals[this.fb] || {}; }
                 }">
                <div class="flex justify-between items-center text-gray-500 dark:text-gray-400" x-show="cur().hasDiscount" x-cloak>
                    <span>تعرفه مصوب پکیج:</span>
                    <span class="line-through text-gray-400 tabular-nums" x-html="cur().rawHtml"></span>
                </div>
                <div class="flex justify-between items-center text-rose-600 dark:text-rose-400 font-bold" x-show="cur().hasDiscount" x-cloak>
                    <span>تخفیف ویژه پکیج:</span>
                    <span x-html="cur().discountHtml"></span>
                </div>
                <div class="flex justify-between items-center text-amber-600 dark:text-amber-400" x-show="cur().setup > 0" x-cloak>
                    <span>هزینه راه‌اندازی اولیه پکیج:</span>
                    <span class="font-bold" x-html="cur().setupHtml"></span>
                </div>
                <div class="flex justify-between items-center text-gray-500 dark:text-gray-400" x-show="cur().showWl" x-cloak>
                    <span>هزینه نهایی پکیج نرم‌افزاری:</span>
                    <span class="font-bold text-gray-800 dark:text-gray-200" x-html="cur().packageHtml"></span>
                </div>
                <div class="flex justify-between items-center text-gray-500 dark:text-gray-400" x-show="cur().showWl" x-cloak>
                    <span>هزینه ظاهر اختصاصی:</span>
                    <span class="font-bold text-gray-800 dark:text-gray-200" x-html="cur().wlHtml"></span>
                </div>
                <div class="flex justify-between items-center" :class="(cur().hasDiscount || cur().setup > 0 || cur().showWl) ? 'pt-3 border-t border-gray-100 dark:border-gray-700/50' : ''">
                    <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">مبلغ کل قابل پرداخت:</span>
                    <span class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white" x-html="cur().totalHtml">{{ $isPackageFree && $totalPrice <= 0 ? 'رایگان' : $money($totalPrice) }}</span>
                </div>
            </div>
        @else
            <div class="{{ $card }} p-4 sm:p-6 space-y-2.5 text-xs">
                @if($hasPkgDiscount)
                    <div class="flex justify-between items-center text-gray-500 dark:text-gray-400">
                        <span>تعرفه مصوب پکیج:</span>
                        <span class="line-through text-gray-400 tabular-nums">{{ $money($rawPackagePrice) }}</span>
                    </div>
                    <div class="flex justify-between items-center text-rose-600 dark:text-rose-400 font-bold">
                        <span>تخفیف ویژه پکیج:</span>
                        <span>{{ ResellerHelper::toPersianDigits(number_format($rawPackagePrice - $packagePrice)) }}- <span class="text-[0.75em] font-medium">{{ $currencyLabel }}</span></span>
                    </div>
                @endif
                @if($packageSetupFee > 0)
                    <div class="flex justify-between items-center text-amber-600 dark:text-amber-400">
                        <span>هزینه راه‌اندازی اولیه پکیج:</span>
                        <span class="font-bold">{{ $money($packageSetupFee) }}</span>
                    </div>
                @endif
                @if($whiteLabelType === 'custom' && ($wlFee['total'] ?? 0) > 0)
                    <div class="flex justify-between items-center text-gray-500 dark:text-gray-400">
                        <span>هزینه نهایی پکیج نرم‌افزاری:</span>
                        <span class="font-bold text-gray-800 dark:text-gray-200">{{ $isPackageFree ? 'رایگان' : $money($packagePrice) }}</span>
                    </div>
                    <div class="flex justify-between items-center text-gray-500 dark:text-gray-400">
                        <span>هزینه ظاهر اختصاصی:</span>
                        <span class="font-bold text-gray-800 dark:text-gray-200">{{ $money($wlFee['total']) }}</span>
                    </div>
                @endif
                <div @class(['flex justify-between items-center', 'pt-3 border-t border-gray-100 dark:border-gray-700/50' => $hasPkgDiscount || $packageSetupFee > 0 || ($whiteLabelType === 'custom' && ($wlFee['total'] ?? 0) > 0)])>
                    <span class="text-xs sm:text-sm font-bold text-gray-900 dark:text-white">مبلغ کل قابل پرداخت:</span>
                    <span class="text-xl sm:text-2xl font-black text-gray-900 dark:text-white">
                        {{ $isPackageFree && $totalPrice <= 0 ? 'رایگان' : $money($totalPrice) }}
                    </span>
                </div>
            </div>
        @endif

        @error('payment')
            <div class="rounded-xl bg-red-50 dark:bg-red-950/40 p-3 text-xs font-bold text-red-600 dark:text-red-400 border border-red-200/80 dark:border-red-800/60">{{ $message }}</div>
        @enderror

        <div class="flex flex-col gap-3">
            @if(!$isPackageFree && $totalPrice > 0)
                @if(!empty($availableGateways))
                    <button wire:click="pay" wire:loading.attr="disabled" type="button"
                            class="yk-btn-gold h-12 w-full inline-flex items-center justify-center gap-2 rounded-xl text-sm font-black transition-all active:scale-[0.99] disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                        <span wire:loading.remove wire:target="pay">پرداخت امن با {{ ResellerHelper::getGatewayName($selectedGateway) }} و راه‌اندازی سامانه</span>
                        <span wire:loading.flex wire:target="pay" class="items-center gap-2">
                            <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                            در حال اتصال به درگاه پرداخت...
                        </span>
                    </button>
                @else
                    <button disabled type="button"
                            class="h-12 w-full inline-flex items-center justify-center rounded-xl bg-gray-100 dark:bg-gray-700/40 text-xs sm:text-sm font-bold text-gray-500 dark:text-gray-400 cursor-not-allowed">
                        امکان پرداخت آنلاین وجود ندارد (درگاه فعال نیست)
                    </button>
                @endif
            @else
                <button wire:click="registerFree" wire:loading.attr="disabled" type="button"
                        class="yk-btn-gold h-12 w-full inline-flex items-center justify-center gap-2 rounded-xl text-sm font-black transition-all active:scale-[0.99] disabled:opacity-60 disabled:cursor-not-allowed cursor-pointer">
                    <span wire:loading.remove wire:target="registerFree, payLater">ایجاد و راه‌اندازی رایگان سامانه</span>
                    <span wire:loading.flex wire:target="registerFree, payLater" class="items-center gap-2">
                        <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                        در حال ساخت سامانه شما...
                    </span>
                </button>
            @endif

            <button @click="cur = 1; $wire.set('step', 1)" wire:loading.attr="disabled" type="button"
                    class="h-10 w-full inline-flex items-center justify-center gap-1.5 rounded-xl text-xs font-black bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700/60 dark:hover:bg-gray-700 dark:text-gray-200 transition-colors cursor-pointer">
                انصراف و بازگشت به مرحله قبل
            </button>
        </div>
    </div>
</div>
