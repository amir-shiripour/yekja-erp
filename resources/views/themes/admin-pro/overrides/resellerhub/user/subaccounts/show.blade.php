@php
    use App\Tenancy\TenantManager;
    use Modules\ResellerHub\App\Enums\InvoiceStatus;
    use Modules\ResellerHub\App\Helpers\ResellerHelper;
@endphp
@extends('layouts.user')

@section('title', 'جزئیات حساب کاربر زیرمجموعه: ' . $subAccount->name)

@php
    $modulesMap = ($availableModules ?? collect())->keyBy('slug');
    $packagesJson = ($packages ?? collect())->map(function ($p) use ($modulesMap) {
        $pMods = $p->modules ?? [];
        $pFeats = $p->features ?? [];
        $activePeriods = is_array($p->active_periods) ? array_values($p->active_periods) : [];

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug ?? null,
            'description' => $p->description ?? '',
            'icon' => $p->icon ?: 'cube',
            'color' => $p->color ?: 'indigo',
            'color_hex' => $p->color_hex,
            'modules' => $pMods,
            'modules_count' => count($pMods),
            'features' => $pFeats,
            'features_count' => count($pFeats),
            'limits' => $p->limits ?? [],
            'price_type' => $p->price_type ?? 'subscription',
            'active_periods' => $activePeriods,
            'monthly_price' => (int)($p->monthly_price ?? 0),
            'quarterly_price' => (int)($p->quarterly_price ?? 0),
            'semi_annual_price' => (int)($p->semi_annual_price ?? 0),
            'yearly_price' => (int)($p->yearly_price ?? 0),
            'one_time_price' => (int)($p->one_time_price ?? 0),
            'setup_fee' => (int)($p->setup_fee ?? 0),

            'final_monthly_price' => (int)($p->final_monthly_price ?? 0),
            'final_quarterly_price' => (int)($p->final_quarterly_price ?? 0),
            'final_semi_annual_price' => (int)($p->final_semi_annual_price ?? 0),
            'final_yearly_price' => (int)($p->final_yearly_price ?? 0),
            'final_one_time_price' => (int)($p->final_one_time_price ?? 0),
            'final_setup_fee' => (int)($p->final_setup_fee ?? 0),

            'discount_type' => $p->discount_type ?? 'percent',
            'discount_value' => (float)($p->discount_value ?? 0),

            'modules_titles' => collect($pMods)->map(fn($s) => ResellerHelper::getModuleTitle($s))->values(),
        ];
    })->values();

    $modulesListForJs = ($availableModules ?? collect())->map(function ($m) {
        $title = ResellerHelper::getModuleTitle($m->slug);
        return [
            'slug' => $m->slug,
            'name' => $title,
            'title' => $title,
            'is_allowed' => $m->is_allowed,
        ];
    })->values();

    $resellerData = [
        'id' => $reseller->id,
    ];

    $lbIcon = '[&>span]:inline-flex [&>span]:items-center [&>span]:justify-center [&>span]:gap-1.5';
    $copyPlain = 'size-5! bg-transparent! border-0! shadow-none! text-gray-400! hover:text-indigo-600! dark:hover:text-indigo-400! [&.shadow-md]:bg-transparent! [&.shadow-md]:text-emerald-600! [&_svg.text-white]:text-emerald-600!';
    // list frame: a card from xl, transparent below it (the rows are cards on the page there)
    $listFrame = 'max-xl:bg-transparent! max-xl:border-0! max-xl:shadow-none! max-xl:rounded-none!';
    $listHeader = 'max-xl:px-0! max-xl:pt-0! max-xl:pb-4! max-xl:border-b-0! max-xl:[&_h2+*]:shrink-0';
    $rowsClass = 'space-y-2.5 [&>div]:flex [&>div]:flex-wrap [&>div]:items-center [&>div]:justify-between [&>div]:gap-x-3 [&>div]:gap-y-1 [&_dt]:shrink-0 [&_dt]:text-gray-500 dark:[&_dt]:text-gray-400 [&_dd]:min-w-0';
    $theadClass = 'border-b border-gray-100 dark:border-gray-700/40 bg-gray-50/60 dark:bg-gray-900/35 text-gray-500 dark:text-gray-400 text-xs [&>th]:py-3.5 [&>th]:px-4 2xl:[&>th]:px-5 [&>th]:font-bold [&>th]:whitespace-nowrap [&>th]:text-start';
    $trowClass = 'hover:bg-indigo-50/25 dark:hover:bg-indigo-950/20 transition-colors [&>td]:py-4 [&>td]:px-4 2xl:[&>td]:px-5';
    $icon = [
        'external' => 'M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14',
        'plus' => 'M12 4v16m8-8H4',
        'edit' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        'pause' => 'M10 9v6m4-6v6m7-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'check' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
        'trash' => 'M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16',
        'user' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
        'tenant' => 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
        'clock' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
        'modules' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
        'quota' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
        'invoice' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
        'order' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
        'view' => 'M15 12a3 3 0 11-6 0 3 3 0 016 0z M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z',
    ];

    $isActive = $subAccount->status === 'active';
    $tenantManager = app(TenantManager::class);
    $tenantList = $allTenants ?? collect($subAccount->tenant ? [$subAccount->tenant] : []);
    $tenantCount = $tenantList->count();
    $perPage = 15; // tenants per page; the controller sends all of them
    $tenantPage = \Illuminate\Pagination\Paginator::resolveCurrentPage('tenants_page');
    $tenantsPager = new \Illuminate\Pagination\LengthAwarePaginator(
        $tenantList->forPage($tenantPage, $perPage), $tenantCount, $perPage, $tenantPage,
        ['path' => request()->url(), 'pageName' => 'tenants_page']
    );
    $tenantRow = function ($t) use ($tenantManager) {
        $days = $t->plan_expires_at ? (int) ceil(now()->diffInDays($t->plan_expires_at, false)) : null;
        return [
            'loginUrl' => $tenantManager->getTenantUrl($t, 'login'),
            'status' => match ($t->status) {
                'active' => ['emerald', 'فعال و برخط'],
                'suspended' => ['rose', 'معلق'],
                'pending_payment' => ['amber', 'در انتظار پرداخت'],
                default => ['neutral', 'منقضی'],
            },
            'expires' => $t->plan_expires_at ? reseller_format_jalali($t->plan_expires_at) : null,
            'days' => $days,
            'daysLabel' => is_null($days) ? null : ($days > 0 ? reseller_fa_num($days) . ' روز مانده' : 'منقضی شده'),
        ];
    };

    // The summary covers every connected system: most accounts have no single main `tenant`,
    // and the old cards then said «فاقد سامانه» and «۰ ماژول» beside a list of systems.
    $onlyTenant = $tenantCount === 1 ? $tenantList->first() : null;
    $nextTenant = $onlyTenant ?? $tenantList->filter(fn ($t) => $t->status === 'active' && $t->plan_expires_at?->isFuture())->sortBy('plan_expires_at')->first();
    $nextRow = $nextTenant ? $tenantRow($nextTenant) : null;
    $moduleRows = $tenantList
        ->flatMap(fn ($t) => $t->modules
            ->filter(fn ($m) => $m->is_active && !($m->expires_at && now()->greaterThan($m->expires_at)))
            ->map(fn ($m) => strtolower(trim((string) $m->module_slug)))->unique())
        ->countBy()->sortDesc();

    $deleteTenants = $subAccount->getConnectedTenants();
    $deletePayload = [
        'id' => $subAccount->id,
        'name' => $subAccount->name,
        'company' => $subAccount->company_name ?? '',
        'tenants_count' => $deleteTenants->count(),
        'tenants' => $deleteTenants->map(fn ($t) => ['id' => $t->id, 'name' => $t->name ?: $t->subdomain, 'subdomain' => $t->subdomain, 'status' => $t->status])->values(),
        'delete_url' => route('reseller.sub-accounts.destroy', $subAccount->id),
    ];

    $tabIcon = fn ($d) => '<svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="' . $d . '"/></svg>';
    $subTabs = [
        ['key' => 'tenants', 'label' => 'سامانه‌ها', 'short' => 'سامانه‌ها', 'badge' => reseller_fa_num($tenantCount), 'icon' => $tabIcon($icon['tenant'])],
        ['key' => 'profile', 'label' => 'اطلاعات و تنظیمات', 'short' => 'اطلاعات', 'icon' => $tabIcon($icon['user'])],
        ['key' => 'modules', 'label' => 'ماژول‌ها و امکانات', 'short' => 'ماژول‌ها', 'badge' => reseller_fa_num($moduleRows->count()), 'icon' => $tabIcon($icon['modules'])],
        ['key' => 'invoices', 'label' => 'سوابق مالی و فاکتورها', 'short' => 'فاکتورها', 'badge' => reseller_fa_num($invoices->count()), 'icon' => $tabIcon($icon['invoice'])],
        ['key' => 'orders', 'label' => 'سفارشات آنلاین', 'short' => 'سفارش‌ها', 'badge' => reseller_fa_num($orders->count()), 'icon' => $tabIcon($icon['order'])],
    ];
    $searchTerm = $subAccount->email ?: $subAccount->name;

    $quotaRows = [];
    $invLimit = $subAccount->getLimit('invoices');
    $invUsed = $subAccount->invoices_count ?? $subAccount->invoices()->count();
    $invRemaining = $subAccount->remainingInvoiceQuota();
    $quotaRows[] = [
        'title' => 'سقف فاکتورها',
        'badge' => is_null($invLimit) ? ['indigo', 'نامحدود'] : ($invRemaining > 0 ? ['emerald', reseller_fa_num(number_format($invRemaining)) . ' باقیمانده'] : ['rose', 'تکمیل شده']),
        'label' => 'مصرف شده',
        'value' => reseller_fa_num(number_format($invUsed)) . (is_null($invLimit) ? ' فاکتور' : ' از ' . reseller_fa_num(number_format($invLimit))),
    ];
    foreach (($subAccount->limits ?? []) as $limitKey => $limitVal) {
        if (in_array($limitKey, ['invoices', 'tenants'], true) || empty($limitVal)) continue;
        $quotaRows[] = ['title' => 'ماژول ' . ResellerHelper::getModuleTitle($limitKey), 'badge' => null, 'label' => 'سقف مصرف تعیین‌شده', 'value' => 'حداکثر ' . reseller_fa_num(number_format((int) $limitVal))];
    }
