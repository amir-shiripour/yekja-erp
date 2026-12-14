<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\GuardAdminPanel;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;
use Tests\TestCase;

/**
 * Regression test for the /admin panel guard.
 *
 * A workspace can hand its own administrator the "admin" role. That role is a
 * shared row and also carries platform permissions, so without the guard the
 * workspace administrator could open the platform panel.
 *
 * This test never touches the real database: it builds its own SQLite
 * in-memory connection, and roles stay in memory as loaded relations.
 */
class AdminPanelGuardTest extends TestCase
{
    private const CONNECTION = 'admin_guard_sqlite';

    private ?string $originalConnection = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->originalConnection = config('database.default');

        config([
            'database.connections.' . self::CONNECTION => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
            'database.default' => self::CONNECTION,
        ]);

        DB::purge(self::CONNECTION);
        DB::setDefaultConnection(self::CONNECTION);

        Schema::connection(self::CONNECTION)->create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('subdomain')->unique();
            $table->string('custom_domain')->nullable();
            $table->string('status')->default(Tenant::STATUS_ACTIVE);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection(self::CONNECTION)->create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('profile_photo_path', 2048)->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        DB::purge(self::CONNECTION);

        if ($this->originalConnection !== null) {
            DB::setDefaultConnection($this->originalConnection);
            config(['database.default' => $this->originalConnection]);
        }

        parent::tearDown();
    }

    public function test_workspace_admin_is_sent_back_to_own_dashboard_from_admin_paths(): void
    {
        $tenant = Tenant::create([
            'name' => 'Workspace',
            'subdomain' => 'guard-test',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $user = $this->makeUser($tenant, ['admin']);

        foreach (['admin', 'admin/users', 'admin/clients'] as $path) {
            $response = $this->runGuard($path, $user);

            $this->assertSame(302, $response->getStatusCode(), "Unexpected status for /{$path}");
            $this->assertStringContainsString(
                '/' . $tenant->subdomain . '/user/dashboard',
                (string) $response->headers->get('Location'),
                "Workspace admin was not sent to its own dashboard from /{$path}"
            );
        }
    }

    public function test_super_admin_reaches_admin_panel(): void
    {
        $superAdmin = $this->makeUser(null, ['super-admin']);

        $this->assertSame(200, $this->runGuard('admin', $superAdmin)->getStatusCode());
        $this->assertSame(200, $this->runGuard('admin/users', $superAdmin)->getStatusCode());
    }

    public function test_guest_is_not_blocked_before_login(): void
    {
        $this->assertSame(200, $this->runGuard('admin')->getStatusCode());
    }

    public function test_guard_is_registered_in_the_web_middleware_group(): void
    {
        $groups = $this->app->make(HttpKernel::class)->getMiddlewareGroups();

        $this->assertContains(GuardAdminPanel::class, $groups['web'] ?? []);
    }

    private function makeUser(?Tenant $tenant, array $roles): User
    {
        $user = User::create([
            'tenant_id' => $tenant?->id,
            'name' => 'Guard Test User',
            'email' => 'guard-test-' . uniqid() . '@example.com',
            'password' => 'password',
        ]);

        // Keep roles in memory: no roles/permissions tables are needed.
        $user->setRelation('roles', collect($roles)->map(
            fn (string $name) => new Role(['name' => $name, 'guard_name' => 'web'])
        ));

        return $user;
    }

    private function runGuard(string $path, ?User $user = null): SymfonyResponse
    {
        $request = Request::create('http://crm-laravel.test/' . ltrim($path, '/'), 'GET');
        $this->app->instance('request', $request);

        if ($user) {
            Auth::guard('web')->setUser($user);
        }

        return $this->app->make(GuardAdminPanel::class)->handle(
            $request,
            fn () => new Response('ok', 200)
        );
    }
}
