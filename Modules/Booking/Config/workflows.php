<?php

use Modules\Workflows\Entities\WorkflowTrigger;

return [
    'label' => 'نوبت‌دهی و درمان',
    'description' => 'گردش‌کارهای نوبت، طرح درمان، صورت‌وضعیت و لابراتوار',
    'settings_permission' => 'booking.settings.manage',
    'settings_route' => 'user.booking.settings.edit',
    'automation_view' => 'booking::user.automation.index',
    'automation_route' => 'user.booking.automation.index',
    'url_prefixes' => ['user/booking', 'booking'],
    'order' => 10,
    'classifiers' => [
        'key_prefixes' => ['appointment_', 'statement_', 'waitlist_', 'treatment_plan_', 'booking_', 'cure_', 'lab_'],
        'trigger_types' => [
            WorkflowTrigger::TYPE_APPOINTMENT_REMINDER,
            WorkflowTrigger::TYPE_APPOINTMENT_STATUS,
            WorkflowTrigger::TYPE_BOOKING_PAYMENT_REMINDER,
        ],
        'event_prefixes' => ['appointment_', 'statement_', 'waitlist_', 'treatment_plan_', 'cure_', 'created_online_', 'created_operator_', 'status_'],
    ],
];
