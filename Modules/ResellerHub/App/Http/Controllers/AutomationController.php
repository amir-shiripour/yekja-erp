<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Controllers;

use Modules\Workflows\Http\Controllers\ModuleAutomationController;

final class AutomationController extends ModuleAutomationController
{
    protected function module(): string
    {
        return 'resellerhub';
    }
}
