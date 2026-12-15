<?php

namespace Tests\Unit;

use App\Services\Modules\MenuCustomizationService;
use Tests\TestCase;

class MenuCustomizationServiceTest extends TestCase
{
    public function test_group_counter_toggle_method_is_available(): void
    {
        $service = app(MenuCustomizationService::class);

        $this->assertTrue(
            method_exists($service, 'isGroupCounterEnabled'),
            'MenuManagerController calls isGroupCounterEnabled(); the service must provide it.'
        );

        $this->assertIsBool($service->isGroupCounterEnabled());
    }
}
