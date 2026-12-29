<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bounds remember-me logins to a fixed inactivity window
 * (config auth.remember_ttl_days). Only requests authenticated *through* a
 * remember cookie are checked — ordinary sessions keep their own idle
 * lifetime. An expired stamp logs the user out; the recaller cookie is
 * forgotten by SessionGuard::logout() and the route's own auth middleware
 * sends them to the right login page.
 */
class ExpireRememberedSession
{
    private static ?bool $columnExists = null;

    public function handle(Request $request, Closure $next): Response
    {
        if (self::$columnExists === null) {
            self::$columnExists = Schema::hasColumn('users', 'remember_token_issued_at');
        }

        $user = self::$columnExists ? $request->user() : null;

        if ($user && Auth::viaRemember()) {
            $issuedAt = $user->remember_token_issued_at;

            if ($issuedAt === null) {
                // Tokens issued before stamping existed get one grace window
                // instead of logging every remembered user out on deploy.
                $user->forceFill(['remember_token_issued_at' => now()])->save();
            } elseif ($issuedAt->lt(now()->subDays((int) config('auth.remember_ttl_days', 7)))) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            } else {
                // Sliding window: activity through the remember cookie renews
                // the stamp, so only *inactivity* past the TTL logs out.
                $user->forceFill(['remember_token_issued_at' => now()])->save();
            }
        }

        return $next($request);
    }
}
