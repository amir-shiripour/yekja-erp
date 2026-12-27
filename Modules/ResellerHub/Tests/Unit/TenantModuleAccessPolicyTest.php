<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use Modules\ResellerHub\App\Enums\PackagePriceType;
use Modules\ResellerHub\App\Livewire\Portal\Checkout;
use Modules\ResellerHub\App\Models\ResellerOrder;
use Modules\ResellerHub\App\Models\ResellerPackage;
use Modules\ResellerHub\Tests\Support\OneTimePackageTestEnvironment;
use Modules\ResellerHub\Tests\TestCase;
use ReflectionMethod;

class TenantModuleAccessPolicyTest extends TestCase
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

    public function test_pending_payment_reseller_one_time_package_is_blocked_and_locked(): void
    {
        $scenario = $this->seedOneTimePackageScenario();
        $tenant = $scenario['tenant'];
        $quota = $scenario['quota'];

        $this->assertTrue($tenant->isPendingPayment());
        $this->assertTrue($tenant->hasPerpetualPlan());
        $this->assertFalse($tenant->package->isFree());
        $this->assertFalse($tenant->hasActivePaidPlan());
        $this->assertFalse($tenant->hasModule('crm'));
        $this->assertTrue($tenant->isModulePurchased('crm'));
        $this->assertFalse($quota->isModuleActiveForTenant($tenant, 'crm'));
        $this->assertNotContains('crm', $tenant->activeModuleSlugs());
        $this->assertContains('crm', array_column($quota->getLockedModulesForFrontend($tenant), 'slug'));
    }

    public function test_pending_payment_central_tenant_is_not_unlocked_by_purchased_module(): void
    {
        $scenario = $this->seedOneTimePackageScenario(['reseller_id' => 0]);
        $tenant = $scenario['tenant'];
        $quota = $scenario['quota'];

        $this->assertNull($tenant->reseller_id);
        $this->assertTrue($tenant->isPendingPayment());
        $this->assertFalse($tenant->hasModule('crm'));
        $this->assertTrue($tenant->isModulePurchased('crm'));
        $this->assertFalse($quota->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_pending_payment_free_one_time_package_does_not_bypass_status_gate(): void
    {
        $scenario = $this->seedOneTimePackageScenario(['price' => 0]);
        $tenant = $scenario['tenant'];
        $quota = $scenario['quota'];

        $this->assertTrue($tenant->package->isFree());
        $this->assertTrue($tenant->isPendingPayment());
        $this->assertFalse($tenant->hasActivePaidPlan());
        $this->assertFalse($tenant->hasModule('crm'));
        $this->assertFalse($quota->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_pending_payment_with_active_order_still_blocks_paid_module(): void
    {
        $scenario = $this->seedOneTimePackageScenario(['order_status' => ResellerOrder::STATUS_ACTIVE]);
        $tenant = $scenario['tenant'];
        $quota = $scenario['quota'];

        $this->assertTrue($tenant->isPendingPayment());
        $this->assertTrue($tenant->hasActiveOrder());
        $this->assertFalse($tenant->hasActivePaidPlan());
        $this->assertFalse($tenant->hasModule('crm'));
        $this->assertFalse($quota->isModuleActiveForTenant($tenant, 'crm'));
        $this->assertContains('crm', array_column($quota->getLockedModulesForFrontend($tenant), 'slug'));
    }

    public function test_platform_modules_are_consistent_between_model_and_quota_service(): void
    {
        $scenario = $this->seedOneTimePackageScenario();
        $tenant = $scenario['tenant'];
        $quota = $scenario['quota'];

        $this->assertTrue($tenant->hasModule('sms'));
        $this->assertTrue($quota->isModuleActiveForTenant($tenant, 'sms'));
    }

    public function test_perpetual_one_time_order_ignores_past_end_date(): void
    {
        $scenario = $this->seedOneTimePackageScenario([
            'tenant_status' => Tenant::STATUS_ACTIVE,
            'order_status' => ResellerOrder::STATUS_ACTIVE,
            'order_end_date' => now()->subMonth()->toDateString(),
            'module_active' => true,
            'module_expires_at' => null,
            'plan_expires_at' => now()->subMonth(),
        ]);
        $tenant = $scenario['tenant'];
        $quota = $scenario['quota'];

        $this->assertFalse($tenant->isExpired());
        $this->assertTrue($tenant->hasActiveOrder());
        $this->assertTrue($tenant->hasActivePaidPlan());
        $this->assertTrue($tenant->hasModule('crm'));
        $this->assertTrue($quota->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_subscription_order_still_expires_after_end_date(): void
    {
        $scenario = $this->seedOneTimePackageScenario([
            'price_type' => PackagePriceType::SUBSCRIPTION->value,
            'tenant_status' => Tenant::STATUS_ACTIVE,
            'order_status' => ResellerOrder::STATUS_ACTIVE,
            'order_end_date' => now()->subMonth()->toDateString(),
            'module_active' => true,
            'module_expires_at' => null,
            'plan_expires_at' => now()->subMonth(),
        ]);
        $tenant = $scenario['tenant'];
        $quota = $scenario['quota'];

        $this->assertTrue($tenant->isExpired());
        $this->assertFalse($tenant->hasActiveOrder());
        $this->assertFalse($tenant->hasActivePaidPlan());
        $this->assertFalse($tenant->hasModule('crm'));
        $this->assertFalse($quota->isModuleActiveForTenant($tenant, 'crm'));
    }

    public function test_checkout_resolves_lifetime_months_for_one_time_package(): void
    {
        $scenario = $this->seedOneTimePackageScenario();
        $component = new Checkout();
        $component->selectedPackageId = $scenario['package']->id;
        $component->billingPeriod = 'monthly_price';

        $method = new ReflectionMethod(Checkout::class, 'resolveMonths');
        $method->setAccessible(true);

        $this->assertSame(0, $method->invoke($component));

        $subscription = ResellerPackage::create([
            'reseller_id' => 1,
            'name' => 'Subscription Pack',
            'price_type' => PackagePriceType::SUBSCRIPTION->value,
            'yearly_price' => 1200000,
            'period_prices' => ['12' => 1200000],
            'modules' => ['crm'],
            'is_active' => true,
        ]);
        $component->selectedPackageId = $subscription->id;
        $component->billingPeriod = 'yearly_price';

        $this->assertSame(12, $method->invoke($component));
    }
}
