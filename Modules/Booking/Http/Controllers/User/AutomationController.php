<?php

declare(strict_types=1);

namespace Modules\Booking\Http\Controllers\User;

use Modules\Workflows\Http\Controllers\ModuleAutomationController;

final class AutomationController extends ModuleAutomationController
{
    protected function module(): string
    {
        return 'booking';
    }
}
