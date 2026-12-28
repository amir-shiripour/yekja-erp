<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Modules\ContentForge\App\Livewire\Admin\ThemeStudio;
use Modules\ResellerHub\App\Services\ImpersonationSessionService;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;
use Tests\TestCase;

/**
 * A super-admin/reseller who enters a sub-account through login-as must be able
 * to change THAT sub-account's theme from the tenant-scoped Theme Studio, while
 * the global /settings route stays closed (403) to protect platform-wide state.
 *
 * Uses a private in-memory SQLite DB so the real database is never touched.
 */
class TenantScopedThemeStudioTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootIsolatedDatabase();
        $this->createTenantsTable();
        $this->createUsersTable();
        $this->createPermissionTables();

        config(['permission.teams' => false]);

        // Minimal role/permission rows so Spatie's hasRole()/can() work.
        $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $perm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'content.themes.manage', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($perm);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
    }

    /**
     * Create the platform super-admin/reseller (id 1) that the impersonation
     * record points back to.
     */
    private function makeImpersonator(): User
    {
        $impersonator = User::create([
            'id' => 1,
            'tenant_id' => null,
            'name' => 'مدیر ارشد سامانه',
            'email' => 'platform@yekja.local',
            'password' => 'secret',
        ]);
        $impersonator->assignRole('super-admin');

        return $impersonator;
    }

    protected function tearDown(): void
    {
        app(TenantManager::class)->setTenant(null);
        Auth::guard('web')->logout();
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    public function test_impersonating_operator_can_activate_crm_web_and_portal_themes_scoped_to_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'زیرمجموعه تستی',
            'subdomain' => 'scope-test',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['appearance' => [
                'crm_theme_key' => 'default',
                'web_theme_key' => 'tenant-landing',
                'portal_theme_key' => 'client-portal',
                'crm_enable_overrides' => 'true',
            ]],
        ]);

        $this->makeImpersonator(); // id=1, platform super-admin
        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ادمینsub-account',
            'email' => 'admin@scope-test.local',
            'password' => 'secret',
        ]);
        $admin->assignRole('admin');

        $tenantManager = app(TenantManager::class);
        $tenantManager->setTenant($tenant);
        Auth::guard('web')->login($admin);

        // Start a valid, server-side impersonation by a platform super-admin/reseller.
        $request = Request::create('/scope-test/user/dashboard', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'PHPUnit-Agent']);
        $this->app->instance('request', $request);

        app(ImpersonationSessionService::class)->begin(
            $request,
            1,
            $tenant,
            $admin,
            'central-fingerprint'
        );

        app()->instance('currentTenant', $tenant);
        view()->share('currentTenant', $tenant);

        $studio = app(ThemeStudio::class);

        // The studio boots cleanly for a valid impersonating operator.
        $studio->booted();
        $studio->mount();

        $this->assertSame('default', $studio->activeCrmTheme);
        $this->assertSame('tenant-landing', $studio->activeWebTheme);
        $this->assertSame('client-portal', $studio->activePortalTheme);

        $studio->activateCrmTheme('admin-pro');
        $studio->activateWebTheme('yekja-website');
        $studio->activatePortalTheme('client-portal');

        $appearance = $tenant->fresh()->settings['appearance'];
        $this->assertSame('admin-pro', $appearance['crm_theme_key']);
        $this->assertSame('yekja-website', $appearance['web_theme_key']);
        $this->assertSame('client-portal', $appearance['portal_theme_key']);
        $this->assertSame('true', $appearance['crm_enable_overrides']);

        $studio->toggleCrmOverrides();
        $this->assertSame('false', $tenant->fresh()->settings['appearance']['crm_enable_overrides']);
    }

    public function test_global_settings_route_requires_super_admin_role_and_guard_admin_panel_blocks_impersonation(): void
    {
        // /settings is guarded by role:super-admin at the route layer.
        $settingsRoute = \Illuminate\Support\Facades\Route::getRoutes()->getByName('settings.index');
        $this->assertNotNull($settingsRoute);
        $this->assertContains('role:super-admin', $settingsRoute->gatherMiddleware());

        // GuardAdminPanel denies /admin for an impersonated (tenant-bound) session.
        $tenant = Tenant::create([
            'name' => 'زیرمجموعه تستی',
            'subdomain' => 'scope-test-3',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $this->makeImpersonator();
        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ادمینsub-account',
            'email' => 'admin@scope-test-3.local',
            'password' => 'secret',
        ]);
        $admin->assignRole('admin');

        app(TenantManager::class)->setTenant($tenant);
        Auth::guard('web')->login($admin);
        $request = Request::create('/admin', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'PHPUnit-Agent']);
        $request->setLaravelSession(app('session.store'));
        $this->app->instance('request', $request);
        app(ImpersonationSessionService::class)->begin($request, 1, $tenant, $admin, 'central-fingerprint');

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('دسترسی به پنل مدیریت سامانه فقط برای مدیر کل مجاز است.');

        app(\App\Http\Middleware\GuardAdminPanel::class)->handle($request, fn () => new \Illuminate\Http\Response('ok'));
    }

    public function test_application_cache_flush_does_not_invalidate_impersonation_state(): void
    {
        $tenant = Tenant::create([
            'name' => 'زیرمجموعه تستی',
            'subdomain' => 'scope-test-flush',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $this->makeImpersonator();
        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ادمینsub-account',
            'email' => 'admin@scope-test-flush.local',
            'password' => 'secret',
        ]);
        $admin->assignRole('admin');

        app(TenantManager::class)->setTenant($tenant);
        Auth::guard('web')->login($admin);
        $request = Request::create('/scope-test-flush/user/dashboard', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'PHPUnit-Agent']);
        $this->app->instance('request', $request);
        $service = app(ImpersonationSessionService::class);
        $service->begin($request, 1, $tenant, $admin, 'central-fingerprint');

        $this->assertTrue($service->isImpersonating());

        // Flush the default application cache (as ThemeManager::syncAndBuildAssets does).
        \Illuminate\Support\Facades\Cache::flush();

        $this->assertTrue($service->isImpersonating(), 'Impersonation must survive a general cache flush');
    }

    public function test_plain_tenant_admin_without_impersonation_is_forbidden_from_theme_studio(): void
    {
        $tenant = Tenant::create([
            'name' => 'زیرمجموعه تستی',
            'subdomain' => 'scope-test-2',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ادمینsub-account',
            'email' => 'admin@scope-test-2.local',
            'password' => 'secret',
        ]);
        $admin->assignRole('admin');

        app(TenantManager::class)->setTenant($tenant);
        Auth::guard('web')->login($admin);
        app()->instance('currentTenant', $tenant);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(ThemeStudio::class)->booted();
    }
}
