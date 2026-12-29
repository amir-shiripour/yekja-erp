<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Services;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantRoleBoundary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Single source of truth for "a reseller / platform admin is acting inside a
 * tenant account" (impersonation).
 *
 * Design rules (the reason this class exists):
 *
 *  1. The ONLY place the state lives is the tenant-scoped session plus a
 *     server-side record (keyed by a random id, the "jti"). There is deliberately
 *     NO cookie: a cookie is scoped to a host, and on path-based tenancy the
 *     tenant and the reseller panel share one host, so a host-wide cookie made
 *     the reseller's own panel believe it was impersonating.
 *  2. The record has a hard expiry. When it is gone (expired or revoked) the
 *     tenant session is logged out by GuardImpersonationSession — an
 *     impersonated login can never silently degrade into a normal login.
 *  3. The impersonator's central session is never touched while impersonating,
 *     so "back to my account" needs no re-login and never rotates the CSRF
 *     token of the reseller panel.
 */
final class ImpersonationSessionService
{
    public const BY = 'impersonated_by';
    public const TENANT = 'impersonated_tenant_id';
    public const JTI = 'impersonated_jti';
    public const AT = 'impersonated_at';

    /** Host-wide recovery cookie issued by the previous design — obsolete, always purged. */
    public const LEGACY_COOKIE = 'impersonator_token';

    public const REASON_EXIT = 'exit';
    public const REASON_EXPIRED = 'expired';

    private const CACHE_PREFIX = 'impersonation_jti_';

    /**
     * Hard upper bound of one impersonation, in seconds. Defaults to the
     * session lifetime so the tenant login can never outlive the session it
     * was derived from; `resellerhub.sso.impersonation_max_seconds` can only
     * shorten it.
     */
    public function maxLifetimeSeconds(): int
    {
        $sessionSeconds = max(60, (int) config('session.lifetime', 120) * 60);
        $configured = (int) config('resellerhub.sso.impersonation_max_seconds', 0);

        return $configured > 0 ? min($configured, $sessionSeconds) : $sessionSeconds;
    }

    /**
     * Opaque fingerprint of a session id. The impersonator's fingerprint is
     * captured when the login link is issued and must match the session that
     * consumes the return link. Only a hash is stored — never the id itself.
     */
    public function fingerprint(?string $sessionId = null): string
    {
        $sessionId ??= (string) session()->getId();

        return hash('sha256', 'impersonator|' . $sessionId);
    }

    /**
     * Start an impersonation inside the (already switched) tenant session.
     */
    public function begin(Request $request, int $impersonatorId, Tenant $tenant, User $target, ?string $impersonatorFingerprint): string
    {
        $jti = Str::random(32);
        $now = now()->timestamp;
        $lifetime = $this->maxLifetimeSeconds();

        $this->store()->put($this->key($jti), [
            'impersonator_id' => $impersonatorId,
            'tenant_id' => (int) $tenant->id,
            'target_user_id' => (int) $target->id,
            'impersonator_fingerprint' => is_string($impersonatorFingerprint) && $impersonatorFingerprint !== ''
                ? $impersonatorFingerprint
                : null,
            'ip_address' => $request->ip(),
            'user_agent_hash' => md5((string) $request->userAgent()),
            'created_at' => $now,
            'expires_at' => $now + $lifetime,
        ], now()->addSeconds($lifetime));

        // Never keep markers of a previous impersonation: start from a clean key set.
        $this->forgetSessionState();

        session([
            self::BY => $impersonatorId,
            self::TENANT => (int) $tenant->id,
            self::JTI => $jti,
            self::AT => $now,
        ]);

        return $jti;
    }

    public function jti(): ?string
    {
        $jti = session(self::JTI);

        return is_string($jti) && $jti !== '' ? $jti : null;
    }

