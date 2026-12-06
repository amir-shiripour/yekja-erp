<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MobileDockConfigService;
use App\Services\Modules\ModuleMenuService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;
use Modules\ContentForge\Entities\ContentSetting;
use Tests\TestCase;

class MobileDockSettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ui_dock_renders_liquid_glass_style_and_quick_button(): void
    {
        $html = Blade::render('<x-ui.dock />');

        $this->assertStringContainsString('id="admin-dock-glass"', $html);
        $this->assertStringContainsString('admin-dock-glass', $html);
        $this->assertStringContainsString('aria-label="دسترسی سریع"', $html);
        $this->assertStringContainsString('open-command-palette', $html);
    }

    public function test_mobile_dock_settings_page_requires_admin_pro_theme(): void
    {
        $user = User::first() ?? User::factory()->create(['password' => bcrypt('password')]);
        ContentSetting::setValue('crm.theme_key', 'default');

        $this->actingAs($user)
            ->get(route('user.settings.mobile-dock.index'))
            ->assertNotFound();

        $menu = app(ModuleMenuService::class)->getAllForUser($user);
        $routes = collect($menu['settings'] ?? [])->pluck('route')->all();
        $this->assertNotContains('user.settings.mobile-dock.index', $routes);

        $adminSidebar = view('admin.partials.sidebar')->render();
        $this->assertStringNotContainsString('تنظیمات داک موبایل', $adminSidebar);
    }

    public function test_mobile_dock_settings_page_saves_and_resets_when_admin_pro_active(): void
    {
        $user = User::first() ?? User::factory()->create(['password' => bcrypt('password')]);
        ContentSetting::setValue('crm.theme_key', 'admin-pro');

        $this->assertSame(url('/user/settings/mobile-dock'), route('user.settings.mobile-dock.index'));

        $this->actingAs($user)
            ->get(route('user.settings.mobile-dock.index'))
            ->assertOk()
            ->assertSee('تنظیمات داک موبایل')
            ->assertSee('پیش‌نمایش زنده داک موبایل');

        $menu = app(ModuleMenuService::class)->getAllForUser($user);
        $routes = collect($menu['settings'] ?? [])->pluck('route')->all();
        $this->assertContains('user.settings.mobile-dock.index', $routes);

        $adminSidebar = view('admin.partials.sidebar')->render();
        $this->assertStringContainsString('تنظیمات داک موبایل', $adminSidebar);

        $payload = [
            'enabled' => true,
            'show_quick_button' => true,
            'items' => [
                [
                    'id' => 'custom_home',
                    'label' => 'پیشخوان ویژه',
                    'type' => 'url',
                    'url' => '/user/dashboard',
                    'icon' => 'home',
                    'enabled' => true,
                ],
                [
                    'id' => 'custom_search',
                    'label' => 'جستجوی ویژه',
                    'type' => 'command_palette',
                    'icon' => 'search',
                    'enabled' => true,
                ],
            ],
            'quick_items' => [
                [
                    'id' => 'custom_quick',
                    'label' => 'اقدام تستی',
                    'description' => 'توضیح تستی',
                    'type' => 'url',
                    'url' => '/user/clients',
                    'icon' => 'bolt',
                    'enabled' => true,
                ],
            ],
        ];

        $this->actingAs($user)
            ->post(route('user.settings.mobile-dock.update'), [
                'config_json' => json_encode($payload, JSON_UNESCAPED_UNICODE),
            ])
            ->assertRedirect(route('user.settings.mobile-dock.index'));

        $dockHtml = Blade::render('<x-ui.dock />');
        $this->assertStringContainsString('پیشخوان ویژه', $dockHtml);
        $this->assertStringContainsString('اقدام تستی', $dockHtml);

        $this->actingAs($user)
            ->post(route('user.settings.mobile-dock.reset'))
            ->assertRedirect(route('user.settings.mobile-dock.index'));

        $resetConfig = app(MobileDockConfigService::class)->getConfig();
        $this->assertSame('خانه', $resetConfig['items'][0]['label']);
    }
}
