<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\CustomUserField;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\ResellerHub\App\Http\Controllers\ResellerKycReviewController;
use Modules\ResellerHub\App\Http\Requests\Kyc\StoreKycTierRequest;
use Modules\ResellerHub\App\Http\Requests\Kyc\UpdateKycTierRequest;
use Modules\ResellerHub\App\Models\ResellerKycTier;
use Modules\ResellerHub\App\Services\Kyc\KycContractRequirementService;
use Modules\ResellerHub\App\Services\Kyc\KycWorkflowService;
use Modules\ResellerHub\Tests\TestCase;
use Mockery;

/**
 * Regression tests for the KYC stage modal contract:
 *  - stage numbers are computed server-side (max + 1, never trusted from the request);
 *  - a contract can be the only requirement of an independent stage;
 *  - editing a stage never changes its level or legacy colour.
 */
class KycTierManagementTest extends TestCase
{
    private const RESELLER_ID = 1;
    private const USER_ID = 1;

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

        Schema::create('resellers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('company_name')->nullable();
            $table->string('brand_title')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('reseller_kyc_tiers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->unsignedTinyInteger('level');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('color', 20)->nullable()->default('indigo');
            $table->boolean('requires_manual_review')->default(true);
            $table->unsignedBigInteger('required_contract_template_id')->nullable();
            $table->json('unlocked_capabilities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['reseller_id', 'level']);
        });

        Schema::create('custom_user_fields', function (Blueprint $table): void {
            $table->id();
            $table->string('entity_type')->default('sub_account');
            $table->unsignedTinyInteger('kyc_tier')->nullable();
            $table->string('label')->nullable();
            $table->string('field_name')->nullable();
            $table->string('field_type')->nullable();
            $table->boolean('is_required')->default(false);
            $table->timestamps();
        });

        DB::table('resellers')->insert([
            'id' => self::RESELLER_ID,
            'user_id' => self::USER_ID,
            'company_name' => 'Test Reseller',
            'brand_title' => 'Test Reseller',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }
        };
        $user->id = self::USER_ID;
        $user->name = 'Reseller User';
        $user->email = 'reseller@example.test';

        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        Auth::logout();
        session()->flush();
        DB::disconnect('sqlite');
        Mockery::close();
        parent::tearDown();
    }

    public function test_store_assigns_the_next_stage_number_automatically(): void
    {
        $this->seedTier(1, 'Stage 1');
        $this->seedTier(2, 'Stage 2');

        $this->assertSame(3, ResellerKycTier::nextLevelForReseller(self::RESELLER_ID));

        $controller = $this->makeController();
        $controller->storeTier($this->storeRequest([
            'name' => 'Stage 3 — Contract',
            'description' => 'New stage',
            'requires_manual_review' => '1',
            'unlocked_capabilities' => ['payment.online_gateway'],
            'selected_field_ids' => [],
            'sync_stage_fields' => '1',
        ]));

        $created = ResellerKycTier::query()
            ->where('reseller_id', self::RESELLER_ID)
            ->where('level', 3)
            ->first();

        $this->assertNotNull($created, 'When stage 2 already exists, the new stage must get number 3.');
        $this->assertSame('Stage 3 — Contract', $created->name);
        $this->assertSame(['payment.online_gateway'], $created->unlocked_capabilities);
        $this->assertSame(3, ResellerKycTier::query()->where('reseller_id', self::RESELLER_ID)->count());
    }

    public function test_store_ignores_client_supplied_level_and_uses_max_plus_one(): void
    {
        $this->seedTier(1, 'Stage 1');
        $this->seedTier(2, 'Stage 2');
        $this->seedTier(5, 'Stage 5');

        $controller = $this->makeController();
        $controller->storeTier($this->storeRequest([
            'level' => 2, // tampered / stale client value must be ignored
            'name' => 'Stage 6',
            'selected_field_ids' => [],
        ]));

        $this->assertSame(
            6,
            (int) ResellerKycTier::query()
                ->where('reseller_id', self::RESELLER_ID)
                ->where('name', 'Stage 6')
                ->value('level')
        );
        $this->assertDatabaseMissing('reseller_kyc_tiers', [
            'reseller_id' => self::RESELLER_ID,
            'level' => 2,
            'name' => 'Stage 6',
        ]);
    }

