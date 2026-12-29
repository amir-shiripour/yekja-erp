<?php

namespace App\Http\Middleware;

use App\Http\Middleware\ResolveTenantPath;
use App\Models\Tenant;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantRoleBoundary;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class IdentifyTenant
{

    public function handle(Request $request, Closure $next): Response
    {
        // اگر برنامه هنوز نصب نشده است یا مسیر مربوط به نصب است، نیازی به اعتبارسنجی مستأجر نیست
        if ($request->is('install') || $request->is('install/*') || !File::exists(storage_path('app/installed.flag'))) {
            return $next($request);
        }

        try {
            if (!Schema::hasTable('tenants')) {
                return $next($request);
            }
        } catch (\Throwable $e) {
            return $next($request);
        }

        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);

        $tenant = $tenantManager->getTenant();

        if (!$tenant) {
            try {
                $host = $request->getHost();
                $subdomain = $tenantManager->extractSubdomain($host);

                if (!empty($subdomain)) {
                    $tenant = Tenant::where('subdomain', $subdomain)->first();
                } else {
                    $cleanHost = preg_replace('/^www\./i', '', $host);
                    $tenant = Tenant::where('custom_domain', $host)
                        ->orWhere('custom_domain', $cleanHost)
                        ->orWhere('custom_domain', 'www.' . $cleanHost)
                        ->first();

                    if ($tenant && !empty($tenant->custom_domain) && (int)$tenant->reseller_id > 0) {
                        $tenant->loadMissing('reseller');
                        if ($tenant->reseller && method_exists($tenant->reseller, 'allowsCustomDomains') && !$tenant->reseller->allowsCustomDomains()) {
                            return response()->view('errors.tenant-status', [
                                'tenant' => $tenant,
                                'type' => 'domain_disabled',
                                'title' => 'اتصال دامنه اختصاصی غیرفعال است',
                                'message' => 'قابلیت اتصال دامنه اختصاصی برای این سامانه توسط نماینده غیرفعال گردیده است. لطفاً از طریق آدرس اختصاصی سابدامین وارد شوید.',
                            ], 403);
                        }
                    }
                }

                if (!empty($subdomain) && !$tenant) {
                    return response()->view('errors.tenant-not-found', [
                        'subdomain' => $subdomain,
                        'host' => $host,
                    ], 404);
                }
            } catch (\Throwable $e) {
                Log::warning('[IdentifyTenant] Failed to query tenants: ' . $e->getMessage());
                $tenant = null;
            }
        }

        if ($tenant) {
            if ($tenant->isPendingPayment()) {
                return response()->view('errors.tenant-status', [
                    'tenant' => $tenant,
                    'type' => 'pending',
                    'title' => 'در انتظار تکمیل پرداخت',
                    'message' => 'این سامانه هنوز فعال نشده است. برای ادامه، فرآیند خرید را کامل کنید.',
                ], 402);
            }

            if ($tenant->isSuspended()) {
                return response()->view('errors.tenant-status', [
                    'tenant' => $tenant,
                    'type' => 'suspended',
                    'title' => 'سرویس موقتاً مسدود شده است',
                    'message' => 'دسترسی به این پنل بنا به درخواست مدیر سیستم یا به دلایل اداری موقتاً مسدود گردیده است.',
                ], 403);
            }

            if ($tenant->isExpired()) {
                return response()->view('errors.tenant-status', [
                    'tenant' => $tenant,
                    'type' => 'expired',
                    'title' => 'اعتبار اشتراک به پایان رسیده است',
                    'message' => 'مدت زمان اشتراک این نرم‌افزار منقضی شده است. لطفاً جهت تمدید اشتراک با پشتیبانی تماس حاصل فرمایید.',
                ], 402);
            }

            $tenantManager->setTenant($tenant);
            app()->instance('currentTenant', $tenant);
            view()->share('currentTenant', $tenant);

            if (Auth::guard('web')->check()) {
                $user = Auth::guard('web')->user();

                // Tenant sessions only accept a member of THIS exact tenant
                // without any platform-only role. The old super-admin bypass
                // let a tenant-bound platform account into arbitrary hosts.
                if (empty($user->tenant_id)
                    || (int) $user->tenant_id !== (int) $tenant->id
                    || !app(TenantRoleBoundary::class)->hasValidTenantIdentity($user)) {
                    Auth::guard('web')->logout();

                    if ($request->hasSession()) {
                        $request->session()->invalidate();
                        $request->session()->regenerateToken();
                    }

                    $loginRoute = Route::has('login') ? route('login') : '/login';
                    return redirect($loginRoute)->withErrors([
                        'email' => 'حساب کاربری شما متعلق به این سازمان یا کلینیک نمی‌باشد.',
                    ]);
                }
            }

            if (Auth::guard('client')->check()) {
                $clientUser = Auth::guard('client')->user();

                if (empty($clientUser->tenant_id) || (int)$clientUser->tenant_id !== (int)$tenant->id) {
                    Auth::guard('client')->logout();

                    $clientLoginRoute = Route::has('client.login') ? route('client.login') : (Route::has('login') ? route('login') : '/');
                    return redirect($clientLoginRoute)->withErrors([
                        'username' => 'حساب کاربری شما متعلق به این سازمان یا کلینیک نمی‌باشد.',
                    ]);
                }
            }
        } else {
            $tenantManager->setTenant(null);
            app()->instance('currentTenant', null);
            view()->share('currentTenant', null);

            if (Auth::guard('web')->check()) {
                $user = Auth::guard('web')->user();
                $boundary = app(TenantRoleBoundary::class);

                // Only a genuinely unbound platform account belongs on central
                // URLs. A tenant-bound account (including a corrupted
                // super-admin row) must never be exempted by raw role name.
                $isCentralPlatformStaff = empty($user->tenant_id) && $boundary->isPlatformStaff($user);

                if (!$isCentralPlatformStaff && !empty($user->tenant_id)) {
                    // Do not trap impersonation exit, sso-return, or logout in tenant redirection loops
                    if ($request->is('user/reseller/exit-impersonation') ||
                        $request->is('reseller/exit-impersonation') ||
                        $request->is('*/exit-impersonation') ||
                        $request->is('exit-impersonation') ||
                        $request->is('user/reseller/sso-return') ||
                        $request->is('reseller/sso-return') ||
                        $request->is('*/sso-return') ||
                        $request->is('logout') ||
                        $request->is('*/logout')
                    ) {
                        return $next($request);
                    }

                    try {
                        $userTenant = Tenant::find($user->tenant_id);
                        if ($userTenant) {
                            if ($request->is('livewire/*') || $request->is('get-started/*') || $request->is('get-started') || $request->is('user/reseller/invoices/*') || $request->is('user/reseller/invoices') || $request->is('reseller/invoices/*') || $request->is('reseller/invoices') || $request->is('user/reseller/splash/*') || $request->is('user/reseller/splash') || $request->is('resellerhub/splash/*') || $request->is('resellerhub/splash') || $request->is('portal/*') || $request->is('portal')) {
                                $tenantManager->setTenant($userTenant);
                                app()->instance('currentTenant', $userTenant);
                                view()->share('currentTenant', $userTenant);
                            } else {
                                // A central session whose workspace session is gone
                                // (for example after workspace logout) is stale.
                                // End it here so central URLs stay reachable instead
                                // of bouncing back to the workspace login forever.
                                $tenantCookie = ResolveTenantPath::tenantCookieName((int) $userTenant->id);
                                $workspaceSessionId = (string) $request->cookie($tenantCookie, '');
                                $workspaceSignedIn = \App\Auth\CentralSessionCleaner::sessionHasUser($workspaceSessionId, (int) $user->id);

                                if (!$workspaceSignedIn) {
                                    Auth::guard('web')->logout();

                                    if ($request->hasSession()) {
                                        $request->session()->invalidate();
                                        $request->session()->regenerateToken();
                                    }

                                    return $next($request);
                                }

                                $targetUrl = $tenantManager->getTenantUrl($userTenant, 'user/dashboard');
                                return redirect()->away($targetUrl);
                            }
                        }
                    } catch (\Throwable $e) {
                        Log::warning('[IdentifyTenant] Failed to load user tenant: ' . $e->getMessage());
                    }
                }
            }
        }

        return $next($request);
    }
}