    /**
     * The validated, still-live impersonation of the current session, or null.
     *
     * Valid means: the session carries a jti, the server-side record exists and
     * has not expired, and the authenticated user really is the tenant user
     * the record was issued for. Anything else is "not impersonating".
     */
    public function active(): ?array
    {
        $jti = $this->jti();

        if ($jti === null) {
            return null;
        }

        $record = $this->store()->get($this->key($jti));

        if (!is_array($record)
            || (int) ($record['impersonator_id'] ?? 0) <= 0
            || (int) ($record['expires_at'] ?? 0) < now()->timestamp) {
            return null;
        }

        /** @var User|null $user */
        $user = Auth::guard('web')->user();

        if ($user === null
            || (int) $user->id !== (int) ($record['target_user_id'] ?? 0)
            || (int) session(self::BY) !== (int) $record['impersonator_id']
            || (int) session(self::TENANT) !== (int) $record['tenant_id']
            || (int) $user->tenant_id !== (int) $record['tenant_id']
            || !app(TenantRoleBoundary::class)->hasValidTenantIdentity($user)
            || !$this->requestContextMatches($record)) {
            return null;
        }

        $record['jti'] = $jti;

        return $record;
    }

    /**
     * The impersonation is bound to the browser context that opened it. A
     * copied tenant cookie used from another browser/IP fails closed instead
     * of silently continuing as an impersonated tenant admin.
     *
     * @param array<string,mixed> $record
     */
    protected function requestContextMatches(array $record): bool
    {
        $expectedUa = $record['user_agent_hash'] ?? null;

        if (!is_string($expectedUa) || $expectedUa === '') {
            return false;
        }

        if (!app()->bound('request')) {
            return true;
        }

        $request = request();

        // Local only: the browser's phone view changes the user agent and would end the login-as session.
        if (!app()->isLocal() && !hash_equals($expectedUa, md5((string) $request->userAgent()))) {
            return false;
        }

        $expectedIp = (string) ($record['ip_address'] ?? '');
        $currentIp = (string) $request->ip();

        if ($expectedIp !== '' && $expectedIp !== $currentIp) {
            $locals = ['127.0.0.1', '::1'];

            if (!(in_array($expectedIp, $locals, true) && in_array($currentIp, $locals, true))) {
                return false;
            }
        }

        return true;
    }

    public function isImpersonating(): bool
    {
        return $this->active() !== null;
    }

    public function forgetSessionState(): void
    {
        session()->forget([self::BY, self::TENANT, self::JTI, self::AT]);
    }

    /**
     * Consume the impersonation: revoke the server-side record (single use),
     * write the audit trail and clear the session markers.
     *
     * Returns the identity that was impersonating, or null when there was
     * nothing to end.
     *
     * @return array{impersonator_id:int, tenant_id:int, impersonator_fingerprint:?string, reason:string}|null
     */
    public function end(?string $jti = null, string $reason = self::REASON_EXIT): ?array
    {
        $jti ??= $this->jti();

        $record = $jti !== null ? $this->store()->pull($this->key($jti)) : null;

        $impersonatorId = (int) ((is_array($record) ? $record['impersonator_id'] : 0) ?: session(self::BY));
        $tenantId = (int) ((is_array($record) ? $record['tenant_id'] : 0) ?: session(self::TENANT));

        $this->auditEnd($tenantId, $impersonatorId, $reason);
        $this->forgetSessionState();

        if ($impersonatorId <= 0 || $tenantId <= 0) {
            return null;
        }

        return [
            'impersonator_id' => $impersonatorId,
            'tenant_id' => $tenantId,
            'impersonator_fingerprint' => is_array($record) && is_string($record['impersonator_fingerprint'] ?? null)
                ? $record['impersonator_fingerprint']
                : null,
            'reason' => $reason,
        ];
    }

    protected function key(string $jti): string
    {
        return self::CACHE_PREFIX . $jti;
    }

    /**
     * Security-sensitive ephemeral state lives in its own cache store so a
     * general `cache:clear` / Cache::flush() cannot invalidate live logins.
     */
    public function store(): \Illuminate\Contracts\Cache\Repository
    {
        return Cache::store('auth_state');
    }

    protected function auditEnd(int $tenantId, int $impersonatorId, string $reason): void
    {
        if ($tenantId <= 0 || $impersonatorId <= 0) {
            return;
        }

        try {
            $tenant = Tenant::query()->withoutGlobalScopes()->find($tenantId);

            if ($tenant !== null) {
                app(ResellerAuditService::class)->logImpersonationEnd($tenant, $impersonatorId, $reason);
            }
        } catch (Throwable $e) {
            // Auditing must never block the exit; the exit itself is the security control.
            Log::warning('[Impersonation] Failed to record exit audit: ' . $e->getMessage());
        }
    }
}
