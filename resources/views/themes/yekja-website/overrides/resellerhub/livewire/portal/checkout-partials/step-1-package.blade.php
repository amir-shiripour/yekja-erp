@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Models\ResellerPackage;

    $btnSec = 'h-9 inline-flex items-center justify-center gap-1.5 px-3.5 rounded-xl text-xs font-bold bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700/60 dark:hover:bg-gray-700 dark:text-gray-200 transition-colors cursor-pointer shrink-0';
@endphp
<div x-data="{ pkgOpen: $wire.entangle('showPackageSelector') }" x-init="$watch('pkgOpen', v => { if (!v) $wire.$commit() })">
{{-- Case 1: Package is Already Selected -> Summary Card --}}
@if($selectedPackage)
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
    <div class="relative bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6">
        <div class="flex items-start sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4 min-w-0 flex-1">
                <div class="min-w-0 w-full space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:flex-wrap max-sm:pe-32">
                        <h3 class="text-base sm:text-lg font-black text-gray-900 dark:text-white truncate">{{ $selectedPackage->name }}</h3>
                        <div class="flex items-center gap-2 flex-wrap">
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
                                    {{ ResellerHelper::toPersianDigits(number_format($selectedPackage->discount_value)) }} <span class="text-[0.8em] font-medium">{{ $currencyLabel }}</span> تخفیف
                                @endif
                            </x-ui.badge>
                        @endif
                        </div>
                    </div>
                    <div class="flex items-center gap-2.5 text-xs text-gray-500 dark:text-gray-400 flex-wrap">
                        @if(!$isFree)
                            <span>{{ __('resellerhub::messages.portal.checkout.billing_cycle') }} <strong class="text-gray-800 dark:text-gray-200">{{ $selectedPackage->isOneTime() ? \Modules\ResellerHub\App\Enums\BillingCycle::LIFETIME->label() : ($availablePeriods[$billingPeriod]['label'] ?? 'ماهانه') }}</strong></span>
                            <span class="basis-full h-0 sm:hidden"></span>
                            <span class="size-1 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                        @endif
                        @if($isFree)
                            <span class="font-bold text-emerald-600 dark:text-emerald-400">رایگان</span>
                            @if($selectedPackage->getFinalSetupFeeAttribute() > 0)
                                <span class="size-1 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                                <span class="font-bold text-amber-600 dark:text-amber-400">+ {{ $money($selectedPackage->getFinalSetupFeeAttribute()) }} راه‌اندازی</span>
                            @endif
                        @elseif($hasDiscount)
                            <span class="inline-flex items-center gap-1.5">
                                <span class="text-gray-400 line-through tabular-nums">{{ $money($rawPrice) }}</span>
                                <span class="font-bold text-rose-600 dark:text-rose-400">{{ $money($currentPrice) }}</span>
                                @if($selectedPackage->discount_expires_at)
                                    <span class="text-amber-600 dark:text-amber-400 font-bold">(مهلت: تا {{ $selectedPackage->discount_expires_at_jalali }})</span>
                                @endif
                            </span>
                        @else
                            <span class="font-bold text-indigo-600 dark:text-indigo-400">{{ $money($currentPrice) }}</span>
                        @endif
                        <span class="size-1 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                        <span>{{ ResellerHelper::toPersianDigits(count($pkgModules)) }} ماژول</span>
                        <span class="size-1 rounded-full bg-gray-300 dark:bg-gray-600"></span>
                        <span>{{ ResellerHelper::toPersianDigits(count($pkgFeats)) }} قابلیت</span>
                    </div>
                </div>
            </div>

            <button @click="pkgOpen = !pkgOpen" type="button" class="{{ $btnSec }} max-sm:absolute max-sm:top-4 max-sm:left-4">
                <svg class="w-3.5 h-3.5 transition-transform duration-300" :class="pkgOpen && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>تغییر پکیج</span>
            </button>
        </div>
    </div>
