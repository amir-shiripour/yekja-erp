@php
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
    use Modules\ResellerHub\App\Models\ResellerSetting;
@endphp
{{-- The window opens in the browser at once; the package list is rendered only when it is asked for --}}
<div wire:key="tour-package-window">
    <x-ui.modal show="$wire.showPackageModal" close="$wire.showPackageModal = false" max-width="max-w-6xl"
                role="dialog" aria-modal="true" aria-labelledby="package-step-modal-title">
        <x-ui.modal-header id="package-step-modal-title" title="انتخاب و ارتقای پکیج سامانه CRM" icon-tone="emerald" close="$wire.showPackageModal = false">
            <x-slot:icon>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </x-slot:icon>
        </x-ui.modal-header>

        @if (!$showPackageModal)
            @include('resellerhub::livewire.dashboard.modals.skeleton', ['rows' => 6])
        @else
            {{-- same picker as the website's setup page (yekja-website … checkout-partials/step-1-package), in the CRM style --}}
            @php
                $pkgCurrency = ResellerSetting::getCurrencyLabelForReseller($tenant->reseller_id);
                $paidPackages = $packages->reject(fn ($p) => $p->isFree());
                $periodOptions = collect($availablePeriods ?? [])
                    ->filter(fn ($p, $k) => $paidPackages->isEmpty() || $paidPackages->contains(fn ($pkg) => $pkg->isPeriodActive($k)))
                    ->map(fn ($p, $k) => ['value' => $k, 'label' => $p['label']])->values()->all();
                // desktop: 6 periods inline, the rest in a "more" menu when that leaves 2+ for it
                $inlineCount = count($periodOptions) - 6 >= 2 ? 6 : count($periodOptions);
                $inlinePeriods = array_slice($periodOptions, 0, $inlineCount);
                $morePeriods = array_slice($periodOptions, $inlineCount);
                // the active plan leads, so it is never behind "show more"
                $gridPackages = $packages->sortBy(fn ($p) => $p->id === $tenant->package_id ? 0 : 1)->values();
                // [id, null for a free package | {period: [final, before discount]}]; one-time packages have a single 'once' price
                $pkgPrices = $gridPackages->map(fn ($p) => [$p->id, $p->isFree() ? null : (object) collect($p->isSubscription() ? ($availablePeriods ?? []) : ['once' => ['months' => 1]])
                    ->filter(fn ($d, $k) => $k === 'once' || $p->isPeriodActive($k))
                    ->map(function ($d) use ($p) {
                        $raw = $p->getPriceForMonths($d['months']);
                        $final = $p->getFinalPriceForMonths($d['months']);
                        $discounted = ($p->isSubscription() ? $p->hasActiveDiscountForMonths($d['months']) : $p->hasActiveDiscount()) && $final < $raw;

                        return [$discounted ? $final : $raw, $raw];
                    })->all()])->all();
                $segBtn = 'relative px-3 py-1.5 text-xs min-h-[34px] rounded-lg transition-all duration-150 flex items-center justify-center gap-1.5 cursor-pointer leading-none whitespace-nowrap';
                $segOn = 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-xs font-black';
                $segOff = 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 hover:bg-gray-200/50 dark:hover:bg-gray-700/40 font-bold';
            @endphp

            <div id="tour-packages" class="space-y-6"
                 x-data="{
                    currentPeriod: $wire.entangle('selectedPeriod'),
                    periodLabels: @js((object) collect($periodOptions)->pluck('label', 'value')->all()),
                    allPkgs: false,
                    prices: new Map(@js($pkgPrices)),
                    init() {
                        const keys = @js(array_column($periodOptions, 'value'));
                        if (keys.length && !keys.includes(this.currentPeriod)) this.currentPeriod = keys[0];
                    },
                    {{-- packages (in display order) that offer the chosen period; free ones always match --}}
                    get shownIds() {
                        const ids = [...this.prices].filter(([, p]) => p === null || p.once || p[this.currentPeriod]).map(([id]) => id);
                        return { total: ids.length, visible: new Set(this.allPkgs ? ids : ids.slice(0, 3)) };
                    },
                    price(id) { const p = this.prices.get(id); return p?.once || p?.[this.currentPeriod] || [0, 0]; },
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
                @if ($errors->has('package'))
                    <x-ui.alert variant="error" data-invalid>{{ $errors->first('package') }}</x-ui.alert>
                @endif

                @if ($gridPackages->isEmpty())
                    <x-ui.empty-state title="پکیجی تعریف نشده است." :description="false"/>
                @else
                    @if (count($periodOptions) > 1)
                        <div class="hidden sm:flex justify-center" wire:ignore>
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
                            </div>
                        </div>
                        <div class="sm:hidden" wire:ignore>
                            <x-ui.select size="lg" x-model="currentPeriod" :options="$periodOptions" :value="$selectedPeriod" :searchable="false" :clearable="false"/>
                        </div>
                    @endif

                    <div x-ref="pkgGrid" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 sm:gap-6 items-stretch scroll-mt-6">
                        @foreach($gridPackages as $pkg)
                            @php
                                $pkgModules = is_array($pkg->modules) ? $pkg->modules : (json_decode((string) $pkg->modules, true) ?: []);
                                $pkgFeats = ResellerHelper::filterCommercialFeatures(is_array($pkg->features) ? $pkg->features : []);
                                $isFree = $pkg->isFree();
                                $isCurrent = $tenant->package_id === $pkg->id;

                                $moduleNames = array_map(fn ($mod) => ResellerHelper::getModuleTitle(is_array($mod) ? ($mod['slug'] ?? $mod['name'] ?? '') : (string) $mod), array_values($pkgModules));
                            @endphp
                            <div wire:key="package-card-{{ $pkg->id }}" x-show="shownIds.visible.has({{ $pkg->id }})"
                                @class([
                                    'relative row-span-4 grid grid-rows-subgrid gap-y-5 min-w-0 rounded-2xl bg-white dark:bg-gray-800 border p-5 transition-all',
                                    'border-indigo-500 ring-2 ring-indigo-500/20 shadow-sm' => $isCurrent,
                                    'border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700 hover:shadow-sm' => !$isCurrent,
                                ])>
                                @unless($isFree)
                                    <span class="absolute -top-3 left-4" x-show="offPercent({{ $pkg->id }})" x-cloak>
                                        <x-ui.badge variant="danger" class="bg-rose-50! dark:bg-rose-950!"><span x-text="offPercent({{ $pkg->id }}).toLocaleString('fa-IR') + '٪ تخفیف'"></span></x-ui.badge>
                                    </span>
                                @endunless
                                @if($isCurrent)
                                    <span class="absolute -top-2.5 -right-2.5 size-6 rounded-full bg-indigo-600 text-white flex items-center justify-center shadow-sm" aria-hidden="true">
                                        <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                @endif

                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="text-base font-black text-gray-900 dark:text-white min-w-0 wrap-anywhere">{{ $pkg->name }}</h4>
                                        @if($isCurrent)
                                            <x-ui.badge variant="indigo">پلن فعال شما</x-ui.badge>
                                        @endif
                                        @if($isFree)
                                            <x-ui.badge variant="success">رایگان</x-ui.badge>
                                        @endif
                                    </div>
                                    @if($pkg->description)
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2 leading-relaxed wrap-anywhere" title="{{ $pkg->description }}">{{ $pkg->description }}</p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-3 self-start">
                                    @foreach([
                                        ['ماژول', count($pkgModules), 'text-indigo-600 dark:text-indigo-400', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'],
                                        ['قابلیت', count($pkgFeats), 'text-emerald-600 dark:text-emerald-400', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z'],
                                    ] as [$mLabel, $mCount, $mTone, $mPath])
                                        <div class="flex-1 flex items-start gap-2.5 px-3 py-2 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                                            <svg class="w-4 h-4 shrink-0 mt-0.5 {{ $mTone }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $mPath }}"/></svg>
                                            <div class="leading-tight">
                                                <div class="text-sm font-black text-gray-900 dark:text-white">{{ reseller_fa_num($mCount) }}</div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400 font-bold">{{ $mLabel }}</div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                {{-- the first 3 module names, then how many more --}}
                                <div class="border-t border-gray-100 dark:border-gray-700/50 pt-4">
                                    <div class="text-xs font-bold text-gray-900 dark:text-white mb-3">ماژول‌ها:</div>
                                    @if(!$moduleNames)
                                        <p class="text-xs text-gray-500 dark:text-gray-400">تمام امکانات پایه</p>
                                    @else
                                        <ul class="space-y-2.5">
                                            @foreach(array_slice($moduleNames, 0, 3) as $moduleName)
                                                <li class="flex items-start gap-2 text-xs leading-5 border-b border-dashed border-gray-100 dark:border-gray-700/50 pb-1.5 last:border-0">
                                                    <span class="size-1.5 rounded-full bg-emerald-500 shrink-0 mt-[7px]"></span>
                                                    <span class="min-w-0 text-gray-600 dark:text-gray-300 wrap-anywhere">{{ $moduleName }}</span>
                                                </li>
                                            @endforeach
                                            @if(count($moduleNames) > 3)
                                                <li class="text-xs leading-5 font-bold text-gray-500 dark:text-gray-400">و &#x2066;+{{ reseller_fa_num(count($moduleNames) - 3) }}&#x2069; ماژول دیگر</li>
                                            @endif
                                        </ul>
                                    @endif
                                </div>

                                <div class="mt-auto flex flex-col gap-3">
                                    <div class="px-3 py-2 min-h-13 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 flex flex-wrap items-center justify-between gap-x-3">
                                        @if($isFree)
                                            <span class="text-xs text-gray-500 dark:text-gray-400 font-bold">هزینه پکیج:</span>
                                            <span class="text-sm font-black text-emerald-600 dark:text-emerald-400">رایگان</span>
                                        @else
                                            @if($pkg->isSubscription())
                                                <span class="text-xs text-gray-500 dark:text-gray-400 font-bold" x-text="'پرداخت ' + (periodLabels[currentPeriod] || '') + ':'"></span>
                                            @else
                                                <span class="text-xs text-gray-500 dark:text-gray-400 font-bold">پرداخت یک‌باره:</span>
                                            @endif
                                            <span class="ms-auto text-left">
                                                <span class="block text-xs text-gray-400 line-through" x-show="offPercent({{ $pkg->id }})" x-cloak x-text="price({{ $pkg->id }})[1].toLocaleString('fa-IR')"></span>
                                                <span class="text-sm font-black" :class="offPercent({{ $pkg->id }}) ? 'text-rose-600 dark:text-rose-400' : 'text-indigo-600 dark:text-indigo-400'">
                                                    <x-ui.money :expr="'price(' . $pkg->id . ')[0]'" :currency="$pkgCurrency"/>
                                                </span>
                                            </span>
                                        @endif
                                    </div>
                                    {{-- only the button acts: choosing creates an invoice here, unlike on the website --}}
                                    <x-ui.link-button :variant="$isCurrent ? 'light' : 'solid'" :arrow="false"
                                                      :wire:click="'selectPackage(' . $pkg->id . ')'" data-prevent-double-click class="w-full h-10 justify-center">
                                        {{ $isCurrent ? 'انتخاب مجدد' : ($isFree ? 'فعال‌سازی پلن رایگان' : 'انتخاب و پرداخت آنلاین') }}
                                    </x-ui.link-button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-center" x-show="shownIds.total > 3">
                        <x-ui.link-button tone="gray" :arrow="false" x-on:click="togglePkgs()" ::aria-expanded="allPkgs" class="h-11 px-6! justify-center">
                            <span class="inline-flex items-center gap-2">
                                <span x-text="allPkgs ? 'نمایش کمتر' : 'نمایش بیشتر (' + (shownIds.total - 3).toLocaleString('fa-IR') + ')'">نمایش بیشتر</span>
                                <svg class="w-4 h-4 transition-transform duration-300" :class="allPkgs && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </span>
                        </x-ui.link-button>
                    </div>
                @endif
            </div>
        @endif

        <div class="pt-4 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-2.5 border-t border-gray-100 dark:border-gray-700/60">
            <button type="button" @click="$wire.showPackageModal = false"
                    class="w-full sm:w-auto h-11 px-5 rounded-xl bg-gray-100 dark:bg-gray-700/60 hover:bg-gray-200 dark:hover:bg-gray-700 text-xs sm:text-sm font-bold text-gray-700 dark:text-gray-300 transition-colors cursor-pointer">
                بستن
            </button>
            <span class="max-sm:text-center text-xs text-gray-500 dark:text-gray-400 leading-relaxed">
                پرداخت از طریق درگاه مستقیم بانکی و بلافاصله پس از تسویه فعال‌سازی انجام می‌پذیرد.
            </span>
        </div>
    </x-ui.modal>
</div>
