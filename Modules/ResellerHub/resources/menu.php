<?php

use App\Tenancy\TenantManager;

return [
    [
        'title' => 'داشبورد نمایندگی فروش',
        'route' => 'reseller.dashboard',
        'permission' => 'resellerhub.view',
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            if (app(TenantManager::class)->hasTenant()) return false;
            return method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin') || $user->can('resellerhub.view'));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
        'group' => 'resellerhub',
        'position' => 30,
    ],
    [
        'title' => 'مدیریت سامانه‌ها و مشتریان',
        'route' => 'reseller.tenants.index',
        'permission' => 'resellerhub.tenants.view',
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            if (app(TenantManager::class)->hasTenant()) return false;
            return method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin') || $user->can('resellerhub.tenants.view') || $user->can('resellerhub.sub-accounts.view'));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="8" rx="2" ry="2"></rect><rect x="2" y="14" width="20" height="8" rx="2" ry="2"></rect><line x1="6" y1="6" x2="6.01" y2="6"></line><line x1="6" y1="18" x2="6.01" y2="18"></line></svg>',
        'group' => 'resellerhub',
        'position' => 31,
    ],
    [
        'title' => 'بررسی احراز هویت (KYC)',
        'route' => 'reseller.kyc.index',
        'permission' => 'resellerhub.view',
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            if (app(TenantManager::class)->hasTenant()) return false;
            return method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin') || $user->can('resellerhub.view') || $user->can('resellerhub.manage'));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
        'group' => 'resellerhub',
        'position' => 33,
    ],
    [
        'title' => 'مدیریت پکیج‌ها',
        'route' => 'reseller.packages.index',
        'permission' => 'resellerhub.packages.view',
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            if (app(TenantManager::class)->hasTenant()) return false;
            return method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin') || $user->can('resellerhub.packages.view'));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>',
        'group' => 'resellerhub',
        'position' => 34,
    ],
    [
        'title' => 'مدیریت فاکتورها',
        'route' => 'reseller.invoices.index',
        'permission' => 'resellerhub.invoices.view',
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            if (app(TenantManager::class)->hasTenant()) return false;
            return method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin') || $user->can('resellerhub.invoices.view'));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>',
        'group' => 'resellerhub',
        'position' => 35,
    ],
    [
        'title' => 'مدیریت سفارشات',
        'route' => 'reseller.orders.index',
        'permission' => 'resellerhub.orders.view',
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            if (app(TenantManager::class)->hasTenant()) return false;
            return method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin') || $user->can('resellerhub.orders.view'));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>',
        'group' => 'resellerhub',
        'position' => 36,
    ],
    [
        'title' => 'تعرفه ماژول‌ها و امکانات',
        'route' => 'reseller.pricings.index',
        'permission' => 'resellerhub.pricings.view',
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            if (app(TenantManager::class)->hasTenant()) return false;
            return method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin') || $user->can('resellerhub.pricings.view'));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>',
        'group' => 'resellerhub',
        'position' => 37,
    ],
    [
        'title' => 'تنظیمات نمایندگی',
        'route' => 'reseller.settings.index',
        'permission' => 'resellerhub.settings.manage',
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            if (app(TenantManager::class)->hasTenant()) return false;
            return method_exists($user, 'hasRole') && ($user->hasRole('reseller') || $user->hasRole('super-admin') || $user->can('resellerhub.settings.manage') || $user->can('resellerhub.branding'));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>',
        'group' => 'resellerhub',
        'position' => 38,
    ],
    [
        'title' => 'اتوماسیون و گردش کارها',
        'route' => 'reseller.automation.index',
        'show' => static fn () => \Modules\Workflows\Support\WorkflowModuleRegistry::canView('resellerhub', auth()->user()),
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
        'group' => 'resellerhub',
        'position' => 38,
    ],
    [
        'title' => 'اشتراک و نماینده من',
        'route' => 'tenant.subscription',
        'permission' => null,
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            return app(TenantManager::class)->hasTenant() && ((method_exists($user, 'hasRole') && $user->hasRole('admin')) || !empty($user->tenant_id));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>',
        'group' => 'subscription',
        'position' => 95,
    ],
    [
        'title' => 'احراز هویت چندمرحله‌ای',
        'route' => 'tenant.kyc.index',
        'permission' => null,
        'show' => function () {
            $user = auth()->user();
            if (!$user) return false;
            return app(TenantManager::class)->hasTenant() && ((method_exists($user, 'hasRole') && $user->hasRole('admin')) || !empty($user->tenant_id));
        },
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>',
        'group' => 'subscription',
        'position' => 96,
    ],
];

