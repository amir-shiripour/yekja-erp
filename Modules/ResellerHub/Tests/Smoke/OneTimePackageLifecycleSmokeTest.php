<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Smoke;

use App\Models\Tenant;
use App\Models\TenantModule;
use Carbon\Carbon;
use Modules\ResellerHub\App\Models\ResellerOrder;
use Modules\ResellerHub\App\Services\Billing\OrderProvisioningService;
use Modules\ResellerHub\App\Services\Tenant\TenantStatusSyncService;
use Modules\ResellerHub\Tests\Support\OneTimePackageTestEnvironment;
use Modules\ResellerHub\Tests\TestCase;

class OneTimePackageLifecycleSmokeTest extends TestCase
{
    use OneTimePackageTestEnvironment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootOneTimePackageEnvironment();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    public function test_one_time_pending_tenant_becomes_active_and_stays_active_after_activation(): void
    {
        $scenario = $this->seedOneTimePackageScenario();
        $tenant = $scenario['tenant'];
        $order = $scenario['order'];
        $quota = $scenario['quota'];

        // Before payment the module is locked and inaccessible.
        $this->assertFalse($quota->isModuleActiveForTenant($tenant, 'crm'));
        $this->assertFalse($tenant->hasModule('crm'));

        // Payment marks the order active; provisioning must activate the tenant
        // even when the one-time order has no end_date.
        $order->update([
            'status' => ResellerOrder::STATUS_ACTIVE,
            'end_date' => null,
            'renewal_date' => null,
        ]);
        $order->refresh();

        $this->assertTrue(app(OrderProvisioningService::class)->provisionOrderToTenant($order));

        $tenant = $tenant->fresh();
        $module = TenantModule::where('tenant_id', $tenant->id)->where('module_slug', 'crm')->firstOrFail();

        $this->assertSame(Tenant::STATUS_ACTIVE, $tenant->status);
        $this->assertNull($tenant->plan_expires_at);
        $this->assertTrue((bool) $module->is_active);
        $this->assertNull($module->expires_at);
        $this->assertTrue($quota->isModuleActiveForTenant($tenant, 'crm'));
        $this->assertEmpty($quota->getLockedModulesForFrontend($tenant));

        // A lifetime licence must remain accessible years later.
        Carbon::setTestNow(now()->addYears(3));
        $tenant = $tenant->fresh();
        $this->assertTrue($tenant->hasActiveOrder());
        $this->assertTrue($tenant->hasActivePaidPlan());
        $this->assertTrue($tenant->hasModule('crm'));
        $this->assertTrue($quota->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_order_status_sync_activates_one_time_tenant_without_expiry(): void
    {
        $scenario = $this->seedOneTimePackageScenario([
            'tenant_status' => Tenant::STATUS_ACTIVE,
            'order_status' => ResellerOrder::STATUS_ACTIVE,
            'order_end_date' => now()->addYear()->toDateString(),
            'module_active' => false,
        ]);
        $tenant = $scenario['tenant'];
        $order = $scenario['order'];

        app(TenantStatusSyncService::class)->syncTenantStatus($order);

        $tenant = $tenant->fresh();
        $module = TenantModule::where('tenant_id', $tenant->id)->where('module_slug', 'crm')->firstOrFail();

        $this->assertSame(Tenant::STATUS_ACTIVE, $tenant->status);
        $this->assertNull($tenant->plan_expires_at);
        $this->assertTrue((bool) $module->is_active);
    }
}
