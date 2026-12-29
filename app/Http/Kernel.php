<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    /**
     * The application's global HTTP middleware stack.
     *
     * These middleware are run during every request to your application.
     *
     * @var array<int, class-string|string>
     */
    protected $middleware = [
        // راه‌حل هوشمندانه: این میدل‌ور قبل از هر چیزی اجرا می‌شود
        // تا در صورت نصب نبودن برنامه، مشکل سشن دیتابیس را حل کند
        \App\Http\Middleware\CheckInstallationStatus::class,

        // مسیر صحیح HandleCors در اینجا قرار گرفت
        \Illuminate\Http\Middleware\HandleCors::class,

        \Illuminate\Foundation\Http\Middleware\PreventRequestsDuringMaintenance::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \Illuminate\Foundation\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        \App\Http\Middleware\ResolveTenantPath::class,
    ];

    /**
     * The application's route middleware groups.
     *
     * @var array<string, array<int, class-string|string>>
     */
    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            // میدل‌ور سشن که قبلاً باعث کرش می‌شد
            \Illuminate\Session\Middleware\StartSession::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\IdentifyTenant::class,
            // The /admin panel belongs to the platform owner only. Runs after the
            // session and tenant context, before any admin route (including the
            // ones modules register themselves).
            \App\Http\Middleware\GuardAdminPanel::class,
            // Validates the reseller "login-as" (impersonation) state on every
            // web request and publishes `$impersonating` to all views.
            \Modules\ResellerHub\App\Http\Middleware\GuardImpersonationSession::class,
            // Bounds remember-me cookies to auth.remember_ttl_days of inactivity.
            \App\Http\Middleware\ExpireRememberedSession::class,
            \Modules\ResellerHub\App\Http\Middleware\EnforceTenantQuotaMiddleware::class,
            // P1-7: wired (was dead code). Self-guarded: acts only on GET
            // requests when a splash session flag is set, so it is a no-op
            // until the registration/login flow sets those flags.
            \Modules\ResellerHub\App\Http\Middleware\SplashRedirectMiddleware::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],

        'api' => [
            \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
            'throttle:api',
            \App\Http\Middleware\IdentifyTenant::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ],
    ];

    /**
     * The application's middleware aliases.
     *
     * Aliases may be used to assign middleware to groups or used individually.
     *
     * @var array<string, class-string|string>
     */
    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'auth.session' => \Illuminate\Session\Middleware\AuthenticateSession::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
        'precognitive' => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
        'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,

        // میدلورهای چندمستأجری
        'tenant.module' => \App\Http\Middleware\EnsureTenantHasModule::class,
        'platform.module' => \App\Http\Middleware\EnsurePlatformModuleOperator::class,
        'platform.super-admin' => \App\Http\Middleware\EnsurePlatformSuperAdmin::class,
        'tenant.quota' => \Modules\ResellerHub\App\Http\Middleware\EnforceTenantQuotaMiddleware::class,

        // میدل‌ورهای سفارشی نصب‌کننده
        'prevent.if.installed' => \App\Http\Middleware\RedirectIfInstalled::class,
        'redirect.if.not.installed' => \App\Http\Middleware\RedirectIfNotInstalled::class,
    ];

    protected $routeMiddleware = [
        'auth.client' => \Modules\Clients\App\Http\Middleware\AuthenticateClient::class,
    ];
}

