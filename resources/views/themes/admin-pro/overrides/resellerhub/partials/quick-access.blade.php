{{-- Reseller quick-access dropdown (hero box). Shared by the reseller pages; counts fall back to the cached dashboard metrics. --}}
@php
    if (!isset($subAccountsCount, $activePackagesCount, $unpaidInvoicesCount, $activeOrdersCount)) {
        $qaUser = auth()->user();
        $qaIsSuperAdmin = $qaUser && method_exists($qaUser, 'hasRole') && $qaUser->hasRole('super-admin');
        $qaMetrics = app(\Modules\ResellerHub\App\Services\DashboardMetricsService::class)
            ->getDashboardData($qaIsSuperAdmin
                ? null
                : \Modules\ResellerHub\App\Models\Reseller::where('user_id', $qaUser?->id)->orderBy('id')->value('id'));
        $subAccountsCount = $subAccountsCount ?? ($qaMetrics['subAccountsCount'] ?? 0);
        $activePackagesCount = $activePackagesCount ?? ($qaMetrics['activePackagesCount'] ?? 0);
        $unpaidInvoicesCount = $unpaidInvoicesCount ?? ($qaMetrics['unpaidInvoicesCount'] ?? 0);
        $activeOrdersCount = $activeOrdersCount ?? ($qaMetrics['activeOrdersCount'] ?? 0);
    }

    $shortcuts = [
        [
            'color' => 'indigo',
            'url' => route('reseller.tenants.create'),
            'title' => 'ساخت سامانه جدید',
            'desc' => 'راه‌اندازی آنی و تحویل سامانه اختصاصی به مشتری',
            'badge' => null,
            'hover_border' => 'hover:border-indigo-400 dark:hover:border-indigo-500 hover:shadow-indigo-500/10',
            'hover_text' => 'group-hover:text-indigo-600 dark:group-hover:text-indigo-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>',
        ],
        [
            'color' => 'teal',
            'url' => route('reseller.sub-accounts.index'),
            'title' => 'کاربران زیرمجموعه',
            'desc' => 'مدیریت اشخاص، کسب‌وکارها و کاربران',
            'badge' => reseller_fa_num($subAccountsCount) . ' حساب',
            'hover_border' => 'hover:border-teal-400 dark:hover:border-teal-500 hover:shadow-teal-500/10',
            'hover_text' => 'group-hover:text-teal-600 dark:group-hover:text-teal-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M23 21v-2a4 4 0 00-3-3.87"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 3.13a4 4 0 010 7.75"/>',
        ],
        [
            'color' => 'violet',
            'url' => route('reseller.packages.index'),
            'title' => ' پکیج‌ ها',
            'desc' => 'بسته‌بندی امکانات و طرح‌های اشتراک دوره‌ای',
            'badge' => reseller_fa_num($activePackagesCount) . ' فعال',
            'hover_border' => 'hover:border-violet-400 dark:hover:border-violet-500 hover:shadow-violet-500/10',
            'hover_text' => 'group-hover:text-violet-600 dark:group-hover:text-violet-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
        ],
        [
            'color' => 'rose',
            'url' => route('reseller.invoices.index'),
            'title' => 'فاکتورها و مالی',
            'desc' => 'صدور، پیگیری مطالبات و تسویه بانکی',
            'badge' => $unpaidInvoicesCount > 0 ? (reseller_fa_num($unpaidInvoicesCount) . ' باز') : null,
            'hover_border' => 'hover:border-rose-400 dark:hover:border-rose-500 hover:shadow-rose-500/10',
            'hover_text' => 'group-hover:text-rose-600 dark:group-hover:text-rose-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16a2 2 0 002 2h10a2 2 0 002-2zM7.5 8.5h.01m.99 5.5h.01"/>',
        ],
        [
            'color' => 'sky',
            'url' => route('reseller.orders.index'),
            'title' => 'سفارشات سامانه‌ها',
            'desc' => 'رهگیری و تمدید سفارش‌ها',
            'badge' => $activeOrdersCount > 0 ? (reseller_fa_num($activeOrdersCount) . ' جاری') : null,
            'hover_border' => 'hover:border-sky-400 dark:hover:border-sky-500 hover:shadow-sky-500/10',
            'hover_text' => 'group-hover:text-sky-600 dark:group-hover:text-sky-400',
            'icon' => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/>',
        ],
        [
            'color' => 'amber',
            'url' => route('reseller.pricings.index'),
            'title' => 'تعرفه‌گذاری ماژول‌ها',
            'desc' => 'قیمت‌گذاری آیتمی و فعال‌سازی قابلیت‌ها',
            'badge' => null,
            'hover_border' => 'hover:border-amber-400 dark:hover:border-amber-500 hover:shadow-amber-500/10',
            'hover_text' => 'group-hover:text-amber-600 dark:group-hover:text-amber-400',
            'icon' => '<line x1="12" y1="1" x2="12" y2="23"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/>',
        ],
        [
            'color' => 'fuchsia',
            'url' => route('reseller.settings.index'),
            'title' => ' تنظیمات',
            'desc' => 'پیکربندی اختصاصی لوگو و درگاه',
            'badge' => 'تنظیمات',
            'hover_border' => 'hover:border-fuchsia-400 dark:hover:border-fuchsia-500 hover:shadow-fuchsia-500/10',
            'hover_text' => 'group-hover:text-fuchsia-600 dark:group-hover:text-fuchsia-400',
            'icon' => '<circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.4 15a1.65 1.65 0 00.33 1.82l.06.06a2 2 0 010 2.83 2 2 0 01-2.83 0l-.06-.06a1.65 1.65 0 00-1.82-.33 1.65 1.65 0 00-1 1.51V21a2 2 0 01-2 2 2 2 0 01-2-2v-.09A1.65 1.65 0 009 19.4a1.65 1.65 0 00-1.82.33l-.06.06a2 2 0 01-2.83 0 2 2 0 010-2.83l.06-.06a1.65 1.65 0 00.33-1.82 1.65 1.65 0 00-1.51-1H3a2 2 0 01-2-2 2 2 0 012-2h.09A1.65 1.65 0 004.6 9a1.65 1.65 0 00-.33-1.82l-.06-.06a2 2 0 010-2.83 2 2 0 012.83 0l.06.06a1.65 1.65 0 001.82.33H9a1.65 1.65 0 001-1.51V3a2 2 0 012-2 2 2 0 012 2v.09a1.65 1.65 0 001 1.51 1.65 1.65 0 001.82-.33l.06-.06a2 2 0 012.83 0 2 2 0 010 2.83l-.06.06a1.65 1.65 0 00-.33 1.82V9a1.65 1.65 0 001.51 1H21a2 2 0 012 2 2 2 0 01-2 2h-.09a1.65 1.65 0 00-1.51 1z"/>',
        ],
    ];

    $isSuperAdmin = $isSuperAdmin ?? (auth()->user() && method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super-admin'));
    if ($isSuperAdmin) {
        $shortcuts[] = [
            'color' => 'cyan',
            'url' => route('reseller.tenants.export'),
            'title' => 'استخراج دیتابیس',
            'desc' => 'تهیه نسخه پشتیبان SQL و JSON از دیتابیس مشتریان',
            'badge' => 'SQL + JSON',
            'hover_border' => 'hover:border-cyan-400 dark:hover:border-cyan-500 hover:shadow-cyan-500/10',
            'hover_text' => 'group-hover:text-cyan-600 dark:group-hover:text-cyan-400',
            'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>',
        ];
    }

    // Quick-access dropdown (same component as /user/clients) built from the former shortcuts section
    $quickAccessVariants = ['indigo' => 'indigo', 'teal' => 'emerald', 'violet' => 'purple', 'rose' => 'rose', 'sky' => 'sky', 'amber' => 'amber', 'fuchsia' => 'purple', 'cyan' => 'sky'];
    $quickAccessGroups = [[
        'title' => 'دسترسی سریع و کنسول ابزارهای نمایندگی',
        'items' => array_map(fn ($item) => [
            'label' => trim($item['title']),
            'description' => $item['desc'],
            'href' => $item['url'],
            'variant' => $quickAccessVariants[$item['color']] ?? 'slate',
            'badge' => $item['badge'],
            'icon' => '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">' . $item['icon'] . '</svg>',
        ], $shortcuts),
    ]];
@endphp

<x-ui.quick-access :groups="$quickAccessGroups" />
