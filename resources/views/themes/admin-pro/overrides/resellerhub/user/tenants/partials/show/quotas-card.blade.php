@php
    use Modules\ResellerHub\App\Enums\QuotaKey;$quotas = $quotasSummary['quotas'] ?? [];
    $features = $quotasSummary['features'] ?? [];
    $allHealthy = $quotasSummary['all_healthy'] ?? true;

    $activeModuleSlugs = $tenant->modules->where('is_active', true)->pluck('module_slug')->toArray();

    $unlimitedCount = collect($quotas)->where('is_unlimited', true)->count();
    $limitedCount = collect($quotas)->where('is_unlimited', false)->count();
    $exceededCount = collect($quotas)->where('is_exceeded', true)->count();
    $warningCount = collect($quotas)->filter(fn($q) => !$q['is_unlimited'] && ($q['percent'] ?? 0) >= 75 && !$q['is_exceeded'])->count();
    $activeFeaturesCount = collect($features)->where('is_enabled', true)->count();
    $totalFeaturesCount = count($features);
@endphp

{{-- Resource Quotas & Live Usages Card --}}
<div x-data="{ quotaFilter: 'all' }" class="space-y-4 sm:space-y-5">
{{-- Header box; the summary, filter and quota cards sit on the page below it --}}
<x-ui.card title="سقف مجاز و مصرف منابع"
           tip="پایش زنده مصرف پرونده‌ها، نوبت‌ها، فاکتورها و سقف‌های تخصیص‌یافته به این CRM"
           body-class="hidden" header-class="border-b-0! max-sm:flex-nowrap!">
    <x-slot:icon>
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
    </x-slot:icon>
    <x-slot:actions>
        <div class="flex items-center gap-2 ms-auto">
            <x-ui.link-button :href="route('reseller.tenants.edit', $tenant->id)" tone="amber" :arrow="false" :class="$lbIcon . ' max-sm:hidden'">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                <span>ویرایش و تغییر سقف‌ها</span>
            </x-ui.link-button>
            <x-ui.kebab-menu class="sm:hidden" size="sm" label="عملیات سقف‌ها" width="w-56">
                <x-portal.dropdown-item icon="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" :href="route('reseller.tenants.edit', $tenant->id)">ویرایش و تغییر سقف‌ها</x-portal.dropdown-item>
            </x-ui.kebab-menu>
        </div>
    </x-slot:actions>
</x-ui.card>

