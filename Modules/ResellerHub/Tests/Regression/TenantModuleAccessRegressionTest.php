<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Regression;

use App\Models\Tenant;
use Modules\ResellerHub\App\Enums\PackagePriceType;
use Modules\ResellerHub\App\Models\ResellerOrder;
use Modules\ResellerHub\Tests\Support\OneTimePackageTestEnvironment;
use Modules\ResellerHub\Tests\TestCase;

/**
 * Regression coverage for the one-time package / pending payment module-access holes.
 */
class TenantModuleAccessRegressionTest extends TestCase
{
    use OneTimePackageTestEnvironment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bootOneTimePackageEnvironment();
    }

    protected function tearDown(): void
    {
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    public function test_regression_pending_one_time_reseller_cannot_use_or_see_paid_module_active(): void
    {
        $scenario = $this->seedOneTimePackageScenario();
        $tenant = $scenario['tenant'];
        $quota = $scenario['quota'];

        $this->assertFalse($quota->isModuleActiveForTenant($tenant, 'crm'));
        $this->assertFalse($tenant->hasModule('crm'));
        $this->assertNotContains('crm', $tenant->activeModuleSlugs());
        $this->assertContains('crm', array_column($quota->getLockedModulesForFrontend($tenant), 'slug'));
    }

    public function test_regression_pending_tenant_without_reseller_cannot_bypass_module_gate(): void
    {
        $scenario = $this->seedOneTimePackageScenario(['reseller_id' => 0]);
        $tenant = $scenario['tenant'];

        $this->assertFalse($scenario['quota']->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_regression_free_one_time_package_does_not_unlock_pending_tenant(): void
    {
        $scenario = $this->seedOneTimePackageScenario(['price' => 0]);
        $tenant = $scenario['tenant'];

        $this->assertFalse($tenant->hasActivePaidPlan());
        $this->assertFalse($scenario['quota']->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_regression_existing_active_order_cannot_unlock_pending_tenant_module(): void
    {
        $scenario = $this->seedOneTimePackageScenario(['order_status' => ResellerOrder::STATUS_ACTIVE]);
        $tenant = $scenario['tenant'];

        $this->assertFalse($tenant->hasActivePaidPlan());
        $this->assertFalse($scenario['quota']->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_regression_platform_modules_match_the_model_contract(): void
    {
        $scenario = $this->seedOneTimePackageScenario();
        $tenant = $scenario['tenant'];

        $this->assertSame($tenant->hasModule('sms'), $scenario['quota']->isModuleActiveForTenant($tenant, 'sms'));
    }

    public function test_regression_one_time_package_never_expires_when_order_end_date_is_past(): void
    {
        $scenario = $this->seedOneTimePackageScenario([
            'tenant_status' => Tenant::STATUS_ACTIVE,
            'order_status' => ResellerOrder::STATUS_ACTIVE,
            'order_end_date' => now()->subYear()->toDateString(),
            'module_active' => true,
            'module_expires_at' => null,
            'plan_expires_at' => now()->subYear(),
        ]);
        $tenant = $scenario['tenant'];

        $this->assertFalse($tenant->isExpired());
        $this->assertTrue($tenant->hasActivePaidPlan());
        $this->assertTrue($scenario['quota']->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_regression_subscription_package_still_expires_normally(): void
    {
        $scenario = $this->seedOneTimePackageScenario([
            'price_type' => PackagePriceType::SUBSCRIPTION->value,
            'tenant_status' => Tenant::STATUS_ACTIVE,
            'order_status' => ResellerOrder::STATUS_ACTIVE,
            'order_end_date' => now()->subDay()->toDateString(),
            'module_active' => true,
            'module_expires_at' => null,
            'plan_expires_at' => now()->subDay(),
        ]);
        $tenant = $scenario['tenant'];

        $this->assertTrue($tenant->isExpired());
        $this->assertFalse($tenant->hasActivePaidPlan());
        $this->assertFalse($scenario['quota']->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_regression_one_time_package_billing_cycle_is_lifetime_not_monthly(): void
    {
        $scenario = $this->seedOneTimePackageScenario();
        $tenant = $scenario['tenant'];
        $order = $scenario['order'];

        $this->assertSame('lifetime', $order->billing_cycle);
        $this->assertTrue($tenant->hasPerpetualPlan());
    }
}
