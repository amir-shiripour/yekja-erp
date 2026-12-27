<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    // ما این را در 'config/fortify.php' تنظیم کردیم، اما اینجا هم آپدیت می‌کنیم
    public const HOME = '/user/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Public booking OTP verification: throttle brute-force guesses of the short numeric code.
        // Keyed by phone + IP (so an attacker cannot guess one number from many IPs or spray many
        // numbers from one IP). 5 attempts / 5 minutes makes brute-forcing a 5-6 digit code
        // infeasible while still allowing normal typo retries. The response is localized JSON
        // so the booking page's fetch() shows a clear Persian message and starts the cooldown.
        RateLimiter::for('booking-otp-verify', function (Request $request) {
            $phone = trim((string) $request->input('phone', ''));
            $key = 'booking:verify:' . sha1($phone . '|' . $request->ip());
            $response = function (Request $request, array $headers) {
                $seconds = (int) ($headers['Retry-After'] ?? 300);

                return response()->json([
                    'success' => false,
                    'message' => "تعداد تلاش‌های ناموفق برای تایید کد بیش از حد مجاز است. لطفاً {$seconds} ثانیه بعد دوباره تلاش کنید.",
                    'retry_after' => $seconds,
                ], 429);
            };

            return [
                Limit::perMinutes(5, 5)->by($key)->response($response),
                Limit::perMinute(30)->by('booking:verify:ip:' . $request->ip())->response($response),
            ];
        });

        // Public booking OTP send: complement the per-phone DB cooldown with a per-IP cap
        // to prevent SMS pumping against many different numbers from a single source.
        RateLimiter::for('booking-otp-send', function (Request $request) {
            return Limit::perMinute(10)
                ->by('booking:send:ip:' . $request->ip())
                ->response(function (Request $request, array $headers) {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);

                    return response()->json([
                        'success' => false,
                        'message' => "تعداد درخواست‌های ارسال کد از این دستگاه بیش از حد مجاز است. لطفاً {$seconds} ثانیه بعد دوباره تلاش کنید.",
                        'resend_in' => $seconds,
                    ], 429);
                });
        });

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('api')
                ->prefix('external-api')
                ->group(base_path('routes/external-api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));

            // این بخش حیاتی برای پنل ادمین است
            // ما فایل روت ادمین را جداگانه با پیشوند 'admin' و میدل‌ور 'auth' بارگذاری می‌کنیم
            Route::middleware(['web', 'auth'])
                ->prefix('admin')
                ->name('admin.') // این به روت‌ها پیشوند 'admin.' می‌دهد (مثلاً admin.dashboard)
                ->group(base_path('routes/admin.php'));
        });
    }
}

