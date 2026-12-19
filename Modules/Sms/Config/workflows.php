<?php

return [
    'label' => 'پیامک (SMS)',
    'description' => 'گردش‌کارهای مرتبط با ارسال، دریافت و گزارش‌های پیامکی',
    'settings_permission' => 'sms.settings.manage',
    'settings_route' => 'user.sms.settings.index',
    'automation_view' => 'sms::user.automation.index',
    'automation_route' => 'user.sms.automation.index',
    'url_prefixes' => ['user/sms', 'sms'],
    'order' => 55,
    'classifiers' => [
        'key_prefixes' => ['sms_'],
        'event_prefixes' => ['sms_'],
        'action_types' => ['SEND_SMS'],
    ],
];
