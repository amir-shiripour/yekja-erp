<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Modules\ResellerHub\App\Http\Controllers\PortalCheckoutController;
use Modules\ResellerHub\App\Models\ResellerInvoice;
use Modules\ResellerHub\App\Models\ResellerSubAccount;
use Modules\ResellerHub\App\Services\Gateway\PaymentGatewayFactory;
use Modules\ResellerHub\App\Services\Payment\GatewayAmountResolver;
use Modules\ResellerHub\App\Services\Payment\PaymentReturnTokenService;
use Modules\ResellerHub\App\Services\ResellerBillingService;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

class PaymentReturnTokenFlowTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bootIsolatedDatabase();
        $this->createUsersTable();
        $this->createResellersTable();
        $this->createSubAccountsTable();
        $this->createTenantsTable();
        $this->createInvoicesTable();
        $this->createPaymentsTable();
        $this->createOrdersTable();

        Event::fake();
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

    private function makeRequest(array $query = [], string $agent = 'TestBrowser'): Request
    {
        return Request::create('/get-started/checkout/verify/1/zarinpal', 'GET', $query, [], [], [
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_USER_AGENT' => $agent,
        ]);
    }

    public function test_return_token_is_single_use_and_browser_bound(): void
    {
        $buyer = $this->makeBuyer();

        $invoice = new ResellerInvoice();
        $invoice->reseller_id = 1;
        $invoice->invoice_number = 'INV-TOKEN-1';
        $invoice->total = 100000;
        $invoice->subtotal = 100000;
        $invoice->status = 'unpaid';
        $invoice->save();

        $issueRequest = $this->makeRequest();
        $this->app->instance('request', $issueRequest);

        $service = app(PaymentReturnTokenService::class);
        $token = $service->issue($invoice, $buyer);

        $wrongBrowser = $this->makeRequest(['return_token' => $token], 'OtherBrowser');
        $this->assertNull($service->consume($wrongBrowser, $invoice), 'Token must be bound to the browser user-agent');

        $sameBrowser = $this->makeRequest(['return_token' => $token]);
        $this->assertSame($buyer->id, $service->consume($sameBrowser, $invoice)?->id);
        $this->assertNull($service->consume($sameBrowser, $invoice), 'Token must be single use');
    }

    public function test_verified_payment_restores_buyer_session_and_routes_to_handoff(): void
    {
        $this->app->instance(ResellerBillingService::class, $this->createMock(ResellerBillingService::class));

        $buyer = $this->makeBuyer();

        $tenant = Tenant::create([
            'name' => 'Buyer Workspace',
            'subdomain' => 'buyer-flow',
            'status' => Tenant::STATUS_ACTIVE,
            'settings' => ['provisioning_completed_at' => now()->toIso8601String()],
        ]);

        $subAccount = ResellerSubAccount::create([
            'reseller_id' => 1,
            'tenant_id' => $tenant->id,
            'user_id' => $buyer->id,
            'name' => 'Buyer',
            'email' => $buyer->email,
            'mobile' => $buyer->mobile,
            'status' => ResellerSubAccount::STATUS_ACTIVE,
        ]);
        $tenant->update(['sub_account_id' => $subAccount->id]);
        $buyer->update(['tenant_id' => $tenant->id]);

        $invoice = new ResellerInvoice();
        $invoice->reseller_id = 1;
        $invoice->tenant_id = $tenant->id;
        $invoice->invoice_number = 'INV-TOKEN-2';
        $invoice->total = 450000;
        $invoice->subtotal = 450000;
        $invoice->status = 'unpaid';
        $invoice->meta = [
            'gateway' => 'zibal',
            'buyer_user_id' => $buyer->id,
        ];
        $invoice->save();

        $issueRequest = $this->makeRequest();
        $this->app->instance('request', $issueRequest);
        $token = app(PaymentReturnTokenService::class)->issue($invoice, $buyer);

        $paymentServiceMock = $this->createMock(PaymentService::class);
        $paymentServiceMock->method('verifyPayment')->willReturn([
            'success' => true,
            'ref_id' => 'ZIBAL_RETURN_REF',
            'amount' => 450000,
        ]);

        $gatewayFactoryMock = $this->createMock(PaymentGatewayFactory::class);
        $gatewayFactoryMock->method('make')->with('zibal')->willReturn($paymentServiceMock);

        $controller = new PortalCheckoutController(
            gatewayFactory: $gatewayFactoryMock,
            amounts: new GatewayAmountResolver()
        );

        $callback = $this->makeRequest([
            'invoice' => $invoice->id,
            'gateway' => 'zibal',
            'return_token' => $token,
            'trackId' => '12345678',
            'success' => '1',
        ]);

        $response = $controller->verify($callback);

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertTrue($response->isRedirect());
        $this->assertSame($buyer->id, Auth::id(), 'The buyer must be signed in after a verified payment');
        $this->assertStringContainsString('splash/registered', $response->getTargetUrl());
        $this->assertStringContainsString('get-started%2Fenter', $response->getTargetUrl());
    }
}