@endif
    {{-- Case 2: Packages Grid --}}
    <div class="grid transition-[grid-template-rows,opacity] duration-300 ease-in-out{{ $selectedPackage ? '' : ' grid-rows-[1fr] opacity-100' }}"
         @if($selectedPackage) x-cloak wire:ignore.self :class="pkgOpen ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'" @endif>
        <div class="min-h-0 overflow-hidden">
    <div @class(['pt-4 sm:pt-6' => $selectedPackage])>
    @php
        $paidPackages = collect($packages)->reject(fn ($p) => $p->isFree());
        $periodOptions = collect($availablePeriods ?? [])
            ->filter(fn ($p, $k) => $paidPackages->isEmpty() || $paidPackages->contains(fn ($pkg) => $pkg->isPeriodActive($k)))
            ->map(fn ($p, $k) => ['value' => $k, 'label' => $p['label']])->values()->all();
        // desktop segment: 6 inline, the rest in a "more" dropdown — only when that leaves 2+ in the dropdown
        $inlineCount = count($periodOptions) - 6 >= 2 ? 6 : count($periodOptions);
        $inlinePeriods = array_slice($periodOptions, 0, $inlineCount);
        $morePeriods = array_slice($periodOptions, $inlineCount);
        // packages paid once are sold under their own «مادام‌العمر» choice, always in sight at the end
        $lifetime = \Modules\ResellerHub\App\Enums\BillingCycle::LIFETIME;
        $lifetimeKey = $lifetime->periodKey();
        if ($hasLifetime = $paidPackages->contains(fn ($p) => $p->isOneTime())) {
            $periodOptions[] = ['value' => $lifetimeKey, 'label' => $lifetime->label()];
        }
        $startPeriod = $selectedPackage?->isOneTime() && !$selectedPackage->isFree() ? $lifetimeKey : $billingPeriod;
        // client-side cap (first 3 matching cards): the list is small and already rendered, so paging it via Livewire would cost more than it saves
        // selected package always leads, so it is never hidden behind "show more"
        $gridPackages = collect($packages)->sortBy(fn ($p) => $p->id === $selectedPackageId ? 0 : 1)->values();
        $pkgPeriodList = $gridPackages->map(fn ($p) => [$p->id, $p->isFree() ? null : ($p->isOneTime() ? [$lifetimeKey] : collect(array_keys($availablePeriods ?? []))->filter(fn ($k) => $p->isPeriodActive($k))->values()->all())])->values()->all();
        $segBtn = 'relative px-3 py-1.5 text-xs min-h-[34px] rounded-lg transition-all duration-150 flex items-center justify-center gap-1.5 cursor-pointer leading-none whitespace-nowrap';
        $segOn = 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-xs font-black';
        $segOff = 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 hover:bg-gray-200/50 dark:hover:bg-gray-700/40 font-bold';
    @endphp
    <div class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-0 space-y-5 sm:space-y-0"
         x-data="{
            currentPeriod: @js($startPeriod),
            init() {
                const keys = @js(array_column($periodOptions, 'value'));
                {{-- the server knows monthly periods only; a package paid once doesn't need one --}}
                this.$watch('currentPeriod', key => { if (key !== @js($lifetimeKey)) this.$wire.billingPeriod = key; });
                this.$watch('$wire.billingPeriod', key => { if (this.currentPeriod !== @js($lifetimeKey)) this.currentPeriod = key; });
                if (keys.length && !keys.includes(this.currentPeriod)) this.currentPeriod = keys[0];
            },
            allPkgs: false,
            pkgPeriods: @js($pkgPeriodList),
            {{-- ids (in display order) of the cards that offer the chosen period; free packages always match --}}
            matchIds() { return this.pkgPeriods.filter(([id, keys]) => keys === null || keys.includes(this.currentPeriod)).map(([id]) => id) },
            pkgShown(id) { const i = this.matchIds().indexOf(id); return i !== -1 && (this.allPkgs || i < 3) },
            togglePkgs() {
                const el = this.$refs.pkgGrid, from = el.offsetHeight;
                this.allPkgs = !this.allPkgs;
                this.$nextTick(() => {
                    el.style.overflow = 'hidden';
                    el.animate([{ height: from + 'px' }, { height: el.offsetHeight + 'px' }], { duration: 350, easing: 'ease-in-out' })
                      .onfinish = () => el.style.overflow = '';
                    if (!this.allPkgs) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            }
         }">
        <div class="flex flex-wrap items-center justify-between gap-3 sm:px-6 sm:py-4 sm:border-b border-gray-100 dark:border-gray-700/50">
            <div class="flex items-center gap-2 min-w-0">
                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
                <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">انتخاب پکیج نرم‌افزار CRM</h3>
                <x-ui.info-tip title="انتخاب پکیج" text="پکیج متناسب با نیاز کسب‌وکار خود را انتخاب کرده و ادامه دهید." :float="true"/>
            </div>
            @if($selectedPackageId)
                <button @click="pkgOpen = false" type="button" class="{{ $btnSec }} ms-auto">
                    <span>بستن و ادامه با پکیج فعلی</span>
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            @endif
        </div>

        <div class="sm:p-6 space-y-6">
            @if(!empty($periodOptions))
                <div class="hidden sm:flex justify-center" wire:ignore>
                    <div class="inline-flex items-center flex-wrap justify-center p-1 rounded-xl bg-gray-100/90 dark:bg-gray-800/90 border border-gray-200/60 dark:border-gray-700/60 gap-1 select-none" role="radiogroup">
                        @foreach($inlinePeriods as $opt)
                            <button type="button" role="radio" @click="currentPeriod = @js($opt['value'])"
                                    :aria-checked="currentPeriod === @js($opt['value'])"
                                    :class="currentPeriod === @js($opt['value']) ? @js($segOn) : @js($segOff)"
                                    class="{{ $segBtn }}">{{ $opt['label'] }}</button>
                        @endforeach
                        @if(!empty($morePeriods))
                            @php $moreMap = collect($morePeriods)->pluck('label', 'value'); @endphp
                            <div class="relative" x-data="{ moreOpen: false, labels: @js($moreMap) }" @click.outside="moreOpen = false" @keydown.escape.window="moreOpen = false">
                                <button type="button" @click="moreOpen = !moreOpen" :aria-expanded="moreOpen"
                                        :class="labels[currentPeriod] ? @js($segOn) : @js($segOff)" class="{{ $segBtn }}">
                                    <span x-text="labels[currentPeriod] || 'بیشتر'">بیشتر</span>
                                    <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="moreOpen && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </button>
                                <div x-show="moreOpen" x-transition.origin.top.left x-cloak
                                     class="absolute left-0 top-full mt-2 z-30 min-w-40 p-1 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 shadow-lg">
                                    @foreach($morePeriods as $opt)
                                        <button type="button" @click="currentPeriod = @js($opt['value']); moreOpen = false"
                                                :class="currentPeriod === @js($opt['value']) ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300 font-black' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/50 font-bold'"
                                                class="w-full text-right px-3 py-2 rounded-lg text-xs transition-colors cursor-pointer whitespace-nowrap">{{ $opt['label'] }}</button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        @if($hasLifetime)
                            <button type="button" role="radio" @click="currentPeriod = @js($lifetimeKey)" :aria-checked="currentPeriod === @js($lifetimeKey)"
                                    :class="currentPeriod === @js($lifetimeKey) ? @js($segOn) : @js($segOff)" class="{{ $segBtn }}">{{ $lifetime->label() }}</button>
                        @endif
                    </div>
                </div>
                <div class="sm:hidden" wire:ignore>
                    <x-ui.select x-model="currentPeriod" :options="$periodOptions" :value="$startPeriod" :searchable="false" :clearable="false"/>
                </div>
            @endif

            <div x-ref="pkgGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6 items-stretch scroll-mt-6">
                @foreach($gridPackages as $pkg)
                    @php
                        $pkgModules = is_array($pkg->modules) ? $pkg->modules : [];
                        $limitsAll = is_array($pkg->limits ?? null) ? $pkg->limits : [];
                        $rawFeats = is_array($pkg->features) ? $pkg->features : [];
                        $pkgFeats = ResellerHelper::filterCommercialFeatures($rawFeats);
                        $isFree = $pkg->isFree();
                        $isSelected = $selectedPackageId === $pkg->id;
                    @endphp

                    <div wire:click="selectPackage({{ $pkg->id }})"
                         @if($selectedPackage) @click="pkgOpen = false" @endif
                         x-show="pkgShown({{ $pkg->id }})"
                         @class([
                             'group flex flex-col cursor-pointer transition-all rounded-2xl bg-white dark:bg-gray-800 border p-5 relative',
                             'border-indigo-500 ring-2 ring-indigo-500/20 shadow-sm' => $isSelected,
                             'border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700 hover:shadow-sm' => !$isSelected,
                         ])>

                        @if($pkg->hasActiveDiscount() && !$isFree)
                            <div class="yk-ribbon" dir="ltr">
                                <span>
                                    @if($pkg->discount_type === 'percentage')
                                        -{{ ResellerHelper::toPersianDigits($pkg->discount_value) }}٪
                                    @else
                                        -{{ ResellerHelper::toPersianDigits(number_format($pkg->discount_value)) }}
                                    @endif
                                </span>
                            </div>
                        @endif
                        @if($isSelected)
                            <div class="absolute -top-2.5 {{ $pkg->hasActiveDiscount() && !$isFree ? '-right-2.5' : '-left-2.5' }} size-6 rounded-full bg-indigo-600 text-white flex items-center justify-center shadow-sm">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            </div>
                        @endif

                        <div class="grow flex flex-col gap-5 h-full">
                            <div class="flex gap-4">
                                <div class="grow min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h3 class="text-base font-black text-gray-900 dark:text-white truncate" title="{{ $pkg->name }}">{{ $pkg->name }}</h3>
                                        @if($isFree)
                                            <x-ui.badge variant="emerald">رایگان</x-ui.badge>
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2 leading-relaxed">{{ $pkg->description }}</div>
                                </div>
                            </div>

                            {{-- Metrics --}}
                            <div class="flex items-center gap-3">
                                <div class="flex-1 flex items-start gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                                    <span class="text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                                    </span>
                                    <div class="leading-tight">
                                        <div class="text-sm font-black text-gray-900 dark:text-white">{{ ResellerHelper::toPersianDigits(count($pkgModules)) }}</div>
                                        <div class="text-xs text-gray-400 font-bold">ماژول</div>
                                    </div>
                                </div>
                                <div class="flex-1 flex items-start gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                                    <span class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </span>
                                    <div class="leading-tight">
                                        <div class="text-sm font-black text-gray-900 dark:text-white">{{ ResellerHelper::toPersianDigits(count($pkgFeats)) }}</div>
                                        <div class="text-xs text-gray-400 font-bold">قابلیت</div>
                                    </div>
                                </div>
                            </div>

                            {{-- Quotas & modules: first 5, the rest behind a chevron --}}
                            @php
                                $featItems = [];
                                foreach ($limitsAll as $lSlug => $lVal) {
                                    $featItems[] = ['dot' => 'bg-amber-500', 'title' => ResellerHelper::getQuotaTitle($lSlug), 'value' => $lVal == -1 ? 'نامحدود' : ResellerHelper::toPersianDigits($lVal) . ' ' . ResellerHelper::getQuotaUnit($lSlug)];
                                }
                                foreach ($pkgModules as $slug) {
                                    $featItems[] = ['dot' => 'bg-emerald-500', 'title' => 'ماژول ' . ResellerHelper::getModuleTitle($slug), 'value' => null];
                                }
                                $featChunks = [array_slice($featItems, 0, 5), array_slice($featItems, 5)];
                            @endphp
                            <div class="flex-1 border-t border-gray-100 dark:border-gray-700/50 pt-4" x-data="{ moreFeats: false }">
                                <div class="text-xs font-bold text-gray-900 dark:text-white mb-3">امکانات پکیج:</div>
                                @foreach($featChunks as $chunkIdx => $chunk)
                                    @continue(empty($chunk))
                                    <div @if($chunkIdx === 1) x-show="moreFeats" x-collapse x-cloak wire:ignore.self @endif>
                                        <ul @class(['space-y-2.5', 'pt-2.5' => $chunkIdx === 1])>
                                            @foreach($chunk as $item)
                                                <li class="flex items-start gap-2 text-xs leading-5 border-b border-dashed border-gray-100 dark:border-gray-700/50 pb-1.5">
                                                    <span class="size-1.5 rounded-full {{ $item['dot'] }} shrink-0 mt-[7px]"></span>
                                                    <div class="flex-1 min-w-0 flex flex-wrap justify-between gap-2">
                                                        <span @class(['text-gray-600 dark:text-gray-400' => $item['value'] !== null, 'text-gray-700 dark:text-gray-300 font-medium' => $item['value'] === null])>{{ $item['title'] }}</span>
                                                        @if($item['value'] !== null)
                                                            <span class="text-left grow font-bold text-gray-900 dark:text-white [overflow-wrap:anywhere]">{{ $item['value'] }}</span>
                                                        @endif
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                                @if(count($featItems) > 5)
                                    <button type="button" @click.stop="moreFeats = !moreFeats" :aria-expanded="moreFeats"
                                            :aria-label="moreFeats ? 'نمایش کمتر' : 'نمایش بیشتر'"
                                            class="mt-2.5 w-full h-7 inline-flex items-center justify-center rounded-lg bg-gray-50 hover:bg-gray-100 dark:bg-gray-900/40 dark:hover:bg-gray-900/70 text-gray-500 dark:text-gray-400 transition-colors cursor-pointer">
                                        <svg class="w-4 h-4 transition-transform duration-300" :class="moreFeats && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                @endif
                            </div>

                            {{-- Price & select --}}
                            <div class="mt-auto pt-2 flex flex-col gap-3">
                                @if($isFree)
                                    @if($pkg->getFinalSetupFeeAttribute() > 0)
                                        <div class="text-center text-xs font-bold text-amber-600 dark:text-amber-400">
                                            + {{ $money($pkg->getFinalSetupFeeAttribute()) }} هزینه راه‌اندازی
                                        </div>
                                    @endif
                                    <div @class(['w-full h-10 inline-flex items-center justify-center rounded-xl text-xs font-black', 'yk-btn-gold' => !$isSelected, 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' => $isSelected])>
                                        {{ $isSelected ? 'انتخاب شده' : 'انتخاب پکیج' }}
                                    </div>
                                @else
                                    @foreach($pkg->isOneTime() ? [$lifetimeKey => ['months' => 0, 'label' => $lifetime->label()]] : $availablePeriods as $pKey => $pData)
                                        <div x-show="currentPeriod === '{{ $pKey }}'" x-cloak style="display: none;" class="flex flex-col gap-3">
                                            @if($pkg->isOneTime() || $pkg->isPeriodActive($pKey))
                                                @php
                                                    $pkgResellerId = $reseller?->id ?? $pkg->reseller_id;
                                                    $rawPriceForPeriod = ResellerHelper::roundPrice($pkg->getPriceForMonths($pData['months']), $pkgResellerId);
                                                    $finalPriceForPeriod = ResellerHelper::roundPrice($pkg->getFinalPriceForMonths($pData['months']), $pkgResellerId);
                                                    $hasPkgDiscount = ($pkg->isOneTime() ? $pkg->hasActiveDiscount() : $pkg->hasActiveDiscountForMonths($pData['months'])) && $finalPriceForPeriod < $rawPriceForPeriod;
                                                @endphp
                                                <div class="px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 flex items-center justify-between">
                                                    <span class="text-xs text-gray-400 font-bold">پرداخت {{ $pData['label'] }}:</span>
                                                    <div class="text-left">
                                                        @if($hasPkgDiscount)
                                                            <div class="text-xs text-gray-400 line-through tabular-nums">{{ ResellerHelper::toPersianDigits(number_format($rawPriceForPeriod)) }}</div>
                                                            <div class="text-sm font-black text-rose-600 dark:text-rose-400">
                                                                {{ ResellerHelper::toPersianDigits(number_format($finalPriceForPeriod)) }}
                                                                <span class="text-[10px] font-medium text-gray-400">{{ $currencyLabel }}</span>
                                                            </div>
                                                        @else
                                                            <span class="text-sm font-black text-indigo-600 dark:text-indigo-400">
                                                                {{ ResellerHelper::toPersianDigits(number_format($rawPriceForPeriod)) }}
                                                                <span class="text-[10px] font-medium text-gray-400">{{ $currencyLabel }}</span>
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
            <div class="flex justify-center" x-show="matchIds().length > 3">
                <button type="button" @click="togglePkgs()" :aria-expanded="allPkgs"
                        class="h-11 inline-flex items-center justify-center gap-2 px-6 rounded-xl border border-gray-300 dark:border-gray-600 bg-transparent text-sm font-bold text-gray-900 dark:text-white hover:bg-gray-50 hover:border-gray-900 dark:hover:bg-gray-700/40 dark:hover:border-gray-300 transition-colors active:scale-[0.98] cursor-pointer">
                    <span x-text="allPkgs ? 'نمایش کمتر' : 'نمایش بیشتر (' + (matchIds().length - 3).toLocaleString('fa-IR') + ')'">نمایش بیشتر</span>
                    <svg class="w-4 h-4 transition-transform duration-300" :class="allPkgs && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
            </div>
        </div>
    </div>
    </div>
        </div>
    </div>

    @if($selectedPackage && auth()->check())
        <div class="flex justify-end pt-4">
            <button wire:click="nextStep" type="button" wire:loading.attr="disabled"
                    class="yk-btn-gold h-11 inline-flex items-center justify-center gap-2 px-6 rounded-xl text-sm font-black transition-all active:scale-95 cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed whitespace-nowrap w-full sm:w-auto">
                <span wire:loading.remove wire:target="nextStep">ادامه و مشاهده فاکتور</span>
                <svg wire:loading.remove wire:target="nextStep" class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                <span wire:loading.flex wire:target="nextStep" class="items-center gap-2">
                    <svg class="animate-spin h-4 w-4" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path></svg>
                    در حال پردازش...
                </span>
            </button>
        </div>
    @endif
</div>
