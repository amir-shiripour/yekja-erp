<?php

namespace Modules\Booking\Services;

use Illuminate\Http\Request;
use Modules\Clients\Entities\ClientSetting;

/**
 * Stores the phone number a guest verified by OTP on the public booking page.
 * The verification expires after a short time so an old session cannot be
 * used to create an account or finish a booking later.
 */
class GuestVerificationSession
{
    public const SESSION_PHONE = 'booking_verified_phone';
    public const SESSION_AT = 'booking_verified_at';
    public const TTL_MINUTES = 15;

    public function mark(Request $request, string $phone): void
    {
        // Rotate the session ID when a phone is verified to prevent session fixation
        // (OWASP ASVS 7.2.4). Use migrate() rather than regenerate() so the CSRF token
        // already embedded in the rendered booking form stays valid for the final submit.
        $request->session()->migrate(true);

        $request->session()->put(self::SESSION_PHONE, $phone);
        $request->session()->put(self::SESSION_AT, now()->timestamp);
    }

    public function phone(Request $request): ?string
    {
        $phone = (string) $request->session()->get(self::SESSION_PHONE, '');
        $verifiedAt = (int) $request->session()->get(self::SESSION_AT, 0);

        if ($phone === '' || $verifiedAt <= 0) {
            return null;
        }

        if ($verifiedAt < now()->subMinutes($this->ttlMinutes())->timestamp) {
            $this->forget($request);

            return null;
        }

        return $phone;
    }

    public function forget(Request $request): void
    {
        $request->session()->forget([self::SESSION_PHONE, self::SESSION_AT]);
    }

    /**
     * Keep the verified-phone window aligned with the configured OTP lifetime,
     * bounded between 5 and 15 minutes so it never outlives the OTP by much
     * nor becomes too short for the guest to finish the booking form.
     */
    private function ttlMinutes(): int
    {
        $configured = (int) ClientSetting::getValue('auth.otp_ttl', 5);

        return max(5, min(self::TTL_MINUTES, $configured > 0 ? $configured : 5));
    }
}
