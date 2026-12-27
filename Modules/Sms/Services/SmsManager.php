<?php

namespace Modules\Sms\Services;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\Sms\Entities\SmsGatewaySetting;
use Modules\Sms\Entities\SmsMessage;
use Modules\Sms\Services\Contracts\SmsSender;
use Modules\Sms\Services\Drivers\DriverInterface;
use Illuminate\Support\Str;

class SmsManager implements SmsSender
{
    protected Application $app;

    /**
     * @var array<string, DriverInterface>
     */
    protected array $drivers = [];

    public function __construct(Application $app)
    {
        $this->app = $app;
    }

    /**
     * گرفتن یک درایور مشخص
     */
    public function driver(?string $name = null): DriverInterface
    {
        $name = $name ?: $this->getActiveDriverName();

        if (! isset($this->drivers[$name])) {
            $this->drivers[$name] = $this->resolveDriver($name);
        }

        return $this->drivers[$name];
    }

    /**
     * Resolve the effective gateway settings: a tenant-specific row wins over
     * the global (tenant_id = null) row. TenantScope is bypassed on purpose:
     * the global row is the system default and must stay visible inside a
     * tenant context, otherwise a configured gateway silently falls back to
     * config('sms.default_driver').
     *
     * @return array{0: ?SmsGatewaySetting, 1: ?SmsGatewaySetting}
     */
    protected function gatewaySettingsFor(?string $driver = null): array
    {
        $tenantId = null;
        if (app()->bound(\App\Tenancy\TenantManager::class)) {
            $tenantId = app(\App\Tenancy\TenantManager::class)->getTenantId();
        }

        $tenantSetting = null;
        if ($tenantId) {
            $query = SmsGatewaySetting::query()
                ->withoutGlobalScopes()
                ->whereNull('user_id')
                ->where('tenant_id', $tenantId);
            if ($driver !== null) {
                $query->where('driver', $driver);
            }
            $tenantSetting = $query->orderByDesc('id')->first();
        }

        $globalQuery = SmsGatewaySetting::query()
            ->withoutGlobalScopes()
            ->whereNull('user_id')
            ->whereNull('tenant_id');
        if ($driver !== null) {
            $globalQuery->where('driver', $driver);
        }
        $globalSetting = $globalQuery->orderByDesc('id')->first();

        return [$tenantSetting, $globalSetting];
    }

    /**
     * تشخیص اسم درایور فعال (تنظیمات مستأجر مقدم بر تنظیمات سراسری است).
     */
    protected function getActiveDriverName(): string
    {
        [$tenantSetting, $globalSetting] = $this->gatewaySettingsFor();
        $setting = $tenantSetting ?? $globalSetting;

        if ($setting && $setting->driver) {
            return $setting->driver;
        }

        return $this->getDefaultDriver();
    }

    /**
     * اسم درایور پیش‌فرض از کانفیگ
     */
    public function getDefaultDriver(): string
    {
        return config('sms.default_driver', 'null');
    }

    /**
     * ساخت instance درایور + ادغام کانفیگ‌ها
     */
    protected function resolveDriver(string $name): DriverInterface
    {
        $drivers = config('sms.drivers', []);
        $class   = $drivers[$name] ?? null;

        if (! $class) {
            throw new \InvalidArgumentException("SMS driver [$name] is not defined.");
        }

        // ۱) کانفیگ پایه از فایل sms.php
        $config = config("sms.driver_config.$name", []);

        // ۲) دریافت تنظیمات از دیتابیس: سراسری و سپس مستأجر (مستأجر اولویت دارد)
        [$tenantSetting, $globalSetting] = $this->gatewaySettingsFor($name);

        foreach ([$globalSetting, $tenantSetting] as $setting) {
            if (! $setting) {
                continue;
            }

            $dbConfig = is_array($setting->config) ? $setting->config : [];

            if (! isset($dbConfig['sender']) && $setting->sender) {
                $dbConfig['sender'] = $setting->sender;
            }

            $config = array_merge($config, $dbConfig);
        }

        // Force check env if sender is missing
        if (empty($config['sender']) && $name === 'limosms') {
            $config['sender'] = env('LIMOSMS_SENDER');
        }

        Log::debug('[SmsManager] resolveDriver', [
            'driver'     => $name,
            'has_apiKey' => ! empty($config['api_key'] ?? null),
            'sender'     => $config['sender'] ?? 'NULL',
            'config_keys'=> array_keys($config),
        ]);

        return new $class($config);
    }


