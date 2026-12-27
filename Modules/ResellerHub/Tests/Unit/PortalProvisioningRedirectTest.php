<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Bus;
use Modules\ResellerHub\App\Http\Controllers\PortalCheckoutController;
use Modules\ResellerHub\App\Jobs\ProvisionTenantJob;
use Modules\ResellerHub\App\Livewire\Portal\TenantProvisioningLoader;
use Modules\ResellerHub\App\Models\ResellerInvoice;
use Modules\ResellerHub\App\Services\Gateway\PaymentGatewayFactory;
use Modules\ResellerHub\App\Services\Payment\GatewayAmountResolver;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;
use ReflectionMethod;

/**
 * Regression coverage for the post-payment redirect: order settlement flips a
 * fresh purchase to "active" before ProvisionTenantJob runs, so the loader
 * must be gated on the job's completion marker — not on tenant status alone.
 */
class PortalProvisioningRedirectTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootIsolatedDatabase();
        $this->createUsersTable();
        $this->createTenantsTable();
        $this->createInvoicesTable();
        $this->createSettingsTable();

        Bus::fake();
    }

    protected function tearDown(): void
    {
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    private function makeBuyer(): User
    {
        $user = new User();
        $user->name = 'Buyer';
        $user->email = 'buyer@example.test';
        $user->mobile = '09120000001';
        $user->password = 'secret';
        $user->save();

        return $user;
    }

    private function makePaidInvoice(int $tenantId, int $buyerId): ResellerInvoice
    {
        $invoice = new ResellerInvoice();
        $invoice->reseller_id = 1;
        $invoice->tenant_id = $tenantId;
        $invoice->invoice_number = 'INV-PROV-' . uniqid();
        $invoice->total = 450000;
        $invoice->subtotal = 450000;
        $invoice->status = 'paid';
        $invoice->meta = [
            'gateway' => 'zibal',
            'source' => 'portal_purchase',
            'buyer_user_id' => $buyerId,
        ];
        $invoice->save();

        return $invoice;
    }

    private function redirectAfterSettledPayment(ResellerInvoice $invoice, User $payer): string
    {
        $controller = new PortalCheckoutController(
            gatewayFactory: $this->createMock(PaymentGatewayFactory::class),
            amounts: new GatewayAmountResolver()
        );

        $method = new ReflectionMethod($controller, 'redirectAfterSettledPayment');
        $response = $method->invoke($controller, $invoice, $payer, true);

        $this->assertTrue($response->isRedirect());

        return $response->getTargetUrl();
    }

    public function test_active_tenant_without_provisioning_marker_routes_to_loader(): void
    {
        $buyer = $this->makeBuyer();

        // Fresh portal purchase: order settlement already flipped the tenant
        // to active, but ProvisionTenantJob has not completed yet.
        $tenant = Tenant::create([
            'name' => 'Buyer Workspace',
            'subdomain' => 'buyer-fresh',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['source' => 'online_purchase'],
        ]);

        $invoice = $this->makePaidInvoice($tenant->id, $buyer->id);

        $url = $this->redirectAfterSettledPayment($invoice, $buyer);

        $this->assertStringContainsString('get-started/loading', $url);
        Bus::assertDispatched(ProvisionTenantJob::class);
    }

    public function test_completed_tenant_routes_to_splash(): void
    {
        $buyer = $this->makeBuyer();

        $tenant = Tenant::create([
            'name' => 'Old Workspace',
            'subdomain' => 'buyer-done',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['provisioning_completed_at' => now()->toIso8601String()],
        ]);

        $invoice = $this->makePaidInvoice($tenant->id, $buyer->id);

        $url = $this->redirectAfterSettledPayment($invoice, $buyer);

        $this->assertStringContainsString('splash/registered', $url);
        Bus::assertNotDispatched(ProvisionTenantJob::class);
    }

    public function test_pending_tenant_routes_to_loader(): void
    {
        $buyer = $this->makeBuyer();

        $tenant = Tenant::create([
            'name' => 'Pending Workspace',
            'subdomain' => 'buyer-pending',
            'status' => Tenant::STATUS_PENDING_PAYMENT,
        ]);

        $invoice = $this->makePaidInvoice($tenant->id, $buyer->id);

        $url = $this->redirectAfterSettledPayment($invoice, $buyer);

        $this->assertStringContainsString('get-started/loading', $url);
        Bus::assertDispatched(ProvisionTenantJob::class);
    }

    public function test_loader_mount_waits_for_provisioning_on_fresh_purchase(): void
    {
        $tenant = Tenant::create([
            'name' => 'Fresh Workspace',
            'subdomain' => 'loader-fresh',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['source' => 'online_purchase'],
        ]);

        $component = new TenantProvisioningLoader();
        $component->mount($tenant->id);

        $this->assertFalse($component->completed, 'Loader must not skip ahead while provisioning is unfinished');
        Bus::assertDispatched(ProvisionTenantJob::class);
    }

    public function test_loader_mount_completes_for_provisioned_tenant(): void
    {
        $tenant = Tenant::create([
            'name' => 'Done Workspace',
            'subdomain' => 'loader-done',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['provisioning_completed_at' => now()->toIso8601String()],
        ]);

        $component = new TenantProvisioningLoader();
        $component->mount($tenant->id);

        $this->assertTrue($component->completed);
        $this->assertStringContainsString('splash', (string)$component->redirectUrl);
    }

    public function test_has_completed_provisioning_marker(): void
    {
        $fresh = Tenant::create([
            'name' => 'No Marker',
            'subdomain' => 'no-marker',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['source' => 'online_purchase'],
        ]);
        $this->assertFalse($fresh->hasCompletedProvisioning());

        $done = Tenant::create([
            'name' => 'Marked',
            'subdomain' => 'marked',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['provisioning_completed_at' => now()->toIso8601String()],
        ]);
        $this->assertTrue($done->hasCompletedProvisioning());
    }
}
