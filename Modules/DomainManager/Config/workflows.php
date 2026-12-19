<?php

return [
    'label' => 'مدیریت دامنه',
    'description' => 'گردش‌کارهای مرتبط با ثبت، تمدید و وضعیت دامنه‌ها',
    'settings_permission' => 'domainmanager.view',
    'settings_route' => 'user.domainmanager.settings.index',
    'automation_view' => 'domainmanager::user.automation.index',
    'automation_route' => 'user.domainmanager.automation.index',
    'url_prefixes' => ['user/domainmanager', 'domainmanager'],
    'order' => 93,
    'classifiers' => [
        'key_prefixes' => ['domain_'],
        'event_prefixes' => ['domain_'],
    ],
];
