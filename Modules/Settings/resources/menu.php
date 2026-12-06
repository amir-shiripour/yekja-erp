<?php

use App\Services\ThemeManager;

return [
    [
        'title' => 'تنظیمات مالی و پرداخت',
        'route' => 'user.settings.payment',
        'permission' => 'settings.payment.manage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0"><path stroke="none" d="M0 0h24v24H0z" fill="none" /><path d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>',
        'group' => 'settings',
        'position' => 1,
    ],
    [
        'title' => 'تنظیمات داک موبایل',
        'route' => 'user.settings.mobile-dock.index',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5 shrink-0"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="8" y1="18" x2="16" y2="18"/></svg>',
        'group' => 'settings',
        'position' => 2,
        'show' => fn () => app(ThemeManager::class)->getActiveCrmTheme() === 'admin-pro',
    ],
];
