@php
    use Modules\ResellerHub\App\Enums\BillingCycle;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Models\ResellerSetting;
@endphp
{{-- only for a tenant without a package, so no card is ever the current one. The cards are the ones of the profile's upgrade page. --}}
@php
    $pkgCurrency = ResellerSetting::getCurrencyLabelForReseller($tenant->reseller_id);
    $paidPackages = $packages->reject(fn ($p) => $p->isFree());
    $periodOptions = collect($availablePeriods ?? [])
        ->filter(fn ($p, $k) => $paidPackages->isEmpty() || $paidPackages->contains(fn ($pkg) => $pkg->isPeriodActive($k)))
        ->map(fn ($p, $k) => ['value' => $k, 'label' => $p['label']])->values()->all();
    // packages paid once are sold under their own «مادام‌العمر» choice
    // packages paid once are sold under their own «مادام‌العمر» choice, always in sight at the end
    $hasLifetime = $paidPackages->contains(fn ($p) => $p->isOneTime());
    // desktop: 6 periods inline (5 next to lifetime), the rest in a "more" menu when that leaves 2+ for it
    $inlineMax = $hasLifetime ? 5 : 6;
    $inlineCount = count($periodOptions) - $inlineMax >= 2 ? $inlineMax : count($periodOptions);
    $inlinePeriods = array_slice($periodOptions, 0, $inlineCount);
    $morePeriods = array_slice($periodOptions, $inlineCount);
    $lifetime = BillingCycle::LIFETIME;
    $lifetimeKey = $lifetime->periodKey();
    if ($hasLifetime) {
        $periodOptions[] = ['value' => $lifetimeKey, 'label' => $lifetime->label()];
    }
    // package id => contents of the features window (same list as the profile's upgrade page)
    $featureMap = $packages->mapWithKeys(function ($p) {
        $features = ResellerHelper::filterCommercialFeatures(is_array($p->features) ? $p->features : []);

        return [$p->id => ['name' => $p->name, 'featureCount' => count($features), 'items' => [
            ...collect(is_array($p->limits) ? $p->limits : [])->map(fn ($v, $slug) => [ResellerHelper::getQuotaTitle($slug), $v == -1 || $v === 0 ? 'نامحدود' : trim(ResellerHelper::toPersianDigits($v) . ' ' . ResellerHelper::getQuotaUnit($slug))])->values(),
            ...array_map(fn ($slug) => ['ماژول ' . ResellerHelper::getModuleTitle($slug), null], array_values(is_array($p->modules) ? $p->modules : [])),
            ...array_map(fn ($slug) => [ResellerHelper::getFeatureTitle($slug), null], array_values($features)),
        ]]];
    })->all();
    // [id, null for a free package | {period: [final, before discount, months, percent saved over 12 single months]}]
    $pkgPrices = $packages->values()->map(fn ($p) => [$p->id, $p->isFree() ? null : (object) collect($p->isOneTime() ? [$lifetimeKey => ['months' => 0]] : ($availablePeriods ?? []))
        ->filter(fn ($d, $k) => $p->isOneTime() || $p->isPeriodActive($k))
        ->map(function ($d) use ($p) {
            $raw = $p->getPriceForMonths($d['months']);
            $final = $p->getFinalPriceForMonths($d['months']);
            $discounted = ($p->isSubscription() ? $p->hasActiveDiscountForMonths($d['months']) : $p->hasActiveDiscount()) && $final < $raw;
            $year = $d['months'] === 12 ? (int) $p->getPriceForMonths(1) * 12 : 0;

            return [$discounted ? $final : $raw, $raw, $d['months'], $year > $final ? (int) round(($year - $final) / $year * 100) : 0];
        })->all()])->all();
    $segBtn = 'relative px-3 py-1.5 text-xs min-h-[34px] rounded-lg transition-all duration-150 flex items-center justify-center gap-1.5 cursor-pointer leading-none whitespace-nowrap';
    $segOn = 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-xs font-black';
    $segOff = 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 hover:bg-gray-200/50 dark:hover:bg-gray-700/40 font-bold';
@endphp

<div id="tour-packages" class="space-y-6"
     x-data="{
        currentPeriod: $wire.selectedPeriod,
        periodLabels: @js((object) collect($periodOptions)->pluck('label', 'value')->all()),
        allPkgs: false,
        prices: new Map(@js($pkgPrices)),
        featuresOpen: false, features: null,
        init() {
            const keys = @js(array_column($periodOptions, 'value'));
            {{-- the server knows monthly periods only; a package paid once doesn't need one --}}
            this.$watch('currentPeriod', key => { if (key !== @js($lifetimeKey)) this.$wire.selectedPeriod = key; });
            if (keys.length && !keys.includes(this.currentPeriod)) this.currentPeriod = keys[0];
        },
        showFeatures(id) { this.features = @js((object) $featureMap)[id]; this.featuresOpen = true; },
        {{-- packages (in display order) that offer the chosen period; free ones always match --}}
        get shownIds() {
            const ids = [...this.prices].filter(([, p]) => p === null || p[this.currentPeriod]).map(([id]) => id);
            return { total: ids.length, visible: new Set(this.allPkgs ? ids : ids.slice(0, 3)) };
        },
        price(id) { return this.prices.get(id)?.[this.currentPeriod] || [0, 0, 1, 0]; },
        offPercent(id) { const [final, raw] = this.price(id); return final < raw ? Math.max(1, Math.round((raw - final) / raw * 100)) : 0; },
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
    {{-- the renewal limit has its own window; only the other refusals are shown here --}}
    @if (in_array($errors->first('package'), [__('resellerhub::messages.onboarding.errors.package_invalid'), __('resellerhub::messages.onboarding.errors.reseller_not_found')], true))
        <x-ui.alert variant="error" data-invalid>{{ $errors->first('package') }}</x-ui.alert>
    @endif

    @if ($packages->isEmpty())
        <x-ui.empty-state title="پکیجی تعریف نشده است." :description="false"/>
    @else
        @if (count($periodOptions) > 1)
            <div class="hidden sm:flex justify-end" wire:ignore>
                <div class="inline-flex items-center flex-wrap justify-center p-1 rounded-xl bg-gray-100/90 dark:bg-gray-900/60 border border-gray-200/60 dark:border-gray-700/60 gap-1 select-none" role="radiogroup" aria-label="دوره پرداخت">
                    @foreach($inlinePeriods as $opt)
                        <button type="button" role="radio" @click="currentPeriod = @js($opt['value'])"
                                :aria-checked="currentPeriod === @js($opt['value'])"
                                :class="currentPeriod === @js($opt['value']) ? @js($segOn) : @js($segOff)"
                                class="{{ $segBtn }}">{{ $opt['label'] }}</button>
                    @endforeach
                    @if(!empty($morePeriods))
                        <div class="relative" x-data="{ moreOpen: false, labels: @js(collect($morePeriods)->pluck('label', 'value')) }" @click.outside="moreOpen = false" @keydown.escape.window="moreOpen = false">
                            <button type="button" @click="moreOpen = !moreOpen" :aria-expanded="moreOpen"
                                    :class="labels[currentPeriod] ? @js($segOn) : @js($segOff)" class="{{ $segBtn }}">
                                <span x-text="labels[currentPeriod] || 'بیشتر'">بیشتر</span>
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="moreOpen && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>
                            <div x-show="moreOpen" x-transition.origin.top.left x-cloak
                                 class="absolute left-0 top-full mt-2 z-30 min-w-40 max-h-64 overflow-y-auto scrollbar-thin p-1 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 shadow-lg">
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
                <x-ui.select size="lg" x-model="currentPeriod" :options="$periodOptions" :value="$selectedPeriod" :searchable="false" :clearable="false"/>
            </div>
        @endif

        <div class="@@container">
        <div x-ref="pkgGrid" class="grid grid-cols-1 @xl:grid-cols-2 @4xl:grid-cols-3 gap-4 @xl:gap-5 items-stretch content-start scroll-mt-40 pt-1">
            @foreach($packages as $pkg)
                @php($js = "price({$pkg->id})")
                <div wire:key="package-card-{{ $pkg->id }}" x-show="shownIds.visible.has({{ $pkg->id }})"
                     class="row-span-5 relative min-w-0 grid grid-cols-1 grid-rows-subgrid gap-y-3.5 rounded-2xl border border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700 hover:shadow-sm bg-white dark:bg-gray-800 p-4 transition-all">
                    @include('resellerhub::tenant.partials.package-card', ['items' => $featureMap[$pkg->id]['items'], 'featureCount' => $featureMap[$pkg->id]['featureCount'], 'unit' => $pkgCurrency, 'js' => [
                        'off' => "offPercent({$pkg->id})", 'raw' => $js . '[1]', 'final' => $js . '[0]', 'label' => "periodLabels[currentPeriod] || ''",
                        'daily' => "Math.round({$js}[0] / ({$js}[2] === 12 ? 365 : {$js}[2] * 30))", 'months' => $js . '[2]', 'savings' => $js . '[3]',
                    ]])

                    {{-- only the button acts: choosing creates an invoice here, unlike on the website --}}
                    <button type="button" wire:click="selectPackage({{ $pkg->id }})" wire:loading.attr="disabled" wire:target="selectPackage" data-prevent-double-click
                            class="self-end w-full min-h-10 inline-flex items-center justify-center py-2 px-4 rounded-xl text-xs font-black transition-colors cursor-pointer bg-indigo-600 hover:bg-indigo-700 text-white disabled:opacity-60 disabled:cursor-not-allowed">
                        {{ $pkg->isFree() ? 'فعال‌سازی پلن رایگان' : 'انتخاب پکیج' }}
                    </button>
                </div>
            @endforeach
        </div>
        </div>
        <div class="flex justify-center" x-show="shownIds.total > 3">
            <x-ui.link-button tone="gray" :arrow="false" x-on:click="togglePkgs()" ::aria-expanded="allPkgs" class="h-11 px-6! justify-center">
                <span class="inline-flex items-center gap-2">
                    <span x-text="allPkgs ? 'نمایش کمتر' : 'نمایش بیشتر (' + (shownIds.total - 3).toLocaleString('fa-IR') + ')'">نمایش بیشتر</span>
                    <svg class="w-4 h-4 transition-transform duration-300" :class="allPkgs && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </span>
            </x-ui.link-button>
        </div>

        <x-ui.modal show="featuresOpen" close="featuresOpen = false" max-width="max-w-lg" role="dialog" aria-modal="true" aria-labelledby="tour-features-title">
            <x-ui.modal-header id="tour-features-title" title="امکانات پکیج" close="featuresOpen = false">
                <x-slot:icon>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                </x-slot:icon>
                <x-ui.badge class="max-w-full whitespace-normal! wrap-anywhere"><span x-text="features?.name"></span></x-ui.badge>
            </x-ui.modal-header>
            <ul class="divide-y divide-dashed divide-gray-100 dark:divide-gray-700/50">
                <template x-for="([title, value], i) in features?.items ?? []" :key="i">
                    <li class="flex items-start gap-2 py-2.5 text-xs leading-5">
                        <span class="size-1.5 rounded-full shrink-0 mt-[7px]" :class="value === null ? 'bg-gray-300 dark:bg-gray-600' : 'bg-indigo-500'"></span>
                        <div class="flex-1 min-w-0 flex flex-wrap justify-between gap-x-2">
                            <span class="min-w-0 wrap-anywhere text-gray-600 dark:text-gray-300" x-text="title"></span>
                            <span x-show="value !== null" class="grow text-end font-bold text-gray-900 dark:text-white wrap-anywhere" x-text="value"></span>
                        </div>
                    </li>
                </template>
            </ul>
        </x-ui.modal>
    @endif
</div>
<p class="mt-5 text-xs text-gray-500 dark:text-gray-400 leading-relaxed">پرداخت از طریق درگاه مستقیم بانکی و بلافاصله پس از تسویه فعال‌سازی انجام می‌پذیرد.</p>
