<?php

use Modules\ContractForge\Support\ContractWorkflowDefaults;
use Modules\Workflows\Entities\WorkflowTrigger;

return [
    'label' => 'قراردادساز',
    'description' => 'گردش‌کارهای زمان‌بندی و رویدادهای صدور و لغو قرارداد',
    'settings_permission' => 'contractforge.settings.manage',
    'settings_route' => 'user.contracts.settings.edit',
    'automation_view' => 'contractforge::user.automation.index',
    'automation_route' => 'user.contracts.automation.index',
    'defaults' => ContractWorkflowDefaults::class,
    'url_prefixes' => ['user/contracts', 'contracts'],
    'order' => 80,
    'classifiers' => [
        'key_prefixes' => ['contractforge_', 'contract_'],
        'trigger_types' => [WorkflowTrigger::TYPE_CONTRACT_SCHEDULE],
        'event_prefixes' => ['contract_'],
        'action_types' => ['ISSUE_CONTRACT'],
    ],
];
