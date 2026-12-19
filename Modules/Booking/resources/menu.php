<?php

return [

    // داشبورد نوبت‌دهی
    [
        'title'      => __('booking::menu.dashboard'),
        'route'      => 'user.booking.dashboard',
        'permission' => 'booking.view',
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <rect x="4" y="5" width="16" height="14" rx="2" />
            <path d="M16 3v4" />
            <path d="M8 3v4" />
            <path d="M4 11h16" />
            <rect x="8" y="15" width="2" height="2" rx="0.5" />
        </svg>',
        'group'     => 'booking',
        'position'  => 11,
    ],

    // لیست سرویس‌ها
    [
        'title'      => config('booking.labels.services', __('booking::menu.services')),
        'route'      => 'user.booking.services.index',
        'permission' => 'booking.services.view',
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <rect x="4" y="4" width="16" height="16" rx="2" />
            <path d="M9 8h6" />
            <path d="M9 12h6" />
            <path d="M9 16h6" />
        </svg>',
        'group'     => 'booking',
        'position'  => 12,
    ],

    [
        'title'      => __('booking::menu.categories'),
        'route'      => 'user.booking.categories.index',
        'permission' => 'booking.categories.view',
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <rect x="4" y="4" width="7" height="7" rx="1" />
            <rect x="13" y="4" width="7" height="7" rx="1" />
            <rect x="4" y="13" width="7" height="7" rx="1" />
            <rect x="13" y="13" width="7" height="7" rx="1" />
        </svg>',
        'group'     => 'booking',
        'position'  => 12.5,
    ],

    [
        'title'      => __('booking::menu.forms'),
        'route'      => 'user.booking.forms.index',
        'permission' => 'booking.forms.view',
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <rect x="4" y="4" width="16" height="16" rx="2" />
            <path d="M8 8h8" />
            <path d="M8 12h8" />
            <path d="M8 16h4" />
        </svg>',
        'group'     => 'booking',
        'position'  => 12.6,
    ],

    [
        'title' => 'برنامه زمانی ' . config('booking.labels.providers', 'ارائه‌دهندگان'),
        'route' => 'user.booking.providers.index',
        'permission' => 'booking.availability.manage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <rect x="4" y="4" width="16" height="16" rx="2" />
            <path d="M9 8h6" />
            <path d="M9 12h6" />
            <path d="M9 16h6" />
        </svg>',
        'group' => 'booking',
        'position' => 14,
    ],

    // لیست نوبت‌ها
    [
        'title'      => __('booking::menu.appointments'),
        'route'      => 'user.booking.appointments.index',
        'permission' => 'booking.appointments.view',
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <rect x="4" y="5" width="16" height="14" rx="2" />
            <path d="M16 3v4" />
            <path d="M8 3v4" />
            <path d="M4 11h16" />
            <path d="M10 16l2 2l4 -4" />
        </svg>',
        'group'     => 'booking',
        'position'  => 13,
    ],

    // مانیتورینگ زنده
    [
        'title'      => __('booking::menu.monitoring'),
        'route'      => 'user.booking.monitoring.index',
        'permission' => 'booking.monitoring.access',
        'show'       => function() {
            return auth()->user()?->can('booking.monitoring.access');
        },
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <rect x="2" y="3" width="20" height="14" rx="2" />
            <line x1="8" y1="21" x2="16" y2="21" />
            <line x1="12" y1="17" x2="12" y2="21" />
            <path d="M7 10l3 3l2 -4l3 3" />
        </svg>',
        'group'     => 'booking',
        'position'  => 13.1,
    ],

    // صف انتظار
    [
        'title'      => __('booking::menu.waitlist'),
        'route'      => 'user.booking.waitlist.index',
        'permission' => 'booking.queue.access',
        'show'       => function() {
            return auth()->user()?->can('booking.queue.access');
        },
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <circle cx="9" cy="7" r="4" />
            <path d="M3 21v-2a4 4 0 0 1 4 -4h4a4 4 0 0 1 4 4v2" />
            <path d="M16 11l2 2l4 -4" />
        </svg>',
        'group'     => 'booking',
        'position'  => 13.5,
    ],

    // صورت وضعیت
    [
        'title'      => __('booking::menu.statement'),
        'route'      => 'user.booking.statement.index',
        'permission' => 'booking.reports.view',
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <path d="M14 3v4a1 1 0 0 0 1 1h4" />
            <path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z" />
            <path d="M9 17h6" />
            <path d="M9 13h6" />
        </svg>',
        'group'     => 'booking',
        'position'  => 15,
    ],

    [
        'title'      => ('طرح درمان'),
        'route'      => 'user.booking.cure.index',
        'show'       => function() {
            return auth()->user()?->canAny([
                'booking.cure.view',
                'booking.cure.view.all',
                'booking.cure.view.own',
                'booking.cure.view.assigned',
                'booking.cure.manage',
            ]);
        },
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <path d="M14 3v4a1 1 0 0 0 1 1h4" />
            <path d="M17 21h-10a2 2 0 0 1 -2 -2v-14a2 2 0 0 1 2 -2h7l5 5v11a2 2 0 0 1 -2 2z" />
            <path d="M9 17h6" />
            <path d="M9 13h6" />
        </svg>',
        'group'     => 'booking',
        'position'  => 17,
    ],

    // مدیریت لابراتوار
    [
        'title'      => 'لابراتوار',
        'route'      => 'user.booking.laboratory.index',
        'show'       => function() {
            return \Modules\Booking\Entities\BookingSetting::isLaboratoryEnabled() &&
                   auth()->user()?->can('booking.laboratory.access');
        },
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <path d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
        </svg>',
        'group'     => 'booking',
        'position'  => 18,
    ],

    // تنظیمات نوبت‌دهی
    [
        'title'      => __('booking::menu.settings'),
        'route'      => 'user.booking.settings.edit',
        'permission' => 'booking.settings.manage',
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">
            <path stroke="none" d="M0 0h24v24H0z" fill="none"/>
            <path d="M10.325 4.317c.426 -1.756 2.924 -1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543 -.94 3.31 .826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756 .426 1.756 2.924 0 3.35a1.724 1.724 0 0 0 -1.066 2.573c.94 1.543 -.826 3.31 -2.37 2.37a1.724 1.724 0 0 0 -2.572 1.065c-.426 1.756 -2.924 1.756 -3.35 0a1.724 1.724 0 0 0 -2.573 -1.066c-1.543 .94 -3.31 -.826 -2.37 -2.37a1.724 1.724 0 0 0 -1.065 -2.572c-1.756 -.426 -1.756 -2.924 0 -3.35a1.724 1.724 0 0 0 1.066 -2.573c-.94 -1.543 .826 -3.31 2.37 -2.37c1 .608 2.296 .07 2.572 -1.065z" />
            <path d="M9 12a3 3 0 1 0 6 0a3 3 0 0 0 -6 0" />
        </svg>',
        'group'     => 'booking',
        'position'  => 19,
    ],
    [
        'title'      => 'اتوماسیون و گردش کارها',
        'route'      => 'user.booking.automation.index',
        'show'       => static fn () => \Modules\Workflows\Support\WorkflowModuleRegistry::canView('booking', auth()->user()),
        'icon'       => '<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><path stroke="none" d="M0 0h24v24H0z" fill="none"/><path d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>',
        'group'     => 'booking',
        'position'  => 19.5,
    ],
];
