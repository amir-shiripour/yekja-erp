<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use App\Tenancy\TenantManager;
use DomainException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Services\Kyc\KycContractRequirementService;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

class KycContractRequirementTest extends TestCase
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
            $table->string('entity_type')->default('user');
            $table->string('purpose')->default('general');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->string('name')->nullable();
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('contract_number');
            $table->string('title')->nullable();
            $table->string('status')->default('active');
            $table->timestamp('signed_at')->nullable();
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        app(TenantManager::class)->setTenant(null);
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    public function test_only_active_user_templates_are_selectable(): void
    {
        DB::table('contract_templates')->insert([
            ['id' => 1, 'tenant_id' => null, 'name' => 'User active', 'entity_type' => 'user', 'purpose' => 'kyc', 'is_active' => 1],
            ['id' => 2, 'tenant_id' => null, 'name' => 'Treatment plan', 'entity_type' => 'treatment_plan', 'purpose' => 'kyc', 'is_active' => 1],
            ['id' => 3, 'tenant_id' => null, 'name' => 'User inactive', 'entity_type' => 'user', 'purpose' => 'kyc', 'is_active' => 0],
            ['id' => 4, 'tenant_id' => 9, 'name' => 'Other tenant', 'entity_type' => 'user', 'purpose' => 'kyc', 'is_active' => 1],
        ]);

        $service = app(KycContractRequirementService::class);

        $this->assertSame(1, $service->resolveTemplateId(1));
        $this->assertNull($service->resolveTemplateId(2));
        $this->assertNull($service->resolveTemplateId(3));
        $this->assertNull($service->resolveTemplateId(4));

        $tenant9 = new Tenant();
        $tenant9->id = 9;
        app(TenantManager::class)->setTenant($tenant9);
        $this->assertSame(4, $service->resolveTemplateId(4));
        $this->assertSame(1, $service->resolveTemplateId(1));
    }

    public function test_approval_fails_closed_for_unsigned_foreign_or_missing_contracts(): void
    {
        DB::table('contracts')->insert([
            ['id' => 10, 'tenant_id' => 2, 'contract_number' => 'C-10', 'title' => 'T', 'status' => 'active', 'signed_at' => null],
            ['id' => 11, 'tenant_id' => 2, 'contract_number' => 'C-11', 'title' => 'T', 'status' => 'signed', 'signed_at' => now()],
            ['id' => 12, 'tenant_id' => 3, 'contract_number' => 'C-12', 'title' => 'T', 'status' => 'signed', 'signed_at' => now()],
        ]);

        $service = app(KycContractRequirementService::class);
        $submission = new ResellerKycSubmission(['tenant_id' => 2, 'contract_id' => 10]);

        try {
            $service->assertReadyForApproval($submission);
            $this->fail('Unsigned contract must block approval.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('امضا', $e->getMessage());
        }

        $submission->contract_id = 11;
        $service->assertReadyForApproval($submission);

        $submission->contract_id = 12;
        try {
            $service->assertReadyForApproval($submission);
            $this->fail('A contract from another tenant must block approval.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('سامانه دیگری', $e->getMessage());
        }

        $submission->contract_id = 999;
        try {
            $service->assertReadyForApproval($submission);
            $this->fail('A missing contract must block approval.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('یافت نشد', $e->getMessage());
        }
    }

    public function test_contract_lookup_is_tenant_scoped_even_inside_a_tenant_context(): void
    {
        DB::table('contracts')->insert([
            ['id' => 20, 'tenant_id' => 2, 'contract_number' => 'C-20', 'title' => 'T', 'status' => 'signed', 'signed_at' => now()],
        ]);

        $tenant2 = new Tenant(); $tenant2->id = 2; app(TenantManager::class)->setTenant($tenant2);
        $service = app(KycContractRequirementService::class);

        $this->assertNotNull($service->contractFor(new ResellerKycSubmission(['tenant_id' => 2, 'contract_id' => 20])));
        $this->assertNull($service->contractFor(new ResellerKycSubmission(['tenant_id' => 3, 'contract_id' => 20])));
    }
}
