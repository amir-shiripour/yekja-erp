<?php

return [
    'label' => 'اعلان‌ها',
    'description' => 'گردش‌کارهای اطلاع‌رسانی و اعلان‌های سیستمی',
    'settings_permission' => 'notifications.manage',
    'settings_route' => 'user.notifications.settings',
    'automation_view' => 'notifications::user.automation.index',
    'automation_route' => 'user.notifications.automation.index',
    'url_prefixes' => ['user/notifications', 'notifications'],
    'order' => 46,
    'classifiers' => [
        'key_prefixes' => ['notification_'],
        'event_prefixes' => ['notification_'],
    ],
];
