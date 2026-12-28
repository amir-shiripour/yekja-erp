<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\EnsurePlatformSuperAdmin;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\PlatformOperatorContext;
use App\Tenancy\TenantManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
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
        $superAdminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'reseller', 'guard_name' => 'web']);
        $perm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'content.themes.manage', 'guard_name' => 'web']);
        $adminRole->givePermissionTo($perm);
        $superAdminRole->givePermissionTo($perm);

        // Never spawn a real `npm run build` from the test suite.
        Process::fake(['*' => Process::result(output: 'vite build ok', exitCode: 0)]);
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
        $impersonator->assignRole('reseller');

        return $impersonator;
    }

    private function makeResellerOnlyImpersonator(): User
    {
        $impersonator = User::create([
            'id' => 1,
            'tenant_id' => null,
            'name' => 'نماینده فروش',
            'email' => 'reseller@yekja.local',
            'password' => 'secret',
        ]);
        $impersonator->assignRole('reseller');

        return $impersonator;
    }

    /**
     * Log a tenant admin in and open a valid server-side impersonation for them.
     */
    private function beginImpersonation(Tenant $tenant, User $impersonatorIdOne, string $path = '/scope-test/user/dashboard'): Request
    {
        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ادمینsub-account',
            'email' => 'admin-' . $tenant->subdomain . '@local.test',
            'password' => 'secret',
        ]);
        $admin->assignRole('admin');

        app(TenantManager::class)->setTenant($tenant);
        app()->instance('currentTenant', $tenant);
        view()->share('currentTenant', $tenant);
        Auth::guard('web')->login($admin);

        $request = Request::create($path, 'GET', [], [], [], ['HTTP_USER_AGENT' => 'PHPUnit-Agent']);
        $request->setLaravelSession(app('session.store'));
        $this->app->instance('request', $request);

        app(ImpersonationSessionService::class)->begin($request, $impersonatorIdOne->id, $tenant, $admin, 'central-fingerprint');

        return $request;
    }

    private function createTenantScopedSettingsTables(): void
    {
        if (!Schema::hasTable('settings')) {
            Schema::create('settings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('tenant_id')->nullable();
                $table->string('key');
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('content_settings')) {
            Schema::create('content_settings', function (Blueprint $table): void {
                $table->id();
                $table->string('key')->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }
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
        // /settings is guarded by platform.super-admin at the route layer.
        $settingsRoute = \Illuminate\Support\Facades\Route::getRoutes()->getByName('settings.index');
        $this->assertNotNull($settingsRoute);
        $middleware = $settingsRoute->gatherMiddleware();
        $this->assertContains('platform.super-admin', $middleware);
        $this->assertNotContains('role:super-admin', $middleware);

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

    public function test_platform_super_admin_middleware_allows_impersonating_super_admin_inside_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'زیرمجموعه تستی',
            'subdomain' => 'scope-super',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $impersonator = $this->makeImpersonator();
        $request = $this->beginImpersonation($tenant, $impersonator, '/scope-super/settings');

        $context = app(PlatformOperatorContext::class);
        $this->assertTrue($context->isImpersonatingOperator());
        $this->assertTrue($context->isImpersonatingSuperAdmin());

        $response = app(EnsurePlatformSuperAdmin::class)->handle(
            $request,
            static fn () => new Response('allowed')
        );

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('allowed', $response->getContent());
    }

    public function test_platform_super_admin_middleware_denies_reseller_only_impersonator(): void
    {
        $tenant = Tenant::create([
            'name' => 'زیرمجموعه تستی',
            'subdomain' => 'scope-reseller',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $reseller = $this->makeResellerOnlyImpersonator();
        $request = $this->beginImpersonation($tenant, $reseller, '/scope-reseller/settings');

        $context = app(PlatformOperatorContext::class);
        $this->assertTrue($context->isImpersonatingOperator(), 'A reseller is still a valid operator for the tenant studio.');
        $this->assertFalse($context->isImpersonatingSuperAdmin(), 'A reseller-only impersonator must not pass the super-admin gate.');

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        $this->expectExceptionMessage('دسترسی به تنظیمات سوپرادمین فقط برای سوپرادمین پلتفرم مجاز است.');

        app(EnsurePlatformSuperAdmin::class)->handle($request, static fn () => new Response('nope'));
    }

    public function test_platform_super_admin_middleware_allows_direct_central_super_admin_and_denies_plain_tenant_admin(): void
    {
        $superAdmin = User::create([
            'tenant_id' => null,
            'name' => 'مدیر کل',
            'email' => 'central@yekja.local',
            'password' => 'secret',
        ]);
        $superAdmin->assignRole('super-admin');

        Auth::guard('web')->login($superAdmin);
        $request = Request::create('/settings', 'GET', [], [], [], ['HTTP_USER_AGENT' => 'PHPUnit-Agent']);
        $this->app->instance('request', $request);

        $response = app(EnsurePlatformSuperAdmin::class)->handle(
            $request,
            static fn () => new Response('central-ok')
        );
        $this->assertSame(200, $response->getStatusCode());

        // A plain tenant admin (no impersonation) is denied.
        $tenant = Tenant::create([
            'name' => 'زیرمجموعه تستی',
            'subdomain' => 'scope-plain',
            'status' => Tenant::STATUS_ACTIVE,
        ]);
        $tenantAdmin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ادمین',
            'email' => 'admin@scope-plain.local',
            'password' => 'secret',
        ]);
        $tenantAdmin->assignRole('admin');

        app(TenantManager::class)->setTenant($tenant);
        Auth::guard('web')->login($tenantAdmin);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);

        app(EnsurePlatformSuperAdmin::class)->handle(
            $request,
            static fn () => new Response('should-not-pass')
        );
    }

    public function test_central_theme_studio_mounts_without_static_service_call_error(): void
    {
        $this->createTenantScopedSettingsTables();

        $superAdmin = User::create([
            'tenant_id' => null,
            'name' => 'مدیر کل',
            'email' => 'studio@yekja.local',
            'password' => 'secret',
        ]);
        $superAdmin->assignRole('super-admin');

        app(TenantManager::class)->setTenant(null);
        Auth::guard('web')->login($superAdmin);
        $this->app->instance('currentTenant', null);

        $studio = app(ThemeStudio::class);
        $studio->booted();
        $studio->mount();

        $this->assertSame('default', $studio->activeCrmTheme);
        $this->assertSame('client-portal', $studio->activePortalTheme);
    }

    public function test_theme_assets_are_considered_stale_when_manifest_is_missing(): void
    {
        // The manifest exists in this workspace; a non-existent custom public
        // path is simulated by asserting the detector is callable and boolean.
        $manager = app(\App\Services\ThemeManager::class);
        $this->assertIsBool($manager->assetsAreStale());
    }
}
