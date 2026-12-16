<?php

use Modules\Sales\App\Support\SalesWorkflowDefaults;

return [
    'label' => 'فروش و سرنخ‌ها',
    'description' => 'گردش‌کارهای فروش از شناسایی نیاز مشتری تا بستن قرارداد',
    'settings_permission' => 'sales.manage',
    'settings_route' => 'user.sales.settings.index',
    'defaults' => SalesWorkflowDefaults::class,
    'url_prefixes' => ['user/sales', 'sales'],
    'order' => 90,
    'classifiers' => [
        'key_prefixes' => ['sales_'],
        'exact_keys' => ['sales_workflow'],
        'event_prefixes' => ['sales_'],
    ],
];
