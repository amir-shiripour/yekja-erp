<?php

namespace Modules\Booking\Services;

use Modules\Booking\Entities\BookingPayment;
use Modules\Booking\Entities\BookingService;
use Modules\Booking\Entities\BookingServiceProvider;
use Modules\Booking\Entities\BookingSetting;
use App\Services\Payment\GatewayCallback;
use App\Services\PaymentService as GlobalPaymentService;
use Illuminate\Support\Facades\Log;
use Modules\Settings\Entities\Setting;
use Modules\Booking\Services\AppointmentService;

class PaymentService
{
    public function calculateAmount(BookingService $service, BookingServiceProvider $serviceProvider): float
    {
        $price = (float) $serviceProvider->effectivePrice();

        $type = $service->payment_amount_type;
        $val  = $service->payment_amount_value;

        $baseAmount = 0.0;

        if ($service->payment_mode !== BookingService::PAYMENT_MODE_NONE) {
            if (!$type || $type === BookingService::PAYMENT_AMOUNT_FULL) {
                $baseAmount = max(0.0, $price);
            } elseif ($type === BookingService::PAYMENT_AMOUNT_FIXED) {
                $baseAmount = max(0.0, (float) ($val ?? 0));
            } elseif ($type === BookingService::PAYMENT_AMOUNT_DEPOSIT) {
                $p = (float) ($val ?? 0);

                // If user stored as fraction (0..1), convert
                if ($p > 0 && $p <= 1) {
                    $p = $p * 100;
                }

                $p = max(0.0, min(100.0, $p));
                $baseAmount = round(($price * $p) / 100.0, 2);
            } else {
                $baseAmount = max(0.0, $price);
            }
        }

        $taxAmount = 0.0;
        $settings = BookingSetting::current();

        if ($settings->tax_enabled) {
            $taxValue = (float) ($settings->tax_amount ?? 0);
            if ($settings->tax_type === 'FIXED') {
                $taxAmount = max(0.0, $taxValue);
            } else {
                // PERCENT
                // Calculate tax based on the full price of the service
                $taxAmount = round(($price * $taxValue) / 100.0, 2);
            }
        }

        return $baseAmount + $taxAmount;
    }

    public function createPendingPayment(int $appointmentId, int $clientId, float $amount, string $currencyUnit): BookingPayment
    {
        // مبلغ را به ریال تبدیل کرده و در دیتابیس ذخیره می‌کنیم
        // GlobalPaymentService.startGateway() مبلغ را به ریال انتظار دارد
        // پس باید مبلغ ذخیره‌شده همان ریال باشد تا از تبدیل مضاعف جلوگیری شود
        $amountInRial = $amount;
        if (strtoupper($currencyUnit) === 'IRT') {
            $amountInRial = $amount * 10;
        }

        return BookingPayment::query()->create([
            'appointment_id' => $appointmentId,
            'client_id' => $clientId,
            'type' => 'booking',
            'amount' => $amountInRial,
            'currency_unit' => 'IRR', // Always store in IRR (Rial)
            'status' => BookingPayment::STATUS_PENDING,
        ]);
    }

