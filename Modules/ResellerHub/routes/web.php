<?php

use Illuminate\Support\Facades\Route;
use Modules\ResellerHub\App\Http\Controllers\PublicPricingController;
use Modules\ResellerHub\App\Http\Controllers\ResellerDashboardController;
use Modules\ResellerHub\App\Http\Controllers\ResellerInvoiceController;
use Modules\ResellerHub\App\Http\Controllers\ResellerOrderController;
use Modules\ResellerHub\App\Http\Controllers\ResellerPackageController;
use Modules\ResellerHub\App\Http\Controllers\ResellerPricingController;
use Modules\ResellerHub\App\Http\Controllers\TenantProvisioningController;
use Modules\ResellerHub\App\Http\Controllers\TenantDataExportController;
use Modules\ResellerHub\App\Http\Controllers\ResellerBrandingController;
use Modules\ResellerHub\App\Http\Controllers\ResellerSettingController;
use Modules\ResellerHub\App\Http\Controllers\ResellerSubAccountController;
use Modules\ResellerHub\App\Http\Controllers\ResellerKycReviewController;
use Modules\ResellerHub\App\Http\Controllers\TenantKycController;
use Modules\ResellerHub\App\Http\Controllers\TenantSsoController;
use Modules\ResellerHub\App\Http\Controllers\TenantSubscriptionController;
use Modules\ResellerHub\App\Http\Controllers\TenantDomainBrandingController;
use Modules\ResellerHub\App\Http\Controllers\SplashController;
use Modules\ResellerHub\App\Http\Controllers\PortalCheckoutController;
use Modules\ResellerHub\App\Http\Controllers\AutomationController;
use Modules\ResellerHub\App\Livewire\Portal\TenantProvisioningLoader;
use Modules\ResellerHub\App\Livewire\Portal\Checkout;

/*
|--------------------------------------------------------------------------
| ResellerHub Web Routes
|--------------------------------------------------------------------------
*/

// Public routes for Customer Acquisition & Gateway Callbacks
Route::middleware(['web'])->group(function () {
    Route::get('/user/reseller/pricing', [PublicPricingController::class, 'index'])->name('resellerhub.pricing');
    Route::get('/resellerhub/pricing', fn() => redirect()->route('resellerhub.pricing', [], 301));
    Route::get('/pricing', [PublicPricingController::class, 'website'])->name('website.pricing');

    // The old portal entry point. Sign in and sign up now live on one page.
    // The 301 keeps every old link, email and pricing button working.
    Route::get('/get-started', function () {
        $params = array_filter([
            'intent' => 'signup',
            'package' => request()->query('package'),
            'period' => request()->query('period'),
        ], fn ($value) => $value !== null && $value !== '');

        return redirect()->route('login', $params, 301);
    })->name('portal.get-started');

    // Bank gateway callback - accessible publicly by banks without auth requirement
    Route::match(['get', 'post'], '/get-started/checkout/verify/{invoice?}/{gateway?}/{return_token?}', [PortalCheckoutController::class, 'verify'])
        ->middleware('throttle:20,1')
        ->name('portal.checkout.verify');

    // Checkout pages are public: a buyer picks a package on /pricing and lands
    // here straight away. Login is asked for only when the buyer pays.
    Route::get('/get-started/checkout', Checkout::class)->name('portal.checkout.index');

    Route::middleware(['auth'])->group(function () {
        Route::get('/get-started/loading', TenantProvisioningLoader::class)->name('portal.onboarding.loading');
        Route::get('/get-started/enter', [PortalCheckoutController::class, 'enterTenant'])->name('portal.post-payment.enter');
        Route::get('/get-started/pay/{invoice}', [PortalCheckoutController::class, 'payInvoice'])->name('portal.invoices.pay');
        Route::post('/get-started/pay/{invoice}', [PortalCheckoutController::class, 'processInvoicePayment'])->name('portal.invoices.pay.process');
    });

    // Online gateway payment callback - accessible without auth so bank POST/GET callbacks are never blocked
    Route::match(['get', 'post'], '/user/reseller/invoices/{invoice}/verify/{gateway?}', [ResellerInvoiceController::class, 'verifyOnlinePayment'])
        ->middleware('throttle:10,1')
        ->name('reseller.invoices.verify');
    Route::match(['get', 'post'], '/reseller/invoices/{invoice}/verify/{gateway?}', [ResellerInvoiceController::class, 'verifyOnlinePayment'])
        ->middleware('throttle:10,1');
});

