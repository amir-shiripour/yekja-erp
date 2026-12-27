<?php

namespace Tests\Feature\Tenancy;

use App\Actions\Fortify\CreateNewUser;
use App\Auth\SignupService;
use App\Http\Controllers\Admin\UserController;
use App\Models\Role;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use ReflectionMethod;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Regression coverage for the platform/workspace identity boundary.
 *
 * Runs on a private in-memory SQLite database so it can never touch the real
 * application data.
 */
class PlatformTenantBoundaryTest extends TestCase
{
    private const CONNECTION = 'platform_boundary_sqlite';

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

        Schema::connection(self::CONNECTION)->create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('mobile')->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('subdomain')->unique();
            $table->string('custom_domain')->nullable();
            $table->string('status')->default(Tenant::STATUS_ACTIVE);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::connection(self::CONNECTION)->create('roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name');
            $table->string('display_name')->nullable();
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::connection(self::CONNECTION)->create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::connection(self::CONNECTION)->create('model_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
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

    public function test_platform_staff_can_never_be_bound_and_corrupted_platform_roles_deny_all_abilities(): void
    {
        $tenant = Tenant::create([
            'name' => 'Boundary Clinic',
            'subdomain' => 'boundary-clinic',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $boundary = app(TenantRoleBoundary::class);

        $superAdminRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'client-basic', 'guard_name' => 'web']);

        $superAdmin = User::create([
            'name' => 'Platform Owner',
            'email' => 'platform-owner@example.test',
            'password' => 'secret',
            'tenant_id' => null,
        ]);
        $superAdmin->assignRole($superAdminRole);

        $this->assertTrue($boundary->isPlatformStaff($superAdmin));
        $this->assertTrue($boundary->isPlatformOperator($superAdmin));
        $this->assertFalse($boundary->canBindToTenant($superAdmin, (int) $tenant->id));

        // Simulate the legacy corrupted row: a super-admin bound to a workspace.
        $superAdmin->forceFill(['tenant_id' => $tenant->id])->save();
        $superAdmin->unsetRelation('roles');

        $this->assertFalse($boundary->isPlatformOperator($superAdmin));
        $this->assertFalse($boundary->hasValidTenantIdentity($superAdmin));
        $this->assertFalse($boundary->canBindToTenant($superAdmin, (int) $tenant->id));
        $this->assertFalse($superAdmin->hasPermissionTo('clients.view'), 'A corrupted tenant-bound platform role must fail closed');

        $tenantAdmin = User::create([
            'name' => 'Workspace Admin',
            'email' => 'workspace-admin@example.test',
            'password' => 'secret',
            'tenant_id' => $tenant->id,
        ]);
        $tenantAdmin->assignRole('admin');

        $this->assertTrue($boundary->hasValidTenantIdentity($tenantAdmin));
        $this->assertTrue($boundary->areRolesAllowed(['admin', 'client-basic'], (int) $tenant->id));
        $this->assertFalse($boundary->areRolesAllowed(['super-admin'], (int) $tenant->id));
    }

    public function test_public_signup_and_fortify_never_assign_platform_roles(): void
    {
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::create(['name' => 'reseller', 'guard_name' => 'web']);
        Role::create(['name' => 'client-basic', 'guard_name' => 'web']);

        $boundary = app(TenantRoleBoundary::class);
        $this->assertFalse($boundary->isPublicRegistrationRole('admin'));
        $this->assertFalse($boundary->isPublicRegistrationRole('super-admin'));
        $this->assertFalse($boundary->isPublicRegistrationRole('reseller'));
        $this->assertTrue($boundary->isPublicRegistrationRole('client-basic'));

        $signup = app(SignupService::class);

        foreach (['admin', 'super-admin', 'reseller'] as $roleName) {
            try {
                $signup->createAccount([
                    'name' => 'Blocked Signup',
                    'email' => $roleName . '@example.test',
                    'password' => 'secret',
                ], Role::where('name', $roleName)->firstOrFail());

                $this->fail("Public signup accepted the platform role {$roleName}");
            } catch (\InvalidArgumentException) {
                $this->assertDatabaseMissing('users', ['email' => $roleName . '@example.test']);
            }
        }

        $created = $signup->createAccount([
            'name' => 'Allowed Signup',
            'email' => 'allowed@example.test',
            'password' => 'secret',
        ], Role::where('name', 'client-basic')->firstOrFail());

        $this->assertNull($created->tenant_id);
        $this->assertTrue($created->hasRole('client-basic'));

        $fortify = app(CreateNewUser::class);

        try {
            $fortify->create([
                'name' => 'Fortify Platform Signup',
                'email' => 'fortify-platform@example.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'super-admin',
            ]);

            $this->fail('Fortify registration accepted a platform-only role');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('role', $e->errors());
            $this->assertDatabaseMissing('users', ['email' => 'fortify-platform@example.test']);
        }
    }

    public function test_admin_user_role_assignment_respects_the_tenant_boundary(): void
    {
        $tenant = Tenant::create([
            'name' => 'Role Clinic',
            'subdomain' => 'role-clinic',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        Role::create(['name' => 'admin', 'guard_name' => 'web']);
        Role::create(['name' => 'reseller', 'guard_name' => 'web']);
        Role::create(['name' => 'clinic-staff', 'guard_name' => 'web', 'tenant_id' => $tenant->id]);

        $controller = app(UserController::class);
        $method = new ReflectionMethod($controller, 'roleBoundaryError');
        $method->setAccessible(true);

        $this->assertNull($method->invoke($controller, ['admin', 'clinic-staff'], (int) $tenant->id));
        $this->assertNotNull($method->invoke($controller, ['super-admin'], (int) $tenant->id));
        $this->assertNotNull($method->invoke($controller, ['reseller'], (int) $tenant->id));
        $this->assertNull($method->invoke($controller, ['super-admin', 'reseller'], null));
        $this->assertNotNull($method->invoke($controller, ['clinic-staff'], null));
    }

    public function test_repair_migration_moves_corrupted_super_admin_back_and_preserves_workspace_data(): void
    {
        Schema::connection(self::CONNECTION)->create('resellers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('reseller_sub_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });

        Schema::connection(self::CONNECTION)->create('reseller_invoices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->text('meta')->nullable();
            $table->timestamps();
        });

        $tenant = Tenant::create([
            'name' => 'Preserved Clinic',
            'subdomain' => 'preserved-clinic',
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        $superRole = Role::create(['name' => 'super-admin', 'guard_name' => 'web']);
        $adminRole = Role::create(['name' => 'admin', 'guard_name' => 'web']);
        $resellerRole = Role::create(['name' => 'reseller', 'guard_name' => 'web']);

        $corrupted = User::create([
            'name' => 'Corrupted Owner',
            'email' => 'corrupted@example.test',
            'password' => 'secret',
            'tenant_id' => $tenant->id,
        ]);
        $corrupted->assignRole($superRole, $adminRole, $resellerRole);

        $workspaceAdmin = User::create([
            'name' => 'Workspace Admin',
            'email' => 'workspace@example.test',
            'password' => 'secret',
            'tenant_id' => $tenant->id,
        ]);
        $workspaceAdmin->assignRole($adminRole);

        DB::table('resellers')->insert(['id' => 1, 'user_id' => $corrupted->id]);
        DB::table('reseller_sub_accounts')->insert(['id' => 1, 'reseller_id' => 1, 'tenant_id' => $tenant->id, 'user_id' => $corrupted->id]);
        DB::table('reseller_invoices')->insert([
            'id' => 1,
            'tenant_id' => $tenant->id,
            'meta' => json_encode(['source' => 'portal_purchase', 'buyer_user_id' => $corrupted->id, 'gateway' => 'zibal']),
        ]);

        $migration = include database_path('migrations/2026_12_21_001300_repair_platform_tenant_role_boundary.php');
        $migration->up();
        $migration->up(); // idempotent

        $this->assertNull(DB::table('users')->where('id', $corrupted->id)->value('tenant_id'));
        $this->assertSame((int) $tenant->id, (int) DB::table('users')->where('id', $workspaceAdmin->id)->value('tenant_id'));
        $this->assertSame((int) $tenant->id, (int) DB::table('tenants')->where('id', $tenant->id)->value('id'));

        $corrupted->unsetRelation('roles');
        $this->assertEqualsCanonicalizing(['super-admin', 'reseller'], $corrupted->getRoleNames()->all());
        $this->assertTrue($workspaceAdmin->fresh()->hasRole('admin'));

        $this->assertNull(DB::table('reseller_sub_accounts')->where('id', 1)->value('user_id'));

        $invoiceMeta = json_decode((string) DB::table('reseller_invoices')->where('id', 1)->value('meta'), true);
        $this->assertArrayNotHasKey('buyer_user_id', $invoiceMeta);
        $this->assertSame('portal_purchase', $invoiceMeta['source']);
        $this->assertSame('zibal', $invoiceMeta['gateway']);
    }
}
