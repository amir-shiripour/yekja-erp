<?php

use Modules\ResellerHub\App\Support\ResellerWorkflowDefaults;
use Modules\Workflows\Entities\WorkflowTrigger;

return [
    'label' => 'نمایندگی فروش',
    'description' => 'گردش‌کارهای فاکتور، پرداخت، تمدید و پیامک‌های نمایندگی',
    'settings_permission' => 'resellerhub.settings.manage',
    'settings_route' => 'reseller.settings.index',
    'automation_view' => 'resellerhub::user.automation.index',
    'automation_route' => 'reseller.automation.index',
    'defaults' => ResellerWorkflowDefaults::class,
    'url_prefixes' => ['user/reseller', 'reseller'],
    'order' => 70,
    'classifiers' => [
        'key_prefixes' => ['reseller_'],
        'trigger_types' => [
            WorkflowTrigger::TYPE_RESELLER_INVOICE_REMINDER,
            WorkflowTrigger::TYPE_RESELLER_ORDER_RENEWAL_REMINDER,
        ],
        'event_prefixes' => ['reseller_'],
        'action_types' => ['CHANGE_RESELLER_STATUS', 'CREATE_RESELLER_INVOICE'],
    ],
];
