<?php

return [
    'label' => 'دایرکت‌ادمین',
    'description' => 'گردش‌کارهای مرتبط با حساب‌ها و سرورهای دایرکت‌ادمین',
    'settings_permission' => 'directadmin.settings.manage',
    'settings_route' => 'user.directadmin.settings.index',
    'url_prefixes' => ['user/directadmin', 'directadmin'],
    'order' => 92,
    'classifiers' => [
        'key_prefixes' => ['directadmin_', 'da_'],
        'event_prefixes' => ['directadmin_', 'da_'],
    ],
];
