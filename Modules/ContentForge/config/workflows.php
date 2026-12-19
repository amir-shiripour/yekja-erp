<?php

return [
    'label' => 'مدیریت محتوا',
    'description' => 'گردش‌کارهای مرتبط با انتشار محتوا و پوسته‌ها',
    'settings_permission' => 'content.settings.manage',
    'settings_route' => 'user.content.settings',
    'automation_view' => 'contentforge::user.automation.index',
    'automation_route' => 'user.content.automation.index',
    'url_prefixes' => ['user/content', 'content'],
    'order' => 95,
    'classifiers' => [
        'key_prefixes' => ['content_'],
        'event_prefixes' => ['content_'],
    ],
];
