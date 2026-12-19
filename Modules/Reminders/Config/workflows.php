<?php

return [
    'label' => 'یادآوری‌ها',
    'description' => 'گردش‌کارهای یادآوری و زمان‌بندی پیام‌ها',
    'settings_permission' => 'reminders.settings.manage',
    'settings_route' => 'user.reminders.settings.index',
    'automation_view' => 'reminders::user.automation.index',
    'automation_route' => 'user.reminders.automation.index',
    'url_prefixes' => ['user/reminders', 'reminders'],
    'order' => 45,
    'classifiers' => [
        'key_prefixes' => ['reminder_'],
        'trigger_types' => ['REMINDER'],
        'event_prefixes' => ['reminder_'],
    ],
];
