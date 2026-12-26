@php
    use App\Models\TenantModule;
    use Modules\ResellerHub\App\Enums\QuotaKey;
    use Modules\ResellerHub\App\Services\TenantProvisioningService;

    $features = $quotasSummary['features'] ?? [];

    // Resolve active modules from DB, or fallback to package modules
    $displayModules = $tenant->modules;
    if ($displayModules->isEmpty() && $tenant->package && is_array($tenant->package->modules)) {
        $packageSlugs = array_values(array_map('strtolower', array_map('trim', $tenant->package->modules)));
        $synthesized = [];
        foreach ($packageSlugs as $slug) {
            $synthesized[] = new TenantModule([
                'tenant_id' => $tenant->id,
                'module_slug' => $slug,
                'is_active' => true,
                'expires_at' => $tenant->plan_expires_at,
            ]);
        }
        $displayModules = collect($synthesized);
    }

    $activeModules = $displayModules->where('is_active', true);
    $activeModuleSlugs = $activeModules->pluck('module_slug')->toArray();
    $totalActiveFeaturesCount = collect($features)->where('is_enabled', true)->count();

    // System modules list for identifying inactive ones (Injected from Controller with Cache fallback)
    $systemModulesList = $systemModulesList ?? \Illuminate\Support\Facades\Cache::remember(
        'resellerhub_system_active_modules',
        3600,
        fn() => \App\Models\Module::where('installed', true)
            ->where('active', true)
            ->whereNotIn('slug', ['resellerhub', 'settings', 'admin', 'core'])
            ->get()
    );
    $allKnownModules = [];
    foreach ($systemModulesList as $sMod) {
        $sSlug = strtolower(trim($sMod->slug));
        $allKnownModules[$sSlug] = [
            'title' => TenantProvisioningService::resolveModuleTitle($sSlug),
            'icon' => match ($sSlug) {
                'booking' => 'calendar',
                'clients' => 'users',
                'services' => 'receipt',
                'reminders' => 'bell',
                'market' => 'shopping-cart',
                'sms' => 'chat',
                'workflows' => 'refresh',
                'accounting' => 'credit-card',
                default => 'cube',
            },
        ];
    }

    $inactiveSystemModules = array_diff_key($allKnownModules, array_flip($activeModuleSlugs));
@endphp

@php
    $modBadges = ($activeModules->count() ? '<x>' : '') . ($totalActiveFeaturesCount ? '<x>' : '');
