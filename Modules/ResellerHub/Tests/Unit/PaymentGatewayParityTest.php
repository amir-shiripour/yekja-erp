<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Services\Payment\GatewayCallback;
use App\Services\PaymentService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Events\InvoicePaid;
use Modules\ResellerHub\App\Events\PaymentRecorded;
use Modules\ResellerHub\App\Http\Controllers\PortalCheckoutController;
use Modules\ResellerHub\App\Models\ResellerInvoice;
use Modules\ResellerHub\App\Models\ResellerInvoicePayment;
use Modules\ResellerHub\App\Services\Gateway\PaymentGatewayFactory;
use Modules\ResellerHub\App\Services\InvoicePaymentService;
use Modules\ResellerHub\App\Services\Payment\GatewayAmountResolver;
use Modules\ResellerHub\App\Services\ResellerBillingService;
use Modules\ResellerHub\App\Services\ResellerWorkflowService;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;
use Modules\Settings\Services\TenantSettingsService;

/**
 * Parity contract between the booking gateway and the package checkout gateway:
 * identical amount handling, callback normalisation, authority matching,
 * idempotency and domain-event dispatch for every supported gateway.
 */
class PaymentGatewayParityTest extends TestCase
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
        $this->createSettingsTable();

        if (!Schema::hasColumn('settings', 'tenant_id')) {
            Schema::table('settings', function (Blueprint $table): void {
                $table->unsignedBigInteger('tenant_id')->nullable();
            });
        }

        DB::table('settings')->insert([
            ['key' => 'payment_currency', 'value' => 'toman', 'tenant_id' => null],
            ['key' => 'zarinpal_merchant_id', 'value' => 'test-merchant', 'tenant_id' => null],
            ['key' => 'zarinpal_sandbox', 'value' => '0', 'tenant_id' => null],
            ['key' => 'zibal_merchant_id', 'value' => 'test-merchant', 'tenant_id' => null],
            ['key' => 'behpardakht_terminal_id', 'value' => '12345', 'tenant_id' => null],
            ['key' => 'behpardakht_username', 'value' => 'user', 'tenant_id' => null],
            ['key' => 'behpardakht_password', 'value' => 'pass', 'tenant_id' => null],
            ['key' => 'sep_terminal_id', 'value' => '54321', 'tenant_id' => null],
        ]);

        app(TenantSettingsService::class)->flush();
    }

    protected function tearDown(): void
    {
        app(TenantSettingsService::class)->flush();
        $this->shutdownIsolatedDatabase();

        parent::tearDown();
    }

    public function test_gateway_callback_normalises_all_supported_gateways(): void
    {
        $zarinpal = GatewayCallback::parse('zarinpal', ['Authority' => 'A100', 'Status' => 'OK']);
        $this->assertSame('A100', $zarinpal['authority']);
        $this->assertFalse($zarinpal['failed']);

        $zibal = GatewayCallback::parse('zibal', ['trackId' => 'T200', 'success' => '1']);
        $this->assertSame('T200', $zibal['authority']);
        $this->assertFalse($zibal['failed']);

        $behpardakht = GatewayCallback::parse('behpardakht', ['RefId' => 'B300', 'ResCode' => '0']);
        $this->assertSame('B300', $behpardakht['authority']);
        $this->assertFalse($behpardakht['failed']);

        $sep = GatewayCallback::parse('sep', ['Token' => 'S400', 'ResNum' => 'R401', 'RefNum' => 'R402', 'State' => 'OK', 'Status' => '2']);
        $this->assertSame('S400', $sep['authority']);
        $this->assertFalse($sep['failed']);

        $this->assertTrue(GatewayCallback::parse('zarinpal', ['Authority' => 'A100', 'Status' => 'NOK'])['failed']);
        $this->assertTrue(GatewayCallback::parse('zibal', ['trackId' => 'T200', 'success' => '0'])['failed']);
        $this->assertTrue(GatewayCallback::parse('behpardakht', ['RefId' => 'B300', 'ResCode' => '17'])['failed']);
        $this->assertTrue(GatewayCallback::parse('sep', ['Token' => 'S400', 'State' => 'NOK', 'Status' => '0'])['failed']);

        // Case-sensitive authority keys (Zibal sends lowercase "trackId").
        $this->assertTrue(GatewayCallback::authorityMatches('T200', 'zibal', ['trackId' => 'T200', 'success' => '1']));
        $this->assertTrue(GatewayCallback::authorityMatches('B300', 'behpardakht', ['RefId' => 'B300']));
        $this->assertTrue(GatewayCallback::authorityMatches('S400', 'sep', ['Token' => 'S400', 'RefNum' => 'R402']));
        $this->assertFalse(GatewayCallback::authorityMatches('A100', 'zarinpal', ['Authority' => 'OTHER']));
        $this->assertTrue(GatewayCallback::authorityMatches(null, 'zarinpal', ['Authority' => 'ANY']));
    }

    public function test_zarinpal_verify_does_not_double_convert_rial_amounts(): void
    {
        Http::fake([
            'api.zarinpal.com/*' => Http::response(['data' => ['code' => 100, 'ref_id' => 777]], 200),
        ]);

        $service = new PaymentService('zarinpal');
        $result = $service->verifyPayment([
            'Authority' => 'A100',
            'Status' => 'OK',
            'Amount' => 1_150_000, // Rials, exactly what booking stores
        ], true);

        $this->assertTrue($result['success']);
        $this->assertSame('777', $result['ref_id']);
        $this->assertSame(1_150_000, $result['amount_rials']);
        $this->assertSame(115_000, $result['amount']);

        Http::assertSent(function (ClientRequest $request): bool {
            return str_contains($request->url(), 'verify.json')
                && (int) ($request['amount'] ?? 0) === 1_150_000;
        });
    }

    public function test_zarinpal_verify_converts_system_currency_amount_once(): void
    {
        Http::fake([
            'api.zarinpal.com/*' => Http::response(['data' => ['code' => 100, 'ref_id' => 888]], 200),
        ]);

        $service = new PaymentService('zarinpal');
        $result = $service->verifyPayment([
            'Authority' => 'A200',
            'Status' => 'OK',
            'Amount' => 115_000, // Toman (package checkout convention)
        ]);

        $this->assertTrue($result['success']);
        $this->assertSame(1_150_000, $result['amount_rials']);
        $this->assertSame(115_000, $result['amount']);

        Http::assertSent(fn (ClientRequest $request): bool => (int) ($request['amount'] ?? 0) === 1_150_000);
    }

    public function test_zibal_verify_reports_rial_amount_from_gateway_response(): void
    {
        Http::fake([
            'gateway.zibal.ir/*' => Http::response([
                'result' => 100,
                'amount' => 1_150_000,
                'refNumber' => 'ZREF-1',
                'trackId' => 123456,
            ], 200),
        ]);

        $service = new PaymentService('zibal');
        $result = $service->verifyPayment([
            'trackId' => '123456',
            'success' => 1,
            'Amount' => 1_150_000,
        ], true);

        $this->assertTrue($result['success']);
        $this->assertSame('ZREF-1', $result['ref_id']);
        $this->assertSame(1_150_000, $result['amount_rials']);
        $this->assertSame(115_000, $result['amount']);
    }

    public function test_behpardakht_verify_keeps_rial_amount_without_double_conversion(): void
    {
        $service = new class('behpardakht') extends PaymentService {
            protected function callMellatSoap(string $method, array $params): string
            {
                return '0';
            }
        };

        $result = $service->verifyPayment([
            'RefId' => 'BPREF-1',
            'ResCode' => '0',
            'SaleOrderId' => 123,
            'SaleReferenceId' => 456,
            'Amount' => 1_150_000,
        ], true);

        $this->assertTrue($result['success']);
        $this->assertSame('456', $result['ref_id']);
        $this->assertSame(1_150_000, $result['amount_rials']);
        $this->assertSame(115_000, $result['amount']);
    }

    public function test_sep_verify_reports_rial_amount_from_gateway_response(): void
    {
        Http::fake([
            'sep.shaparak.ir/*' => Http::response([
                'ResultCode' => 0,
                'TransactionDetail' => [
                    'AffectiveAmount' => 1_150_000,
                    'OrginalAmount' => 1_150_000,
                    'RefNum' => 'SEPREF-1',
                    'RRN' => '1',
                    'MaskedPan' => '6037****1234',
                    'StraceNo' => '1',
                ],
            ], 200),
        ]);

        $service = new PaymentService('sep');
        $result = $service->verifyPayment([
            'RefNum' => 'SEPREF-1',
            'Token' => 'TOK-1',
            'State' => 'OK',
            'Status' => 2,
            'Amount' => 1_150_000,
        ], true);

        $this->assertTrue($result['success']);
        $this->assertSame('SEPREF-1', $result['ref_id']);
        $this->assertSame(1_150_000, $result['amount_rials']);
        $this->assertSame(115_000, $result['amount']);
    }

    public function test_portal_checkout_rejects_mismatched_callback_authority(): void
    {
        $invoice = $this->makeInvoice(101, 450000);
        $invoice->meta = ['gateway' => 'zarinpal', 'gateway_authority' => 'AUTH_REAL'];
        $invoice->save();

        $gatewayFactory = $this->createMock(PaymentGatewayFactory::class);
        $gatewayFactory->expects($this->never())->method('make');

        $controller = new PortalCheckoutController($gatewayFactory, new GatewayAmountResolver());

        $request = Request::create('/get-started/checkout/verify/101/zarinpal', 'GET', [
            'invoice' => $invoice->id,
            'gateway' => 'zarinpal',
            'Authority' => 'AUTH_FORGED',
            'Status' => 'OK',
        ]);

        $response = $controller->verify($request, (string) $invoice->id, 'zarinpal');

        $this->assertSame('errors.payment-failed', $response->original->name());
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_portal_checkout_rejects_cancelled_callback_without_calling_gateway(): void
    {
        $invoice = $this->makeInvoice(102, 450000);
        $invoice->meta = ['gateway' => 'zarinpal', 'gateway_authority' => 'AUTH_REAL'];
        $invoice->save();

        $gatewayFactory = $this->createMock(PaymentGatewayFactory::class);
        $gatewayFactory->expects($this->never())->method('make');

        $controller = new PortalCheckoutController($gatewayFactory, new GatewayAmountResolver());

        $request = Request::create('/get-started/checkout/verify/102/zarinpal', 'GET', [
            'invoice' => $invoice->id,
            'gateway' => 'zarinpal',
            'Authority' => 'AUTH_REAL',
            'Status' => 'NOK',
        ]);

        $response = $controller->verify($request, (string) $invoice->id, 'zarinpal');

        $this->assertSame('errors.payment-failed', $response->original->name());
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    public function test_portal_checkout_dispatches_domain_events_once_on_settlement(): void
    {
        Event::fake([PaymentRecorded::class, InvoicePaid::class]);
        $this->app->instance(ResellerBillingService::class, $this->createMock(ResellerBillingService::class));

        $invoice = $this->makeInvoice(103, 450000);
        $invoice->meta = ['gateway' => 'zarinpal', 'gateway_authority' => 'AUTH_OK'];
        $invoice->save();

        $paymentServiceMock = $this->createMock(PaymentService::class);
        $paymentServiceMock->method('verifyPayment')->willReturn([
            'success' => true,
            'ref_id' => 'REF-103',
            'authority' => 'AUTH_OK',
            'amount' => 450000,
        ]);

        $gatewayFactory = $this->createMock(PaymentGatewayFactory::class);
        $gatewayFactory->method('make')->with('zarinpal')->willReturn($paymentServiceMock);

        $controller = new PortalCheckoutController($gatewayFactory, new GatewayAmountResolver());

        $callback = [
            'invoice' => $invoice->id,
            'gateway' => 'zarinpal',
            'Authority' => 'AUTH_OK',
            'Status' => 'OK',
        ];

        $controller->verify(Request::create('/get-started/checkout/verify/103/zarinpal', 'GET', $callback), (string) $invoice->id, 'zarinpal');

        $invoice->refresh();
        $this->assertSame('paid', $invoice->status);
        $this->assertSame('REF-103', $invoice->transaction_ref);
        Event::assertDispatchedTimes(PaymentRecorded::class, 1);
        Event::assertDispatchedTimes(InvoicePaid::class, 1);

        // Duplicate callback / refresh: idempotent, no second settlement or event.
        $controller->verify(Request::create('/get-started/checkout/verify/103/zarinpal', 'GET', $callback), (string) $invoice->id, 'zarinpal');

        Event::assertDispatchedTimes(PaymentRecorded::class, 1);
        Event::assertDispatchedTimes(InvoicePaid::class, 1);
    }

    public function test_invoice_payment_service_is_idempotent_for_already_paid_invoice(): void
    {
        $invoice = $this->makeInvoice(104, 300000, 'paid');
        $invoice->transaction_ref = 'REF-104';
        $invoice->save();

        ResellerInvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount' => 300000,
            'method' => 'online',
            'gateway' => 'zibal',
            'paid_at' => now(),
            'transaction_id' => 'REF-104',
            'status' => 'paid',
        ]);

        $service = new InvoicePaymentService(
            workflowService: $this->createMock(ResellerWorkflowService::class),
            amounts: new GatewayAmountResolver()
        );

        $result = $service->verifyOnlinePayment($invoice, ['trackId' => 'TRACK-104', 'success' => '1'], 'zibal');

        $this->assertTrue($result['success']);
        $this->assertTrue($result['already_paid']);
        $this->assertSame('REF-104', $result['ref_id']);
    }

    public function test_invoice_payment_service_matches_lowercase_track_id_and_handles_cancel(): void
    {
        $invoice = $this->makeInvoice(105, 300000, 'unpaid');
        $pending = ResellerInvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount' => 300000,
            'method' => 'online',
            'gateway' => 'zibal',
            'paid_at' => now(),
            'transaction_id' => 'TRACK-105',
            'status' => 'pending',
        ]);

        $service = new InvoicePaymentService(
            workflowService: $this->createMock(ResellerWorkflowService::class),
            amounts: new GatewayAmountResolver()
        );

        // Zibal sends lowercase "trackId"; previously the pending payment was not matched.
        $result = $service->verifyOnlinePayment($invoice, ['trackId' => 'TRACK-105', 'success' => '0'], 'zibal');

        $this->assertFalse($result['success']);
        $this->assertSame('failed', $pending->fresh()->status);
        $this->assertSame('unpaid', $invoice->fresh()->status);
    }

    private function makeInvoice(int $id, int $total, string $status = 'unpaid'): ResellerInvoice
    {
        $invoice = new ResellerInvoice();
        $invoice->id = $id;
        $invoice->reseller_id = 1;
        $invoice->invoice_number = 'INV-PARITY-' . $id;
        $invoice->total = $total;
        $invoice->subtotal = $total;
        $invoice->status = $status;
        $invoice->save();

        return $invoice;
    }
}
