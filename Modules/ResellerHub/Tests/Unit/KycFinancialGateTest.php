<?php

declare(strict_types=1);

namespace Modules\ResellerHub\Tests\Unit;

use App\Models\Tenant;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Modules\ResellerHub\App\Enums\KycCapability;
use Modules\ResellerHub\App\Models\ResellerKycTier;
use Modules\ResellerHub\App\Models\ResellerSetting;
use Modules\ResellerHub\App\Services\Kyc\KycGateService;
use Modules\ResellerHub\Tests\TestCase;
use Modules\ResellerHub\Tests\Unit\Concerns\UsesIsolatedDatabase;

class KycFinancialGateTest extends TestCase
{
    use UsesIsolatedDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        KycGateService::flushCache();
        $this->bootIsolatedDatabase();
        KycGateService::flushCache();

        Schema::create('reseller_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('reseller_id')->primary();
            $table->boolean('kyc_enforcement_enabled')->default(true);
            $table->json('kyc_capability_matrix')->nullable();
            $table->unsignedInteger('kyc_max_attempts_per_tier')->nullable();
            $table->timestamps();
        });

        Schema::create('reseller_kyc_tiers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reseller_id')->nullable();
            $table->unsignedTinyInteger('level');
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('color')->nullable();
            $table->boolean('requires_manual_review')->default(true);
            $table->json('unlocked_capabilities')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        KycGateService::flushCache();
        $this->shutdownIsolatedDatabase();
        parent::tearDown();
    }

    public function test_policy_matrix_is_enforced_even_when_a_tier_does_not_list_the_capability(): void
    {
        ResellerKycTier::create([
            'reseller_id' => 1, 'level' => 1, 'name' => 'پایه',
            'unlocked_capabilities' => [KycCapability::PaymentCardToCard->value],
            'is_active' => true,
        ]);
        ResellerKycTier::create([
            'reseller_id' => 1, 'level' => 2, 'name' => 'بانکی',
            'unlocked_capabilities' => [KycCapability::PaymentOnlineGateway->value],
            'is_active' => true,
        ]);
        ResellerSetting::create([
            'reseller_id' => 1,
            'kyc_capability_matrix' => [
                KycCapability::PaymentCardToCard->value => 1,
                KycCapability::PaymentOnlineGateway->value => 2,
                KycCapability::PaymentInstallment->value => 2,
                KycCapability::PaymentCashOnDelivery->value => 2,
            ],
        ]);

        $gate = app(KycGateService::class);
        $tier1 = new Tenant(['reseller_id' => 1, 'kyc_level' => 1]);
        $tier2 = new Tenant(['reseller_id' => 1, 'kyc_level' => 2]);

        $this->assertSame(2, $gate->requiredLevel(KycCapability::PaymentInstallment, 1));
        $this->assertTrue($gate->can($tier1, KycCapability::PaymentCardToCard));
        $this->assertFalse($gate->can($tier1, KycCapability::PaymentInstallment));
        $this->assertTrue($gate->can($tier2, KycCapability::PaymentInstallment));

        $this->assertFalse($gate->can($tier1, KycCapability::PaymentCashOnDelivery));
        $this->assertTrue($gate->can($tier2, KycCapability::PaymentCashOnDelivery));

        try {
            $gate->assertPaymentSettingsAllowed($tier1, ['active_payment_methods' => ['cod']]);
            $this->fail('COD must be blocked when the policy requires a higher tier.');
        } catch (\Modules\ResellerHub\App\Exceptions\KycRequiredException $e) {
            $this->assertStringContainsString('پرداخت در محل', $e->getMessage());
        }
    }

    public function test_a_legacy_matrix_without_new_keys_falls_back_to_default_tier(): void
    {
        ResellerSetting::create([
            'reseller_id' => 3,
            'kyc_capability_matrix' => [
                KycCapability::PaymentOnlineGateway->value => 2,
            ],
        ]);

        $gate = app(KycGateService::class);
        $tier0 = new Tenant(['reseller_id' => 3, 'kyc_level' => 0]);
        $tier1 = new Tenant(['reseller_id' => 3, 'kyc_level' => 1]);

        // POS/COD are missing from the stored matrix -> their default tier (1).
        $this->assertSame(1, $gate->requiredLevel(KycCapability::PaymentCashOnDelivery, 3));
        $this->assertFalse($gate->can($tier0, KycCapability::PaymentCashOnDelivery));
        $this->assertTrue($gate->can($tier1, KycCapability::PaymentCashOnDelivery));
    }

    public function test_the_stricter_of_policy_matrix_and_stage_definition_wins(): void
    {
        ResellerKycTier::create([
            'reseller_id' => 2, 'level' => 1, 'name' => 'پایه',
            'unlocked_capabilities' => [KycCapability::PaymentOnlineGateway->value],
            'is_active' => true,
        ]);
        ResellerSetting::create([
            'reseller_id' => 2,
            'kyc_capability_matrix' => [KycCapability::PaymentOnlineGateway->value => 3],
        ]);

        $gate = app(KycGateService::class);
        $tier1 = new Tenant(['reseller_id' => 2, 'kyc_level' => 1]);
        $tier2 = new Tenant(['reseller_id' => 2, 'kyc_level' => 2]);

        $this->assertSame(3, $gate->requiredLevel(KycCapability::PaymentOnlineGateway, 2));
        $this->assertFalse($gate->can($tier1, KycCapability::PaymentOnlineGateway));
        $this->assertFalse($gate->can($tier2, KycCapability::PaymentOnlineGateway));
    }

    public function test_capabilities_missing_from_db_tiers_fall_back_to_enum_default(): void
    {
        // Tiers exist but never mention POS / COD: they must still require level 1.
        ResellerKycTier::create([
            'reseller_id' => 9, 'level' => 1, 'name' => 'پایه',
            'unlocked_capabilities' => [KycCapability::PaymentCardToCard->value],
            'is_active' => true,
        ]);

        $gate = app(KycGateService::class);
        $this->assertSame(1, $gate->requiredLevel(KycCapability::PaymentPos, 9));
        $this->assertSame(1, $gate->requiredLevel(KycCapability::PaymentCashOnDelivery, 9));
        $this->assertSame(2, $gate->requiredLevel(KycCapability::PaymentOnlineGateway, 9));

        $tier0 = new Tenant(['reseller_id' => 9, 'kyc_level' => 0]);
        $tier1 = new Tenant(['reseller_id' => 9, 'kyc_level' => 1]);

        $this->assertFalse($gate->can($tier0, KycCapability::PaymentPos));
        $this->assertFalse($gate->can($tier0, KycCapability::PaymentCashOnDelivery));
        $this->assertTrue($gate->can($tier1, KycCapability::PaymentPos));
        $this->assertTrue($gate->can($tier1, KycCapability::PaymentCashOnDelivery));
    }

    public function test_filter_payment_methods_matches_the_tenant_tier(): void
    {
        ResellerKycTier::create([
            'reseller_id' => 9, 'level' => 1, 'name' => 'پایه',
            'unlocked_capabilities' => [KycCapability::PaymentCardToCard->value],
            'is_active' => true,
        ]);

        $gate = app(KycGateService::class);
        $methods = [
            'online' => 'Online',
            'transfer' => 'Transfer',
            'pos' => 'POS',
            'cod' => 'COD',
            'installment' => 'Installment',
        ];

        $tier0 = new Tenant(['reseller_id' => 9, 'kyc_level' => 0]);
        $tier1 = new Tenant(['reseller_id' => 9, 'kyc_level' => 1]);
        $tier2 = new Tenant(['reseller_id' => 9, 'kyc_level' => 2]);

        $this->assertSame([], $gate->filterPaymentMethods($tier0, $methods));
        $this->assertSame(['transfer', 'pos', 'cod'], array_keys($gate->filterPaymentMethods($tier1, $methods)));
        $this->assertSame(array_keys($methods), array_keys($gate->filterPaymentMethods($tier2, $methods)));
    }

    public function test_locked_payment_setting_keys_follow_kyc_capabilities(): void
    {
        ResellerKycTier::create([
            'reseller_id' => 9, 'level' => 1, 'name' => 'پایه',
            'unlocked_capabilities' => [KycCapability::PaymentCardToCard->value],
            'is_active' => true,
        ]);

        $gate = app(KycGateService::class);
        $tier0 = new Tenant(['reseller_id' => 9, 'kyc_level' => 0]);
        $tier1 = new Tenant(['reseller_id' => 9, 'kyc_level' => 1]);

        $locked0 = $gate->lockedPaymentSettingKeys($tier0);
        $this->assertContains('zibal_status', $locked0);
        $this->assertContains('bank_transfer_accounts', $locked0);
        $this->assertContains('pos_status', $locked0);
        $this->assertContains('cod_status', $locked0);
        $this->assertContains('installment_types', $locked0);

        $locked1 = $gate->lockedPaymentSettingKeys($tier1);
        $this->assertNotContains('bank_transfer_accounts', $locked1);
        $this->assertNotContains('pos_status', $locked1);
        $this->assertNotContains('cod_status', $locked1);
        $this->assertContains('zibal_status', $locked1);
        $this->assertContains('installment_types', $locked1);
    }
}
