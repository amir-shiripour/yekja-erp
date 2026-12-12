<?php

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Http\Requests\UpdateResellerSettingsRequest;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\Tests\TestCase;

/**
 * Regression tests for package references stored in reseller settings.
 *
 * The bug this locks down: the settings form always submits the hidden
 * `portal_featured_package_id`. When that package had been deleted (or belonged
 * to another reseller), the `exists` rule failed on every save, so a reseller
 * could not save any settings tab at all.
 */
class SettingsPackageReferenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
            'session.driver' => 'array',
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('mobile', 50)->nullable();
            $table->string('password')->nullable();
            $table->timestamps();
        });

        Schema::create('resellers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('company_name')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reseller_packages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id');
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('display_name')->nullable();
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('guard_name')->default('web');
            $table->timestamps();
        });

        Schema::create('model_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });
    }

    protected function tearDown(): void
    {
        Auth::logout();
        session()->flush();
        DB::disconnect('sqlite');

        parent::tearDown();
    }

    public function test_deleted_featured_package_does_not_block_settings_save(): void
    {
        [$user, $reseller] = $this->makeReseller();
        $this->actingAs($user);

        $request = $this->settingsRequest([
            'default_plan_duration_months' => 12,
            'portal_featured_package_id' => 999999,
        ]);

        $request->validateResolved();

        $this->assertNull($request->input('portal_featured_package_id'));
    }

    public function test_package_owned_by_another_reseller_is_rejected_and_cleared(): void
    {
        [$user] = $this->makeReseller();
        [, $otherReseller] = $this->makeReseller();

        $foreignPackageId = DB::table('reseller_packages')->insertGetId([
            'reseller_id' => $otherReseller->id,
            'name' => 'پکیج نمایندگی دیگر',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user);

        $request = $this->settingsRequest([
            'default_plan_duration_months' => 12,
            'portal_featured_package_id' => $foreignPackageId,
        ]);

        $request->validateResolved();

        $this->assertNull($request->input('portal_featured_package_id'));
    }

    public function test_valid_own_package_is_preserved(): void
    {
        [$user, $reseller] = $this->makeReseller();

        $packageId = DB::table('reseller_packages')->insertGetId([
            'reseller_id' => $reseller->id,
            'name' => 'پکیج خودی',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user);

        $request = $this->settingsRequest([
            'default_plan_duration_months' => 12,
            'portal_featured_package_id' => $packageId,
        ]);

        $request->validateResolved();

        $this->assertSame((string) $packageId, (string) $request->input('portal_featured_package_id'));
    }

    public function test_stale_default_package_is_cleared_too(): void
    {
        [$user] = $this->makeReseller();
        $this->actingAs($user);

        $request = $this->settingsRequest([
            'default_plan_duration_months' => 12,
            'default_package_id' => 888888,
        ]);

        $request->validateResolved();

        $this->assertNull($request->input('default_package_id'));
    }

    private function settingsRequest(array $payload): UpdateResellerSettingsRequest
    {
        $request = UpdateResellerSettingsRequest::create('/user/reseller/settings', 'POST', $payload);
        $request->setContainer(app());
        $request->setRedirector(app('redirect'));

        return $request;
    }

    private function makeReseller(): array
    {
        $user = User::create([
            'name' => 'کاربر ' . uniqid('', true),
            'email' => uniqid('', true) . '@example.test',
        ]);

        $reseller = Reseller::create([
            'user_id' => $user->id,
            'company_name' => 'نمایندگی ' . uniqid('', true),
            'status' => Reseller::STATUS_ACTIVE,
        ]);

        return [$user, $reseller];
    }
}
