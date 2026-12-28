@php
    use Illuminate\Support\Collection;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;

    /** @var Collection $availableUpgradePackages */
    /** @var array $availableGateways */
    /** @var string|null $defaultGateway */
    /** @var array $advanceRenewalLimit */
    /** @var Collection|null $pendingUpgradeInvoices */

    $currentPackage = $package ?? null;
    $hasUnpaidInvoices = !empty($pendingUpgradeInvoices) && $pendingUpgradeInvoices->isNotEmpty();
    $firstPendingInvoice = $hasUnpaidInvoices ? $pendingUpgradeInvoices->first() : null;

    $initialPackageId = null;
    $upgradePkg = $availableUpgradePackages->firstWhere('is_current', false);
    if ($upgradePkg) {
        $initialPackageId = $upgradePkg->id;
    } else {
        $initialPackageId = $availableUpgradePackages->firstWhere('renewal_allowed', true)?->id;
    }

    $defaultSelectedMonths = 12;
    if ($availableUpgradePackages->isNotEmpty()) {
        $firstPkgPeriods = $availableUpgradePackages->first()->available_periods ?? [];
        $has12 = collect($firstPkgPeriods)->contains('months', 12);
        $defaultSelectedMonths = $has12 ? 12 : ($firstPkgPeriods[0]['months'] ?? 1);
    }
    $periodOptions = $availableUpgradePackages->flatMap(fn ($p) => $p->available_periods ?? [])->unique('months')->sortBy('months')
        ->map(fn ($p) => ['value' => $p['months'], 'label' => $p['label']])->values()->all();
    $hasBenefits = fn ($p) => $hasActivePlan && !$p->is_current && (!empty($p->new_modules) || !empty($p->quota_diffs));
    $renewalLimitText = 'به دلیل محدودیت تنظیم‌شده توسط ارائه‌دهنده، در حال حاضر امکان تمدید بیش از این سقف وجود ندارد.';
    $featureMap = []; // package id => contents of the features window
@endphp

@include('resellerhub::partials.prevent-double-submit')

