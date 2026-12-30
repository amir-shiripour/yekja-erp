<?php

declare(strict_types=1);

namespace Modules\Clients\App\Services;

use Modules\Clients\Entities\Client;
use Modules\Clients\Entities\ClientSetting;
use Modules\Sms\Services\SmsManager;

/**
 * Single source of truth for the client portal sign-in methods.
 *
 * The visitor always enters a mobile number first. Which methods may follow
 * depends only on the `auth.mode` setting (both | password | otp), SMS
 * availability and the state of the account:
 *  - a new number signs up through OTP (or the registration form when SMS is
 *    unavailable), never through a password-choice step;
 *  - an existing client with an owner-set password may choose between the
 *    enabled methods;
 *  - an existing client with a generated password can only use OTP, because
 *    they do not know the generated password yet.
 */
final class PortalAuthMethod
{
    public const OTP = 'otp';
    public const PASSWORD = 'password';

    public static function smsAvailable(): bool
    {
        return class_exists(SmsManager::class)
            && \Illuminate\Support\Facades\Schema::hasTable('sms_gateway_settings');
    }

    /**
     * Effective auth.mode, always collapsed to a supported value.
     */
    public static function mode(): string
    {
        if (!self::smsAvailable()) {
            return self::PASSWORD;
        }

        $mode = (string) ClientSetting::getValue('auth.mode', 'both');

        return in_array($mode, [self::PASSWORD, self::OTP, 'both'], true) ? $mode : 'both';
    }

    /**
     * Sign-up is open by default whenever OTP sign-in is available (mirrors the
     * CRM /login, where a new phone verifies a code then sets a profile). An
     * explicit `auth.register_enabled` value lets a tenant turn it off or on.
     */
    public static function registerEnabled(): bool
    {
        $value = ClientSetting::getValue('auth.register_enabled', null);

        if ($value !== null && $value !== '') {
            return filter_var($value, FILTER_VALIDATE_BOOLEAN);
        }

        return self::allowsOtp();
    }

    /**
     * Default (recommended) method when both are available.
     */
    public static function defaultMethod(): string
    {
        $default = (string) ClientSetting::getValue('auth.default', 'password');

        if (in_array($default, [self::OTP, self::PASSWORD], true)
            && in_array($default, self::enabledMethods(), true)) {
            return $default;
        }

        return self::enabledMethods()[0] ?? self::PASSWORD;
    }

    /**
     * Methods enabled by settings alone, in display order (OTP first).
     *
     * @return array<int, string>
     */
    public static function enabledMethods(): array
    {
        $mode = self::mode();
        $methods = [];

        if (($mode === 'both' || $mode === self::OTP) && self::smsAvailable()) {
            $methods[] = self::OTP;
        }

        if ($mode === 'both' || $mode === self::PASSWORD) {
            $methods[] = self::PASSWORD;
        }

        return $methods;
    }

    /**
     * Methods actually usable for a given client (or a new number when null).
     *
     * @return array<int, string>
     */
    public static function methodsFor(?Client $client): array
    {
        $enabled = self::enabledMethods();

        if ($client === null) {
            // Unregistered numbers only sign up: OTP when available, otherwise
            // the registration form. Password is never offered as a sign-in choice.
            return in_array(self::OTP, $enabled, true) && self::registerEnabled()
                ? [self::OTP]
                : (self::registerEnabled() ? [self::PASSWORD] : []);
        }

        if (in_array(self::PASSWORD, $enabled, true) && $client->password_generated) {
            $enabled = array_values(array_diff($enabled, [self::PASSWORD]));
        }

        return $enabled;
    }

    public static function allowsOtp(): bool
    {
        return in_array(self::OTP, self::enabledMethods(), true);
    }

    public static function allowsPassword(): bool
    {
        return in_array(self::PASSWORD, self::enabledMethods(), true);
    }
}
