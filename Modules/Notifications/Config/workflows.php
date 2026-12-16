<?php

return [
    'label' => 'اعلان‌ها',
    'description' => 'گردش‌کارهای اطلاع‌رسانی و اعلان‌های سیستمی',
    'settings_permission' => 'notifications.manage',
    'settings_route' => 'user.notifications.settings',
    'url_prefixes' => ['user/notifications', 'notifications'],
    'order' => 46,
    'classifiers' => [
        'key_prefixes' => ['notification_'],
        'event_prefixes' => ['notification_'],
    ],
];
