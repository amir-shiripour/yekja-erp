<?php

declare(strict_types=1);

namespace App\Services;

use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Settings\Entities\Setting;
use Throwable;

final class MobileDockConfigService
{
    public const SETTING_KEY = 'admin_pro_mobile_dock';

    public function getConfig(): array
    {
        $raw = $this->readRawConfig();

        if (!is_array($raw) || empty($raw)) {
            return $this->defaultConfig();
        }

        $defaults = $this->defaultConfig();

        $items = is_array($raw['items'] ?? null) ? $this->sanitizeItems($raw['items']) : $defaults['items'];
        $quickItems = is_array($raw['quick_items'] ?? null) ? $this->sanitizeItems($raw['quick_items'], true) : $defaults['quick_items'];

        return [
            'enabled' => array_key_exists('enabled', $raw) ? (bool)$raw['enabled'] : true,
            'show_quick_button' => array_key_exists('show_quick_button', $raw) ? (bool)$raw['show_quick_button'] : true,
            'items' => !empty($items) ? $items : $defaults['items'],
            'quick_items' => $quickItems,
        ];
    }

    public function saveConfig(array $payload): array
    {
        $sanitized = [
            'enabled' => !empty($payload['enabled']),
            'show_quick_button' => !empty($payload['show_quick_button']),
            'items' => $this->sanitizeItems(is_array($payload['items'] ?? null) ? $payload['items'] : []),
            'quick_items' => $this->sanitizeItems(is_array($payload['quick_items'] ?? null) ? $payload['quick_items'] : [], true),
        ];

        $this->writeRawConfig($sanitized);

        return $sanitized;
    }

    public function resetConfig(): array
    {
        $this->writeRawConfig(null);

        return $this->defaultConfig();
    }

    public function defaultConfig(): array
    {
        $isAdmin = request()->routeIs('admin.*');

        $homeRoute = ($isAdmin && Route::has('admin.dashboard'))
            ? 'admin.dashboard'
            : (Route::has('user.dashboard') ? 'user.dashboard' : '');

        $clientsRoute = Route::has('user.clients.index') ? 'user.clients.index' : '';

        $opsRoute = Route::has('user.followups.index')
            ? 'user.followups.index'
            : (Route::has('user.tasks.index')
                ? 'user.tasks.index'
                : (Route::has('admin.users.index') ? 'admin.users.index' : ''));

        $items = [
            [
                'id' => 'dock_home',
                'label' => 'خانه',
                'type' => $homeRoute ? 'route' : 'url',
                'route' => $homeRoute,
                'url' => $homeRoute ? '' : '/',
                'icon' => 'home',
                'enabled' => true,
            ],
        ];

        if ($clientsRoute) {
            $items[] = [
                'id' => 'dock_clients',
                'label' => config('clients.labels.plural', 'مشتریان'),
                'type' => 'route',
                'route' => $clientsRoute,
                'url' => '',
                'icon' => 'users',
                'enabled' => true,
            ];
        }

        if ($opsRoute) {
            $items[] = [
                'id' => 'dock_ops',
                'label' => 'پیگیری‌ها',
                'type' => 'route',
                'route' => $opsRoute,
                'url' => '',
                'icon' => 'clipboard-check',
                'enabled' => true,
            ];
        }

        $items[] = [
            'id' => 'dock_search',
            'label' => 'جستجو',
            'type' => 'command_palette',
            'route' => '',
            'url' => '',
            'icon' => 'search',
            'enabled' => true,
        ];

        $items[] = [
            'id' => 'dock_menu',
            'label' => 'منو',
            'type' => 'mobile_sidebar',
            'route' => '',
            'url' => '',
            'icon' => 'menu',
            'enabled' => true,
        ];

        $quickItems = [];

        if (Route::has('user.clients.create')) {
            $quickItems[] = [
                'id' => 'quick_client_create',
                'label' => 'افزودن ' . config('clients.labels.singular', 'مشتری'),
                'description' => 'ثبت پرونده جدید',
                'type' => 'route',
                'route' => 'user.clients.create',
                'url' => '',
                'icon' => 'user-plus',
                'enabled' => true,
            ];
        }

        if (Route::has('user.followups.create')) {
            $quickItems[] = [
                'id' => 'quick_followup_create',
                'label' => 'ثبت پیگیری جدید',
                'description' => 'ایجاد یادآور و پیگیری',
                'type' => 'route',
                'route' => 'user.followups.create',
                'url' => '',
                'icon' => 'clipboard-check',
                'enabled' => true,
            ];
        } elseif (Route::has('user.tasks.create')) {
            $quickItems[] = [
                'id' => 'quick_task_create',
                'label' => 'ثبت وظیفه جدید',
                'description' => 'ایجاد کار جدید',
                'type' => 'route',
                'route' => 'user.tasks.create',
                'url' => '',
                'icon' => 'clipboard-check',
                'enabled' => true,
            ];
        }

        if (Route::has('user.booking.appointments.create')) {
            $quickItems[] = [
                'id' => 'quick_booking_create',
                'label' => 'ثبت نوبت جدید',
                'description' => 'رزرو وقت و پذیرش',
                'type' => 'route',
                'route' => 'user.booking.appointments.create',
                'url' => '',
                'icon' => 'calendar',
                'enabled' => true,
            ];
        }

        $quickItems[] = [
            'id' => 'quick_command_palette',
            'label' => 'جستجوی پالت دستورات',
            'description' => 'دسترسی سریع با جستجو',
            'type' => 'command_palette',
            'route' => '',
            'url' => '',
            'icon' => 'search',
            'enabled' => true,
        ];

        $quickItems[] = [
            'id' => 'quick_mobile_sidebar',
            'label' => 'باز کردن منوی اصلی',
            'description' => 'مشاهده همه بخش‌ها',
            'type' => 'mobile_sidebar',
            'route' => '',
            'url' => '',
            'icon' => 'menu',
            'enabled' => true,
        ];

        return [
            'enabled' => true,
            'show_quick_button' => true,
            'items' => $items,
            'quick_items' => $quickItems,
        ];
    }

