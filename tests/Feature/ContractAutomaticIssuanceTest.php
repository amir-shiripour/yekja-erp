<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Modules\ContractForge\App\Models\Contract;
use Modules\ContractForge\App\Models\ContractRule;
use Modules\ContractForge\App\Models\ContractTemplate;
use Modules\ResellerHub\App\Models\Reseller;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * End-to-end checks for automatic contract issuance driven by rules:
 *  - user entity: the `created` Eloquent event,
 *  - sub_account entity: the `created` and `status_changed` observer events,
 *  - rule guards: auto_create, template purpose/entity and prevent_duplicate.
 *
 * Run against a migrated MySQL test DB: DB_DATABASE=crm_testing_cf.
 */
class ContractAutomaticIssuanceTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $name): User
    {
        return User::create([
            'name' => $name,
            'email' => 'cf-auto-' . uniqid() . '@example.test',
            'mobile' => '09' . random_int(100000000, 999999999),
            'password' => Hash::make('password'),
        ]);
    }

    private function makeResellerContext(): array
    {
        $owner = $this->makeUser('مالک نمایندگی تست');

        $resellerId = DB::table('resellers')->insertGetId([
            'user_id' => $owner->id,
            'company_name' => 'نمایندگی تست ' . uniqid(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $tenantId = DB::table('tenants')->insertGetId([
            'reseller_id' => $resellerId,
            'name' => 'مستاجر تست ' . uniqid(),
            'subdomain' => 'cf-test-' . uniqid(),
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [
            'owner' => $owner,
            'reseller' => Reseller::query()->findOrFail($resellerId),
            'tenant_id' => $tenantId,
        ];
    }

    private function makeTemplate(string $entityType, array $overrides = []): ContractTemplate
    {
        return ContractTemplate::create(array_merge([
            'name' => 'قالب خودکار ' . $entityType . ' ' . uniqid(),
            'entity_type' => $entityType,
            'purpose' => 'general',
            'is_active' => true,
            'blocks' => [
                ['type' => 'header', 'title' => 'قرارداد {user_name}', 'align' => 'center'],
                ['type' => 'text', 'content' => 'نام: {user_name} / زیرمجموعه: {sub_account_name}', 'align' => 'justify'],
            ],
        ], $overrides));
    }

    private function makeRole(string $name, string $displayName): Role
    {
        return Role::firstOrCreate(
            ['name' => $name, 'guard_name' => 'web'],
            ['display_name' => $displayName]
        );
    }

    private function givePermissions(User $user, array $permissions): void
    {
        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $user->givePermissionTo($permissions);
    }

    private function makeRule(array $overrides): ContractRule
    {
        return ContractRule::create(array_merge([
            'name' => 'قانون خودکار تست ' . uniqid(),
            'entity_type' => 'user',
            'trigger_event' => 'created',
            'trigger_statuses' => [],
            'conditions' => null,
            'priority' => 0,
            'is_active' => true,
            'auto_create' => true,
            'prevent_duplicate' => true,
        ], $overrides));
    }

    public function test_user_created_event_issues_contract_automatically(): void
    {
        $template = $this->makeTemplate('user');
        $rule = $this->makeRule([
            'template_id' => $template->id,
            'entity_type' => 'user',
            'trigger_event' => 'created',
        ]);

        $user = $this->makeUser('کاربر رویداد ایجاد');

        $contract = Contract::withoutGlobalScopes()->where('rule_id', $rule->id)->first();

        $this->assertNotNull($contract, 'رویداد ایجاد کاربر باید قرارداد را خودکار صادر کند.');
        $this->assertSame(User::class, $contract->contractable_type);
        $this->assertSame((int) $user->id, (int) $contract->contractable_id);
        $this->assertSame((int) $template->id, (int) $contract->template_id);
        $this->assertSame((int) $user->id, (int) $contract->user_id);
        $this->assertSame('active', $contract->status);
        $this->assertStringContainsString('کاربر رویداد ایجاد', (string) $contract->rendered_body);
    }

    public function test_user_created_rule_ignores_disabled_auto_create_and_kyc_template(): void
    {
        $template = $this->makeTemplate('user');
        $rule = $this->makeRule([
            'template_id' => $template->id,
            'entity_type' => 'user',
            'trigger_event' => 'created',
            'auto_create' => false,
        ]);

        $this->makeUser('کاربر غیرفعال');

        $this->assertSame(0, Contract::withoutGlobalScopes()->where('rule_id', $rule->id)->count());

        $kycTemplate = $this->makeTemplate('user', ['purpose' => 'kyc']);
        $rule->update(['auto_create' => true, 'template_id' => $kycTemplate->id]);

        $this->makeUser('کاربر قالب KYC');

        $this->assertSame(
            0,
            Contract::withoutGlobalScopes()->where('rule_id', $rule->id)->count(),
            'قالب KYC نباید توسط قانون خودکار صادر شود.'
        );
    }

    public function test_sub_account_created_event_issues_contract_for_owning_reseller(): void
    {
        $ctx = $this->makeResellerContext();
        $template = $this->makeTemplate('sub_account');
        $rule = $this->makeRule([
            'template_id' => $template->id,
            'entity_type' => 'sub_account',
            'trigger_event' => 'created',
        ]);

        $subAccount = ResellerSubAccount::create([
            'reseller_id' => $ctx['reseller']->id,
            'tenant_id' => $ctx['tenant_id'],
            'name' => 'زیرمجموعه رویداد ایجاد',
            'email' => 'sub-' . uniqid() . '@example.test',
            'mobile' => '09120000000',
            'status' => 'active',
        ]);

        $contract = Contract::withoutGlobalScopes()->where('rule_id', $rule->id)->first();

        $this->assertNotNull($contract, 'رویداد ایجاد زیرمجموعه باید قرارداد را خودکار صادر کند.');
        $this->assertSame(ResellerSubAccount::class, $contract->contractable_type);
        $this->assertSame((int) $subAccount->id, (int) $contract->contractable_id);
        $this->assertSame((int) $ctx['owner']->id, (int) $contract->user_id);
        $this->assertSame((int) $ctx['tenant_id'], (int) $contract->tenant_id);
        $this->assertSame('active', $contract->status);
        $this->assertStringContainsString('زیرمجموعه رویداد ایجاد', (string) $contract->rendered_body);
    }

    public function test_sub_account_status_changed_rule_issues_once_and_respects_status_filter(): void
    {
        $ctx = $this->makeResellerContext();
        $template = $this->makeTemplate('sub_account');
        $rule = $this->makeRule([
            'template_id' => $template->id,
            'entity_type' => 'sub_account',
            'trigger_event' => 'status_changed',
            'trigger_statuses' => ['active'],
            'prevent_duplicate' => true,
        ]);

        $subAccount = ResellerSubAccount::create([
            'reseller_id' => $ctx['reseller']->id,
            'tenant_id' => $ctx['tenant_id'],
            'name' => 'زیرمجموعه تغییر وضعیت',
            'email' => 'sub-status-' . uniqid() . '@example.test',
            'status' => 'suspended',
        ]);

        $contractsFor = fn (ResellerSubAccount $sa) => Contract::withoutGlobalScopes()
            ->where('rule_id', $rule->id)
            ->where('contractable_type', ResellerSubAccount::class)
            ->where('contractable_id', $sa->id);

        $this->assertSame(0, $contractsFor($subAccount)->count(), 'ایجاد زیرمجموعه نباید قانون تغییر وضعیت را اجرا کند.');

        $subAccount->update(['status' => 'active']);

        $this->assertSame(1, $contractsFor($subAccount)->count(), 'تغییر وضعیت به «فعال» باید قرارداد صادر کند.');
        $contract = $contractsFor($subAccount)->first();
        $this->assertSame((int) $ctx['owner']->id, (int) $contract->user_id);
        $this->assertSame('active', $contract->status);

        // Going back and forth must not create a duplicate for the same rule.
        $subAccount->update(['status' => 'suspended']);
        $subAccount->update(['status' => 'active']);
        $this->assertSame(1, $contractsFor($subAccount)->count());

        // A status that is not in the rule filter must not issue a contract.
        $rule->update(['trigger_statuses' => ['suspended']]);
        $other = ResellerSubAccount::create([
            'reseller_id' => $ctx['reseller']->id,
            'tenant_id' => $ctx['tenant_id'],
            'name' => 'زیرمجموعه فیلتر وضعیت',
            'email' => 'sub-filter-' . uniqid() . '@example.test',
            'status' => 'suspended',
        ]);
        $other->update(['status' => 'active']);

        $this->assertSame(0, $contractsFor($other)->count(), 'وضعیت خارج از فیلتر قانون نباید قرارداد بسازد.');
    }

    public function test_platform_admin_creates_user_via_http_and_contract_is_issued(): void
    {
        app(TenantManager::class)->setTenant(null);

        $this->makeRole('admin', 'مدیر');
        $superAdmin = $this->makeUser('سوپر ادمین تست');
        $superAdmin->assignRole($this->makeRole('super-admin', 'مدیر کل'));
        $this->givePermissions($superAdmin, ['users.view', 'users.create']);

        $template = $this->makeTemplate('user');
        $rule = $this->makeRule([
            'template_id' => $template->id,
            'entity_type' => 'user',
            'trigger_event' => 'created',
        ]);

        $email = 'http-admin-' . uniqid() . '@example.test';
        $response = $this->actingAs($superAdmin)->post(route('admin.users.store'), [
            'name' => 'کاربر ساخته ادمین',
            'email' => $email,
            'mobile' => '09' . random_int(100000000, 999999999),
            'password' => 'Secret123456!',
            'password_confirmation' => 'Secret123456!',
            'roles' => ['admin'],
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $user = User::where('email', $email)->firstOrFail();
        $contract = Contract::withoutGlobalScopes()
            ->where('rule_id', $rule->id)
            ->where('contractable_type', User::class)
            ->where('contractable_id', $user->id)
            ->first();

        $this->assertNotNull($contract, 'ساخت کاربر توسط ادمین باید از مسیر HTTP قرارداد صادر کند.');
        $this->assertSame((int) $user->id, (int) $contract->user_id);
        $this->assertNull($contract->tenant_id);
        $this->assertSame('active', $contract->status);
        $this->assertStringContainsString('کاربر ساخته ادمین', (string) $contract->rendered_body);
    }

    public function test_tenant_admin_creates_user_via_http_in_tenant_context_and_contract_is_scoped_to_tenant(): void
    {
        $ctx = $this->makeResellerContext();
        $tenant = Tenant::query()->findOrFail($ctx['tenant_id']);

        $tenantAdmin = $this->makeUser('ادمین سازمان تست');
        $tenantAdmin->forceFill(['tenant_id' => $tenant->id])->save();
        $tenantAdmin->assignRole($this->makeRole('admin', 'مدیر'));
        $this->givePermissions($tenantAdmin, ['users.view', 'users.create']);

        $template = $this->makeTemplate('user');
        $rule = $this->makeRule([
            'template_id' => $template->id,
            'entity_type' => 'user',
            'trigger_event' => 'created',
        ]);

        app(TenantManager::class)->setTenant($tenant);

        $email = 'http-tenant-' . uniqid() . '@example.test';
        $response = $this->actingAs($tenantAdmin)->post(route('user.users.store'), [
            'name' => 'کاربر ساخته ادمین سازمان',
            'email' => $email,
            'mobile' => '09' . random_int(100000000, 999999999),
            'password' => 'Secret123456!',
            'password_confirmation' => 'Secret123456!',
            'roles' => ['admin'],
        ]);

        $response->assertRedirect(route('user.users.index'));

        $user = User::where('email', $email)->firstOrFail();
        $this->assertSame((int) $tenant->id, (int) $user->tenant_id);

        $contract = Contract::withoutGlobalScopes()
            ->where('rule_id', $rule->id)
            ->where('contractable_type', User::class)
            ->where('contractable_id', $user->id)
            ->first();

        $this->assertNotNull($contract, 'ساخت کاربر در context مستاجر باید قرارداد صادر کند.');
        $this->assertSame((int) $tenant->id, (int) $contract->tenant_id);
        $this->assertSame((int) $user->id, (int) $contract->user_id);

        // The contract must be visible inside its own tenant context.
        $this->assertSame(1, Contract::query()->whereKey($contract->id)->count());
        app(TenantManager::class)->setTenant(null);
    }

    public function test_reseller_creates_sub_account_via_http_and_contract_is_issued(): void
    {
        $ctx = $this->makeResellerContext();
        $this->givePermissions($ctx['owner'], [
            'resellerhub.view',
            'resellerhub.sub-accounts.create',
            'resellerhub.sub-accounts.view',
            'resellerhub.sub-accounts.edit',
            'resellerhub.sub-accounts.toggle-status',
        ]);

        $template = $this->makeTemplate('sub_account');
        $rule = $this->makeRule([
            'template_id' => $template->id,
            'entity_type' => 'sub_account',
            'trigger_event' => 'created',
        ]);

        app(TenantManager::class)->setTenant(null);
        $mobile = '09' . random_int(100000000, 999999999);

        $response = $this->actingAs($ctx['owner'])->post(route('reseller.sub-accounts.store'), [
            'name' => 'زیرمجموعه ساخته نماینده',
            'mobile' => $mobile,
            'company_name' => 'شرکت تست',
        ]);

        $response->assertRedirect(route('reseller.sub-accounts.index'));

        $subAccount = ResellerSubAccount::query()->where('mobile', $mobile)->firstOrFail();
        $contract = Contract::withoutGlobalScopes()
            ->where('rule_id', $rule->id)
            ->where('contractable_type', ResellerSubAccount::class)
            ->where('contractable_id', $subAccount->id)
            ->first();

        $this->assertNotNull($contract, 'ساخت زیرمجموعه از مسیر HTTP باید قرارداد صادر کند.');
        $this->assertSame((int) $ctx['owner']->id, (int) $contract->user_id);
        $this->assertSame((int) $subAccount->id, (int) $contract->contractable_id);
        $this->assertSame('active', $contract->status);
        $this->assertStringContainsString('زیرمجموعه ساخته نماینده', (string) $contract->rendered_body);
    }

    public function test_reseller_toggles_sub_account_status_via_http_and_contract_is_issued_once(): void
    {
        $ctx = $this->makeResellerContext();
        $this->givePermissions($ctx['owner'], [
            'resellerhub.view',
            'resellerhub.sub-accounts.view',
            'resellerhub.sub-accounts.edit',
            'resellerhub.sub-accounts.toggle-status',
        ]);

        $template = $this->makeTemplate('sub_account');
        $rule = $this->makeRule([
            'template_id' => $template->id,
            'entity_type' => 'sub_account',
            'trigger_event' => 'status_changed',
            'trigger_statuses' => ['active'],
            'prevent_duplicate' => true,
        ]);

        // Insert directly to avoid the `created` observer; the sub-account has a
        // tenant_id, while a reseller request has no tenant context.
        $subAccountId = DB::table('reseller_sub_accounts')->insertGetId([
            'reseller_id' => $ctx['reseller']->id,
            'tenant_id' => $ctx['tenant_id'],
            'name' => 'زیرمجموعه تغییر وضعیت HTTP',
            'email' => 'http-status-' . uniqid() . '@example.test',
            'mobile' => '09' . random_int(100000000, 999999999),
            'status' => 'suspended',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(TenantManager::class)->setTenant(null);
        $contractsFor = fn () => Contract::withoutGlobalScopes()
            ->where('rule_id', $rule->id)
            ->where('contractable_type', ResellerSubAccount::class)
            ->where('contractable_id', $subAccountId);

        $this->actingAs($ctx['owner'])
            ->from(route('reseller.sub-accounts.index'))
            ->post(route('reseller.sub-accounts.toggle-status', $subAccountId))
            ->assertRedirect(route('reseller.sub-accounts.index'));

        $this->assertSame('active', ResellerSubAccount::findOrFail($subAccountId)->status);
        $this->assertSame(1, $contractsFor()->count(), 'فعال‌سازی زیرمجموعه از کنترلر باید قرارداد صادر کند.');
        $contract = $contractsFor()->first();
        $this->assertSame((int) $ctx['owner']->id, (int) $contract->user_id);
        $this->assertSame((int) $ctx['tenant_id'], (int) $contract->tenant_id);

        // Toggle to suspended, then back to active: no duplicate may be created,
        // even though the reseller request has no tenant context.
        $this->actingAs($ctx['owner'])
            ->from(route('reseller.sub-accounts.index'))
            ->post(route('reseller.sub-accounts.toggle-status', $subAccountId))
            ->assertRedirect(route('reseller.sub-accounts.index'));
        $this->actingAs($ctx['owner'])
            ->from(route('reseller.sub-accounts.index'))
            ->post(route('reseller.sub-accounts.toggle-status', $subAccountId))
            ->assertRedirect(route('reseller.sub-accounts.index'));

        $this->assertSame('active', ResellerSubAccount::findOrFail($subAccountId)->status);
        $this->assertSame(1, $contractsFor()->count(), 'تغییر وضعیت دوباره نباید قرارداد تکراری بسازد.');
    }

    public function test_rule_store_rejects_kyc_template(): void
    {
        Permission::firstOrCreate(['name' => 'contractforge.manage', 'guard_name' => 'web']);
        $admin = $this->makeUser('ادمین تست قانون');
        $admin->givePermissionTo('contractforge.manage');

        $kycTemplate = $this->makeTemplate('user', ['purpose' => 'kyc']);

        $this->actingAs($admin)->post(route('user.contracts.rules.store'), [
            'name' => 'قانون با قالب KYC',
            'template_id' => $kycTemplate->id,
            'entity_type' => 'user',
            'trigger_event' => 'created',
            'priority' => 0,
        ])->assertSessionHasErrors('template_id');
    }
}
