<?php

declare(strict_types=1);

namespace Modules\ResellerHub\App\Http\Middleware;

use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantKycCapability
{
    public function __construct(
        protected TenantManager  $tenantManager,
        protected KycGateService $kycGate,
    )
    {
    }

    public function handle(Request $request, Closure $next, string $capability): Response
    {
        if (!$this->tenantManager->hasTenant() || $this->tenantManager->isBypassed()) {
            return $next($request);
        }

        $tenant = $this->tenantManager->getTenant();
        if (!$tenant) {
            return $next($request);
        }

        $this->kycGate->assertCan($tenant, $capability);

        return $next($request);
    }
}
