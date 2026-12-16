<?php

use Modules\Workflows\Entities\WorkflowTrigger;

return [
    'label' => 'کلاینت‌ها',
    'description' => 'گردش‌کارهای ایجاد، ویرایش و تغییر وضعیت پرونده کلاینت',
    'settings_permission' => 'clients.manage',
    'settings_route' => null,
    'url_prefixes' => ['user/clients', 'user/settings/clients', 'clients'],
    'order' => 20,
    'classifiers' => [
        'key_prefixes' => ['client_'],
        'trigger_types' => [WorkflowTrigger::TYPE_CLIENT_STATUS],
        'event_prefixes' => ['client_'],
    ],
];
