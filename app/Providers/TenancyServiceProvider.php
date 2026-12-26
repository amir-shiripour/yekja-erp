<?php

namespace App\Providers;

use App\Models\Tenant;
use App\Tenancy\Auth\TenantEloquentUserProvider;
use App\Tenancy\TenancyModelRegistry;
use App\Tenancy\TenantCache;
use App\Tenancy\TenantManager;
use App\Tenancy\TenantStorage;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class TenancyServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        if (file_exists(app_path('Helpers/tenancy_helpers.php'))) {
            require_once app_path('Helpers/tenancy_helpers.php');
        }

        $this->app->singleton(TenantManager::class, function () {
            return new TenantManager();
        });

        $this->app->singleton(TenantStorage::class);
        $this->app->singleton(TenantCache::class);
        $this->app->alias(TenantStorage::class, 'tenant.storage');
        $this->app->alias(TenantCache::class, 'tenant.cache');
        $this->app->bind('currentTenant', function () {
            return app(TenantManager::class)->getTenant();
        });

        // Register tenant-aware auth user provider as soon as AuthManager resolves
        $this->app->resolving('auth', function ($auth) {
            $auth->provider('tenant-eloquent', function ($app, array $config) {
                return new TenantEloquentUserProvider($app['hash'], $config['model']);
            });
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Reset bound cache for clean lifecycle in tests and long-running workers
        TenancyModelRegistry::flushBound();

        // Zero-Touch Tenancy: Dynamic scoping of all module models
        TenancyModelRegistry::bootAll();

        // Zero-Touch Queue: Propagate tenant context to queued jobs
        Queue::createPayloadUsing(function ($connection, $queue, $payload) {
            $tenantId = app(TenantManager::class)->getTenantId();
            return $tenantId !== null ? ['tenant_id' => $tenantId] : [];
        });

        Queue::before(function (JobProcessing $event) {
            // Sync jobs execute inline inside the current request/job. Resetting
            // the tenant here would wipe the active tenant context mid-request
            // (e.g. broadcasting an appointment event before gateway initiation).
            if ($event->job instanceof \Illuminate\Queue\Jobs\SyncJob) {
                return;
            }

            /** @var TenantManager $tenantManager */
            $tenantManager = app(TenantManager::class);
            $tenantManager->setTenant(null);

            $payload = method_exists($event->job, 'payload') ? $event->job->payload() : [];
            if (!empty($payload['tenant_id'])) {
                $tenant = Tenant::find($payload['tenant_id']);
                if (!$tenant) {
                    throw new RuntimeException(
                        "Fail-Closed Queue Isolation: Tenant [{$payload['tenant_id']}] not found for job."
                    );
                }
                $tenantManager->setTenant($tenant);
            }
        });

        Queue::after(function (JobProcessed $event) {
            if ($event->job instanceof \Illuminate\Queue\Jobs\SyncJob) {
                return;
            }
            app(TenantManager::class)->setTenant(null);
        });

        Queue::failing(function (JobFailed $event) {
            if ($event->job instanceof \Illuminate\Queue\Jobs\SyncJob) {
                return;
            }
            app(TenantManager::class)->setTenant(null);
        });
    }
}
