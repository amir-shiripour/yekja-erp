<?php

namespace App\Http\Middleware;

use App\Auth\PostAuthRedirector;
use App\Models\User;
use App\Providers\RouteServiceProvider;
use App\Tenancy\TenantRoleBoundary;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectIfAuthenticated
{
    public function handle($request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {

                // 🔹 اگر کلاینت لاگین است → بفرستش به داشبورد خودش
                if ($guard === 'client') {
                    return redirect()->route('client.dashboard');
                }

                $user = Auth::guard($guard)->user();

                if (($guard === 'web' || $guard === null) && $user instanceof User) {
                    $boundary = app(TenantRoleBoundary::class);

                    // A stale central session for a corrupted tenant-bound
                    // platform account must not bounce between /login and
                    // /admin. Clear it and let the guest page render.
                    if (!empty($user->tenant_id) && $boundary->hasPlatformOnlyRole($user)) {
                        Auth::guard($guard)->logout();

                        if ($request->hasSession()) {
                            $request->session()->invalidate();
                            $request->session()->regenerateToken();
                        }

                        return $next($request);
                    }

                    return redirect()->to(app(PostAuthRedirector::class)->for($user, $request));
                }

                // سایر کاربران (و پیش‌فرض‌ها)
                return redirect(RouteServiceProvider::HOME);
            }
        }

        return $next($request);
    }
}
