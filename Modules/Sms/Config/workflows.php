<?php

return [
    'label' => 'پیامک (SMS)',
    'description' => 'گردش‌کارهای مرتبط با ارسال، دریافت و گزارش‌های پیامکی',
    'settings_permission' => 'sms.settings.manage',
    'settings_route' => 'user.sms.settings.index',
    'url_prefixes' => ['user/sms', 'sms'],
    'order' => 55,
    'classifiers' => [
        'key_prefixes' => ['sms_'],
        'event_prefixes' => ['sms_'],
        'action_types' => ['SEND_SMS'],
    ],
];
