<?php

declare(strict_types=1);

namespace Modules\ContentForge\App\Http\Controllers\User;

use Modules\Workflows\Http\Controllers\ModuleAutomationController;

final class AutomationController extends ModuleAutomationController
{
    protected function module(): string
    {
        return 'contentforge';
    }
}
