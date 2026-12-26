<?php

namespace App\Auth;

use App\Http\Middleware\ResolveTenantPath;
use App\Tenancy\TenantManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Ends the central sign-in session when the same user signs in to, or signs
 * out of, a workspace from a browser that still holds one.
 *
 * The central site and every workspace use separate session cookies. Without
 * this cleanup a central session left over from sign-up keeps IdentifyTenant
 * sending the visitor back to their workspace even after workspace logout,
 * so every central URL lands on the workspace login page again.
 */
class CentralSessionCleaner
{
    public function endForUser(?Request $request, int $userId): void
    {
        if ($userId <= 0) {
            return;
        }

        $request = $request ?? request();

        if (!$request) {
            return;
        }

        // Only a workspace request runs under a tenant-scoped session.
        if (!app(TenantManager::class)->hasTenant()) {
            return;
        }

        $centralCookie = ResolveTenantPath::centralCookieName();
        $currentCookie = (string) config('session.cookie', '');

        if ($centralCookie === '' || $centralCookie === $currentCookie) {
            return;
        }

        $sessionId = (string) $request->cookie($centralCookie, '');

        if ($sessionId === '') {
            return;
        }

        try {
            if (!Schema::hasTable('sessions') || !self::sessionHasUser($sessionId, $userId)) {
                return;
            }

            DB::table('sessions')->where('id', $sessionId)->delete();
        } catch (Throwable) {
            return;
        }

        Cookie::queue(Cookie::forget($centralCookie));
    }

    /**
     * True when the stored workspace session is signed in as this user.
     */
    public static function sessionHasUser(string $sessionId, int $userId): bool
    {
        if ($sessionId === '' || $userId <= 0) {
            return false;
        }

        try {
            if (!Schema::hasTable('sessions')) {
                return false;
            }

            $payload = DB::table('sessions')->where('id', $sessionId)->value('payload');

            return self::payloadHasUser($payload, $userId);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Check one stored session payload for a signed-in web guard user.
     */
    protected static function payloadHasUser(?string $payload, int $userId): bool
    {
        if (!$payload) {
            return false;
        }

        $data = @unserialize(base64_decode($payload), ['allowed_classes' => false]);

        if (!is_array($data)) {
            return false;
        }

        foreach ($data as $key => $value) {
            if (str_starts_with((string) $key, 'login_web_') && is_numeric($value) && (int) $value === $userId) {
                return true;
            }
        }

        return false;
    }
}
