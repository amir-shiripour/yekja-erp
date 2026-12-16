<?php

return [
    'label' => 'پیگیری‌ها',
    'description' => 'گردش‌کارهای ایجاد، بروزرسانی و تغییر وضعیت پیگیری‌ها',
    'settings_permission' => 'followups.manage',
    'settings_route' => null,
    'url_prefixes' => ['user/followups', 'followups'],
    'order' => 50,
    'classifiers' => [
        'key_prefixes' => ['followup_', 'follow_up_'],
        'trigger_types' => ['FOLLOWUP'],
        'event_prefixes' => ['followup_', 'follow_up_'],
    ],
];
