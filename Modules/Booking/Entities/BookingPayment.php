<?php

namespace Modules\Booking\Entities;

use Modules\Clients\Entities\Client;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingPayment extends Model
{
    protected $table = 'booking_payments';

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_PAID = 'PAID';
    public const STATUS_FAILED = 'FAILED';
    public const STATUS_REFUNDED = 'REFUNDED';
    public const STATUS_CANCELLED = 'CANCELLED';
    public const STATUS_CANCELED = 'CANCELLED';

    protected $fillable = [
        'tenant_id',
        'appointment_id',
        'client_id',
        'type',
        'amount',
        'currency_unit',
        'status',
        'gateway_ref',
        'transaction_ref',
        'notes',
        'meta',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'meta' => 'array',
        'paid_at' => 'datetime',
    ];

    /**
     * Whitelist of supported online gateway keys -> human-readable Persian name.
     * Only these fixed labels are ever rendered (never raw DB/user strings).
     */
    public const GATEWAY_LABELS = [
        'zarinpal' => 'زرین‌پال',
        'zibal' => 'زیبال',
        'payping' => 'پی‌پینگ',
        'idpay' => 'آیدی‌پی',
        'sadad' => 'سداد (بانک ملی)',
        'mellat' => 'به‌پرداخت (بانک ملت)',
        'behpardakht' => 'به‌پرداخت (بانک ملت)',
        'saman' => 'سامان کیش (سپ)',
        'sep' => 'سامان کیش (سپ)',
        'parsian' => 'پارسارگاد / پارسیان',
    ];

    /**
     * Whitelist of manual/offline payment method keys -> Persian label.
     */
    public const METHOD_LABELS = [
        'online' => 'پرداخت آنلاین',
        'transfer' => 'انتقال بانکی (کارت به کارت / شبا)',
        'pos' => 'دستگاه کارتخوان (POS)',
        'installment' => 'پرداخت اقساطی / چک',
        'cod' => 'پرداخت در محل (نقدی)',
        'cash' => 'پرداخت نقدی / حضوری',
        'cheque' => 'چک / حواله',
        'wallet' => 'کیف پول',
        'manual' => 'ثبت دستی (ادمین)',
    ];

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    /**
     * The gateway key recorded at payment initiation by PaymentService::startGateway().
     */
    public function gatewayKey(): ?string
    {
        $meta = is_array($this->meta) ? $this->meta : [];
        $key = strtolower(trim((string)($meta['gateway'] ?? '')));

        if ($key !== '' && isset(self::GATEWAY_LABELS[$key])) {
            return $key;
        }

        return null;
    }

    /**
     * Single source of truth for the human-readable payment method / gateway label
     * shown in every portal and admin theme.
     *
     * Booking payments never had a `mode` column; the old views matched on the
     * non-existent `$payment->mode` and therefore always rendered "ثبت نشده"
     * (unknown) even after a successful online gateway payment. The real method
     * lives in `type` and the gateway key in `meta['gateway']`.
     *
     * Only whitelisted labels are returned — raw DB strings are never echoed.
     */
    public function paymentMethodLabel(): string
    {
        $meta = is_array($this->meta) ? $this->meta : [];
        $type = strtolower(trim((string)$this->type));
        $gatewayKey = $this->gatewayKey();

        // 1. Online gateway: prefer the exact gateway recorded at initiation.
        if ($gatewayKey !== null) {
            return 'درگاه پرداخت ' . self::GATEWAY_LABELS[$gatewayKey];
        }

        // 2. `type` may itself be a gateway key (legacy rows or seeded payments).
        if (isset(self::GATEWAY_LABELS[$type])) {
            return 'درگاه پرداخت ' . self::GATEWAY_LABELS[$type];
        }

        // 3. Manual / offline methods recorded via the portal or admin panel.
        if (isset(self::METHOD_LABELS[$type])) {
            $label = self::METHOD_LABELS[$type];
            $subLabel = trim((string)($meta['sub_item_label'] ?? ''));

            if ($subLabel !== '' && in_array($type, ['transfer', 'pos', 'installment'], true)) {
                return $label . ' (' . $subLabel . ')';
            }

            return $label;
        }

        // 4. Online payment with a bank authority/ref but no recorded gateway key.
        if (!empty($this->gateway_ref) || !empty($this->transaction_ref) || !empty($meta['authority'])) {
            return 'درگاه پرداخت آنلاین';
        }

        return 'ثبت نشده';
    }
}