@endphp

@section('content')
    @include('resellerhub::user.packages.partials.icons-script')

    <script>
        window.subAccountDetailConfig = {
            id: {{ $subAccount->id }},
            name: {!! json_encode($subAccount->name, JSON_UNESCAPED_UNICODE) !!},
            mobile: {!! json_encode($subAccount->mobile ?? '', JSON_UNESCAPED_UNICODE) !!},
            email: {!! json_encode($subAccount->email ?? '', JSON_UNESCAPED_UNICODE) !!},
            company_name: {!! json_encode($subAccount->company_name ?? '', JSON_UNESCAPED_UNICODE) !!},
            status: {!! json_encode($subAccount->status, JSON_UNESCAPED_UNICODE) !!},
            packages: {!! json_encode($packagesJson, JSON_UNESCAPED_UNICODE) !!},
            modules: {!! json_encode($modulesListForJs ?? [], JSON_UNESCAPED_UNICODE) !!},
            catalog: {!! json_encode($catalog ?? [], JSON_UNESCAPED_UNICODE) !!},
            reseller: {!! json_encode($resellerData) !!},
            financialSettings: {!! json_encode($financialSettings ?? []) !!},
            invoiceNumbering: {!! json_encode($invoiceNumbering ?? []) !!},
            currency: {!! json_encode($currency ?? 'toman') !!},
            currencyLabel: {!! json_encode($currencyLabel ?? 'تومان', JSON_UNESCAPED_UNICODE) !!},
            baseDomain: {!! json_encode($baseDomain ?? request()->getHost(), JSON_UNESCAPED_UNICODE) !!},
            defaultDuration: '{{ $defaultDuration ?? 12 }}',
            storeTenantUrl: "{{ route('reseller.tenants.store') }}",
            checkSubdomainUrl: "{{ route('reseller.tenants.check-subdomain') }}",
            csrfToken: '{{ csrf_token() }}',
            toggleStatusUrl: "{{ route('reseller.sub-accounts.toggle-status', $subAccount->id) }}",
            deletePayload: {!! json_encode($deletePayload, JSON_UNESCAPED_UNICODE) !!}
        };
    </script>

    {{-- an unknown #tab already falls back to the first one inside subAccountDetailManager --}}
    <div x-data="subAccountDetailManager()"
         x-effect="lockScroll(showToggleModal || quickProvisionModalOpen)"
         class="max-w-screen-2xl mx-auto space-y-6 sm:space-y-8 relative max-sm:[&_h2]:text-base!">

        {{-- Header: labelled buttons on desktop, one kebab menu on mobile --}}
        <header class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs p-4 sm:p-6">
            <div class="flex sm:flex-wrap items-start sm:items-center justify-between gap-2 sm:gap-x-6 sm:gap-y-3">
                <div class="flex items-start sm:items-center gap-2 sm:gap-3 min-w-0 max-sm:flex-1">
                    <x-ui.back-button :href="route('reseller.sub-accounts.index')" label="بازگشت به لیست" class="max-sm:h-9" />
                    <div class="min-w-0 max-sm:flex-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <h1 class="min-w-0 max-sm:w-full max-sm:pt-1.5 text-base sm:text-2xl font-black text-gray-900 dark:text-white tracking-tight wrap-anywhere">{{ $subAccount->name }}</h1>
                        @if($subAccount->isOnlinePurchase())
                            <x-ui.badge variant="purple" class="max-sm:hidden">خرید آنلاین</x-ui.badge>
                            {{-- below sm: a quiet line under the name instead of a pill --}}
                            <span class="sm:hidden inline-flex items-center gap-1 text-[11px] font-bold text-purple-700 dark:text-purple-300">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['order'] }}"/></svg>
                                خرید آنلاین
                            </span>
                        @endif
                    </div>
                </div>

                <x-ui.kebab-menu class="sm:hidden" label="عملیات کاربر زیرمجموعه" width="w-56">
                    @if($subAccount->tenant)
                        <x-portal.dropdown-item :icon="$icon['external']" x-on:click="document.getElementById('sub-account-login-form')?.requestSubmit()">ورود به سامانه</x-portal.dropdown-item>
                    @else
                        <x-portal.dropdown-item :icon="$icon['plus']" x-on:click="openQuickProvisionForSub()">ساخت سامانه جدید</x-portal.dropdown-item>
                    @endif
                    <x-portal.dropdown-item :icon="$icon['edit']" :href="route('reseller.sub-accounts.edit', $subAccount->id)">ویرایش کاربر</x-portal.dropdown-item>
                    <x-portal.dropdown-item :icon="$icon[$isActive ? 'pause' : 'check']" x-on:click="showToggleModal = true">{{ $isActive ? 'تعلیق' : 'فعال‌سازی' }}</x-portal.dropdown-item>
                    <x-portal.dropdown-item :icon="$icon['trash']" :danger="true" x-on:click="openSubAccountDeleteModal(window.subAccountDetailConfig.deletePayload)">حذف</x-portal.dropdown-item>
                </x-ui.kebab-menu>

                <div class="max-sm:hidden flex flex-wrap items-center justify-end gap-2 ms-auto">
                    <x-ui.link-button tone="rose" :arrow="false" :class="$lbIcon . ' py-2'" :title="__('resellerhub::messages.subaccounts.delete_tooltip')"
                                      x-on:click="openSubAccountDeleteModal(window.subAccountDetailConfig.deletePayload)">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['trash'] }}"/></svg>
                        <span>حذف</span>
                    </x-ui.link-button>
                    <x-ui.link-button :tone="$isActive ? 'gray' : 'emerald'" :arrow="false" :class="$lbIcon . ' py-2'" :title="$isActive ? 'تعلیق موقت حساب' : 'فعال‌سازی مجدد حساب'"
                                      x-on:click="showToggleModal = true">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon[$isActive ? 'pause' : 'check'] }}"/></svg>
                        <span>{{ $isActive ? 'تعلیق' : 'فعال‌سازی' }}</span>
                    </x-ui.link-button>
                    <x-ui.link-button tone="amber" :arrow="false" :class="$lbIcon . ' py-2'" :href="route('reseller.sub-accounts.edit', $subAccount->id)">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['edit'] }}"/></svg>
                        <span>ویرایش کاربر</span>
                    </x-ui.link-button>
                    @if($subAccount->tenant)
                        <form id="sub-account-login-form" method="POST" action="{{ route('reseller.tenants.login-as', $subAccount->tenant->id) }}" target="_blank" class="m-0">
                            @csrf
                            <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' py-2'" data-prevent-double-click x-on:click="$el.closest('form').requestSubmit()">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                                <span>ورود به سامانه</span>
                            </x-ui.link-button>
                        </form>
                    @else
                        <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' py-2'" x-on:click="openQuickProvisionForSub()">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                            <span>ساخت سامانه جدید</span>
                        </x-ui.link-button>
                    @endif
                </div>
            </div>
        </header>

        {{-- Summary: one per row on mobile with the icon in the corner --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 [&>*]:min-w-0 [&_p]:text-base! sm:[&_p]:text-xl! [&_p]:line-clamp-2 [&_p]:wrap-anywhere max-sm:[&>*]:relative max-sm:[&>*]:p-3! max-sm:[&>*]:flex-col! max-sm:[&>*]:justify-start! max-sm:[&>*]:text-start! max-sm:[&>*>div:first-child]:order-1! max-sm:[&_.leading-snug]:order-0! max-sm:[&_.leading-snug]:mt-0! max-sm:[&_.leading-snug]:pe-11 max-sm:[&_.leading-snug]:min-h-7 max-sm:[&>*>div>div]:justify-start! max-sm:[&>*>div>div]:mt-1! max-sm:[&>*>div>div]:gap-x-1! max-sm:[&>*>div:last-child]:absolute max-sm:[&>*>div:last-child]:top-3 max-sm:[&>*>div:last-child]:left-3 max-sm:[&>*>div:last-child]:size-9! max-sm:[&>*>div:last-child]:rounded-xl! max-sm:[&>*>div:last-child>svg]:size-5! [&_.leading-snug]:text-gray-600! dark:[&_.leading-snug]:text-gray-300!">
            <x-ui.kpi-card label="وضعیت حساب" :value="$subAccount->status_label" :variant="$isActive ? 'emerald' : 'rose'" :subtitle="reseller_fa_num($subAccount->jalali_created_at)">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="سامانه ابری" :title="$onlyTenant?->name"
                           :value="$onlyTenant ? $onlyTenant->name : ($tenantCount ? reseller_fa_num(number_format($tenantCount)) : 'فاقد سامانه')"
                           :unit="$tenantCount > 1 ? 'سامانه' : null"
                           :subtitle="$onlyTenant ? $tenantManager->getTenantDisplayUrl($onlyTenant) : ($tenantCount ? reseller_fa_num(number_format($tenantList->where('status', 'active')->count())) . ' سامانه فعال' : 'ثبت نشده')">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tenant'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card :label="$tenantCount > 1 ? 'نزدیک‌ترین انقضای لایسنس' : 'انقضای لایسنس سامانه'" variant="amber"
                           :value-class="$nextRow && !is_null($nextRow['days']) && $nextRow['days'] <= 7 ? 'text-rose-600 dark:text-rose-400' : 'text-gray-900 dark:text-white'"
                           :value="$tenantCount ? ($nextRow['expires'] ?? 'نامحدود') : '—'"
                           :subtitle="$tenantCount ? ($nextRow['daysLabel'] ?? 'اشتراک بدون محدودیت') : 'ثبت نشده'">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['clock'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>
            <x-ui.kpi-card label="ماژول‌های فعال" variant="indigo" :value="reseller_fa_num($moduleRows->count())" unit="ماژول" subtitle="سرویس‌های در دسترس">
                <x-slot:icon><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['modules'] }}"/></svg></x-slot:icon>
            </x-ui.kpi-card>
        </div>

        {{-- Tab bar: full pill bar from md; one scrollable segmented row below md --}}
        <div class="max-md:hidden bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700/50 shadow-xs [&>div]:border-b-0 [&>div]:rounded-2xl">
            <x-ui.responsive-tabs :tabs="$subTabs" active-var="activeTab" select-fn="setTab" :primary-count="2" />
        </div>
        <div class="md:hidden -mx-0.5">
            <x-ui.segmented-button model="activeTab" :options="collect($subTabs)->mapWithKeys(fn ($t) => [$t['key'] => ['label' => $t['short'], 'badge' => $t['badge'] ?? null]])->all()"
                                   aria-label="بخش‌های پرونده کاربر زیرمجموعه" x-on:change="setTab($event.detail)"
                                   class="max-w-full flex-nowrap! overflow-x-auto scrollbar-thin [&>button]:flex-none! [&_span]:whitespace-nowrap!" />
        </div>

        {{-- Tab: connected systems --}}
        <div x-show="activeTab === 'tenants'" x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
             class="space-y-5">
            <x-ui.card title="سامانه‌های متصل" :class="$listFrame" :header-class="$listHeader . ' max-sm:flex-wrap!'" body-class="flex-1">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['tenant'] }}"/></svg></x-slot:icon>
                @if($tenantCount)
                    <x-slot:actions>
                        <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' ms-auto'" x-on:click="openQuickProvisionForSub()">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                            <span>افزودن سامانه جدید</span>
                        </x-ui.link-button>
                    </x-slot:actions>
                @endif

                @if(!$tenantCount)
                    <div class="xl:p-6">
                        <x-ui.empty-state title="فاقد سامانه فعال" :description="false">
                            <x-slot:actions>
                                <x-ui.link-button variant="solid" :arrow="false" :class="$lbIcon . ' py-2.5!'" x-on:click="openQuickProvisionForSub()">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['plus'] }}"/></svg>
                                    <span>ساخت اولین سامانه برای این خریدار</span>
                                </x-ui.link-button>
                            </x-slot:actions>
                        </x-ui.empty-state>
                    </div>
                @else
                    {{-- Table (xl+) --}}
                    <div class="max-xl:hidden overflow-x-auto scrollbar-thin">
                        <table class="w-full text-right text-sm">
                            <thead>
                            <tr class="{{ $theadClass }}">
                                <th scope="col">سامانه</th>
                                <th scope="col">وضعیت</th>
                                <th scope="col">اعتبار لایسنس</th>
                                <th scope="col" class="text-end!">عملیات</th>
                            </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                            @foreach($tenantsPager as $t)
                                @php $r = $tenantRow($t); @endphp
                                <tr class="{{ $trowClass }}">
                                    <td class="min-w-56">
                                        <a href="{{ route('reseller.tenants.show', $t->id) }}" class="font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 wrap-anywhere transition-colors">{{ $t->name }}</a>
                                        <span dir="ltr" class="mt-1 block text-end text-xs text-indigo-600 dark:text-indigo-400 break-all">{{ $t->subdomain }}</span>
                                    </td>
                                    <td><x-ui.badge :variant="$r['status'][0]">{{ $r['status'][1] }}</x-ui.badge></td>
                                    <td class="whitespace-nowrap text-xs">
                                        <span class="font-bold text-gray-900 dark:text-white tabular-nums">{{ $r['expires'] ?? 'بدون انقضا' }}</span>
                                        @if($r['daysLabel'])
                                            <span class="mt-1 block text-[11px] {{ $r['days'] > 7 ? 'text-gray-500 dark:text-gray-400' : 'font-bold text-rose-600 dark:text-rose-400' }}">{{ $r['daysLabel'] }}</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-2">
                                            <x-ui.copy-button :text="$r['loginUrl']" label="کپی لینک ورود" class="rounded-xl! py-1.5!" />
                                            <form method="POST" action="{{ route('reseller.tenants.login-as', $t->id) }}" target="_blank" class="m-0">
                                                @csrf
                                                <x-ui.link-button tone="gray" :arrow="false" :class="$lbIcon" data-prevent-double-click x-on:click="$el.closest('form').requestSubmit()">
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['external'] }}"/></svg>
                                                    <span>ورود مستقیم</span>
                                                </x-ui.link-button>
                                            </form>
                                            <x-ui.link-button :href="route('reseller.tenants.show', $t->id)">مدیریت در پنل</x-ui.link-button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Cards (< xl), 2 per row from md --}}
                    <div class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3.5 [&>*]:min-w-0">
                        @foreach($tenantsPager as $t)
                            @php $r = $tenantRow($t); @endphp
                            <x-ui.card header-class="px-3.5! py-3! flex-nowrap! items-start!" body-class="p-3.5 flex-1 text-xs" footer-class="p-3!">
                                <x-slot:header>
                                    <div class="min-w-0">
                                        <a href="{{ route('reseller.tenants.show', $t->id) }}" class="block text-sm font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 wrap-anywhere transition-colors">{{ $t->name }}</a>
                                        <span dir="ltr" class="mt-1 block text-end text-[11px] text-indigo-600 dark:text-indigo-400 break-all">{{ $t->subdomain }}</span>
                                    </div>
                                    <x-ui.badge :variant="$r['status'][0]" class="shrink-0">{{ $r['status'][1] }}</x-ui.badge>
                                </x-slot:header>

                                <dl class="{{ $rowsClass }}">
                                    <div>
                                        <dt>اعتبار لایسنس</dt>
                                        <dd class="font-bold text-gray-900 dark:text-white tabular-nums">{{ $r['expires'] ?? 'بدون انقضا' }}</dd>
                                    </div>
                                    @if($r['daysLabel'])
                                        <div>
                                            <dt>زمان باقیمانده</dt>
                                            <dd class="font-bold {{ $r['days'] > 7 ? 'text-gray-900 dark:text-white' : 'text-rose-600 dark:text-rose-400' }}">{{ $r['daysLabel'] }}</dd>
                                        </div>
                                    @endif
                                    <div>
                                        <dt>لینک ورود</dt>
                                        <dd class="flex-1 flex items-start justify-end gap-1.5">
                                            <x-ui.copy-button :text="$r['loginUrl']" title="کپی لینک ورود" aria-label="کپی لینک ورود" :class="$copyPlain . ' shrink-0'" />
                                            <x-ui.clamp dir="ltr" text-class="text-left font-bold leading-5 text-gray-900 dark:text-white">{{ $r['loginUrl'] }}</x-ui.clamp>
                                        </dd>
                                    </div>
                                </dl>

                                <x-slot:footer>
                                    <div class="w-full flex items-center gap-2">
                                        <x-ui.link-button :arrow="false" :href="route('reseller.tenants.show', $t->id)" :class="$lbIcon . ' flex-1 justify-center py-2! px-2!'">مدیریت در پنل</x-ui.link-button>
                                        <form method="POST" action="{{ route('reseller.tenants.login-as', $t->id) }}" target="_blank" class="m-0 flex-1">
                                            @csrf
                                            <x-ui.link-button tone="gray" :arrow="false" :class="$lbIcon . ' w-full justify-center py-2! px-2!'" data-prevent-double-click x-on:click="$el.closest('form').requestSubmit()">ورود مستقیم</x-ui.link-button>
                                        </form>
                                    </div>
                                </x-slot:footer>
                            </x-ui.card>
                        @endforeach
                    </div>
                @endif
            </x-ui.card>

            @if($tenantCount > $perPage)
                <x-ui.pagination :paginator="$tenantsPager" fragment="tenants" :per-page-options="[$perPage]" item-label="سامانه" />
            @endif
        </div>

        {{-- Tab: profile & quotas --}}
        <div x-show="activeTab === 'profile'" x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
             class="grid grid-cols-1 xl:grid-cols-2 gap-5 sm:gap-6 items-start [&>*]:min-w-0" style="display: none;">
            <x-ui.card title="اطلاعات هویتی" body-class="p-4 sm:p-6 flex-1">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['user'] }}"/></svg></x-slot:icon>
                <dl class="{{ $rowsClass }} space-y-4! text-xs sm:text-sm [&_dd]:font-bold [&_dd]:text-gray-900 dark:[&_dd]:text-white [&_dd]:wrap-anywhere">
                    <div><dt>نام و نام خانوادگی</dt><dd>{{ $subAccount->name }}</dd></div>
                    <div><dt>نام سامانه</dt><dd>{{ $subAccount->company_name ?: '—' }}</dd></div>
                    <div>
                        <dt class="flex items-center gap-1">نشانی ایمیل <x-ui.info-tip title="نشانی ایمیل" text="نام کاربری ورود این کاربر است." /></dt>
                        <dd class="flex items-center gap-1.5">
                            @if($subAccount->email)
                                <x-ui.copy-button :text="$subAccount->email" title="کپی ایمیل" aria-label="کپی ایمیل" :class="$copyPlain" />
                            @endif
                            <span dir="ltr" class="min-w-0">{{ $subAccount->email ?: '—' }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt>شماره تلفن همراه</dt>
                        <dd class="flex items-center gap-1.5">
                            @if($subAccount->mobile)
                                <x-ui.copy-button :text="$subAccount->mobile" title="کپی تماس" aria-label="کپی تماس" :class="$copyPlain" />
                            @endif
                            <span dir="ltr" class="min-w-0 tabular-nums">{{ $subAccount->mobile ? reseller_fa_num($subAccount->mobile) : '—' }}</span>
                        </dd>
                    </div>
                    <div>
                        <dt>تاریخ ثبت حساب</dt>
                        <dd class="tabular-nums">{{ reseller_fa_num($subAccount->jalali_created_at) }} <span class="text-[11px] font-normal text-gray-500 dark:text-gray-400">({{ $subAccount->time_ago }})</span></dd>
                    </div>
                </dl>
            </x-ui.card>

            <x-ui.card title="سقف مصرف ماژول‌ها" body-class="p-4 sm:p-6 flex-1">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['quota'] }}"/></svg></x-slot:icon>
                <x-slot:actions>
                    <x-ui.link-button tone="amber" :arrow="false" :class="$lbIcon . ' ms-auto'" :href="route('reseller.sub-accounts.edit', $subAccount->id)">
                        <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['edit'] }}"/></svg>
                        <span>ویرایش</span>
                    </x-ui.link-button>
                </x-slot:actions>
                <x-ui.show-more :count="count($quotaRows)" :limit="6" :class="'grid grid-cols-1 gap-3 [&>*]:min-w-0' . (count($quotaRows) > 1 ? ' sm:grid-cols-2' : '')" button-class="col-span-full">
                    @foreach($quotaRows as $q)
                        <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40 text-xs" @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif>
                            <div class="flex flex-wrap items-center justify-between gap-2 min-h-6">
                                <span class="min-w-0 font-bold text-gray-900 dark:text-white wrap-anywhere">{{ $q['title'] }}</span>
                                @if($q['badge'])
                                    <x-ui.badge :variant="$q['badge'][0]" class="ms-auto">{{ $q['badge'][1] }}</x-ui.badge>
                                @endif
                            </div>
                            <div class="mt-2.5 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                                <span class="text-gray-500 dark:text-gray-400">{{ $q['label'] }}</span>
                                <span class="font-bold text-gray-900 dark:text-white tabular-nums">{{ $q['value'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </x-ui.show-more>
            </x-ui.card>
        </div>

        {{-- Tab: modules of all connected systems --}}
        <div x-show="activeTab === 'modules'" x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
             style="display: none;">
            <x-ui.card title="ماژول‌ها و امکانات" body-class="p-4 sm:p-6 flex-1">
                <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['modules'] }}"/></svg></x-slot:icon>
                @if($moduleRows->isNotEmpty())
                    <x-slot:actions><x-ui.badge variant="indigo" class="ms-auto">{{ reseller_fa_num($moduleRows->count()) }} قابلیت فعال</x-ui.badge></x-slot:actions>
                    <x-ui.show-more :count="$moduleRows->count()" :limit="12" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3 [&>*]:min-w-0" button-class="col-span-full">
                        @foreach($moduleRows as $slug => $inTenants)
                            <div class="p-3.5 rounded-xl bg-gray-50/70 dark:bg-gray-900/40" @if($loop->index >= 12) x-show="more" x-collapse x-cloak @endif>
                                <div class="flex items-center justify-between gap-3">
                                    <span class="min-w-0 text-xs sm:text-sm font-bold text-gray-900 dark:text-white wrap-anywhere">{{ ResellerHelper::getModuleTitle($slug) ?: $slug }}</span>
                                    <svg class="w-5 h-5 shrink-0 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['check'] }}"/></svg>
                                </div>
                                <div class="mt-1.5 flex items-center justify-between gap-3 text-[11px] text-gray-500 dark:text-gray-400">
                                    @if($tenantCount > 1)
                                        <span class="shrink-0">در {{ reseller_fa_num($inTenants) }} سامانه</span>
                                    @endif
                                    <span dir="ltr" class="min-w-0 truncate" title="{{ $slug }}">{{ $slug }}</span>
                                </div>
                            </div>
                        @endforeach
                    </x-ui.show-more>
                @else
                    <x-ui.empty-state title="هیچ ماژول یا قابلیت جداگانه‌ای برای این سامانه ثبت نشده است" :description="false" />
                @endif
            </x-ui.card>
        </div>

        {{-- Tabs: invoices and orders share one list design (the controller sends the latest 10 of each) --}}
        @foreach([
            [
                'key' => 'invoices', 'title' => 'فاکتورهای ثبت‌شده', 'rows' => $invoices, 'all' => 'همه فاکتورها',
                'index' => 'reseller.invoices.index', 'show' => 'reseller.invoices.show', 'col' => 'شماره فاکتور', 'extra' => 'تاریخ', 'view' => 'مشاهده فاکتور',
                'empty' => 'هنوز فاکتوری برای این خریدار ثبت نشده است',
                'row' => fn ($i) => [$i->invoice_number ?: $i->id, $i->jalali_issue_date ?? $i->issue_date?->format('Y/m/d') ?? '—', $i->total, $i->status_enum === InvoiceStatus::OVERDUE ? 'rose' : ($i->status_enum?->color() ?? 'neutral')],
            ],
            [
                'key' => 'orders', 'title' => 'سفارشات ثبت‌شده', 'rows' => $orders, 'all' => 'مشاهده همه',
                'index' => 'reseller.orders.index', 'show' => 'reseller.orders.show', 'col' => 'سفارش', 'extra' => 'دوره', 'view' => 'مشاهده سفارش',
                'empty' => 'هنوز سفارشی برای این خریدار ثبت نشده است',
                'row' => fn ($o) => [$o->order_number ?: $o->id, reseller_duration_label($o->billing_cycle) ?: '—', $o->total_amount, $o->status_enum?->color() ?? 'neutral'],
            ],
        ] as $list)
            <div x-show="activeTab === '{{ $list['key'] }}'" x-transition:enter="transition ease-out duration-200"
                 x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                 style="display: none;">
                <x-ui.card :title="$list['title']" :class="$listFrame" :header-class="$listHeader" body-class="flex-1"
                           tip="۱۰ مورد آخر نمایش داده می‌شود.">
                    <x-slot:icon><svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon[$list['key'] === 'orders' ? 'order' : 'invoice'] }}"/></svg></x-slot:icon>
                    <x-slot:actions>
                        <x-ui.link-button class="ms-auto" :href="route($list['index'], ['search' => $searchTerm])">{{ $list['all'] }}</x-ui.link-button>
                    </x-slot:actions>

                    @if($list['rows']->isEmpty())
                        <div class="xl:p-6"><x-ui.empty-state :title="$list['empty']" :description="false" /></div>
                    @else
                        {{-- Table (xl+) --}}
                        <div class="max-xl:hidden overflow-x-auto scrollbar-thin">
                            <table class="w-full text-right text-sm">
                                <thead>
                                <tr class="{{ $theadClass }}">
                                    <th scope="col">{{ $list['col'] }}</th>
                                    <th scope="col">{{ $list['extra'] }}</th>
                                    <th scope="col">مبلغ</th>
                                    <th scope="col">وضعیت</th>
                                    <th scope="col" class="text-end!">عملیات</th>
                                </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-gray-700 dark:text-gray-300">
                                @foreach($list['rows'] as $item)
                                    @php [$number, $extra, $amount, $variant] = $list['row']($item); @endphp
                                    <tr class="{{ $trowClass }}">
                                        <td><a href="{{ route($list['show'], $item->id) }}" class="font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums break-all transition-colors">{{ reseller_fa_num($number) }}</a></td>
                                        <td class="text-xs whitespace-nowrap tabular-nums">{{ reseller_fa_num($extra) }}</td>
                                        <td class="whitespace-nowrap"><x-ui.money class="font-bold text-gray-900 dark:text-white" :amount="$amount" :currency="$currencyLabel" /></td>
                                        <td><x-ui.badge :variant="$variant">{{ $item->status_label }}</x-ui.badge></td>
                                        <td class="text-end">
                                            <x-ui.action-button :href="route($list['show'], $item->id)" :title="$list['view']" variant="indigo">
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['view'] }}"/></svg>
                                            </x-ui.action-button>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Cards (< xl), 2 per row from md --}}
                        <x-ui.show-more :count="$list['rows']->count()" :limit="6" class="xl:hidden grid grid-cols-1 md:grid-cols-2 gap-3.5 [&>*]:min-w-0" button-class="col-span-full">
                            @foreach($list['rows'] as $item)
                                @php [$number, $extra, $amount, $variant] = $list['row']($item); @endphp
                                <div @if($loop->index >= 6) x-show="more" x-collapse x-cloak @endif>
                                    <x-ui.card header-class="px-3.5! py-3! flex-nowrap! items-start!" body-class="p-3.5 flex-1 text-xs" footer-class="p-3!">
                                        <x-slot:header>
                                            <a href="{{ route($list['show'], $item->id) }}" class="min-w-0 text-sm font-bold text-gray-900 dark:text-white hover:text-indigo-600 dark:hover:text-indigo-400 tabular-nums break-all transition-colors">{{ reseller_fa_num($number) }}</a>
                                            <x-ui.badge :variant="$variant" class="shrink-0">{{ $item->status_label }}</x-ui.badge>
                                        </x-slot:header>
                                        <dl class="{{ $rowsClass }}">
                                            <div><dt>مبلغ</dt><dd><x-ui.money class="font-bold text-gray-900 dark:text-white" :amount="$amount" :currency="$currencyLabel" /></dd></div>
                                            <div><dt>{{ $list['extra'] }}</dt><dd class="font-bold text-gray-900 dark:text-white tabular-nums">{{ reseller_fa_num($extra) }}</dd></div>
                                        </dl>
                                        <x-slot:footer>
                                            <x-ui.link-button :arrow="false" :href="route($list['show'], $item->id)" class="w-full justify-center py-2!">{{ $list['view'] }}</x-ui.link-button>
                                        </x-slot:footer>
                                    </x-ui.card>
                                </div>
                            @endforeach
                        </x-ui.show-more>
                    @endif
                </x-ui.card>
            </div>
        @endforeach

        {{-- Suspend / reactivate confirmation --}}
        <x-ui.modal show="showToggleModal" close="isToggling || (showToggleModal = false)" max-width="max-w-md"
                    x-on:keydown.escape.window="isToggling || (showToggleModal = false)" role="dialog" aria-modal="true" aria-labelledby="sub-status-title" dir="rtl">
            <div class="flex items-start justify-between gap-3 pb-4 border-b border-gray-100 dark:border-gray-700/60">
                <div class="flex items-start gap-2.5 min-w-0">
                    <svg class="w-5 h-5 mt-0.5 shrink-0 {{ $isActive ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon[$isActive ? 'pause' : 'check'] }}"/></svg>
                    <h3 id="sub-status-title" class="text-sm sm:text-base font-black text-gray-900 dark:text-white wrap-anywhere">{{ $isActive ? 'تعلیق دسترسی «' . $subAccount->name . '»' : 'فعال‌سازی مجدد حساب «' . $subAccount->name . '»' }}</h3>
                </div>
                <button type="button" @click="isToggling || (showToggleModal = false)" :disabled="isToggling" aria-label="بستن"
                        class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 transition-colors cursor-pointer shrink-0 disabled:opacity-50">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <p class="text-xs text-gray-600 dark:text-gray-300 leading-6 text-start">{{ $isActive ? 'با تعلیق حساب، دسترسی اولیه ورود خریدار و مدیر این زیرمجموعه موقتاً مسدود شده و امکان ورود به سامانه غیرفعال خواهد شد.' : 'با رفع تعلیق، دسترسی کامل ورود خریدار به سامانه اختصاصی بلافاصله فعال می‌گردد.' }}</p>

            <dl class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-900/40 text-xs {{ $rowsClass }}">
                <div><dt>نام خریدار / زیرمجموعه</dt><dd class="font-bold text-gray-900 dark:text-white wrap-anywhere">{{ $subAccount->name }}</dd></div>
                <div><dt>وضعیت کنونی</dt><dd><x-ui.badge :variant="$isActive ? 'emerald' : 'rose'">{{ $isActive ? 'حساب فعال' : 'حساب معلق' }}</x-ui.badge></dd></div>
            </dl>

            <div class="flex items-center gap-2 [&>*]:flex-1 [&>*]:justify-center [&>*]:py-2.5!">
                <x-ui.link-button tone="gray" :arrow="false" x-on:click="showToggleModal = false" x-bind:disabled="isToggling">انصراف</x-ui.link-button>
                <button type="button" @click="executeToggleStatus()" :disabled="isToggling" data-prevent-double-click
                        class="inline-flex items-center gap-2 px-3 rounded-xl text-white text-xs font-bold shadow-xs transition-colors cursor-pointer disabled:opacity-60 {{ $isActive ? 'bg-amber-700 hover:bg-amber-800' : 'bg-indigo-600 hover:bg-indigo-700' }}">
                    <svg x-show="isToggling" x-cloak class="w-4 h-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>{{ $isActive ? 'تایید و تعلیق حساب' : 'تایید و فعال‌سازی' }}</span>
                </button>
            </div>
        </x-ui.modal>

        @include('resellerhub::user.subaccounts.partials.quick-provision-modal')
        @include('resellerhub::partials.toast')
        @include('resellerhub::partials.prevent-double-submit')
    </div>

    @include('resellerhub::user.subaccounts.partials.show-script')
    @include('resellerhub::partials.subaccount-delete-modal')
    @include('partials.jalali-date-picker')
@endsection