    /**
     * Integrate with the global payment gateway.
     * Return array {payment_url?:string, gateway_ref?:string}
     * مبلغ payment->amount همیشه به ریال (IRR) در دیتابیس ذخیره شده،
     * پس باید مطمئن شویم GlobalPaymentService دوباره آن را تبدیل نمی‌کند.
     */
    public function startGateway(BookingPayment $payment, ?string $gateway = null): array
    {
        $settings = app(\Modules\Settings\Services\TenantSettingsService::class)->all();
        $defaultGateway = $gateway ?: ($settings['default_payment_gateway'] ?? null);

        if (!$defaultGateway) {
            Log::error('No payment gateway is configured.');
            return ['payment_url' => null, 'gateway_ref' => null];
        }

        try {
            $globalPaymentService = new GlobalPaymentService($defaultGateway);

            $appointment = $payment->appointment;
            $service = $appointment->service;
            $client = $appointment->client;

            $description = "پرداخت برای رزرو سرویس: " . $service->name;

            $callbackUrl = route('booking.payment.verify', [
                'gateway' => $defaultGateway,
                'payment' => $payment->id
            ]);

            // مبلغ payment->amount همیشه به ریال (IRR) ذخیره شده
            // برای جلوگیری از تبدیل مضاعف در GlobalPaymentService.getAmountInRials()
            // باید مطمئن شویم currency_unit را به‌عنوان IRR ارسال می‌کنیم.
            // چون GlobalPaymentService فقط وقتی currency="toman" باشد ضرب‌در-۱۰ می‌کند،
            // کافی است payment_currency را موقتاً روی 'rial' تنظیم کنیم.
            // بهترین راه: متد جداگانه‌ای با mAmount که از قبل به ریال است
            $result = $globalPaymentService->requestPaymentInRials(
                (int) $payment->amount, // دقیقاً به ریال - بدون تبدیل مجدد
                $description,
                $client->email,
                $client->phone,
                $callbackUrl
            );

            if ($result['success']) {
                $authority = (string) $result['authority'];
                $meta = array_merge($payment->meta ?? [], array_filter([
                    'gateway' => $defaultGateway,
                    'authority' => $authority,
                    'order_id' => isset($result['order_id']) ? (string) $result['order_id'] : null,
                ], static fn ($value) => $value !== null && $value !== ''));

                // Keep gateway_ref as the initiation authority so repeated
                // callbacks can always be matched against it; the settlement
                // reference is stored separately in transaction_ref.
                $payment->update([
                    'gateway_ref' => $authority,
                    'meta' => $meta,
                ]);

                return [
                    'payment_url' => $result['payment_url'],
                    'gateway_ref' => $authority,
                ];
            } else {
                Log::error('Gateway request failed', ['result' => $result]);
                return ['payment_url' => null, 'gateway_ref' => null];
            }
        } catch (\Modules\ResellerHub\App\Exceptions\KycRequiredException $e) {
            // Surface the KYC requirement instead of masking it as a gateway outage.
            throw $e;
        } catch (\Exception $e) {
            Log::error('Error starting gateway payment', ['exception' => $e->getMessage()]);
            return ['payment_url' => null, 'gateway_ref' => null];
        }
    }

    /**
     * Verify the payment response from the gateway.
     * All gateways share the same rules: authority match, idempotency for an
     * already-paid payment, amount validation in Rials, and cleanup on failure.
     */
    public function verifyGatewayPayment(BookingPayment $payment, string $gateway, array $requestData, AppointmentService $appointmentService): array
    {
        $gateway = strtolower(trim($gateway));
        $callback = GatewayCallback::parse($gateway, $requestData);
        $authority = $callback['authority'];

        if (!$authority) {
            return ['valid' => false, 'success' => false, 'message' => 'اطلاعات پرداخت معتبر نیست.'];
        }

        $meta = is_array($payment->meta) ? $payment->meta : [];
        $storedAuthority = trim((string) ($meta['authority'] ?? $payment->gateway_ref ?? ''));
        if ($storedAuthority !== '' && !GatewayCallback::authorityMatches($storedAuthority, $gateway, $requestData)) {
            return ['valid' => false, 'success' => false, 'message' => 'تراکنش نامعتبر است.'];
        }

        // Idempotency: a duplicate bank callback or a page refresh must land on
        // the success state instead of failing because the payment is settled.
        if ($payment->status === BookingPayment::STATUS_PAID) {
            return [
                'valid' => true,
                'success' => true,
                'already_paid' => true,
                'message' => 'پرداخت قبلاً با موفقیت انجام شده است.'
                    . ($payment->transaction_ref ? ' کد پیگیری: ' . $payment->transaction_ref : ''),
            ];
        }

        if ($callback['failed']) {
            return $this->failBookingPayment(
                $payment,
                BookingPayment::STATUS_CANCELLED,
                'پرداخت توسط کاربر لغو شد.',
                $appointmentService
            );
        }

        try {
            $globalPaymentService = new GlobalPaymentService($gateway);
            $dataToVerify = $this->buildVerifyPayload($gateway, $authority, $callback['status'], $requestData, $payment);

            // Booking amounts are stored in Rials; never convert them twice.
            $result = $globalPaymentService->verifyPayment($dataToVerify, true);

            if (!empty($result['success'])) {
                $expectedRials = (int) round((float) $payment->amount);
                $reportedRials = $result['amount_rials'] ?? null;

                if (!is_numeric($reportedRials)) {
                    Log::critical('[Booking][Payment] Gateway reported success without a verified amount', [
                        'payment_id' => $payment->id,
                        'gateway' => $gateway,
                    ]);

                    return $this->failBookingPayment($payment, BookingPayment::STATUS_FAILED, 'خطا در تایید مبلغ پرداخت.', $appointmentService);
                }

                if (abs((int) round((float) $reportedRials) - $expectedRials) > 1) {
                    Log::critical('[Booking][Payment] Amount mismatch during verification', [
                        'payment_id' => $payment->id,
                        'gateway' => $gateway,
                        'reported_rials' => (int) round((float) $reportedRials),
                        'expected_rials' => $expectedRials,
                    ]);

                    return $this->failBookingPayment($payment, BookingPayment::STATUS_FAILED, 'مبلغ پرداخت با مبلغ نوبت مطابقت ندارد.', $appointmentService);
                }

                $refId = (string) ($result['ref_id'] ?? '');
                $appointmentService->markPaymentPaid($payment->id, $refId !== '' ? $refId : null);
                $this->dispatchBookingPaymentConfirmed($payment->fresh());

                return [
                    'valid'   => true,
                    'success' => true,
                    'message' => 'پرداخت با موفقیت انجام شد و نوبت شما تایید شد. کد پیگیری: ' . $refId,
                ];
            }

            $errorCode = $result['code'] ?? null;
            if ($errorCode !== null && (int) $errorCode === -52) {
                // Transport failure: outcome is unknown. Keep the payment pending so a
                // retry/reconciliation can settle it; the timeout job cleans it up.
                Log::warning('[Booking][Payment] Gateway verification transport error', [
                    'payment_id' => $payment->id,
                    'gateway' => $gateway,
                    'message' => $result['message'] ?? null,
                ]);

                return [
                    'valid' => true,
                    'success' => false,
                    'retryable' => true,
                    'message' => 'خطا در سیستم تایید پرداخت.',
                ];
            }

            return $this->failBookingPayment(
                $payment,
                BookingPayment::STATUS_FAILED,
                'خطا در تایید پرداخت: ' . ($result['message'] ?? 'خطای ناشناخته'),
                $appointmentService
            );
        } catch (\Throwable $e) {
            Log::error('Payment verification failed for booking', [
                'payment_id' => $payment->id,
                'gateway' => $gateway,
                'exception' => $e->getMessage(),
            ]);

            return ['valid' => true, 'success' => false, 'retryable' => true, 'message' => 'خطا در سیستم تایید پرداخت.'];
        }
    }

