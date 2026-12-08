<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\ThemeManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ContractForgeAdminProViewsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_contractforge_user_pages_render_with_admin_pro_overrides(): void
    {
        if (! Route::has('user.contracts.index')) {
            $this->markTestSkipped('ContractForge routes are not registered.');
        }

        $user = User::query()->first();
        if (! $user) {
            $this->markTestSkipped('No user found in database.');
        }

        $this->actingAs($user);

        $routes = [
            'user.contracts.index',
            'user.contracts.templates.index',
            'user.contracts.templates.create',
            'user.contracts.rules.index',
            'user.contracts.rules.create',
            'user.contracts.settings.edit',
        ];

        foreach ($routes as $routeName) {
            $response = $this->get(route($routeName));
            $response->assertOk();
            $response->assertDontSee('font-mono', false);
        }
    }
}
