<?php

return [
    'label' => 'حسابداری',
    'description' => 'گردش‌کارهای مرتبط با اسناد، فاکتورها و تراکنش‌های مالی',
    'settings_permission' => 'accounting.settings.manage',
    'settings_route' => 'admin.accounting.settings.edit',
    'automation_view' => 'accounting::user.automation.index',
    'automation_route' => 'admin.accounting.automation.index',
    'url_prefixes' => ['admin/accounting', 'accounting'],
    'order' => 97,
    'classifiers' => [
        'key_prefixes' => ['accounting_'],
        'event_prefixes' => ['accounting_'],
    ],
];
