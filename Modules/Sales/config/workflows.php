<?php

use Modules\Sales\App\Support\SalesWorkflowDefaults;

return [
    'label' => 'فروش و سرنخ‌ها',
    'description' => 'گردش‌کارهای فروش از شناسایی نیاز مشتری تا بستن قرارداد',
    'settings_permission' => 'sales.manage',
    'settings_route' => 'user.sales.settings.index',
    'automation_view' => 'sales::user.automation.index',
    'automation_route' => 'user.sales.automation.index',
    'defaults' => SalesWorkflowDefaults::class,
    'url_prefixes' => ['user/sales', 'sales'],
    'order' => 90,
    'classifiers' => [
        'key_prefixes' => ['sales_'],
        'exact_keys' => ['sales_workflow'],
        'event_prefixes' => ['sales_'],
    ],
];
