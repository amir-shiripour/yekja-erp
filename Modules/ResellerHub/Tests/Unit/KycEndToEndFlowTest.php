<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\CustomUserField;
use App\Models\Tenant;
use App\Models\User;
use DomainException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Models\ResellerKycTier;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Modules\ResellerHub\App\Services\Kyc\KycWorkflowService;
use Modules\ResellerHub\Tests\TestCase;

/**
 * End-to-end (service + DB) coverage of the real KYC workflow:
 * fields validation -> submission -> contract issuance -> signing gate -> approval -> tier unlock.
 */
class KycEndToEndFlowTest extends TestCase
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
        KycGateService::flushCache();

        $this->createSchema();
    }

    protected function tearDown(): void
    {
        KycGateService::flushCache();
        DB::disconnect('sqlite');
        parent::tearDown();
    }

    public function test_stage_one_required_fields_are_enforced_and_manual_approval_unlocks_tier(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant);
        $reviewer = $this->makeReviewer();

        ResellerKycTier::create([
            'reseller_id' => 1,
            'level' => 1,
            'name' => 'Stage 1',
            'requires_manual_review' => true,
            'unlocked_capabilities' => ['payment.card_to_card'],
            'is_active' => true,
        ]);

        CustomUserField::withoutGlobalScopes()->create([
            'entity_type' => CustomUserField::ENTITY_SUB_ACCOUNT,
            'role_name' => 'sub_account',
            'field_name' => 'national_code',
            'label' => 'کد ملی',
            'field_type' => 'text',
            'kyc_tier' => 1,
            'sort_order' => 10,
            'is_required' => true,
        ]);

        $workflow = app(KycWorkflowService::class);

        try {
            $workflow->submit($tenant, $user, 1, []);
            $this->fail('A required KYC field must block submission.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('kycForm.national_code', $e->errors());
        }

        $submission = $workflow->submit($tenant, $user, 1, ['national_code' => '0012345678']);

        $this->assertSame(KycSubmissionStatus::Pending->value, $submission->status);
        $this->assertSame('0012345678', $submission->payload['national_code']);
        $this->assertSame(0, (int) $tenant->fresh()->kyc_level);

        $workflow->approve($submission, $reviewer);

        $this->assertSame(1, (int) $tenant->fresh()->kyc_level);
        $this->assertSame(KycSubmissionStatus::Approved->value, $submission->fresh()->status);
    }

    public function test_stage_with_contract_is_blocked_until_contract_is_signed(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant);
        $reviewer = $this->makeReviewer();
        $template = $this->makeContractTemplate('قرارداد احراز هویت');

        ResellerKycTier::create([
            'reseller_id' => 1,
            'level' => 2,
            'name' => 'Stage 2 — business',
            'requires_manual_review' => true,
            'required_contract_template_id' => $template->id,
            'unlocked_capabilities' => ['payment.online_gateway'],
            'is_active' => true,
        ]);

        CustomUserField::withoutGlobalScopes()->create([
            'entity_type' => CustomUserField::ENTITY_SUB_ACCOUNT,
            'role_name' => 'sub_account',
            'field_name' => 'bank_iban',
            'label' => 'شماره شبا',
            'field_type' => 'text',
            'kyc_tier' => 2,
            'sort_order' => 10,
            'is_required' => true,
        ]);

        $workflow = app(KycWorkflowService::class);
        $submission = $workflow->submit($tenant, $user, 2, ['bank_iban' => 'IR120170000000123456789001']);

        $this->assertSame(KycSubmissionStatus::Pending->value, $submission->status);
        $this->assertNotNull($submission->contract_id);

        $contract = Contract::withoutGlobalScopes()->findOrFail($submission->contract_id);
        $this->assertSame('active', $contract->status);
        $this->assertSame((int) $tenant->id, (int) $contract->tenant_id);
        $this->assertSame((int) $user->id, (int) $contract->user_id);
        $this->assertStringContainsString((string) $user->name, $contract->rendered_body);
        $this->assertStringContainsString((string) $contract->contract_number, $contract->rendered_body);
        $this->assertStringNotContainsString('{user_name}', $contract->rendered_body);

        try {
            $workflow->approve($submission, $reviewer);
            $this->fail('Approval must fail while the stage contract is unsigned.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('امضا', $e->getMessage());
        }

        $this->assertSame(0, (int) $tenant->fresh()->kyc_level);
        $this->assertSame(KycSubmissionStatus::Pending->value, $submission->fresh()->status);

        $contract->update(['status' => 'signed', 'signed_at' => now()]);
        $workflow->approve($submission->fresh(), $reviewer);

        $this->assertSame(2, (int) $tenant->fresh()->kyc_level);
        $this->assertSame(KycSubmissionStatus::Approved->value, $submission->fresh()->status);
    }

    public function test_contract_only_stage_works_as_an_independent_stage(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant);
        $reviewer = $this->makeReviewer();
        $template = $this->makeContractTemplate('قرارداد تکمیلی خدمات');

        ResellerKycTier::create([
            'reseller_id' => 1,
            'level' => 3,
            'name' => 'Stage 3 — contract only',
            'requires_manual_review' => true,
            'required_contract_template_id' => $template->id,
            'unlocked_capabilities' => ['tenant.custom_domain'],
            'is_active' => true,
        ]);

        $workflow = app(KycWorkflowService::class);
        $submission = $workflow->submit($tenant, $user, 3, []);

        $this->assertSame([], $submission->payload);
        $this->assertSame([], $submission->documents);
        $this->assertNotNull($submission->contract_id);

        $contract = Contract::withoutGlobalScopes()->findOrFail($submission->contract_id);
        $this->assertSame('active', $contract->status);

        try {
            $workflow->approve($submission, $reviewer);
            $this->fail('A contract-only stage must still wait for the signature.');
        } catch (DomainException $e) {
            $this->assertStringContainsString('امضا', $e->getMessage());
        }

        $contract->update(['status' => 'signed', 'signed_at' => now()]);
        $workflow->approve($submission->fresh(), $reviewer);

        $this->assertSame(3, (int) $tenant->fresh()->kyc_level);
        $this->assertSame(KycSubmissionStatus::Approved->value, $submission->fresh()->status);
    }

    public function test_rejecting_a_contract_stage_cancels_the_issued_contract(): void
    {
        $tenant = $this->makeTenant();
        $user = $this->makeUser($tenant);
        $reviewer = $this->makeReviewer();
        $template = $this->makeContractTemplate('قرارداد قابل لغو');

        ResellerKycTier::create([
            'reseller_id' => 1,
            'level' => 3,
            'name' => 'Stage 3 — contract reject',
            'requires_manual_review' => true,
            'required_contract_template_id' => $template->id,
            'unlocked_capabilities' => ['tenant.custom_domain'],
            'is_active' => true,
        ]);

        $workflow = app(KycWorkflowService::class);
        $submission = $workflow->submit($tenant, $user, 3, []);
        $contract = Contract::withoutGlobalScopes()->findOrFail($submission->contract_id);

        $this->assertSame('active', $contract->status);

        $workflow->reject($submission, $reviewer, 'مدارک ارسالی ناقص است.');

        $this->assertSame(KycSubmissionStatus::Rejected->value, $submission->fresh()->status);
        $contract->refresh();
        $this->assertSame('cancelled', $contract->status);
        $this->assertSame('kyc_rejected', $contract->meta['cancelled_reason'] ?? null);
        $this->assertSame((int) $submission->id, (int) ($contract->meta['cancelled_by_kyc_submission_id'] ?? 0));
    }

    private function makeTenant(): Tenant
    {
        $id = DB::table('tenants')->insertGetId([
            'reseller_id' => 1,
            'name' => 'Demo Tenant',
            'subdomain' => 'demo',
            'status' => 'active',
            'kyc_level' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Tenant::findOrFail($id);
    }

    private function makeUser(Tenant $tenant): User
    {
        $user = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }
        };
        $user->id = 3;
        $user->tenant_id = $tenant->id;
        $user->name = 'مدیر سازمان نمونه';
        $user->email = 'tenant-admin@example.test';
        $user->mobile = '09120000002';
        $user->created_at = now();

        return $user;
    }

    private function makeReviewer(): User
    {
        $user = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return true;
            }
        };
        $user->id = 2;
        $user->name = 'Reviewer';

        return $user;
    }

    private function makeContractTemplate(string $name): ContractTemplate
    {
        return ContractTemplate::withoutGlobalScopes()->create([
            'name' => $name,
            'purpose' => 'kyc',
            'entity_type' => 'user',
            'tenant_id' => null,
            'reseller_id' => null,
            'is_active' => true,
            'created_by' => 1,
            'blocks' => [
                ['type' => 'header', 'title' => $name, 'subtitle' => 'شماره: {contract_number}', 'align' => 'center'],
                ['type' => 'text', 'content' => "کاربر: {user_name}\nتاریخ: {today_jalali}", 'align' => 'right'],
                ['type' => 'footer', 'content' => 'امضای کاربر: ........................................', 'align' => 'center'],
            ],
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->string('name')->nullable();
            $table->string('subdomain')->nullable();
            $table->string('custom_domain')->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedTinyInteger('kyc_level')->default(0);
            $table->timestamp('kyc_verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('mobile', 50)->nullable();
            $table->string('password')->nullable();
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

        Schema::create('reseller_kyc_tiers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->unsignedTinyInteger('level');
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('color', 20)->default('indigo');
            $table->boolean('requires_manual_review')->default(true);
            $table->unsignedBigInteger('required_contract_template_id')->nullable();
            $table->json('unlocked_capabilities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('custom_user_fields', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('entity_type')->default('sub_account');
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->unsignedTinyInteger('kyc_tier')->nullable();
            $table->string('role_name')->default('sub_account');
            $table->string('field_name');
            $table->string('label')->nullable();
            $table->string('field_type')->default('text');
            $table->string('category_group')->nullable();
            $table->string('target_scope')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_required')->default(false);
            $table->json('rules')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('reseller_kyc_submissions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('tier');
            $table->unsignedBigInteger('contract_id')->nullable();
            $table->string('status', 20)->default('pending');
            $table->json('payload')->nullable();
            $table->json('documents')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('contract_templates', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->string('name');
            $table->string('entity_type')->default('user');
            $table->string('purpose', 30)->default('general');
            $table->json('blocks')->nullable();
            $table->longText('body')->nullable();
            $table->text('css_style')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('contracts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('contract_number')->unique();
            $table->unsignedBigInteger('template_id')->nullable();
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->string('contractable_type');
            $table->unsignedBigInteger('contractable_id');
            $table->unsignedBigInteger('client_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('title');
            $table->json('blocks_data')->nullable();
            $table->longText('rendered_body');
            $table->string('status')->default('draft');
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

        Schema::create('user_custom_values', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('field_name');
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('tenant_onboarding_states', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->string('journey_slug')->nullable();
            $table->string('step_slug');
            $table->string('status', 20)->default('pending');
            $table->timestamp('completed_at')->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });
    }
}
