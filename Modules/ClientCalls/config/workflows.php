<?php

return [
    'label' => 'تماس‌های مشتریان',
    'description' => 'گردش‌کارهای ثبت، بروزرسانی و تغییر وضعیت تماس‌ها',
    'settings_permission' => 'client-calls.manage',
    'settings_route' => null,
    'url_prefixes' => ['user/client-calls', 'user/clientcalls', 'client-calls'],
    'order' => 15,
    'classifiers' => [
        'key_prefixes' => ['client_call', 'call_'],
        'trigger_types' => ['CLIENT_CALL'],
        'event_prefixes' => ['client_call', 'call_'],
    ],
];
