<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

class ContractResellerScopingTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootIsolatedDatabase();

        Schema::create('contract_templates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->string('name');
            $table->string('purpose')->default('general');
            $table->string('entity_type')->default('user');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('resellers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('company_name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        $this->createPermissionTables();

        DB::table('resellers')->insert([
            ['id' => 1, 'user_id' => 100, 'company_name' => 'R1'],
            ['id' => 2, 'user_id' => 200, 'company_name' => 'R2'],
        ]);
        DB::table('tenants')->insert([
            ['id' => 10, 'reseller_id' => 1, 'name' => 'T10'],
            ['id' => 20, 'reseller_id' => 2, 'name' => 'T20'],
        ]);
        DB::table('users')->insert([
            ['id' => 100, 'tenant_id' => null, 'name' => 'R1 owner'],
            ['id' => 101, 'tenant_id' => 10, 'name' => 'T10 user'],
            ['id' => 200, 'tenant_id' => null, 'name' => 'R2 owner'],
            ['id' => 201, 'tenant_id' => 20, 'name' => 'T20 user'],
        ]);
        DB::table('contract_templates')->insert([
            ['id' => 1, 'tenant_id' => null, 'reseller_id' => null, 'name' => 'Global general', 'purpose' => 'general', 'entity_type' => 'user', 'is_active' => 1],
            ['id' => 2, 'tenant_id' => null, 'reseller_id' => 1, 'name' => 'R1 kyc', 'purpose' => 'kyc', 'entity_type' => 'user', 'is_active' => 1],
            ['id' => 3, 'tenant_id' => null, 'reseller_id' => 2, 'name' => 'R2 kyc', 'purpose' => 'kyc', 'entity_type' => 'user', 'is_active' => 1],
            ['id' => 4, 'tenant_id' => 10, 'reseller_id' => null, 'name' => 'T10 kyc', 'purpose' => 'kyc', 'entity_type' => 'user', 'is_active' => 1],
            ['id' => 5, 'tenant_id' => null, 'reseller_id' => null, 'name' => 'Global kyc', 'purpose' => 'kyc', 'entity_type' => 'user', 'is_active' => 1],
        ]);
    }

    protected function tearDown(): void
    {
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    public function test_reseller_only_sees_global_own_and_own_tenant_templates(): void
    {
        $reseller1 = User::withoutGlobalScopes()->findOrFail(100);
        $reseller2 = User::withoutGlobalScopes()->findOrFail(200);
        $tenantUser = User::withoutGlobalScopes()->findOrFail(101);

        $this->assertSame(
            [2, 5],
            ContractModuleHelper::templateQueryForUser($reseller1, 'kyc')->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame(
            [3, 5],
            ContractModuleHelper::templateQueryForUser($reseller2, 'kyc')->orderBy('id')->pluck('id')->all()
        );
        $this->assertSame(
            [2, 4, 5],
            ContractModuleHelper::templateQueryForUser($tenantUser, 'kyc')->orderBy('id')->pluck('id')->all()
        );
    }

    public function test_reseller_cannot_issue_a_contract_for_another_resellers_user(): void
    {
        $reseller1 = User::withoutGlobalScopes()->findOrFail(100);

        $this->assertNotNull(ContractModuleHelper::resolveEntityForUser('user', 101, $reseller1));
        $this->assertNull(ContractModuleHelper::resolveEntityForUser('user', 201, $reseller1));
        $this->assertNull(ContractModuleHelper::resolveEntityForUser('user', 200, $reseller1));
    }
}