    public function icons(): array
    {
        return [
            'home' => [
                'label' => 'خانه',
                'path' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
            ],
            'grid' => [
                'label' => 'داشبورد / ویجت‌ها',
                'path' => 'M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z',
            ],
            'users' => [
                'label' => 'مشتریان / کاربران',
                'path' => 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
            ],
            'user' => [
                'label' => 'پروفایل کاربر',
                'path' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
            ],
            'user-plus' => [
                'label' => 'افزودن کاربر',
                'path' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
            ],
            'calendar' => [
                'label' => 'تقویم و نوبت',
                'path' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
            ],
            'clock' => [
                'label' => 'ساعت و زمان‌بندی',
                'path' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z',
            ],
            'clipboard-check' => [
                'label' => 'پیگیری و وظایف',
                'path' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
            ],
            'clipboard-list' => [
                'label' => 'فهرست کارها',
                'path' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01',
            ],
            'credit-card' => [
                'label' => 'مالی و پرداخت',
                'path' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
            ],
            'wallet' => [
                'label' => 'کیف پول و حساب',
                'path' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z',
            ],
            'receipt' => [
                'label' => 'رسید و تراکنش',
                'path' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z',
            ],
            'document' => [
                'label' => 'سفارش و فاکتور',
                'path' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z',
            ],
            'folder' => [
                'label' => 'پرونده و پوشه',
                'path' => 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z',
            ],
            'briefcase' => [
                'label' => 'پروژه و کار',
                'path' => 'M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
            ],
            'shopping-bag' => [
                'label' => 'فروشگاه و سفارش',
                'path' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
            ],
            'chart' => [
                'label' => 'گزارش و آمار',
                'path' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z',
            ],
            'trending-up' => [
                'label' => 'رشد و فروش',
                'path' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6',
            ],
            'search' => [
                'label' => 'جستجو',
                'path' => 'M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z',
            ],
            'menu' => [
                'label' => 'منو',
                'path' => 'M4 6h16M4 12h16M4 18h16',
            ],
            'plus' => [
                'label' => 'افزودن',
                'path' => 'M12 4v16m8-8H4',
            ],
            'bolt' => [
                'label' => 'اقدام سریع',
                'path' => 'M13 10V3L4 14h7v7l9-11h-7z',
            ],
            'sparkles' => [
                'label' => 'هوشمند / ویژه',
                'path' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
            ],
            'settings' => [
                'label' => 'تنظیمات',
                'path' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z',
            ],
            'sliders' => [
                'label' => 'شخصی‌سازی و کنترل',
                'path' => 'M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4',
            ],
            'bell' => [
                'label' => 'اعلان‌ها',
                'path' => 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9',
            ],
            'chat' => [
                'label' => 'گفتگو و پیام',
                'path' => 'M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z',
            ],
            'mail' => [
                'label' => 'ایمیل و پیامک',
                'path' => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
            ],
            'phone' => [
                'label' => 'تماس تلفنی',
                'path' => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z',
            ],
            'globe' => [
                'label' => 'وب‌سایت و دامنه',
                'path' => 'M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9',
            ],
            'map-pin' => [
                'label' => 'مکان و شعب',
                'path' => 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z',
            ],
            'tag' => [
                'label' => 'برچسب و دسته‌بندی',
                'path' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z',
            ],
            'bookmark' => [
                'label' => 'نشان‌شده‌ها',
                'path' => 'M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z',
            ],
            'star' => [
                'label' => 'ستاره و ویژه',
                'path' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
            ],
            'heart' => [
                'label' => 'سلامت و کلینیک',
                'path' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
            ],
            'shield' => [
                'label' => 'امنیت و دسترسی',
                'path' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z',
            ],
        ];
    }

