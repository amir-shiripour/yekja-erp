<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Enums;

enum KycCapability: string
{
    case PaymentCardToCard = 'payment.card_to_card';
    case PaymentOnlineGateway = 'payment.online_gateway';
    case PaymentInstallment = 'payment.installment';
    case CustomDomain = 'tenant.custom_domain';
    case SmsBulk = 'sms.bulk';
    case ClientWallet = 'client.wallet';

    public function defaultTier(): KycTier
    {
        return match ($this) {
            self::PaymentCardToCard => KycTier::Basic,
            self::PaymentOnlineGateway => KycTier::Business,
            self::PaymentInstallment => KycTier::Business,
            self::CustomDomain => KycTier::Basic,
            self::SmsBulk => KycTier::Business,
            self::ClientWallet => KycTier::Business,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::PaymentCardToCard => 'کارت‌به‌کارت و انتقال بانکی',
            self::PaymentOnlineGateway => 'درگاه پرداخت اینترنتی',
            self::PaymentInstallment => 'پرداخت اقساطی',
            self::CustomDomain => 'اتصال دامنه اختصاصی',
            self::SmsBulk => 'ارسال پیامک انبوه / خدماتی',
            self::ClientWallet => 'کیف پول مشتریان',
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