    public function test_contract_can_be_the_only_requirement_of_an_independent_stage(): void
    {
        $this->seedTier(1, 'Stage 1');
        $this->seedTier(2, 'Stage 2');
        $field = CustomUserField::create([
            'entity_type' => CustomUserField::ENTITY_SUB_ACCOUNT,
            'kyc_tier' => 2,
            'label' => 'National card',
            'field_name' => 'national_card',
            'field_type' => 'image',
            'is_required' => true,
        ]);

        $controller = $this->makeController();
        $controller->storeTier($this->storeRequest([
            'name' => 'Contract signature only',
            'required_contract_template_id' => '42',
            'selected_field_ids' => [],
            'sync_stage_fields' => '1',
        ]));

        $created = ResellerKycTier::query()
            ->where('reseller_id', self::RESELLER_ID)
            ->where('level', 3)
            ->first();

        $this->assertNotNull($created);
        $this->assertSame(42, $created->required_contract_template_id);
        $this->assertSame(2, (int) $field->fresh()->kyc_tier, 'A contract-only stage must not touch fields of other stages.');
        $this->assertSame(
            0,
            CustomUserField::query()->where('kyc_tier', 3)->count(),
            'A contract-only stage can exist without any custom field.'
        );
    }

    public function test_update_preserves_stage_level_and_legacy_colour(): void
    {
        $tier = $this->seedTier(2, 'Old name', 'emerald');
        $field = CustomUserField::create([
            'entity_type' => CustomUserField::ENTITY_SUB_ACCOUNT,
            'kyc_tier' => 2,
            'label' => 'National card',
            'field_name' => 'national_card',
            'field_type' => 'image',
            'is_required' => true,
        ]);

        $controller = $this->makeController();
        $controller->updateTier($this->updateRequest([
            'level' => 9, // must be ignored
            'color' => 'rose', // must be ignored
            'name' => 'Updated name',
            'requires_manual_review' => '0',
            'required_contract_template_id' => '7',
            'is_active' => '1',
            'unlocked_capabilities' => [],
            'selected_field_ids' => [(int) $field->id],
            'sync_stage_fields' => '1',
        ]), $tier);

        $fresh = $tier->fresh();

        $this->assertSame(2, (int) $fresh->level);
        $this->assertSame('emerald', $fresh->color);
        $this->assertSame('Updated name', $fresh->name);
        $this->assertSame(7, $fresh->required_contract_template_id);
        $this->assertFalse($fresh->requires_manual_review);
        $this->assertTrue($fresh->is_active);
        $this->assertSame(2, (int) $field->fresh()->kyc_tier);
    }

    public function test_update_can_unassign_all_fields_from_a_stage(): void
    {
        $tier = $this->seedTier(2, 'Stage 2');
        $field = CustomUserField::create([
            'entity_type' => CustomUserField::ENTITY_SUB_ACCOUNT,
            'kyc_tier' => 2,
            'label' => 'National card',
            'field_name' => 'national_card',
            'field_type' => 'image',
            'is_required' => true,
        ]);

        $controller = $this->makeController();
        $controller->updateTier($this->updateRequest([
            'name' => 'Stage 2',
            'selected_field_ids' => [],
            'sync_stage_fields' => '1',
        ]), $tier);

        $this->assertNull($field->fresh()->kyc_tier);
    }

    public function test_store_rejects_creating_more_than_twenty_stages(): void
    {
        for ($level = 1; $level <= 20; $level++) {
            $this->seedTier($level, 'Stage ' . $level);
        }

        $controller = $this->makeController();

        try {
            $controller->storeTier($this->storeRequest([
                'name' => 'Stage 21',
                'selected_field_ids' => [],
            ]));
            $this->fail('Creating a stage beyond level 20 must be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('level', $e->errors());
        }

        $this->assertSame(20, ResellerKycTier::query()->where('reseller_id', self::RESELLER_ID)->count());
    }

    public function test_next_level_helper_handles_an_empty_reseller(): void
    {
        $this->assertSame(2, ResellerKycTier::nextLevelForReseller(999));
    }

    private function makeController(): ResellerKycReviewController
    {
        $contracts = Mockery::mock(KycContractRequirementService::class);
        $contracts->shouldReceive('resolveTemplateId')
            ->andReturnUsing(static function ($value): ?int {
                $id = (int) $value;
                return $id > 0 ? $id : null;
            });

        $workflow = Mockery::mock(KycWorkflowService::class);

        return new ResellerKycReviewController($workflow, $contracts);
    }

    private function seedTier(int $level, string $name, ?string $color = 'indigo'): ResellerKycTier
    {
        return ResellerKycTier::create([
            'reseller_id' => self::RESELLER_ID,
            'level' => $level,
            'name' => $name,
            'color' => $color,
            'requires_manual_review' => true,
            'unlocked_capabilities' => [],
            'is_active' => true,
        ]);
    }

    private function storeRequest(array $payload): StoreKycTierRequest
    {
        $request = StoreKycTierRequest::create('/user/reseller/kyc/tiers', 'POST', $payload);
        $request->setContainer(app());
        $request->setRedirector(app('redirect'));
        $request->validateResolved();

        return $request;
    }

    private function updateRequest(array $payload): UpdateKycTierRequest
    {
        $request = UpdateKycTierRequest::create('/user/reseller/kyc/tiers/2', 'PUT', $payload);
        $request->setContainer(app());
        $request->setRedirector(app('redirect'));
        $request->validateResolved();

        return $request;
    }
}
