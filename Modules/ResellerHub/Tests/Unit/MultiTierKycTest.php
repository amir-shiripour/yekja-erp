<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use App\Models\User;
use App\Services\PaymentService;
use App\Tenancy\TenantManager;
use Modules\ResellerHub\App\Enums\KycCapability;
use Modules\ResellerHub\App\Enums\KycSubmissionStatus;
use Modules\ResellerHub\App\Enums\KycTier;
use Modules\ResellerHub\App\Exceptions\KycRequiredException;
use Modules\ResellerHub\App\Models\ResellerKycSubmission;
use Modules\ResellerHub\App\Policies\KycSubmissionPolicy;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Tests\TestCase;

class MultiTierKycTest extends TestCase
{
    public function test_kyc_gate_enforces_tier_matrix_strictly(): void
    {
        $gate = new KycGateService();

        $tier0 = new Tenant(['kyc_level' => KycTier::None->value]);
        $tier1 = new Tenant(['kyc_level' => KycTier::Basic->value]);
        $tier2 = new Tenant(['kyc_level' => KycTier::Business->value]);

        // Tier 0: neither card-to-card nor online gateway
        $this->assertFalse($gate->can($tier0, KycCapability::PaymentCardToCard));
        $this->assertFalse($gate->can($tier0, KycCapability::PaymentOnlineGateway));

        // Tier 1: card-to-card allowed, online gateway still blocked
        $this->assertTrue($gate->can($tier1, KycCapability::PaymentCardToCard));
        $this->assertFalse($gate->can($tier1, KycCapability::PaymentOnlineGateway));

        // Tier 2: both allowed
        $this->assertTrue($gate->can($tier2, KycCapability::PaymentCardToCard));
        $this->assertTrue($gate->can($tier2, KycCapability::PaymentOnlineGateway));

        // Central system (no tenant): unrestricted
        $this->assertTrue($gate->can(null, KycCapability::PaymentOnlineGateway));
    }

    public function test_kyc_gate_assert_can_throws_kyc_required_exception(): void
    {
        $gate = new KycGateService();
        $tier1 = new Tenant(['kyc_level' => KycTier::Basic->value]);

        $this->expectException(KycRequiredException::class);
        $gate->assertCan($tier1, KycCapability::PaymentOnlineGateway);
    }

    public function test_policy_blocks_idor_across_tenants_and_resellers(): void
    {
        $policy = new KycSubmissionPolicy();

        $submission = new ResellerKycSubmission([
            'tenant_id' => 10,
            'reseller_id' => 5,
            'tier' => KycTier::Basic->value,
            'status' => KycSubmissionStatus::Pending->value,
        ]);

        $sameTenantUser = new User();
        $sameTenantUser->tenant_id = 10;

        $otherTenantUser = new User();
        $otherTenantUser->tenant_id = 99;

        $this->assertTrue($policy->viewDocument($sameTenantUser, $submission));
        $this->assertFalse($policy->viewDocument($otherTenantUser, $submission));
        $this->assertFalse($policy->review($sameTenantUser, $submission));
    }

    public function test_payment_service_blocks_unverified_tenant_but_never_blocks_bypassed_context(): void
    {
        $tenantManager = app(TenantManager::class);
        $tier0 = new Tenant(['kyc_level' => KycTier::None->value]);
        $tier0->id = 999999;

        $tenantManager->setTenant($tier0);

        try {
            $service = new PaymentService('zarinpal');

            // 1. In tenant context with Tier 0 -> MUST throw KycRequiredException before touching gateway
            $thrown = false;
            try {
                $service->requestPayment(10000, 'Test tenant payment');
            } catch (KycRequiredException $e) {
                $thrown = true;
                $this->assertSame(KycCapability::PaymentOnlineGateway, $e->capability);
                $this->assertSame(KycTier::None, $e->currentTier);
                $this->assertSame(KycTier::Business, $e->requiredTier);
            }
            $this->assertTrue($thrown, 'Expected KycRequiredException for Tier 0 tenant.');

            // 2. In bypassed context (e.g. reseller billing) -> MUST NOT throw KycRequiredException
            $bypassHitKyc = false;
            try {
                $tenantManager->bypass(fn() => $service->requestPayment(10000, 'Reseller billing'));
            } catch (KycRequiredException $e) {
                $bypassHitKyc = true;
            } catch (\Throwable $e) {
                // Other exceptions (e.g. missing merchant_id) are expected and prove KYC gate did not block.
            }
            $this->assertFalse($bypassHitKyc, 'Bypassed reseller billing context must never be blocked by tenant KYC.');
        } finally {
            $tenantManager->setTenant(null);
        }
    }
}