<div x-data="packageUpgradeManager()" class="space-y-4">
    @if($hasUnpaidInvoices && $firstPendingInvoice)
        <section aria-labelledby="upgrade-unpaid-title"
                 class="rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800 p-4 sm:p-6 shadow-xs">
            {{-- phones: title, facts, buttons; wide screens: the buttons move beside the title --}}
            <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <svg class="w-4 h-4 shrink-0 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <h2 id="upgrade-unpaid-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white min-w-0">فاکتور در انتظار پرداخت</h2>
                    @if($pendingUpgradeInvoices->count() > 1)
                        <x-ui.badge variant="warning" class="max-sm:hidden">و {{ reseller_fa_num($pendingUpgradeInvoices->count() - 1) }} فاکتور دیگر</x-ui.badge>
                    @endif
                    <p class="basis-full text-xs leading-6 text-gray-500 dark:text-gray-400">با انتخاب پکیج جدید، سفارش شما با شرایط جدید جایگزین و ثبت می‌شود.</p>
                </div>

                <dl class="lg:col-span-2 grid sm:grid-flow-col sm:auto-cols-fr sm:gap-3 text-xs max-sm:rounded-xl max-sm:bg-gray-50 dark:max-sm:bg-gray-900/40 max-sm:border border-gray-100 dark:border-gray-700/50 max-sm:divide-y divide-gray-100 dark:divide-gray-700/50 [&>div]:flex [&>div]:items-center [&>div]:justify-between [&>div]:gap-x-4 [&>div]:gap-y-1.5 [&>div]:px-4 [&>div]:py-3 sm:[&>div]:flex-col sm:[&>div]:items-start sm:[&>div]:rounded-xl sm:[&>div]:bg-gray-100/80 dark:sm:[&>div]:bg-gray-900/40 [&_dt]:shrink-0 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400 [&_dd]:min-w-0">
                    <div>
                        <dt>شماره فاکتور</dt>
                        <dd class="sm:text-sm font-bold text-gray-900 dark:text-white wrap-anywhere" dir="ltr">{{ reseller_fa_num($firstPendingInvoice->invoice_number) }}</dd>
                    </div>
                    <div>
                        <dt>مبلغ</dt>
                        <dd class="text-sm sm:text-base font-black text-rose-600 dark:text-rose-400"><x-ui.money :amount="$firstPendingInvoice->total" :currency="$currencyLabel"/></dd>
                    </div>
                </dl>
                @if($pendingUpgradeInvoices->count() > 1)
                    <p class="sm:hidden -mt-2 rounded-xl bg-gray-50 dark:bg-gray-900/40 px-4 py-2 text-center text-[11px] leading-5 text-gray-500 dark:text-gray-400">و {{ reseller_fa_num($pendingUpgradeInvoices->count() - 1) }} فاکتور دیگر</p>
                @endif

                <div class="lg:row-start-1 lg:col-start-2 flex flex-wrap items-center gap-2">
                    <x-ui.link-button variant="solid" :arrow="false" :href="route('portal.invoices.pay', ['invoice' => $firstPendingInvoice->id, 'gateway' => $defaultGateway])" class="min-h-10 px-5! justify-center max-sm:flex-1">پرداخت سریع فاکتور</x-ui.link-button>
                    <x-ui.link-button tone="gray" :arrow="false" x-on:click="activeTab = 'billing_history'" class="min-h-10 justify-center max-sm:flex-1">سوابق مالی</x-ui.link-button>
                </div>
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        {{-- same layout as the first step of the website's buy-package wizard --}}
        <x-ui.card class="lg:col-span-8 min-w-0" body-class="@container p-4 sm:p-6 space-y-6">
            <x-slot:header>
                <div class="min-w-0 max-w-full">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        <h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white">خرید و ارتقای اشتراک</h3>
                    </div>
                    <p class="mt-1 text-xs leading-6 text-gray-500 dark:text-gray-400">پکیج و دوره مدنظر را مشخص کنید؛ پرداخت و فعال‌سازی در همین صفحه انجام می‌پذیرد.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 min-w-0">
                    <x-ui.badge class="whitespace-normal! wrap-anywhere">پکیج جاری: {{ $packageName }}</x-ui.badge>
                    @if($hasActivePlan && $daysRemaining > 0)
                        <x-ui.badge :variant="$daysRemaining <= 7 ? 'warning' : 'success'">{{ reseller_fa_num($daysRemaining) }} روز مانده</x-ui.badge>
                    @elseif($isExpired)
                        <x-ui.badge variant="danger">منقضی شده</x-ui.badge>
                    @endif
                </div>
            </x-slot:header>

            @if($availableUpgradePackages->isEmpty())
                <x-ui.empty-state title="پکیجی برای انتخاب یا ارتقا یافت نشد"
                                  description="در حال حاضر از بالاترین پکیج ممکن استفاده می‌کنید یا پکیج دیگری برای این سازمان تعریف نشده است."/>
            @else
                @php
                    $segBtn = 'px-3 py-1.5 text-xs min-h-[34px] rounded-lg transition-colors flex items-center justify-center gap-1.5 cursor-pointer leading-none whitespace-nowrap';
                    $segOn = 'bg-white dark:bg-gray-700 text-indigo-600 dark:text-indigo-400 shadow-xs font-black';
                    $segOff = 'text-gray-500 dark:text-gray-400 hover:text-gray-800 dark:hover:text-gray-200 hover:bg-gray-200/50 dark:hover:bg-gray-700/40 font-bold';
                @endphp
                {{-- Period: segment (6 inline, the rest under "more"); dropdown on phones --}}
                @if(!empty($periodOptions))
                    <div class="hidden sm:flex justify-center" x-data="{ otherDurationsOpen: false }">
                        <div class="inline-flex items-center flex-wrap justify-center p-1 rounded-xl bg-gray-100/90 dark:bg-gray-900/60 border border-gray-200/60 dark:border-gray-700/60 gap-1 select-none" role="radiogroup" aria-label="دوره اشتراک">
                            <template x-for="duration in primaryDurations" :key="duration.months">
                                <button type="button" role="radio" @click="pickMonths(duration.months)"
                                        :aria-checked="(selectedMonths === duration.months).toString()"
                                        :class="selectedMonths === duration.months ? '{{ $segOn }}' : '{{ $segOff }}'" class="{{ $segBtn }}">
                                    <span x-text="duration.label"></span>
                                    <template x-if="getDurationBadge(duration)">
                                        <span class="px-1.5 rounded-full text-[9px] leading-4 font-black bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                                              x-text="getDurationBadge(duration)"></span>
                                    </template>
                                </button>
                            </template>

                            <template x-if="secondaryDurations.length > 0">
                                <div class="relative" @click.outside="otherDurationsOpen = false" @keydown.escape.window="otherDurationsOpen = false">
                                    <button type="button" @click="otherDurationsOpen = !otherDurationsOpen" :aria-expanded="otherDurationsOpen.toString()"
                                            :class="selectedSecondaryDuration ? '{{ $segOn }}' : '{{ $segOff }}'" class="{{ $segBtn }}">
                                        <span x-text="selectedSecondaryDuration ? selectedSecondaryDuration.label : 'سایر دوره‌ها'"></span>
                                        <svg class="w-3.5 h-3.5 shrink-0 transition-transform duration-200" :class="otherDurationsOpen && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                                    </button>
                                    <div x-show="otherDurationsOpen" x-transition x-cloak
                                         class="absolute end-0 top-full mt-2 z-40 min-w-44 max-h-64 overflow-y-auto scrollbar-thin p-1 rounded-xl bg-white dark:bg-gray-800 border border-gray-200/80 dark:border-gray-700 shadow-lg">
                                        <template x-for="duration in secondaryDurations" :key="duration.months">
                                            <button type="button" @click="pickMonths(duration.months); otherDurationsOpen = false"
                                                    :class="selectedMonths === duration.months ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300 font-black' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700/50 font-bold'"
                                                    class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg text-xs transition-colors cursor-pointer whitespace-nowrap">
                                                <span x-text="duration.label"></span>
                                                <template x-if="getDurationBadge(duration)">
                                                    <span class="px-1.5 rounded-full text-[9px] leading-4 font-black bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300"
                                                          x-text="getDurationBadge(duration)"></span>
                                                </template>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                    <div class="sm:hidden">
                        <x-ui.select x-model="monthsKey" :options="$periodOptions" :value="$defaultSelectedMonths" :searchable="false" :clearable="false"/>
                    </div>
                @endif

                <div class="grid grid-cols-1 @xl:grid-cols-2 @4xl:grid-cols-3 gap-4 @xl:gap-5 items-stretch">
                    @foreach($availableUpgradePackages as $pkg)
                        @php
                            $pkgModules = is_array($pkg->modules) ? $pkg->modules : [];
                            $limitsAll = is_array($pkg->limits ?? null) ? $pkg->limits : [];
                            $rawFeats = is_array($pkg->features) ? $pkg->features : [];
                            $pkgFeats = ResellerHelper::filterCommercialFeatures($rawFeats);
                            $locked = $pkg->is_current && !$pkg->renewal_allowed;

                            $featItems = [];
                            foreach ($limitsAll as $lSlug => $lVal) {
                                $featItems[] = [ResellerHelper::getQuotaTitle($lSlug), ($lVal == -1 || $lVal === 0) ? 'نامحدود' : trim(ResellerHelper::toPersianDigits($lVal) . ' ' . ResellerHelper::getQuotaUnit($lSlug))];
                            }
                            foreach ($pkgModules as $mSlug) {
                                $featItems[] = ['ماژول ' . ResellerHelper::getModuleTitle($mSlug), null];
                            }
                            foreach ($pkgFeats as $fKey) {
                                $featItems[] = [ResellerHelper::getFeatureTitle($fKey), null];
                            }
                            $featureMap[$pkg->id] = [
                                'id' => $pkg->id,
                                'name' => $pkg->name,
                                'locked' => $locked,
                                'renew' => (bool) $pkg->is_current,
                                'items' => $featItems,
                                'benefits' => $hasBenefits($pkg) ? [
                                    ...array_map(fn ($nm) => 'ماژول ' . ($nm['title'] ?? $nm['slug']), $pkg->new_modules ?? []),
                                    ...array_map(fn ($qd) => $qd['title'] . ': ' . trim(($qd['is_unlimited'] ? 'نامحدود' : ResellerHelper::toPersianDigits($qd['to'])) . ' ' . ($qd['unit'] ?? '')), $pkg->quota_diffs ?? []),
                                ] : [],
                            ];
                            $pkgJs = 'packages.find(p => p.id == ' . (int) $pkg->id . ')';
                        @endphp

                        <div @if($locked) aria-disabled="true" @else @click="selectedPackageId = {{ $pkg->id }}" @endif
                             x-show="pkgShown({{ $pkg->id }})" @if($loop->index >= 6) x-cloak @endif
                             @unless($locked)
                             :class="selectedPackageId === {{ $pkg->id }}
                                 ? 'border-indigo-500 ring-2 ring-indigo-500/20 shadow-sm'
                                 : 'border-gray-200 dark:border-gray-700 hover:border-indigo-300 dark:hover:border-indigo-700 hover:shadow-sm'"
                             @endunless
                             class="row-span-4 relative min-w-0 grid grid-cols-1 grid-rows-subgrid gap-y-3.5 rounded-2xl border bg-white dark:bg-gray-800 p-4 transition-all {{ $locked ? 'border-gray-200 dark:border-gray-700 cursor-not-allowed [&>*:not(:first-child)]:opacity-60' : 'cursor-pointer' }}">

                            @unless($locked)
                            <span x-show="selectedPackageId === {{ $pkg->id }}" x-cloak aria-hidden="true"
                                  class="absolute -top-2.5 -left-2.5 size-6 rounded-full bg-indigo-600 text-white flex items-center justify-center shadow-sm">
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                            </span>
                            @endunless

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2" :class="discountPercent({{ $pkgJs }}) > 0 && 'pe-22'">
                                    <h3 class="min-w-0 text-sm sm:text-base font-black leading-6 text-gray-900 dark:text-white wrap-anywhere">{{ $pkg->name }}</h3>
                                    @if($pkg->is_current)
                                        <x-ui.badge>پکیج فعلی</x-ui.badge>
                                        @if($locked)
                                            <x-ui.info-tip title="تمدید همین پکیج" :text="$pkg->renewal_message ?: $renewalLimitText"/>
                                        @endif
                                    @endif
                                    {{-- from the chosen period's real prices, so it fits percent and fixed discounts alike --}}
                                    <template x-if="discountPercent({{ $pkgJs }}) > 0">
                                        <x-ui.badge variant="danger" class="absolute top-4 left-4"><span x-text="formatFaNumber(discountPercent({{ $pkgJs }})) + '٪ تخفیف'"></span></x-ui.badge>
                                    </template>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2 leading-relaxed wrap-anywhere" title="{{ $pkg->description }}">{{ $pkg->description ?: 'پکیج نرم‌افزاری با قابلیت‌های سازمانی و امکان ارتقای آنی' }}</p>
                            </div>

                            {{-- Counts --}}
                            <div class="self-start grid grid-cols-2 gap-2">
                                @foreach([[count($pkgModules), 'ماژول', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'], [count($pkgFeats), 'قابلیت', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z']] as [$n, $label, $path])
                                    <div class="min-w-0 flex items-center gap-2 px-3 py-1.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60">
                                        <svg class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $path }}"/></svg>
                                        <span class="text-sm font-black text-gray-900 dark:text-white">{{ reseller_fa_num($n) }}</span>
                                        <span class="text-xs text-gray-400 font-bold">{{ $label }}</span>
                                    </div>
                                @endforeach
                            </div>

                            {{-- first two only; the rest and the upgrade benefits are in the features window --}}
                            <div class="min-w-0 border-t border-gray-100 dark:border-gray-700/50 pt-3 flex flex-col gap-2">
                                <ul class="space-y-1.5">
                                    @foreach(array_slice($featItems, 0, 2) as [$title, $value])
                                        <li class="flex items-start gap-2 text-xs leading-5">
                                            <span class="size-1.5 rounded-full shrink-0 mt-[7px] {{ $value === null ? 'bg-gray-300 dark:bg-gray-600' : 'bg-indigo-500' }}"></span>
                                            <span class="min-w-0 wrap-anywhere text-gray-600 dark:text-gray-300">{{ $title }}@if($value !== null): <span class="font-bold text-gray-900 dark:text-white">{{ $value }}</span>@endif</span>
                                        </li>
                                    @endforeach
                                </ul>
                                @if(count($featItems) > 2 || $hasBenefits($pkg))
                                    <button type="button" @click.stop="showFeatures({{ $pkg->id }})"
                                            class="mt-auto self-start inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-indigo-50/60 hover:bg-indigo-100/70 dark:bg-indigo-950/30 dark:hover:bg-indigo-950/60 text-[11px] font-bold text-indigo-700 dark:text-indigo-300 transition-colors cursor-pointer">
                                        مشاهده همه امکانات
                                        <svg class="size-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                    </button>
                                @endif
                            </div>

                            {{-- Price & select --}}
                            <div class="self-end min-w-0 space-y-3">
                                <div class="px-3 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 text-xs space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
                                        <span class="font-bold text-gray-500 dark:text-gray-400">پرداخت <span x-text="getPackagePeriodLabel({{ $pkgJs }})"></span>:</span>
                                        <div class="ms-auto text-end">
                                            <template x-if="hasPackageDiscount({{ $pkgJs }})">
                                                <div class="text-gray-400"><x-ui.money :expr="'getPackageRawPrice(' . $pkgJs . ')'" :currency="$currencyLabel" class="line-through"/></div>
                                            </template>
                                            <x-ui.money :expr="'getPackageFinalPrice(' . $pkgJs . ')'" :currency="$currencyLabel" class="text-base font-black text-indigo-600 dark:text-indigo-400"/>
                                        </div>
                                    </div>
                                    <div class="pt-2 border-t border-gray-200/70 dark:border-gray-700/60 space-y-1.5 text-[11px] text-gray-500 dark:text-gray-400 [&>div]:flex [&>div]:flex-wrap [&>div]:justify-between [&>div]:gap-x-3">
                                        <template x-if="!hasPackageDiscount({{ $pkgJs }}) && selectedMonths === 12 && getAnnualSavingsPercent({{ $pkgJs }}) > 0">
                                            <div class="font-bold text-emerald-700 dark:text-emerald-400" x-text="formatFaNumber(getAnnualSavingsPercent({{ $pkgJs }})) + '٪ صرفه‌جویی'"></div>
                                        </template>
                                        <div>
                                            <span>معادل روزانه:</span>
                                            <x-ui.money :expr="'getPackageDailyEquivalent(' . $pkgJs . ')'" :currency="$currencyLabel" class="font-bold text-gray-700 dark:text-gray-200"/>
                                        </div>
                                        <template x-if="selectedMonths > 1">
                                            <div>
                                                <span>ماهانه:</span>
                                                <x-ui.money :expr="'Math.round(getPackageFinalPrice(' . $pkgJs . ') / selectedMonths)'" :currency="$currencyLabel" class="font-bold text-gray-700 dark:text-gray-200"/>
                                            </div>
                                        </template>
                                        @if($pkg->setup_fee > 0)
                                            <div>
                                                <span>هزینه راه‌اندازی (یک‌بار):</span>
                                                <x-ui.money :amount="$pkg->setup_fee" :currency="$currencyLabel" class="font-bold text-gray-700 dark:text-gray-200"/>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <button type="button" @disabled($locked)
                                        :class="{{ $locked ? 'true' : 'false' }}
                                            ? 'cursor-not-allowed bg-gray-100 dark:bg-gray-700/40 text-gray-400 dark:text-gray-500'
                                            : (selectedPackageId === {{ $pkg->id }}
                                                ? 'cursor-pointer bg-indigo-50 text-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-300'
                                                : 'cursor-pointer bg-indigo-600 hover:bg-indigo-700 text-white')"
                                        class="w-full min-h-10 inline-flex items-center justify-center py-2 px-4 rounded-xl text-xs font-black transition-colors">
                                    @if($pkg->is_current)
                                        <span x-text="selectedPackageId === {{ $pkg->id }} ? 'تمدید پکیج فعلی انتخاب شده' : 'تمدید همین پکیج'"></span>
                                    @else
                                        <span x-text="selectedPackageId === {{ $pkg->id }} ? 'انتخاب شده' : 'انتخاب پکیج'"></span>
                                    @endif
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="flex justify-center" x-show="matchIds.length > cap" x-cloak>
                    <button type="button" @click="allPkgs = !allPkgs" :aria-expanded="allPkgs.toString()"
                            class="h-11 inline-flex items-center justify-center gap-2 px-6 rounded-xl border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors cursor-pointer">
                        <span x-text="allPkgs ? 'نمایش کمتر' : 'نمایش بیشتر (' + formatFaNumber(matchIds.length - cap) + ')'"></span>
                        <svg class="w-4 h-4 transition-transform duration-300" :class="allPkgs && 'rotate-180'" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                </div>
            @endif
        </x-ui.card>

        <div class="lg:col-span-4 min-w-0 lg:sticky lg:top-6" id="order-summary-box">
            <x-ui.card title="خلاصه سفارش" body-class="p-4 sm:p-5 space-y-4">
                <x-slot:icon>
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </x-slot:icon>
                <x-slot:actions>
                    <x-ui.badge variant="success">فعال‌سازی آنی</x-ui.badge>
                </x-slot:actions>

                <template x-if="selectedPackage">
                    <div class="text-xs">
                        <dl class="divide-y divide-gray-100 dark:divide-gray-700/50 [&>div]:flex [&>div]:items-center [&>div]:justify-between [&>div]:gap-3 [&>div]:py-2.5 [&_dt]:shrink-0 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400 [&_dd]:min-w-0 [&_dd]:font-bold [&_dd]:text-end [&_dd]:wrap-anywhere text-gray-900 dark:text-white">
                            <div>
                                <dt>پکیج انتخابی</dt>
                                <dd><x-ui.clamp expr="selectedPackage.name" class="justify-end"/></dd>
                            </div>
                            <div>
                                <dt>نوع سفارش</dt>
                                <dd :class="selectedPackage.is_current ? 'text-amber-700 dark:text-amber-400' : 'text-indigo-600 dark:text-indigo-400'"
                                    x-text="selectedPackage.is_current ? 'تمدید اشتراک' : 'ارتقای پکیج'"></dd>
                            </div>
                            <div>
                                <dt>دوره انتخابی</dt>
                                <dd x-text="currentPeriodLabel"></dd>
                            </div>
                            @if($hasActivePlan && $daysRemaining > 0)
                                <div>
                                    <dt>اعتبار پس از فعال‌سازی</dt>
                                    <dd x-text="getProjectedValidityText()"></dd>
                                </div>
                            @endif
                            <template x-if="hasDiscount">
                                <div>
                                    <dt>تخفیف دوره</dt>
                                    <dd class="text-rose-600 dark:text-rose-400">
                                        <span class="whitespace-nowrap">
                                            <bdi dir="ltr" class="tabular-nums" x-text="'−' + formatFaNumber(discountAmount)"></bdi>
                                            <span class="text-[0.75em] font-medium">{{ $currencyLabel }}</span>
                                        </span>
                                    </dd>
                                </div>
                            </template>
                            <template x-if="selectedMonths === 12 && getAnnualSavingsPercent(selectedPackage) > 0">
                                <div>
                                    <dt>صرفه‌جویی اشتراک سالانه</dt>
                                    <dd class="text-emerald-600 dark:text-emerald-400" x-text="formatFaNumber(getAnnualSavingsPercent(selectedPackage)) + '٪'"></dd>
                                </div>
                            </template>
                        </dl>

                        @if($hasActivePlan && $daysRemaining > 0)
                            <p class="mt-1 text-[11px] leading-5 font-medium text-emerald-700 dark:text-emerald-400">
                                <strong class="font-black" x-text="formatFaNumber(daysRemaining) + ' روز باقی‌مانده'"></strong> از پکیج فعلی حفظ و اضافه می‌شود.
                            </p>
                        @endif

                        <div class="mt-3 px-4 py-3 rounded-xl bg-gray-100/80 dark:bg-gray-900/40 flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-gray-800 dark:text-gray-200">مبلغ قابل پرداخت</span>
                            <x-ui.money expr="finalPrice" :currency="$currencyLabel" class="text-lg font-black text-gray-900 dark:text-white"/>
                        </div>
                    </div>
                </template>

                <div class="space-y-2">
                    <label class="block text-xs font-bold text-gray-700 dark:text-gray-300">درگاه پرداخت آنلاین</label>

                    @if(empty($availableGateways))
                        <p class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/20 text-xs leading-5 text-amber-800 dark:text-amber-300">
                            درگاه پرداخت آنلاینی تعریف نشده است. جهت فعال‌سازی لطفاً با پشتیبانی در ارتباط باشید.
                        </p>
                    @elseif(count($availableGateways) === 1)
                        @php
                            $singleKey = array_key_first($availableGateways);
                            $singleG = $availableGateways[$singleKey];
                        @endphp
                        <div class="p-3 rounded-xl border border-indigo-200 dark:border-indigo-800/60 bg-indigo-50/40 dark:bg-indigo-950/20 flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-900 dark:text-white wrap-anywhere">{{ $singleG['title'] ?? $singleG['name'] ?? 'درگاه پرداخت شاپرک' }}</div>
                                <div class="text-[11px] leading-5 text-gray-500 dark:text-gray-400">درگاه فعال و مورد تأیید شبکه بانکی</div>
                            </div>
                            <x-ui.badge class="shrink-0">پیش‌فرض</x-ui.badge>
                        </div>
                    @else
                        <div class="space-y-2">
                            @foreach($availableGateways as $gKey => $gData)
                                <label class="flex items-center gap-3 p-3 min-h-12 rounded-xl border cursor-pointer transition-colors"
                                       :class="selectedGateway === '{{ $gKey }}'
                                           ? 'border-indigo-500 bg-indigo-50/50 dark:bg-indigo-950/30'
                                           : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-900/40'">
                                    <input type="radio" name="payment_gateway" value="{{ $gKey }}" x-model="selectedGateway"
                                           class="w-4 h-4 shrink-0 accent-indigo-600 cursor-pointer">
                                    <span class="min-w-0 flex-1">
                                        <span class="block text-xs font-bold text-gray-900 dark:text-white wrap-anywhere">{{ $gData['title'] ?? $gData['name'] ?? $gKey }}</span>
                                        <span class="block text-[11px] leading-5 text-gray-500 dark:text-gray-400">{{ $gData['description'] ?? 'کلیه کارت‌های عضو شبکه شتاب' }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div x-data="{ showNotes: false }">
                    <button type="button" @click="showNotes = !showNotes" :aria-expanded="showNotes.toString()"
                            class="py-1 text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer">
                        <span x-text="showNotes ? '- بستن توضیحات' : '+ افزودن یادداشت / توضیحات به سفارش'"></span>
                    </button>
                    <div x-show="showNotes" x-collapse x-cloak>
                        <div class="pt-2 p-0.5">
                            <x-ui.textarea x-model="notes" rows="2" placeholder="توضیحات درباره این فاکتور..." aria-label="توضیحات سفارش"/>
                        </div>
                    </div>
                </div>

                <div x-show="errorMessage" x-cloak role="alert"
                     class="p-3 rounded-xl bg-rose-50/70 dark:bg-rose-950/20 text-xs leading-5 text-rose-700 dark:text-rose-300 font-medium">
                    <p class="wrap-anywhere" x-text="errorMessage"></p>
                </div>

                <template x-if="!selectedPackage && lockedPackage">
                    <p class="p-3 rounded-xl bg-amber-50/70 dark:bg-amber-950/20 text-xs leading-5 text-amber-800 dark:text-amber-300 font-medium wrap-anywhere"
                       x-text="lockedPackage.renewal_message || '{{ $renewalLimitText }}'"></p>
                </template>

                <button type="button"
                        @click="submitOrder()"
                        :disabled="loading || !selectedPackage || (selectedPackage && selectedPackage.is_current && !selectedPackage.renewal_allowed)"
                        class="w-full min-h-12 py-2 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white font-bold text-xs sm:text-sm transition-colors flex items-center justify-center gap-2 cursor-pointer">
                    <template x-if="loading">
                        <svg class="animate-spin h-4 w-4 shrink-0 text-white" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor"
                                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <span x-show="loading" x-cloak>در حال اتصال به درگاه...</span>
                    <span x-show="!loading">
                        پرداخت <x-ui.money expr="finalPrice" :currency="$currencyLabel"/>
                        <span x-text="'و ' + (selectedPackage && selectedPackage.is_current ? 'تمدید' : 'فعال‌سازی')"></span>
                    </span>
                </button>

                <p class="text-center text-[11px] leading-5 text-gray-500 dark:text-gray-400">پرداخت امن و مستقیم شاپرک · تحویل بلادرنگ اشتراک</p>
            </x-ui.card>
        </div>

    </div>

    {{-- one window for every card: benefits over the current package, then all limits, modules and features --}}
    <x-ui.modal show="featuresOpen" close="featuresOpen = false" max-width="max-w-lg"
                x-effect="document.documentElement.classList.toggle('overflow-hidden', featuresOpen)"
                x-on:keydown.escape.window="featuresOpen = false"
                role="dialog" aria-modal="true" aria-labelledby="package-features-title">
        <x-ui.modal-header id="package-features-title" title="امکانات پکیج" close="featuresOpen = false">
            <x-slot:icon>
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
            </x-slot:icon>
            <x-ui.badge class="max-w-full whitespace-normal! wrap-anywhere"><span x-text="features?.name"></span></x-ui.badge>
        </x-ui.modal-header>

        <div x-show="features?.benefits.length" class="rounded-xl bg-indigo-50/60 dark:bg-indigo-950/20 p-4">
            <h4 class="text-xs font-bold text-gray-900 dark:text-white mb-2.5">مزایای ارتقا نسبت به پکیج فعلی:</h4>
            <ul class="space-y-1.5">
                <template x-for="(benefit, i) in features?.benefits ?? []" :key="i">
                    <li class="flex items-start gap-2 text-xs leading-5 text-gray-700 dark:text-gray-200">
                        <span class="shrink-0 font-black text-indigo-600 dark:text-indigo-400" aria-hidden="true">+</span>
                        <span class="min-w-0 wrap-anywhere" x-text="benefit"></span>
                    </li>
                </template>
            </ul>
        </div>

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

        {{-- stays at the bottom while a long list scrolls --}}
        <div class="sticky -bottom-5 sm:-bottom-6 -mx-5 sm:-mx-6 -mb-5 sm:-mb-6 px-5 sm:px-6 py-4 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700/60">
            <button type="button" :disabled="features?.locked" @click="selectedPackageId = features.id; featuresOpen = false"
                    class="w-full min-h-11 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-bold transition-colors cursor-pointer"
                    x-text="features?.renew ? 'تمدید همین پکیج' : 'انتخاب پکیج'"></button>
        </div>
    </x-ui.modal>

    {{-- ۴. نوار دسترسی سریع پرداخت در موبایل (جلوگیری از اسکرول زیاد، درون کانتینر) --}}
    <div x-show="selectedPackage && !summaryInView"
         x-cloak
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="lg:hidden sticky bottom-24 md:bottom-3 z-30 rounded-2xl bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-2 ps-3 sm:p-3 shadow-md">

        {{-- اعلان خطا در صورت وجود --}}
        <div x-show="errorMessage" x-cloak
             role="alert" class="mb-2 p-2 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 text-xs font-bold flex items-center justify-between gap-2">
            <span class="min-w-0 leading-5 wrap-anywhere" x-text="errorMessage"></span>
            <button type="button" @click="errorMessage = null"
                    class="p-1.5 shrink-0 rounded-md text-rose-500 hover:text-rose-700 dark:hover:text-rose-200 cursor-pointer"
                    aria-label="بستن">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <div class="flex items-center justify-between gap-3">
            {{-- مشخصات پکیج و قیمت نهایی + لینک دسترسی سریع به فاکتور --}}
            <div class="min-w-0 flex-1">
                <div class="max-sm:hidden flex items-center gap-1.5 min-w-0 mb-1">
                    <span class="text-xs font-bold text-gray-900 dark:text-white truncate"
                          x-text="selectedPackage?.name"></span>
                    <span class="text-gray-300 dark:text-gray-600">·</span>
                    <span class="shrink-0 text-[11px] font-medium text-gray-500 dark:text-gray-400"
                          x-text="currentPeriodLabel"></span>
                    <template x-if="hasDiscount">
                        <x-ui.badge variant="danger" class="shrink-0 max-[359px]:hidden">تخفیف</x-ui.badge>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-x-3 max-sm:flex-col max-sm:items-start">
                    <x-ui.money expr="finalPrice" :currency="$currencyLabel" class="text-sm sm:text-base font-black text-gray-900 dark:text-white"/>

                    <button type="button"
                            @click="document.querySelector('#order-summary-box')?.scrollIntoView({ behavior: 'smooth' })"
                            class="sm:py-1 text-[11px] font-bold text-indigo-600 dark:text-indigo-400 hover:underline cursor-pointer inline-flex items-center gap-0.5">
                        <span>جزئیات فاکتور و درگاه</span>
                        <svg class="w-3 h-3 text-current" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                             stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                        </svg>
                    </button>
                </div>
            </div>

            {{-- دکمه پرداخت سریع --}}
            <button type="button"
                    @click="submitOrder()"
                    :disabled="loading || !selectedPackage || (selectedPackage && selectedPackage.is_current && !selectedPackage.renewal_allowed)"
                    class="h-10 sm:h-11 px-3 sm:px-5 rounded-xl bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs sm:text-sm font-bold transition-colors flex items-center justify-center gap-1.5 cursor-pointer shrink-0">
                <template x-if="loading">
                    <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor"
                              d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                </template>
                <svg x-show="!loading" class="w-3.5 h-3.5 text-white" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
                <span
                    x-text="loading ? 'اتصال...' : (selectedPackage && selectedPackage.is_current ? 'تمدید سریع' : 'پرداخت سریع')"></span>
            </button>
        </div>
    </div>
</div>

<script>
    function packageUpgradeManager() {
        return {
            packages: @json($availableUpgradePackages),
            gateways: @json($availableGateways),
            selectedPackageId: {{ $initialPackageId ? (int)$initialPackageId : 'null' }},
            selectedMonths: {{ (int)$defaultSelectedMonths }},
            selectedGateway: '{{ $defaultGateway ?: (array_key_first($availableGateways) ?? '') }}',
            daysRemaining: {{ (int)($daysRemaining ?? 0) }},
            notes: '',
            loading: false,
            errorMessage: null,
            summaryInView: false,
            allPkgs: false,
            featureMap: @json($featureMap),
            featuresOpen: false,
            features: null,
            cap: window.matchMedia('(max-width: 639px)').matches ? 3 : 6, // cards shown before "more"

            init() {
                if (this.availableDurations.length > 0 && !this.availableDurations.some(d => d.months === this.selectedMonths)) {
                    this.selectedMonths = (this.availableDurations.find(d => d.months === 12) || this.availableDurations[0]).months;
                }

                this.$nextTick(() => {
                    const el = document.querySelector('#order-summary-box');
                    if (el && 'IntersectionObserver' in window) {
                        const observer = new IntersectionObserver((entries) => {
                            entries.forEach(entry => {
                                this.summaryInView = entry.isIntersecting;
                            });
                        }, {
                            threshold: 0.05,
                            rootMargin: '0px 0px -20px 0px'
                        });
                        observer.observe(el);
                    }
                });
            },

            showFeatures(id) {
                this.features = this.featureMap[id];
                this.featuresOpen = true;
            },

            get availableDurations() {
                const monthsMap = new Map();
                (this.packages || []).forEach(pkg => {
                    (pkg.available_periods || []).forEach(per => {
                        const m = Number(per.months);
                        if (!monthsMap.has(m)) {
                            monthsMap.set(m, {
                                months: m,
                                label: per.label,
                                short: per.short || per.label,
                            });
                        }
                    });
                });

                return Array.from(monthsMap.values()).sort((a, b) => a.months - b.months);
            },

            // 6 inline, the rest under "more", but only when that leaves at least 2 there
            get primaryDurations() {
                const all = this.availableDurations;
                return all.length - 6 >= 2 ? all.slice(0, 6) : all;
            },

            get secondaryDurations() {
                return this.availableDurations.slice(this.primaryDurations.length);
            },

            // ids of the packages sold for the chosen period (one without periods always matches)
            get matchIds() {
                return this.packages
                    .filter(p => !(p.available_periods || []).length || p.available_periods.some(x => Number(x.months) === this.selectedMonths))
                    .map(p => p.id);
            },

            pkgShown(id) {
                const i = this.matchIds.indexOf(id);
                return i !== -1 && (this.allPkgs || i < this.cap || this.selectedPackageId === id);
            },

            // a selected package that isn't sold for the new period would be hidden, so the first matching one takes over
            pickMonths(months) {
                this.selectedMonths = months;
                if (!this.matchIds.includes(this.selectedPackageId)) this.selectedPackageId = this.matchIds.find(id => id !== this.lockedPackage?.id) ?? null;
            },

            // string twin of selectedMonths for the phone dropdown
            get monthsKey() { return String(this.selectedMonths); },
            set monthsKey(value) { if (value) this.pickMonths(Number(value)); },

            get selectedSecondaryDuration() {
                return this.secondaryDurations.find(d => d.months === this.selectedMonths) || null;
            },

            getDurationBadge(duration) {
                if (!duration) return null;
                const m = duration.months;
                if (this.selectedPackage) {
                    const period = (this.selectedPackage.available_periods || []).find(p => p.months === m);
                    if (period && period.has_discount) {
                        return 'تخفیف ویژه';
                    }
                    if (m === 12 && this.getAnnualSavingsPercent(this.selectedPackage) > 0) {
                        return 'بیشترین صرفه';
                    }
                } else {
                    const anyDiscount = (this.packages || []).some(pkg => {
                        const p = (pkg.available_periods || []).find(x => x.months === m);
                        return p && p.has_discount;
                    });
                    if (anyDiscount) return 'تخفیف ویژه';
                    if (m === 12) return 'بیشترین صرفه';
                }
                return null;
            },

            // the current package while its renewal isn't allowed yet; it can't be selected
            get lockedPackage() {
                return this.packages.find(p => p.is_current && !p.renewal_allowed) || null;
            },

            get selectedPackage() {
                return this.packages.find(p => p.id == this.selectedPackageId) || null;
            },

            getPackagePeriod(pkg) {
                if (!pkg || !pkg.available_periods || pkg.available_periods.length === 0) return null;
                const match = pkg.available_periods.find(p => p.months == this.selectedMonths);
                return match || pkg.available_periods[0];
            },

            getPackagePeriodLabel(pkg) {
                const per = this.getPackagePeriod(pkg);
                return per ? per.label : (this.selectedMonths + ' ماهه');
            },

            get currentPeriod() {
                if (!this.selectedPackage) return null;
                return this.getPackagePeriod(this.selectedPackage);
            },

            get currentPeriodLabel() {
                return this.currentPeriod ? this.currentPeriod.label : (this.selectedMonths + ' ماهه');
            },

            get finalPrice() {
                return this.currentPeriod ? this.currentPeriod.final_price : 0;
            },

            get rawPrice() {
                return this.currentPeriod ? this.currentPeriod.raw_price : 0;
            },

            get hasDiscount() {
                return this.currentPeriod ? (this.currentPeriod.has_discount || this.rawPrice > this.finalPrice) : false;
            },

            get discountAmount() {
                return Math.max(0, this.rawPrice - this.finalPrice);
            },

            getPackageFinalPrice(pkg) {
                const per = this.getPackagePeriod(pkg);
                return per ? per.final_price : 0;
            },

            getPackageRawPrice(pkg) {
                const per = this.getPackagePeriod(pkg);
                return per ? per.raw_price : 0;
            },

            getPackageDailyEquivalent(pkg) {
                const per = this.getPackagePeriod(pkg);
                return per ? (per.daily_equivalent || 0) : 0;
            },

            discountPercent(pkg) {
                const raw = Number(this.getPackageRawPrice(pkg)) || 0;
                return this.hasPackageDiscount(pkg) && raw > 0 ? Math.round((1 - this.getPackageFinalPrice(pkg) / raw) * 100) : 0;
            },

            hasPackageDiscount(pkg) {
                const raw = this.getPackageRawPrice(pkg);
                const fin = this.getPackageFinalPrice(pkg);
                return raw > fin;
            },

            getAnnualSavingsPercent(pkg) {
                if (!pkg) return 0;
                return pkg.annual_savings_percent || 0;
            },

            getProjectedValidityText() {
                const durationDays = this.currentPeriod ? (this.currentPeriod.days || (this.selectedMonths * 30)) : (this.selectedMonths * 30);
                const totalDays = Math.max(0, this.daysRemaining) + durationDays;
                const months = Math.floor(totalDays / 30);
                const remainingDays = totalDays % 30;

                if (months > 0 && remainingDays > 0) {
                    return this.formatFaNumber(months) + ' ماه و ' + this.formatFaNumber(remainingDays) + ' روز';
                }
                if (months > 0) {
                    return this.formatFaNumber(months) + ' ماه';
                }
                return this.formatFaNumber(totalDays) + ' روز';
            },

            formatFaNumber(num) {
                if (num === null || num === undefined) return '۰';
                return new Intl.NumberFormat('fa-IR').format(num);
            },

            async submitOrder() {
                if (!this.selectedPackageId) {
                    this.errorMessage = 'لطفاً یک پکیج را جهت پرداخت انتخاب فرمایید.';
                    return;
                }

                if (this.selectedPackage && this.selectedPackage.is_current && !this.selectedPackage.renewal_allowed) {
                    this.errorMessage = this.selectedPackage.renewal_message || 'امکان تمدید این پکیج در حال حاضر وجود ندارد.';
                    return;
                }

                this.loading = true;
                this.errorMessage = null;
                let leaving = false;

                try {
                    const response = await fetch('{{ route('tenant.subscription.request') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        },
                        body: JSON.stringify({
                            package_id: this.selectedPackageId,
                            duration_months: this.selectedMonths,
                            gateway: this.selectedGateway,
                            message: this.notes
                        })
                    });

                    const data = await response.json();

                    if (response.ok && data.success) {
                        if (data.pay_url) {
                            leaving = true;
                            window.location.href = data.pay_url;
                            return;
                        }
                        if (data.redirect) {
                            leaving = true;
                            window.location.href = data.redirect;
                            return;
                        }
                    } else {
                        if (data.has_pending_invoice && data.pay_url) {
                            leaving = true;
                            window.location.href = data.pay_url;
                            return;
                        }
                        this.errorMessage = data.message || 'خطا در ثبت سفارش ارتقا/تمدید پکیج.';
                    }
                } catch (e) {
                    this.errorMessage = 'خطای ارتباط با سرور. لطفاً اتصال اینترنت خود را بررسی و مجدداً تلاش فرمایید.';
                } finally {
                    // on the way to the gateway the button stays locked; coming back with the browser's Back unlocks it
                    if (leaving) window.addEventListener('pageshow', () => this.loading = false, { once: true });
                    else this.loading = false;
                }
            }
        };
    }
</script>
