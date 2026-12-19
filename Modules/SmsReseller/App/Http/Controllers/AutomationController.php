<?php

declare(strict_types=1);

namespace Modules\SmsReseller\App\Http\Controllers;

use Modules\Workflows\Http\Controllers\ModuleAutomationController;

final class AutomationController extends ModuleAutomationController
{
    protected function module(): string
    {
        return 'smsreseller';
    }
}
