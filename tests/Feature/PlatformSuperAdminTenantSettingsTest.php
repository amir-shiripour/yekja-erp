<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Services\ImpersonationSessionService;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;
use Modules\Settings\Http\Controllers\SettingsController;
use Tests\TestCase;

/**
 * Inside a tenant, the platform super-admin settings route must read and write
 * tenant-scoped overrides only. Central super-admin requests keep writing the
 * global platform rows.
 */
class PlatformSuperAdminTenantSettingsTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootIsolatedDatabase();
        $this->createTenantsTable();
        $this->createUsersTable();
        $this->createPermissionTables();
        $this->createOrdersTable();
        $this->createTenantModulesTable();

        config(['permission.teams' => false]);

        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $superAdminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'reseller', 'guard_name' => 'web']);
        $perm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'content.themes.manage', 'guard_name' => 'web']);
        $superAdminRole->givePermissionTo($perm);

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('key');
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('content_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Process::fake(['*' => Process::result(output: 'vite build ok', exitCode: 0)]);
    }

    protected function tearDown(): void
    {
        app(TenantManager::class)->setTenant(null);
        Auth::guard('web')->logout();
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    private function makePlatformIdentity(): User
    {
        $superAdmin = User::create([
            'id' => 1,
            'tenant_id' => null,
            'name' => 'مدیر ارشد سامانه',
            'email' => 'platform@yekja.local',
            'password' => 'secret',
        ]);
        $superAdmin->assignRole('super-admin');
        $superAdmin->assignRole('reseller');

        return $superAdmin;
    }

    private function themeUpdateRequest(array $overrides = []): Request
    {
        return Request::create('/settings', 'POST', array_merge([
            'active_tab' => 'themes',
            'crm_theme_key' => 'booking',
            'crm_enable_overrides' => 'true',
            'app_theme' => 'tenant-landing',
            'client_portal_theme_key' => 'client-portal',
        ], $overrides), [], [], ['HTTP_USER_AGENT' => 'PHPUnit-Agent']);
    }

    public function test_tenant_settings_update_writes_tenant_overrides_and_never_global_rows(): void
    {
        $tenant = Tenant::create([
            'name' => 'زیرمجموعه تستی',
            'subdomain' => 'scope-settings',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['appearance' => [
                'crm_theme_key' => 'admin-pro',
                'web_theme_key' => 'tenant-landing',
                'portal_theme_key' => 'client-portal',
                'crm_enable_overrides' => 'true',
            ]],
        ]);

        $superAdmin = $this->makePlatformIdentity();
        $admin = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'ادمین زیرمجموعه',
            'email' => 'admin@scope-settings.local',
            'password' => 'secret',
        ]);
        $admin->assignRole('admin');

        app(TenantManager::class)->setTenant($tenant);
        app()->instance('currentTenant', $tenant);
        view()->share('currentTenant', $tenant);
        Auth::guard('web')->login($admin);

        $request = $this->themeUpdateRequest();
        $request->setLaravelSession(app('session.store'));
        $this->app->instance('request', $request);
        app(ImpersonationSessionService::class)->begin($request, $superAdmin->id, $tenant, $admin, 'central-fingerprint');

        // Seed a global CRM theme row to prove it is not touched by a tenant save.
        DB::table('content_settings')->insert([
            'key' => 'crm.theme_key',
            'value' => 'default',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(SettingsController::class)->update($request);

        $appearance = $tenant->fresh()->settings['appearance'];
        $this->assertSame('booking', $appearance['crm_theme_key']);
        $this->assertSame('tenant-landing', $appearance['web_theme_key']);
        $this->assertSame('client-portal', $appearance['portal_theme_key']);
        $this->assertSame('true', $appearance['crm_enable_overrides']);

        // Global CRM theme stays untouched.
        $this->assertSame(
            'default',
            DB::table('content_settings')->where('key', 'crm.theme_key')->value('value')
        );

        // Non-theme values are stored as tenant-scoped settings rows only.
        $this->assertDatabaseHas('settings', [
            'tenant_id' => $tenant->id,
            'key' => 'app_theme',
            'value' => 'tenant-landing',
        ]);
        $this->assertDatabaseMissing('settings', [
            'tenant_id' => null,
            'key' => 'app_theme',
        ]);
    }

    public function test_central_settings_update_still_writes_global_rows(): void
    {
        $superAdmin = $this->makePlatformIdentity();

        app(TenantManager::class)->setTenant(null);
        app()->instance('currentTenant', null);
        Auth::guard('web')->login($superAdmin);

        $request = $this->themeUpdateRequest(['crm_theme_key' => 'admin-pro']);
        $this->app->instance('request', $request);

        app(SettingsController::class)->update($request);

        $this->assertSame(
            'admin-pro',
            DB::table('content_settings')->where('key', 'crm.theme_key')->value('value')
        );
        $this->assertDatabaseHas('settings', [
            'tenant_id' => null,
            'key' => 'app_theme',
            'value' => 'tenant-landing',
        ]);
    }
}