// Module-owned automation list page (formerly the settings automation tab).
// Access is resolved through WorkflowModuleRegistry inside the controller.
Route::middleware(['web', 'auth'])->prefix('user/reseller')->name('reseller.')->group(function () {
    Route::get('/automation', AutomationController::class)->name('automation.index');
});

Route::middleware(['web', 'auth', 'role_or_permission:super-admin|resellerhub.view'])->prefix('user/reseller')->name('reseller.')->group(function () {
    Route::get('/', [ResellerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard', [ResellerDashboardController::class, 'index'])->name('dashboard.index');
    Route::post('/switch-context', [ResellerDashboardController::class, 'switchContext'])->name('switch-context');

    // Tenants Management
    Route::get('/tenants', [TenantProvisioningController::class, 'index'])
        ->middleware('role_or_permission:super-admin|resellerhub.tenants.view')
        ->name('tenants.index');

    Route::middleware('role_or_permission:super-admin|resellerhub.tenants.create')->group(function () {
        Route::get('/tenants/create', [TenantProvisioningController::class, 'create'])->name('tenants.create');
        Route::match(['get', 'post'], '/tenants/check-subdomain', [TenantProvisioningController::class, 'checkSubdomain'])
            ->middleware('throttle:30,1')
            ->name('tenants.check-subdomain');
        Route::match(['get', 'post'], '/tenants/check-domain', [TenantProvisioningController::class, 'checkDomain'])
            ->middleware('throttle:30,1')
            ->name('tenants.check-domain');
        Route::post('/tenants', [TenantProvisioningController::class, 'store'])->name('tenants.store');
    });

    Route::get('/tenants/{tenant}', [ResellerDashboardController::class, 'showTenant'])
        ->middleware('role_or_permission:super-admin|resellerhub.tenants.view')
        ->name('tenants.show');

    Route::post('/tenants/{tenant}/login-as', [TenantProvisioningController::class, 'loginAs'])
        ->middleware('role_or_permission:super-admin|resellerhub.tenants.login-as')
        ->name('tenants.login-as');

    Route::middleware('role_or_permission:super-admin|resellerhub.tenants.edit|resellerhub.tenants.delete|resellerhub.manage')->group(function () {
        Route::get('/tenants/{tenant}/edit', [TenantProvisioningController::class, 'edit'])->name('tenants.edit');
        Route::put('/tenants/{tenant}', [TenantProvisioningController::class, 'update'])->name('tenants.update');
        Route::delete('/tenants/{tenant}', [TenantProvisioningController::class, 'destroy'])->name('tenants.destroy');
    });

    Route::post('/tenants/{tenant}/toggle-status', [ResellerDashboardController::class, 'toggleStatus'])
        ->middleware('role_or_permission:super-admin|resellerhub.tenants.toggle-status')
        ->name('tenants.toggle-status');

    Route::post('/tenants/{tenant}/renew', [ResellerDashboardController::class, 'renewTenant'])
        ->middleware('role_or_permission:super-admin|resellerhub.tenants.renew')
        ->name('tenants.renew');

    Route::post('/tenants/{tenant}/update-domain', [ResellerDashboardController::class, 'updateDomain'])
        ->middleware('role_or_permission:super-admin|resellerhub.tenants.domain')
        ->name('tenants.update-domain');

    // Tenant Database & SQL Data Export (Super Admin Only)
    Route::middleware('role_or_permission:super-admin|resellerhub.tenants.export')->group(function () {
        Route::get('/tenants-export', [TenantDataExportController::class, 'index'])->name('tenants.export');

        Route::middleware('throttle:10,1')->group(function () {
            Route::get('/tenants/{tenant}/export-sql', [TenantDataExportController::class, 'exportSql'])
                ->name('tenants.export-sql');
            Route::get('/tenants/{tenant}/export-json', [TenantDataExportController::class, 'exportJson'])
                ->name('tenants.export-json');
            Route::post('/tenants/{tenant}/export-queue', [TenantDataExportController::class, 'queueExport'])
                ->name('tenants.export-queue');
        });
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.branding|resellerhub.settings.manage')->group(function () {
        Route::get('/branding', [ResellerBrandingController::class, 'edit'])->name('branding.edit');
        Route::post('/branding', [ResellerBrandingController::class, 'update'])->name('branding.update');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.settings.manage')->group(function () {
        Route::get('/settings', [ResellerSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [ResellerSettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/seed-workflows', [ResellerSettingController::class, 'seedWorkflows'])->name('settings.seed-workflows');

        Route::middleware('role:super-admin')->group(function () {
            Route::post('/settings/tenancy/sync', [ResellerSettingController::class, 'syncTenancy'])->name('settings.tenancy.sync');
            Route::post('/settings/tenancy/add-model', [ResellerSettingController::class, 'addTenancyModel'])->name('settings.tenancy.add-model');
            Route::post('/settings/tenancy/remove-model', [ResellerSettingController::class, 'removeTenancyModel'])->name('settings.tenancy.remove-model');
        });
    });

    // Sub-accounts management
    Route::middleware('role_or_permission:super-admin|resellerhub.sub-accounts.create')->group(function () {
        Route::get('/sub-accounts/create', [ResellerSubAccountController::class, 'create'])->name('sub-accounts.create');
        Route::post('/sub-accounts', [ResellerSubAccountController::class, 'store'])->name('sub-accounts.store');
        Route::post('/sub-accounts/quick-store', [ResellerSubAccountController::class, 'quickStore'])->name('sub-accounts.quick-store');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.sub-accounts.edit|resellerhub.sub-accounts.delete|resellerhub.manage')->group(function () {
        Route::get('/sub-accounts/{subAccount}/edit', [ResellerSubAccountController::class, 'edit'])->name('sub-accounts.edit');
        Route::put('/sub-accounts/{subAccount}', [ResellerSubAccountController::class, 'update'])->name('sub-accounts.update');
        Route::delete('/sub-accounts/{subAccount}', [ResellerSubAccountController::class, 'destroy'])->name('sub-accounts.destroy');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.sub-accounts.view')->group(function () {
        Route::get('/sub-accounts/search', [ResellerSubAccountController::class, 'search'])->name('sub-accounts.search');
        Route::get('/sub-accounts', [ResellerSubAccountController::class, 'index'])->name('sub-accounts.index');
        Route::get('/sub-accounts/{subAccount}', [ResellerSubAccountController::class, 'show'])->name('sub-accounts.show');
    });

    Route::post('/sub-accounts/{subAccount}/toggle-status', [ResellerSubAccountController::class, 'toggleStatus'])
        ->middleware('role_or_permission:super-admin|resellerhub.sub-accounts.toggle-status')
        ->name('sub-accounts.toggle-status');

    // Custom Packages management
    Route::middleware('role_or_permission:super-admin|resellerhub.packages.create')->group(function () {
        Route::get('/packages/create', [ResellerPackageController::class, 'create'])->name('packages.create');
        Route::post('/packages', [ResellerPackageController::class, 'store'])->name('packages.store');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.packages.view')->group(function () {
        Route::get('/packages', [ResellerPackageController::class, 'index'])->name('packages.index');
        Route::get('/packages/{package}', [ResellerPackageController::class, 'show'])->name('packages.show')->whereNumber('package');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.packages.edit')->group(function () {
        Route::get('/packages/{package}/edit', [ResellerPackageController::class, 'edit'])->name('packages.edit');
        Route::put('/packages/{package}', [ResellerPackageController::class, 'update'])->name('packages.update');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.packages.delete')->group(function () {
        Route::post('/packages/{package}/toggle-status', [ResellerPackageController::class, 'toggleStatus'])->name('packages.toggle-status');
        Route::delete('/packages/{package}', [ResellerPackageController::class, 'destroy'])->name('packages.destroy');
    });

    // Module & Capability Pricing
    Route::middleware('role_or_permission:super-admin|resellerhub.pricings.view')->group(function () {
        Route::get('/pricings', [ResellerPricingController::class, 'index'])->name('pricings.index');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.pricings.manage')->group(function () {
        Route::post('/pricings', [ResellerPricingController::class, 'store'])->name('pricings.store');
        Route::post('/pricings/toggle-itemized', [ResellerPricingController::class, 'toggleItemized'])->name('pricings.toggle-itemized');
    });

    // Invoices & Billing
    Route::middleware('role_or_permission:super-admin|resellerhub.invoices.create')->group(function () {
        Route::get('/invoices/create', [ResellerInvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [ResellerInvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/invoices/{invoice}/renew', [ResellerInvoiceController::class, 'renew'])->name('invoices.renew');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.invoices.view')->group(function () {
        Route::get('/invoices', [ResellerInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/{invoice}', [ResellerInvoiceController::class, 'show'])->name('invoices.show')->whereNumber('invoice');
    });

    Route::delete('/invoices/{invoice}', [ResellerInvoiceController::class, 'destroy'])
        ->middleware('role_or_permission:super-admin|resellerhub.invoices.delete')
        ->name('invoices.destroy');

    Route::post('/invoices/{invoice}/cancel', [ResellerInvoiceController::class, 'cancel'])
        ->middleware('role_or_permission:super-admin|resellerhub.invoices.delete|resellerhub.invoices.create')
        ->name('invoices.cancel');

    Route::post('/invoices/{invoice}/update-status', [ResellerInvoiceController::class, 'updateStatus'])
        ->middleware('role_or_permission:super-admin|resellerhub.invoices.payments|resellerhub.manage')
        ->name('invoices.update-status');

    Route::post('/invoices/{invoice}/pay', [ResellerInvoiceController::class, 'markAsPaid'])
        ->middleware('role_or_permission:super-admin|resellerhub.invoices.payments')
        ->name('invoices.pay');

    // Orders Management
    Route::middleware('role_or_permission:super-admin|resellerhub.orders.view')->group(function () {
        Route::get('/orders', [ResellerOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [ResellerOrderController::class, 'show'])->name('orders.show');
    });

    Route::middleware('role_or_permission:super-admin|resellerhub.orders.manage')->group(function () {
        Route::put('/orders/{order}', [ResellerOrderController::class, 'update'])->name('orders.update');
        Route::post('/orders/{order}/renewal-invoice', [ResellerOrderController::class, 'createRenewalInvoice'])->name('orders.renewal-invoice');
        Route::post('/orders/{order}/add-items', [ResellerOrderController::class, 'addItems'])->name('orders.add-items');
        Route::post('/orders/{order}/remove-item', [ResellerOrderController::class, 'removeItem'])->name('orders.remove-item');
    });

    Route::post('/orders/{order}/provision', [ResellerOrderController::class, 'provision'])
        ->middleware('role_or_permission:super-admin|resellerhub.provision|resellerhub.orders.manage')
        ->name('orders.provision');

    Route::post('/orders/{order}/upgrade-package', [ResellerOrderController::class, 'upgradePackage'])
        ->middleware('role_or_permission:super-admin|resellerhub.orders.upgrade|resellerhub.orders.manage')
        ->name('orders.upgrade-package');
});

// Reseller Invoice Payment & Print routes - accessible by authenticated invoice parties (reseller or customer)
Route::middleware(['web', 'auth', 'throttle:30,1'])->prefix('user/reseller')->name('reseller.')->group(function () {
    Route::get('/invoices/{invoice}/print', [ResellerInvoiceController::class, 'print'])
        ->middleware('role_or_permission:super-admin|resellerhub.invoices.print|resellerhub.invoices.view')
        ->name('invoices.print');
    Route::get('/invoices/{invoice}/payment', [ResellerInvoiceController::class, 'payment'])
        ->middleware('role_or_permission:super-admin|resellerhub.invoices.payments|resellerhub.invoices.view')
        ->name('invoices.payment');
    Route::post('/invoices/{invoice}/payment', [ResellerInvoiceController::class, 'storePayment'])
        ->middleware('role_or_permission:super-admin|resellerhub.invoices.payments')
        ->name('invoices.payment.store');
    Route::post('/invoices/{invoice}/payments/{payment}/cancel', [ResellerInvoiceController::class, 'cancelPayment'])
        ->middleware('role_or_permission:super-admin|resellerhub.invoices.payments')
        ->name('invoices.payments.cancel');
});


$ssoRateLimit = max(1, (int)config('resellerhub.sso.rate_limit', 20));

Route::middleware(['web', 'throttle:' . $ssoRateLimit . ',1'])->prefix('user/reseller')->group(function () {
    Route::get('/sso-login', [TenantSsoController::class, 'handle'])->name('tenant.sso-login');
    Route::get('/sso-return', [TenantSsoController::class, 'handleReturn'])->name('tenant.sso-return');
    Route::post('/exit-impersonation', [TenantSsoController::class, 'exitImpersonation'])->name('tenant.exit-impersonation');
});

// Legacy SSO fallback for backward compatibility
Route::middleware(['web', 'throttle:' . $ssoRateLimit . ',1'])->prefix('reseller')->group(function () {
    Route::get('/sso-login', [TenantSsoController::class, 'handle']);
    Route::get('/sso-return', [TenantSsoController::class, 'handleReturn']);
    Route::post('/exit-impersonation', [TenantSsoController::class, 'exitImpersonation']);
});

// Tenant Subscription & Reseller Quotas View (accessible by tenant users/admin)
Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/user/subscription', [TenantSubscriptionController::class, 'show'])->name('tenant.subscription');
    Route::get('/user/billing-history', function () {
        return redirect()->route('profile.show', ['active_tab' => 'billing_history']);
    })->name('tenant.billing-history');
    Route::post('/user/subscription/request', [TenantSubscriptionController::class, 'requestUpgrade'])->name('tenant.subscription.request');
    Route::post('/user/subscription/invoices/{invoice}/cancel', [TenantSubscriptionController::class, 'cancelInvoice'])->name('tenant.subscription.invoices.cancel');
    Route::get('/user/quota-check', [TenantSubscriptionController::class, 'checkQuota'])->name('tenant.quota.check');
    Route::post('/user/tenant/domain', [TenantDomainBrandingController::class, 'updateDomain'])->name('tenant.domain.update');
    Route::post('/user/tenant/branding', [TenantDomainBrandingController::class, 'updateBranding'])->name('tenant.branding.update');

    // Tenant Multi-Tier KYC Center
    Route::get('/user/kyc', [TenantKycController::class, 'index'])->name('tenant.kyc.index');
    Route::post('/user/kyc/{tier}', [TenantKycController::class, 'submit'])
        ->whereNumber('tier')
        ->middleware('throttle:5,10')
        ->name('tenant.kyc.submit');
});

// Reseller / Super-Admin KYC Review Queue & Policy
Route::middleware(['web', 'auth', 'role_or_permission:super-admin|resellerhub.view|resellerhub.manage'])
    ->prefix('user/reseller/kyc')
    ->name('reseller.kyc.')
    ->group(function () {
        // Read-only routes: resellerhub.view is enough (policy still scopes the tenant).
        Route::get('/', [ResellerKycReviewController::class, 'index'])->name('index');
        Route::get('/{submission}', [ResellerKycReviewController::class, 'show'])->whereNumber('submission')->name('show');

        // Mutations must require manage rights; super-admin keeps access via role.
        $manageMiddleware = 'role_or_permission:super-admin|resellerhub.manage';

        Route::post('/policy', [ResellerKycReviewController::class, 'updatePolicy'])
            ->middleware($manageMiddleware)->name('policy.update');
        Route::post('/tiers', [ResellerKycReviewController::class, 'storeTier'])
            ->middleware($manageMiddleware)->name('tiers.store');
        Route::post('/tiers/reorder', [ResellerKycReviewController::class, 'reorderTiers'])
            ->middleware($manageMiddleware)->name('tiers.reorder');
        Route::put('/tiers/{tier}', [ResellerKycReviewController::class, 'updateTier'])
            ->middleware($manageMiddleware)->name('tiers.update');
        Route::delete('/tiers/{tier}', [ResellerKycReviewController::class, 'destroyTier'])
            ->middleware($manageMiddleware)->name('tiers.destroy');
        Route::post('/{submission}/approve', [ResellerKycReviewController::class, 'approve'])
            ->middleware($manageMiddleware)->name('approve');
        Route::post('/{submission}/reject', [ResellerKycReviewController::class, 'reject'])
            ->middleware($manageMiddleware)->name('reject');
        Route::post('/{submission}/revoke', [ResellerKycReviewController::class, 'revoke'])
            ->middleware($manageMiddleware)->name('revoke');
        Route::get('/{submission}/document/{index}', [ResellerKycReviewController::class, 'document'])
            ->whereNumber('index')
            ->name('document');
    });

Route::middleware(['web', 'auth'])->prefix('user/reseller')->group(function () {
    Route::get('/splash/registered', [SplashController::class, 'registered'])->name('splash.registered');
    Route::get('/splash/welcome-back', [SplashController::class, 'welcomeBack'])->name('splash.welcome-back');
});

Route::middleware(['web', 'auth'])->prefix('resellerhub')->group(function () {
    Route::get('/splash/registered', fn() => redirect()->route('splash.registered'));
    Route::get('/splash/welcome-back', fn() => redirect()->route('splash.welcome-back'));
});

// Fallback redirect for legacy /reseller GET routes to ensure zero breakage of bookmarks and links
Route::middleware(['web'])->prefix('reseller')->group(function () {
    Route::get('/{any?}', function ($any = '') {
        return redirect('/user/reseller' . ($any ? '/' . $any : ''), 301);
    })->where('any', '.*');
});