<div class="space-y-5">

    {{-- Top KPI Summary Stat Bar --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
        {{-- 1. System Health --}}
        <div
            class="px-3 py-2.5 sm:p-3.5 rounded-2xl bg-white dark:bg-gray-800 shadow-xs border border-gray-100 dark:border-gray-700/50 flex gap-2.5 sm:gap-3">
            <span
                class="{{ $allHealthy ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} shrink-0">
                @if($allHealthy)
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                @else
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                              d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                @endif
            </span>
            <div class="min-w-0">
                <span class="text-xs font-bold text-gray-400 block mb-1.5">سلامت منابع</span>
                <span
                    class="text-sm font-black {{ $allHealthy ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }} block truncate">
                    {{ $allHealthy ? 'کاملا پایدار' : ($exceededCount > 0 ? reseller_fa_num($exceededCount) . 'تکمیل‌شده' : 'نزدیک به سقف') }}
                </span>
            </div>
        </div>

        {{-- 2. Unlimited Resources --}}
        <div
            class="px-3 py-2.5 sm:p-3.5 rounded-2xl bg-white dark:bg-gray-800 shadow-xs border border-gray-100 dark:border-gray-700/50 flex gap-2.5 sm:gap-3">
            <span
                class="text-indigo-600 dark:text-indigo-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <span class="text-xs font-bold text-gray-400 block mb-1.5">سقف نامحدود</span>
                <span class="text-sm font-black text-gray-900 dark:text-white tabular-nums">
                    {{ reseller_fa_num($unlimitedCount) }} <span class="text-xs font-bold text-gray-400">از {{ reseller_fa_num(count($quotas)) }} منبع</span>
                </span>
            </div>
        </div>

        {{-- 3. Constrained Limits --}}
        <div
            class="px-3 py-2.5 sm:p-3.5 rounded-2xl bg-white dark:bg-gray-800 shadow-xs border border-gray-100 dark:border-gray-700/50 flex gap-2.5 sm:gap-3">
            <span
                class="text-amber-600 dark:text-amber-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4"/>
                </svg>
            </span>
            <div class="min-w-0">
                <span class="text-xs font-bold text-gray-400 block mb-1.5">سقف‌های عددی</span>
                <span class="text-sm font-black text-gray-900 dark:text-white tabular-nums">
                    {{ reseller_fa_num($limitedCount) }} <span
                        class="text-xs font-bold text-gray-400">سقف</span>
                </span>
            </div>
        </div>

        {{-- 4. Active Features --}}
        <div
            class="px-3 py-2.5 sm:p-3.5 rounded-2xl bg-white dark:bg-gray-800 shadow-xs border border-gray-100 dark:border-gray-700/50 flex gap-2.5 sm:gap-3">
            <span
                class="text-purple-600 dark:text-purple-400 shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round"
                          d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <span class="text-xs font-bold text-gray-400 block mb-1.5">قابلیت‌های ویژه</span>
                <span class="text-sm font-black text-gray-900 dark:text-white tabular-nums">
                    {{ reseller_fa_num($activeFeaturesCount) }} <span class="text-xs font-bold text-gray-400">از {{ reseller_fa_num($totalFeaturesCount) }} قابلیت</span>
                </span>
            </div>
        </div>
    </div>

    {{-- Filter (one scrollable row on mobile) --}}
    @php
        // per-filter match counts: drive the empty state when a filter has no quota
        $quotaFilterCounts = ['all' => count($quotas), 'active_modules' => 0, 'limited' => $limitedCount, 'unlimited' => $unlimitedCount, 'warnings' => $warningCount + $exceededCount];
        foreach ($quotas as $fq) { $quotaFilterCounts['active_modules'] += in_array($fq['module'], $activeModuleSlugs, true) ? 1 : 0; }
        $quotaFilterOptions = [
            'all' => 'همه منابع (' . reseller_fa_num(count($quotas)) . ')',
            'active_modules' => 'ماژول‌های فعال این سامانه',
            'limited' => 'دارای سقف عددی (' . reseller_fa_num($limitedCount) . ')',
            'unlimited' => 'نامحدودها (' . reseller_fa_num($unlimitedCount) . ')',
        ];
        if ($warningCount > 0 || $exceededCount > 0) {
            $quotaFilterOptions['warnings'] = 'نزدیک به تکمیل / پر شده (' . reseller_fa_num($warningCount + $exceededCount) . ')';
        }
    @endphp
    <x-ui.segmented-button model="quotaFilter" :options="$quotaFilterOptions" aria-label="فیلتر سقف‌ها"
                           class="max-w-full flex-nowrap! overflow-x-auto scrollbar-thin [&>button]:flex-none! [&_span]:whitespace-nowrap!" />

    {{-- Quotas Grid --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-x-4 gap-y-4">
        @forelse($quotas as $key => $q)
            @php
                $isModuleActive = in_array($q['module'], $activeModuleSlugs, true);
                $isUnlimited = (bool)($q['is_unlimited'] ?? false);
                $isExceeded = (bool)($q['is_exceeded'] ?? false);
                $used = (int)($q['used'] ?? 0);
                $limit = $q['limit'];
                $percent = (int)($q['percent'] ?? 0);
                $remaining = $q['remaining'];
                $unit = $q['unit'] ?? 'مورد';

                $qEnum = QuotaKey::tryFrom($key);
                $qIconColor = match ($qEnum?->styling()['accent'] ?? 'gray') {
                    'emerald' => 'text-emerald-600 dark:text-emerald-400',
                    'indigo' => 'text-indigo-600 dark:text-indigo-400',
                    'teal' => 'text-teal-600 dark:text-teal-400',
                    'amber' => 'text-amber-600 dark:text-amber-400',
                    'blue' => 'text-blue-600 dark:text-blue-400',
                    'purple' => 'text-purple-600 dark:text-purple-400',
                    'cyan' => 'text-cyan-600 dark:text-cyan-400',
                    'sky' => 'text-sky-600 dark:text-sky-400',
                    'rose' => 'text-rose-600 dark:text-rose-400',
                    'violet' => 'text-violet-600 dark:text-violet-400',
                    'fuchsia' => 'text-fuchsia-600 dark:text-fuchsia-400',
                    'pink' => 'text-pink-600 dark:text-pink-400',
                    default => 'text-gray-500 dark:text-gray-400',
                };
                $quotaStyling = $qEnum?->styling() ?? [
                    'bg' => 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 border-gray-200 dark:border-gray-700',
                    'accent' => 'gray',
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>',
                ];
            @endphp

            <div x-show="(quotaFilter === 'all') ||
                         (quotaFilter === 'active_modules' && {{ $isModuleActive ? 'true' : 'false' }}) ||
                         (quotaFilter === 'limited' && !{{ $isUnlimited ? 'true' : 'false' }}) ||
                         (quotaFilter === 'unlimited' && {{ $isUnlimited ? 'true' : 'false' }}) ||
                         (quotaFilter === 'warnings' && ({{ $percent >= 75 ? 'true' : 'false' }} || {{ $isExceeded ? 'true' : 'false' }}))"
                 x-cloak
                 class="row-span-4 grid grid-rows-subgrid gap-y-3 p-4 sm:p-5 rounded-2xl bg-white dark:bg-gray-800 shadow-xs border border-gray-100 dark:border-gray-700/50 hover:border-gray-200 dark:hover:border-gray-600 transition-colors {{ !$isModuleActive ? 'opacity-85' : '' }}">

                {{-- Card Top Row: Icon + Module Tag + Status Pill --}}
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2.5 min-w-0 flex-1">
                            <span class="{{ $qIconColor }} shrink-0 mt-0.5">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    {!! $quotaStyling['icon'] !!}
                                </svg>
                            </span>
                            <div class="min-w-0">
                                <span class="text-xs font-bold text-gray-900 dark:text-white block line-clamp-2 leading-5"
                                      title="{{ $q['title'] }}">
                                    {{ $q['title'] }}
                                </span>
                                <span class="block mt-0.5 text-[11px] text-gray-400 dark:text-gray-500">
                                    {{ $q['module_title'] }}
                                    @if(!$isModuleActive)
                                        · <span class="text-amber-600 dark:text-amber-400 font-bold" title="ماژول مربوطه برای این سامانه غیرفعال است">ماژول غیرفعال</span>
                                    @endif
                                </span>
                            </div>
                        </div>

                        {{-- Status Pill --}}
                        <div class="shrink-0">
                            @if($isUnlimited)
                            @elseif($isExceeded || $percent >= 100)
                                <x-ui.badge variant="rose" dot>تکمیل ظرفیت</x-ui.badge>
                            @elseif($percent >= 75)
                                <x-ui.badge variant="amber" dot>{{ reseller_fa_num($percent) }}٪ مصرف</x-ui.badge>
                            @endif
                        </div>
                    </div>

                    {{-- Usage / Limit Metric Numbers --}}
                    <div class="self-end">
                        <div class="flex items-baseline justify-between gap-2">
                            <span class="text-2xl font-black text-gray-900 dark:text-white tabular-nums tracking-tight">
                                {{ reseller_fa_num($used) }}
                            </span>
                            <span class="text-xs font-bold text-gray-500 dark:text-gray-400">
                                سقف:
                                @if($isUnlimited)
                                    <span class="text-emerald-600 dark:text-emerald-400 font-black">نامحدود</span>
                                @else
                                    <strong
                                        class="text-gray-800 dark:text-gray-200">{{ reseller_fa_num($limit) }}</strong> {{ $unit }}
                                @endif
                            </span>
                        </div>
                    </div>

                    {{-- Solid Progress Bar --}}
                    @if($isUnlimited)
                        <div class="self-center h-2 rounded-full border border-dashed border-emerald-300 dark:border-emerald-700/70" title="بدون سقف" aria-hidden="true"></div>
                    @else
                        <x-ui.progress :value="min(100, $percent)" :show-percent="false"
                                       :color="$isExceeded || $percent >= 90 ? 'rose' : ($percent >= 75 ? 'amber' : 'indigo')" class="self-center" />
                    @endif

                {{-- Footer Info: Remaining Count or Unlimited Tag --}}
                <div
                    class="pt-3 border-t border-gray-100 dark:border-gray-700/50 flex items-center justify-between gap-2 text-xs whitespace-nowrap">
                    @if($isUnlimited)
                        <span class="text-emerald-600 dark:text-emerald-400 font-bold flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M5 13l4 4L19 7"/>
                            </svg>
                            ظرفیت نامحدود در پلن
                        </span>
                    @elseif($isExceeded)
                        <span class="text-rose-600 dark:text-rose-400 font-bold flex items-center gap-1">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                      d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                            سقف مجاز تکمیل شده است
                        </span>
                    @else
                        <span class="text-gray-500 dark:text-gray-400">
                            باقی‌مانده: <strong
                                class="text-gray-800 dark:text-gray-200 font-black">{{ reseller_fa_num($remaining) }}</strong> {{ $unit }}
                        </span>
                    @endif

                    <x-ui.link-button :href="route('reseller.tenants.edit', $tenant->id)" :arrow="false" class="px-2.5! py-1!">تغییر سقف</x-ui.link-button>
                </div>
            </div>
        @empty
            <x-ui.empty-state class="col-span-full" title="هیچ اطلاعات سقفی برای این سامانه ثبت نشده است." :description="null" />
        @endforelse
        @if(count($quotas))
            <div class="col-span-full" x-cloak x-show="({{ json_encode($quotaFilterCounts) }})[quotaFilter] === 0">
                <x-ui.empty-state title="منبعی با این فیلتر یافت نشد" :description="null" />
            </div>
        @endif
    </div>
</div>
</div>
