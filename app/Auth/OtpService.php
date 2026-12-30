<?php

namespace App\Auth;

use App\Support\MobileNumber;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Modules\Sms\Entities\SmsOtp;
use Throwable;

/**
 * The one OTP pipeline of the platform.
 *
 * Contract:
 *  - Codes are random, never stored in plain text.
 *  - A code lives 5 minutes and can be used once.
 *  - Five wrong tries burn the code.
 *  - A resend needs a 60 second gap, plus hourly caps per number and per IP.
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
    public const MAX_PER_PHONE_PER_HOUR = 5;
    public const MAX_PER_IP_PER_HOUR = 30;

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

        $ipKey = 'otp-send-ip:' . (request()?->ip() ?? 'cli');

        if (RateLimiter::tooManyAttempts($ipKey, $this->maxPerIpPerHour())) {
            return [
                'ok' => false,
                'message' => 'تعداد درخواست کد تایید بیش از حد مجاز است. لطفاً کمی بعد دوباره تلاش کنید.',
                'retry_after' => RateLimiter::availableIn($ipKey),
            ];
        }

        $recentForPhone = SmsOtp::query()
            ->where('phone', $mobile)
            ->where('context', $context)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($recentForPhone >= $this->maxPerPhonePerHour()) {
            return [
                'ok' => false,
                'message' => 'برای این شماره تعداد ارسال کد بیش از حد مجاز است. لطفاً بعداً تلاش کنید.',
            ];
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

        $otp = SmsOtp::create([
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

        $delivered = $this->deliver($mobile, $code);

        if (!$delivered) {
            if (!app()->environment('local', 'testing')) {
                $otp->delete();

                return ['ok' => false, 'message' => 'ارسال کد تایید ناموفق بود. لطفاً دوباره تلاش کنید.'];
            }

            // Local work shows the code on screen, so a missing gateway must
            // not block development.
            Log::warning('[auth] OTP delivery failed in local environment; code stays valid.', [
                'phone' => MobileNumber::mask($mobile),
            ]);
        }

        RateLimiter::hit($ipKey, 3600);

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

        return DB::transaction(function () use ($mobile, $code, $context) {
            $otp = SmsOtp::query()
                ->where('phone', $mobile)
                ->where('context', $context)
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (!$otp || $otp->isUsed() || $otp->isExpired()) {
                return ['ok' => false, 'message' => 'کد تایید نادرست یا منقضی شده است.'];
            }

            $meta = is_array($otp->meta) ? $otp->meta : [];
            $attempts = (int) ($meta['attempts'] ?? 0);

            if ($attempts >= $this->maxAttempts()) {
                return ['ok' => false, 'message' => 'تعداد تلاش بیش از حد مجاز است. کد جدید بگیرید.'];
            }

            if (!Hash::check($code, $otp->code)) {
                $meta['attempts'] = $attempts + 1;
                $otp->forceFill(['meta' => $meta])->save();

                return ['ok' => false, 'message' => 'کد تایید نادرست یا منقضی شده است.'];
            }

            $otp->forceFill(['used_at' => now()])->save();

            return ['ok' => true, 'message' => 'کد تایید شد.'];
        });
    }

    protected function randomCode(): string
    {
        $length = $this->codeLength();

        return (string) random_int(10 ** ($length - 1), (10 ** $length) - 1);
    }

    /** Settings screen value, clamped to the range offered in the UI. */
    public function codeLength(): int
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

    /** Wrong tries allowed for one code before it is burnt. */
    public function maxAttempts(): int
    {
        return $this->settingInt('auth_otp_max_attempts', self::MAX_ATTEMPTS, 1, 10);
    }

    /** Codes allowed per mobile number each hour. */
    public function maxPerPhonePerHour(): int
    {
        return $this->settingInt('auth_otp_max_per_phone_hour', self::MAX_PER_PHONE_PER_HOUR, 1, 50);
    }

    /** Codes allowed per IP address each hour. */
    public function maxPerIpPerHour(): int
    {
        return $this->settingInt('auth_otp_max_per_ip_hour', self::MAX_PER_IP_PER_HOUR, 1, 500);
    }

    /** Time the visitor has to finish the profile form after a verified code. */
    public function verificationWindowSeconds(): int
    {
        return $this->ttlMinutes() * 60;
    }

    protected function settingInt(string $key, int $default, int $min, int $max): int
    {
        if (!function_exists('get_setting')) {
            return $default;
        }

        $value = (int) get_setting($key, (string) $default);

        return max($min, min($max, $value ?: $default));
    }

    /**
     * Send the code through the SMS module. Returns false when the gateway is
     * missing or reports a failed message, so the caller can tell the visitor.
     */
    protected function deliver(string $mobile, string $code): bool
    {
        // On localhost (and in automated tests) no real SMS gateway is used:
        // a random code is generated, shown on screen as dev_hint and accepted
        // by verify(). Skipping the gateway also avoids its network timeout.
        if (app()->runningUnitTests() || app()->environment('local')) {
            return true;
        }

        $managerClass = \Modules\Sms\Services\SmsManager::class;

        if (!class_exists($managerClass) || !app()->bound($managerClass)) {
            Log::error('[auth] OTP delivery skipped: SMS manager is not available.');

            return false;
        }

        try {
            $sms = app($managerClass);
            $message = "کد تایید ورود یا ثبت‌نام شما: {$code}";
            $pattern = function_exists('get_setting') ? get_setting('auth_sms_pattern', '') : '';

            $result = !empty($pattern)
                ? $sms->sendPattern($mobile, (string) $pattern, [$code])
                : $sms->sendText($mobile, $message);

            $failedStatus = \Modules\Sms\Entities\SmsMessage::STATUS_FAILED;

            if (isset($result->status) && $result->status === $failedStatus) {
                Log::error('[auth] OTP delivery failed by gateway', [
                    'phone' => MobileNumber::mask($mobile),
                    'error' => $result->error ?? null,
                ]);

                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::error('[auth] OTP delivery failed', [
                'phone' => MobileNumber::mask($mobile),
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
