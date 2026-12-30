{{--
    Inside of a package card: name, counts, first two features, price. Shared by the profile's upgrade page and the setup tour.
    The card itself is a 5-row subgrid (name | counts | features | price | the caller's button) with showFeatures(id) in its Alpine scope.
    $pkg, $items = [[title, value|null], …] (limits, modules, features), $featureCount, $unit (currency label; every view already has its own $currency),
    $isCurrent, $currentTip = badge on the package in use and why it can't be renewed yet,
    $moreItems = the features window has more to show even when $items fits the card,
    $js = Alpine expressions: off (percent), raw, final, label (period), daily, months (0 = lifetime), savings (percent on a yearly plan)
--}}
<div class="min-w-0">
    <div class="flex flex-wrap items-center gap-2">
        <h3 class="min-w-0 text-sm sm:text-base font-black leading-6 text-gray-900 dark:text-white wrap-anywhere">{{ $pkg->name }}</h3>
        @if(!empty($isCurrent))
            <x-ui.badge>پکیج فعلی</x-ui.badge>
            @if(!empty($currentTip))
                <x-ui.info-tip title="تمدید همین پکیج" :text="$currentTip"/>
            @endif
        @endif
        {{-- from the chosen period's real prices, so it fits percent and fixed discounts alike --}}
        <template x-if="{{ $js['off'] }} > 0">
            <x-ui.badge variant="danger" class="absolute -top-3 left-4"><span x-text="new Intl.NumberFormat('fa-IR').format({{ $js['off'] }}) + '٪ تخفیف'"></span></x-ui.badge>
        </template>
    </div>
    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 line-clamp-2 leading-relaxed wrap-anywhere" title="{{ $pkg->description }}">{{ $pkg->description ?: 'پکیج نرم‌افزاری با قابلیت‌های سازمانی و امکان ارتقای آنی' }}</p>
</div>

{{-- Counts --}}
<div class="self-start grid grid-cols-2 gap-2">
    @foreach([[count(is_array($pkg->modules) ? $pkg->modules : []), 'ماژول', 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z'], [$featureCount, 'قابلیت', 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z']] as [$n, $label, $path])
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
        @foreach(array_slice($items, 0, 2) as [$title, $value])
            <li class="flex items-start gap-2 text-xs leading-5">
                <span class="size-1.5 rounded-full shrink-0 mt-[7px] {{ $value === null ? 'bg-gray-300 dark:bg-gray-600' : 'bg-indigo-500' }}"></span>
                <span class="min-w-0 wrap-anywhere text-gray-600 dark:text-gray-300">{{ $title }}@if($value !== null): <span class="font-bold text-gray-900 dark:text-white">{{ $value }}</span>@endif</span>
            </li>
        @endforeach
    </ul>
    @if(count($items) > 2 || !empty($moreItems))
        <button type="button" @click.stop="showFeatures({{ $pkg->id }})"
                class="mt-auto self-start inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-indigo-50/60 hover:bg-indigo-100/70 dark:bg-indigo-950/30 dark:hover:bg-indigo-950/60 text-[11px] font-bold text-indigo-700 dark:text-indigo-300 transition-colors cursor-pointer">
            مشاهده همه امکانات
            <svg class="size-3 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        </button>
    @endif
</div>

{{-- Price --}}
<div class="self-end min-w-0 px-3 py-2.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/60 text-xs space-y-2">
    @if($pkg->isFree())
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <span class="font-bold text-gray-500 dark:text-gray-400">هزینه پکیج:</span>
            <span class="text-base font-black text-indigo-600 dark:text-indigo-400">رایگان</span>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1">
            <span class="font-bold text-gray-500 dark:text-gray-400">پرداخت <span x-text="{{ $js['label'] }}"></span>:</span>
            <div class="ms-auto text-end">
                <template x-if="{{ $js['off'] }} > 0">
                    <div class="text-gray-400"><x-ui.money :expr="$js['raw']" :currency="$unit" class="line-through"/></div>
                </template>
                <x-ui.money :expr="$js['final']" :currency="$unit" class="text-base font-black text-indigo-600 dark:text-indigo-400"/>
            </div>
        </div>
    @endif
    <div class="pt-2 border-t border-gray-200/70 dark:border-gray-700/60 space-y-1.5 text-[11px] text-gray-500 dark:text-gray-400 [&>div]:flex [&>div]:flex-wrap [&>div]:justify-between [&>div]:gap-x-3"
         @unless($pkg->setup_fee > 0) x-show="{{ $pkg->isFree() ? 'false' : $js['months'] . ' > 0' }}" @endunless>
        @unless($pkg->isFree())
            {{-- a package paid once has no yearly plan to save on --}}
            @unless($pkg->isOneTime())
            <template x-if="!({{ $js['off'] }} > 0) && {{ $js['months'] }} === 12 && {{ $js['savings'] }} > 0">
                <div class="font-bold text-emerald-700 dark:text-emerald-400" x-text="new Intl.NumberFormat('fa-IR').format({{ $js['savings'] }}) + '٪ صرفه‌جویی'"></div>
            </template>
            @endunless
            <template x-if="{{ $js['months'] }} > 0">
                <div>
                    <span>معادل روزانه:</span>
                    <x-ui.money :expr="$js['daily']" :currency="$unit" class="font-bold text-gray-700 dark:text-gray-200"/>
                </div>
            </template>
            <template x-if="{{ $js['months'] }} > 1">
                <div>
                    <span>ماهانه:</span>
                    <x-ui.money :expr="'Math.round(' . $js['final'] . ' / ' . $js['months'] . ')'" :currency="$unit" class="font-bold text-gray-700 dark:text-gray-200"/>
                </div>
            </template>
        @endunless
        @if($pkg->setup_fee > 0)
            <div>
                <span>هزینه راه‌اندازی (یک‌بار):</span>
                <x-ui.money :amount="$pkg->setup_fee" :currency="$unit" class="font-bold text-gray-700 dark:text-gray-200"/>
            </div>
        @endif
    </div>
</div>
