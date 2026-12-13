<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Enums;

enum KycCapability: string
{
    case PaymentCardToCard = 'payment.card_to_card';
    case PaymentOnlineGateway = 'payment.online_gateway';
    case PaymentInstallment = 'payment.installment';
    case PaymentPos = 'payment.pos';
    case PaymentCashOnDelivery = 'payment.cod';
    case CustomDomain = 'tenant.custom_domain';

    public function defaultTier(): KycTier
    {
        return match ($this) {
            self::PaymentCardToCard => KycTier::Basic,
            self::PaymentOnlineGateway => KycTier::Business,
            self::PaymentInstallment => KycTier::Business,
            self::PaymentPos => KycTier::Basic,
            self::PaymentCashOnDelivery => KycTier::Basic,
            self::CustomDomain => KycTier::Basic,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PaymentCardToCard => 'کارت‌به‌کارت و انتقال بانکی',
            self::PaymentOnlineGateway => 'درگاه پرداخت اینترنتی',
            self::PaymentInstallment => 'پرداخت اقساطی',
            self::PaymentPos => 'دستگاه POS (کارتخوان حضوری)',
            self::PaymentCashOnDelivery => 'پرداخت در محل',
            self::CustomDomain => 'اتصال دامنه اختصاصی',
        };
    }

    public static function defaultMatrix(): array
    {
        $matrix = [];
        foreach (self::cases() as $case) {
            $matrix[$case->value] = $case->defaultTier()->value;
        }

        return $matrix;
    }
}