    public function routePresets(): array
    {
        $candidates = [
            ['route' => 'user.dashboard', 'label' => 'داشبورد کاربری', 'icon' => 'home'],
            ['route' => 'admin.dashboard', 'label' => 'داشبورد مدیریت', 'icon' => 'home'],
            ['route' => 'user.clients.index', 'label' => 'لیست ' . config('clients.labels.plural', 'مشتریان'), 'icon' => 'users'],
            ['route' => 'user.clients.create', 'label' => 'ایجاد ' . config('clients.labels.singular', 'مشتری'), 'icon' => 'user-plus'],
            ['route' => 'user.booking.appointments.index', 'label' => 'نوبت‌ها', 'icon' => 'calendar'],
            ['route' => 'user.booking.appointments.create', 'label' => 'ثبت نوبت جدید', 'icon' => 'calendar'],
            ['route' => 'user.booking.monitoring', 'label' => 'پایش زنده نوبت‌ها', 'icon' => 'chart'],
            ['route' => 'user.booking.statement', 'label' => 'صورت وضعیت نوبت‌ها', 'icon' => 'document'],
            ['route' => 'user.followups.index', 'label' => 'پیگیری‌ها', 'icon' => 'clipboard-check'],
            ['route' => 'user.followups.create', 'label' => 'ثبت پیگیری جدید', 'icon' => 'clipboard-check'],
            ['route' => 'user.tasks.index', 'label' => 'وظایف', 'icon' => 'clipboard-check'],
            ['route' => 'user.tasks.create', 'label' => 'ثبت وظیفه جدید', 'icon' => 'clipboard-check'],
            ['route' => 'user.sales.invoices.index', 'label' => 'فاکتورها و فروش', 'icon' => 'document'],
            ['route' => 'user.accounting.index', 'label' => 'حسابداری', 'icon' => 'credit-card'],
            ['route' => 'user.projects.index', 'label' => 'پروژه‌ها', 'icon' => 'briefcase'],
            ['route' => 'settings.index', 'label' => 'تنظیمات سیستم', 'icon' => 'settings'],
            ['route' => 'user.settings.payment', 'label' => 'تنظیمات مالی و پرداخت', 'icon' => 'credit-card'],
        ];

        return array_values(array_filter(
            $candidates,
            fn(array $item) => Route::has($item['route'])
        ));
    }

    public function resolveItemUrl(array $item): string
    {
        $type = $item['type'] ?? 'route';

        if ($type === 'route') {
            $routeName = trim((string)($item['route'] ?? ''));
            if ($routeName !== '' && Route::has($routeName)) {
                try {
                    return route($routeName);
                } catch (Throwable) {
                }
            }
        }

        if ($type === 'url') {
            $url = trim((string)($item['url'] ?? ''));
            if ($url !== '') {
                return $url;
            }
        }

        return '#';
    }

