<?php

declare(strict_types=1);

namespace Tests\Unit;

use Modules\Booking\Entities\BookingPayment;
use PHPUnit\Framework\TestCase;

/**
 * The portal and admin themes must always display the real payment method /
 * gateway for an appointment paid through an online gateway, never "unknown".
 *
 * Booking payments have no `mode` column; the method lives in `type` and the
 * gateway key in `meta['gateway']`. Only whitelisted labels may be rendered.
 */
class BookingPaymentLabelTest extends TestCase
{
    private function payment(array $attributes): BookingPayment
    {
        return new BookingPayment($attributes);
    }

    public function test_online_gateway_payment_from_meta_shows_exact_gateway(): void
    {
        $payment = $this->payment([
            'type' => 'booking',
            'status' => BookingPayment::STATUS_PAID,
            'gateway_ref' => 'AUTH-1',
            'meta' => ['gateway' => 'zarinpal', 'authority' => 'AUTH-1'],
        ]);

        $this->assertSame('zarinpal', $payment->gatewayKey());
        $this->assertSame('درگاه پرداخت زرین‌پال', $payment->paymentMethodLabel());
    }

    public function test_all_supported_gateways_resolve(): void
    {
        foreach (BookingPayment::GATEWAY_LABELS as $key => $label) {
            $payment = $this->payment([
                'type' => 'booking',
                'meta' => ['gateway' => $key],
            ]);

            $this->assertSame($key, $payment->gatewayKey(), "Gateway key {$key} should be recognized");
            $this->assertSame('درگاه پرداخت ' . $label, $payment->paymentMethodLabel());
        }
    }

    public function test_legacy_row_with_gateway_key_in_type_resolves(): void
    {
        $payment = $this->payment([
            'type' => 'zibal',
            'status' => BookingPayment::STATUS_PAID,
            'meta' => null,
        ]);

        $this->assertNull($payment->gatewayKey());
        $this->assertSame('درگاه پرداخت زیبال', $payment->paymentMethodLabel());
    }

    public function test_online_payment_with_reference_but_no_gateway_key_uses_generic_label(): void
    {
        $payment = $this->payment([
            'type' => 'booking',
            'status' => BookingPayment::STATUS_PAID,
            'transaction_ref' => 'REF-9',
            'meta' => null,
        ]);

        $this->assertSame('درگاه پرداخت آنلاین', $payment->paymentMethodLabel());
    }

    public function test_manual_methods_resolve_with_optional_sub_item_label(): void
    {
        $transfer = $this->payment([
            'type' => 'transfer',
            'meta' => ['sub_item' => 'acc_1', 'sub_item_label' => 'بانک ملت - 1234'],
        ]);
        $this->assertSame('انتقال بانکی (کارت به کارت / شبا) (بانک ملت - 1234)', $transfer->paymentMethodLabel());

        $cod = $this->payment(['type' => 'cod', 'meta' => null]);
        $this->assertSame('پرداخت در محل (نقدی)', $cod->paymentMethodLabel());
    }

    public function test_unknown_or_injected_values_never_leak_raw_strings(): void
    {
        $injected = $this->payment([
            'type' => 'booking',
            'meta' => ['gateway' => '<script>alert(1)</script>'],
        ]);
        $this->assertNull($injected->gatewayKey());
        $this->assertSame('ثبت نشده', $injected->paymentMethodLabel());

        $unknownType = $this->payment(['type' => 'some-raw-type', 'meta' => null]);
        $this->assertSame('ثبت نشده', $unknownType->paymentMethodLabel());
    }
}
