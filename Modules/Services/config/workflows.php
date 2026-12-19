<?php

use Modules\Services\App\Support\ServiceWorkflowDefaults;
use Modules\Workflows\Entities\WorkflowTrigger;

return [
    'label' => 'خدمات، فاکتور و سفارش',
    'description' => 'گردش‌کارهای فاکتور، پرداخت، سفارش و تمدید خودکار خدمات',
    'settings_permission' => 'services.settings.manage',
    'settings_route' => 'services.settings.index',
    'automation_view' => 'services::user.automation.index',
    'automation_route' => 'services.automation.index',
    'defaults' => ServiceWorkflowDefaults::class,
    'url_prefixes' => ['user/services', 'services'],
    'order' => 60,
    'classifiers' => [
        'key_prefixes' => ['system_'],
        'trigger_types' => [
            WorkflowTrigger::TYPE_INVOICE_REMINDER,
            WorkflowTrigger::TYPE_ORDER_RENEWAL_REMINDER,
        ],
        'event_prefixes' => ['invoice_', 'payment_', 'order_', 'service_'],
        'action_types' => ['CHANGE_SERVICE_STATUS', 'CREATE_INVOICE'],
    ],
];
