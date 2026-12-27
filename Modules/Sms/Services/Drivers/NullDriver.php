<?php

namespace Modules\Sms\Services\Drivers;

use Illuminate\Support\Facades\Log;
use Modules\Sms\Entities\SmsMessage;

class NullDriver implements DriverInterface
{
    protected array $config;

    public function __construct(array $config = [])
    {
        $this->config = $config;
    }

    /**
     * OTP codes and message bodies may contain secrets; never write them in
     * clear text to the application log, even in the null/debug driver.
     */
    protected function maskSecrets(string $value): string
    {
        return preg_replace('/\d{4,8}/', '*****', $value) ?? '*****';
    }

    public function sendText(SmsMessage $message): void
    {
        Log::info('[SMS-NULL] sendText', [
            'to'      => $message->to,
            'message' => $this->maskSecrets((string) $message->message),
            'id'      => $message->id,
        ]);

        $message->markAsSent('null', ['debug' => true]);
    }

    public function sendPattern(SmsMessage $message, array $params = []): void
    {
        Log::info('[SMS-NULL] sendPattern', [
            'to'      => $message->to,
            'pattern' => $message->template_key,
            'params'  => array_map(fn ($p) => is_string($p) ? $this->maskSecrets($p) : $p, $params),
            'id'      => $message->id,
        ]);

        $message->markAsSent('null', ['debug' => true]);
    }

    public function sendOtp(SmsMessage $message): void
    {
        Log::info('[SMS-NULL] sendOtp', [
            'to'   => $message->to,
            'code' => '*****',
            'id'   => $message->id,
        ]);

        $message->markAsSent('null', ['debug' => true]);
    }

    public function fetchBalance(): ?array
    {
        return [
            'driver'  => 'null',
            'balance' => null,
            'meta'    => ['debug' => true],
        ];
    }
}
