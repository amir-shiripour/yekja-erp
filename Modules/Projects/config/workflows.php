<?php

return [
    'label' => 'پروژه‌ها',
    'description' => 'گردش‌کارهای مرتبط با پروژه‌ها، وظایف و وضعیت‌های پروژه',
    'settings_permission' => 'projects.settings.manage',
    'settings_route' => 'projects.settings.index',
    'url_prefixes' => ['user/projects', 'projects'],
    'order' => 94,
    'classifiers' => [
        'key_prefixes' => ['project_'],
        'event_prefixes' => ['project_'],
    ],
];