    /**
     * ساخت مدل پیامک از روی داده‌ها
     */
    protected function createMessageModel(
        string $driverName,
        string $to,
        ?string $body,
        array $options = []
    ): SmsMessage {
        $payload = [
            'to'           => $to,
            'from'         => $options['from'] ?? null,
            'message'      => $body,
            'type'         => $options['type'] ?? SmsMessage::TYPE_MANUAL,
            'channel'      => SmsMessage::CHANNEL_SMS,
            'status'       => SmsMessage::STATUS_PENDING,
            'driver'       => $driverName,
            'template_key' => $options['template_key'] ?? null,
            'params'       => $options['params'] ?? null,
            'related_type' => $options['related_type'] ?? null,
            'related_id'   => $options['related_id'] ?? null,
            'scheduled_at' => $options['scheduled_at'] ?? null,
            'created_by'   => $options['created_by'] ?? Auth::id(),
            'meta'         => $options['meta'] ?? [],
        ];

        return SmsMessage::createFromPayload($payload);
    }

    /**
     * ارسال پیامک متنی معمولی
     */
    public function sendText(string $to, string $message, array $options = []): SmsMessage
    {
        $driverName = $options['driver'] ?? $this->getActiveDriverName();
        $driver     = $this->driver($driverName);

        $sms = $this->createMessageModel($driverName, $to, $message, $options);

        if (empty($sms->scheduled_at) || $sms->scheduled_at <= now()) {
            $driver->sendText($sms);
        }

        return $sms;
    }

    /**
     * ارسال پیامک پترنی
     */
    public function sendPattern(string $to, string $patternKey, array $params = [], array $options = []): SmsMessage
    {
        $driverName = $options['driver'] ?? $this->getActiveDriverName();
        $driver     = $this->driver($driverName);

        $options['template_key'] = $patternKey;
        $options['params']       = $params;

        $sms = $this->createMessageModel($driverName, $to, null, $options);

        if (empty($sms->scheduled_at) || $sms->scheduled_at <= now()) {
            $driver->sendPattern($sms, $params);
        }

        return $sms;
    }


    public function sendOtp(string $to, string $context = 'login', array $options = []): SmsMessage
    {
        $driverName = $options['driver'] ?? $this->getActiveDriverName();
        $driver     = $this->driver($driverName);

        $otpLength = (int) ($options['otp_length'] ?? config('sms.otp.length', 5));
        $ttl       = (int) ($options['otp_ttl'] ?? config('sms.otp.ttl', 5));

        $code = (string) random_int(10 ** ($otpLength - 1), (10 ** $otpLength) - 1);

        $options['type'] = SmsMessage::TYPE_OTP;
        $options['meta'] = array_merge($options['meta'] ?? [], [
            'context'    => $context,
            'otp'        => $code,
            'ttl'        => $ttl,
            'expires_at' => now()->addMinutes($ttl)->toIso8601String(),
        ]);

        $otpPatternId = null;
        if ($context === 'login_client') {
            [$tenantSetting, $globalSetting] = $this->gatewaySettingsFor();
            $otpPatternId = data_get($tenantSetting ?? $globalSetting, 'config.client_otp_pattern');
        }

        $sms = $this->createMessageModel($driverName, $to, $code, $options);

        if (!empty($otpPatternId)) {
            $sms->template_key = (string) $otpPatternId;
            $sms->params = [$code];
            $sms->save();

            $driver->sendPattern($sms, [$code]);
            return $sms;
        }

        $driver->sendOtp($sms);
        return $sms;
    }
}
