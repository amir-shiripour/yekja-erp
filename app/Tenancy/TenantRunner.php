<?php

declare(strict_types=1);

namespace App\Tenancy;

use App\Models\Tenant;
use Closure;
use Illuminate\Support\Facades\Log;
use Throwable;

class TenantRunner
{
    /**
     * Execute a callback within the given tenant context and restore the previous context afterward.
     */
    public static function runForTenant(?Tenant $tenant, Closure $callback): mixed
    {
        /** @var TenantManager $tenantManager */
        $tenantManager = app(TenantManager::class);
        $previousTenant = $tenantManager->getTenant();

        $tenantManager->setTenant($tenant);

        try {
            return $callback($tenant);
        } finally {
            $tenantManager->setTenant($previousTenant);
        }
    }

    /**
     * Execute a callback for every active tenant with strict per-tenant isolation.
     *
     * @return array<int|string, array{ok: bool, result?: mixed, error?: string}>
     */
    public static function forEachActiveTenant(Closure $callback, bool $includeCentral = false, bool $continueOnError = true): array
    {
        $results = [];

        if ($includeCentral) {
            try {
                $results['central'] = [
                    'ok' => true,
                    'result' => static::runForTenant(null, $callback),
                ];
            } catch (Throwable $e) {
                Log::error('[TenantRunner] Central execution failed: ' . $e->getMessage(), [
                    'exception' => $e,
                ]);
                if (!$continueOnError) {
                    throw $e;
                }
                $results['central'] = ['ok' => false, 'error' => $e->getMessage()];
            }
        }

        try {
            foreach (Tenant::query()->where('status', 'active')->cursor() as $tenant) {
                try {
                    $results[$tenant->id] = [
                        'ok' => true,
                        'result' => static::runForTenant($tenant, $callback),
                    ];
                } catch (Throwable $e) {
                    Log::error("[TenantRunner] Tenant [{$tenant->id}] execution failed: " . $e->getMessage(), [
                        'tenant_id' => $tenant->id,
                        'exception' => $e,
                    ]);
                    if (!$continueOnError) {
                        throw $e;
                    }
                    $results[$tenant->id] = ['ok' => false, 'error' => $e->getMessage()];
                }
            }
        } finally {
            app(TenantManager::class)->setTenant(null);
        }

        return $results;
    }
}
