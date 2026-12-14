<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Services\ConditionFieldRegistry;
use Modules\ContractForge\Services\ContractEngine;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ContractForge\Services\ContractSubjectResolver;
use Modules\ContractForge\Services\Subjects\SubAccountContractSubject;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

/**
 * ContractForge integration for the reseller `sub_account` entity.
 *
 * The whole point of these tests is the security boundary: a reseller may only
 * ever reach its own sub-accounts, and the entity type must never leak into the
 * UI/validation of a plain tenant user.
 */
class SubAccountContractEntityTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootIsolatedDatabase();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->timestamp('email_verified_at')->nullable();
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
            $table->softDeletes();
        });

        // ContractModuleHelper::isModuleActive() consults the modules registry.
        Schema::create('modules', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('active')->default(false);
            $table->boolean('installed')->default(false);
            $table->timestamps();
        });
        DB::table('modules')->insert([
            ['name' => 'ResellerHub', 'active' => 1, 'installed' => 1],
            ['name' => 'ContractForge', 'active' => 1, 'installed' => 1],
        ]);

        Schema::create('reseller_sub_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id');
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->string('password')->nullable();
            $table->string('company_name')->nullable();
            $table->string('status')->default('active');
            $table->json('settings')->nullable();
            $table->json('limits')->nullable();
            $table->integer('max_invoices')->nullable();
            $table->integer('max_tenants')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('contract_templates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->string('name');
            $table->string('purpose')->default('general');
            $table->string('entity_type')->default('user');
            $table->text('body')->nullable();
            $table->json('blocks')->nullable();
            $table->text('css_style')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('contract_number')->unique();
            $table->unsignedBigInteger('template_id')->nullable();
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->string('contractable_type')->nullable();
            $table->unsignedBigInteger('contractable_id')->nullable();
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('title')->nullable();
            $table->json('blocks_data')->nullable();
            $table->text('rendered_body')->nullable();
            $table->string('status')->default('active');
            $table->timestamp('signed_at')->nullable();
            $table->json('meta')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('contract_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        $this->createPermissionTables();

        \Spatie\Permission\Models\Role::query()->firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);

        DB::table('resellers')->insert([
            ['id' => 1, 'user_id' => 100, 'company_name' => 'نمایندگی یک'],
            ['id' => 2, 'user_id' => 200, 'company_name' => 'نمایندگی دو'],
        ]);
        DB::table('tenants')->insert([
            ['id' => 10, 'reseller_id' => 1, 'name' => 'تننت ده'],
            ['id' => 20, 'reseller_id' => 2, 'name' => 'تننت بیست'],
        ]);
        DB::table('users')->insert([
            ['id' => 100, 'tenant_id' => null, 'name' => 'R1 owner'],
            ['id' => 101, 'tenant_id' => 10, 'name' => 'T10 user'],
            ['id' => 200, 'tenant_id' => null, 'name' => 'R2 owner'],
            ['id' => 201, 'tenant_id' => 20, 'name' => 'T20 user'],
        ]);
        DB::table('reseller_sub_accounts')->insert([
            [
                'id' => 1, 'reseller_id' => 1, 'tenant_id' => 10, 'user_id' => 101,
                'name' => 'زیرمجموعه الف', 'email' => 'a@example.test', 'mobile' => '09120000001',
                'company_name' => 'شرکت الف', 'status' => 'active', 'password' => 'x',
            ],
            [
                'id' => 2, 'reseller_id' => 2, 'tenant_id' => 20, 'user_id' => 201,
                'name' => 'زیرمجموعه ب', 'email' => 'b@example.test', 'mobile' => '09120000002',
                'company_name' => 'شرکت ب', 'status' => 'suspended', 'password' => 'x',
            ],
        ]);
        DB::table('contract_templates')->insert([
            [
                'id' => 1, 'tenant_id' => null, 'reseller_id' => 1, 'name' => 'قالب زیرمجموعه R1',
                'purpose' => 'general', 'entity_type' => 'sub_account', 'is_active' => 1,
            ],
            [
                'id' => 2, 'tenant_id' => null, 'reseller_id' => 2, 'name' => 'قالب زیرمجموعه R2',
                'purpose' => 'general', 'entity_type' => 'sub_account', 'is_active' => 1,
            ],
        ]);
    }

    protected function tearDown(): void
    {
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    private function user(int $id): User
    {
        return User::withoutGlobalScopes()->findOrFail($id);
    }

    public function test_sub_account_entity_type_is_offered_only_to_resellers_and_platform_admins(): void
    {
        $reseller1 = $this->user(100);
        $tenantUser = $this->user(101);

        $this->assertArrayHasKey('sub_account', ContractModuleHelper::getAvailableEntityTypes($reseller1));
        $this->assertArrayNotHasKey('sub_account', ContractModuleHelper::getAvailableEntityTypes($tenantUser));
    }

    public function test_reseller_can_only_resolve_its_own_sub_accounts(): void
    {
        $reseller1 = $this->user(100);
        $reseller2 = $this->user(200);
        $tenantUser = $this->user(101);

        $own = ContractModuleHelper::resolveEntityForUser('sub_account', 1, $reseller1);
        $this->assertInstanceOf(ResellerSubAccount::class, $own);
        $this->assertSame(1, (int) $own->id);

        // Another reseller's sub-account must never resolve.
        $this->assertNull(ContractModuleHelper::resolveEntityForUser('sub_account', 2, $reseller1));
        $this->assertNull(ContractModuleHelper::resolveEntityForUser('sub_account', 1, $reseller2));

        // A plain tenant user has no reseller scope at all.
        $this->assertNull(ContractModuleHelper::resolveEntityForUser('sub_account', 1, $tenantUser));
    }

    public function test_platform_admin_can_resolve_any_sub_account(): void
    {
        $admin = $this->user(100);
        $admin->assignRole('super-admin');

        $this->assertNotNull(ContractModuleHelper::resolveEntityForUser('sub_account', 2, $admin));
    }

    public function test_subject_exposes_whitelisted_tokens_only(): void
    {
        $subAccount = ResellerSubAccount::withoutGlobalScopes()->findOrFail(1);
        $subject = ContractSubjectResolver::resolve($subAccount);

        $this->assertInstanceOf(SubAccountContractSubject::class, $subject);
        $this->assertSame('sub_account', $subject->getContractEntityType());

        $tokens = $subject->getContractTokens();

        foreach ([
            'sub_account_id', 'sub_account_name', 'sub_account_email', 'sub_account_mobile',
            'sub_account_company', 'sub_account_status', 'sub_account_status_label',
            'reseller_name', 'tenant_name', 'today_jalali',
        ] as $key) {
            $this->assertArrayHasKey($key, $tokens);
        }

        $this->assertSame('زیرمجموعه الف', $tokens['sub_account_name']);
        $this->assertSame('نمایندگی یک', $tokens['reseller_name']);
        $this->assertSame('تننت ده', $tokens['tenant_name']);
        $this->assertSame('فعال', $tokens['sub_account_status_label']);

        // Sensitive columns must never be tokenizable.
        foreach (['password', 'settings', 'limits', 'remember_token'] as $forbidden) {
            $this->assertArrayNotHasKey($forbidden, $tokens);
        }

        $attributes = $subject->getConditionAttributes();
        $this->assertSame(['sub_account_name', 'sub_account_email', 'sub_account_mobile', 'sub_account_company', 'sub_account_status', 'created_at'], array_keys($attributes));
        $this->assertArrayNotHasKey('password', $attributes);
    }

    public function test_condition_fields_are_registered_for_sub_account(): void
    {
        $fields = ConditionFieldRegistry::fieldsFor('sub_account');

        $this->assertArrayHasKey('sub_account_status', $fields);
        $this->assertTrue(ConditionFieldRegistry::isAllowed('sub_account', 'sub_account_name'));
        $this->assertFalse(ConditionFieldRegistry::isAllowed('sub_account', 'password'));
        $this->assertFalse(ConditionFieldRegistry::isAllowed('sub_account', 'limits'));
    }

    public function test_generated_sub_account_contract_is_owned_by_the_reseller_and_scoped_to_it(): void
    {
        $reseller1 = $this->user(100);
        $reseller2 = $this->user(200);
        $subAccount = ResellerSubAccount::withoutGlobalScopes()->findOrFail(1);

        $template = ContractTemplate::withoutGlobalScopes()->findOrFail(1);
        $template->body = 'قرارداد {sub_account_name} برای {reseller_name}';
        $template->save();

        $this->actingAs($reseller1);

        $contract = ContractEngine::generate($template, $subAccount, null, $reseller1->id, 'active');

        $this->assertSame(ResellerSubAccount::class, $contract->contractable_type);
        $this->assertSame(1, (int) $contract->contractable_id);
        $this->assertSame((int) $reseller1->id, (int) $contract->user_id);
        $this->assertStringContainsString('زیرمجموعه الف', (string) $contract->rendered_body);

        // The owning reseller sees it; another reseller must not.
        $ownIds = ContractModuleHelper::contractQueryForUser($reseller1)->pluck('id')->all();
        $this->assertContains((int) $contract->id, array_map('intval', $ownIds));

        $otherIds = ContractModuleHelper::contractQueryForUser($reseller2)->pluck('id')->all();
        $this->assertNotContains((int) $contract->id, array_map('intval', $otherIds));
    }
}
