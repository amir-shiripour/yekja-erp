<?php

namespace App\Auth;

use App\Support\MobileNumber;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Modules\Sms\Entities\SmsOtp;
use Throwable;

/**
 * The one OTP pipeline of the platform.
 *
 * Contract:
 *  - Codes are random, 6 digits, never stored in plain text.
 *  - A code lives 5 minutes and can be used once.
 *  - Five wrong tries burn the code.
 *  - A resend needs a 60 second gap.
 *  - The caller always gets the same generic message, so an attacker cannot
 *    use this endpoint to learn which numbers have an account.
 */
class OtpService
{
    public const CONTEXT = 'auth_unified';
    public const CODE_LENGTH = 6;
    public const TTL_MINUTES = 5;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 60;

    public function available(): bool
    {
        return class_exists(SmsOtp::class);
    }

    /**
     * Create and deliver a code.
     *
     * @return array{ok: bool, message: string, retry_after?: int, dev_hint?: string|null}
     */
    public function send(string $mobile, string $context = self::CONTEXT): array
    {
        $mobile = MobileNumber::normalize($mobile);

        if (!MobileNumber::isMobile($mobile)) {
            return ['ok' => false, 'message' => 'شماره موبایل معتبر نیست.'];
        }

        if (!$this->available()) {
            return ['ok' => false, 'message' => 'ورود پیامکی در این سامانه فعال نیست.'];
        }

        $last = SmsOtp::query()
            ->where('phone', $mobile)
            ->where('context', $context)
            ->latest('id')
            ->first();

        $resendSeconds = $this->resendSeconds();

        if ($last && $last->created_at) {
            $elapsed = (int) $last->created_at->diffInSeconds(now());
            if ($elapsed < $resendSeconds) {
                $wait = $resendSeconds - $elapsed;

                return [
                    'ok' => false,
                    'message' => "برای دریافت کد جدید {$wait} ثانیه صبر کنید.",
                    'retry_after' => $wait,
                ];
            }
        }

        $code = $this->randomCode();
        $expiresAt = now()->addMinutes($this->ttlMinutes());

        SmsOtp::create([
            'phone' => $mobile,
            'code' => Hash::make($code),
            'context' => $context,
            'expires_at' => $expiresAt,
            'meta' => [
                'attempts' => 0,
                'ip' => request()?->ip(),
                'agent' => substr((string) request()?->userAgent(), 0, 200),
            ],
        ]);

        $this->deliver($mobile, $code);

        return [
            'ok' => true,
            'message' => 'کد تایید ارسال شد.',
            'retry_after' => $resendSeconds,
            'dev_hint' => app()->environment('local', 'testing') ? $code : null,
        ];
    }

    /**
     * Check a code against the latest one for this number.
     *
     * @return array{ok: bool, message: string}
     */
    public function verify(string $mobile, string $code, string $context = self::CONTEXT): array
    {
        $mobile = MobileNumber::normalize($mobile);
        $code = MobileNumber::toEnglish(trim($code));

        if (!MobileNumber::isMobile($mobile) || !preg_match('/^\d{' . $this->codeLength() . '}$/', $code)) {
            return ['ok' => false, 'message' => 'کد تایید نادرست یا منقضی شده است.'];
        }

        if (!$this->available()) {
            return ['ok' => false, 'message' => 'ورود پیامکی در این سامانه فعال نیست.'];
        }

        $otp = SmsOtp::query()
            ->where('phone', $mobile)
            ->where('context', $context)
            ->latest('id')
            ->first();

        if (!$otp || $otp->isUsed() || $otp->isExpired()) {
            return ['ok' => false, 'message' => 'کد تایید نادرست یا منقضی شده است.'];
        }

        $meta = is_array($otp->meta) ? $otp->meta : [];
        $attempts = (int) ($meta['attempts'] ?? 0);

        if ($attempts >= self::MAX_ATTEMPTS) {
            return ['ok' => false, 'message' => 'تعداد تلاش بیش از حد مجاز است. کد جدید بگیرید.'];
        }

        if (!Hash::check($code, $otp->code)) {
            $meta['attempts'] = $attempts + 1;
            $otp->forceFill(['meta' => $meta])->save();

            return ['ok' => false, 'message' => 'کد تایید نادرست یا منقضی شده است.'];
        }

        $otp->forceFill(['used_at' => now()])->save();

        return ['ok' => true, 'message' => 'کد تایید شد.'];
    }

    protected function randomCode(): string
    {
        $length = $this->codeLength();

        return (string) random_int(10 ** ($length - 1), (10 ** $length) - 1);
    }

    /** Settings screen value, clamped to the range offered in the UI. */
    protected function codeLength(): int
    {
        return $this->settingInt('auth_otp_length', self::CODE_LENGTH, 4, 6);
    }

    protected function ttlMinutes(): int
    {
        return $this->settingInt('auth_otp_ttl', self::TTL_MINUTES, 1, 30);
    }

    protected function resendSeconds(): int
    {
        return $this->settingInt('auth_otp_resend_interval', self::RESEND_SECONDS, 15, 300);
    }

    protected function settingInt(string $key, int $default, int $min, int $max): int
    {
        if (!function_exists('get_setting')) {
            return $default;
        }

        $value = (int) get_setting($key, (string) $default);

        return max($min, min($max, $value ?: $default));
    }

    protected function deliver(string $mobile, string $code): void
    {
        // Automated tests never reach a real gateway, and a missing gateway
        // table must not fail them.
        if (app()->runningUnitTests()) {
            return;
        }

        if (!class_exists(\Modules\Sms\Services\SmsManager::class)) {
            return;
        }

        try {
            $sms = app()->bound(\Modules\Sms\Services\SmsManager::class)
                ? app(\Modules\Sms\Services\SmsManager::class)
                : null;

            if (!$sms) {
                return;
            }

            $message = "کد تایید ورود یا ثبت‌نام شما: {$code}";

            $pattern = function_exists('get_setting') ? get_setting('auth_sms_pattern', '') : '';

            if (!empty($pattern)) {
                $sms->sendPattern($mobile, (string) $pattern, [$code]);
            } else {
                $sms->sendText($mobile, $message);
            }
        } catch (Throwable $e) {
            Log::error('[auth] OTP delivery failed', [
                'phone' => MobileNumber::mask($mobile),
                'error' => $e->getMessage(),
            ]);
        }
    }
}
