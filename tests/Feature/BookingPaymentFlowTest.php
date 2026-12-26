<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Modules\Booking\Entities\Appointment;
use Modules\Booking\Entities\BookingPayment;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingSetting;
use Modules\Booking\Services\AppointmentService;
use Modules\Booking\Services\PaymentService;
use Modules\Clients\Entities\Client;
use Modules\Settings\Services\TenantSettingsService;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Booking-side parity contract for the online gateway:
 * amount integrity (Rials), idempotent callbacks, transaction reference,
 * failure cleanup, accounting event dispatch, protected result page and
 * timeout cleanup of stale pending payments.
 */
class BookingPaymentFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected TenantManager $tenantManager;
    protected Tenant $tenant;
    protected User $admin;
    protected Client $client;
    protected BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenantManager = app(TenantManager::class);
        app(TenantSettingsService::class)->flush();

        $adminRole = Role::firstOrCreate(
            ['name' => 'admin', 'guard_name' => 'web'],
            ['display_name' => 'مدیر سیستم']
        );

        $this->tenant = Tenant::create([
            'name' => 'Booking Payment Clinic',
            'subdomain' => 'bk-pay-' . uniqid(),
            'status' => Tenant::STATUS_ACTIVE,
            'kyc_level' => 3,
            'kyc_verified_at' => now(),
        ]);

        $this->admin = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Doctor Payment',
            'email' => 'bk-pay-' . uniqid() . '@example.com',
            'password' => bcrypt('password'),
        ]);
        $this->admin->assignRole($adminRole);

        $this->tenantManager->setTenant($this->tenant);
        $this->actingAs($this->admin);

        $settings = app(TenantSettingsService::class);
        $settings->setGlobal('payment_currency', 'toman');
        $settings->setGlobal('zarinpal_merchant_id', 'test-merchant');
        $settings->setGlobal('zarinpal_sandbox', '0');
        $settings->setGlobal('zibal_merchant_id', 'test-merchant');
        $settings->setGlobal('sep_terminal_id', '54321');

        $this->client = Client::create([
            'username' => 'pay_client_' . uniqid(),
            'full_name' => 'بیمار تست پرداخت',
            'phone' => '0912400' . random_int(1000, 9999),
        ]);

        $this->service = BookingService::create([
            'owner_user_id' => $this->admin->id,
            'name' => 'Payment Flow Service',
            'base_price' => 1_150_000,
            'status' => BookingService::STATUS_ACTIVE,
            'online_booking_mode' => BookingService::ONLINE_MODE_INHERIT,
            'payment_mode' => BookingService::PAYMENT_MODE_REQUIRED,
        ]);
    }

    protected function tearDown(): void
    {
        app(TenantSettingsService::class)->flush();
        $this->tenantManager->setTenant(null);

        parent::tearDown();
    }

    private function makeAppointment(string $status = Appointment::STATUS_PENDING_PAYMENT, ?Carbon $createdAt = null): Appointment
    {
        $start = Carbon::now('UTC')->addDay();

        $appointment = Appointment::create([
            'service_id' => $this->service->id,
            'provider_user_id' => $this->admin->id,
            'client_id' => $this->client->id,
            'status' => $status,
            'created_by_type' => Appointment::CREATED_BY_CLIENT_ONLINE,
            'start_at_utc' => $start,
            'end_at_utc' => $start->copy()->addMinutes(30),
            'payment_pending_since' => $status === Appointment::STATUS_PENDING_PAYMENT ? ($createdAt ?? now()) : null,
        ]);

        if ($createdAt) {
            $appointment->forceFill(['created_at' => $createdAt])->saveQuietly();
        }

        return $appointment->fresh();
    }

    private function makePayment(Appointment $appointment, string $gateway = 'zarinpal', string $authority = 'AUTH-1', float $amount = 1_150_000, ?Carbon $createdAt = null): BookingPayment
    {
        $payment = BookingPayment::create([
            'appointment_id' => $appointment->id,
            'client_id' => $this->client->id,
            'type' => $gateway,
            'amount' => $amount,
            'currency_unit' => 'IRR',
            'status' => BookingPayment::STATUS_PENDING,
            'gateway_ref' => $authority,
            'meta' => ['gateway' => $gateway, 'authority' => $authority],
        ]);

        if ($createdAt) {
            $payment->forceFill(['created_at' => $createdAt])->saveQuietly();
        }

        return $payment->fresh();
    }

    public function test_zarinpal_callback_verifies_rial_amount_and_is_idempotent(): void
    {
        Http::fake([
            'api.zarinpal.com/*' => Http::response(['data' => ['code' => 100, 'ref_id' => 987654]], 200),
        ]);

        Event::fake(['booking_payment_confirmed']);

        $appointment = $this->makeAppointment();
        $payment = $this->makePayment($appointment, 'zarinpal', 'AUTH-1');

        $service = app(PaymentService::class);
        $result = $service->verifyGatewayPayment(
            $payment,
            'zarinpal',
            ['Authority' => 'AUTH-1', 'Status' => 'OK'],
            app(AppointmentService::class)
        );

        $this->assertTrue($result['success'], json_encode($result, JSON_UNESCAPED_UNICODE));
        $this->assertStringContainsString('987654', $result['message']);

        // The amount sent to Zarinpal verify must be the Rial value stored on the payment.
        Http::assertSent(function (ClientRequest $request): bool {
            return str_contains($request->url(), 'verify.json')
                && (int) ($request['amount'] ?? 0) === 1_150_000;
        });

        $payment->refresh();
        $this->assertSame(BookingPayment::STATUS_PAID, $payment->status);
        $this->assertSame('987654', $payment->transaction_ref);
        $this->assertSame('AUTH-1', $payment->gateway_ref, 'The initiation authority must be preserved for replay matching');
        $this->assertSame('987654', $payment->meta['ref_id'] ?? null);

        $this->assertNotSame(Appointment::STATUS_PENDING_PAYMENT, $appointment->fresh()->status);
        Event::assertDispatchedTimes('booking_payment_confirmed', 1);
        Event::assertDispatched('booking_payment_confirmed', function (string $event, array $payload) use ($payment): bool {
            return ($payload[0] ?? null) instanceof BookingPayment && (int) $payload[0]->id === (int) $payment->id;
        });

        // Duplicate callback / refresh: success, no extra gateway call, no duplicate event.
        $again = $service->verifyGatewayPayment(
            $payment,
            'zarinpal',
            ['Authority' => 'AUTH-1', 'Status' => 'OK'],
            app(AppointmentService::class)
        );

        $this->assertTrue($again['success']);
        $this->assertTrue($again['already_paid'] ?? false);
        Http::assertSentCount(1);
        Event::assertDispatchedTimes('booking_payment_confirmed', 1);
    }

    public function test_zibal_amount_mismatch_fails_payment_and_releases_appointment(): void
    {
        Http::fake([
            'gateway.zibal.ir/*' => Http::response([
                'result' => 100,
                'amount' => 999_000, // gateway reports less than the appointment amount
                'refNumber' => 'ZREF-MISMATCH',
            ], 200),
        ]);

        $appointment = $this->makeAppointment();
        $payment = $this->makePayment($appointment, 'zibal', 'TRACK-1');

        $result = app(PaymentService::class)->verifyGatewayPayment(
            $payment,
            'zibal',
            ['trackId' => 'TRACK-1', 'success' => '1'],
            app(AppointmentService::class)
        );

        $this->assertTrue($result['valid']);
        $this->assertFalse($result['success']);
        $this->assertStringContainsString('مطابقت', $result['message']);

        $payment->refresh();
        $this->assertSame(BookingPayment::STATUS_FAILED, $payment->status);
        $this->assertNull($payment->transaction_ref);
        $this->assertSame(Appointment::STATUS_CANCELED_BY_CLIENT, $appointment->fresh()->status);
    }

    public function test_user_cancel_at_gateway_releases_pending_payment_appointment(): void
    {
        $appointment = $this->makeAppointment();
        $payment = $this->makePayment($appointment, 'zarinpal', 'AUTH-NOK');

        $result = app(PaymentService::class)->verifyGatewayPayment(
            $payment,
            'zarinpal',
            ['Authority' => 'AUTH-NOK', 'Status' => 'NOK'],
            app(AppointmentService::class)
        );

        $this->assertTrue($result['valid']);
        $this->assertFalse($result['success']);
        $this->assertSame('پرداخت توسط کاربر لغو شد.', $result['message']);

        $this->assertSame(BookingPayment::STATUS_CANCELLED, $payment->fresh()->status);
        $this->assertSame(Appointment::STATUS_CANCELED_BY_CLIENT, $appointment->fresh()->status);
    }

    public function test_duplicate_http_callback_redirects_to_signed_result_without_error(): void
    {
        Http::fake([
            'api.zarinpal.com/*' => Http::response(['data' => ['code' => 100, 'ref_id' => 445566]], 200),
        ]);

        $appointment = $this->makeAppointment();
        $payment = $this->makePayment($appointment, 'zarinpal', 'AUTH-HTTP');

        $url = "http://{$this->tenant->subdomain}.crm-laravel.test/booking/payment/verify/zarinpal/{$payment->id}?"
            . http_build_query(['Authority' => 'AUTH-HTTP', 'Status' => 'OK']);

        $first = $this->get($url);
        $first->assertRedirect();
        $first->assertSessionHas('success');
        $this->assertStringContainsString('/booking/result/' . $appointment->id, (string) $first->headers->get('Location'));
        $this->assertStringContainsString('signature=', (string) $first->headers->get('Location'));

        $second = $this->get($url);
        $second->assertRedirect();
        $second->assertSessionHas('success');
        $second->assertSessionMissing('error');
        $this->assertStringContainsString('/booking/result/' . $appointment->id, (string) $second->headers->get('Location'));
        Http::assertSentCount(1);
    }

    public function test_result_page_requires_signature_or_client_ownership(): void
    {
        $appointment = $this->makeAppointment(Appointment::STATUS_CONFIRMED);
        $tenantUrl = "http://{$this->tenant->subdomain}.crm-laravel.test/booking/result/{$appointment->id}";

        // Guest without a signed URL or session access is rejected.
        $this->get($tenantUrl)->assertForbidden();

        // Signed URL works (same tenant host the signed link would point to).
        URL::forceRootUrl("http://{$this->tenant->subdomain}.crm-laravel.test");
        $signed = URL::temporarySignedRoute(
            'booking.public.result',
            now()->addMinutes(10),
            ['appointment' => $appointment->id]
        );
        URL::forceRootUrl(null);
        $this->get($signed)->assertOk();

        // The owning client may also open the page while signed in.
        $this->actingAs($this->client, 'client')
            ->get($tenantUrl)
            ->assertOk();
    }

    public function test_sync_queue_jobs_preserve_tenant_context_during_the_request(): void
    {
        // Creating an appointment triggers a broadcast queued job; with the sync
        // queue driver it runs inline and must not wipe the active tenant context.
        $appointment = $this->makeAppointment();

        $this->assertTrue(app(TenantManager::class)->hasTenant());
        $this->assertSame((int) $this->tenant->id, (int) $appointment->tenant_id);
        $this->assertSame($appointment->id, $this->makePayment($appointment)->appointment?->id);
    }

    public function test_timeout_command_cancels_pending_payment_appointments_and_expires_stale_payments(): void
    {
        $old = now()->subHour();

        // 1) Appointment stuck in PENDING_PAYMENT beyond the timeout.
        $stuckAppointment = $this->makeAppointment(Appointment::STATUS_PENDING_PAYMENT, $old);
        $stuckPayment = $this->makePayment($stuckAppointment, 'zarinpal', 'AUTH-STUCK', 1_150_000, $old);

        // 2) Optional-payment style appointment: confirmed, but a stale PENDING payment lingers.
        $confirmedAppointment = $this->makeAppointment(Appointment::STATUS_CONFIRMED, $old);
        $stalePayment = $this->makePayment($confirmedAppointment, 'zarinpal', 'AUTH-OPTIONAL', 1_150_000, $old);

        $this->artisan('booking:handle-payment-timeouts')->assertSuccessful();

        $this->assertSame(Appointment::STATUS_CANCELED_BY_ADMIN, $stuckAppointment->fresh()->status);
        $this->assertSame(BookingPayment::STATUS_CANCELLED, $stuckPayment->fresh()->status);

        $this->assertSame(Appointment::STATUS_CONFIRMED, $confirmedAppointment->fresh()->status);
        $this->assertSame(BookingPayment::STATUS_CANCELLED, $stalePayment->fresh()->status);
    }
}
