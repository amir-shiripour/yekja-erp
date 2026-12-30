<?php

namespace Modules\ContractForge\Support;

enum SigningMode: string
{
    case Inherit = 'inherit';
    case Simple = 'simple';
    case Strict = 'strict';
    case Custom = 'custom';

    public function label(): string
    {
        return match ($this) {
            self::Inherit => 'پیش‌فرض سامانه',
            self::Simple => 'ساده (فقط چک‌باکس)',
            self::Strict => 'استاندارد / KYC (چک‌باکس + امضا + OTP)',
            self::Custom => 'سفارشی',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::Inherit => 'پیش‌فرض سامانه',
            self::Simple => 'ساده',
            self::Strict => 'استاندارد / KYC',
            self::Custom => 'سفارشی',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Inherit => 'همان تنظیمات امضای پیش‌فرض سامانه اعمال می‌شود.',
            self::Simple => 'فقط کاربر باید مفاد قرارداد را بخواند و تیک تأیید بزند.',
            self::Strict => 'چک‌باکس مطالعه + امضای دستی + کد پیامکی OTP، مناسب احراز هویت.',
            self::Custom => 'روش‌ها و پارامترهای امضا را برای همین قالب جدا تنظیم کنید.',
        };
    }

    public function badgeVariant(): string
    {
        return match ($this) {
            self::Inherit => 'slate',
            self::Simple => 'sky',
            self::Strict => 'amber',
            self::Custom => 'purple',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Detect the stored signing mode from a template signing_config payload.
     * Older templates stored a full config with OTP parameters; those are
     * treated as Custom so their explicit values are preserved on edit.
     */
    public static function fromConfig(?array $config): self
    {
        if (! is_array($config) || $config === []) {
            return self::Inherit;
        }

        $cbRequired = filter_var($config['checkbox_required'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $handEnabled = filter_var($config['hand_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $handRequired = filter_var($config['hand_required'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $otpEnabled = filter_var($config['otp_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $otpRequired = filter_var($config['otp_required'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($cbRequired && ! $handEnabled && ! $handRequired && ! $otpEnabled && ! $otpRequired) {
            return self::Simple;
        }

        $otpKeys = [
            'otp_pattern_id',
            'otp_message_template',
            'otp_length',
            'otp_ttl',
            'otp_cooldown',
            'otp_max_resends',
            'otp_max_attempts',
        ];
        $hasOtpOverrides = false;
        foreach ($otpKeys as $key) {
            if (! array_key_exists($key, $config)) {
                continue;
            }

            $value = $config[$key];
            if ($value !== null && trim((string) $value) !== '') {
                $hasOtpOverrides = true;
                break;
            }
        }

        if ($cbRequired && $handEnabled && $handRequired && $otpEnabled && $otpRequired && ! $hasOtpOverrides) {
            return self::Strict;
        }

        return self::Custom;
    }
}
