<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractRule;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ContractForge\Services\ConditionEvaluator;
use Modules\ContractForge\Services\ContractEngine;
use Modules\ContractForge\Services\ContractModuleHelper;
use Modules\ContractForge\Services\ContractSubjectResolver;
use Modules\ContractForge\Services\UserContractIssuer;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ContractForgeUserEntityTest extends TestCase
{
    use DatabaseTransactions;

    protected function makeUser(string $name, int $ageInYears = 4, array $roles = []): User
    {
        $user = User::create([
            'name'     => $name,
            'email'    => 'cf-test-' . uniqid() . '@example.test',
            'mobile'   => '09' . random_int(100000000, 999999999),
            'password' => Hash::make('password'),
        ]);

        $user->forceFill(['created_at' => now()->subYears($ageInYears)])->save();

        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $user->refresh();
    }

    protected function makeAdmin(): User
    {
        $admin = $this->makeUser('ادمین تست');
        Permission::firstOrCreate(['name' => 'contractforge.manage', 'guard_name' => 'web']);
        $admin->givePermissionTo('contractforge.manage');
        // Platform admin checks in ContractModuleHelper::isPlatformAdmin()
        // require the super-admin role, not only the manage permission.
        Role::firstOrCreate(
            ['name' => 'super-admin', 'guard_name' => 'web'],
            ['display_name' => 'مدیر کل']
        );
        $admin->assignRole('super-admin');

        return $admin->refresh();
    }

    protected function makeTemplate(): ContractTemplate
    {
        return ContractTemplate::create([
            'name'        => 'قالب تست کاربر ' . uniqid(),
            'entity_type' => 'user',
            'blocks'      => [
                ['type' => 'header', 'title' => 'قرارداد کاربری {user_name}', 'align' => 'center'],
                ['type' => 'text', 'content' => 'سابقه عضویت: {user_account_age_years} سال', 'align' => 'justify'],
            ],
            'is_active' => true,
        ]);
    }

    protected function makeRule(ContractTemplate $template, array $overrides = []): ContractRule
    {
        return ContractRule::create(array_merge([
            'name'              => 'قانون تست کاربر ' . uniqid(),
            'template_id'       => $template->id,
            'entity_type'       => 'user',
            'trigger_event'     => 'scheduled',
            'trigger_statuses'  => [],
            'conditions'        => [
                'operator' => 'AND',
                'rules'    => [
                    ['field' => 'account_age_years', 'op' => 'gte', 'value' => 3],
                ],
            ],
            'priority'          => 0,
            'is_active'         => true,
            'auto_create'       => true,
            'prevent_duplicate' => true,
        ], $overrides));
    }

    public function test_user_entity_type_is_available_for_templates_and_rules(): void
    {
        $this->assertArrayHasKey('user', ContractModuleHelper::getAvailableEntityTypes());
        $this->assertArrayHasKey('user', ContractModuleHelper::getRuleEntityTypes());
        $this->assertSame(['created', 'scheduled'], ContractRule::eventsFor('user'));
    }

    public function test_scheduled_rule_issues_contract_for_user_and_it_targets_his_profile(): void
    {
        $user = $this->makeUser('کاربر قدیمی تست');
        $template = $this->makeTemplate();
        $this->makeRule($template);

        $result = app(UserContractIssuer::class)->issueForUser($user, 'scheduled');

        $this->assertSame(1, $result['created'], 'قرارداد باید یک بار صادر شود.');

        $contract = Contract::query()
            ->where('contractable_type', User::class)
            ->where('contractable_id', $user->id)
            ->first();

        $this->assertNotNull($contract);
        $this->assertSame($user->id, (int) $contract->user_id);
        $this->assertSame('active', $contract->status);
        $this->assertStringContainsString($user->name, $contract->rendered_body);
        $this->assertStringContainsString('4 سال', $contract->rendered_body);

        $visibleInProfile = Contract::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhere(function ($sub) use ($user) {
                        $sub->where('contractable_type', get_class($user))
                            ->where('contractable_id', $user->id);
                    });
            })
            ->whereIn('status', ['active', 'pending_signature', 'signed'])
            ->whereKey($contract->id)
            ->exists();

        $this->assertTrue($visibleInProfile);
    }

    public function test_rule_does_not_issue_twice_when_prevent_duplicate_is_on(): void
    {
        $user = $this->makeUser('کاربر تکراری تست');
        $template = $this->makeTemplate();
        $this->makeRule($template);

        $issuer = app(UserContractIssuer::class);

        $this->assertSame(1, $issuer->issueForUser($user, 'scheduled')['created']);
        $this->assertSame(0, $issuer->issueForUser($user, 'scheduled')['created']);

        $this->assertSame(
            1,
            Contract::query()->where('contractable_type', User::class)->where('contractable_id', $user->id)->count()
        );
    }

    public function test_role_condition_limits_rule_to_users_with_that_role(): void
    {
        $role = Role::firstOrCreate(['name' => 'cf-test-role', 'guard_name' => 'web'], ['display_name' => 'نقش تست']);

        $outsider = $this->makeUser('کاربر بدون نقش');
        $insider = $this->makeUser('کاربر با نقش', 4, [$role->name]);

        $template = $this->makeTemplate();
        $this->makeRule($template, [
            'conditions' => [
                'operator' => 'AND',
                'rules'    => [
                    ['field' => 'account_age_years', 'op' => 'gte', 'value' => 3],
                    ['field' => 'role_names', 'op' => 'in', 'value' => [$role->name]],
                ],
            ],
        ]);

        $issuer = app(UserContractIssuer::class);

        $this->assertSame(0, $issuer->issueForUser($outsider, 'scheduled')['created']);
        $this->assertSame(1, $issuer->issueForUser($insider, 'scheduled')['created']);
    }

    public function test_condition_evaluator_fails_closed_for_unknown_fields(): void
    {
        $user = $this->makeUser('کاربر امنیتی تست');

        $this->assertFalse(ConditionEvaluator::evaluate([
            'operator' => 'AND',
            'rules' => [['field' => 'password', 'op' => 'is_not_null', 'value' => null]],
        ], $user));

        $this->assertFalse(ConditionEvaluator::evaluate([
            'operator' => 'AND',
            'rules' => [['field' => 'delete', 'op' => 'is_null', 'value' => null]],
        ], $user));

        $this->assertTrue(ConditionEvaluator::evaluate([
            'operator' => 'AND',
            'rules' => [['field' => 'account_age_years', 'op' => 'gte', 'value' => 1]],
        ], $user));
    }

    public function test_role_condition_matches_array_values(): void
    {
        $role = Role::firstOrCreate(['name' => 'cf-role-match', 'guard_name' => 'web'], ['display_name' => 'نقش تطبیق']);
        $user = $this->makeUser('کاربر نقش‌دار', 4, [$role->name]);

        $this->assertTrue(ConditionEvaluator::evaluate([
            'operator' => 'AND',
            'rules' => [['field' => 'role_names', 'op' => 'in', 'value' => [$role->name]]],
        ], $user));

        $this->assertFalse(ConditionEvaluator::evaluate([
            'operator' => 'AND',
            'rules' => [['field' => 'role_names', 'op' => 'in', 'value' => ['some-other-role']]],
        ], $user));
    }

    public function test_legacy_contractable_class_does_not_throw(): void
    {
        $contract = new Contract([
            'contractable_type' => 'Modules\\Booking\\Entities\\TreatmentPlan',
            'contractable_id'   => 999999,
        ]);

        $this->assertNull(ContractSubjectResolver::forContractSafe($contract));
    }

    public function test_rule_store_rejects_template_entity_mismatch(): void
    {
        $admin = $this->makeAdmin();

        $planTemplate = ContractTemplate::create([
            'name'        => 'قالب طرح درمان تست ' . uniqid(),
            'entity_type' => 'treatment_plan',
            'blocks'      => [],
            'is_active'   => true,
        ]);

        $this->actingAs($admin)->post(route('user.contracts.rules.store'), [
            'name'          => 'قانون ناسازگار',
            'template_id'   => $planTemplate->id,
            'entity_type'   => 'user',
            'trigger_event' => 'scheduled',
            'priority'      => 0,
        ])->assertSessionHasErrors('template_id');
    }

    public function test_rule_store_accepts_valid_user_rule_without_target_scope(): void
    {
        $admin = $this->makeAdmin();
        $template = $this->makeTemplate();

        $this->actingAs($admin)->post(route('user.contracts.rules.store'), [
            'name'              => 'قانون کاربران با سابقه ۳ سال',
            'template_id'       => $template->id,
            'entity_type'       => 'user',
            'trigger_event'     => 'scheduled',
            'priority'          => 5,
            'prevent_duplicate' => '1',
            'conditions'        => [
                'operator' => 'AND',
                'rules'    => [
                    ['field' => 'account_age_years', 'op' => 'gte', 'value' => '3'],
                ],
            ],
        ])->assertRedirect(route('user.contracts.rules.index'));

        $rule = ContractRule::query()->where('name', 'قانون کاربران با سابقه ۳ سال')->first();

        $this->assertNotNull($rule);
        $this->assertSame('user', $rule->entity_type);
        $this->assertSame(3.0, (float) $rule->conditions['rules'][0]['value']);
    }

    public function test_status_flow_send_sign_and_cancel(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('کاربر جریان وضعیت');
        $template = $this->makeTemplate();

        $contract = ContractEngine::generate($template, $user, null, $user->id, 'draft');
        $this->assertSame('draft', $contract->status);

        $this->actingAs($admin)
            ->post(route('user.contracts.send_to_sign', $contract->id))
            ->assertRedirect();

        $this->assertSame('pending_signature', $contract->fresh()->status);

        // The legacy direct-sign endpoint was removed: signing must go through
        // the multi-step ContractSigningService (checkbox / hand / OTP).
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('user.contracts.sign'));

        $this->actingAs($admin)
            ->post(route('user.contracts.cancel', $contract->id))
            ->assertRedirect();

        $this->assertSame('cancelled', $contract->fresh()->status);
    }

    public function test_workflow_action_issues_contracts_for_eligible_users(): void
    {
        if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
            $this->markTestSkipped('Workflows module is not available.');
        }

        $workflow = \Modules\Workflows\Entities\Workflow::query()
            ->where('key', 'contractforge_user_contracts_daily')
            ->first();

        if (! $workflow) {
            $this->markTestSkipped('Default contract workflow is not seeded.');
        }

        $user = $this->makeUser('کاربر واجد شرایط گردش کار');
        $template = $this->makeTemplate();
        $rule = $this->makeRule($template);

        app(\Modules\Workflows\Services\WorkflowEngine::class)
            ->startWorkflow($workflow, 'WORKFLOW_SCHEDULE', 0);

        $contract = Contract::query()
            ->where('rule_id', $rule->id)
            ->where('contractable_type', User::class)
            ->where('contractable_id', $user->id)
            ->first();

        $this->assertNotNull($contract, 'گردش کار باید قرارداد را برای کاربر واجد شرایط صادر کند.');
        $this->assertSame('active', $contract->status);
    }

    public function test_contract_issued_event_runs_the_sms_workflow(): void
    {
        if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
            $this->markTestSkipped('Workflows module is not available.');
        }

        $workflow = \Modules\Workflows\Entities\Workflow::query()
            ->where('key', 'contractforge_contract_issued_sms')
            ->first();

        if (! $workflow) {
            $this->markTestSkipped('SMS workflow is not seeded.');
        }

        $user = $this->makeUser('کاربر پیامک صدور');
        $template = $this->makeTemplate();
        $contract = ContractEngine::generate($template, $user, null, $user->id, 'active');

        app(\Modules\ContractForge\Services\ContractWorkflowService::class)
            ->fireForContract(\Modules\ContractForge\Services\ContractWorkflowService::EVENT_CONTRACT_ISSUED, $contract);

        $this->assertTrue(
            \Modules\Workflows\Entities\WorkflowInstance::query()
                ->where('workflow_id', $workflow->id)
                ->where('related_type', 'CONTRACT')
                ->where('related_id', $contract->id)
                ->exists(),
            'رویداد صدور قرارداد باید گردش‌کار پیامک را اجرا کند.'
        );
    }

    public function test_active_contract_can_be_cancelled(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->makeUser('کاربر لغو قرارداد');
        $template = $this->makeTemplate();

        $contract = ContractEngine::generate($template, $user, null, $user->id, 'active');

        $this->actingAs($admin)
            ->post(route('user.contracts.cancel', $contract->id))
            ->assertRedirect();

        $this->assertSame('cancelled', $contract->fresh()->status);
    }

    /**
     * Build an EVENT workflow for contract_issued carrying advanced filter config.
     */
    protected function makeContractEventWorkflow(array $triggerConfig): \Modules\Workflows\Entities\Workflow
    {
        $workflow = \Modules\Workflows\Entities\Workflow::query()->create([
            'name'      => 'گردش کار فیلتر قرارداد ' . uniqid(),
            'key'       => 'cf_filter_' . uniqid(),
            'is_active' => true,
        ]);

        $workflow->triggers()->create([
            'type'   => \Modules\Workflows\Entities\WorkflowTrigger::TYPE_EVENT,
            'config' => array_merge(['event_key' => ['contract_issued']], $triggerConfig),
        ]);

        $stage = $workflow->stages()->create([
            'name'       => 'مرحله تست',
            'is_initial' => true,
            'is_final'   => true,
            'sort_order' => 0,
        ]);

        $stage->actions()->create([
            'action_type' => \Modules\Workflows\Entities\WorkflowAction::TYPE_SEND_NOTIFICATION,
            'config'      => ['title' => 'تست', 'message' => 'تست'],
            'sort_order'  => 0,
        ]);

        return $workflow;
    }

    protected function fireIssuedFor(Contract $contract): void
    {
        app(\Modules\ContractForge\Services\ContractWorkflowService::class)
            ->fireForContract(\Modules\ContractForge\Services\ContractWorkflowService::EVENT_CONTRACT_ISSUED, $contract);
    }

    public function test_contract_status_filter_blocks_non_matching_contract(): void
    {
        if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
            $this->markTestSkipped('Workflows module is not available.');
        }

        $workflow = $this->makeContractEventWorkflow([
            'contract_statuses' => ['signed'],
        ]);

        $user = $this->makeUser('کاربر فیلتر وضعیت');
        $template = $this->makeTemplate();
        $contract = ContractEngine::generate($template, $user, null, $user->id, 'active');

        $this->fireIssuedFor($contract);

        $this->assertFalse(
            \Modules\Workflows\Entities\WorkflowInstance::query()
                ->where('workflow_id', $workflow->id)
                ->exists(),
            'قرارداد فعال نباید گردش کاری که فقط برای قرارداد امضا شده است را اجرا کند.'
        );
    }

    public function test_contract_status_filter_allows_matching_contract(): void
    {
        if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
            $this->markTestSkipped('Workflows module is not available.');
        }

        $workflow = $this->makeContractEventWorkflow([
            'contract_statuses' => ['active'],
        ]);

        $user = $this->makeUser('کاربر فیلتر وضعیت مجاز');
        $template = $this->makeTemplate();
        $contract = ContractEngine::generate($template, $user, null, $user->id, 'active');

        $this->fireIssuedFor($contract);

        $this->assertTrue(
            \Modules\Workflows\Entities\WorkflowInstance::query()
                ->where('workflow_id', $workflow->id)
                ->exists(),
            'قرارداد فعال باید گردش کار با فیلتر وضعیت «فعال» را اجرا کند.'
        );
    }

    public function test_contract_entity_type_filter_and_not_in_operator(): void
    {
        if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
            $this->markTestSkipped('Workflows module is not available.');
        }

        // Contract is issued for a user, so NOT_IN [user] must skip it.
        $workflow = $this->makeContractEventWorkflow([
            'contract_entity_types'    => ['user'],
            'contract_entity_operator' => 'NOT_IN',
        ]);

        $user = $this->makeUser('کاربر فیلتر نوع موجودیت');
        $template = $this->makeTemplate();
        $contract = ContractEngine::generate($template, $user, null, $user->id, 'active');

        $this->fireIssuedFor($contract);

        $this->assertFalse(
            \Modules\Workflows\Entities\WorkflowInstance::query()
                ->where('workflow_id', $workflow->id)
                ->exists(),
            'عملگر «شامل نباشد» باید قرارداد کاربر را رد کند.'
        );
    }

    public function test_contract_template_filter_blocks_other_templates(): void
    {
        if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
            $this->markTestSkipped('Workflows module is not available.');
        }

        $workflow = $this->makeContractEventWorkflow([
            'contract_template_ids' => [999999],
        ]);

        $user = $this->makeUser('کاربر فیلتر الگو');
        $template = $this->makeTemplate();
        $contract = ContractEngine::generate($template, $user, null, $user->id, 'active');

        $this->fireIssuedFor($contract);

        $this->assertFalse(
            \Modules\Workflows\Entities\WorkflowInstance::query()
                ->where('workflow_id', $workflow->id)
                ->exists(),
            'قرارداد با الگوی دیگر نباید اجرا شود.'
        );
    }

    public function test_contract_filter_falls_back_to_stored_contract_when_payload_is_empty(): void
    {
        if (! class_exists(\Modules\Workflows\Entities\Workflow::class)) {
            $this->markTestSkipped('Workflows module is not available.');
        }

        $workflow = $this->makeContractEventWorkflow([
            'contract_statuses' => ['active'],
        ]);

        $user = $this->makeUser('کاربر فیلتر بدون پی‌لود');
        $template = $this->makeTemplate();
        $contract = ContractEngine::generate($template, $user, null, $user->id, 'active');

        // Fire without contract tokens: the engine must resolve the stored contract.
        app(\Modules\Workflows\Services\WorkflowEngine::class)
            ->start('contract_issued', 'CONTRACT', (int) $contract->id, []);

        $this->assertTrue(
            \Modules\Workflows\Entities\WorkflowInstance::query()
                ->where('workflow_id', $workflow->id)
                ->exists(),
            'در نبود توکن‌ها، فیلتر باید از قرارداد ذخیره‌شده استفاده کند.'
        );
    }

    public function test_contract_body_escapes_user_controlled_tokens(): void
    {
        $user = $this->makeUser('<script>alert(1)</script>');
        $template = $this->makeTemplate();

        $contract = ContractEngine::generate($template, $user, null, $user->id, 'active');

        $this->assertStringNotContainsString('<script>', $contract->rendered_body);
        $this->assertStringContainsString('&lt;script&gt;', $contract->rendered_body);
    }

    public function test_contract_numbers_are_unique_and_sequential(): void
    {
        $user = $this->makeUser('کاربر شماره قرارداد');
        $template = $this->makeTemplate();

        $first = ContractEngine::generate($template, $user, null, $user->id, 'active');
        $second = ContractEngine::generate($template, $user, null, $user->id, 'active');

        $this->assertNotSame($first->contract_number, $second->contract_number);
        $this->assertSame(2, Contract::query()->whereIn('id', [$first->id, $second->id])->count());
    }

    public function test_condition_set_without_evaluable_rule_fails_closed(): void
    {
        $user = $this->makeUser('کاربر شرط خراب');

        $this->assertFalse(
            ConditionEvaluator::evaluate(['operator' => 'AND', 'rules' => ['garbage']], $user),
            'شرط بدون قاعده معتبر نباید همه موجودیت‌ها را تطبیق دهد.'
        );

        // A single rule stored without the surrounding list must still evaluate.
        $this->assertTrue(
            ConditionEvaluator::evaluate(
                ['operator' => 'AND', 'rules' => ['field' => 'account_age_years', 'op' => 'gte', 'value' => 1]],
                $user
            )
        );
    }
}
