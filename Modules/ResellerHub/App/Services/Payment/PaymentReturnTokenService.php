<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Services\Payment;

use App\Models\User;
use App\Tenancy\Scopes\TenantUserScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\ResellerHub\App\Models\ResellerInvoice;

/**
 * One-time ticket that lets the browser that started a checkout prove it is
 * the same buyer when the bank sends it back to the callback.
 *
 * Bank callbacks are cross-site requests (and some banks answer with a POST),
 * so the central session cookie may not be sent at all. The ticket replaces
 * "trust the callback" with "prove this browser owns the payment attempt":
 *  - random 256-bit token, only its SHA-256 hash is used as cache key
 *  - bound to the invoice, the buyer, the browser user-agent and the IP
 *  - short lived and consumed exactly once after a verified payment
 */
class PaymentReturnTokenService
{
    public const TTL_MINUTES = 30;

    private const CACHE_PREFIX = 'resellerhub_payment_return_';

    /**
     * Issue a fresh ticket for this invoice/buyer pair.
     */
    public function issue(ResellerInvoice $invoice, User $user): string
    {
        $token = Str::random(64);
        $request = request();

        Cache::put($this->cacheKey($token), [
            'invoice_id' => (int)$invoice->id,
            'user_id' => (int)$user->id,
            'created_at' => now()->timestamp,
            'user_agent_hash' => $this->userAgentHash($request?->userAgent()),
            'ip_address' => $request?->ip(),
        ], now()->addMinutes(self::TTL_MINUTES));

        return $token;
    }

    /**
     * Validate the ticket carried by the callback request and consume it.
     * Returns the buyer only when every binding matches; otherwise null.
     */
    public function consume(Request $request, ResellerInvoice $invoice): ?User
    {
        $token = $this->extractToken($request);

        if ($token === '' || strlen($token) < 32) {
            return null;
        }

        $key = $this->cacheKey($token);
        $payload = Cache::get($key);

        if (!$this->payloadMatches($payload, $request, $invoice)) {
            return null;
        }

        // Single use: only the request that wins the pull gets the buyer.
        $consumed = Cache::pull($key);

        if (!$this->payloadMatches($consumed, $request, $invoice)) {
            return null;
        }

        return User::withoutGlobalScope(TenantUserScope::class)
            ->find((int)$consumed['user_id']);
    }

    public function extractToken(Request $request): string
    {
        $candidates = [
            $request->route('return_token'),
            $request->query('return_token'),
            $request->input('return_token'),
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && trim($candidate) !== '') {
                return trim($candidate);
            }
        }

        return '';
    }

    /**
     * @param mixed $payload
     */
    private function payloadMatches($payload, Request $request, ResellerInvoice $invoice): bool
    {
        if (!is_array($payload)) {
            return false;
        }

        if ((int)($payload['invoice_id'] ?? 0) !== (int)$invoice->id) {
            return false;
        }

        if ((int)($payload['user_id'] ?? 0) <= 0) {
            return false;
        }

        $createdAt = (int)($payload['created_at'] ?? 0);
        if ($createdAt <= 0 || (now()->timestamp - $createdAt) > self::TTL_MINUTES * 60) {
            return false;
        }

        $expectedAgent = $payload['user_agent_hash'] ?? null;
        if (!is_string($expectedAgent) || $expectedAgent === '') {
            return false;
        }

        if (!hash_equals($expectedAgent, $this->userAgentHash($request->userAgent()))) {
            return false;
        }

        $expectedIp = $payload['ip_address'] ?? null;
        if (is_string($expectedIp) && $expectedIp !== '') {
            $sameIp = $expectedIp === $request->ip();
            $loopback = in_array($expectedIp, ['127.0.0.1', '::1'], true)
                && in_array($request->ip(), ['127.0.0.1', '::1'], true);

            if (!$sameIp && !$loopback) {
                return false;
            }
        }

        return true;
    }

    private function userAgentHash(?string $userAgent): string
    {
        return md5((string)$userAgent);
    }

    private function cacheKey(string $token): string
    {
        return self::CACHE_PREFIX . hash('sha256', $token);
    }
}
