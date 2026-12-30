<?php

namespace App\Auth;

use App\Support\MobileNumber;

/**
 * Single source of truth for deciding which sign-in methods apply to an identifier.
 *
 * Contract:
 *  - The `auth_channel` setting selects the first-step identifier: `mobile`
 *    (default for every tenant), `email`, or `both` (either identifier accepted
 *    in the same step). It is independent of the SMS-vs-password switches below.
 *  - Mobile: a mobile number can sign in with an OTP code (when SMS is enabled)
 *    and with a password (when passwords are enabled). When both are available
 *    the visitor chooses the method; when only one is available that method is
 *    used directly.
 *  - E-mail: an e-mail address always signs in with a password; OTP and the
 *    method choice do not apply to it.
 *  - Accounts provisioned with a generated password (`password_generated`) can
 *    never sign in with a password until the owner sets one in the profile.
 */
final class AuthMethod
{
    public const OTP = 'otp';
    public const PASSWORD = 'password';
    public const CHANNEL_MOBILE = 'mobile';
    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_BOTH = 'both';

    public static function channel(): string
    {
        $value = function_exists('get_setting')
            ? (string) get_setting('auth_channel', self::CHANNEL_MOBILE)
            : self::CHANNEL_MOBILE;

        return in_array($value, [self::CHANNEL_MOBILE, self::CHANNEL_EMAIL, self::CHANNEL_BOTH], true)
            ? $value
            : self::CHANNEL_MOBILE;
    }

    /** E-mail-only channel: no mobile identifiers and no OTP. */
    public static function emailChannel(): bool
    {
        return self::channel() === self::CHANNEL_EMAIL;
    }

    public static function mobileChannel(): bool
    {
        return self::channel() === self::CHANNEL_MOBILE;
    }

    /** Whether e-mail addresses may be used in the first step (email | both). */
    public static function allowsEmailLogin(): bool
    {
        return self::channel() !== self::CHANNEL_MOBILE;
    }

    /** Whether mobile numbers may be used in the first step (mobile | both). */
    public static function allowsMobileLogin(): bool
    {
        return self::channel() !== self::CHANNEL_EMAIL;
    }

    public static function smsEnabled(): bool
    {
        if (! class_exists(\Modules\Sms\Entities\SmsOtp::class)) {
            return false;
        }

        return self::flag('auth_sms_enabled', false);
    }

    public static function passwordEnabled(): bool
    {
        return self::flag('auth_password_enabled', true);
    }

    public static function isMobile(string $identifier): bool
    {
        return MobileNumber::isMobile(MobileNumber::normalize($identifier));
    }

    public static function isEmail(string $identifier): bool
    {
        return filter_var(trim($identifier), FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Sign-in methods available for this identifier, in display order.
     *
     * @return array<int, string>
     */
    public static function availableMethods(string $identifier): array
    {
        $methods = [];

        if (self::allowsOtp($identifier)) {
            $methods[] = self::OTP;
        }

        if (self::allowsPassword($identifier)) {
            $methods[] = self::PASSWORD;
        }

        return $methods;
    }

    public static function allowsOtp(string $identifier): bool
    {
        return self::allowsMobileLogin() && self::smsEnabled() && self::isMobile($identifier);
    }

    public static function allowsPassword(string $identifier): bool
    {
        if (! self::passwordEnabled()) {
            return false;
        }

        if (self::isEmail($identifier)) {
            return self::allowsEmailLogin();
        }

        return self::allowsMobileLogin() && self::isMobile($identifier);
    }

    /**
     * The visitor must pick between OTP and password (mobile number, both enabled).
     */
    public static function choiceRequired(string $identifier): bool
    {
        return self::allowsOtp($identifier) && self::allowsPassword($identifier);
    }

    /**
     * Whether this identifier can ONLY sign in via OTP: a mobile number with SMS
     * enabled while passwords are switched off platform-wide.
     */
    public static function requiresOtp(string $identifier): bool
    {
        return self::allowsOtp($identifier) && ! self::allowsPassword($identifier);
    }

    protected static function flag(string $key, bool $default): bool
    {
        if (! function_exists('get_setting')) {
            return $default;
        }

        $value = get_setting($key, $default ? '1' : '0');

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
