<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantModuleActivator;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Modules\ContractForge\Database\Seeders\ContractForgeWorkflowSeeder;
use Modules\Workflows\Entities\Workflow;
use Modules\Workflows\Entities\WorkflowInstance;
use Modules\Workflows\Exceptions\WorkflowDefinitionException;
use Modules\Workflows\Livewire\ModuleWorkflowsPanel;
use Modules\Workflows\Services\WorkflowDefinitionManager;
use Modules\Workflows\Support\WorkflowModuleRegistry;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class WorkflowModulePanelTest extends TestCase
{
    use DatabaseTransactions;

    protected TenantManager $tenantManager;
    protected Tenant $tenantA;
    protected Tenant $tenantB;
    protected User $userA;
    protected User $userB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantManager = app(TenantManager::class);

        $this->tenantA = $this->makeTenant('wf-clinic-a-' . uniqid());
        $this->tenantB = $this->makeTenant('wf-clinic-b-' . uniqid());

        foreach (['workflows.view', 'workflows.create', 'workflows.edit', 'workflows.manage'] as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $this->userA = $this->makeUser($this->tenantA, 'مدیر گردش کار الف');
        $this->userB = $this->makeUser($this->tenantB, 'مدیر گردش کار ب');

        $this->userA->givePermissionTo(['workflows.view', 'workflows.create', 'workflows.edit', 'workflows.manage']);
        $this->userB->givePermissionTo(['workflows.view', 'workflows.create', 'workflows.edit', 'workflows.manage']);
    }

    protected function tearDown(): void
    {
        $this->tenantManager->setTenant(null);
        TenantModuleActivator::flushTenantCache();

        parent::tearDown();
    }

    protected function makeTenant(string $subdomain): Tenant
    {
        $tenant = Tenant::create([
            'name' => 'کلینیک ' . $subdomain,
            'subdomain' => $subdomain,
            'status' => Tenant::STATUS_ACTIVE,
        ]);

        foreach (['workflows', 'booking', 'services', 'resellerhub', 'contractforge', 'sales'] as $slug) {
            $tenant->modules()->create([
                'module_slug' => $slug,
                'is_active' => true,
            ]);
        }

        return $tenant;
    }

    protected function makeUser(Tenant $tenant, string $name): User
    {
        return User::create([
            'tenant_id' => $tenant->id,
            'name' => $name,
            'email' => 'wf-panel-' . uniqid() . '@example.test',
            'password' => Hash::make('password'),
        ]);
    }

    protected function makeWorkflow(string $module, string $key, array $overrides = []): Workflow
    {
        return Workflow::create(array_merge([
            'name' => 'گردش کار ' . $key,
            'key' => $key,
            'module' => $module,
            'is_active' => true,
        ], $overrides));
    }

    public function test_panel_only_lists_workflows_of_its_module_and_current_tenant(): void
    {
        // Tenant A: booking + services workflows
        $this->tenantManager->setTenant($this->tenantA);
        $bookingA = $this->makeWorkflow('booking', 'appointment_custom_a', ['name' => 'گردش کار نوبت الف']);
        $servicesA = $this->makeWorkflow('services', 'system_invoice_paid_custom', ['name' => 'گردش کار خدمات الف']);

        // Tenant B: booking workflow
        $this->tenantManager->setTenant($this->tenantB);
        $bookingB = $this->makeWorkflow('booking', 'appointment_custom_b', ['name' => 'گردش کار نوبت ب']);

        // Back to tenant A
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->assertSee('گردش کار نوبت الف')
            ->assertDontSee('گردش کار خدمات الف')
            ->assertDontSee('گردش کار نوبت ب');

        // Tenant isolation: tenant A cannot load tenant B's workflow.
        $this->assertNull(Workflow::find($bookingB->id));
        $this->assertNotNull(Workflow::find($bookingA->id));
        $this->assertNotNull(Workflow::find($servicesA->id));
    }

    public function test_toggle_updates_only_the_active_tenant_workflow(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $booking = $this->makeWorkflow('booking', 'appointment_toggle_a', ['is_active' => true]);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->call('toggle', $booking->id)
            ->assertSet('statusType', 'success');

        $this->assertFalse((bool) $booking->fresh()->is_active);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->call('toggle', $booking->id);

        $this->assertTrue((bool) $booking->fresh()->is_active);
    }

    public function test_toggle_cannot_touch_a_workflow_from_another_module(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $services = $this->makeWorkflow('services', 'system_cross_module_a', ['is_active' => true]);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->call('toggle', $services->id);
    }

    public function test_user_without_permissions_cannot_toggle_or_reset(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $booking = $this->makeWorkflow('booking', 'appointment_denied_a', ['is_active' => true]);
        TenantModuleActivator::flushTenantCache();

        $viewer = $this->makeUser($this->tenantA, 'فقط مشاهده‌گر');
        $viewer->givePermissionTo(['workflows.view']);
        $this->actingAs($viewer);

        $this->assertFalse(WorkflowModuleRegistry::canToggle('booking', $viewer));
        $this->assertFalse(WorkflowModuleRegistry::canReset('booking', $viewer));

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->assertSee($booking->name);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->call('toggle', $booking->id)
            ->assertStatus(403);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->call('resetWorkflow', $booking->id)
            ->assertStatus(403);

        $this->assertTrue((bool) $booking->fresh()->is_active);
    }

    public function test_user_with_edit_permission_can_toggle_but_not_reset(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $booking = $this->makeWorkflow('booking', 'appointment_editor_a', ['is_active' => true]);
        TenantModuleActivator::flushTenantCache();

        $editor = $this->makeUser($this->tenantA, 'ویرایشگر');
        $editor->givePermissionTo(['workflows.view', 'workflows.edit']);
        $this->actingAs($editor);

        $this->assertTrue(WorkflowModuleRegistry::canToggle('booking', $editor));
        $this->assertFalse(WorkflowModuleRegistry::canReset('booking', $editor));

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])->call('toggle', $booking->id);
        $this->assertFalse((bool) $booking->fresh()->is_active);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->call('resetWorkflow', $booking->id)
            ->assertStatus(403);
    }

    public function test_tenant_b_cannot_toggle_tenant_a_workflow(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $bookingA = $this->makeWorkflow('booking', 'appointment_isolated_a', ['is_active' => true]);

        $this->tenantManager->setTenant($this->tenantB);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userB);

        try {
            Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])->call('toggle', $bookingA->id);
            $this->fail('Expected ModelNotFoundException when tenant B targets tenant A workflow.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            $this->assertTrue(true);
        }

        $this->tenantManager->setTenant($this->tenantA);
        $this->assertTrue((bool) $bookingA->fresh()->is_active);
    }

    public function test_reset_uses_confirmation_modal_before_applying(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        app(WorkflowDefinitionManager::class)->syncModule(WorkflowModuleRegistry::SERVICES, $this->userA->id);
        $workflow = Workflow::where('key', 'system_invoice_paid')->firstOrFail();
        $workflow->update(['name' => 'تغییر موقت']);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'services'])
            ->call('requestReset', $workflow->id)
            ->assertSet('pendingResetId', $workflow->id)
            ->call('confirmReset')
            ->assertSet('pendingResetId', null)
            ->assertSet('statusType', 'success');

        $this->assertSame('تکمیل پرداخت فاکتور و فعال‌سازی سفارش', $workflow->fresh()->name);
    }

    public function test_reset_modal_uses_admin_pro_x_ui_modal_design(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        app(WorkflowDefinitionManager::class)->syncModule(WorkflowModuleRegistry::SERVICES, $this->userA->id);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'services'])
            ->assertSeeHtml("entangle('resetModalOpen')")
            ->call('requestResetAll')
            ->assertSet('resetModalOpen', true)
            ->assertSeeHtml('<h3 class="text-base font-black text-gray-900 dark:text-white" id="workflow-reset-modal-title">')
            ->assertSeeHtml('class="size-4 shrink-0 text-emerald-500"')
            ->assertSeeHtml('wire:click="confirmReset"')
            ->call('cancelReset')
            ->assertSet('resetModalOpen', false);
    }

    public function test_deactivate_uses_admin_pro_confirmation_modal_before_applying(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        $workflow = $this->makeWorkflow('booking', 'appointment_deactivate_modal', ['is_active' => true]);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->assertSeeHtml("entangle('deactivateModalOpen')")
            ->assertSeeHtml('wire:click="requestDeactivate(' . $workflow->id . ')"')
            ->assertSeeHtml('role="menu"')
            ->assertSeeHtml('aria-label="سایر اقدامات"')
            ->assertSeeHtml('accordionOpen: false')
            ->call('requestDeactivate', $workflow->id)
            ->assertSet('pendingDeactivateId', $workflow->id)
            ->assertSet('deactivateModalOpen', true)
            ->assertSeeHtml('<h3 class="text-sm sm:text-base font-black text-gray-900 dark:text-white" id="workflow-deactivate-modal-title">')
            ->assertSeeHtml('wire:click="confirmDeactivate"')
            ->assertSeeHtml('bg-amber-500 hover:bg-amber-600');

        // The workflow must stay active until the confirmation modal is accepted.
        $this->assertTrue((bool) $workflow->fresh()->is_active);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->call('requestDeactivate', $workflow->id)
            ->call('confirmDeactivate')
            ->assertSet('pendingDeactivateId', null)
            ->assertSet('deactivateModalOpen', false)
            ->assertSet('statusType', 'success');

        $this->assertFalse((bool) $workflow->fresh()->is_active);
    }

    public function test_reset_restores_default_definition_and_blocks_when_active_instances_exist(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        $manager = app(WorkflowDefinitionManager::class);
        $result = $manager->syncModule(WorkflowModuleRegistry::SERVICES, $this->userA->id);

        $this->assertSame(9, $result['created']);

        $workflow = Workflow::where('key', 'system_invoice_paid')->firstOrFail();
        $this->assertSame(WorkflowModuleRegistry::SERVICES, $workflow->module);

        // Corrupt the workflow definition and disable it.
        $workflow->update(['name' => 'نام تغییریافته', 'is_active' => false]);
        $workflow->stages()->first()->update(['name' => 'مرحله تغییر یافته']);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'services'])
            ->call('resetWorkflow', $workflow->id)
            ->assertSet('statusType', 'success');

        $workflow->refresh();
        $this->assertSame('تکمیل پرداخت فاکتور و فعال‌سازی سفارش', $workflow->name);
        $this->assertTrue((bool) $workflow->is_active);
        $this->assertSame('تکمیل پرداخت', $workflow->stages()->first()->name);
        $this->assertSame(1, $workflow->triggers()->count());
        $this->assertSame('EVENT', $workflow->triggers()->first()->type);

        // Active instances must block reset.
        WorkflowInstance::create([
            'workflow_id' => $workflow->id,
            'related_type' => 'INVOICE',
            'related_id' => 12345,
            'status' => WorkflowInstance::STATUS_ACTIVE,
        ]);

        $workflow->update(['name' => 'تغییر موقت']);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'services'])
            ->call('resetWorkflow', $workflow->id)
            ->assertSet('statusType', 'error');

        $this->assertSame('تغییر موقت', $workflow->fresh()->name);
    }

    public function test_reset_without_default_definition_is_rejected(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $booking = $this->makeWorkflow('booking', 'appointment_custom_no_default', ['name' => 'سفارشی']);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        Livewire::test(ModuleWorkflowsPanel::class, ['module' => 'booking'])
            ->call('resetWorkflow', $booking->id)
            ->assertSet('statusType', 'error');

        $this->assertSame('سفارشی', $booking->fresh()->name);
    }

    public function test_reset_all_skips_workflows_with_active_instances(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        $manager = app(WorkflowDefinitionManager::class);
        $manager->syncModule(WorkflowModuleRegistry::SERVICES, $this->userA->id);

        $busy = Workflow::where('key', 'system_invoice_paid')->firstOrFail();
        $busy->update(['name' => 'در حال استفاده']);

        WorkflowInstance::create([
            'workflow_id' => $busy->id,
            'related_type' => 'INVOICE',
            'related_id' => 999,
            'status' => WorkflowInstance::STATUS_ACTIVE,
        ]);

        $idle = Workflow::where('key', 'system_invoice_created')->firstOrFail();
        $idle->update(['name' => 'آماده بازنشانی']);

        $result = $manager->syncModule(WorkflowModuleRegistry::SERVICES, $this->userA->id, true);

        $this->assertSame(1, $result['skipped']);
        $this->assertSame('در حال استفاده', $busy->fresh()->name);
        $this->assertSame('ثبت فاکتور و انتظار سفارش', $idle->fresh()->name);
    }

    public function test_module_seed_commands_create_categorised_defaults(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        \Illuminate\Support\Facades\Artisan::call('services:seed-workflows');
        \Illuminate\Support\Facades\Artisan::call('reseller:seed-workflows');
        (new ContractForgeWorkflowSeeder())->run();

        $this->assertSame(9, Workflow::where('module', WorkflowModuleRegistry::SERVICES)->count());
        $this->assertSame(18, Workflow::where('module', WorkflowModuleRegistry::RESELLER_HUB)->count());
        $this->assertSame(3, Workflow::where('module', WorkflowModuleRegistry::CONTRACT_FORGE)->count());

        // Every seeded workflow is tenant-scoped to tenant A.
        $this->assertSame(30, Workflow::where('tenant_id', $this->tenantA->id)->count());

        $smsWorkflow = Workflow::where('key', 'reseller_system_payment_received_sms')->firstOrFail();
        $this->assertSame('EVENT', $smsWorkflow->triggers()->first()->type);
        $this->assertSame('SEND_SMS', $smsWorkflow->stages()->first()->actions()->first()->action_type);

        // Re-running is idempotent (no duplicates).
        \Illuminate\Support\Facades\Artisan::call('reseller:seed-workflows');
        $this->assertSame(18, Workflow::where('module', WorkflowModuleRegistry::RESELLER_HUB)->count());
    }

    public function test_filtered_workflows_index_shows_only_the_selected_module(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $booking = $this->makeWorkflow('booking', 'appointment_page_a', ['name' => 'گردش کار صفحه نوبت']);
        $services = $this->makeWorkflow('services', 'system_page_a', ['name' => 'گردش کار صفحه خدمات']);
        TenantModuleActivator::flushTenantCache();

        $this->actingAs($this->userA)
            ->get('http://' . $this->tenantA->subdomain . '.crm-laravel.test/user/workflows?module=booking')
            ->assertOk()
            ->assertSee('گردش کار صفحه نوبت')
            ->assertDontSee('گردش کار صفحه خدمات');
    }

    public function test_create_page_preselects_requested_module(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();

        $this->actingAs($this->userA)
            ->get('http://' . $this->tenantA->subdomain . '.crm-laravel.test/user/workflows/create?module=services')
            ->assertOk()
            ->assertSee('value="services" selected', false);

        // The create button keeps the active module filter, so a workflow
        // created from a module list lands in that module without extra clicks.
        $this->actingAs($this->userA)
            ->get('http://' . $this->tenantA->subdomain . '.crm-laravel.test/user/workflows?module=services')
            ->assertOk()
            ->assertSee('workflows/create?module=services', false);
    }

    public function test_automation_link_points_to_the_module_filtered_workflow_index(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();
        $this->actingAs($this->userA);

        $html = view('workflows::partials.automation-link', ['module' => 'booking'])->render();

        $this->assertStringContainsString('اتوماسیون', $html);
        $this->assertStringContainsString('user/workflows?module=booking', $html);

        // Modules that are not active for the tenant render nothing.
        $this->assertSame('', trim(view('workflows::partials.automation-link', ['module' => 'tasks'])->render()));
    }

    public function test_workflow_store_assigns_selected_module_and_classifies_when_missing(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        TenantModuleActivator::flushTenantCache();

        $this->actingAs($this->userA)
            ->post('http://' . $this->tenantA->subdomain . '.crm-laravel.test/user/workflows', [
                'name' => 'گردش کار دستی نوبت',
                'key' => 'appointment_manual_store',
                'module' => 'booking',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $manual = Workflow::where('key', 'appointment_manual_store')->firstOrFail();
        $this->assertSame('booking', $manual->module);
        $this->assertSame($this->tenantA->id, (int) $manual->tenant_id);

        // Without an explicit module, the classifier derives the category from the key.
        $this->actingAs($this->userA)
            ->post('http://' . $this->tenantA->subdomain . '.crm-laravel.test/user/workflows', [
                'name' => 'گردش کار خودکار خدمات',
                'key' => 'system_manual_classified',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $classified = Workflow::where('key', 'system_manual_classified')->firstOrFail();
        $this->assertSame('services', $classified->module);

        // The form default ("general") is auto-classified as well, so workflows
        // created from a module settings page always land in that module.
        $this->actingAs($this->userA)
            ->post('http://' . $this->tenantA->subdomain . '.crm-laravel.test/user/workflows', [
                'name' => 'گردش کار خودکار از فرم عمومی',
                'key' => 'appointment_general_classified',
                'module' => WorkflowModuleRegistry::GENERAL,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $generalClassified = Workflow::where('key', 'appointment_general_classified')->firstOrFail();
        $this->assertSame('booking', $generalClassified->module);

        // Unknown keys stay in the general bucket.
        $this->actingAs($this->userA)
            ->post('http://' . $this->tenantA->subdomain . '.crm-laravel.test/user/workflows', [
                'name' => 'گردش کار عمومی',
                'key' => 'totally_custom_general_flow',
                'module' => WorkflowModuleRegistry::GENERAL,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertSame(
            WorkflowModuleRegistry::GENERAL,
            Workflow::where('key', 'totally_custom_general_flow')->firstOrFail()->module
        );
    }

    public function test_legacy_sms_workflow_is_reclassified_by_backfill_migration(): void
    {
        $this->tenantManager->setTenant($this->tenantA);
        $legacy = $this->makeWorkflow('general', 'sms_legacy_' . uniqid());
        $customGeneral = $this->makeWorkflow('general', 'manual_general_' . uniqid());

        $migration = require dirname(__DIR__, 2) . '/Modules/Workflows/Database/Migrations/2026_12_16_000000_backfill_sms_module_on_workflows.php';
        $migration->up();

        $this->assertSame('sms', $legacy->fresh()->module);
        $this->assertSame('general', $customGeneral->fresh()->module);
    }

    public function test_registry_hides_unavailable_module_for_tenant(): void
    {
        // Tenant B does not have the sales module enabled.
        $tenant = $this->makeTenant('wf-clinic-c-' . uniqid());
        $tenant->modules()->where('module_slug', 'sales')->delete();
        TenantModuleActivator::flushTenantCache();

        $this->tenantManager->setTenant($tenant);
        TenantModuleActivator::flushTenantCache();

        $this->assertFalse(WorkflowModuleRegistry::isAvailable(WorkflowModuleRegistry::SALES));
        $this->assertTrue(WorkflowModuleRegistry::isAvailable(WorkflowModuleRegistry::BOOKING));

        $options = WorkflowModuleRegistry::options();
        $this->assertArrayNotHasKey(WorkflowModuleRegistry::SALES, $options);
    }
}
