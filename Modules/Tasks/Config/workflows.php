<?php

return [
    'label' => 'وظایف',
    'description' => 'گردش‌کارهای ایجاد، بروزرسانی و تغییر وضعیت وظایف',
    'settings_permission' => 'tasks.manage',
    'settings_route' => null,
    'url_prefixes' => ['user/tasks', 'tasks'],
    'order' => 40,
    'classifiers' => [
        'key_prefixes' => ['task_'],
        'trigger_types' => ['TASK'],
        'event_prefixes' => ['task_'],
    ],
];
