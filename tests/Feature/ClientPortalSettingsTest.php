<?php

namespace Tests\Feature;

use App\Models\User;
use App\View\Components\ClientPortal\Shell;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;
use Modules\Clients\App\Livewire\Settings\ClientDashboardSettings;
use Modules\Clients\App\Services\ClientPortalConfigService;
use Modules\Clients\Entities\Client;
use Tests\TestCase;

class ClientPortalSettingsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_client_portal_settings_save_branding_appearance_and_nav_items(): void
    {
        $user = User::first() ?? User::factory()->create(['password' => bcrypt('password')]);
        $this->actingAs($user);

        $lw = Livewire::test(ClientDashboardSettings::class);
        $lwHtml = $lw->html();
        $this->assertStringContainsString('پالت رنگ پیشنهادی', $lwHtml);
        $this->assertStringContainsString('توکن‌های ظاهری و تجربه کاربری پورتال', $lwHtml);
        $this->assertStringNotContainsString('پیش‌نمایش زنده پرتال', $lwHtml);
        $this->assertStringNotContainsString('افکت شیشه‌ای داک موبایل', $lwHtml);
        $this->assertStringNotContainsString('شخصی‌سازی منوی کناری و داک موبایل پورتال', $lwHtml);

        $lw->set('portalTitle', 'پورتال VIP کلینیک')
            ->set('portalSubtitle', 'نسخه سازمانی')
            ->set('portalThemeColor', 'custom')
            ->set('customBrandColor', '#10b981')
            ->set('defaultThemeMode', 'dark')
            ->set('allowThemeToggle', false)
            ->set('portalRadius', 36)
            ->set('glassDockEnabled', false)
            ->set('showFooter', false)
            ->set('footerText', 'کپی‌رایت تست فوتر')
            ->set('showStatusBadge', false)
            ->set('customCss', '.portal-test { opacity: 1; }')
            ->call('saveBranding')
            ->assertHasNoErrors()
            ->set('customQuickLinks', [
                ['title' => 'قوانین سایت', 'url' => '/terms', 'new_tab' => true],
            ])
            ->call('saveModules')
            ->assertHasNoErrors()
            ->set('announcementEnabled', true)
            ->set('announcementTitle', 'اطلاعیه آزمایشی')
            ->set('announcementBody', 'متن اطلاعیه تستی')
            ->set('supportEnabled', true)
            ->set('supportLabel', 'پشتیبانی تست')
            ->call('saveAnnouncement')
            ->assertHasNoErrors()
            ->set('showAccountLogout', false)
            ->set('maintenanceEnabled', true)
            ->set('maintenanceTitle', 'بروزرسانی اضطراری')
            ->call('saveAccess')
            ->assertHasNoErrors();

        $service = app(ClientPortalConfigService::class);
        $service->clearMemo();

        $appearance = $service->appearance();
        $this->assertSame('custom', $appearance['theme_color']);
        $this->assertSame('#10b981', $appearance['brand_css_value']);
        $this->assertSame('dark', $appearance['default_theme_mode']);
        $this->assertFalse($appearance['allow_theme_toggle']);
        $this->assertSame(36, $appearance['radius']);
        $this->assertTrue($appearance['glass_dock_enabled']);
        $this->assertFalse($appearance['show_footer']);

        $tokensHtml = View::make('themes.client-portal.partials.tokens')->render();
        $this->assertStringContainsString('--portal-brand: #10b981;', $tokensHtml);
        $this->assertStringContainsString('--portal-radius: 36px;', $tokensHtml);
        $this->assertStringContainsString('.portal-test { opacity: 1; }', $tokensHtml);

        $shell = new Shell(dark: true);
        $this->assertSame('پورتال VIP کلینیک', $shell->portalTitle);
        $this->assertSame('نسخه سازمانی', $shell->portalSubtitle);
        $this->assertFalse($shell->showStatusBadge);
        $this->assertFalse($shell->showLogout);
        $this->assertFalse($shell->allowThemeToggle);
        $this->assertTrue($shell->glassDockEnabled);
        $this->assertCount(1, $shell->customQuickLinks);

        // Side-menu always uses default portal-glass and respects showLogout=false
        $glassVars = get_object_vars($shell);
        $glassVars['items'][0]['current'] = true;
        $sideMenuHtml = View::make('themes.client-portal.partials.side-menu', $glassVars)->render();
        $this->assertStringContainsString('portal-glass', $sideMenuHtml);
        $this->assertStringContainsString('portal-glass-pill', $sideMenuHtml);
        $this->assertStringNotContainsString('خروج از حساب', $sideMenuHtml);

        // Announcement & Support render in client-portal shell
        $shellHtml = Blade::render('<x-client-portal.shell />');
        $this->assertStringContainsString('اطلاعیه آزمایشی', $shellHtml);
        $this->assertStringContainsString('پشتیبانی تست', $shellHtml);

        // Footer off + maintenance in client-portal layout override (stays inside client-portal theme!)
        $client = Client::withoutGlobalScopes()->first();
        if ($client) {
            auth('client')->login($client);
            $portalLayoutHtml = View::make('themes.client-portal.overrides.clients.layouts.client')->render();
            $this->assertStringContainsString('بروزرسانی اضطراری', $portalLayoutHtml);
            $this->assertStringContainsString('--portal-brand: #10b981;', $portalLayoutHtml);
            $this->assertStringNotContainsString('<footer', $portalLayoutHtml);

            $defaultLayoutHtml = View::make('clients::layouts.client')->render();
            $this->assertStringNotContainsString('<footer', $defaultLayoutHtml);
            $this->assertStringContainsString('بروزرسانی اضطراری', $defaultLayoutHtml);
        }
    }
}