    /**
     * Build the gateway-specific verify payload. Amount is always the Rial value.
     */
    protected function buildVerifyPayload(string $gateway, string $authority, ?string $status, array $requestData, BookingPayment $payment): array
    {
        if ($gateway === 'zibal') {
            return [
                'trackId' => $authority,
                'success' => 1,
                'Amount'  => $payment->amount,
            ];
        }

        if ($gateway === 'behpardakht') {
            return array_merge($requestData, [
                'RefId'  => $authority,
                'Amount' => $payment->amount,
            ]);
        }

        if ($gateway === 'sep' || $gateway === 'saman') {
            return array_merge($requestData, [
                'RefNum' => $requestData['RefNum'] ?? null,
                'Token'  => $requestData['Token'] ?? $authority,
                'Amount' => $payment->amount,
            ]);
        }

        return [
            'Authority' => $authority,
            'Status'    => $status,
            'Amount'    => $payment->amount,
        ];
    }

    /**
     * Mark the payment as failed/cancelled and release the slot immediately so
     * the capacity is not blocked until the timeout job runs.
     */
    protected function failBookingPayment(BookingPayment $payment, string $status, string $message, AppointmentService $appointmentService): array
    {
        if ($payment->status === BookingPayment::STATUS_PENDING) {
            $payment->update(['status' => $status]);
        }

        $appointmentService->releasePendingPaymentAppointment(
            (int) $payment->appointment_id,
            $status === BookingPayment::STATUS_CANCELLED ? 'پرداخت توسط کاربر لغو شد.' : 'پرداخت ناموفق بود.'
        );

        return ['valid' => true, 'success' => false, 'message' => $message];
    }

    /**
     * Notify the Accounting module (listener registered for "booking_payment_confirmed").
     * Failures are isolated so a misconfigured accounting setup never blocks a confirmed payment.
     */
    protected function dispatchBookingPaymentConfirmed(BookingPayment $payment): void
    {
        try {
            event('booking_payment_confirmed', [$payment]);
        } catch (\Throwable $e) {
            Log::warning('[Booking][Payment] Accounting hook failed', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
