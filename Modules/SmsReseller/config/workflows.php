<?php

return [
    'label' => 'ریسیلر پیامک',
    'description' => 'گردش‌کارهای مرتبط با پنل و اعتبار ریسیلر پیامک',
    'settings_permission' => 'smsreseller.settings.manage',
    'settings_route' => 'user.smsreseller.settings',
    'automation_view' => 'smsreseller::user.automation.index',
    'automation_route' => 'user.smsreseller.automation.index',
    'url_prefixes' => ['user/smsreseller', 'smsreseller'],
    'order' => 96,
    'classifiers' => [
        'key_prefixes' => ['smsreseller_'],
        'event_prefixes' => ['smsreseller_'],
    ],
];
