<?php

namespace App\Auth;

use App\Support\MobileNumber;

/**
 * Single source of truth for deciding which sign-in method applies to an identifier.
 *
 * Contract: a mobile number is an OTP identity, an e-mail address is a password
 * identity. A phone number must NEVER be routed to the password form: workspace
 * and sub-account admins are provisioned with a random password they were never
 * shown, so asking them for a password strands them at the login screen.
 */
final class AuthMethod
{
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

    /**
     * Whether this identifier must sign in via OTP (never the password form).
     */
    public static function requiresOtp(string $identifier): bool
    {
        return self::smsEnabled() && self::isMobile($identifier);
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