    public function isItemActive(array $item): bool
    {
        $type = $item['type'] ?? 'route';

        if ($type === 'route') {
            $routeName = trim((string)($item['route'] ?? ''));
            if ($routeName !== '') {
                if (request()->routeIs($routeName)) {
                    return true;
                }

                // Match resource prefix (e.g. user.clients.* for user.clients.index)
                if (str_ends_with($routeName, '.index')) {
                    $prefix = substr($routeName, 0, -5) . '*';
                    if (request()->routeIs($prefix)) {
                        return true;
                    }
                }
            }
        }

        if ($type === 'url') {
            $url = trim((string)($item['url'] ?? ''));
            if ($url !== '' && $url !== '#') {
                $path = ltrim((string)parse_url($url, PHP_URL_PATH), '/');
                if ($path === '' && request()->path() === '/') {
                    return true;
                }
                if ($path !== '' && request()->is($path, $path . '/*')) {
                    return true;
                }
            }
        }

        return false;
    }

    private function sanitizeItems(array $items, bool $withDescription = false): array
    {
        $icons = $this->icons();
        $allowedTypes = ['route', 'url', 'command_palette', 'mobile_sidebar'];
        $clean = [];

        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }

            $label = trim((string)($item['label'] ?? ''));
            if ($label === '') {
                continue;
            }

            $type = in_array($item['type'] ?? 'route', $allowedTypes, true) ? $item['type'] : 'route';
            $icon = array_key_exists((string)($item['icon'] ?? ''), $icons) ? (string)$item['icon'] : 'home';

            $entry = [
                'id' => trim((string)($item['id'] ?? '')) ?: ('item_' . ($idx + 1)),
                'label' => mb_substr($label, 0, 40),
                'type' => $type,
                'route' => $type === 'route' ? trim((string)($item['route'] ?? '')) : '',
                'url' => $type === 'url' ? trim((string)($item['url'] ?? '')) : '',
                'icon' => $icon,
                'enabled' => array_key_exists('enabled', $item) ? (bool)$item['enabled'] : true,
            ];

            if ($withDescription) {
                $entry['description'] = mb_substr(trim((string)($item['description'] ?? '')), 0, 80);
            }

            $clean[] = $entry;
        }

        return array_values($clean);
    }

    private function readRawConfig(): ?array
    {
        try {
            if (class_exists(TenantManager::class)) {
                $tenant = app(TenantManager::class)->getTenant();
                if (!$tenant && auth()->check() && !empty(auth()->user()->tenant_id)) {
                    $tenant = auth()->user()->tenant;
                }
                if ($tenant && is_array($tenant->settings ?? null) && isset($tenant->settings[self::SETTING_KEY])) {
                    $val = $tenant->settings[self::SETTING_KEY];
                    return is_array($val) ? $val : json_decode((string)$val, true);
                }
            }
        } catch (Throwable) {
        }

        try {
            if (Schema::hasTable('settings')) {
                $val = Setting::where('key', self::SETTING_KEY)->value('value');
                if (is_string($val) && $val !== '') {
                    $decoded = json_decode($val, true);
                    return is_array($decoded) ? $decoded : null;
                }
            }
        } catch (Throwable) {
        }

        return null;
    }

    private function writeRawConfig(?array $config): void
    {
        try {
            if (class_exists(TenantManager::class)) {
                $tenant = app(TenantManager::class)->getTenant();
                if (!$tenant && auth()->check() && !empty(auth()->user()->tenant_id)) {
                    $tenant = auth()->user()->tenant;
                }
                if ($tenant) {
                    $settings = is_array($tenant->settings) ? $tenant->settings : [];
                    if ($config === null) {
                        unset($settings[self::SETTING_KEY]);
                    } else {
                        $settings[self::SETTING_KEY] = $config;
                    }
                    $tenant->settings = $settings;
                    $tenant->save();
                    return;
                }
            }
        } catch (Throwable) {
        }

        if (Schema::hasTable('settings')) {
            if ($config === null) {
                Setting::where('key', self::SETTING_KEY)->delete();
            } else {
                Setting::updateOrCreate(
                    ['key' => self::SETTING_KEY],
                    ['value' => json_encode($config, JSON_UNESCAPED_UNICODE)]
                );
            }
        }
    }
}
