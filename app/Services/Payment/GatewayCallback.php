<?php

declare(strict_types=1);

namespace App\Services\Payment;

/**
 * Normalises the callback payload of every supported Iranian gateway into a
 * single shape. Both the booking checkout and the package checkout use this
 * class so that authority extraction, failure detection and replay matching
 * behave identically for every gateway.
 */
final class GatewayCallback
{
    /**
     * Keys a gateway may use to echo the authority/token it was given at
     * payment initiation.
     *
     * @var array<int, string>
     */
    private const AUTHORITY_KEYS = [
        'Authority',
        'authority',
        'TrackId',
        'trackId',
        'RefId',
        'Token',
        'ResNum',
        'RefNum',
    ];

    /**
     * @param  array<string, mixed>  $payload
     * @return array{gateway: string, authority: ?string, status: ?string, failed: bool, reference: ?string}
     */
    public static function parse(?string $gateway, array $payload): array
    {
        $gateway = strtolower(trim((string) $gateway));

        $authority = null;
        $status = null;
        $reference = null;

        if ($gateway === 'zibal') {
            $authority = self::stringOrNull($payload['trackId'] ?? ($payload['trackid'] ?? null));
            $success = $payload['success'] ?? null;
            $status = ($success !== null && (string) $success === '1') ? 'OK' : 'NOK';
            $reference = $authority;
        } elseif ($gateway === 'behpardakht') {
            $authority = self::stringOrNull($payload['RefId'] ?? null);
            $resCode = (string) ($payload['ResCode'] ?? '-1');
            $status = ($resCode === '0' || $resCode === '00') ? 'OK' : 'NOK';
            $reference = self::stringOrNull($payload['SaleReferenceId'] ?? null);
        } elseif ($gateway === 'sep' || $gateway === 'saman') {
            $token = self::stringOrNull($payload['Token'] ?? null);
            $resNum = self::stringOrNull($payload['ResNum'] ?? null);
            $refNum = self::stringOrNull($payload['RefNum'] ?? null);
            $authority = $token ?: ($resNum ?: $refNum);
            $state = strtoupper((string) ($payload['State'] ?? ''));
            $sepStatus = isset($payload['Status']) ? (int) $payload['Status'] : -1;
            $status = ($state === 'OK' && $sepStatus === 2 && !empty($refNum)) ? 'OK' : 'NOK';
            $reference = $refNum;
        } else {
            // Zarinpal and any other gateway that follows Authority/Status.
            $authority = self::stringOrNull($payload['Authority'] ?? ($payload['authority'] ?? null));
            $rawStatus = $payload['Status'] ?? ($payload['status'] ?? null);
            $status = $rawStatus !== null ? strtoupper((string) $rawStatus) : null;
            $reference = $authority;
        }

        return [
            'gateway' => $gateway,
            'authority' => $authority,
            'status' => $status,
            'failed' => $status === 'NOK',
            'reference' => $reference,
        ];
    }

    /**
     * Every non-empty authority-like value carried by the callback.
     *
     * @param  array<string, mixed>  $payload
     * @return array<int, string>
     */
    public static function authorityCandidates(?string $gateway, array $payload): array
    {
        $candidates = [];

        foreach (self::AUTHORITY_KEYS as $key) {
            if (array_key_exists($key, $payload)) {
                $value = self::stringOrNull($payload[$key]);
                if ($value !== null) {
                    $candidates[] = $value;
                }
            }
        }

        return array_values(array_unique($candidates));
    }

    /**
     * Check whether the stored authority matches any value carried by the
     * callback. When nothing was stored (legacy rows) the callback is accepted
     * so the gateway verification step remains the source of truth.
     *
     * @param  array<string, mixed>  $payload
     */
    public static function authorityMatches(?string $storedAuthority, ?string $gateway, array $payload): bool
    {
        $stored = self::stringOrNull($storedAuthority);

        if ($stored === null) {
            return true;
        }

        return in_array($stored, self::authorityCandidates($gateway, $payload), true);
    }

    private static function stringOrNull(mixed $value): ?string
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }
}