@endphp
<div class="space-y-4 sm:space-y-5">
    {{-- Header box: title + (desktop) counts and edit link / (mobile) kebab --}}
    <x-ui.card title="ماژول‌ها و قابلیت‌های فعال سامانه" icon-tone="emerald"
               tip="لایسنس ماژول‌های نصب‌شده و وضعیت فعال‌سازی قابلیت‌های اختصاصی هر بخش"
               body-class="hidden" header-class="border-b-0! max-sm:flex-nowrap!">
        <x-slot:icon>
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
        </x-slot:icon>
        <x-slot:actions>
            <div class="flex items-center gap-2 flex-wrap ms-auto">
                @if($activeModules->count())
                    <x-ui.badge variant="emerald" class="max-sm:hidden">{{ reseller_fa_num($activeModules->count()) }} ماژول فعال</x-ui.badge>
                @endif
                @if($totalActiveFeaturesCount)
                    <x-ui.badge variant="indigo" class="max-sm:hidden">{{ reseller_fa_num($totalActiveFeaturesCount) }} قابلیت تخصصی فعال</x-ui.badge>
                @endif
                <x-ui.link-button :href="route('reseller.tenants.edit', $tenant->id)" tone="amber" :arrow="false" :class="$lbIcon . ' max-sm:hidden'">
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>ویرایش ماژول‌ها و امکانات</span>
                </x-ui.link-button>
                <x-ui.kebab-menu class="sm:hidden" size="sm" label="عملیات ماژول‌ها" width="w-56">
                    <x-portal.dropdown-item icon="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" :href="route('reseller.tenants.edit', $tenant->id)">ویرایش ماژول‌ها و امکانات</x-portal.dropdown-item>
                </x-ui.kebab-menu>
            </div>
        </x-slot:actions>
    </x-ui.card>

    {{-- Mobile: counts sit on the page above the module cards --}}
    @if($modBadges)
        <div class="sm:hidden flex flex-wrap items-center gap-2">
            @if($activeModules->count())
                <x-ui.badge variant="emerald">{{ reseller_fa_num($activeModules->count()) }} ماژول فعال</x-ui.badge>
            @endif
            @if($totalActiveFeaturesCount)
                <x-ui.badge variant="indigo">{{ reseller_fa_num($totalActiveFeaturesCount) }} قابلیت تخصصی فعال</x-ui.badge>
            @endif
        </div>
    @endif

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-5">
            @forelse($displayModules as $mod)
                @php
                    $modSlug = $mod->module_slug;
                    $modTitle = TenantProvisioningService::resolveModuleTitle($modSlug);
                    $modFeatures = collect($features)->where('module', $modSlug);
                    $activeModFeaturesCount = $modFeatures->where('is_enabled', true)->count();

                    $modIconSvg = match ($modSlug) {
                        'booking' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
                        'clients' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>',
                        'services' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>',
                        'reminders' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>',
                        'market' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"/>',
                        default => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>'
                    };
                @endphp

                <div
                    class="rounded-2xl border border-gray-100 dark:border-gray-700/50 bg-white dark:bg-gray-800 shadow-xs {{ $mod->is_active ? '' : 'opacity-70' }} p-4 sm:p-5 space-y-4 flex flex-col justify-between">

                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="text-indigo-600 dark:text-indigo-400 shrink-0">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        {!! $modIconSvg !!}
                                    </svg>
                                </span>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-black text-gray-900 dark:text-white">{{ $modTitle }}</h3>
                                        <span class="text-xs text-gray-400 font-mono">({{ $modSlug }})</span>
                                    </div>
                                </div>
                            </div>

                            <div class="shrink-0">
                                @if($mod->is_active)
                                    <x-ui.badge variant="emerald" dot size="md">فعال</x-ui.badge>
                                @else
                                    <x-ui.badge variant="gray" dot size="md">غیرفعال</x-ui.badge>
                                @endif
                            </div>
                        </div>

                        {{-- Capabilities Sub-grid --}}
                        @if($modFeatures->isNotEmpty())
                            <div class="pt-2 border-t border-gray-100 dark:border-gray-700/60 space-y-2.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span
                                        class="font-bold text-gray-700 dark:text-gray-300">قابلیت‌های تخصصی این ماژول:</span>
                                    <span class="font-bold text-indigo-600 dark:text-indigo-400">
                                        {{ reseller_fa_num($activeModFeaturesCount) }} از {{ reseller_fa_num($modFeatures->count()) }} فعال
                                    </span>
                                </div>

                                <div class="grid grid-cols-1 xl:grid-cols-2 gap-2">
                                    @foreach($modFeatures as $fKey => $f)
                                        @php
                                            $fEnabled = (bool)($f['is_enabled'] ?? false);
                                            $fEnum = QuotaKey::tryFrom($fKey);
                                            $fIconSvg = $fEnum?->styling()['icon'] ?? '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>';
                                        @endphp

                                        <div
                                            class="p-2.5 rounded-xl border flex items-center justify-between gap-2 {{ $fEnabled ? 'bg-gray-50/80 dark:bg-gray-900/40 border-gray-100 dark:border-gray-700/70' : 'bg-gray-50/40 dark:bg-gray-900/20 border-gray-100/70 dark:border-gray-800 opacity-60' }}">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <span
                                                    class="{{ $fEnabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-400' }} flex items-center justify-center shrink-0">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                         viewBox="0 0 24 24">
                                                        {!! $fIconSvg !!}
                                                    </svg>
                                                </span>
                                                <span class="text-xs font-bold text-gray-800 dark:text-gray-200 truncate"
                                                      title="{{ $f['description'] ?? $f['title'] }}">
                                                    {{ $f['title'] }}
                                                </span>
                                            </div>

                                            @if($fEnabled)
                                                <svg class="w-4 h-4 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" aria-label="فعال"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                            @else
                                                <span class="size-2 rounded-full bg-gray-300 dark:bg-gray-600 shrink-0 me-1" title="غیرفعال" aria-label="غیرفعال"></span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="pt-2 border-t border-gray-100 dark:border-gray-700/60">
                                <div
                                    class="p-2.5 rounded-xl bg-gray-50/80 dark:bg-gray-900/40 border border-gray-100 dark:border-gray-700/70 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                    <svg class="w-4 h-4 text-emerald-500 shrink-0" fill="none" stroke="currentColor"
                                         viewBox="0 0 24 24" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    <span>تمامی قابلیت‌ها و منوهای استاندارد این ماژول برای سامانه فعال و در دسترس می‌باشند.</span>
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Module Footer --}}
                    <div class="pt-3 border-t border-gray-100 dark:border-gray-700/60 flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-1 text-[11px] text-gray-400 tabular-nums min-w-0">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            @if($mod->expires_at)
                                انقضا: {{ reseller_format_jalali($mod->expires_at, 'Y/m/d') }}
                            @else
                                اعتبار تابع اشتراک سامانه
                            @endif
                        </span>
                        <x-ui.link-button :href="route('reseller.tenants.edit', $tenant->id)" tone="amber">تنظیمات ماژول</x-ui.link-button>
                    </div>
                </div>
            @empty
                <x-ui.empty-state class="col-span-full"
                                  title="هیچ ماژولی برای این سامانه تعریف یا فعال نشده است."
                                  description="می‌توانید با استفاده از دکمه «ویرایش ماژول‌ها و امکانات»، ماژول‌های مدنظر را به این CRM تخصیص دهید.">
                    <x-slot:icon>
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                    </x-slot:icon>
                </x-ui.empty-state>
            @endforelse
        </div>

    {{-- Inactive system modules: own box; list rows (one per row on mobile, columns on desktop) --}}
    @if(!empty($inactiveSystemModules))
        <x-ui.card title="سایر ماژول‌ها (غیرفعال)" icon-tone="gray"
                   tip="این ماژول‌ها در صورت ارتقای بسته یا ویرایش دسترسی‌ها، قابل فعال‌سازی هستند."
                   body-class="p-4 sm:p-6 pt-2! sm:pt-3!" header-class="border-b-0! pb-0!">
            <x-slot:icon>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </x-slot:icon>
            <x-slot:actions>
                <div class="flex items-center gap-2 ms-auto">
                    <x-ui.badge variant="gray">{{ reseller_fa_num(count($inactiveSystemModules)) }} ماژول</x-ui.badge>
                    <x-ui.link-button :href="route('reseller.tenants.edit', $tenant->id)" variant="solid" :arrow="false" :class="$lbIcon . ' max-sm:hidden'">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                        <span>افزودن و فعال‌سازی ماژول‌ها</span>
                    </x-ui.link-button>
                </div>
            </x-slot:actions>

            <ul class="pt-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-x-6">
                @php
                    // no bottom border on the last item of each column (nothing below it): 1 col / sm 2 / lg 3 / 2xl 4
                    $inCount = count($inactiveSystemModules);
                    $inLastRow = fn ($i, $cols) => $i + $cols >= $inCount;
                @endphp
                @foreach(array_values($inactiveSystemModules) as $inIdx => $inMod)
                    @php($inSlug = array_keys($inactiveSystemModules)[$inIdx])
                    <li @class([
                        'flex items-center gap-2 py-2.5 border-gray-100 dark:border-gray-700/50 min-w-0',
                        $inLastRow($inIdx, 1) ? 'border-b-0' : 'border-b',
                        $inLastRow($inIdx, 2) ? 'sm:border-b-0' : 'sm:border-b',
                        $inLastRow($inIdx, 3) ? 'lg:border-b-0' : 'lg:border-b',
                        $inLastRow($inIdx, 4) ? '2xl:border-b-0' : '2xl:border-b',
                    ])>
                        <span class="w-1.5 h-1.5 rounded-full bg-gray-300 dark:bg-gray-600 shrink-0"></span>
                        <span class="text-xs font-bold text-gray-700 dark:text-gray-300 truncate">{{ $inMod['title'] }}</span>
                        <span class="ms-auto text-[10px] font-mono text-gray-400 dark:text-gray-500 dir-ltr shrink-0">{{ $inSlug }}</span>
                    </li>
                @endforeach
            </ul>

            <x-ui.link-button :href="route('reseller.tenants.edit', $tenant->id)" variant="solid" :arrow="false" :class="$lbIcon . ' sm:hidden w-full justify-center py-2.5 mt-4'">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                <span>افزودن و فعال‌سازی ماژول‌ها</span>
            </x-ui.link-button>
        </x-ui.card>
    @endif
</div>
